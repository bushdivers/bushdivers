<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('aircraft', function (Blueprint $table) {
            // Who sold it to the marketplace: a user id, 0 for the Bush Divers fleet.
            $table->unsignedBigInteger('previous_owner_id')->nullable()->after('owner_id');
        });

        Schema::table('fleet_variants', function (Blueprint $table) {
            // What this variant adds to the type's new price; null when it can't be bought new.
            $table->decimal('extra_price', 12, 2)->nullable()->after('is_default');
        });
    }

    public function down(): void
    {
        Schema::table('aircraft', function (Blueprint $table) {
            $table->dropColumn('previous_owner_id');
        });

        Schema::table('fleet_variants', function (Blueprint $table) {
            $table->dropColumn('extra_price');
        });
    }
};
