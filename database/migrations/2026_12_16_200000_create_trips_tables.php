<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Trips: a pilot's plan of stops and taken contracts for one aircraft.
 * A trip only plans: each leg is still dispatched and flown as normal, and
 * a pirep dispatched from a trip points back at it.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            // The aircraft planned with (not booked): an aircraft, or a rental when is_rental
            $table->unsignedBigInteger('aircraft_id')->nullable();
            $table->boolean('is_rental')->default(false);
            $table->foreignId('fleet_variant_id')->nullable()->constrained('fleet_variants')->nullOnDelete();
            $table->string('status')->default('draft');
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('trip_stops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->foreignId('airport_id')->constrained()->restrictOnDelete();
            $table->timestamps();

            $table->index(['trip_id', 'position']);
        });

        Schema::create('contract_trip', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();
            // A contract is in one trip at most
            $table->foreignId('contract_id')->unique()->constrained()->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::table('pireps', function (Blueprint $table) {
            $table->foreignId('trip_id')->nullable()->after('tour_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pireps', function (Blueprint $table) {
            $table->dropForeign(['trip_id']);
            $table->dropColumn('trip_id');
        });
        Schema::dropIfExists('contract_trip');
        Schema::dropIfExists('trip_stops');
        Schema::dropIfExists('trips');
    }
};
