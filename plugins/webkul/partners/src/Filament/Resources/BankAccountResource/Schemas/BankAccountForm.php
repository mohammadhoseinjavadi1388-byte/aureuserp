<?php

namespace Webkul\Partner\Filament\Resources\BankAccountResource\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Webkul\Partner\Filament\Resources\BankResource;
use Webkul\Partner\Models\Partner;
use Webkul\Partner\Rules\ReachableRecord;

class BankAccountForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('account_number')
                    ->label(__('partners::filament/resources/bank-account.form.account-number'))
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                Toggle::make('can_send_money')
                    ->label(__('partners::filament/resources/bank-account.form.can-send-money'))
                    ->inline(false),
                Select::make('bank_id')
                    ->label(__('partners::filament/resources/bank-account.form.bank'))
                    ->relationship(
                        'bank',
                        'name',
                        modifyQueryUsing: fn (Builder $query, $state) => $query->withTrashed()
                            ->where(hide_deleted_unless_selected($state)),
                    )
                    ->getOptionLabelFromRecordUsing(function ($record): string {
                        return $record->name.($record->trashed() ? ' ('.__('Deleted').')' : '');
                    })
                    ->disableOptionWhen(function ($label) {
                        return str_contains($label, ' ('.__('Deleted').')');
                    })
                    ->required()
                    ->searchable()
                    ->preload()
                    ->createOptionForm(fn (Schema $schema) => BankResource::form($schema)),
                Select::make('partner_id')
                    ->label(__('partners::filament/resources/bank-account.form.account-holder'))
                    ->relationship(
                        'partner',
                        'name',
                        modifyQueryUsing: fn (Builder $query, ?Model $record, mixed $livewire): Builder => $query
                            ->where(ReachableRecord::ownedOrSelected(fn (): array => static::allowedHolderIds($record, $livewire))),
                    )
                    ->rule(fn (?Model $record, mixed $livewire): ReachableRecord => new ReachableRecord(Partner::class, static::allowedHolderIds($record, $livewire)))
                    ->validationMessages(ReachableRecord::selectMessages())
                    ->default(fn (mixed $livewire): mixed => static::pageHolderId($livewire))
                    ->required()
                    ->searchable()
                    ->preload(),
            ]);
    }

    /**
     * The account holders the form offers besides the partners the current user reaches, all
     * read on the server: the holder stored on the bank account being edited, the partner whose
     * page the form opens on, and the partner stored on the invoice or bill the account is created
     * from.
     *
     * @return array<int, mixed>
     */
    protected static function allowedHolderIds(?Model $record, mixed $livewire): array
    {
        $ids = [$record?->getAttribute('partner_id'), static::pageHolderId($livewire)];

        $pageRecord = static::pageRecord($livewire);

        if ($pageRecord instanceof Model && ! $pageRecord instanceof Partner) {
            $ids[] = $pageRecord->getAttribute('partner_id');
        }

        return $ids;
    }

    /**
     * The partner whose page the form opens on, such as the bank accounts page of a contact.
     */
    protected static function pageHolderId(mixed $livewire): mixed
    {
        $pageRecord = static::pageRecord($livewire);

        return $pageRecord instanceof Partner ? $pageRecord->getKey() : null;
    }

    protected static function pageRecord(mixed $livewire): ?Model
    {
        foreach (['getOwnerRecord', 'getRecord'] as $method) {
            if (! is_object($livewire) || ! method_exists($livewire, $method)) {
                continue;
            }

            $pageRecord = $livewire->{$method}();

            if ($pageRecord instanceof Model) {
                return $pageRecord;
            }
        }

        return null;
    }
}
