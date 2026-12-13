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
        Schema::create('gamification_point_entries', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete()->comment('Person credited');
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->unsignedBigInteger('team_id')->nullable()->index()->comment('Sales team at the time of the event');
            $table->string('rule', 40)->comment('PointRule value');
            $table->integer('points')->comment('Signed: a reversal carries the negative of its award');
            $table->decimal('amount', 15, 4)->nullable()->comment('Money behind the event, in company currency');
            $table->string('subject_table', 80)->comment('Table of the business record');
            $table->unsignedBigInteger('subject_id')->comment('Key of the business record');
            $table->string('subject_label')->nullable()->comment('Readable reference, e.g. the invoice number');
            $table->foreignId('reverses_id')->nullable()->constrained('gamification_point_entries')->cascadeOnDelete()->comment('The award this row takes back');
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete()->comment('Person whose action triggered the row');
            $table->date('occurred_on')->comment('Calendar day in the game time zone');
            $table->json('meta')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'occurred_on']);
            $table->index(['rule', 'subject_table', 'subject_id']);
            $table->index(['company_id', 'occurred_on']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gamification_point_entries');
    }
};
