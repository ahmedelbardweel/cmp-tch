<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A store product may be sold in two copies, such as PowerPoint to edit and PDF to print. */
return new class extends Migration
{
    public function up(): void
    {
        // {"format": "PDF", "url": "https://..."} for a link, or {"format", "path", "name"} for an uploaded file
        if (! Schema::hasColumn('store_products', 'second_file')) {
            Schema::table('store_products', fn (Blueprint $t) => $t->json('second_file')->nullable());
        }
    }

    public function down(): void
    {
        Schema::table('store_products', fn (Blueprint $t) => $t->dropColumn('second_file'));
    }
};
