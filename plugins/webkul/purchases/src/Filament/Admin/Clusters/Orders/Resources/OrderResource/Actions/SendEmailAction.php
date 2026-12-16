<?php

namespace Webkul\Purchase\Filament\Admin\Clusters\Orders\Resources\OrderResource\Actions;

use Exception;
use Filament\Actions\Action;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Livewire\Component;
use Webkul\Account\Models\Partner;
use Webkul\Partner\Rules\ReachableRecord;
use Webkul\Purchase\Enums\OrderState;
use Webkul\Purchase\Facades\PurchaseOrder;
use Webkul\Purchase\Models\Order;
use Webkul\Purchase\Services\DocumentGenerator;

class SendEmailAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'purchases.orders.send-email';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(
                fn (Order $record) => $record->state === OrderState::DRAFT
                    ? __('purchases::filament/admin/clusters/orders/resources/order/actions/send-email.label')
                    : __('purchases::filament/admin/clusters/orders/resources/order/actions/send-email.resend-label')
            )
            ->schema(fn (Order $record) => [
                Select::make('vendors')
                    ->label(__('purchases::filament/admin/clusters/orders/resources/order/actions/send-email.form.fields.to'))
                    ->options(fn (): array => static::reachableVendorOptions($record))
                    ->rule(new ReachableRecord(Partner::class, [$record->partner_id]))
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->default([$record->partner_id]),

                TextInput::make('subject')
                    ->label(__('purchases::filament/admin/clusters/orders/resources/order/actions/send-email.form.fields.subject'))
                    ->required()
                    ->default(fn (): string => __('purchases::filament/admin/clusters/orders/resources/order/actions/send-email.form.defaults.subject', [
                        'name' => $record->name,
                    ])),

                MarkdownEditor::make('message')
                    ->label(__('purchases::filament/admin/clusters/orders/resources/order/actions/send-email.form.fields.message'))
                    ->required()
                    ->default(fn (): string => static::defaultMessage($record)),

                TextEntry::make('attachment')
                    ->label(__('chatter::filament/resources/actions/chatter/message-action.setup.form.fields.attachments'))
                    ->state(fn (): string => app(DocumentGenerator::class)->requestForQuotationFileName($record))
                    ->icon('heroicon-o-paper-clip')
                    ->extraAttributes(['class' => 'bridge-latin']),
            ])
            ->action(function (array $data, Order $record, Component $livewire) {
                try {
                    $record = PurchaseOrder::sendRFQ($record, $data);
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
                    ->title(__("purchases::filament/admin/clusters/orders/resources/order/actions/send-email.action.notification.{$status}.title"))
                    ->body(__("purchases::filament/admin/clusters/orders/resources/order/actions/send-email.action.notification.{$status}.body"))
                    ->status($status)
                    ->send();
            })
            ->color(
                fn (Order $record): string => $record->state === OrderState::DRAFT ? 'primary' : 'gray'
            )
            ->visible(fn (Order $record) => in_array($record->state, [
                OrderState::DRAFT,
                OrderState::SENT,
            ]));
    }

    /**
     * The e-mail text the dialog starts with, in the application language: the vendor, the
     * request for quotation, the signed links with which the vendor accepts or declines it,
     * and the name of the person who sends it.
     */
    protected static function defaultMessage(Order $record): string
    {
        $prefix = 'purchases::filament/admin/clusters/orders/resources/order/actions/send-email.form.defaults';

        $respondUrl = fn (string $action): string => URL::signedRoute('purchases.quotations.respond', [
            'order'  => $record->id,
            'action' => $action,
        ]);

        return implode("\n\n", [
            __($prefix.'.greeting', ['vendor' => $record->partner?->name]),
            __($prefix.'.body', ['name' => $record->name]),
            __($prefix.'.questions'),
            '['.__($prefix.'.accept').']('.$respondUrl('accept').') | ['.__($prefix.'.decline').']('.$respondUrl('decline').')',
            __($prefix.'.regards'),
            "--\n".Auth::user()?->name,
        ]);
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
