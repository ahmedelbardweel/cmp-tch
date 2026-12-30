<?php

namespace Tests\Feature;

use App\Models\NewsPost;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class NewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_news_are_gone_from_the_site_and_old_links_go_home(): void
    {
        $this->seed(DatabaseSeeder::class);
        // What an older database still holds
        Permission::create(['slug' => 'news.view', 'group' => 'news', 'name_ar' => 'الأخبار', 'name_en' => 'News']);
        NewsPost::create(['slug' => 'old', 'title_ar' => 'خبر', 'body_ar' => 'نص', 'is_published' => true, 'published_at' => now()]);

        $this->get('/news')->assertRedirect('/');
        $this->get('/news/old')->assertRedirect('/');
        $this->getJson('/api/v1/news')->assertNotFound();
        $this->get('/')->assertOk()->assertInertia(fn (Page $page) => $page->missing('news'));

        $admin = User::where('role_id', Role::where('slug', Role::ADMIN)->value('id'))->firstOrFail();
        $this->actingAs($admin)->withHeaders(['X-Device-ID' => 'no-news']);
        $this->get('/news-management')->assertNotFound();
        $this->get('/roles')->assertInertia(fn (Page $page) => $page->where('permissions', fn ($list) => collect($list)->where('group', 'news')->isEmpty()));
    }
}
