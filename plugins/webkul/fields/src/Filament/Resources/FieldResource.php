<?php

namespace Webkul\Field\Filament\Resources;

use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Webkul\Field\Filament\Resources\FieldResource\Pages\CreateField;
use Webkul\Field\Filament\Resources\FieldResource\Pages\EditField;
use Webkul\Field\Filament\Resources\FieldResource\Pages\ListFields;
use Webkul\Field\Filament\Resources\FieldResource\Schemas\FieldForm;
use Webkul\Field\Filament\Resources\FieldResource\Tables\FieldsTable;
use Webkul\Field\Filament\Traits\HasCustomFields;
use Webkul\Field\Models\Field;
use Webkul\Support\Enums\NavigationGroup;

class FieldResource extends Resource
{
    protected static ?string $model = Field::class;

    protected static ?int $navigationSort = 5;

    public static function getModelLabel(): string
    {
        return __('fields::filament/resources/field.model-label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('fields::filament/resources/field.navigation.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('fields::filament/resources/field.navigation.title');
    }

    public static function getNavigationGroup(): string|\UnitEnum
    {
        return NavigationGroup::Setting;
    }

    public static function form(Schema $schema): Schema
    {
        return FieldForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FieldsTable::configure($table);
    }

    protected static function adminPanelResources(): array
    {
        return Filament::getPanel('admin')->getResources();
    }

    /**
     * The resources a field can be added to, keyed by model class and labelled with the
     * resource's translated label. Without a plugin the plugin name is added to each label,
     * so resources of different plugins that share a name can be told apart, unless the
     * plugin is named like the resource, as in «محصولات».
     *
     * @return array<class-string, string>
     */
    public static function getCustomizableResourceOptions(?string $plugin = null): array
    {
        return collect(static::customizableResources())
            ->when(filled($plugin), fn ($resources) => $resources->filter(
                fn ($resource) => static::resourcePluginDirectory($resource) === $plugin
            ))
            ->mapWithKeys(fn ($resource) => [$resource::getModel() => filled($plugin)
                ? static::resourceLabel($resource)
                : static::resourceLabelWithPlugin($resource),
            ])
            ->sort()
            ->toArray();
    }

    /**
     * The resource's label followed by its plugin's name in parentheses, or the label alone when both read the same.
     */
    protected static function resourceLabelWithPlugin(string $resource): string
    {
        $label = static::resourceLabel($resource);

        $pluginLabel = static::pluginLabel(static::resourcePluginDirectory($resource));

        if (Str::lower(Str::squish($label)) === Str::lower(Str::squish($pluginLabel))) {
            return $label;
        }

        return "{$label} ({$pluginLabel})";
    }

    /**
     * The translated name of a plugin folder, taken from the plugin manager's plugin names,
     * then from this plugin's own list, and otherwise built from the folder name.
     */
    public static function pluginLabel(string $plugin): string
    {
        foreach ([
            "plugin-manager::filament/resources/plugin.names.{$plugin}",
            "fields::filament/resources/field.plugin-names.{$plugin}",
        ] as $key) {
            $label = __($key);

            if (is_string($label) && $label !== $key) {
                return $label;
            }
        }

        return str($plugin)->headline()->toString();
    }

    public static function customizableResources(): array
    {
        static $resources = null;

        return $resources ??= collect(static::adminPanelResources())
            ->filter(fn ($resource) => static::isCustomizableResource($resource))
            ->values()
            ->all();
    }

    protected static function isCustomizableResource(string $resource): bool
    {
        return is_subclass_of($resource, Resource::class)
            && in_array(HasCustomFields::class, class_uses_recursive($resource), true)
            && static::resourcePluginIsAvailable($resource)
            && static::resourceRendersCustomFields($resource);
    }

    protected static function resourcePluginIsAvailable(string $resource): bool
    {
        return ! in_array(static::resourcePluginDirectory($resource), static::disabledPluginDirectories(), true);
    }

    protected static function disabledPluginDirectories(): array
    {
        static $directories = null;

        return $directories ??= DB::table('plugins')
            ->where(fn ($query) => $query->where('is_installed', false)->orWhere('is_active', false))
            ->pluck('name')
            ->all();
    }

    public static function resourcePluginDirectory(string $resource): string
    {
        static $cache = [];

        if (! array_key_exists($resource, $cache)) {
            $file = (string) (new \ReflectionClass($resource))->getFileName();

            $cache[$resource] = preg_match('#/plugins/webkul/([^/]+)/#', $file, $matches) ? $matches[1] : '';
        }

        return $cache[$resource];
    }

    /**
     * Whether the form() this resource actually runs appends its own custom fields.
     *
     * A resource whose form() hands off to another resource's form() renders that
     * resource's model, so fields registered against this one never show up.
     */
    protected static function resourceRendersCustomFields(string $resource): bool
    {
        static $cache = [];

        if (array_key_exists($resource, $cache)) {
            return $cache[$resource];
        }

        if (! method_exists($resource, 'form')) {
            return $cache[$resource] = false;
        }

        $method = new \ReflectionMethod($resource, 'form');

        $file = $method->getFileName();

        if ($file === false || ! is_readable($file)) {
            return $cache[$resource] = false;
        }

        $body = implode('', array_slice(
            file($file),
            $method->getStartLine() - 1,
            $method->getEndLine() - $method->getStartLine() + 1,
        ));

        return $cache[$resource] = str_contains($body, 'getCustomFormFields')
            || str_contains($body, 'mergeCustomFormFields');
    }

    /**
     * The resource's translated plural model label, which also tells apart resources that
     * share a singular label, such as orders and orders to invoice.
     */
    protected static function resourceLabel(string $resource): string
    {
        $label = $resource::getPluralModelLabel();

        return filled($label)
            ? Str::ucfirst($label)
            : str(class_basename($resource))->beforeLast('Resource')->headline()->toString();
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListFields::route('/'),
            'create' => CreateField::route('/create'),
            'edit'   => EditField::route('/{record}/edit'),
        ];
    }
}
