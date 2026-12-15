<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What the Tours page filters and labels by: a region ("Oceania"), a
 * difficulty (Easy, Medium, Hard, Expert) and short tags ("STOL strips").
 * All optional; tour admins set them on the tour's admin page.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->string('region')->nullable()->after('description');
            $table->string('difficulty')->nullable()->after('region');
            $table->json('tags')->nullable()->after('difficulty');
        });
    }

    public function down(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->dropColumn(['region', 'difficulty', 'tags']);
        });
    }
};
