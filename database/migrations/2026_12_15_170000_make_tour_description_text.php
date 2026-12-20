<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A tour's description is its About text on the tour page: 255 characters
 * was too short. Admins are held to 5,000 by validation.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->text('description')->change();
        });
    }

    /** Back to 255: longer descriptions must be shortened first. */
    public function down(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->string('description')->change();
        });
    }
};
