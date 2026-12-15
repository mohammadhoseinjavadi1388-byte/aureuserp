<?php

namespace Webkul\Account\Filament\Resources\InvoiceResource\Actions\Concerns;

use Illuminate\Support\Str;
use Webkul\Account\Enums\MoveType;
use Webkul\Account\Models\Move;

/**
 * The document actions (confirm, cancel, reset to draft, pay) are shared by customer invoices,
 * vendor bills, credit notes, refunds and journal entries. Their labels and messages name the
 * kind of document they act on, so a bill is never called an invoice.
 */
trait NamesDocumentKind
{
    /**
     * The lang key suffix for the kind of document: invoice, bill, credit-note, refund or entry.
     */
    protected static function documentKind(?Move $record): string
    {
        return match ($record?->move_type) {
            MoveType::OUT_INVOICE, MoveType::OUT_RECEIPT => 'invoice',
            MoveType::IN_INVOICE, MoveType::IN_RECEIPT   => 'bill',
            MoveType::OUT_REFUND                         => 'credit-note',
            MoveType::IN_REFUND                          => 'refund',
            default                                      => 'entry',
        };
    }

    /**
     * The file name, without its extension, a document's PDF is downloaded and mailed under:
     * its kind and its number (bill-bill-2026-00001), so a bill, credit note or refund is
     * never saved as invoice-....pdf.
     */
    protected static function documentFileName(Move $record): string
    {
        $kind = static::documentKind($record);

        return Str::slug($kind.'-'.str_replace('/', '-', (string) $record->name)) ?: $kind;
    }
}
