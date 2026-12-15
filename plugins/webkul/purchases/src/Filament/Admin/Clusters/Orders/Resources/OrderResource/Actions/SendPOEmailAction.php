<?php

namespace Webkul\Purchase\Filament\Admin\Clusters\Orders\Resources\OrderResource\Actions;

use App\Support\JalaliDate;
use Exception;
use Filament\Actions\Action;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Webkul\Account\Models\Partner;
use Webkul\Partner\Rules\ReachableRecord;
use Webkul\Purchase\Enums\OrderState;
use Webkul\Purchase\Facades\PurchaseOrder;
use Webkul\Purchase\Models\Order;
use Webkul\Purchase\Services\DocumentGenerator;

class SendPOEmailAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'purchases.orders.send-po-email';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(fn (Order $record) => __('purchases::filament/admin/clusters/orders/resources/order/actions/send-po-email.label'))
            ->schema(fn (Order $record) => [
                Select::make('vendors')
                    ->label(__('purchases::filament/admin/clusters/orders/resources/order/actions/send-po-email.form.fields.to'))
                    ->options(fn (): array => static::reachableVendorOptions($record))
                    ->rule(new ReachableRecord(Partner::class, [$record->partner_id]))
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->default([$record->partner_id]),

                TextInput::make('subject')
                    ->label(__('purchases::filament/admin/clusters/orders/resources/order/actions/send-po-email.form.fields.subject'))
                    ->required()
                    ->default(fn (): string => __('purchases::filament/admin/clusters/orders/resources/order/actions/send-po-email.form.defaults.subject', [
                        'name' => $record->name,
                    ])),

                MarkdownEditor::make('message')
                    ->label(__('purchases::filament/admin/clusters/orders/resources/order/actions/send-po-email.form.fields.message'))
                    ->required()
                    ->default(fn (): string => static::defaultMessage($record)),

                TextEntry::make('attachment')
                    ->label(__('chatter::filament/resources/actions/chatter/message-action.setup.form.fields.attachments'))
                    ->state(fn (): string => app(DocumentGenerator::class)->purchaseOrderFileName($record))
                    ->icon('heroicon-o-paper-clip')
                    ->extraAttributes(['class' => 'bridge-latin']),
            ])
            ->action(function (array $data, Order $record, Component $livewire) {
                try {
                    $record = PurchaseOrder::sendPurchaseOrder($record, $data);
                } catch (Exception $e) {
                    Notification::make()
                        ->body($e->getMessage())
                        ->danger()
                        ->send();

                    return;
                }

                $livewire->updateForm();

                $missing = PurchaseOrder::countVendorsWithoutEmail($data['vendors']);

                $status = match (true) {
                    $missing === count($data['vendors']) => 'danger',
                    $missing === 0                       => 'success',
                    default                              => 'warning',
                };

                Notification::make()
                    ->title(__("purchases::filament/admin/clusters/orders/resources/order/actions/send-po-email.action.notification.{$status}.title"))
                    ->body(__("purchases::filament/admin/clusters/orders/resources/order/actions/send-po-email.action.notification.{$status}.body"))
                    ->status($status)
                    ->send();
            })
            ->color(fn (Order $record): string => $record->state === OrderState::DRAFT ? 'primary' : 'gray')
            ->visible(fn (Order $record) => $record->state == OrderState::PURCHASE);
    }

    /**
     * The e-mail text the dialog starts with, in the application language: the vendor, the
     * order and its amount, the expected receipt date when the order has one, and the name of
     * the person who sends it.
     */
    protected static function defaultMessage(Order $record): string
    {
        $prefix = 'purchases::filament/admin/clusters/orders/resources/order/actions/send-po-email.form.defaults';

        $plannedAt = $record->planned_at;

        return implode("\n\n", array_filter([
            __($prefix.'.greeting', ['vendor' => $record->partner?->name]),
            __($prefix.'.body', [
                'name'   => $record->name,
                'amount' => money((float) $record->total_amount, $record->currency?->name),
            ]),
            $plannedAt
                ? __($prefix.'.receipt', [
                    'date' => JalaliDate::isActive() ? JalaliDate::format($plannedAt, 'Y/m/d') : $plannedAt->format('Y-m-d'),
                ])
                : null,
            __($prefix.'.acknowledge'),
            __($prefix.'.regards'),
            "--\n".Auth::user()?->name,
        ]));
    }

    /**
     * The vendors a user may e-mail: the contacts the user reaches through the contact
     * ownership scope, plus the order's own vendor. A user with global record access sees
     * every contact, as before. The submitted ids are checked again by ReachableRecord,
     * because a Livewire request can post any id.
     *
     * @return array<int|string, string>
     */
    protected static function reachableVendorOptions(Order $record): array
    {
        $label = fn (Partner $partner): string => $partner->email
            ? "{$partner->name} <{$partner->email}>"
            : $partner->name;

        $ownVendor = Partner::query()
            ->whereKey($record->partner_id)
            ->get()
            ->mapWithKeys(fn (Partner $partner): array => [$partner->id => $label($partner)]);

        $reachable = Partner::query()
            ->ownership()
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Partner $partner): array => [$partner->id => $label($partner)]);

        return $ownVendor->union($reachable)->all();
    }
}
