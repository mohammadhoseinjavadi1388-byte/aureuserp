<?php

namespace Webkul\Employee\Models;

use Webkul\Support\Models\Calendar as BaseCalendar;
use Webkul\Support\Models\Scopes\CompanyScope;

class Calendar extends BaseCalendar
{
    /**
     * The working calendar an employee of the company gets when none is chosen: the company's own
     * active calendar, otherwise the only active calendar that belongs to no company. Null when
     * neither exists, or when several active company-less calendars leave the choice open. A calendar
     * that has been switched off is never picked.
     */
    public static function defaultIdForCompany(?int $companyId): ?int
    {
        if ($companyId) {
            $companyCalendarId = static::query()
                ->withoutGlobalScope(CompanyScope::class)
                ->where('company_id', $companyId)
                ->where('is_active', true)
                ->orderBy('id')
                ->value('id');

            if ($companyCalendarId) {
                return (int) $companyCalendarId;
            }
        }

        $sharedCalendarIds = static::query()
            ->withoutGlobalScope(CompanyScope::class)
            ->whereNull('company_id')
            ->where('is_active', true)
            ->limit(2)
            ->pluck('id');

        return $sharedCalendarIds->count() === 1 ? (int) $sharedCalendarIds->first() : null;
    }
}
