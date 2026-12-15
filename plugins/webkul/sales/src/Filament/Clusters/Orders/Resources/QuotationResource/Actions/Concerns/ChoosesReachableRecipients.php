<?php

namespace Webkul\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Actions\Concerns;

use Webkul\Partner\Models\Partner;
use Webkul\Partner\Rules\ReachableRecord;
use Webkul\Sale\Models\Order;

/**
 * The e-mail recipients a user may choose for a quotation or order: the contacts the user
 * reaches through the contact ownership scope, the same list the contacts pages show, plus
 * the order's own customer, invoice address and delivery address. A user with global record
 * access sees every contact, as before.
 */
trait ChoosesReachableRecipients
{
    /**
     * @return array<int|string, string>
     */
    protected static function reachableRecipientOptions(Order $record): array
    {
        $reachable = Partner::query()
            ->ownership()
            ->orderBy('name')
            ->pluck('name', 'id');

        $ownPartners = Partner::query()
            ->whereKey(static::orderPartnerIds($record))
            ->pluck('name', 'id');

        return $ownPartners->union($reachable)->all();
    }

    /**
     * Server-side check of the submitted recipients: a Livewire request can post any id.
     */
    protected static function reachableRecipientRule(Order $record): ReachableRecord
    {
        return new ReachableRecord(Partner::class, static::orderPartnerIds($record));
    }

    /**
     * @return array<int, int>
     */
    protected static function orderPartnerIds(Order $record): array
    {
        return collect([
            $record->partner_id,
            $record->partner_invoice_id,
            $record->partner_shipping_id,
        ])
            ->filter()
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }
}
