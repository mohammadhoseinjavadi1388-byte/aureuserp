<?php

namespace Webkul\Support\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class StateSeeder extends Seeder
{
    /**
     * Run the database seeds. A state that has a Persian name in the seed data (the provinces of
     * Iran) is stored under it when the installation is set up in Persian, the same rule the
     * migration that adds the provinces to older installs follows.
     */
    public function run(): void
    {
        $path = base_path('plugins/webkul/security/src/Data/states.json');

        if (File::exists($path)) {
            $states = json_decode(File::get($path), true);

            $usePersian = config('app.default_locale') === 'fa';

            $formattedStates = collect($states)->map(function ($state) use ($usePersian) {
                return [
                    'country_id' => (int) $state['country_id'] ?? null,
                    'name'       => $usePersian && filled($state['name_fa'] ?? null) ? (string) $state['name_fa'] : (string) $state['name'] ?? null,
                    'code'       => (string) $state['code'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            })->toArray();

            DB::table('states')->insert($formattedStates);
        }
    }
}
