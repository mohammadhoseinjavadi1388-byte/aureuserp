<?php

namespace App\Providers;

use App\Filament\Forms\Components\JalaliDatePicker;
use App\Filament\Forms\Components\JalaliDateTimePicker;
use App\Filament\Infolists\Components\JalaliTextEntry;
use App\Filament\Support\View\Components\ButtonComponent;
use App\Filament\Tables\Columns\JalaliTextColumn;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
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

        $this->app->bind(DatePicker::class, JalaliDatePicker::class);

        $this->app->bind(DateTimePicker::class, JalaliDateTimePicker::class);
    }

    public function boot(): void
    {
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
