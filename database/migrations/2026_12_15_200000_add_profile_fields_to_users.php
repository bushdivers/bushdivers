<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A pilot's profile can be seen by other members: a short bio, country and
 * simulator to show on it, and a switch to hide it from everyone but admins.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('bio', 280)->nullable()->after('discord_username');
            $table->string('country', 60)->nullable()->after('bio');
            $table->string('simulator', 20)->nullable()->after('country');
            $table->boolean('profile_public')->default(true)->after('simulator');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['bio', 'country', 'simulator', 'profile_public']);
        });
    }
};
