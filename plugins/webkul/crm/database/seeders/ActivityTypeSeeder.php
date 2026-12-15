<?php

namespace Webkul\Crm\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Schema;
use Webkul\Security\Models\User;
use Webkul\Support\Enums\ActivityChainingType;
use Webkul\Support\Enums\ActivityDecorationType;
use Webkul\Support\Enums\ActivityDelayFrom;
use Webkul\Support\Enums\ActivityDelayUnit;
use Webkul\Support\Enums\ActivityTypeAction;

class ActivityTypeSeeder extends Seeder
{
    use MatchesTranslatedSeedNames;

    public function run(): void
    {
        $this->mergeCopiesOfSharedTypes();

        if ($this->seededRecordId('activity_types', 'activity-types', 'Email', ['plugin' => 'support'])) {
            return;
        }

        if ($this->seededRecordId('activity_types', 'activity-types', 'Email', ['plugin' => 'crm'])) {
            return;
        }

        DB::table('activity_types')->insert(
            [
                'plugin'                 => 'crm',
                'name'                   => 'Email',
                'sort'                   => 1,
                'delay_count'            => 0,
                'triggered_next_type_id' => null,
                'default_user_id'        => null,
                'creator_id'             => User::find(1)?->id,
                'delay_unit'             => ActivityDelayUnit::DAYS->value,
                'delay_from'             => ActivityDelayFrom::CURRENT_DATE->value,
                'icon'                   => 'heroicon-o-envelope',
                'decoration_type'        => ActivityDecorationType::ALERT->value,
                'chaining_type'          => ActivityChainingType::SUGGEST->value,
                'category'               => ActivityTypeAction::DEFAULT->value,
                'summary'                => 'Email',
                'is_active'              => true,
                'created_at'             => now(),
                'updated_at'             => now(),
            ],
        );
    }

    /**
     * Fold a crm copy of a type the support plugin already seeds into the shared type. A copy matches by name,
     * also when one of the two was translated by erp:localize-data and the other still has its English name.
     */
    protected function mergeCopiesOfSharedTypes(): void
    {
        $sharedTypes = DB::table('activity_types')
            ->where('plugin', 'support')
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->pluck('name', 'id');

        $shared = [];

        foreach ($sharedTypes as $sharedId => $sharedName) {
            foreach ($this->namesOfSharedType((string) $sharedName) as $name) {
                $shared[$name] ??= (int) $sharedId;
            }
        }

        $copies = DB::table('activity_types')->where('plugin', 'crm')->whereIn('name', array_keys($shared))->pluck('name', 'id');

        foreach ($copies as $copyId => $name) {
            $sharedId = $shared[$name];

            DB::table('chatter_messages')->where('activity_type_id', $copyId)->update(['activity_type_id' => $sharedId]);
            DB::table('activity_plan_templates')->where('activity_type_id', $copyId)->update(['activity_type_id' => $sharedId]);
            DB::table('activity_types')->where('triggered_next_type_id', $copyId)->update(['triggered_next_type_id' => $sharedId]);

            if (Schema::hasTable('crm_activity_logs')) {
                DB::table('crm_activity_logs')->where('activity_type_id', $copyId)->update(['activity_type_id' => $sharedId]);
            }

            DB::table('activity_type_suggestions')
                ->where('activity_type_id', $copyId)
                ->orWhere('suggested_activity_type_id', $copyId)
                ->delete();

            DB::table('activity_types')->where('id', $copyId)->delete();
        }
    }

    /**
     * Every name a shared type may carry: its English seeded name and that name's translations.
     *
     * @return list<string>
     */
    protected function namesOfSharedType(string $name): array
    {
        $originals = Lang::get('plugin-manager::master-data.activity-types', [], 'en');

        foreach (is_array($originals) ? $originals : [] as $original) {
            $names = $this->seededNames('activity-types', (string) $original);

            if (in_array($name, $names, true)) {
                return $names;
            }
        }

        return [$name];
    }
}
