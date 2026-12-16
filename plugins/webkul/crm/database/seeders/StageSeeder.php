<?php

namespace Webkul\Crm\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Webkul\Security\Models\User;

class StageSeeder extends Seeder
{
    use MatchesTranslatedSeedNames;

    public function run(): void
    {
        $creator = User::find(1);

        $stages = [
            [
                'sort'   => 1,
                'name'   => 'New',
                'is_won' => false,
            ],
            [
                'sort'   => 2,
                'name'   => 'Qualified',
                'is_won' => false,
            ],
            [
                'sort'   => 3,
                'name'   => 'Proposition',
                'is_won' => false,
            ],
            [
                'sort'   => 4,
                'name'   => 'Won',
                'is_won' => true,
            ],
        ];

        foreach ($stages as $stage) {
            $values = [
                'sort'       => $stage['sort'],
                'is_won'     => $stage['is_won'],
                'creator_id' => $creator?->id,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $existingId = $this->seededRecordId('crm_stages', 'crm-stages', $stage['name']);

            if ($existingId) {
                DB::table('crm_stages')->where('id', $existingId)->update($values);

                continue;
            }

            DB::table('crm_stages')->insert(['name' => $stage['name'], ...$values]);
        }
    }
}
