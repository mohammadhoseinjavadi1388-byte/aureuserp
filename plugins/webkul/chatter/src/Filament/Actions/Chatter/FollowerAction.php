<?php

namespace Webkul\Chatter\Filament\Actions\Chatter;

use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Width;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Throwable;
use Webkul\Chatter\Mail\FollowerMail;
use Webkul\Partner\Models\Partner;
use Webkul\Partner\Rules\ReachableRecord;
use Webkul\Security\Models\User;
use Webkul\Support\Services\EmailService;

class FollowerAction extends Action
{
    protected string $mailView = 'chatter::mail.follower-mail';

    protected string $resource = '';

    public static function getDefaultName(): ?string
    {
        return 'add.followers.action';
    }

    public function setResource(string $resource): self
    {
        $this->resource = $resource;

        return $this;
    }

    public function setFollowerMailView(?string $mailView): self
    {
        $mailView = $this->evaluate($mailView);

        if (empty($mailView)) {
            return $this;
        }

        $this->mailView = $mailView;

        return $this;
    }

    public function getFollowerMailView(): string
    {
        return $this->mailView;
    }

    public function getResource(): string
    {
        return $this->resource;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->icon('heroicon-s-user')
            ->color('gray')
            ->modal()
            ->tooltip(__('chatter::filament/resources/actions/chatter/follower-action.setup.tooltip'))
            ->modalIcon('heroicon-s-user-plus')
            ->badge(fn (Model $record): int => $record->followers()->count())
            ->modalWidth(Width::Large)
            ->slideOver(false)
            ->schema(function ($schema, Model $record) {
                return $schema
                    ->components([
                        Select::make('partners')
                            ->label(__('chatter::filament/resources/actions/chatter/follower-action.setup.form.fields.recipients'))
                            ->multiple()
                            ->preload()
                            ->live()
                            ->searchable()
                            ->getSearchResultsUsing(function (string $search) use ($record) {
                                return static::followablePartners($record)
                                    ->when($search, fn (Builder $query): Builder => $query->where(fn (Builder $query): Builder => $query
                                        ->whereLike('name', "%{$search}%")
                                        ->orWhereLike('email', "%{$search}%")))
                                    ->limit(50)
                                    ->pluck('name', 'id')
                                    ->toArray();
                            })
                            ->getOptionLabelsUsing(function (array $values) use ($record) {
                                return static::followablePartners($record)
                                    ->whereIn('id', $values)
                                    ->pluck('name', 'id')
                                    ->toArray();
                            })
                            ->rule(fn (): ReachableRecord => new ReachableRecord(Partner::class, static::followableExceptionIds($record)))
                            ->validationMessages(ReachableRecord::selectMessages())
                            ->required(),
                        Toggle::make('notify')
                            ->live()
                            ->label(__('chatter::filament/resources/actions/chatter/follower-action.setup.form.fields.notify-user')),
                        RichEditor::make('note')
                            ->toolbarButtons([
                                'attachFiles',
                                'blockquote',
                                'bold',
                                'bulletList',
                                'h2',
                                'h3',
                                'italic',
                                'link',
                                'orderedList',
                                'redo',
                                'strike',
                                'underline',
                                'undo',
                            ])
                            ->visible(fn ($get) => $get('notify'))
                            ->label(__('chatter::filament/resources/actions/chatter/follower-action.setup.form.fields.add-a-note'))
                            ->hiddenLabel()
                            ->placeholder(__('chatter::filament/resources/actions/chatter/follower-action.setup.form.fields.add-a-note')),
                    ])
                    ->columns(1);
            })
            ->modalContentFooter(function (Model $record) {
                return view('chatter::filament.actions.follower-action', [
                    'record' => $record,
                ]);
            })
            ->action(function (Model $record, array $data) {
                $partner = null;
                $missingEmailPartners = [];

                try {
                    collect($data['partners'] ?? [])->each(function ($partnerId) use ($record, $data, &$missingEmailPartners, &$partner) {
                        $partner = static::followablePartners($record)->findOrFail($partnerId);

                        $record->addFollower($partner);

                        if (
                            ! empty($data['notify'])
                            && $data['notify']
                        ) {
                            if (empty($partner->email)) {
                                $missingEmailPartners[] = $partner->name;
                            } else {
                                $this->notifyFollower($record, $partner, $data);
                            }
                        }

                        // Refresh relation
                        try {
                            $record->unsetRelation('followers');
                        } catch (Throwable $e) {
                        }
                    });

                    if (count($missingEmailPartners)) {
                        $count = count($missingEmailPartners);
                        $key = $count > 1 ? 'multiple' : 'single';

                        Notification::make()
                            ->warning()
                            ->title(__('chatter::filament/resources/actions/chatter/follower-action.setup.actions.notification.partial_message.title'))
                            ->body(__('chatter::filament/resources/actions/chatter/follower-action.setup.actions.notification.partial_message.'.$key, [
                                'count' => $count,
                                'names' => implode(', ', $missingEmailPartners),
                            ])
                            )
                            ->send();
                    } else {
                        Notification::make()
                            ->success()
                            ->title(__('chatter::filament/resources/actions/chatter/follower-action.setup.actions.notification.success.title'))
                            ->body(__('chatter::filament/resources/actions/chatter/follower-action.setup.actions.notification.success.body'))
                            ->send();
                    }
                } catch (Throwable $e) {
                    info('Error adding followers', [
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString(),
                    ]);

                    Notification::make()
                        ->danger()
                        ->title(__('chatter::filament/resources/actions/chatter/follower-action.setup.actions.notification.error.title'))
                        ->body(__('chatter::filament/resources/actions/chatter/follower-action.setup.actions.notification.error.body', [
                            'partner' => $partner?->name ?? '',
                        ]))
                        ->send();
                }
            })
            ->label(__('chatter::filament/resources/actions/chatter/follower-action.setup.title'))
            ->hiddenLabel()
            ->modalHeading(__('chatter::filament/resources/actions/chatter/follower-action.setup.title'))
            ->after(function ($livewire) {
                if (method_exists($livewire, 'dispatch')) {
                    $livewire->dispatch('chatter.refresh');
                }
            })
            ->extraModalWindowAttributes(['class' => 'fi-chatter-modal'])
            ->modalSubmitAction(
                fn ($action) => $action
                    ->label(__('chatter::filament/resources/actions/chatter/follower-action.setup.submit-action-title'))
                    ->icon('heroicon-m-user-plus')
            );
    }

    /**
     * The partners the user may add as followers of the record: those the user reaches through the
     * partner ownership scope, plus the exceptions below. For a user with global record access,
     * every partner, as before.
     */
    public static function followablePartners(Model $record): Builder
    {
        return Partner::query()->where(ReachableRecord::ownedOrSelected(fn (): array => static::followableExceptionIds($record)));
    }

    /**
     * Partners a user with limited record access may still pick: those that already follow the
     * record, and the partners of active users, so a colleague can be added the way the activity
     * and mention pickers already list every colleague.
     *
     * @return array<int, int>
     */
    protected static function followableExceptionIds(Model $record): array
    {
        return [
            ...$record->followers()->pluck('partner_id')->all(),
            ...User::query()->where('is_active', true)->whereNotNull('partner_id')->pluck('partner_id')->all(),
        ];
    }

    private function notifyFollower(Model $record, Partner $partner, array $data): void
    {
        app(EmailService::class)->send(
            mailClass: FollowerMail::class,
            view: $this->getFollowerMailView(),
            payload: $this->preparePayload($record, $partner, $data),
        );
    }

    private function prepareResourceUrl(mixed $record): string
    {
        $resource = $this->getResource();

        if (! empty($resource)) {
            foreach (['view', 'edit'] as $page) {
                try {
                    return $resource::getUrl($page, ['record' => $record]);
                } catch (Throwable $e) {
                    continue;
                }
            }
        }

        return method_exists($record, 'getChatterResourceUrl') ? (string) $record->getChatterResourceUrl() : '';
    }

    /**
     * The mail to a new follower. It links to the record only when the follower can sign in to
     * the panel: a partner without a user account (a customer) gets no link to a page they
     * cannot open.
     */
    public function preparePayload(Model $record, Partner $partner, $data): array
    {
        $hasAccount = User::query()->where('partner_id', $partner->getKey())->exists();

        return [
            'record_url'     => $hasAccount ? $this->prepareResourceUrl($record) : '',
            'record_name'    => $recordName = $record->{$record->recordTitleAttribute} ?? $record->name,
            'model_name'     => $modelName = method_exists($record, 'getChatterModelLabel') ? $record->getChatterModelLabel() : __('chatter::traits/has-chatter.model-label'),
            'subject'        => __('chatter::filament/resources/actions/chatter/follower-action.setup.actions.mail.subject', [
                'model'      => $modelName,
                'department' => $recordName,
            ]),
            'note'           => $data['note'] ?? '',
            'to'             => [
                'address' => $partner->email,
                'name'    => $partner->name,
            ],
        ];
    }
}
