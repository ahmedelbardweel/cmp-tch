<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Whether the store is open. It stays open until an admin hides it. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('landing_settings', 'show_store')) {
            Schema::table('landing_settings', fn (Blueprint $t) => $t->boolean('show_store')->default(true));
        }
    }

    public function down(): void
    {
        Schema::table('landing_settings', fn (Blueprint $t) => $t->dropColumn('show_store'));
    }
};
