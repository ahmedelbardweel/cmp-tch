<?php

namespace Tests\Feature;

use App\Models\ContentType;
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

    public function test_the_page_shows_the_real_services_and_only_a_published_licence_course(): void
    {
        Cache::flush();
        $count = ContentType::where('is_active', true)->count();
        ProfessionalCourse::query()->update(['is_published' => false]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('services.count', $count)
            ->has('services.shown', min(9, $count))
            ->where('license', null)
            ->where('siteNav.sections', fn ($sections) => ! collect($sections)->contains('license'))
            ->missing('stats'));

        $course = ProfessionalCourse::create(['title_ar' => 'الرخصة المهنية', 'title_en' => 'Licence', 'is_published' => true, 'is_free' => true]);
        $course->lessons()->create(['title_ar' => 'درس', 'title_en' => 'Lesson', 'sort_order' => 1]);
        Cache::flush();

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('license.lessons', 1)
            ->where('license.free', true)
            ->where('siteNav.sections', fn ($sections) => collect($sections)->contains('license')));
    }
}
