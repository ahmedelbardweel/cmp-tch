<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Dozens of file types need groups, an order, and a few words where the general free rule does not say enough. */
return new class extends Migration
{
    private const COLUMNS = ['category', 'sort_order', 'free_note_ar', 'paid_note_ar'];

    public function up(): void
    {
        foreach (self::COLUMNS as $column) {
            // MySQL keeps earlier steps when a later one fails, so each step can be repeated
            if (! Schema::hasColumn('content_types', $column)) {
                Schema::table('content_types', fn (Blueprint $t) => $column === 'sort_order'
                    ? $t->unsignedSmallInteger($column)->nullable()
                    : $t->string($column, $column === 'category' ? 30 : 120)->nullable());
            }
        }
    }

    public function down(): void
    {
        Schema::table('content_types', fn (Blueprint $t) => $t->dropColumn(self::COLUMNS));
    }
};
