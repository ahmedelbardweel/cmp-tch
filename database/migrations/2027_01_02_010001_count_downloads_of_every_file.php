<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** How often each file was downloaded. It starts from the downloads that are known: those that counted toward a plan. */
return new class extends Migration
{
    private const TABLES = ['content_attachments', 'course_lessons', 'course_standard_items'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            if (Schema::hasTable($table) && ! Schema::hasColumn($table, 'downloads')) {
                Schema::table($table, fn (Blueprint $t) => $t->unsignedInteger('downloads')->default(0));
                if ($table === 'content_attachments') {
                    DB::table($table)->update(['downloads' => DB::raw('(select count(*) from content_downloads where content_downloads.content_attachment_id = content_attachments.id)')]);
                }
            }
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'downloads')) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn('downloads'));
            }
        }
    }
};
