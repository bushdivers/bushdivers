<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pilots' loans move from users.loan to the (until now unused) loans table:
 * one active row per pilot, with interest, a monthly payment and auto-pay.
 * users.loan stays in place, unused, until after the release.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->decimal('loan_amount', 12, 2)->default(0)->change();
            $table->decimal('total_interest', 12, 2)->default(0)->change();
            $table->decimal('total_remaining', 12, 2)->default(0)->change();
            $table->integer('term_months')->default(24)->change();
            $table->integer('term_remaining')->default(24)->change();
            $table->decimal('monthly_payment', 12, 2)->default(0)->change();
            $table->integer('missed_payments')->default(0)->change();
            $table->boolean('auto_pay')->default(true)->after('missed_payments');
            $table->decimal('arrears', 12, 2)->default(0)->after('auto_pay');
            $table->decimal('paid_this_period', 12, 2)->default(0)->after('arrears');
            $table->index(['user_id', 'is_paid']);
        });

        $nextPayment = now()->addMonthNoOverflow()->startOfMonth();

        DB::table('users')->where('loan', '>', 0)->orderBy('id')->each(function ($user) use ($nextPayment) {
            $owed = round((float) $user->loan, 2);
            DB::table('loans')->insert([
                'user_id' => $user->id,
                'loan_amount' => $owed,
                'total_interest' => 0,
                'total_remaining' => $owed,
                'term_months' => 24,
                'term_remaining' => 24,
                'monthly_payment' => round($owed / 24, 2),
                'missed_payments' => 0,
                'auto_pay' => true,
                'arrears' => 0,
                'paid_this_period' => 0,
                'next_payment_at' => $nextPayment,
                'is_paid' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    public function down(): void
    {
        DB::table('loans')->delete();

        Schema::table('loans', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'is_paid']);
            $table->dropColumn(['auto_pay', 'arrears', 'paid_this_period']);
        });
    }
};
