<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Invoices made from a sales order before the order's salesperson was copied onto them
     * have no invoice_user_id, so a salesperson could not open the invoice of their own
     * order. The salesperson of the linked order is filled in where it is still empty; when
     * an invoice belongs to several orders, the oldest order decides.
     */
    public function up(): void
    {
        if (! Schema::hasTable('sales_order_invoices') || ! Schema::hasTable('accounts_account_moves')) {
            return;
        }

        DB::table('sales_order_invoices')
            ->join('sales_orders', 'sales_orders.id', '=', 'sales_order_invoices.order_id')
            ->join('accounts_account_moves', 'accounts_account_moves.id', '=', 'sales_order_invoices.move_id')
            ->whereNull('accounts_account_moves.invoice_user_id')
            ->whereNotNull('sales_orders.user_id')
            ->orderBy('sales_order_invoices.order_id')
            ->get(['sales_order_invoices.move_id', 'sales_orders.user_id'])
            ->each(function (object $link): void {
                DB::table('accounts_account_moves')
                    ->where('id', $link->move_id)
                    ->whereNull('invoice_user_id')
                    ->update(['invoice_user_id' => $link->user_id]);
            });
    }

    public function down(): void {}
};
