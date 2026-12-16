<?php

namespace App\Providers;

use App\Filament\Forms\Components\JalaliDatePicker;
use App\Filament\Forms\Components\JalaliDateTimePicker;
use App\Filament\Infolists\Components\JalaliTextEntry;
use App\Filament\QueryBuilder\Operators\JalaliIsAfterOperator;
use App\Filament\QueryBuilder\Operators\JalaliIsBeforeOperator;
use App\Filament\QueryBuilder\Operators\JalaliIsDateOperator;
use App\Filament\Support\CreateOptionAuthorization;
use App\Filament\Support\DashboardQuickLinks;
use App\Filament\Support\View\Components\ButtonComponent;
use App\Filament\Tables\Columns\JalaliTextColumn;
use App\Filament\Tables\Columns\Summarizers\PersianAverage;
use App\Filament\Tables\Columns\Summarizers\PersianSum;
use App\Filament\Tables\Grouping\JalaliGroup;
use App\Support\JalaliDate;
use App\Support\Pdf\RtlPdf;
use App\Support\PersianMoney;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Infolists\Components\TextEntry;
use Filament\QueryBuilder\Constraints\DateConstraint\Operators\IsAfterOperator;
use Filament\QueryBuilder\Constraints\DateConstraint\Operators\IsBeforeOperator;
use Filament\QueryBuilder\Constraints\DateConstraint\Operators\IsDateOperator;
use Filament\Schemas\Schema;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Support\Facades\FilamentView;
use Filament\Support\View\Components\ButtonComponent as BaseButtonComponent;
use Filament\Tables\Columns\Summarizers\Average;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\HtmlString;
use Illuminate\Support\ServiceProvider;
use Webkul\Security\Models\User;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Date-time columns and entries without their own format: no seconds.
     */
    protected const DATE_TIME_DISPLAY_FORMAT = 'M j, Y H:i';

    /**
     * The digit-rewriting script, read once per process.
     */
    protected ?string $latinDigitInputScript = null;

    public function register(): void
    {
        $this->app->bind(Authenticatable::class, User::class);

        $this->app->bind(BaseButtonComponent::class, ButtonComponent::class);

        $this->app->bind(TextColumn::class, JalaliTextColumn::class);

        $this->app->bind(TextEntry::class, JalaliTextEntry::class);

        $this->app->bind(DatePicker::class, JalaliDatePicker::class);

        $this->app->bind(DateTimePicker::class, JalaliDateTimePicker::class);

        $this->app->bind(Group::class, JalaliGroup::class);

        $this->app->bind(Sum::class, PersianSum::class);

        $this->app->bind(Average::class, PersianAverage::class);

        $this->app->bind(IsAfterOperator::class, JalaliIsAfterOperator::class);

        $this->app->bind(IsBeforeOperator::class, JalaliIsBeforeOperator::class);

        $this->app->bind(IsDateOperator::class, JalaliIsDateOperator::class);

        $this->app->scoped(PersianMoney::class);

        $this->app->bind('dompdf.wrapper', fn (Application $app): RtlPdf => new RtlPdf($app['dompdf'], $app['config'], $app['files'], $app['view']));
    }

    public function boot(): void
    {
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        FilamentTimezone::set(fn (): string => JalaliDate::displayTimezone());

        Table::configureUsing(fn (Table $table) => $table
            ->defaultNumberLocale(fn (): ?string => $this->numberLocale())
            ->defaultDateTimeDisplayFormat(self::DATE_TIME_DISPLAY_FORMAT));

        Schema::configureUsing(fn (Schema $schema) => $schema
            ->defaultNumberLocale(fn (): ?string => $this->numberLocale())
            ->defaultDateTimeDisplayFormat(self::DATE_TIME_DISPLAY_FORMAT));

        Action::configureUsing(fn (Action $action) => CreateOptionAuthorization::apply($action));

        FileUpload::configureUsing(fn (FileUpload $upload) => $upload->placeholder(
            fn (FileUpload $component): ?string => $component->isDisabled() ? null : $this->fileUploadPlaceholder(),
        ));

        FilamentView::registerRenderHook(
            PanelsRenderHook::BODY_END,
            fn (): HtmlString => $this->latinDigitInputScript(),
        );

        DashboardQuickLinks::register();
    }

    /**
     * Rewrites Persian and Arabic-Indic digits typed into panel inputs to Latin digits, so a
     * phone number typed on a Persian keyboard passes validation and is stored in Latin
     * (resources/js/filament/latin-digit-input.js, inlined: it needs no build step).
     */
    protected function latinDigitInputScript(): HtmlString
    {
        $path = resource_path('js/filament/latin-digit-input.js');

        $this->latinDigitInputScript ??= is_file($path) ? '<script>'.file_get_contents($path).'</script>' : '';

        return new HtmlString($this->latinDigitInputScript);
    }

    /**
     * The drop zone's prompt. The upload widget's own Persian text says "search" where it
     * means "choose"; this one comes from the app's language files in every locale. A field
     * that sets its own placeholder keeps it, because it is set after this default.
     */
    protected function fileUploadPlaceholder(): string
    {
        return __('admin.file-upload.placeholder', [
            'action' => '<span class="filepond--label-action">'.e(__('admin.file-upload.choose')).'</span>',
        ]);
    }

    /**
     * In Persian, numbers and money are written with Latin digit characters and the font
     * draws them as Persian, so copy-paste and exports stay Latin (the Bridge digit rule).
     * The locale is read when a table or form renders, after the request's language is known.
     */
    protected function numberLocale(): ?string
    {
        return JalaliDate::isActive() ? 'fa-u-nu-latn' : null;
    }
}
