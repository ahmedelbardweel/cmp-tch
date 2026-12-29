<?php

use App\Models\ContentItem;
use App\Services\FreeContent;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Content belongs to a subject and a service, not to units and lessons, and can be written text instead of a file. */
return new class extends Migration
{
    public function up(): void
    {
        // "First lesson" and "first unit" cannot be chosen any more. What they made free stays free, file by file.
        // Run again after a failure it finds the rest, because the rules are only removed at the end.
        $types = DB::table('content_types')->whereIn('free_scope', ['lesson', 'unit'])->pluck('id');
        ContentItem::whereIn('content_type_id', $types)->whereNull('free_access')->whereNotNull('curriculum_unit_id')
            ->chunkById(500, fn ($items) => DB::table('content_items')->whereIn('id', app(FreeContent::class)->freeIds($items))->update(['free_access' => true]));
        DB::table('content_types')->whereIn('id', $types)->update(['free_scope' => 'none']);

        // Last: ContentItem::hasBody() takes this column as the sign that everything above is done
        if (! Schema::hasColumn('content_items', 'body')) {
            Schema::table('content_items', fn (Blueprint $t) => $t->longText('body')->nullable());
        }
    }

    public function down(): void
    {
        Schema::table('content_items', fn (Blueprint $t) => $t->dropColumn('body'));
    }
};
