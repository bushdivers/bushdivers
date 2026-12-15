<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('rentals', function (Blueprint $table) {
            // Null for rentals started before rental periods existed.
            $table->timestamp('started_at')->nullable()->after('is_active');
            $table->timestamp('return_by')->nullable()->after('started_at');
        });
    }

    public function down(): void
    {
        Schema::table('rentals', function (Blueprint $table) {
            $table->dropColumn(['started_at', 'return_by']);
        });
    }
};
