<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The ledger used to keep an award from being written twice with a locking read on rows
     * that did not exist yet, which deadlocks under load. Two unique keys do that job now,
     * so the ledger only ever inserts: an award can be taken back once, and one record can
     * hold one award per rule, person and cycle. Rows written before this migration keep
     * an empty cycle and are left as they are.
     */
    public function up(): void
    {
        Schema::table('gamification_point_entries', function (Blueprint $table) {
            $table->unsignedInteger('cycle')->nullable()->after('reverses_id')->comment('How many earlier awards of this rule, record and person were taken back; empty on a reversal');

            $table->unique('reverses_id', 'gamification_point_entries_reverses_unique');
            $table->unique(['rule', 'subject_table', 'subject_id', 'user_id', 'cycle'], 'gamification_point_entries_award_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gamification_point_entries', function (Blueprint $table) {
            $table->dropUnique('gamification_point_entries_award_unique');
            $table->dropUnique('gamification_point_entries_reverses_unique');

            $table->dropColumn('cycle');
        });
    }
};
