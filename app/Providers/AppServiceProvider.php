<?php

namespace App\Providers;

use App\Filament\Infolists\Components\JalaliTextEntry;
use App\Filament\Support\View\Components\ButtonComponent;
use App\Filament\Tables\Columns\JalaliTextColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Support\View\Components\ButtonComponent as BaseButtonComponent;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Webkul\Security\Models\User;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(Authenticatable::class, User::class);

        $this->app->bind(BaseButtonComponent::class, ButtonComponent::class);

        $this->app->bind(TextColumn::class, JalaliTextColumn::class);

        $this->app->bind(TextEntry::class, JalaliTextEntry::class);
    }

    public function boot(): void
    {
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
