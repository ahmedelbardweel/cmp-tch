<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The services an admin added to a subject, so that they show there before they have content. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('curricula', 'service_ids')) {
            Schema::table('curricula', fn (Blueprint $t) => $t->json('service_ids')->nullable());
        }
    }

    public function down(): void
    {
        Schema::table('curricula', fn (Blueprint $t) => $t->dropColumn('service_ids'));
    }
};
