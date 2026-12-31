<?php

namespace Tests\Feature;

use App\Models\ContentItem;
use App\Models\ContentType;
use App\Models\Curriculum;
use App\Models\LandingSetting;
use App\Models\ProfessionalCourse;
use App\Models\User;
use App\Services\DeviceManager;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_landing_page_loads_and_admin_can_update_settings(): void
    {
        Notification::fake();

        $this->get('/')->assertOk();

        $admin = User::where('email', 'admin@cmptch.sa')->firstOrFail();

        $this->actingAs($admin)
            ->withCookie(DeviceManager::COOKIE_NAME, 'landing-admin-dev')
            ->put('/landing-management', [
                'hero_badge_ar' => 'إصدار جديد',
                'hero_badge_en' => 'New Release',
                'hero_title_ar' => 'عنوان رئيسي محدث',
                'hero_title_en' => 'Updated Hero Title',
                'hero_subtitle_ar' => 'وصف محدث',
                'hero_subtitle_en' => 'Updated subtitle',
                'show_about' => true,
                'show_contact' => true,
                'show_features' => true,
                'features' => [
                    ['title_ar' => 'ميزة 1', 'title_en' => 'Feature 1', 'desc_ar' => 'وصف 1', 'desc_en' => 'Desc 1'],
                ],
                'show_pricing' => false,
                'show_faq' => true,
                'faqs' => [
                    ['q_ar' => 'سؤال؟', 'q_en' => 'Question?', 'a_ar' => 'إجابة', 'a_en' => 'Answer'],
                ],
                'show_cta' => true,
                'contact_email' => 'brdweelahmed@gmail.com',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $settings = LandingSetting::current()->fresh();
        $this->assertEquals('عنوان رئيسي محدث', $settings->hero_title_ar);
        $this->assertFalse($settings->show_pricing);
        $this->assertCount(1, $settings->features);
    }

    public function test_the_pages_around_the_home_page_follow_what_the_site_holds(): void
    {
        Cache::flush();
        ProfessionalCourse::query()->update(['is_published' => false]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('license', null)
            ->where('siteNav.sections', fn ($sections) => ! collect($sections)->contains('license'))
            ->has('plans.0.price')
            ->has('services.0.name_ar')
            ->where('products', fn ($products) => count($products) <= 3 && ! str_contains(json_encode($products), 'file_')));
        $this->get('/licence')->assertRedirect('/');
        $this->get('/plans')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Landing/Plans')->has('plans.0.price'));
        $this->get('/about')->assertInertia(fn (Assert $page) => $page->component('Landing/About')->has('landing.contact_email'));

        $course = ProfessionalCourse::create(['title_ar' => 'الرخصة المهنية', 'title_en' => 'Licence', 'is_published' => true, 'is_free' => true]);
        $course->lessons()->create(['title_ar' => 'درس', 'title_en' => 'Lesson', 'sort_order' => 1]);
        LandingSetting::current()->update(['show_pricing' => false, 'show_about' => false, 'show_contact' => false]);
        Cache::flush();

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('siteNav.sections', fn ($sections) => collect($sections)->contains('license'))
            ->where('plans', []));
        $this->get('/licence')->assertInertia(fn (Assert $page) => $page
            ->component('Landing/Licence')
            ->where('license.lessons', 1)
            ->where('license.free', true)
            ->where('hasPlans', false));
        $this->get('/plans')->assertRedirect('/');
        $this->get('/about')->assertRedirect('/');
    }

    public function test_a_visitor_sees_how_many_published_files_a_subject_has(): void
    {
        $row = Curriculum::whereHas('semester', fn ($q) => $q->where('is_current', true))->whereNull('academic_track_id')->firstOrFail();
        $admin = User::where('email', 'admin@cmptch.sa')->firstOrFail();
        foreach (['published', 'published', 'draft'] as $i => $status) {
            ContentItem::create([
                ...$row->only(['academic_year_id', 'educational_stage_id', 'semester_id', 'grade_id', 'subject_id']),
                'content_type_id' => ContentType::value('id'), 'title' => "ملف {$i}", 'status' => $status, 'created_by' => $admin->id,
            ]);
        }
        Cache::flush();

        $subjects = collect($this->get('/')->assertOk()->viewData('page')['props']['subjects']);
        $found = $subjects->firstWhere('id', $row->id);
        $this->assertSame(2, $found['files_count']);
        $this->assertSame($row->grade_id, $found['grade']['id']);
        $this->assertStringNotContainsString('ملف 0', json_encode($subjects->all(), JSON_UNESCAPED_UNICODE));
    }

    public function test_the_new_words_replace_only_what_the_owner_never_wrote(): void
    {
        LandingSetting::current()->update([
            'hero_title_ar' => 'كل ما يحتاجه معلم الحاسب طوال العام',
            'cta_title_ar' => 'عنوان كتبه المالك',
            'faqs' => [['q_ar' => 'سؤال المالك؟', 'q_en' => '', 'a_ar' => 'إجابة', 'a_en' => '']],
        ]);

        $now = LandingSetting::current();
        $this->assertSame(LandingSetting::texts()['hero_title_ar'], $now->hero_title_ar);
        $this->assertSame('عنوان كتبه المالك', $now->cta_title_ar);
        $this->assertSame('سؤال المالك؟', $now->faqs[0]['q_ar']);
    }
}
