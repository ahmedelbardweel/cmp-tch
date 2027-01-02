<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ContentAttachment;
use App\Models\ContentItem;
use App\Models\ContentType;
use App\Models\Curriculum;
use App\Models\EducationalStage;
use App\Models\Grade;
use App\Models\Role;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Database\Seeders\EducationalSystemSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SubscriptionPlansSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TeacherLibraryTest extends TestCase
{
    use RefreshDatabase;

    private function seedBase(): array
    {
        $this->seed([
            RolesAndPermissionsSeeder::class,
            SubscriptionPlansSeeder::class,
            EducationalSystemSeeder::class,
        ]);

        $teacherRole = Role::where('slug', Role::TEACHER)->firstOrFail();
        $teacher = User::factory()->create([
            'role_id' => $teacherRole->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $year = AcademicYear::firstOrFail();
        $stage = EducationalStage::where('name_ar', 'الابتدائية')->firstOrFail();
        $grade = Grade::where('educational_stage_id', $stage->id)->where('name_ar', 'السادس الابتدائي')->firstOrFail();
        $semester = Semester::where('academic_year_id', $year->id)->firstOrFail();
        $subject = Subject::where('code', 'DIG')->firstOrFail();
        $curriculum = Curriculum::where('academic_year_id', $year->id)->firstOrFail();
        $contentType = ContentType::where('slug', 'worksheet')->firstOrFail();

        $published = ContentItem::create([
            'academic_year_id' => $year->id,
            'educational_stage_id' => $stage->id,
            'grade_id' => $grade->id,
            'semester_id' => $semester->id,
            'subject_id' => $subject->id,
            'content_type_id' => $contentType->id,
            'title' => 'ورقة عمل منشورة',
            'description' => 'وصف ورقة العمل',
            'status' => ContentItem::STATUS_PUBLISHED,
            'created_by' => $teacher->id,
            'published_at' => now(),
        ]);

        $draft = ContentItem::create([
            'academic_year_id' => $year->id,
            'educational_stage_id' => $stage->id,
            'grade_id' => $grade->id,
            'semester_id' => $semester->id,
            'subject_id' => $subject->id,
            'content_type_id' => $contentType->id,
            'title' => 'مسودة غير منشورة',
            'status' => ContentItem::STATUS_DRAFT,
            'created_by' => $teacher->id,
        ]);

        return compact('teacher', 'year', 'stage', 'grade', 'semester', 'curriculum', 'published', 'draft');
    }

    public function test_teacher_can_browse_cards_and_cannot_see_drafts(): void
    {
        $ctx = $this->seedBase();
        $headers = ['X-Device-ID' => 'teacher-lib-001'];

        // Step 1: Academic Years
        $this->actingAs($ctx['teacher'])->withHeaders($headers)->get('/library')->assertOk();

        // Step 2: Semesters
        $this->actingAs($ctx['teacher'])->withHeaders($headers)->get('/library?year_id=' . $ctx['year']->id)->assertOk();

        // Step 3: Stages
        $this->actingAs($ctx['teacher'])->withHeaders($headers)->get('/library?year_id=' . $ctx['year']->id . '&semester_id=' . $ctx['semester']->id)->assertOk();

        // Step 4: Grades
        $this->actingAs($ctx['teacher'])->withHeaders($headers)->get('/library?year_id=' . $ctx['year']->id . '&semester_id=' . $ctx['semester']->id . '&stage_id=' . $ctx['stage']->id)->assertOk();

        // Step 5: Subjects
        $this->actingAs($ctx['teacher'])->withHeaders($headers)->get('/library?year_id=' . $ctx['year']->id . '&semester_id=' . $ctx['semester']->id . '&stage_id=' . $ctx['stage']->id . '&grade_id=' . $ctx['grade']->id)->assertOk();

        // Step 6: Curriculum Workspace
        $this->actingAs($ctx['teacher'])->withHeaders($headers)->get('/library?curriculum_id=' . $ctx['curriculum']->id)->assertOk();

        // View published item OK, draft returns 404
        $this->actingAs($ctx['teacher'])->withHeaders($headers)->get('/library/content/' . $ctx['published']->id)->assertOk();
        $this->actingAs($ctx['teacher'])->withHeaders($headers)->get('/library/content/' . $ctx['draft']->id)->assertNotFound();

        // The favorites page is gone; its old address opens the subjects
        $this->actingAs($ctx['teacher'])->withHeaders($headers)->get('/library/bookmarks')->assertRedirect('/library');
    }

    public function test_the_side_menu_lists_the_subjects_of_the_teacher_and_follows_a_change(): void
    {
        ['teacher' => $teacher, 'curriculum' => $curriculum] = $this->seedBase();
        $subject = ['grade_id' => $curriculum->grade_id, 'subject_id' => $curriculum->subject_id, 'academic_track_id' => $curriculum->academic_track_id];

        $this->actingAs($teacher)->get('/profile')->assertInertia(fn ($page) => $page
            ->has('teacherMenu.subjects', 0)
            ->where('teacherMenu.has_purchases', false));

        $this->actingAs($teacher)->put('/library/subjects', ['subjects' => [$subject]])->assertRedirect('/library');
        $this->actingAs($teacher)->get('/library')->assertInertia(fn ($page) => $page
            ->has('teacherMenu.subjects', 1)
            ->where('teacherMenu.subjects.0.curriculum_id', $curriculum->id)
            ->where('teacherMenu.subjects.0.grade.id', $curriculum->grade_id)
            ->where('staffMenu', null));

        // Those who fill the subjects have all of them in their menu
        $admin = User::factory()->create(['role_id' => Role::where('slug', Role::ADMIN)->value('id'), 'is_active' => true, 'email_verified_at' => now()]);
        $this->actingAs($admin)->get('/profile')->assertInertia(fn ($page) => $page
            ->where('teacherMenu', null)
            ->where('staffMenu.subjects', fn ($rows) => collect($rows)->count() === Curriculum::where($curriculum->only(['academic_year_id', 'semester_id']))->count()
                && collect($rows)->firstWhere('curriculum_id', $curriculum->id)['grade']['id'] === $curriculum->grade_id));
    }

    public function test_a_teacher_keeps_an_own_order_of_the_services(): void
    {
        $ctx = $this->seedBase();
        $teacher = $ctx['teacher'];
        $headers = ['X-Device-ID' => 'teacher-lib-009'];
        $url = '/library?curriculum_id='.$ctx['curriculum']->id;

        $this->actingAs($teacher->fresh())->withHeaders($headers)->get($url)
            ->assertInertia(fn ($page) => $page->where('serviceLayout', ['order' => [], 'hidden' => [], 'starred' => []]));

        $layout = ['order' => [3, 1, 2], 'hidden' => [2], 'starred' => [1]];
        $this->actingAs($teacher->fresh())->withHeaders($headers)->from($url)->post('/library/services', $layout)->assertRedirect($url);
        $this->actingAs($teacher->fresh())->withHeaders($headers)->get($url)
            ->assertInertia(fn ($page) => $page->where('serviceLayout', $layout));

        $this->actingAs($teacher->fresh())->withHeaders($headers)->post('/library/services', ['order' => ['x'], 'hidden' => []])
            ->assertSessionHasErrors(['order.0', 'starred']);
        $this->assertSame($layout, $teacher->fresh()->serviceLayout());
    }

    public function test_everyone_has_their_own_folders_of_services(): void
    {
        $ctx = $this->seedBase();
        $teacher = $ctx['teacher'];
        $headers = ['X-Device-ID' => 'teacher-lib-010'];
        $url = '/library?curriculum_id='.$ctx['curriculum']->id;
        $folder = fn (string $id, string $name, array $types) => compact('id', 'name', 'types');
        $as = fn () => $this->actingAs($teacher->fresh())->withHeaders($headers);

        $as()->get($url)->assertInertia(fn ($page) => $page->where('serviceFolders', []));
        // A service stays in the first folder that has it
        $as()->from($url)->put('/service-folders', ['folders' => [$folder('a1', 'أسبوعي', [3, 1, 3]), $folder('b2', 'اختبارات', [1, 2])]])->assertRedirect($url);
        $saved = [$folder('a1', 'أسبوعي', [3, 1]), $folder('b2', 'اختبارات', [2])];
        $as()->get($url)->assertInertia(fn ($page) => $page->where('serviceFolders', $saved));

        // The order of the services and the folders do not erase each other
        $layout = ['order' => [3, 1, 2], 'hidden' => [], 'starred' => [1]];
        $as()->post('/library/services', $layout);
        $this->assertSame($saved, $teacher->fresh()->serviceFolders());
        $as()->put('/service-folders', ['folders' => [$saved[1]]]);
        $this->assertSame([$saved[1]], $teacher->fresh()->serviceFolders());
        $this->assertSame($layout, $teacher->fresh()->serviceLayout());

        $as()->put('/service-folders', ['folders' => [$folder('a1', '', []), $folder('a1', str_repeat('س', 41), ['x'])]])
            ->assertSessionHasErrors(['folders.0.name', 'folders.1.name', 'folders.1.id', 'folders.1.types.0']);
        $as()->put('/service-folders', ['folders' => array_map(fn ($i) => $folder("f{$i}", "{$i}", []), range(1, 31))])->assertSessionHasErrors('folders');
        $this->assertSame([$saved[1]], $teacher->fresh()->serviceFolders());

        // Those of the admin are the admin's alone
        $admin = User::factory()->create(['role_id' => Role::where('slug', Role::ADMIN)->value('id'), 'is_active' => true, 'email_verified_at' => now()])->fresh();
        $this->actingAs($admin)->get('/content?curriculum_id='.$ctx['curriculum']->id)->assertInertia(fn ($page) => $page->where('serviceFolders', []));
    }

    public function test_attachment_download_requires_active_subscription(): void
    {
        $ctx = $this->seedBase();
        $headers = ['X-Device-ID' => 'teacher-lib-002'];

        Storage::fake('local');
        $testFile = 'test-teacher-download.pdf';
        Storage::disk('local')->put('content-attachments/' . $testFile, '%PDF-1.4 sample');

        $attachment = ContentAttachment::create([
            'content_item_id' => $ctx['published']->id,
            'original_name' => 'worksheet.pdf',
            'file_path' => 'local:content-attachments/' . $testFile,
            'extension' => 'pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 15,
            'uploaded_by' => $ctx['teacher']->id,
        ]);

        // Without subscription -> redirects to /subscriptions
        $this->actingAs($ctx['teacher'])
            ->withHeaders($headers)
            ->get('/library/attachments/' . $attachment->id . '/download')
            ->assertRedirect('/subscriptions');

        // Activate subscription -> download succeeds (200 OK)
        $plan = SubscriptionPlan::firstOrFail();
        Subscription::create([
            'user_id' => $ctx['teacher']->id,
            'plan_id' => $plan->id,
            'status' => Subscription::STATUS_ACTIVE,
            'original_price' => $plan->price,
            'discount_amount' => 0,
            'final_price' => $plan->price,
            'currency' => 'SAR',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
        ]);

        $this->actingAs($ctx['teacher'])
            ->withHeaders($headers)
            ->get('/library/attachments/' . $attachment->id . '/download')
            ->assertOk()
            ->assertDownload('worksheet.pdf');
    }

    public function test_plan_content_scope_and_daily_download_quota_with_free_redownload(): void
    {
        $ctx = $this->seedBase();
        $headers = ['X-Device-ID' => 'teacher-lib-003'];

        Storage::fake('local');
        $file1 = 'quota-file-1.pdf';
        $file2 = 'quota-file-2.pdf';
        Storage::disk('local')->put('content-attachments/' . $file1, '%PDF-1.4 one');
        Storage::disk('local')->put('content-attachments/' . $file2, '%PDF-1.4 two');

        $att1 = ContentAttachment::create([
            'content_item_id' => $ctx['published']->id,
            'original_name' => 'file1.pdf',
            'file_path' => 'local:content-attachments/' . $file1,
            'extension' => 'pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 12,
            'uploaded_by' => $ctx['teacher']->id,
        ]);

        $att2 = ContentAttachment::create([
            'content_item_id' => $ctx['published']->id,
            'original_name' => 'file2.pdf',
            'file_path' => 'local:content-attachments/' . $file2,
            'extension' => 'pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 12,
            'uploaded_by' => $ctx['teacher']->id,
        ]);

        $middleStage = EducationalStage::where('name_ar', 'المتوسطة')->firstOrFail();

        // Plan restricted to Middle School only -> blocked for Elementary item
        $restrictedPlan = SubscriptionPlan::create([
            'slug' => 'middle-only-plan',
            'name_ar' => 'باقة المتوسطة',
            'name_en' => 'Middle Only',
            'price' => 39,
            'currency' => 'SAR',
            'duration_days' => 30,
            'max_devices' => 2,
            'allowed_stage_ids' => [$middleStage->id],
            'daily_download_limit' => 1,
            'is_active' => true,
        ]);

        $sub = Subscription::create([
            'user_id' => $ctx['teacher']->id,
            'plan_id' => $restrictedPlan->id,
            'status' => Subscription::STATUS_ACTIVE,
            'original_price' => 39,
            'discount_amount' => 0,
            'final_price' => 39,
            'currency' => 'SAR',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
        ]);

        $this->actingAs($ctx['teacher'])
            ->withHeaders($headers)
            ->get('/library/attachments/' . $att1->id . '/download')
            ->assertRedirect('/subscriptions');

        // Update plan to allow Elementary stage with daily_download_limit = 1
        $restrictedPlan->update(['allowed_stage_ids' => [$ctx['stage']->id]]);

        // 1st file download succeeds
        $this->actingAs($ctx['teacher'])
            ->withHeaders($headers)
            ->get('/library/attachments/' . $att1->id . '/download')
            ->assertOk();

        // Re-downloading same file is free and succeeds
        $this->actingAs($ctx['teacher'])
            ->withHeaders($headers)
            ->get('/library/attachments/' . $att1->id . '/download')
            ->assertOk();

        // 2nd distinct file exceeds daily_download_limit = 1 -> redirects to /subscriptions
        $this->actingAs($ctx['teacher'])
            ->withHeaders($headers)
            ->get('/library/attachments/' . $att2->id . '/download')
            ->assertRedirect('/subscriptions');
    }
}
