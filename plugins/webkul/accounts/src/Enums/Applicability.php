<?php

namespace Webkul\Account\Enums;

use Filament\Support\Contracts\HasLabel;

enum Applicability: string implements HasLabel
{
    case ACCOUNT = 'accounts';

    case TAXES = 'taxes';

    case PRODUCTS = 'products';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::ACCOUNT  => __('accounts::enums/applicability.account'),
            self::TAXES    => __('accounts::enums/applicability.taxes'),
            self::PRODUCTS => __('accounts::enums/applicability.products'),
        };
    }

    /**
     * The label for a stored applicability value; unknown values are shown as stored.
     */
    public static function labelFor(?string $value): ?string
    {
        return self::tryFrom((string) $value)?->getLabel() ?? $value;
    }

    public static function options(): array
    {
        return [
            self::ACCOUNT->value  => __('accounts::enums/applicability.account'),
            self::TAXES->value    => __('accounts::enums/applicability.taxes'),
            self::PRODUCTS->value => __('accounts::enums/applicability.products'),
        ];
    }
}
