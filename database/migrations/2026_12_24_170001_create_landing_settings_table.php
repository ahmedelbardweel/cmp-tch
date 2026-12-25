<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('landing_settings', function (Blueprint $table) {
            $table->id();
            $table->string('hero_badge_ar', 120)->nullable();
            $table->string('hero_badge_en', 120)->nullable();
            $table->string('hero_title_ar', 200);
            $table->string('hero_title_en', 200);
            $table->text('hero_subtitle_ar')->nullable();
            $table->text('hero_subtitle_en')->nullable();
            $table->string('hero_cta_primary_ar', 80)->nullable();
            $table->string('hero_cta_primary_en', 80)->nullable();
            $table->string('hero_cta_secondary_ar', 80)->nullable();
            $table->string('hero_cta_secondary_en', 80)->nullable();

            $table->boolean('show_features')->default(true);
            $table->string('features_title_ar', 160)->nullable();
            $table->string('features_title_en', 160)->nullable();
            $table->string('features_subtitle_ar')->nullable();
            $table->string('features_subtitle_en')->nullable();
            $table->json('features')->nullable();

            $table->boolean('show_pricing')->default(true);
            $table->string('pricing_title_ar', 160)->nullable();
            $table->string('pricing_title_en', 160)->nullable();
            $table->string('pricing_subtitle_ar')->nullable();
            $table->string('pricing_subtitle_en')->nullable();

            $table->boolean('show_faq')->default(true);
            $table->string('faq_title_ar', 160)->nullable();
            $table->string('faq_title_en', 160)->nullable();
            $table->json('faqs')->nullable();

            $table->boolean('show_cta')->default(true);
            $table->string('cta_title_ar', 180)->nullable();
            $table->string('cta_title_en', 180)->nullable();
            $table->string('cta_subtitle_ar')->nullable();
            $table->string('cta_subtitle_en')->nullable();

            $table->string('contact_email', 150)->nullable();
            $table->string('footer_text_ar')->nullable();
            $table->string('footer_text_en')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('landing_settings');
    }
};
