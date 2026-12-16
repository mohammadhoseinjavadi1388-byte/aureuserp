<?php

namespace Webkul\Sale\Filament\Clusters\Orders\Resources\Concerns;

use BackedEnum;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use ReflectionMethod;
use UnitEnum;
use Webkul\Invoice\Models\Invoice;

/**
 * Authorizes the customer invoices that the sales screens show inside a quotation, an order
 * or a customer. Reading one needs the permission of that sales screen, for example
 * view_sale_order::invoice. Changing one also needs the matching permission of the Invoices
 * module, so a role that may only look at the invoices of its own orders sees them read-only.
 */
trait AuthorizesSalesInvoices
{
    /**
     * The Shield permission subject of this sales screen, for example sale_order::invoice.
     */
    abstract public static function getSalesInvoicePermissionSubject(): string;

    public static function getAuthorizationResponse(string|UnitEnum $action, ?Model $record = null): Response
    {
        if (static::shouldSkipAuthorization()) {
            return Response::allow();
        }

        $user = Filament::auth()->user();

        if (! $user) {
            return Response::deny();
        }

        $ability = match (true) {
            $action instanceof BackedEnum => (string) $action->value,
            $action instanceof UnitEnum   => $action->name,
            default                       => $action,
        };

        if (! $user->can(Str::snake($ability).'_'.static::getSalesInvoicePermissionSubject())) {
            return Response::deny();
        }

        if (in_array($ability, ['viewAny', 'view'], true)) {
            return Response::allow();
        }

        return static::getInvoiceModuleAuthorizationResponse($user, $ability, $record);
    }

    /**
     * Asks the Invoices module whether the user may make this change to a customer invoice.
     */
    protected static function getInvoiceModuleAuthorizationResponse(Model $user, string $ability, ?Model $record): Response
    {
        $policy = Gate::getPolicyFor(Invoice::class);

        if (! $policy || ! method_exists($policy, $ability)) {
            return Response::deny();
        }

        $arguments = $record ? [$user, $record] : [$user];

        if ((new ReflectionMethod($policy, $ability))->getNumberOfRequiredParameters() > count($arguments)) {
            return Response::deny();
        }

        return $policy->{$ability}(...$arguments) ? Response::allow() : Response::deny();
    }
}
