<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ContentItem;
use App\Models\ContentType;
use App\Models\Curriculum;
use App\Models\EducationalStage;
use App\Models\Grade;
use App\Models\Role;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\User;
use App\Models\UserDevice;
use Database\Seeders\EducationalSystemSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EducationalContentTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $roleSlug): User
    {
        $this->seed([RolesAndPermissionsSeeder::class, EducationalSystemSeeder::class]);

        $role = Role::where('slug', $roleSlug)->firstOrFail();

        $user = User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        return $user;
    }

    public function test_content_manager_can_access_all_three_educational_sections(): void
    {
        $cm = $this->createUserWithRole(Role::CONTENT_MANAGER);
        $headers = ['X-Device-ID' => 'test-device-cm-001'];

        $this->actingAs($cm)->withHeaders($headers)->get('/edu/stages-grades')->assertRedirect('/edu/setup?section=stages');
        $this->actingAs($cm)->withHeaders($headers)->get('/edu/tracks')->assertRedirect('/edu/setup?section=tracks');
        $this->actingAs($cm)->withHeaders($headers)->get('/edu/subjects')->assertRedirect('/edu/setup?section=subjects');
        $this->actingAs($cm)->withHeaders($headers)->get('/edu/content-types')->assertRedirect('/edu/setup?section=taxonomies');
        $this->actingAs($cm)->withHeaders($headers)->get('/curriculum/years')->assertOk();
        $this->actingAs($cm)->withHeaders($headers)->get('/curriculum/builder')->assertRedirect('/content');
        $this->actingAs($cm)->withHeaders($headers)->get('/curriculum/distribution')->assertRedirect('/content');
        // The weekly plan is gone from the site: nothing adds to it any more
        $this->actingAs($cm)->withHeaders($headers)->post('/curriculum/distribution', ['week_number' => 1, 'title_ar' => 'أسبوع'])->assertRedirect('/content');
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('curriculum.distribution.store'));
        $this->actingAs($cm)->withHeaders($headers)->get('/content')->assertOk();
        $this->actingAs($cm)->withHeaders($headers)->get('/content/create')->assertOk();
        $this->actingAs($cm)->withHeaders($headers)->get('/content/attachments')->assertOk();
    }

    public function test_teacher_cannot_access_educational_management_routes(): void
    {
        $teacher = $this->createUserWithRole(Role::TEACHER);
        $headers = ['X-Device-ID' => 'test-device-teacher-001'];

        $this->actingAs($teacher)->withHeaders($headers)->get('/edu/stages-grades')->assertForbidden();
        $this->actingAs($teacher)->withHeaders($headers)->get('/curriculum/years')->assertForbidden();
        $this->actingAs($teacher)->withHeaders($headers)->get('/content')->assertForbidden();
    }

    public function test_admin_can_clone_academic_year_with_full_curriculum_structure(): void
    {
        $admin = $this->createUserWithRole(Role::ADMIN);
        $sourceYear = AcademicYear::firstOrFail();

        $this->actingAs($admin)
            ->post("/curriculum/years/{$sourceYear->id}/clone", [
                'name_ar' => '1449–1450 هـ',
                'name_en' => '2027–2028',
            ])
            ->assertRedirect();

        $clonedYear = AcademicYear::where('name_ar', '1449–1450 هـ')->firstOrFail();

        $this->assertEquals($sourceYear->semesters()->count(), $clonedYear->semesters()->count());
        $this->assertEquals($sourceYear->curricula()->count(), $clonedYear->curricula()->count());

        $clonedCurriculum = Curriculum::where('academic_year_id', $clonedYear->id)->firstOrFail();
        $this->assertGreaterThan(0, $clonedCurriculum->units()->count());
        $this->assertGreaterThan(0, $clonedCurriculum->weeklyDistributions()->count());
    }

    public function test_smart_cascading_api_returns_only_linked_options(): void
    {
        $cm = $this->createUserWithRole(Role::CONTENT_MANAGER);

        $year = AcademicYear::firstOrFail();
        $primary = EducationalStage::where('name_ar', 'الابتدائية')->firstOrFail();
        $grade6 = Grade::where('educational_stage_id', $primary->id)->where('name_ar', 'السادس الابتدائي')->firstOrFail();
        $sem1 = Semester::where('academic_year_id', $year->id)->firstOrFail();
        $digital = Subject::where('code', 'DIG')->firstOrFail();

        $response = $this->actingAs($cm)->getJson('/edu/cascade/options?' . http_build_query([
            'academic_year_id' => $year->id,
            'educational_stage_id' => $primary->id,
            'grade_id' => $grade6->id,
            'semester_id' => $sem1->id,
            'subject_id' => $digital->id,
        ]));

        $response->assertOk()
            ->assertJsonCount(2, 'semesters')
            ->assertJsonCount(6, 'grades')
            ->assertJsonPath('subjects.0.name_ar', 'المهارات الرقمية');
    }

    public function test_content_manager_can_create_review_and_publish_content_with_attachment(): void
    {
        $cm = $this->createUserWithRole(Role::CONTENT_MANAGER);

        $year = AcademicYear::firstOrFail();
        $primary = EducationalStage::where('name_ar', 'الابتدائية')->firstOrFail();
        $grade6 = Grade::where('educational_stage_id', $primary->id)->where('name_ar', 'السادس الابتدائي')->firstOrFail();
        $sem1 = Semester::where('academic_year_id', $year->id)->firstOrFail();
        $digital = Subject::where('code', 'DIG')->firstOrFail();
        $curriculum = Curriculum::where(['grade_id' => $grade6->id, 'semester_id' => $sem1->id, 'subject_id' => $digital->id])->firstOrFail();
        $worksheet = ContentType::where('slug', 'worksheet')->firstOrFail();

        $headers = ['X-Device-ID' => 'test-device-cm-content'];
        Storage::fake('local');
        $file = UploadedFile::fake()->create('variables-worksheet.pdf', 120, 'application/pdf');

        $this->actingAs($cm)->withHeaders($headers)->post('/content', [
            'academic_year_id' => $year->id,
            'educational_stage_id' => $primary->id,
            'grade_id' => $grade6->id,
            'semester_id' => $sem1->id,
            'subject_id' => $digital->id,
            'content_type_id' => $worksheet->id,
            'title' => 'ورقة عمل المتغيرات',
            'description' => 'تمارين تطبيقية للصف السادس',
            'status' => 'in_review',
            'attachments' => [$file],
        ])->assertRedirect(route('content.index', [
            'curriculum_id' => $curriculum->id,
            'type' => 'worksheet',
        ]));

        $item = ContentItem::where('title', 'ورقة عمل المتغيرات')->firstOrFail();
        $this->assertEquals(ContentItem::STATUS_IN_REVIEW, $item->status);
        $this->assertEquals(1, $item->attachments()->count());

        // Publish via review workflow
        $this->actingAs($cm)
            ->withHeaders($headers)
            ->patch("/content/{$item->id}/status", ['status' => 'published'])
            ->assertRedirect();

        $item->refresh();
        $this->assertEquals(ContentItem::STATUS_PUBLISHED, $item->status);
        $this->assertNotNull($item->published_at);

        // Stored privately, never inside the public folder
        $path = $item->attachments()->firstOrFail()->file_path;
        $this->assertStringStartsWith('local:content-attachments/', $path);
        Storage::disk('local')->assertExists(substr($path, 6));
    }
}
