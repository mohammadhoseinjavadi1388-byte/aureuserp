<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * An entry without a partner stored English text as its partner display name: «#Created by:
 * <user>», or «@From: <address>» for a document that came by email. The lists showed that text
 * to every reader. The name is now left empty (the lists label such an entry in the reader's
 * language), or holds the address alone. Only rows without a partner that still carry exactly
 * that text are changed. down() writes the text back the way the old code did.
 */
return new class extends Migration
{
    private const CREATED_BY = '#Created by: ';

    private const FROM = '@From: ';

    public function up(): void
    {
        if (! Schema::hasColumn('accounts_account_moves', 'invoice_partner_display_name')) {
            return;
        }

        DB::table('accounts_account_moves')
            ->whereNull('partner_id')
            ->where('invoice_partner_display_name', 'like', $this->likePrefix(self::CREATED_BY))
            ->update(['invoice_partner_display_name' => null]);

        DB::table('accounts_account_moves')
            ->whereNull('partner_id')
            ->whereNotNull('invoice_source_email')
            ->where('invoice_partner_display_name', 'like', $this->likePrefix(self::FROM))
            ->orderBy('id')
            ->get(['id', 'invoice_source_email'])
            ->each(function (object $move): void {
                DB::table('accounts_account_moves')
                    ->where('id', $move->id)
                    ->update(['invoice_partner_display_name' => $move->invoice_source_email]);
            });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('accounts_account_moves', 'invoice_partner_display_name')) {
            return;
        }

        DB::table('accounts_account_moves')
            ->whereNull('partner_id')
            ->whereNotNull('invoice_source_email')
            ->whereColumn('invoice_partner_display_name', 'invoice_source_email')
            ->orderBy('id')
            ->get(['id', 'invoice_source_email'])
            ->each(function (object $move): void {
                DB::table('accounts_account_moves')
                    ->where('id', $move->id)
                    ->update(['invoice_partner_display_name' => self::FROM.$move->invoice_source_email]);
            });

        DB::table('accounts_account_moves')
            ->whereNull('partner_id')
            ->whereNull('invoice_partner_display_name')
            ->whereNull('invoice_source_email')
            ->whereNotNull('creator_id')
            ->orderBy('id')
            ->get(['id', 'creator_id'])
            ->each(function (object $move): void {
                $creatorName = DB::table('users')->where('id', $move->creator_id)->value('name');

                if ($creatorName === null) {
                    return;
                }

                DB::table('accounts_account_moves')
                    ->where('id', $move->id)
                    ->update(['invoice_partner_display_name' => self::CREATED_BY.$creatorName]);
            });
    }

    /**
     * A LIKE pattern that matches the prefix literally (the underscore and percent sign are
     * wildcards otherwise).
     */
    private function likePrefix(string $prefix): string
    {
        return addcslashes($prefix, '\\%_').'%';
    }
};
