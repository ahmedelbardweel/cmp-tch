<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LandingSetting extends Model
{
    protected $fillable = [
        'hero_badge_ar',
        'hero_badge_en',
        'hero_title_ar',
        'hero_title_en',
        'hero_subtitle_ar',
        'hero_subtitle_en',
        'hero_cta_primary_ar',
        'hero_cta_primary_en',
        'hero_cta_secondary_ar',
        'hero_cta_secondary_en',
        'hero_video_url',
        'show_about',
        'about_badge_ar',
        'about_badge_en',
        'about_title_ar',
        'about_title_en',
        'about_body_ar',
        'about_body_en',
        'about_points',
        'show_features',
        'features_title_ar',
        'features_title_en',
        'features_subtitle_ar',
        'features_subtitle_en',
        'features',
        'show_pricing',
        'pricing_title_ar',
        'pricing_title_en',
        'pricing_subtitle_ar',
        'pricing_subtitle_en',
        'show_faq',
        'faq_title_ar',
        'faq_title_en',
        'faqs',
        'show_cta',
        'cta_title_ar',
        'cta_title_en',
        'cta_subtitle_ar',
        'cta_subtitle_en',
        'show_contact',
        'contact_badge_ar',
        'contact_badge_en',
        'contact_title_ar',
        'contact_title_en',
        'contact_subtitle_ar',
        'contact_subtitle_en',
        'contact_location_ar',
        'contact_location_en',
        'contact_email',
        'contact_phone',
        'contact_whatsapp',
        'social_whatsapp',
        'social_twitter',
        'social_instagram',
        'social_youtube',
        'social_telegram',
        'social_tiktok',
        'blog_url',
        'login_url',
        'footer_text_ar',
        'footer_text_en',
        'home_extra',
    ];

    protected function casts(): array
    {
        return [
            'show_about' => 'boolean',
            'about_points' => 'array',
            'show_features' => 'boolean',
            'show_pricing' => 'boolean',
            'show_store' => 'boolean',
            'show_faq' => 'boolean',
            'show_cta' => 'boolean',
            'show_contact' => 'boolean',
            'features' => 'array',
            'faqs' => 'array',
            'home_extra' => 'array',
        ];
    }

    public static function current(): self
    {
        return self::first()?->withNewTexts() ?? self::create([...self::defaults(), ...self::texts()]);
    }

    /** The words of the home page as it is designed now. Everything here can be edited from the site. */
    public static function texts(): array
    {
        $rows = fn (array $list, array $keys) => array_map(fn ($row) => array_combine($keys, $row), $list);

        return [
            'hero_badge_ar' => 'منصة سعودية لمعلّمي الحاسب',
            'hero_badge_en' => 'A Saudi platform for computer teachers',
            'hero_title_ar' => 'ملفات درسك جاهزة، عدّلها بطريقتك.',
            'hero_title_en' => 'Your lesson files are ready. Edit them your way.',
            'hero_subtitle_ar' => 'تحضير وعروض واختبارات قابلة للتعديل لمواد الحاسب والمهارات الرقمية، من رابع ابتدائي إلى ثالث ثانوي.',
            'hero_subtitle_en' => 'Editable plans, slides and exams for computing and digital skills, from grade 4 to grade 12.',
            'hero_cta_primary_ar' => 'تسجيل الدخول',
            'hero_cta_primary_en' => 'Sign in',
            'hero_cta_secondary_ar' => 'الاشتراكات',
            'hero_cta_secondary_en' => 'Subscriptions',
            'features_title_ar' => 'كل ما تحتاجه للحصّة',
            'features_title_en' => 'Everything for your lesson',
            'features_subtitle_ar' => 'ملفات مرتّبة حسب الدرس، جاهزة للتعديل بما يناسب صفّك.',
            'features_subtitle_en' => 'Files arranged by lesson, ready to edit for your class.',
            'features' => $rows([
                ['تحضير الدرس', 'Lesson plan', 'الأهداف وخطوات التنفيذ.', 'Goals and steps.'],
                ['العرض التقديمي', 'Presentation', 'شرائح جاهزة للشرح.', 'Slides ready to teach.'],
                ['الاختبار ونموذج الإجابة', 'Exam and answer key', 'أسئلة مع حلولها.', 'Questions with answers.'],
                ['أوراق العمل', 'Worksheets', 'تطبيقات وأنشطة للطلاب.', 'Practice and activities.'],
                ['سجلات المتابعة', 'Follow-up records', 'وثّق أداء الطلاب.', 'Record how students do.'],
                ['توزيع المنهج', 'Curriculum plan', 'رتّب الدروس على الأسابيع.', 'Arrange lessons by week.'],
            ], ['title_ar', 'title_en', 'desc_ar', 'desc_en']),
            'faq_title_ar' => 'أسئلة قد تهمّك',
            'faq_title_en' => 'Questions you may have',
            'faqs' => $rows([
                ['ما الذي يمكنني استخدامه مجانًا؟', 'What can I use for free?', 'إنشاء الحساب مجاني، ويمكن للطلاب تحميل ملفاتهم من صفحتهم دون تسجيل.', 'An account is free, and students download their files without signing in.'],
                ['هل أستطيع تعديل الملفات؟', 'Can I edit the files?', 'نعم، ملفات الدروس قابلة للتعديل لتناسب أسلوبك واحتياجات صفّك.', 'Yes, lesson files can be edited to suit you and your class.'],
                ['ما الصفوف التي تغطّيها المكتبة؟', 'Which grades are covered?', 'تغطّي المكتبة مواد الحاسب والمهارات الرقمية من الصف الرابع الابتدائي إلى الثالث الثانوي.', 'Computing and digital skills from grade 4 to grade 12.'],
                ['هل أحتاج اشتراكًا للشراء من المتجر؟', 'Do I need a plan to buy from the store?', 'لا، تشتري الحقيبة أو الملف الذي تحتاجه مرة واحدة دون اشتراك.', 'No, you buy the pack or file once, without a plan.'],
            ], ['q_ar', 'q_en', 'a_ar', 'a_en']),
            'pricing_title_ar' => 'قائمة الأسعار',
            'pricing_title_en' => 'Price list',
            'pricing_subtitle_ar' => 'اختر المدة التي تناسبك، ويمكنك استخدام كود خصم.',
            'pricing_subtitle_en' => 'Choose the length that suits you. You can use a coupon.',
            'cta_title_ar' => 'درس الغد يبدأ من هنا',
            'cta_title_en' => 'Tomorrow’s lesson starts here',
            'cta_subtitle_ar' => 'أنشئ حسابك المجاني وابدأ بتصفّح ملفات مادّتك.',
            'cta_subtitle_en' => 'Create your free account and browse the files of your subject.',
        ];
    }

    /** The first texts of the earlier design. Whatever still holds one of them was never edited by the owner. */
    private const EARLIER = [
        'hero_badge_ar' => ['منصة معلم الحاسب'],
        'hero_title_ar' => ['كل ما يحتاجه معلم الحاسب طوال العام', 'إدارة تعليمية آمنة ومنظمة لمعلمي الحاسب'],
        'hero_subtitle_ar' => ['تحضير، وعروض، واختبارات، ومذكرات، وسجلات لمواد الحاسب من الرابع الابتدائي إلى الثالث الثانوي. ابدأ مجانًا.', 'منصة متكاملة تجمع بين أمان الحسابات وإدارة الأجهزة، الاشتراكات وكوبونات الخصم، الإشعارات الفورية، وتقارير مالية واضحة بواجهة هادئة.'],
        'hero_cta_primary_ar' => ['ابدأ الآن مجاناً', 'أنشئ حسابًا مجانيًا'],
        'hero_cta_secondary_ar' => ['تصفّح موادك', 'استعراض الباقات'],
        'features_title_ar' => ['كل ما تحتاجه في مكان واحد'],
        'features_subtitle_ar' => ['خدمات مرتبة حسب الصف والمادة.', 'مزايا مبنية بعناية لتوفير تجربة آمنة وسلسة للمعلمين وإدارة المنصة.'],
        'pricing_title_ar' => ['باقات اشتراك مرنة وواضحة'],
        'pricing_subtitle_ar' => ['اختر الباقة المناسبة لاحتياجك مع إمكانية استخدام كوبونات الخصم.'],
        'faq_title_ar' => ['الأسئلة الشائعة'],
        'cta_title_ar' => ['جاهز للبدء مع منصة معلم الحاسب؟'],
        'cta_subtitle_ar' => ['أنشئ حسابك الآن واستفد من تجربة هادئة وآمنة ومصممة خصيصاً لك.'],
        // Lists are known by all of their titles and texts together
        'features' => ['eff4c8af10f9ef01d513f2145e8cddec', 'ddf9608b6c79060fe4ee79984dee3ada'],
        'faqs' => ['d1def1d8f825024aa041959b33297dca', '759ccf90eeb47b71c66d6d17eeb8f5f1'],
    ];

    /** Shows the new words in place of the earlier ones, and never touches what the owner wrote. They are saved with the next change. */
    private function withNewTexts(): self
    {
        $new = self::texts();
        foreach (self::EARLIER as $key => $earlier) {
            $now = is_array($this->{$key}) ? self::fingerprint($this->{$key}) : $this->{$key};
            if (! in_array($now, $earlier, true)) {
                continue;
            }
            $this->{$key} = $new[$key];
            $english = str_replace('_ar', '_en', $key);
            $this->{$english} = $new[$english];
        }

        return $this;
    }

    /** The Arabic words of a list, whatever order its keys were stored in */
    private static function fingerprint(array $rows): string
    {
        return md5(collect($rows)->map(fn ($row) => ($row['title_ar'] ?? $row['q_ar'] ?? '').'|'.($row['desc_ar'] ?? $row['a_ar'] ?? ''))->implode("\n"));
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'hero_badge_ar' => 'منصة معلم الحاسب',
            'hero_badge_en' => 'Computer Teacher Platform',
            'hero_title_ar' => 'إدارة تعليمية آمنة ومنظمة لمعلمي الحاسب',
            'hero_title_en' => 'Calm, Secure Platform Built for Computer Teachers',
            'hero_subtitle_ar' => 'منصة متكاملة تجمع بين أمان الحسابات وإدارة الأجهزة، الاشتراكات وكوبونات الخصم، الإشعارات الفورية، وتقارير مالية واضحة بواجهة هادئة.',
            'hero_subtitle_en' => 'An all-in-one platform uniting account security, device management, subscriptions & coupons, instant notifications, and clear financial reporting.',
            'hero_cta_primary_ar' => 'ابدأ الآن مجاناً',
            'hero_cta_primary_en' => 'Get Started',
            'hero_cta_secondary_ar' => 'استعراض الباقات',
            'hero_cta_secondary_en' => 'View Plans',
            'hero_video_url' => '/videos/hero.mp4',
            'show_about' => true,
            'about_badge_ar' => 'من نحن',
            'about_badge_en' => 'About Us',
            'about_title_ar' => 'منصة متخصصة لتمكين معلمي الحاسب وتقنية المعلومات',
            'about_title_en' => 'A Dedicated Platform Empowering Computer Science Teachers',
            'about_body_ar' => 'انطلقت منصة معلم الحاسب لتكون المرجع المنظّم والهادئ لكل معلم ومعلمة في تدريس مواد الحاسب والمهارات الرقمية؛ نوفر مناهج مرتبة، مرفقات جاهزة، دورات مهنية متخصصة، وتجربة آمنة تواكب متطلبات التعليم الحديث.',
            'about_body_en' => 'cmp-tch was built to be the calm, structured companion for every computer science and digital skills teacher—uniting organized curricula, ready-to-use resources, professional courses, and a secure teaching experience.',
            'about_points' => [
                [
                    'title_ar' => 'رؤيتنا التعليمية',
                    'title_en' => 'Our Educational Vision',
                    'desc_ar' => 'توفير بيئة رقمية عربية موثوقة تختصر وقت التحضير وترفع جودة الدرس الصفي.',
                    'desc_en' => 'Delivering a trusted digital hub that saves prep time and elevates classroom quality.',
                ],
                [
                    'title_ar' => 'محتوى منظّم ومحدّث',
                    'title_en' => 'Structured & Updated Content',
                    'desc_ar' => 'محتوى مصنّف بدقة حسب المرحلة والصف والفصل الدراسي والخدمة.',
                    'desc_en' => 'Content neatly organized by stage, grade, semester, and service.',
                ],
                [
                    'title_ar' => 'تطوير مهني مستمر',
                    'title_en' => 'Continuous Growth',
                    'desc_ar' => 'دورات مهنية مرئية ومصادر تطبيقية تواكب أحدث مسارات التقنية والذكاء الاصطناعي.',
                    'desc_en' => 'Practical professional courses aligned with modern technology and AI tracks.',
                ],
            ],
            'show_features' => true,
            'features_title_ar' => 'كل ما تحتاجه في مكان واحد',
            'features_title_en' => 'Everything You Need in One Place',
            'features_subtitle_ar' => 'مزايا مبنية بعناية لتوفير تجربة آمنة وسلسة للمعلمين وإدارة المنصة.',
            'features_subtitle_en' => 'Carefully engineered capabilities for a secure and calm experience.',
            'features' => [
                [
                    'title_ar' => 'حماية وأمان متقدم',
                    'title_en' => 'Advanced Account Security',
                    'desc_ar' => 'مصادقة ثنائية (2FA)، تأكيد البريد الإلكتروني، وحماية تلقائية ضد محاولات الدخول المتكررة.',
                    'desc_en' => 'Two-Factor Authentication (2FA), email verification, and automatic brute-force protection.',
                ],
                [
                    'title_ar' => 'إدارة الأجهزة المعتمدة',
                    'title_en' => 'Smart Device Control',
                    'desc_ar' => 'تحديد عدد الأجهزة لكل حساب مع اعتماد الأجهزة الجديدة وتسجيل الخروج عن بُعد بضغطة زر.',
                    'desc_en' => 'Per-user device limits, approval workflows, blocking, and instant remote logout.',
                ],
                [
                    'title_ar' => 'أدوار وصلاحيات ديناميكية',
                    'title_en' => 'Dynamic Roles & Permissions',
                    'desc_ar' => 'أدوار منظمة (مدير النظام، مدير المحتوى، المعلم) مع منح وسحب الصلاحيات بشكل مرن.',
                    'desc_en' => 'Structured roles (Admin, Content Manager, Teacher) with dynamic permission overrides.',
                ],
                [
                    'title_ar' => 'اشتراكات وكوبونات خصم',
                    'title_en' => 'Subscriptions & Coupons',
                    'desc_ar' => 'باقات مرنة مع كوبونات خصم فورية وربط جاهز مع بوابات الدفع والتحويل البنكي.',
                    'desc_en' => 'Flexible plans with live coupon discounts and integrated payment gateways.',
                ],
                [
                    'title_ar' => 'نظام مالي وفواتير تلقائية',
                    'title_en' => 'Automated Finance & Invoicing',
                    'desc_ar' => 'إصدار فواتير مرقمة شاملة الضريبة مع تقارير الإيرادات والاسترداد وتصدير CSV.',
                    'desc_en' => 'Numbered VAT invoices, revenue KPIs, refunds, and one-click CSV export.',
                ],
                [
                    'title_ar' => 'إشعارات فورية وسجل عمليات',
                    'title_en' => 'Instant Alerts & Audit Logs',
                    'desc_ar' => 'إشعارات بريدية وداخلية لكل عملية مع إمكانية إرسال تنبيهات يدوية وسجل مراقبة شامل.',
                    'desc_en' => 'Automatic email & in-app alerts, manual broadcasts, and full activity audit logs.',
                ],
            ],
            'show_pricing' => true,
            'pricing_title_ar' => 'باقات اشتراك مرنة وواضحة',
            'pricing_title_en' => 'Simple, Transparent Pricing',
            'pricing_subtitle_ar' => 'اختر الباقة المناسبة لاحتياجك مع إمكانية استخدام كوبونات الخصم.',
            'pricing_subtitle_en' => 'Choose the plan that fits your needs with discount coupon support.',
            'show_faq' => true,
            'faq_title_ar' => 'الأسئلة الشائعة',
            'faq_title_en' => 'Frequently Asked Questions',
            'faqs' => [
                [
                    'q_ar' => 'كيف يتم اعتماد جهازي بعد التسجيل؟',
                    'q_en' => 'How is my device approved after signing up?',
                    'a_ar' => 'يتم تسجيل جهازك تلقائياً عند أول دخول ويمكن لمدير النظام اعتماده فوراً من لوحة إدارة الأجهزة.',
                    'a_en' => 'Your device is registered automatically on first login and can be approved immediately by an administrator.',
                ],
                [
                    'q_ar' => 'هل يمكنني استخدام كوبون خصم عند الاشتراك؟',
                    'q_en' => 'Can I use a discount coupon when subscribing?',
                    'a_ar' => 'نعم، يمكنك إدخال كود الخصم في صفحة الاشتراكات ومعاينة السعر بعد الخصم قبل إتمام الدفع.',
                    'a_en' => 'Yes, enter your coupon code on the Subscriptions page to preview the discounted price before checkout.',
                ],
                [
                    'q_ar' => 'هل يوجد مظهر داكن للموقع؟',
                    'q_en' => 'Is there a dark look?',
                    'a_ar' => 'نعم، زر المظهر أعلى الصفحة ينقلك بين الفاتح والداكن في أي وقت.',
                    'a_en' => 'Yes, the button at the top switches between light and dark at any time.',
                ],
            ],
            'show_cta' => true,
            'cta_title_ar' => 'جاهز للبدء مع منصة معلم الحاسب؟',
            'cta_title_en' => 'Ready to Get Started with Computer Teacher?',
            'cta_subtitle_ar' => 'أنشئ حسابك الآن واستفد من تجربة هادئة وآمنة ومصممة خصيصاً لك.',
            'cta_subtitle_en' => 'Create your account today and enjoy a calm, secure platform built for you.',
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
            'footer_text_ar' => 'جميع الحقوق محفوظة لمنصة معلم الحاسب.',
            'footer_text_en' => 'All rights reserved to Computer Teacher.',
        ];
    }
}
