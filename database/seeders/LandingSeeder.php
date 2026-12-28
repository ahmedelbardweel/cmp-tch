<?php

namespace Database\Seeders;

use App\Models\LandingSetting;
use Illuminate\Database\Seeder;

/** The home page in the words of the owner's list of services. Everything here can be edited from the site. */
class LandingSeeder extends Seeder
{
    public function run(): void
    {
        // Never replaces what the owner wrote
        if (LandingSetting::exists()) {
            return;
        }

        $features = [
            ['تحضير وعروض جاهزة', 'Ready plans and slides', 'تحضير، وعرض تقديمي، وقصة مدخل، وخريطة مفاهيمية لكل درس.', 'A plan, slides, an opening story and a concept map for each lesson.'],
            ['اختبارات وبنك أسئلة', 'Exams and a question bank', 'اختبارات وحدات وفترية ونهائية، نظرية وعملية، مع نماذج الإجابة.', 'Unit, periodic and final exams, theory and practice, with answer keys.'],
            ['مذكرات قابلة للتعديل', 'Editable booklets', 'أوراق عمل، وأنشطة، وملخصات، وخطط إثرائية وعلاجية.', 'Worksheets, activities, summaries, enrichment and remedial plans.'],
            ['سجلات وتقارير', 'Records and reports', 'سجلات متابعة، وتوزيع منهج ودرجات، وتقارير جاهزة.', 'Follow-up records, curriculum and marks plans, and ready reports.'],
            ['ملف الإنجاز والشهادات', 'Portfolio and certificates', 'نماذج لملف الإنجاز، والسيرة الذاتية، وشهادات الشكر.', 'Templates for your portfolio, CV and thank-you certificates.'],
            ['الرخصة المهنية', 'Professional licence', 'شرح المعايير مع أسئلة تحاكي الاختبار، والمعيار الأول مجانًا.', 'Every standard explained with practice questions. The first is free.'],
        ];
        $faqs = [
            ['ماذا أحصل عليه مجانًا؟', 'What do I get for free?', 'سجّل دون دفع، وحمّل ملفات الدرس الأول أو الوحدة الأولى حسب نوع الملف. وتجد مقارنة كاملة في صفحة الاشتراكات.', 'Sign up without paying and download the first lesson or the first unit, depending on the file type. The full comparison is on the subscriptions page.'],
            ['هل أستطيع تعديل الملفات؟', 'Can I edit the files?', 'نعم، النسخ المخصصة للمشتركين قابلة للتعديل.', 'Yes, subscribers get versions they can edit.'],
            ['أدرّس مادة واحدة، هل أشترك في الكل؟', 'I teach one subject. Do I need everything?', 'لا، توجد باقة لمادة واحدة تختارها عند الدفع.', 'No, there is a plan for one subject you choose at checkout.'],
            ['هل يحتاج الطالب إلى حساب؟', 'Do students need an account?', 'لا، صفحة الطلاب مفتوحة للجميع دون تسجيل.', 'No, the students’ page is open to everyone.'],
        ];
        $rows = fn (array $list, array $keys) => array_map(fn ($row) => array_combine($keys, $row), $list);

        LandingSetting::create([
            ...LandingSetting::defaults(),
            'hero_title_ar' => 'كل ما يحتاجه معلم الحاسب طوال العام',
            'hero_title_en' => 'Everything a computer teacher needs, all year',
            'hero_subtitle_ar' => 'تحضير، وعروض، واختبارات، ومذكرات، وسجلات لمواد الحاسب من الرابع الابتدائي إلى الثالث الثانوي. ابدأ مجانًا.',
            'hero_subtitle_en' => 'Plans, slides, exams, booklets and records for computing subjects from grade 4 to grade 12. Start for free.',
            'features_subtitle_ar' => 'خدمات مرتبة حسب المادة والوحدة والدرس.',
            'features_subtitle_en' => 'Services arranged by subject, unit and lesson.',
            'features' => $rows($features, ['title_ar', 'title_en', 'desc_ar', 'desc_en']),
            'faqs' => $rows($faqs, ['q_ar', 'q_en', 'a_ar', 'a_en']),
            'social_twitter' => 'https://x.com/mo3alemlhaseb',
            'social_instagram' => 'https://instagram.com/mo3alemlhaseb',
            'social_youtube' => 'https://youtube.com/@mo3alemlhaseb',
            'social_telegram' => 'https://t.me/mo3alemlhaseb',
            'social_tiktok' => null,
        ]);
    }
}
