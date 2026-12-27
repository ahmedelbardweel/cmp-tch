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

    public function test_lesson_video_is_streamed_in_bounded_pieces(): void
    {
        Storage::fake('local');
        $size = 5 * 1024 * 1024;
        Storage::disk('local')->put('course-videos/v.mp4', str_repeat('a', $size));
        $admin = $this->user(Role::ADMIN);
        $course = ProfessionalCourse::create(['title_ar' => 'دورة', 'is_published' => true, 'created_by' => $admin->id]);
        $lesson = CourseLesson::create(['professional_course_id' => $course->id, 'title_ar' => 'درس', 'video_path' => 'local:course-videos/v.mp4', 'sort_order' => 1, 'is_published' => true]);
        $client = $this->actingAs($admin)->withHeaders(['X-Device-ID' => 'hard-006']);
        $url = "/courses/lessons/{$lesson->id}/stream";
        $chunk = 4 * 1024 * 1024;

        $client->get($url, ['Range' => 'bytes=0-'])->assertStatus(206)
            ->assertHeader('Content-Range', 'bytes 0-'.($chunk - 1)."/{$size}")
            ->assertHeader('Content-Length', (string) $chunk);
        $client->get($url, ['Range' => "bytes={$chunk}-"])->assertStatus(206)
            ->assertHeader('Content-Range', "bytes {$chunk}-".($size - 1)."/{$size}");
        $client->get($url, ['Range' => 'bytes=-100'])->assertStatus(206)
            ->assertHeader('Content-Range', 'bytes '.($size - 100).'-'.($size - 1)."/{$size}");
    }

    public function test_r2_lesson_video_plays_from_a_signed_storage_address(): void
    {
        config(['filesystems.disks.s3.key' => 'k', 'filesystems.disks.s3.secret' => 's', 'filesystems.disks.s3.bucket' => 'b', 'filesystems.disks.s3.endpoint' => 'https://r2.example.test']);
        $admin = $this->user(Role::ADMIN);
        $course = ProfessionalCourse::create(['title_ar' => 'دورة', 'is_published' => true, 'created_by' => $admin->id]);
        CourseLesson::create(['professional_course_id' => $course->id, 'title_ar' => 'درس', 'video_path' => 'r2:course-videos/v.mp4', 'sort_order' => 1, 'is_published' => true]);

        $response = $this->actingAs($admin)->withHeaders(['X-Device-ID' => 'hard-007'])->get("/courses/{$course->id}")->assertOk();

        $this->assertStringStartsWith('https://r2.example.test/b/course-videos/v.mp4?', $response->viewData('page')['props']['videoSrc']);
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

    public function test_remote_logout_removes_the_session_and_keeps_other_devices_remembered(): void
    {
        config(['session.driver' => 'database']);
        $teacher = $this->user(Role::TEACHER);
        $teacher->forceFill(['remember_token' => 'old'])->save();
        $device = UserDevice::create(['user_id' => $teacher->id, 'device_uuid' => 'hard-device-5', 'device_name' => 'x', 'platform' => 'x', 'browser' => 'x', 'status' => 'approved', 'session_id' => 'sess-1']);
        DB::table('sessions')->insert(['id' => 'sess-1', 'user_id' => $teacher->id, 'payload' => '', 'last_activity' => time()]);

        app(DeviceManager::class)->terminateSessions($device);

        $this->assertDatabaseMissing('sessions', ['id' => 'sess-1']);
        // The signed-out device is refused by DeviceManager::mayResume (see LoginAndDevicesTest).
        $this->assertNull($device->fresh()->session_id);
        $this->assertSame('old', $teacher->fresh()->remember_token);
    }
}
