<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('gamification_first_seen', function (Blueprint $table) {
            $table->id();

            $table->string('subject_table', 80)->comment('Table of the task or activity');
            $table->unsignedBigInteger('subject_id')->comment('Key of the task or activity');
            $table->date('deadline_on')->nullable()->comment('Earliest deadline the game ever saw on the record, as a calendar day in the game time zone');
            $table->foreignId('made_by_id')->nullable()->constrained('users')->nullOnDelete()->comment('Person who made the record, as it was when the game first saw it');

            $table->timestamps();

            $table->unique(['subject_table', 'subject_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gamification_first_seen');
    }
};
