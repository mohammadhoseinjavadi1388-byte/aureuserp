<?php

namespace Webkul\Crm\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Webkul\Security\Models\User;

class LostReasonSeeder extends Seeder
{
    use MatchesTranslatedSeedNames;

    public function run(): void
    {
        $creator = User::find(1);

        foreach (['Too expensive', 'Not enough stock', 'No resources or skills available'] as $name) {
            $values = [
                'creator_id' => $creator?->id,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $existingId = $this->seededRecordId('crm_lost_reasons', 'crm-lost-reasons', $name);

            if ($existingId) {
                DB::table('crm_lost_reasons')->where('id', $existingId)->update($values);

                continue;
            }

            DB::table('crm_lost_reasons')->insert(['name' => $name, ...$values]);
        }
    }
}
