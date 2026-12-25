<?php

namespace Tests\Feature;

use App\Models\NewsPost;
use App\Models\User;
use App\Services\DeviceManager;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NewsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_can_manage_site_news_and_public_can_view_published_articles(): void
    {
        Notification::fake();

        $admin = User::where('email', 'admin@cmptch.sa')->firstOrFail();

        $this->actingAs($admin)
            ->withCookie(DeviceManager::COOKIE_NAME, 'news-admin-dev')
            ->post('/news-management', [
                'title_ar' => 'إطلاق منصة معلم الحاسب',
                'title_en' => 'Computer Teacher Launch',
                'body_ar' => 'تفاصيل الخبر الأول على المنصة.',
                'body_en' => 'Details of our first announcement.',
                'is_published' => true,
                'is_pinned' => true,
            ])
            ->assertRedirect();

        $post = NewsPost::firstOrFail();
        $this->assertTrue($post->is_published);
        $this->assertTrue($post->is_pinned);

        // Public news index & single article load cleanly
        $this->get('/news')->assertOk();
        $this->get("/news/{$post->slug}")->assertOk();
        $this->getJson('/api/v1/news')->assertOk()->assertJsonCount(1, 'data');

        // Unpublish hides it from public view
        $this->actingAs($admin)
            ->withCookie(DeviceManager::COOKIE_NAME, 'news-admin-dev')
            ->patch("/news-management/{$post->id}/toggle-publish")
            ->assertRedirect();

        $this->get("/news/{$post->slug}")->assertNotFound();
    }
}
