<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->json('allowed_stage_ids')->nullable()->after('max_devices');
            $table->json('allowed_subject_ids')->nullable()->after('allowed_stage_ids');
            $table->json('allowed_content_type_ids')->nullable()->after('allowed_subject_ids');
            $table->unsignedInteger('daily_download_limit')->nullable()->after('allowed_content_type_ids');
            $table->unsignedInteger('monthly_download_limit')->nullable()->after('daily_download_limit');
            $table->boolean('allow_weekly_distribution')->default(true)->after('monthly_download_limit');
        });

        Schema::create('content_downloads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('content_attachment_id')->constrained('content_attachments')->cascadeOnDelete();
            $table->foreignId('content_item_id')->constrained('content_items')->cascadeOnDelete();
            $table->timestamp('downloaded_at');
            $table->timestamps();

            $table->index(['user_id', 'downloaded_at']);
            $table->index(['user_id', 'content_attachment_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_downloads');

        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->dropColumn([
                'allowed_stage_ids',
                'allowed_subject_ids',
                'allowed_content_type_ids',
                'daily_download_limit',
                'monthly_download_limit',
                'allow_weekly_distribution',
            ]);
        });
    }
};
