<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Courses divided into standards, each with its own lessons, tests and files. Safe to run again. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('course_standards')) {
            Schema::create('course_standards', function (Blueprint $table) {
                $table->id();
                $table->foreignId('professional_course_id')->constrained('professional_courses')->cascadeOnDelete();
                $table->string('title_ar', 200);
                $table->string('title_en', 200)->nullable();
                $table->boolean('is_free')->default(false);
                $table->unsignedInteger('sort_order')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('course_lessons', 'duration_seconds')) {
            Schema::table('course_lessons', fn (Blueprint $t) => $t->unsignedInteger('duration_seconds')->nullable());
        }

        if (! Schema::hasColumn('course_lessons', 'course_standard_id')) {
            Schema::table('course_lessons', fn (Blueprint $t) => $t->foreignId('course_standard_id')->nullable()->constrained('course_standards')->nullOnDelete());
        }

        // Last on purpose: the site treats the feature as ready once this table exists
        if (! Schema::hasTable('course_standard_items')) {
            Schema::create('course_standard_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('course_standard_id')->constrained('course_standards')->cascadeOnDelete();
                $table->string('kind', 10);
                $table->string('title', 200);
                $table->string('url', 500)->nullable();
                $table->string('file_path', 500)->nullable();
                $table->string('file_name', 255)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('course_standard_items');
        Schema::table('course_lessons', function (Blueprint $table) {
            $table->dropConstrainedForeignId('course_standard_id');
            $table->dropColumn('duration_seconds');
        });
        Schema::dropIfExists('course_standards');
    }
};
