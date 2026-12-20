<?php

use App\Models\Enums\AirlineTransactionTypes;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * From March 2024 Dispatch recorded fleet fuel with the wrong sign (a
 * negative cost passed as a debit): fuel taken on was booked as company
 * income and fuel taken off as a cost. Each entry's memo says which way the
 * fuel went ("Fuel 25 at AYMH", "Fuel -12 at AYMR"), so flip only the
 * entries whose sign disagrees with it. Entries the fixed code writes
 * already agree, so running this again changes nothing.
 *
 * Older "Fuel Cost" entries came from a different calculation and are left
 * alone.
 */
return new class () extends Migration {
    public function up(): void
    {
        DB::table('account_ledgers')
            ->where('transaction_type', AirlineTransactionTypes::FuelFees)
            ->where('memo', 'like', 'Fuel % at %')
            ->where(fn (Builder $q) => $q
                ->where(fn (Builder $q) => $q->where('memo', 'not like', 'Fuel -%')->where('total', '>', 0))
                ->orWhere(fn (Builder $q) => $q->where('memo', 'like', 'Fuel -%')->where('total', '<', 0)))
            ->update(['total' => DB::raw('-total')]);
    }

    /**
     * Not reversible: once corrected, these entries can't be told apart from
     * the ones the fixed code writes, so flipping them back would also flip
     * correct ones.
     */
    public function down(): void
    {
    }
};
