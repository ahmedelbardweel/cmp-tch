<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. MASTER DATA
        Schema::create('educational_stages', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar', 120);
            $table->string('name_en', 120)->nullable();
            $table->boolean('has_tracks')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('educational_stage_id')->constrained('educational_stages')->cascadeOnDelete();
            $table->string('name_ar', 120);
            $table->string('name_en', 120)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('academic_tracks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('educational_stage_id')->nullable()->constrained('educational_stages')->nullOnDelete();
            $table->string('name_ar', 120);
            $table->string('name_en', 120)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->nullable()->unique();
            $table->string('name_ar', 140);
            $table->string('name_en', 140)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('content_types', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('name_ar', 120);
            $table->string('name_en', 120)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('question_types', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('name_ar', 120);
            $table->string('name_en', 120)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('difficulty_levels', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('name_ar', 120);
            $table->string('name_en', 120)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. CURRICULUM DATA (PER ACADEMIC YEAR)
        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar', 100);
            $table->string('name_en', 100)->nullable();
            $table->boolean('is_current')->default(false)->index();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('semesters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->string('name_ar', 100);
            $table->string('name_en', 100)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('curricula', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('educational_stage_id')->constrained('educational_stages')->cascadeOnDelete();
            $table->foreignId('grade_id')->constrained('grades')->cascadeOnDelete();
            $table->foreignId('academic_track_id')->nullable()->constrained('academic_tracks')->nullOnDelete();
            $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->timestamps();

            $table->index(['academic_year_id', 'educational_stage_id', 'grade_id', 'semester_id'], 'curricula_lookup_idx');
        });

        Schema::create('curriculum_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curriculum_id')->constrained('curricula')->cascadeOnDelete();
            $table->string('title_ar', 200);
            $table->string('title_en', 200)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->timestamps();
        });

        Schema::create('curriculum_lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curriculum_unit_id')->constrained('curriculum_units')->cascadeOnDelete();
            $table->string('title_ar', 200);
            $table->string('title_en', 200)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->timestamps();
        });

        Schema::create('lesson_objectives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curriculum_lesson_id')->constrained('curriculum_lessons')->cascadeOnDelete();
            $table->string('objective_ar', 350);
            $table->string('objective_en', 350)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->timestamps();
        });

        Schema::create('weekly_distributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curriculum_id')->constrained('curricula')->cascadeOnDelete();
            $table->unsignedSmallInteger('week_number');
            $table->string('title_ar', 200);
            $table->foreignId('curriculum_lesson_id')->nullable()->constrained('curriculum_lessons')->nullOnDelete();
            $table->string('notes', 300)->nullable();
            $table->timestamps();
        });

        // 3. CONTENT ITEMS & ATTACHMENTS LIBRARY
        Schema::create('content_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('educational_stage_id')->constrained('educational_stages')->restrictOnDelete();
            $table->foreignId('grade_id')->constrained('grades')->restrictOnDelete();
            $table->foreignId('academic_track_id')->nullable()->constrained('academic_tracks')->nullOnDelete();
            $table->foreignId('semester_id')->constrained('semesters')->restrictOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->restrictOnDelete();
            $table->foreignId('curriculum_unit_id')->nullable()->constrained('curriculum_units')->nullOnDelete();
            $table->foreignId('curriculum_lesson_id')->nullable()->constrained('curriculum_lessons')->nullOnDelete();
            $table->foreignId('content_type_id')->constrained('content_types')->restrictOnDelete();
            $table->foreignId('question_type_id')->nullable()->constrained('question_types')->nullOnDelete();
            $table->foreignId('difficulty_level_id')->nullable()->constrained('difficulty_levels')->nullOnDelete();

            $table->string('title', 220);
            $table->text('description')->nullable();
            $table->enum('status', ['draft', 'in_review', 'published', 'archived'])->default('draft')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('content_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_item_id')->constrained('content_items')->cascadeOnDelete();
            $table->string('original_name', 255);
            $table->string('file_path', 500);
            $table->string('extension', 20);
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_attachments');
        Schema::dropIfExists('content_items');
        Schema::dropIfExists('weekly_distributions');
        Schema::dropIfExists('lesson_objectives');
        Schema::dropIfExists('curriculum_lessons');
        Schema::dropIfExists('curriculum_units');
        Schema::dropIfExists('curricula');
        Schema::dropIfExists('semesters');
        Schema::dropIfExists('academic_years');
        Schema::dropIfExists('difficulty_levels');
        Schema::dropIfExists('question_types');
        Schema::dropIfExists('content_types');
        Schema::dropIfExists('subjects');
        Schema::dropIfExists('academic_tracks');
        Schema::dropIfExists('grades');
        Schema::dropIfExists('educational_stages');
    }
};
