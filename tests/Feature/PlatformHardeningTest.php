<?php

namespace Tests\Feature;

use App\Models\CourseLesson;
use App\Models\ProfessionalCourse;
use App\Models\Role;
use App\Models\User;
use App\Models\UserDevice;
use App\Services\DeviceManager;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PlatformHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Notification::fake();
    }

    private function user(string $role): User
    {
        return User::factory()->create([
            'role_id' => Role::where('slug', $role)->value('id'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_home_page_survives_a_real_cache_store_and_is_not_publicly_cached(): void
    {
        config(['cache.default' => 'database']);

        $first = $this->get('/')->assertOk();
        $second = $this->get('/')->assertOk();

        $this->assertEquals($first->viewData('page')['props']['landing'], $second->viewData('page')['props']['landing']);
        $this->assertStringNotContainsString('public', (string) $second->headers->get('Cache-Control'));
    }

    public function test_dashboard_stays_within_a_small_query_budget(): void
    {
        $teacher = $this->user(Role::TEACHER);
        DB::enableQueryLog();

        $this->actingAs($teacher)->withHeaders(['X-Device-ID' => 'hard-001'])->get('/dashboard')->assertOk();

        $this->assertLessThanOrEqual(20, count(DB::getQueryLog()));
    }

    public function test_course_files_are_private_and_served_through_the_app(): void
    {
        Storage::fake('local');
        $admin = $this->user(Role::ADMIN);
        $course = ProfessionalCourse::create(['title_ar' => 'دورة', 'is_published' => true, 'created_by' => $admin->id]);

        $this->actingAs($admin)->withHeaders(['X-Device-ID' => 'hard-002'])
            ->post("/courses-management/{$course->id}/lessons", [
                'title_ar' => 'درس',
                'attachment_file' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
            ])->assertSessionHasNoErrors();

        $lesson = CourseLesson::firstOrFail();
        $this->assertStringStartsWith('local:course-attachments/', $lesson->attachment_path);
        $this->get("/courses/lessons/{$lesson->id}/attachment")->assertOk()->assertDownload('notes.pdf');

        $this->app['auth']->logout();
        $this->get("/courses/lessons/{$lesson->id}/attachment")->assertRedirect('/login');
    }

    public function test_direct_upload_keys_must_match_the_issued_format(): void
    {
        $admin = $this->user(Role::ADMIN);
        $course = ProfessionalCourse::create(['title_ar' => 'دورة', 'is_published' => true, 'created_by' => $admin->id]);

        $this->actingAs($admin)->withHeaders(['X-Device-ID' => 'hard-003'])
            ->post("/courses-management/{$course->id}/lessons", ['title_ar' => 'درس', 'r2_video_key' => 'store-products/2026/01/secret.pptx'])
            ->assertSessionHasErrors('video_file');
    }

    public function test_news_images_are_served_from_the_media_route(): void
    {
        Storage::fake('local');
        $admin = $this->user(Role::ADMIN);

        $this->actingAs($admin)->withHeaders(['X-Device-ID' => 'hard-004'])
            ->post('/news-management', ['title_ar' => 'خبر', 'title_en' => 'News', 'body_ar' => 'نص', 'image_file' => UploadedFile::fake()->image('a.jpg')])
            ->assertSessionHasNoErrors();

        $url = \App\Models\NewsPost::latest('id')->firstOrFail()->image_url;
        $this->assertStringStartsWith('/media/', $url);
        $this->get($url)->assertOk();
        $this->get('/media/../../.env')->assertNotFound();
    }

    public function test_remote_logout_removes_the_session_and_remember_token(): void
    {
        config(['session.driver' => 'database']);
        $teacher = $this->user(Role::TEACHER);
        $teacher->forceFill(['remember_token' => 'old'])->save();
        $device = UserDevice::create(['user_id' => $teacher->id, 'device_uuid' => 'hard-device-5', 'device_name' => 'x', 'platform' => 'x', 'browser' => 'x', 'status' => 'approved', 'session_id' => 'sess-1']);
        DB::table('sessions')->insert(['id' => 'sess-1', 'user_id' => $teacher->id, 'payload' => '', 'last_activity' => time()]);

        app(DeviceManager::class)->terminateSessions($device);

        $this->assertDatabaseMissing('sessions', ['id' => 'sess-1']);
        $this->assertNotSame('old', $teacher->fresh()->remember_token);
    }
}
