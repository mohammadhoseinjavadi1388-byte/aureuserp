<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Account tags made through the form were stored with applicability "percent",
     * the old value of Applicability::ACCOUNT. The seeded tags and the enum now use
     * "accounts", so the old rows are brought in line.
     */
    public function up(): void
    {
        if (! Schema::hasTable('accounts_account_tags')) {
            return;
        }

        DB::table('accounts_account_tags')
            ->where('applicability', 'percent')
            ->update(['applicability' => 'accounts']);
    }

    public function down(): void {}
};
