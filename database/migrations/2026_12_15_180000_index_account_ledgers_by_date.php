<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The HQ finances read the company ledger by date: this month's totals, the
 * last 12 months and each page's opening balance. Indexed in the same
 * order the transactions list uses.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('account_ledgers', function (Blueprint $table) {
            $table->index(['created_at', 'id']);
        });
    }

    public function down(): void
    {
        Schema::table('account_ledgers', function (Blueprint $table) {
            $table->dropIndex(['created_at', 'id']);
        });
    }
};
