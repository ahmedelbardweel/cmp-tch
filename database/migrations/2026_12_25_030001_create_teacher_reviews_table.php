<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teacher_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('author_name', 120);
            $table->string('author_title', 160)->nullable();
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('content');
            $table->string('status', 20)->default('pending'); // pending, approved, rejected
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index('status');
        });

        if (Schema::hasTable('landing_settings') && ! Schema::hasColumn('landing_settings', 'show_reviews')) {
            Schema::table('landing_settings', function (Blueprint $table) {
                $table->boolean('show_reviews')->default(true)->after('show_pricing');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_reviews');

        if (Schema::hasTable('landing_settings') && Schema::hasColumn('landing_settings', 'show_reviews')) {
            Schema::table('landing_settings', function (Blueprint $table) {
                $table->dropColumn('show_reviews');
            });
        }
    }
};
