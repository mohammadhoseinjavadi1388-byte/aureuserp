<?php

namespace Webkul\Gamification\Scoring;

use Carbon\CarbonInterface;
use Closure;
use Illuminate\Database\DeadlockException;
use Illuminate\Database\DetectsConcurrencyErrors;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Throwable;
use Webkul\Account\Enums\MoveState;
use Webkul\Account\Enums\MoveType;
use Webkul\Account\Events\MovePaid;
use Webkul\Account\Models\Move;
use Webkul\Chatter\Models\Message;
use Webkul\Crm\Models\Lead;
use Webkul\Crm\Models\Stage;
use Webkul\Gamification\Services\Clock;
use Webkul\Gamification\Services\Commitments;
use Webkul\PluginManager\Package;
use Webkul\Project\Enums\TaskState;
use Webkul\Project\Models\Task;
use Webkul\Sale\Events\OrderCanceled;
use Webkul\Sale\Events\OrderConfirmed;
use Webkul\Sale\Events\OrderDrafted;
use Webkul\Sale\Models\Order;

/**
 * Wires the scorers to what the ERP already emits.
 *
 * Model events are heard through wildcards because this ERP has many empty subclasses
 * of one table (an invoice is a Move, an Invoice, a Bill…), and Laravel fires a model
 * event under the class of the instance, so a listener on the base class alone misses them.
 *
 * What happened is decided when the event fires (what changed, who is logged in, what
 * the deadline was a moment ago). The work itself, every write to the game's tables,
 * runs once the ERP's own transaction has committed: the ledger never takes a lock inside
 * somebody else's transaction, and when the ERP rolls back, the game forgets it too.
 * Each piece of work reads the record again from the database, as it was committed.
 *
 * The game must never get in the way of the work: a failure while scoring is reported
 * and swallowed, and the business action that triggered it still goes through. The one
 * exception is a deadlock or another concurrency error raised while the ERP's transaction
 * is still open: the database has already rolled that transaction back, so the error is
 * passed on and the ERP does not carry on as if its work were saved.
 */
class EventRegistrar
{
    use DetectsConcurrencyErrors;

    protected bool $isRegistered = false;

    public function register(): void
    {
        if ($this->isRegistered) {
            return;
        }

        $this->isRegistered = true;

        app(ActivityScorer::class)->whenDone(fn (Message $activity) => $this->guard(
            fn () => app(Commitments::class)->completeBySource($activity->getTable(), (int) $activity->getKey())
        ));

        Event::listen('eloquent.created: *', fn (string $event, array $payload) => $this->guard(fn () => $this->created($payload[0] ?? null)));
        Event::listen('eloquent.saved: *', fn (string $event, array $payload) => $this->guard(fn () => $this->saved($payload[0] ?? null)));
        Event::listen('eloquent.deleted: *', fn (string $event, array $payload) => $this->guard(fn () => $this->deleted($payload[0] ?? null)));
        Event::listen('eloquent.restored: *', fn (string $event, array $payload) => $this->guard(fn () => $this->restored($payload[0] ?? null)));

        if ($this->has('accounts')) {
            Event::listen(MovePaid::class, fn (MovePaid $event) => $this->guard(fn () => $this->syncInvoice((int) $event->move->getKey())));
        }

        if ($this->has('sales')) {
            Event::listen(
                [OrderConfirmed::class, OrderCanceled::class, OrderDrafted::class],
                fn (OrderConfirmed|OrderCanceled|OrderDrafted $event) => $this->guard(fn () => $this->orderChanged($event->order)),
            );
        }
    }

    protected function created(mixed $model): void
    {
        if ($model instanceof Message) {
            $this->activityCreated($model);

            return;
        }

        if ($this->has('projects') && $model instanceof Task) {
            $deadlineDay = $this->dayOf($model->deadline);
            $madeById = $model->creator_id ? (int) $model->creator_id : null;

            $this->afterCommit(fn () => app(RecordMemory::class)->remember($model, $deadlineDay, madeById: $madeById));

            return;
        }

        if ($this->has('crm') && $model instanceof Lead && $this->isWonStage($model->stage_id)) {
            $leadId = (int) $model->getKey();

            $this->afterCommit(function () use ($leadId): void {
                $lead = $this->freshLead($leadId);

                if ($lead !== null) {
                    app(OpportunityScorer::class)->created($lead);
                }
            });
        }
    }

    protected function saved(mixed $model): void
    {
        if (! $model instanceof Model) {
            return;
        }

        if ($this->has('accounts') && $model instanceof Move) {
            $this->moveSaved($model);

            return;
        }

        if ($this->has('crm') && $model instanceof Lead && $model->wasChanged(['stage_id', 'user_id'])) {
            $this->syncLead((int) $model->getKey());

            return;
        }

        if ($this->has('projects') && $model instanceof Task) {
            $this->taskSaved($model);

            return;
        }

        if ($model instanceof Message && $model->type === 'activity' && $model->wasChanged('date_deadline')) {
            $previousDay = $this->dayString($model->getOriginal('date_deadline'));
            $currentDay = $this->dayString($model->date_deadline);

            $this->afterCommit(fn () => app(RecordMemory::class)->remember($model, $currentDay, $previousDay));
        }
    }

    protected function deleted(mixed $model): void
    {
        if ($model instanceof Message) {
            $this->activityDeleted($model);

            return;
        }

        if ($this->has('crm') && $model instanceof Lead) {
            $this->syncLead((int) $model->getKey());

            return;
        }

        if ($this->has('sales') && $model instanceof Order) {
            $this->orderChanged($model);
        }
    }

    protected function restored(mixed $model): void
    {
        if ($this->has('crm') && $model instanceof Lead) {
            $this->syncLead((int) $model->getKey());

            return;
        }

        if ($this->has('sales') && $model instanceof Order) {
            $this->orderChanged($model);
        }
    }

    /**
     * An invoice changed its state or payment state; a credit note changed its state.
     *
     * Who posted an invoice is read now, while that person's request is running: it is the
     * second person a sales order needs before it scores.
     */
    protected function moveSaved(Move $move): void
    {
        $moveId = (int) $move->getKey();

        if ($move->move_type === MoveType::OUT_REFUND && $move->reversed_entry_id && $move->wasChanged('state')) {
            $invoiceId = (int) $move->reversed_entry_id;

            $this->afterCommit(function () use ($moveId, $invoiceId): void {
                $creditNote = $this->freshMove($moveId);

                if ($creditNote !== null) {
                    app(InvoiceScorer::class)->creditNoteChanged($creditNote);
                }

                if (! $this->has('sales')) {
                    return;
                }

                $invoice = $this->freshMove($invoiceId);

                if ($invoice !== null) {
                    app(SaleOrderScorer::class)->invoiceChanged($invoice, null);
                }
            });

            return;
        }

        if ($move->move_type !== MoveType::OUT_INVOICE) {
            return;
        }

        if ($move->wasChanged(['payment_state', 'state'])) {
            $this->syncInvoice($moveId);
        }

        if ($this->has('sales') && $move->wasChanged('state')) {
            $postedById = $move->state === MoveState::POSTED && Auth::id() ? (int) Auth::id() : null;

            $this->afterCommit(function () use ($moveId, $postedById): void {
                $invoice = $this->freshMove($moveId);

                if ($invoice !== null) {
                    app(SaleOrderScorer::class)->invoiceChanged($invoice, $postedById);
                }
            });
        }
    }

    /**
     * A task moved in or out of "done", or its deadline moved. Every deadline the task ever
     * had is noted before the task is judged, so moving it later just before closing changes
     * nothing, and a deadline typed in just before closing is known to be one.
     */
    protected function taskSaved(Task $task): void
    {
        if ($task->wasChanged('deadline')) {
            $previousDay = $this->dayOf($task->getOriginal('deadline'));
            $currentDay = $this->dayOf($task->deadline);

            $this->afterCommit(fn () => app(RecordMemory::class)->remember($task, $currentDay, $previousDay));
        }

        if (! $task->wasChanged('state')) {
            return;
        }

        $taskId = (int) $task->getKey();

        $this->afterCommit(function () use ($taskId): void {
            $task = Task::query()->withoutGlobalScopes()->find($taskId);

            if ($task === null) {
                return;
            }

            $this->guard(fn () => $this->syncCommitments($task));

            app(TaskScorer::class)->sync($task);
        });
    }

    /**
     * A task on somebody's list for today ticks itself when the task is finished in the ERP.
     */
    protected function syncCommitments(Task $task): void
    {
        $commitments = app(Commitments::class);

        $task->state === TaskState::DONE
            ? $commitments->completeBySource($task->getTable(), (int) $task->getKey())
            : $commitments->reopenBySource($task->getTable(), (int) $task->getKey());
    }

    /**
     * A comment is kept in memory to tell "marked done" from "cancelled" later in the request;
     * a new activity is noted with its due date and the person who scheduled it.
     */
    protected function activityCreated(Message $message): void
    {
        app(ActivityScorer::class)->created($message);

        if ($message->type !== 'activity') {
            return;
        }

        $day = $this->dayString($message->date_deadline);
        $scheduledById = $message->causer_id ? (int) $message->causer_id : null;

        $this->afterCommit(fn () => app(RecordMemory::class)->remember($message, $day, madeById: $scheduledById));
    }

    /**
     * Whether the activity was marked done, and by whom, can only be told now: the comment
     * that proves it lives in this request's memory, and the person is the one logged in.
     */
    protected function activityDeleted(Message $activity): void
    {
        if ($activity->type !== 'activity') {
            return;
        }

        $scorer = app(ActivityScorer::class);

        if (! $scorer->wasMarkedDone($activity)) {
            $this->afterCommit(fn () => $scorer->cancelled($activity));

            return;
        }

        $doneById = Auth::id() ? (int) Auth::id() : null;

        $this->afterCommit(fn () => $scorer->done($activity, $doneById));
    }

    /**
     * A sales order was confirmed, set back to quotation, cancelled, deleted or restored.
     * Its own award follows its invoices, and the opportunity it was made from follows that
     * award. An order that is gone for good can only take its opportunity's award back.
     */
    protected function orderChanged(Order $order): void
    {
        $orderId = (int) $order->getKey();
        $leadId = $this->has('crm') ? (int) $order->getAttribute('opportunity_id') : 0;

        $this->afterCommit(function () use ($orderId, $leadId): void {
            $order = Order::query()->withoutGlobalScopes()->find($orderId);

            if ($order !== null) {
                app(SaleOrderScorer::class)->sync($order);

                return;
            }

            $lead = $leadId === 0 ? null : $this->freshLead($leadId);

            if ($lead !== null) {
                app(OpportunityScorer::class)->sync($lead);
            }
        });
    }

    protected function syncInvoice(int $moveId): void
    {
        $this->afterCommit(function () use ($moveId): void {
            $move = $this->freshMove($moveId);

            if ($move !== null) {
                app(InvoiceScorer::class)->sync($move);
            }
        });
    }

    protected function syncLead(int $leadId): void
    {
        $this->afterCommit(function () use ($leadId): void {
            $lead = $this->freshLead($leadId);

            if ($lead !== null) {
                app(OpportunityScorer::class)->sync($lead);
            }
        });
    }

    protected function freshMove(int $moveId): ?Move
    {
        return Move::query()->withoutGlobalScopes()->find($moveId);
    }

    /**
     * Read without scopes, so a lost (soft-deleted) opportunity is found too.
     */
    protected function freshLead(int $leadId): ?Lead
    {
        return Lead::query()->withoutGlobalScopes()->find($leadId);
    }

    protected function isWonStage(mixed $stageId): bool
    {
        return $stageId !== null
            && Stage::query()->whereKey($stageId)->where('is_won', true)->exists();
    }

    /**
     * A task's deadline is a moment; the game compares calendar days in its own time zone.
     */
    protected function dayOf(mixed $moment): ?string
    {
        if ($moment === null || $moment === '') {
            return null;
        }

        $moment = $moment instanceof CarbonInterface ? $moment : Carbon::parse($moment);

        return app(Clock::class)->dayOf($moment)->toDateString();
    }

    /**
     * An activity's due date is already a calendar day.
     */
    protected function dayString(mixed $date): ?string
    {
        if ($date === null || $date === '') {
            return null;
        }

        return ($date instanceof CarbonInterface ? $date : Carbon::parse($date))->toDateString();
    }

    protected function has(string $plugin): bool
    {
        return Package::isPluginInstalled($plugin);
    }

    /**
     * Run the work once the ERP's transaction has committed, or now when there is none.
     */
    protected function afterCommit(Closure $work): void
    {
        DB::afterCommit(fn () => $this->guard($work));
    }

    protected function guard(callable $callback): void
    {
        try {
            $callback();
        } catch (Throwable $exception) {
            if (DB::transactionLevel() > 0 && $this->isConcurrencyError($exception)) {
                throw $exception;
            }

            report($exception);
        }
    }

    protected function isConcurrencyError(Throwable $exception): bool
    {
        return $exception instanceof DeadlockException || $this->causedByConcurrencyError($exception);
    }
}
