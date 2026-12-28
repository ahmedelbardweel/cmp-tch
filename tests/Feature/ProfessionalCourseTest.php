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
}
