<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The unread number is counted on every page
        if (! Schema::hasIndex('in_app_notifications', ['user_id', 'read_at'])) {
            Schema::table('in_app_notifications', fn (Blueprint $table) => $table->index(['user_id', 'read_at']));
        }

        // The language to write to this person in; empty until they choose one
        if (! Schema::hasColumn('users', 'locale')) {
            Schema::table('users', fn (Blueprint $table) => $table->string('locale', 2)->nullable()->after('email_notifications_enabled'));
        }
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('locale'));

        // MySQL needs an index on user_id for its foreign key before this one can go
        Schema::table('in_app_notifications', fn (Blueprint $table) => $table->index('user_id'));
        Schema::table('in_app_notifications', fn (Blueprint $table) => $table->dropIndex(['user_id', 'read_at']));
    }
};
