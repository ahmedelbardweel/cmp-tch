<?php

namespace Tests\Feature;

use App\Models\CourseLesson;
use App\Models\CourseLessonProgress;
use App\Models\ProfessionalCourse;
use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\SubscriptionService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SubscriptionPlansSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfessionalCourseTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_course_with_lessons_and_teacher_can_watch_and_track_progress(): void
    {
        $this->seed([RolesAndPermissionsSeeder::class]);

        $admin = User::factory()->create([
            'role_id' => Role::where('slug', Role::ADMIN)->firstOrFail()->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $teacher = User::factory()->create([
            'role_id' => Role::where('slug', Role::TEACHER)->firstOrFail()->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $adminHeaders = ['X-Device-ID' => 'admin-course-001'];
        $teacherHeaders = ['X-Device-ID' => 'teacher-course-001'];

        // Teacher cannot access management
        $this->actingAs($teacher)->withHeaders($teacherHeaders)->get('/courses-management')->assertForbidden();

        // Admin creates course
        $this->actingAs($admin)->withHeaders($adminHeaders)->post('/courses-management', [
            'title_ar' => 'دورة الرخصة المهنية للحاسب',
            'instructor_name' => 'أ. أحمد محمد',
            'description_ar' => 'شرح شامل لمعايير الرخصة المهنية',
            'is_published' => true,
        ])->assertRedirect();

        $course = ProfessionalCourse::firstOrFail();

        // Admin uploads 2 lessons
        $this->actingAs($admin)->withHeaders($adminHeaders)->post("/courses-management/{$course->id}/lessons", [
            'title_ar' => 'الدرس الأول: أساسيات الشبكات',
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'duration_minutes' => 20,
        ])->assertRedirect();

        $this->actingAs($admin)->withHeaders($adminHeaders)->post("/courses-management/{$course->id}/lessons", [
            'title_ar' => 'الدرس الثاني: أمن المعلومات',
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'duration_minutes' => 15,
        ])->assertRedirect();

        $lessons = CourseLesson::where('professional_course_id', $course->id)->orderBy('sort_order')->get();
        $this->assertCount(2, $lessons);

        // The course is for subscribers
        $this->actingAs($teacher)->withHeaders($teacherHeaders)->get("/courses/{$course->id}")->assertRedirect('/subscriptions');
        $this->seed(SubscriptionPlansSeeder::class);
        app(SubscriptionService::class)->subscribe($teacher, SubscriptionPlan::firstOrFail(), null, $admin, request());

        // Teacher views courses list & course player
        $this->actingAs($teacher)->withHeaders($teacherHeaders)->get('/courses')->assertOk();
        $this->actingAs($teacher)->withHeaders($teacherHeaders)->get("/courses/{$course->id}")->assertOk();

        // Teacher marks Lesson 1 as completed
        $this->actingAs($teacher)->withHeaders($teacherHeaders)
            ->post("/courses/lessons/{$lessons[0]->id}/toggle-complete")
            ->assertRedirect();

        $this->assertTrue(
            CourseLessonProgress::where('user_id', $teacher->id)
                ->where('course_lesson_id', $lessons[0]->id)
                ->where('is_completed', true)
                ->exists()
        );

        // Teacher navigates to Lesson 2
        $this->actingAs($teacher)->withHeaders($teacherHeaders)
            ->get("/courses/{$course->id}?lesson={$lessons[1]->id}")
            ->assertOk();

        // Teacher toggles Lesson 1 back to incomplete
        $this->actingAs($teacher)->withHeaders($teacherHeaders)
            ->post("/courses/lessons/{$lessons[0]->id}/toggle-complete")
            ->assertRedirect();

        $this->assertFalse(
            CourseLessonProgress::where('user_id', $teacher->id)
                ->where('course_lesson_id', $lessons[0]->id)
                ->where('is_completed', true)
                ->exists()
        );
    }

    private function person(string $role): User
    {
        return User::factory()->create([
            'role_id' => Role::where('slug', $role)->firstOrFail()->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_a_course_cover_can_be_added_replaced_and_removed(): void
    {
        Storage::fake('local');
        $this->seed([RolesAndPermissionsSeeder::class]);
        $admin = $this->person(Role::ADMIN);
        $teacher = $this->person(Role::TEACHER);
        $asAdmin = fn () => $this->actingAs($admin)->withHeaders(['X-Device-ID' => 'cover-admin']);
        $asTeacher = fn () => $this->actingAs($teacher)->withHeaders(['X-Device-ID' => 'cover-teacher']);
        $files = fn () => Storage::disk('local')->allFiles('public-media');

        $asAdmin()->post('/courses-management', ['title_ar' => 'دورة', 'is_published' => true, 'cover_file' => UploadedFile::fake()->image('a.jpg', 1280, 720)])
            ->assertSessionHasNoErrors();
        $course = ProfessionalCourse::firstOrFail();
        $first = $course->cover_url;
        $this->assertStringStartsWith('/media/', $first);
        $this->get($first)->assertOk();

        $asTeacher()->get('/courses')->assertInertia(fn ($page) => $page->where('courses.0.cover_url', $first));
        $asTeacher()->post("/courses-management/{$course->id}/cover", ['cover_file' => UploadedFile::fake()->image('b.png')])->assertForbidden();

        $asAdmin()->post("/courses-management/{$course->id}/cover", ['cover_file' => UploadedFile::fake()->create('b.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('cover_file');
        $asAdmin()->post("/courses-management/{$course->id}/cover", ['cover_file' => UploadedFile::fake()->image('b.png')])->assertSessionHasNoErrors();
        $this->assertNotSame($first, $course->fresh()->cover_url);
        $this->assertCount(1, $files());

        $asAdmin()->delete("/courses-management/{$course->id}/cover")->assertSessionHasNoErrors();
        $this->assertNull($course->fresh()->cover_url);
        $this->assertCount(0, $files());
    }

    public function test_courses_keep_working_before_the_cover_column_exists(): void
    {
        Storage::fake('local');
        $this->seed([RolesAndPermissionsSeeder::class]);
        $admin = $this->person(Role::ADMIN);
        Schema::table('professional_courses', fn ($t) => $t->dropColumn('cover_path'));
        $asAdmin = fn () => $this->actingAs($admin)->withHeaders(['X-Device-ID' => 'cover-old']);

        $asAdmin()->post('/courses-management', ['title_ar' => 'دورة', 'is_published' => true, 'cover_file' => UploadedFile::fake()->image('a.jpg')])
            ->assertSessionHasNoErrors();
        $course = ProfessionalCourse::firstOrFail();

        $asAdmin()->get('/courses-management')->assertInertia(fn ($page) => $page->where('canAddCover', false)->where('courses.0.cover_url', null));
        $asAdmin()->get('/courses')->assertOk();
        $asAdmin()->get("/courses/{$course->id}")->assertOk();
        $asAdmin()->post("/courses-management/{$course->id}/cover", ['cover_file' => UploadedFile::fake()->image('a.jpg')])->assertSessionHas('error');
        $asAdmin()->delete("/courses-management/{$course->id}")->assertSessionHasNoErrors();
        $this->assertSame(0, ProfessionalCourse::count());
    }
}
