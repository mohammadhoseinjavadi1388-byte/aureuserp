<?php

namespace App\Filament\Support;

use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Throwable;

/**
 * A module's top-bar item opens its dashboard of charts. Under the dashboard's title sits a
 * row of links to the lists where the daily work happens (the pipeline, the quotations, the
 * tasks, the invoices), so every dashboard answers "where can I go". Each link is shown only
 * when its resource is in the panel and the person may open it, and it carries the
 * resource's own translated navigation label. Modules that are not installed show nothing.
 */
class DashboardQuickLinks
{
    /**
     * Dashboard page class => the resources of its work lists, most used first.
     *
     * @var array<class-string, array<int, class-string>>
     */
    public const LINKS = [
        'Webkul\Crm\Filament\Pages\CRMDashboard' => [
            'Webkul\Crm\Filament\Clusters\Sales\Resources\OpportunityResource',
            'Webkul\Crm\Filament\Clusters\Leads\Resources\LeadResource',
            'Webkul\Crm\Filament\Clusters\Sales\Resources\ActivityResource',
            'Webkul\Crm\Filament\Clusters\Sales\Resources\QuotationResource',
        ],
        'Webkul\Sale\Filament\Pages\SalesDashboard' => [
            'Webkul\Sale\Filament\Clusters\Orders\Resources\QuotationResource',
            'Webkul\Sale\Filament\Clusters\Orders\Resources\OrderResource',
            'Webkul\Sale\Filament\Clusters\Orders\Resources\CustomerResource',
            'Webkul\Sale\Filament\Clusters\ToInvoice\Resources\OrderToInvoiceResource',
        ],
        'Webkul\Project\Filament\Pages\Dashboard' => [
            'Webkul\Project\Filament\Resources\TaskResource',
            'Webkul\Project\Filament\Resources\ProjectResource',
        ],
        'Webkul\Invoice\Filament\Pages\Invoices' => [
            'Webkul\Invoice\Filament\Clusters\Customers\Resources\InvoiceResource',
            'Webkul\Invoice\Filament\Clusters\Vendors\Resources\BillResource',
            'Webkul\Invoice\Filament\Clusters\Customers\Resources\PaymentResource',
            'Webkul\Invoice\Filament\Clusters\Customers\Resources\CustomerResource',
        ],
        'Webkul\Purchase\Filament\Admin\Pages\Purchases' => [
            'Webkul\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationResource',
            'Webkul\Purchase\Filament\Admin\Clusters\Orders\Resources\PurchaseOrderResource',
            'Webkul\Purchase\Filament\Admin\Clusters\Orders\Resources\VendorResource',
        ],
        'Webkul\Recruitment\Filament\Pages\Recruitments' => [
            'Webkul\Recruitment\Filament\Clusters\Applications\Resources\JobByPositionResource',
            'Webkul\Recruitment\Filament\Clusters\Applications\Resources\ApplicantResource',
        ],
        'Webkul\PointOfSale\Filament\Admin\Pages\Dashboard' => [
            'Webkul\PointOfSale\Filament\Admin\Clusters\Orders\Resources\OrderResource',
            'Webkul\PointOfSale\Filament\Admin\Clusters\Orders\Resources\SessionResource',
        ],
        'Webkul\Website\Filament\Admin\Pages\WebsiteDashboard' => [
            'Webkul\Website\Filament\Admin\Resources\PageResource',
        ],
    ];

    public static function register(): void
    {
        foreach (array_keys(static::LINKS) as $dashboard) {
            FilamentView::registerRenderHook(
                PanelsRenderHook::PAGE_HEADER_WIDGETS_BEFORE,
                fn (): Htmlable => static::render($dashboard),
                scopes: $dashboard,
            );
        }
    }

    /**
     * @param  class-string  $dashboard
     */
    public static function render(string $dashboard): Htmlable
    {
        $links = static::linksFor($dashboard);

        if ($links === []) {
            return new HtmlString('');
        }

        return new HtmlString(view('filament.components.dashboard-quick-links', [
            'links' => $links,
        ])->render());
    }

    /**
     * @param  class-string  $dashboard
     * @return array<int, array{label: string, url: string, icon: string|BackedEnum|null}>
     */
    public static function linksFor(string $dashboard): array
    {
        $panelResources = Filament::getCurrentPanel()?->getResources() ?? [];

        $links = [];

        foreach (static::LINKS[$dashboard] ?? [] as $resource) {
            if (! in_array($resource, $panelResources, true) || ! is_subclass_of($resource, Resource::class)) {
                continue;
            }

            try {
                if (! $resource::canAccess()) {
                    continue;
                }

                $icon = $resource::getNavigationIcon();

                $links[] = [
                    'label' => strip_tags((string) $resource::getNavigationLabel()),
                    'url'   => $resource::getUrl('index'),
                    'icon'  => ($icon instanceof Htmlable) ? null : $icon,
                ];
            } catch (Throwable) {
                continue;
            }
        }

        return $links;
    }
}
