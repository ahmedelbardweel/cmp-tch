<?php

namespace Tests\Feature;

use App\Models\CourseLesson;
use App\Models\ProfessionalCourse;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ServerUploadTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        // Even where R2 is connected, new files stay on this server
        config(['filesystems.uploads_on_server' => true, 'filesystems.disks.s3.key' => 'k', 'filesystems.disks.s3.secret' => 's', 'filesystems.disks.s3.bucket' => 'b', 'filesystems.disks.s3.endpoint' => 'https://r2.example.test']);
        $this->admin = User::factory()->create(['is_active' => true, 'role_id' => Role::where('slug', Role::ADMIN)->value('id')]);
        $this->actingAs($this->admin)->withHeaders(['X-Device-ID' => 'up-001']);
    }

    private function begin(string $folder, string $name, int $size): array
    {
        return $this->postJson('/r2/presign-upload', ['folder' => $folder, 'filename' => $name, 'size' => $size])->assertOk()->json();
    }

    private function part(array $upload, int $from, string $body): TestResponse
    {
        return $this->call('POST', $upload['part_url'], server: [
            'CONTENT_TYPE' => 'application/octet-stream', 'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_UPLOAD_KEY' => $upload['key'], 'HTTP_X_UPLOAD_FROM' => (string) $from,
        ], content: $body);
    }

    public function test_a_video_arrives_in_parts_and_is_played_from_this_server(): void
    {
        $upload = $this->begin('public-media', 'home.mp4', 10);

        $this->part($upload, 0, 'aaaa')->assertOk()->assertJson(['at' => 4, 'done' => false]);
        // A part sent twice, or one from the wrong place, is not written and the browser learns where to go on
        $this->part($upload, 0, 'aaaa')->assertOk()->assertJson(['at' => 4, 'done' => false]);
        $this->part($upload, 8, 'zz')->assertStatus(409)->assertJson(['at' => 4]);
        $this->part($upload, 4, 'bbbbcc')->assertOk()->assertJson(['at' => 10, 'done' => true]);
        $this->part($upload, 4, 'bbbbcc')->assertOk()->assertJson(['done' => true]);

        $this->assertSame('aaaabbbbcc', Storage::disk('local')->get($upload['key']));
        $this->assertSame([], Storage::disk('local')->files('uploading'));
        $this->get('/media/'.substr($upload['key'], strlen('public-media/')))->assertOk();
    }

    public function test_a_lesson_keeps_its_video_on_this_server(): void
    {
        $course = ProfessionalCourse::create(['title_ar' => 'دورة', 'is_published' => true, 'created_by' => $this->admin->id]);
        $upload = $this->begin('course-videos', 'lesson.mp4', 4);

        // The form is refused while the file has not arrived
        $lesson = ['title_ar' => 'درس', 'r2_video_key' => $upload['key']];
        $this->post("/courses-management/{$course->id}/lessons", $lesson)->assertSessionHasErrors('video_file');
        $this->part($upload, 0, 'film')->assertJson(['done' => true]);
        $this->post("/courses-management/{$course->id}/lessons", $lesson)->assertSessionHasNoErrors();

        $this->assertSame('local:'.$upload['key'], CourseLesson::latest('id')->first()->video_path);
    }

    public function test_an_upload_belongs_to_one_person_and_never_grows_past_its_size(): void
    {
        $upload = $this->begin('content-attachments', 'plan.pdf', 4);
        $this->part($upload, 0, 'far too long')->assertServerError();
        $this->assertFalse(Storage::disk('local')->exists($upload['key']));
        $this->part(['key' => 'content-attachments/../../.env'] + $upload, 0, 'x')->assertNotFound();

        $other = User::factory()->create(['is_active' => true, 'role_id' => $this->admin->role_id]);
        $this->actingAs($other)->withHeaders(['X-Device-ID' => 'up-002']);
        $this->part($upload, 0, 'plan')->assertNotFound();

        $teacher = User::factory()->create(['is_active' => true, 'role_id' => Role::where('slug', Role::TEACHER)->value('id')]);
        $this->actingAs($teacher)->withHeaders(['X-Device-ID' => 'up-003']);
        $this->part($upload, 0, 'plan')->assertForbidden();
        $this->postJson('/r2/presign-upload', ['folder' => 'public-media', 'filename' => 'a.php', 'size' => 5])->assertForbidden();
        $this->actingAs($this->admin)->withHeaders(['X-Device-ID' => 'up-001']);
        $this->postJson('/r2/presign-upload', ['folder' => 'public-media', 'filename' => 'a.php', 'size' => 5])->assertUnprocessable();
    }
}
