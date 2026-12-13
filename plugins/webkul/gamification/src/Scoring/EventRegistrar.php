<?php

namespace Webkul\Gamification\Scoring;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Throwable;
use Webkul\Account\Events\MovePaid;
use Webkul\Account\Models\Move;
use Webkul\Chatter\Models\Message;
use Webkul\Crm\Models\Lead;
use Webkul\Gamification\Services\Commitments;
use Webkul\PluginManager\Package;
use Webkul\Project\Enums\TaskState;
use Webkul\Project\Models\Task;
use Webkul\Sale\Events\OrderCanceled;
use Webkul\Sale\Events\OrderConfirmed;
use Webkul\Sale\Events\OrderDrafted;

/**
 * Wires the scorers to what the ERP already emits.
 *
 * Model events are heard through wildcards because this ERP has many empty subclasses
 * of one table (an invoice is a Move, an Invoice, a Bill…), and Laravel fires a model
 * event under the class of the instance, so a listener on the base class alone misses them.
 *
 * The game must never get in the way of the work: a failure while scoring is reported
 * and swallowed, the business action that triggered it still goes through.
 */
class EventRegistrar
{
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
            Event::listen(MovePaid::class, fn (MovePaid $event) => $this->guard(function () use ($event): void {
                $move = Move::query()->withoutGlobalScopes()->find($event->move->getKey());

                if ($move) {
                    app(InvoiceScorer::class)->sync($move);
                }
            }));
        }

        if ($this->has('sales')) {
            Event::listen(OrderConfirmed::class, fn (OrderConfirmed $event) => $this->guard(fn () => app(SaleOrderScorer::class)->confirmed($event->order)));
            Event::listen([OrderCanceled::class, OrderDrafted::class], fn (OrderCanceled|OrderDrafted $event) => $this->guard(fn () => app(SaleOrderScorer::class)->undone($event->order)));
        }
    }

    protected function created(mixed $model): void
    {
        if ($model instanceof Message) {
            app(ActivityScorer::class)->created($model);
        }
    }

    protected function saved(mixed $model): void
    {
        if (! $model instanceof Model) {
            return;
        }

        if ($this->has('accounts') && $model instanceof Move && $model->wasChanged(['payment_state', 'state'])) {
            app(InvoiceScorer::class)->sync($model);

            return;
        }

        if ($this->has('crm') && $model instanceof Lead && $model->wasChanged('stage_id')) {
            app(OpportunityScorer::class)->sync($model);

            return;
        }

        if ($this->has('projects') && $model instanceof Task && $model->wasChanged('state')) {
            $this->guard(fn () => $this->syncCommitments($model));

            app(TaskScorer::class)->sync($model);
        }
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

    protected function deleted(mixed $model): void
    {
        if ($model instanceof Message) {
            app(ActivityScorer::class)->deleted($model);

            return;
        }

        if ($this->has('crm') && $model instanceof Lead) {
            app(OpportunityScorer::class)->sync($model);
        }
    }

    protected function restored(mixed $model): void
    {
        if ($this->has('crm') && $model instanceof Lead) {
            app(OpportunityScorer::class)->sync($model);
        }
    }

    protected function has(string $plugin): bool
    {
        return Package::isPluginInstalled($plugin);
    }

    protected function guard(callable $callback): void
    {
        try {
            $callback();
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
