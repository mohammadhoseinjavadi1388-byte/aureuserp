<?php

namespace Webkul\Chatter\Support;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Throwable;
use Webkul\Chatter\Models\Attachment;
use Webkul\Security\Models\Scopes\OwnershipScope;
use Webkul\Security\Models\User;
use Webkul\Security\Traits\HasOwnershipScope;

/**
 * Who may open a module document that the chatter links on the private disk: a sent quotation,
 * a purchase order or an invoice PDF.
 *
 * The document controllers of the accounts, sales and purchases plugins answer the
 * /storage/{folder}/... links of those files. A file is served only when a chatter attachment
 * of a record type that really keeps documents in that folder links it, the person reaches the
 * record through its model's own query (the ownership scope applies, also the one that is not
 * global, such as the contacts' scope), and the person may view the record. An attachment row
 * on any other kind of record, such as a contact whose policy checks only the permission,
 * opens nothing.
 */
class DocumentAccess
{
    /**
     * Whether the person may open the file.
     *
     * @param  array<int, class-string<Model>>  $recordTypes  the chatter record classes that keep documents in the folder of the file
     * @param  Closure(Model, User): bool  $mayView  decides for a record the person reaches
     */
    public static function allows(mixed $user, string $filePath, array $recordTypes, Closure $mayView): bool
    {
        if (! $user instanceof User || $recordTypes === []) {
            return false;
        }

        $models = collect($recordTypes)
            ->mapWithKeys(fn (string $model): array => [(new $model)->getMorphClass() => $model]);

        $attachments = Attachment::query()
            ->where('file_path', $filePath)
            ->whereIn('messageable_type', $models->keys()->all())
            ->get(['messageable_type', 'messageable_id']);

        foreach ($attachments->groupBy('messageable_type') as $morphType => $rows) {
            $records = static::reachableRecords($models[$morphType], $rows->pluck('messageable_id')->all());

            if ($records->contains(fn (Model $record): bool => static::passes(fn (): bool => $mayView($record, $user)))) {
                return true;
            }
        }

        return false;
    }

    /**
     * The name a document is served under: the file name the chatter shows for it (the
     * original_file_name of an attachment of these record types that links the file), else the
     * stored file's own name. The stored name has lost what a file system path cannot carry,
     * such as the half-space and «#»; the shown name keeps it. A slash or a control character
     * cannot be part of it.
     *
     * @param  array<int, class-string<Model>>  $recordTypes  the chatter record classes that keep documents in the folder of the file
     */
    public static function downloadName(string $filePath, array $recordTypes): string
    {
        $morphTypes = collect($recordTypes)
            ->map(fn (string $model): string => (new $model)->getMorphClass())
            ->all();

        $name = $morphTypes === [] ? null : Attachment::query()
            ->where('file_path', $filePath)
            ->whereIn('messageable_type', $morphTypes)
            ->whereNotNull('original_file_name')
            ->where('original_file_name', '!=', '')
            ->orderBy('id')
            ->value('original_file_name');

        $name = is_string($name) ? trim((string) preg_replace('/[\x00-\x1F\x7F]/u', '', str_replace(['/', '\\'], '-', $name))) : '';

        return $name !== '' ? $name : basename($filePath);
    }

    /**
     * The records of the model with these keys that the person reaches through the model's own
     * query: its global scopes apply (the ownership scope of moves and orders among them), and an
     * ownership scope that is not global, such as the contacts' scope, is added.
     *
     * @param  class-string<Model>  $model
     * @param  array<int, int|string>  $keys
     * @return Collection<int, Model>
     */
    public static function reachableRecords(string $model, array $keys): Collection
    {
        try {
            $query = $model::query()->whereKey($keys);

            if (
                in_array(HasOwnershipScope::class, class_uses_recursive($model), true)
                && ! $model::hasGlobalScope(OwnershipScope::class)
            ) {
                $query->ownership();
            }

            return $query->get();
        } catch (Throwable) {
            return new Collection;
        }
    }

    /**
     * Whether a page of the admin panel shows the record to the person: a resource of the
     * record's model (or of a model that extends it) finds the record in its own query and allows
     * viewing it, as its view page checks. A resource nested under a parent resource, such as the
     * invoices of a sales order, is reached through a parent record that the parent resource finds
     * and allows viewing, as Filament resolves such a page.
     *
     * Without $acceptsResource every top-level resource counts and no nested one does; with it,
     * only the resources it accepts count.
     *
     * @param  (Closure(class-string): bool)|null  $acceptsResource
     */
    public static function shownInPanel(Model $record, ?Closure $acceptsResource = null): bool
    {
        $panel = Filament::getPanel('admin', isStrict: false);

        if (! $panel) {
            return false;
        }

        foreach ($panel->getResources() as $resource) {
            if (! is_a($resource::getModel(), $record::class, true)) {
                continue;
            }

            $isNested = $resource::getParentResourceRegistration() !== null;

            $isAccepted = $acceptsResource ? $acceptsResource($resource) : ! $isNested;

            if (! $isAccepted) {
                continue;
            }

            $isShown = static::passes(fn (): bool => $isNested
                ? static::shownUnderParent($resource, $record)
                : static::shownByResource($resource, $record));

            if ($isShown) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether a top-level resource finds the record and allows viewing it.
     *
     * @param  class-string  $resource
     */
    protected static function shownByResource(string $resource, Model $record): bool
    {
        if (! $resource::canAccess()) {
            return false;
        }

        $shownRecord = $resource::getRecordRouteBindingEloquentQuery()
            ->whereKey($record->getKey())
            ->first();

        return $shownRecord !== null && $resource::canView($shownRecord);
    }

    /**
     * Whether a nested resource shows the record under one of its parent records. Only one level
     * of nesting is followed, which is all the panel uses for module documents.
     *
     * @param  class-string  $resource
     */
    protected static function shownUnderParent(string $resource, Model $record): bool
    {
        $registration = $resource::getParentResourceRegistration();

        $parentResource = $registration->getParentResource();

        if ($parentResource::getParentResourceRegistration() !== null) {
            return false;
        }

        if (! $parentResource::canAccess() || ! $resource::canAccess()) {
            return false;
        }

        $parentRecords = $parentResource::getRecordRouteBindingEloquentQuery()
            ->whereHas(
                $registration->getRelationshipName(),
                fn (Builder $query): Builder => $query->whereKey($record->getKey()),
            )
            ->get();

        foreach ($parentRecords as $parentRecord) {
            if (! $parentResource::canView($parentRecord)) {
                continue;
            }

            $shownRecord = $resource::scopeEloquentQueryToParent($resource::getRecordRouteBindingEloquentQuery(), $parentRecord)
                ->whereKey($record->getKey())
                ->first();

            if ($shownRecord !== null && $resource::canView($shownRecord)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Runs one check. A check that fails, for example on the table of a module that is not
     * installed, opens nothing.
     *
     * @param  Closure(): bool  $check
     */
    protected static function passes(Closure $check): bool
    {
        try {
            return $check();
        } catch (Throwable) {
            return false;
        }
    }
}
