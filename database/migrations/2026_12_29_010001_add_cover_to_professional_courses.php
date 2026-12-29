<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** An optional cover image for each professional course. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('professional_courses', 'cover_path')) {
            Schema::table('professional_courses', fn (Blueprint $t) => $t->string('cover_path', 500)->nullable());
        }
    }

    public function down(): void
    {
        Schema::table('professional_courses', fn (Blueprint $t) => $t->dropColumn('cover_path'));
    }
};
