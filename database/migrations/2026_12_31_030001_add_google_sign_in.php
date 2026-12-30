<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Signing in with a Google account: the keys an admin types, and which Google account belongs to whom. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('google_sign_ins')) {
            Schema::create('google_sign_ins', function (Blueprint $t) {
                $t->id();
                $t->string('client_id')->nullable();
                $t->text('client_secret')->nullable();
                $t->boolean('is_active')->default(false);
                $t->timestamps();
            });
        }
        if (! Schema::hasColumn('users', 'google_id')) {
            Schema::table('users', fn (Blueprint $t) => $t->string('google_id', 64)->nullable()->unique());
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('google_sign_ins');
        Schema::table('users', function (Blueprint $t) {
            $t->dropUnique(['google_id']);
            $t->dropColumn('google_id');
        });
    }
};
