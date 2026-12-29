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

    public function test_a_course_is_divided_into_standards_with_lessons_tests_and_files(): void
    {
        Storage::fake('local');
        $this->seed([RolesAndPermissionsSeeder::class]);
        $admin = $this->person(Role::ADMIN);
        $teacher = $this->person(Role::TEACHER);
        $asAdmin = fn () => $this->actingAs($admin)->withHeaders(['X-Device-ID' => 'std-admin']);
        $asTeacher = fn () => $this->actingAs($teacher)->withHeaders(['X-Device-ID' => 'std-teacher']);
        $course = ProfessionalCourse::create(['title_ar' => 'الرخصة', 'is_published' => true]);
        $base = '/courses-management';

        // The sixteen ready standards are added once only
        $asTeacher()->post("{$base}/{$course->id}/standards/computer")->assertForbidden();
        $asAdmin()->post("{$base}/{$course->id}/standards/computer")->assertSessionHasNoErrors();
        $asAdmin()->post("{$base}/{$course->id}/standards/computer");
        $this->assertSame(16, $course->standards()->count());
        [$first, $second] = $course->standards()->take(2)->get()->all();

        // Lengths: minutes and seconds, Arabic digits, minutes alone
        foreach ([['أ', '1:41', $second], ['ب', '١٠:٢٧', $first], ['ج', '2', $first], ['د', '1:59:22', null]] as [$title, $length, $standard]) {
            $asAdmin()->post("{$base}/{$course->id}/lessons", ['title_ar' => $title, 'duration' => $length, 'course_standard_id' => $standard?->id])->assertSessionHasNoErrors();
        }
        $this->assertSame([101, 627, 120, 7162], CourseLesson::orderBy('id')->pluck('duration_seconds')->all());
        $asAdmin()->post("{$base}/{$course->id}/lessons", ['title_ar' => 'هـ', 'duration' => '1:99'])->assertSessionHasErrors('duration');
        $other = ProfessionalCourse::create(['title_ar' => 'أخرى', 'is_published' => false])->standards()->create(['title_ar' => 'غريب']);
        $asAdmin()->post("{$base}/{$course->id}/lessons", ['title_ar' => 'هـ', 'course_standard_id' => $other->id])->assertSessionHasErrors('course_standard_id');

        $asAdmin()->post("{$base}/standards/{$first->id}/items", ['kind' => 'test', 'title' => 'نموذج فورمز', 'url' => 'https://forms.gle/abc'])->assertSessionHasNoErrors();
        $asAdmin()->post("{$base}/standards/{$first->id}/items", ['kind' => 'file', 'title' => 'ملخص', 'file' => UploadedFile::fake()->create('a.pdf', 5, 'application/pdf')])->assertSessionHasNoErrors();
        $asAdmin()->post("{$base}/standards/{$first->id}/items", ['kind' => 'test', 'title' => 'فارغ'])->assertSessionHasErrors('url');
        $asAdmin()->post("{$base}/standards/{$first->id}/items", ['kind' => 'test', 'title' => 'سيئ', 'url' => 'javascript:alert(1)'])->assertSessionHasErrors('url');
        [$test, $file] = $first->items()->get()->all();
        $asAdmin()->get($base)->assertOk()->assertInertia(fn ($p) => $p->where('canUseStandards', true));

        // Closed until something in it is free
        $asTeacher()->get("/courses/{$course->id}")->assertRedirect('/subscriptions');
        $asTeacher()->get("/courses/items/{$test->id}")->assertRedirect('/subscriptions');
        $asAdmin()->patch("{$base}/standards/{$first->id}/free")->assertSessionHasNoErrors();
        $asTeacher()->get('/courses')->assertInertia(fn ($p) => $p->where('courses.0.free_lessons', 2));
        $response = $asTeacher()->get("/courses/{$course->id}")->assertInertia(fn ($p) => $p
            ->where('lessons.0.title_ar', 'ب')->where('lessons.0.locked', false)->where('lessons.0.seconds', 627)
            ->where('lessons.1.title_ar', 'ج')
            ->where('lessons.2.title_ar', 'أ')->where('lessons.2.locked', true)
            ->where('lessons.3.title_ar', 'د')->where('lessons.3.standard_id', null)
            ->where('currentLesson.title_ar', 'ب')
            ->where('standards.0.locked', false)->where('standards.1.locked', true)->has('standards.0.items', 2));
        $this->assertStringNotContainsString('forms.gle', $response->getContent());
        $asTeacher()->get("/courses/items/{$test->id}")->assertRedirect('https://forms.gle/abc');
        $asTeacher()->get("/courses/items/{$file->id}")->assertDownload('a.pdf');
        $lesson = CourseLesson::firstWhere('title_ar', 'ب');
        $asTeacher()->post("/courses/lessons/{$lesson->id}/toggle-complete")->assertSessionHasNoErrors()->assertRedirect();

        // Order: only inside the same standard
        $asAdmin()->patch("{$base}/lessons/{$lesson->id}/move", ['direction' => 'down'])->assertSessionHasNoErrors();
        $this->assertSame(['ج', 'ب'], $first->lessons()->pluck('title_ar')->all());
        $asAdmin()->patch("{$base}/standards/{$second->id}/move", ['direction' => 'up']);
        $this->assertSame($second->id, $course->standards()->first()->id);

        // A deleted standard takes its files, never its lessons
        $this->assertCount(1, Storage::disk('local')->allFiles('course-attachments'));
        $asAdmin()->delete("{$base}/standards/{$first->id}")->assertSessionHasNoErrors();
        $this->assertCount(0, Storage::disk('local')->allFiles('course-attachments'));
        $this->assertNull($lesson->fresh()->course_standard_id);
        $this->assertSame(1, CourseLessonProgress::count());
    }

    public function test_a_lesson_can_be_edited_without_sending_its_files_again(): void
    {
        Storage::fake('local');
        $this->seed([RolesAndPermissionsSeeder::class]);
        $admin = $this->person(Role::ADMIN);
        $asAdmin = fn () => $this->actingAs($admin)->withHeaders(['X-Device-ID' => 'edit-admin']);
        $course = ProfessionalCourse::create(['title_ar' => 'الرخصة', 'is_published' => true]);
        $standard = $course->standards()->create(['title_ar' => 'المعيار 1']);
        $asAdmin()->post("/courses-management/{$course->id}/lessons", [
            'title_ar' => 'درس', 'duration' => '3:50',
            'video_file' => UploadedFile::fake()->create('a.mp4', 10, 'video/mp4'),
            'attachment_file' => UploadedFile::fake()->create('a.pdf', 5, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $lesson = CourseLesson::firstOrFail();
        $video = $lesson->video_path;

        $asAdmin()->post("/courses-management/lessons/{$lesson->id}", ['title_ar' => 'درس معدل', 'duration' => '3:55', 'course_standard_id' => $standard->id])->assertSessionHasNoErrors();
        $lesson->refresh();
        $this->assertSame(['درس معدل', 235, $standard->id, $video, 'a.pdf'], [$lesson->title_ar, $lesson->duration_seconds, $lesson->course_standard_id, $lesson->video_path, $lesson->attachment_name]);

        $asAdmin()->post("/courses-management/lessons/{$lesson->id}", ['title_ar' => 'درس', 'video_url' => 'https://youtu.be/dQw4w9WgXcQ', 'course_standard_id' => $standard->id])->assertSessionHasNoErrors();
        $this->assertNull($lesson->fresh()->video_path);
        $this->assertCount(0, Storage::disk('local')->allFiles('course-videos'));
        $this->assertCount(1, Storage::disk('local')->allFiles('course-attachments'));

        $asAdmin()->post("/courses-management/lessons/{$lesson->id}", ['title_ar' => 'درس', 'video_file' => UploadedFile::fake()->create('b.mp4', 10, 'video/mp4')])->assertSessionHasNoErrors();
        $this->assertNull($lesson->fresh()->video_url);
        $this->assertNotNull($lesson->fresh()->video_path);
    }

    public function test_courses_keep_working_before_the_standards_tables_exist(): void
    {
        $this->seed([RolesAndPermissionsSeeder::class]);
        $admin = $this->person(Role::ADMIN);
        $teacher = $this->person(Role::TEACHER);
        $migration = require database_path('migrations/2026_12_29_020001_add_course_standards.php');
        $migration->down();
        $asAdmin = fn () => $this->actingAs($admin)->withHeaders(['X-Device-ID' => 'std-old']);
        $asTeacher = fn () => $this->actingAs($teacher)->withHeaders(['X-Device-ID' => 'std-old-t']);

        $course = ProfessionalCourse::create(['title_ar' => 'دورة', 'is_published' => true, 'is_free' => true]);
        foreach (['أ', 'ب'] as $title) {
            $asAdmin()->post("/courses-management/{$course->id}/lessons", ['title_ar' => $title, 'duration' => '10:27'])->assertSessionHasNoErrors();
        }
        $lesson = CourseLesson::firstOrFail();
        $this->assertSame(10, $lesson->duration_minutes);
        $asAdmin()->post("/courses-management/lessons/{$lesson->id}", ['title_ar' => 'ج', 'duration' => '5'])->assertSessionHasNoErrors();
        $asAdmin()->patch("/courses-management/lessons/{$lesson->id}/move", ['direction' => 'down'])->assertSessionHasNoErrors();
        $asAdmin()->get('/courses-management')->assertInertia(fn ($p) => $p->where('canUseStandards', false));
        $asTeacher()->get('/courses')->assertOk();
        $asTeacher()->get("/courses/{$course->id}")->assertInertia(fn ($p) => $p->where('lessons.0.title_ar', 'ب')->where('lessons.1.seconds', 300)->has('standards', 0));
        $asTeacher()->post("/courses/lessons/{$lesson->id}/toggle-complete")->assertRedirect();
        $asAdmin()->get('/system/reset')->assertOk();
        $asAdmin()->delete("/courses-management/{$course->id}")->assertSessionHasNoErrors();

        $migration->up();
        $migration->up();
        $asAdmin()->get('/courses-management')->assertInertia(fn ($p) => $p->where('canUseStandards', true));
    }
}
