<?php

namespace Database\Seeders;

use App\Models\Coupon;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

class SubscriptionPlansSeeder extends Seeder
{
    public function run(): void
    {
        // The same three lengths for one subject and for all of them: a month, a semester (five months) and a year
        $files = [
            'all-subjects' => [
                'جميع المواد', 'All Subjects', 4, null, 'ملفات جميع المواد والصفوف', 'Files for every subject and grade',
                [['', 'شهر', 'Monthly', 30, 99], ['-semester', 'فصل دراسي', 'Semester', 150, 399], ['-year', 'سنة كاملة', 'Yearly', 365, 699]],
                ['لمن يدرّس أكثر من مادة أو صف.', 'For teachers of more than one subject or grade.'],
            ],
            'one-subject' => [
                'مادة واحدة', 'One Subject', 2, 1, 'كل ملفات المادة التي تختارها', 'Every file of the subject you choose',
                [['', 'شهر', 'Monthly', 30, 49], ['-semester', 'فصل دراسي', 'Semester', 150, 199], ['-year', 'سنة كاملة', 'Yearly', 365, 349]],
                ['اختر مادتك عند الدفع، وتُفتح لك كل ملفاتها.', 'Choose your subject at checkout and open all of its files.'],
            ],
        ];
        $saving = [30 => null, 150 => ['خمسة أشهر بتوفير نحو 19% عن الدفع الشهري.', 'Five months, about 19% less than paying monthly.'], 365 => ['سنة كاملة بتوفير نحو 41% عن الدفع الشهري.', 'A whole year, about 41% less than paying monthly.']];
        $plans = [];
        foreach ($files as $slug => [$ar, $en, $devices, $limit, $what, $whatEn, $lengths, $about]) {
            foreach ($lengths as [$end, $length, $lengthEn, $days, $price]) {
                $text = $saving[$days] ?? $about;
                $plans[] = [
                    'slug' => $slug.$end, 'name_ar' => "{$ar}: {$length}", 'name_en' => "{$en}, {$lengthEn}",
                    'description_ar' => $text[0], 'description_en' => $text[1],
                    'price' => $price, 'duration_days' => $days, 'max_devices' => $devices, 'subjects_limit' => $limit,
                    'features_ar' => [$what, 'جميع النسخ قابلة للتعديل', 'الرخصة المهنية ودوراتها', $devices === 2 ? 'جهازان' : "حتى {$devices} أجهزة"],
                    'features_en' => [$whatEn, 'Every file can be edited', 'Courses and the professional licence', "{$devices} devices"],
                    // One subject is shown first
                    'sort_order' => count($plans) % 3 + ($limit ? 1 : 4),
                ];
            }
        }
        $plans[] = [
            'slug' => 'courses-only', 'name_ar' => 'الرخصة المهنية فقط: سنة', 'name_en' => 'Professional Licence Only, Yearly',
            'description_ar' => 'الرخصة المهنية ودورات المعلمين دون ملفات المواد.',
            'description_en' => 'The professional licence and teacher courses, without subject files.',
            'price' => 99, 'duration_days' => 365, 'max_devices' => 2, 'covers_content' => false, 'allow_weekly_distribution' => false,
            'features_ar' => ['شرح معايير الرخصة', 'أسئلة تحاكي الاختبار مع إجاباتها', 'دورات معلمي الحاسب', 'جهازان'],
            'features_en' => ['The licence standards explained', 'Practice questions with answers', 'Courses for computer teachers', '2 devices'],
            'sort_order' => 7,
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
