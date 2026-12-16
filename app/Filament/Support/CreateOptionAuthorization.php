<?php

namespace App\Filament\Support;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/**
 * The '+' button of a relationship select creates a record of the related model. It is shown
 * only to people who may create that record, so a view-only role cannot add tags, journals or
 * companies through a form it can edit. Models without a policy keep Filament's default.
 */
class CreateOptionAuthorization
{
    public const ACTION_NAME = 'createOption';

    public static function apply(Action $action): void
    {
        if ($action->getName() !== self::ACTION_NAME) {
            return;
        }

        $action->authorize(fn (mixed $component = null): bool => static::allows($component));
    }

    public static function allows(mixed $component): bool
    {
        if (! $component instanceof Select || ! $component->hasRelationship()) {
            return true;
        }

        $relatedModel = $component->getRelationship()->getRelated()::class;

        if (Gate::getPolicyFor($relatedModel) === null) {
            return true;
        }

        return Auth::user()?->can('create', $relatedModel) ?? false;
    }
}
