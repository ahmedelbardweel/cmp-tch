<?php

namespace Database\Seeders;

use App\Models\Coupon;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

class SubscriptionPlansSeeder extends Seeder
{
    public function run(): void
    {
        // The licence course has no agreed price yet, so its plan stays hidden until the owner sets one
        $plans = [
            [
                'slug' => 'all-subjects',
                'name_ar' => 'جميع المواد: شهر',
                'name_en' => 'All Subjects, Monthly',
                'description_ar' => 'لمن يدرّس أكثر من مادة أو صف.',
                'description_en' => 'For teachers of more than one subject or grade.',
                'price' => 99,
                'duration_days' => 30,
                'max_devices' => 4,
                'features_ar' => ['ملفات جميع المواد والصفوف', 'جميع النسخ قابلة للتعديل', 'الرخصة المهنية ودوراتها', 'حتى 4 أجهزة'],
                'features_en' => ['Files for every subject and grade', 'Every file can be edited', 'Courses and the professional licence', 'Up to 4 devices'],
                'sort_order' => 2,
            ],
            [
                'slug' => 'one-subject',
                'name_ar' => 'مادة واحدة: شهر',
                'name_en' => 'One Subject, Monthly',
                'description_ar' => 'اختر مادتك عند الدفع، وتُفتح لك كل ملفاتها.',
                'description_en' => 'Choose your subject at checkout and open all of its files.',
                'price' => 49,
                'duration_days' => 30,
                'max_devices' => 2,
                'subjects_limit' => 1,
                'features_ar' => ['كل ملفات المادة التي تختارها', 'جميع النسخ قابلة للتعديل', 'الرخصة المهنية ودوراتها', 'جهازان'],
                'features_en' => ['Every file of the subject you choose', 'Every file can be edited', 'Courses and the professional licence', '2 devices'],
                'sort_order' => 1,
            ],
            [
                'slug' => 'all-subjects-year',
                'name_ar' => 'جميع المواد: سنة كاملة',
                'name_en' => 'All Subjects, Yearly',
                'description_ar' => 'العام الدراسي كله بدفعة واحدة وتوفير نحو 24%.',
                'description_en' => 'The whole school year in one payment, about 24% less.',
                'price' => 899,
                'duration_days' => 365,
                'max_devices' => 6,
                'features_ar' => ['ملفات جميع المواد والصفوف', 'جميع النسخ قابلة للتعديل', 'الرخصة المهنية ودوراتها', 'حتى 6 أجهزة'],
                'features_en' => ['Files for every subject and grade', 'Every file can be edited', 'Courses and the professional licence', 'Up to 6 devices'],
                'sort_order' => 3,
            ],
            [
                'slug' => 'courses-only',
                'name_ar' => 'الرخصة المهنية فقط',
                'name_en' => 'Professional Licence Only',
                'description_ar' => 'الرخصة المهنية ودورات المعلمين دون ملفات المواد.',
                'description_en' => 'The professional licence and teacher courses, without subject files.',
                'price' => 99,
                'duration_days' => 365,
                'max_devices' => 2,
                'covers_content' => false,
                'allow_weekly_distribution' => false,
                'features_ar' => ['شرح جميع معايير الرخصة', 'أسئلة تحاكي الاختبار مع إجاباتها', 'دورات معلمي الحاسب'],
                'features_en' => ['Every licence standard explained', 'Practice questions with answers', 'Courses for computer teachers'],
                'is_active' => false,
                'sort_order' => 4,
            ],
        ];

        foreach ($plans as $plan) {
            SubscriptionPlan::updateOrCreate(['slug' => $plan['slug']], ['currency' => 'SAR', 'is_active' => true, 'includes_courses' => true, ...$plan]);
        }

        Coupon::firstOrCreate(
            ['code' => 'WELCOME20'],
            [
                'type' => Coupon::TYPE_PERCENT,
                'value' => 20,
                'max_uses' => 100,
                'min_amount' => 40,
                'is_active' => true,
            ]
        );
    }
}
