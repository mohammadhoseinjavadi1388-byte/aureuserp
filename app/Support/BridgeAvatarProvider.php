<?php

namespace App\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

class BridgeAvatarProvider implements AvatarProvider
{
    public const PLACEHOLDER = 'images/bridge-avatar.svg';

    /**
     * A record without a photo gets the grey Bridge person glyph, served by this app.
     * No name ever leaves the server for a third-party avatar service.
     */
    public function get(Model|Authenticatable $record): string
    {
        return asset(self::PLACEHOLDER);
    }
}
