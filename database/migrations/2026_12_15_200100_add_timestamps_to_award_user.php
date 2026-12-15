<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When an award was earned, for the profile. Awards earned before this have
 * no date.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('award_user', function (Blueprint $table) {
            $table->nullableTimestamps();
        });
    }

    public function down(): void
    {
        Schema::table('award_user', function (Blueprint $table) {
            $table->dropTimestamps();
        });
    }
};
