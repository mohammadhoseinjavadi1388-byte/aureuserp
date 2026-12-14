<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The earliest deadline the game keeps also needs to say when it was written down and by
     * whom: a deadline the assignee typed in just before closing a task is no deadline at all.
     * Rows written before this migration keep both columns empty and are judged as before.
     */
    public function up(): void
    {
        Schema::table('gamification_first_seen', function (Blueprint $table) {
            $table->timestamp('deadline_noted_at')->nullable()->after('deadline_on')->comment('When the earliest deadline was first filled in or last moved earlier');
            $table->foreignId('deadline_set_by_id')->nullable()->after('deadline_noted_at')->constrained('users')->nullOnDelete()->comment('Person logged in when the earliest deadline was filled in or moved earlier; empty when nobody was');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gamification_first_seen', function (Blueprint $table) {
            $table->dropForeign(['deadline_set_by_id']);
            $table->dropColumn(['deadline_noted_at', 'deadline_set_by_id']);
        });
    }
};
