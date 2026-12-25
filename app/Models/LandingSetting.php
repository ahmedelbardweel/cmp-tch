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
        'contact_email',
        'blog_url',
        'login_url',
        'footer_text_ar',
        'footer_text_en',
    ];

    protected function casts(): array
    {
        return [
            'show_features' => 'boolean',
            'show_pricing' => 'boolean',
            'show_faq' => 'boolean',
            'show_cta' => 'boolean',
            'features' => 'array',
            'faqs' => 'array',
        ];
    }

    public static function current(): self
    {
        return self::first() ?? self::create(self::defaults());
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
                    'q_ar' => 'هل تدعم المنصة الوضع الداكن واللغة الإنجليزية؟',
                    'q_en' => 'Does the platform support Dark Mode and English?',
                    'a_ar' => 'نعم، يمكنك التبديل الفوري بين الوضع الفاتح والداكن وبين العربية والإنجليزية في أي وقت.',
                    'a_en' => 'Yes, you can switch seamlessly between Light/Dark mode and Arabic/English at any time.',
                ],
            ],
            'show_cta' => true,
            'cta_title_ar' => 'جاهز للبدء مع منصة معلم الحاسب؟',
            'cta_title_en' => 'Ready to Get Started with Computer Teacher?',
            'cta_subtitle_ar' => 'أنشئ حسابك الآن واستفد من تجربة هادئة وآمنة ومصممة خصيصاً لك.',
            'cta_subtitle_en' => 'Create your account today and enjoy a calm, secure platform built for you.',
            'contact_email' => 'brdweelahmed@gmail.com',
            'footer_text_ar' => 'جميع الحقوق محفوظة لمنصة معلم الحاسب.',
            'footer_text_en' => 'All rights reserved to Computer Teacher.',
        ];
    }
}
