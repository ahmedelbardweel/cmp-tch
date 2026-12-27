<?php

namespace Tests\Feature;

use App\Models\LandingSetting;
use App\Models\User;
use App\Services\DeviceManager;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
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
}
