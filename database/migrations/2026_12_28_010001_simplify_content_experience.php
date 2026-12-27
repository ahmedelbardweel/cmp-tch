<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** [table, slug, old name, new name]: only names nobody has changed by hand are updated */
    private const RENAMED = [
        ['content_types', 'preparation', 'تحضير', 'تحضير الدروس'],
        ['question_types', 'true_false', 'صح وخطأ', 'صواب وخطأ'],
    ];

    public function up(): void
    {
        // MySQL keeps earlier steps when a later one fails, so each step can be repeated
        if (! Schema::hasColumn('content_items', 'review_note')) {
            Schema::table('content_items', function (Blueprint $table) {
                // What the reviewer asks to change when a file is sent back
                $table->text('review_note')->nullable()->after('status');
            });
        }

        if (! Schema::hasColumn('semesters', 'is_current')) {
            Schema::table('semesters', function (Blueprint $table) {
                $table->boolean('is_current')->default(false)->after('sort_order');
            });
        }

        // The grades and subjects a teacher picked once for "my subjects"
        if (! Schema::hasTable('teacher_subjects')) {
            Schema::create('teacher_subjects', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('grade_id')->constrained('grades')->cascadeOnDelete();
                $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
                $table->foreignId('academic_track_id')->nullable()->constrained('academic_tracks')->cascadeOnDelete();
                $table->timestamps();
            });
        }

        foreach (self::RENAMED as [$table, $slug, $old, $new]) {
            DB::table($table)->where('slug', $slug)->where('name_ar', $old)->update(['name_ar' => $new]);
        }

        $this->addMissingTrack();
    }

    public function down(): void
    {
        foreach (self::RENAMED as [$table, $slug, $old, $new]) {
            DB::table($table)->where('slug', $slug)->where('name_ar', $new)->update(['name_ar' => $old]);
        }

        Schema::dropIfExists('teacher_subjects');
        Schema::table('semesters', fn (Blueprint $table) => $table->dropColumn('is_current'));
        Schema::table('content_items', fn (Blueprint $table) => $table->dropColumn('review_note'));
    }

    /** The secondary stage has five tracks; earlier setups were created with four. */
    private function addMissingTrack(): void
    {
        $stageId = DB::table('academic_tracks')->where('name_ar', 'المسار الشرعي')->value('educational_stage_id');

        if (! $stageId || DB::table('academic_tracks')->where('name_ar', 'like', '%الصحة والحياة%')->exists()) {
            return;
        }

        DB::table('academic_tracks')->insert([
            'educational_stage_id' => $stageId,
            'name_ar' => 'مسار الصحة والحياة',
            'name_en' => 'Health & Life',
            'sort_order' => 5,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
