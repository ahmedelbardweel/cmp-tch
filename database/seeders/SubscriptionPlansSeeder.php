<?php

namespace Database\Seeders;

use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class SubscriptionPlansSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'slug' => 'semester-plan',
                'name_ar' => 'باقة الفصل الدراسي',
                'name_en' => 'Semester Plan',
                'description_ar' => 'مثالية لمعلم الحاسب خلال فصل دراسي كامل مع وصول شامل للمناهج والمرفقات الجاهزة.',
                'description_en' => 'Ideal for a full academic semester with complete access to curricula and ready-to-use files.',
                'price' => 149.00,
                'currency' => 'SAR',
                'duration_days' => 120,
                'max_devices' => 2,
                'daily_download_limit' => 30,
                'monthly_download_limit' => 300,
                'allow_weekly_distribution' => true,
                'features_ar' => [
                    'وصول كامل لجميع المراحل والمناهج والوحدات والدروس',
                    'تحميل العروض التقديمية وأوراق العمل وملفات PDF وWord',
                    'التوزيع الأسبوعي للمنهج جاهز للطباعة والاستخدام',
                    'حتى جهازين معتمدين مع حماية وأمان الحساب',
                    'حفظ الدروس والمرفقات في «محفوظاتي» للرجوع السريع',
                    'دعم فني عبر البريد الإلكتروني والواتساب',
                ],
                'features_en' => [
                    'Full access to all stages, curricula, units, and lessons',
                    'Download presentations, worksheets, PDF & Word files',
                    'Ready-to-use weekly curriculum distribution plans',
                    'Up to 2 approved devices with full account protection',
                    'Save lessons and attachments to Bookmarks for quick access',
                    'Technical support via Email and WhatsApp',
                ],
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'slug' => 'annual-pro',
                'name_ar' => 'الباقة السنوية الشاملة',
                'name_en' => 'Annual Pro Plan',
                'description_ar' => 'تغطية كاملة طوال العام الدراسي بجميع فصوله مع التحديثات المستمرة والدورة المهنية.',
                'description_en' => 'Complete full-year coverage across all semesters, continuous updates, and professional courses.',
                'price' => 299.00,
                'currency' => 'SAR',
                'duration_days' => 365,
                'max_devices' => 3,
                'daily_download_limit' => 60,
                'monthly_download_limit' => 800,
                'allow_weekly_distribution' => true,
                'features_ar' => [
                    'وصول شامل لجميع المناهج والمرفقات طوال العام الدراسي',
                    'يشمل الدورة المهنية وجميع تحديثات المنهج الجديدة مجاناً',
                    'التوزيع الأسبوعي والخطط الفصلية لجميع الصفوف والمسارات',
                    'حتى 3 أجهزة معتمدة (كمبيوتر، جوال، جهاز لوحي)',
                    'توفير يتجاوز 30% مقارنة بالاشتراك الفصلي',
                    'أولوية في الدعم الفني واستجابة سريعة للاستفسارات',
                ],
                'features_en' => [
                    'Full access to all curricula and resources all academic year',
                    'Includes Professional Courses and all new curriculum updates',
                    'Weekly distributions and semester plans for all grades & tracks',
                    'Up to 3 approved devices (desktop, mobile, tablet)',
                    'Save over 30% compared to semester-by-semester plans',
                    'Priority technical support and faster response time',
                ],
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'slug' => 'vip-educator',
                'name_ar' => 'باقة التميّز والدورات (VIP)',
                'name_en' => 'VIP Educator Plan',
                'description_ar' => 'للمعلمين المتميزين والمشرفين التربويين الباحثين عن أقصى مرونة وتحميل مفتوح ومزايا حصرية.',
                'description_en' => 'Built for senior educators and supervisors seeking maximum flexibility and unlimited downloads.',
                'price' => 499.00,
                'currency' => 'SAR',
                'duration_days' => 365,
                'max_devices' => 5,
                'daily_download_limit' => null,
                'monthly_download_limit' => null,
                'allow_weekly_distribution' => true,
                'features_ar' => [
                    'جميع مزايا الباقة السنوية الشاملة بلا قيود',
                    'وصول كامل لجميع الدورات المهنية المتقدمة والملفات الحصرية',
                    'تحميل مفتوح للمرفقات وبنوك الأسئلة والنماذج التقويمية',
                    'حتى 5 أجهزة معتمدة مع أولوية اعتماد الأجهزة',
                    'إشعارات فورية بكل تحديث أو ملف جديد يُضاف للمنهج',
                    'دعم فني مباشر ومخصص عبر واتساب',
                ],
                'features_en' => [
                    'Everything in the Annual Pro Plan with no limits',
                    'Full access to all advanced professional courses & exclusive packs',
                    'Unlimited downloads for attachments, question banks & assessments',
                    'Up to 5 approved devices with priority device approval',
                    'Instant notifications for every new curriculum file or update',
                    'Dedicated direct WhatsApp support',
                ],
                'is_active' => true,
                'sort_order' => 3,
            ],
        ];

        foreach ($plans as $plan) {
            SubscriptionPlan::updateOrCreate(['slug' => $plan['slug']], $plan);
        }

        Cache::forget('landing_page_data');
    }
}
