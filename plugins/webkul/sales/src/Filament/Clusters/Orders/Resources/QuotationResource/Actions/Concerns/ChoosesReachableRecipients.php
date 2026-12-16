<?php

namespace Webkul\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Actions\Concerns;

use Illuminate\Support\Collection;
use Webkul\Partner\Enums\AccountType;
use Webkul\Partner\Models\Partner;
use Webkul\Partner\Rules\ReachableRecord;
use Webkul\Sale\Models\Order;

/**
 * The e-mail recipients a user may choose for a quotation or order: the contacts the user
 * reaches through the contact ownership scope, the same list the contacts pages show, plus
 * the order's own customer, invoice address and delivery address. A user with global record
 * access sees every contact, as before.
 *
 * Each option shows the contact's e-mail address next to the name, and a contact is listed
 * once per e-mail address: a user's own contact and the contact of the same user as an
 * employee share one address, so only the first is offered.
 */
trait ChoosesReachableRecipients
{
    /**
     * @return array<int|string, string>
     */
    protected static function reachableRecipientOptions(Order $record): array
    {
        $columns = ['id', 'name', 'email', 'sub_type'];

        $ownPartners = Partner::query()
            ->whereKey(static::orderPartnerIds($record))
            ->get($columns);

        $reachable = Partner::query()
            ->ownership()
            ->orderBy('name')
            ->get($columns);

        $partners = $ownPartners->concat($reachable)->unique('id')->values();

        $keptIds = static::firstPartnerPerEmail($partners, $ownPartners->modelKeys());

        return $partners
            ->filter(fn (Partner $partner): bool => blank($partner->email) || in_array($partner->getKey(), $keptIds, true))
            ->mapWithKeys(fn (Partner $partner): array => [
                $partner->getKey() => filled($partner->email) ? $partner->name.' ('.trim($partner->email).')' : $partner->name,
            ])
            ->all();
    }

    /**
     * The recipients the form starts with: the customer, or, when the customer has no e-mail
     * address, its contact people that have one. A company created from a lead keeps the
     * e-mail address on its contact person.
     *
     * @return array<int, int>
     */
    protected static function defaultRecipientIds(Order $record): array
    {
        $customer = $record->partner;

        if (! $customer) {
            return [];
        }

        if (filled($customer->email)) {
            return [(int) $customer->getKey()];
        }

        $contactIds = Partner::query()
            ->where('parent_id', $customer->getKey())
            ->where('account_type', '!=', AccountType::ADDRESS)
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->orderBy('id')
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();

        return $contactIds ?: [(int) $customer->getKey()];
    }

    /**
     * Server-side check of the submitted recipients: a Livewire request can post any id.
     */
    protected static function reachableRecipientRule(Order $record): ReachableRecord
    {
        return new ReachableRecord(Partner::class, static::orderPartnerIds($record));
    }

    /**
     * The order's customer, invoice address and delivery address, and the contact people the
     * form starts with.
     *
     * @return array<int, int>
     */
    protected static function orderPartnerIds(Order $record): array
    {
        return collect([
            $record->partner_id,
            $record->partner_invoice_id,
            $record->partner_shipping_id,
            ...static::defaultRecipientIds($record),
        ])
            ->filter()
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * The id of the contact kept for each e-mail address: one of the order's own contacts
     * first, then a customer or vendor contact before an employee one, then the oldest.
     *
     * @param  Collection<int, Partner>  $partners
     * @param  array<int, int|string>  $ownIds
     * @return array<int, int|string>
     */
    protected static function firstPartnerPerEmail(Collection $partners, array $ownIds): array
    {
        return $partners
            ->filter(fn (Partner $partner): bool => filled($partner->email))
            ->sortBy(fn (Partner $partner): array => [
                in_array($partner->getKey(), $ownIds, true) ? 0 : 1,
                $partner->sub_type === 'partner' ? 0 : 1,
                (int) $partner->getKey(),
            ])
            ->unique(fn (Partner $partner): string => mb_strtolower(trim((string) $partner->email)))
            ->map(fn (Partner $partner): int|string => $partner->getKey())
            ->values()
            ->all();
    }
}
