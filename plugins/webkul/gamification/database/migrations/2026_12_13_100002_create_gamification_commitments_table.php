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
        Schema::create('gamification_commitments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->date('day')->comment('Calendar day in the game time zone');
            $table->unsignedTinyInteger('position')->comment('1 to 3');
            $table->string('title');
            $table->string('source_table', 80)->nullable()->comment('Table of the ERP record this commitment points at, if any');
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('status', 20)->default('open')->comment('CommitmentStatus value');
            $table->timestamp('done_at')->nullable();
            $table->boolean('is_verified')->default(false)->comment('Finished by an event the ERP recorded, not by a tick');
            $table->foreignId('carried_from_id')->nullable()->constrained('gamification_commitments')->nullOnDelete();

            $table->timestamps();

            $table->unique(['user_id', 'day', 'position']);
            $table->index(['source_table', 'source_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gamification_commitments');
    }
};
