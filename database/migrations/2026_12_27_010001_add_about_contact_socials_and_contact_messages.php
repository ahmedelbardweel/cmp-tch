<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('landing_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('landing_settings', 'show_about')) {
                $table->boolean('show_about')->default(true)->after('hero_video_url');
            }
            if (! Schema::hasColumn('landing_settings', 'about_badge_ar')) {
                $table->string('about_badge_ar', 120)->nullable()->after('show_about');
            }
            if (! Schema::hasColumn('landing_settings', 'about_badge_en')) {
                $table->string('about_badge_en', 120)->nullable()->after('about_badge_ar');
            }
            if (! Schema::hasColumn('landing_settings', 'about_title_ar')) {
                $table->string('about_title_ar', 200)->nullable()->after('about_badge_en');
            }
            if (! Schema::hasColumn('landing_settings', 'about_title_en')) {
                $table->string('about_title_en', 200)->nullable()->after('about_title_ar');
            }
            if (! Schema::hasColumn('landing_settings', 'about_body_ar')) {
                $table->text('about_body_ar')->nullable()->after('about_title_en');
            }
            if (! Schema::hasColumn('landing_settings', 'about_body_en')) {
                $table->text('about_body_en')->nullable()->after('about_body_ar');
            }
            if (! Schema::hasColumn('landing_settings', 'about_points')) {
                $table->json('about_points')->nullable()->after('about_body_en');
            }

            if (! Schema::hasColumn('landing_settings', 'show_contact')) {
                $table->boolean('show_contact')->default(true)->after('cta_subtitle_en');
            }
            if (! Schema::hasColumn('landing_settings', 'contact_badge_ar')) {
                $table->string('contact_badge_ar', 120)->nullable()->after('show_contact');
            }
            if (! Schema::hasColumn('landing_settings', 'contact_badge_en')) {
                $table->string('contact_badge_en', 120)->nullable()->after('contact_badge_ar');
            }
            if (! Schema::hasColumn('landing_settings', 'contact_title_ar')) {
                $table->string('contact_title_ar', 200)->nullable()->after('contact_badge_en');
            }
            if (! Schema::hasColumn('landing_settings', 'contact_title_en')) {
                $table->string('contact_title_en', 200)->nullable()->after('contact_title_ar');
            }
            if (! Schema::hasColumn('landing_settings', 'contact_subtitle_ar')) {
                $table->string('contact_subtitle_ar', 255)->nullable()->after('contact_title_en');
            }
            if (! Schema::hasColumn('landing_settings', 'contact_subtitle_en')) {
                $table->string('contact_subtitle_en', 255)->nullable()->after('contact_subtitle_ar');
            }
            if (! Schema::hasColumn('landing_settings', 'contact_location_ar')) {
                $table->string('contact_location_ar', 200)->nullable()->after('contact_subtitle_en');
            }
            if (! Schema::hasColumn('landing_settings', 'contact_location_en')) {
                $table->string('contact_location_en', 200)->nullable()->after('contact_location_ar');
            }
            if (! Schema::hasColumn('landing_settings', 'contact_phone')) {
                $table->string('contact_phone', 60)->nullable()->after('contact_email');
            }
            if (! Schema::hasColumn('landing_settings', 'contact_whatsapp')) {
                $table->string('contact_whatsapp', 60)->nullable()->after('contact_phone');
            }

            if (! Schema::hasColumn('landing_settings', 'social_whatsapp')) {
                $table->string('social_whatsapp', 500)->nullable()->after('contact_whatsapp');
            }
            if (! Schema::hasColumn('landing_settings', 'social_twitter')) {
                $table->string('social_twitter', 500)->nullable()->after('social_whatsapp');
            }
            if (! Schema::hasColumn('landing_settings', 'social_instagram')) {
                $table->string('social_instagram', 500)->nullable()->after('social_twitter');
            }
            if (! Schema::hasColumn('landing_settings', 'social_youtube')) {
                $table->string('social_youtube', 500)->nullable()->after('social_instagram');
            }
            if (! Schema::hasColumn('landing_settings', 'social_telegram')) {
                $table->string('social_telegram', 500)->nullable()->after('social_youtube');
            }
            if (! Schema::hasColumn('landing_settings', 'social_tiktok')) {
                $table->string('social_tiktok', 500)->nullable()->after('social_telegram');
            }
        });

        // Populate sensible defaults on existing landing_settings row if empty
        DB::table('landing_settings')->whereNull('about_title_ar')->update([
            'show_about' => true,
            'about_badge_ar' => 'من نحن',
            'about_badge_en' => 'About Us',
            'about_title_ar' => 'منصة متخصصة لتمكين معلمي الحاسب وتقنية المعلومات',
            'about_title_en' => 'A Dedicated Platform Empowering Computer Science Teachers',
            'about_body_ar' => 'انطلقت منصة معلم الحاسب لتكون المرجع المنظّم والهادئ لكل معلم ومعلمة في تدريس مواد الحاسب والمهارات الرقمية؛ نوفر مناهج مرتبة، مرفقات جاهزة، دورات مهنية متخصصة، وتجربة آمنة تواكب متطلبات التعليم الحديث.',
            'about_body_en' => 'cmp-tch was built to be the calm, structured companion for every computer science and digital skills teacher—uniting organized curricula, ready-to-use resources, professional courses, and a secure teaching experience.',
            'about_points' => json_encode([
                [
                    'title_ar' => 'رؤيتنا التعليمية',
                    'title_en' => 'Our Educational Vision',
                    'desc_ar' => 'توفير بيئة رقمية عربية موثوقة تختصر وقت التحضير وترفع جودة الدرس الصفي.',
                    'desc_en' => 'Delivering a trusted digital hub that saves prep time and elevates classroom quality.',
                ],
                [
                    'title_ar' => 'محتوى منظّم ومحدّث',
                    'title_en' => 'Structured & Updated Content',
                    'desc_ar' => 'مناهج ووحدات ودروس مصنّفة بدقة حسب المرحلة والصف والفصل الدراسي.',
                    'desc_en' => 'Curricula, units, and lessons neatly organized by stage, grade, and semester.',
                ],
                [
                    'title_ar' => 'تطوير مهني مستمر',
                    'title_en' => 'Continuous Growth',
                    'desc_ar' => 'دورات مهنية مرئية ومصادر تطبيقية تواكب أحدث مسارات التقنية والذكاء الاصطناعي.',
                    'desc_en' => 'Practical professional courses aligned with modern technology and AI tracks.',
                ],
            ], JSON_UNESCAPED_UNICODE),
            'show_contact' => true,
            'contact_badge_ar' => 'تواصل معنا',
            'contact_badge_en' => 'Contact Us',
            'contact_title_ar' => 'لا تتردد في الاتصال بنا',
            'contact_title_en' => 'Feel Free to Reach Out',
            'contact_subtitle_ar' => 'للحصول على أي نوع من المعلومات — فريقنا يجيبك خلال 24 ساعة.',
            'contact_subtitle_en' => 'For any inquiry or support — our team responds within 24 hours.',
            'contact_location_ar' => 'المملكة العربية السعودية',
            'contact_location_en' => 'Kingdom of Saudi Arabia',
            'contact_email' => 'support@cmp-tch.com',
            'contact_phone' => '00966504883472',
            'contact_whatsapp' => '966504883472',
            'social_whatsapp' => 'https://wa.me/966504883472',
            'social_twitter' => 'https://x.com',
            'social_instagram' => 'https://instagram.com',
            'social_youtube' => 'https://youtube.com',
            'social_telegram' => 'https://t.me',
            'social_tiktok' => 'https://tiktok.com',
        ]);

        if (! Schema::hasTable('contact_messages')) {
            Schema::create('contact_messages', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                $table->string('email', 160);
                $table->string('phone', 40)->nullable();
                $table->string('subject', 200);
                $table->text('message');
                $table->string('status', 20)->default('new')->index();
                $table->string('ip_address', 45)->nullable();
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_messages');

        Schema::table('landing_settings', function (Blueprint $table) {
            $cols = [
                'show_about',
                'about_badge_ar',
                'about_badge_en',
                'about_title_ar',
                'about_title_en',
                'about_body_ar',
                'about_body_en',
                'about_points',
                'show_contact',
                'contact_badge_ar',
                'contact_badge_en',
                'contact_title_ar',
                'contact_title_en',
                'contact_subtitle_ar',
                'contact_subtitle_en',
                'contact_location_ar',
                'contact_location_en',
                'contact_phone',
                'contact_whatsapp',
                'social_whatsapp',
                'social_twitter',
                'social_instagram',
                'social_youtube',
                'social_telegram',
                'social_tiktok',
            ];

            foreach ($cols as $col) {
                if (Schema::hasColumn('landing_settings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
