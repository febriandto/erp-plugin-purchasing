<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            // payment_status melacak status pembayaran AP Invoice dari Accounting.
            // Diupdate otomatis oleh event listener, bukan oleh user secara manual.
            //   'unpaid'   → belum ada AP invoice dibuat
            //   'invoiced' → AP invoice sudah dibuat di Accounting, belum dibayar
            //   'paid'     → AP invoice sudah dibayar di Accounting
            $table->enum('payment_status', ['unpaid', 'invoiced', 'paid'])
                  ->default('unpaid')
                  ->after('grand_total');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropColumn('payment_status');
        });
    }
};
