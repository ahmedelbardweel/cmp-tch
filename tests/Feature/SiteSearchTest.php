<?php

namespace Tests\Feature;

use App\Models\ContentItem;
use App\Models\ContentType;
use App\Models\CourseStandard;
use App\Models\Curriculum;
use App\Models\Invoice;
use App\Models\NewsPost;
use App\Models\ProfessionalCourse;
use App\Models\Role;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\EducationalSystemSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteSearchTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $admin;

    private Curriculum $curriculum;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, EducationalSystemSeeder::class]);
        $this->teacher = $this->account(Role::TEACHER, 'سعد الحربي');
        $this->admin = $this->account(Role::ADMIN, 'مدير');

        $semester = Semester::firstOrFail();
        $semester->academicYear->update(['is_active' => true, 'is_current' => true]);
        $grade = \App\Models\Grade::firstOrFail();
        $this->curriculum = Curriculum::create([
            'academic_year_id' => $semester->academic_year_id, 'semester_id' => $semester->id,
            'educational_stage_id' => $grade->educational_stage_id, 'grade_id' => $grade->id,
            'subject_id' => Subject::create(['name_ar' => 'مادة الخوارزميات'])->id,
        ]);
        $this->curriculum->units()->create(['title_ar' => 'وحدة الخوارزميات', 'sort_order' => 1])
            ->lessons()->create(['title_ar' => 'درس الخوارزميات', 'sort_order' => 1]);
        foreach ([ContentItem::STATUS_PUBLISHED => 'ورقة الخوارزميات', ContentItem::STATUS_DRAFT => 'مسودة الخوارزميات'] as $status => $title) {
            ContentItem::create([
                'title' => $title, 'status' => $status, 'created_by' => $this->admin->id,
                'academic_year_id' => $semester->academic_year_id, 'semester_id' => $semester->id, 'educational_stage_id' => $grade->educational_stage_id,
                'grade_id' => $grade->id, 'subject_id' => $this->curriculum->subject_id, 'content_type_id' => ContentType::firstOrFail()->id,
            ]);
        }
        foreach ([true, false] as $published) {
            $course = ProfessionalCourse::create(['title_ar' => $published ? 'دورة الخوارزميات' : 'دورة الخوارزميات المخفية', 'is_published' => $published]);
            $course->lessons()->create(['title_ar' => 'شرح الخوارزميات', 'is_published' => $published]);
            CourseStandard::create(['professional_course_id' => $course->id, 'title_ar' => 'معيار الخوارزميات']);
            NewsPost::create(['title_ar' => 'خبر الخوارزميات', 'body_ar' => 'نص', 'slug' => 'n-'.(int) $published, 'is_published' => $published, 'published_at' => now()]);
        }
        Invoice::create(['invoice_number' => 'INV-777', 'user_id' => $this->teacher->id, 'subtotal' => 49, 'total' => 49, 'currency' => 'SAR', 'status' => 'paid']);
    }

    private function account(string $role, string $name): User
    {
        return User::factory()->create(['role_id' => Role::where('slug', $role)->value('id'), 'name' => $name, 'is_active' => true, 'email_verified_at' => now()]);
    }

    /** @return array<string, list<array<string, ?string>>> */
    private function search(User $user, string $words): array
    {
        return $this->actingAs($user)->withHeaders(['X-Device-ID' => 'search-'.$user->id])->withSession(['locale' => 'ar'])
            ->getJson('/search?'.http_build_query(['q' => $words]))
            ->assertOk()->collect('groups')->mapWithKeys(fn ($g) => [$g['key'] => $g['items']])->all();
    }

    public function test_a_teacher_finds_only_what_a_teacher_may_open(): void
    {
        $found = $this->search($this->teacher, 'الخوارزميات');

        $this->assertSame(['subjects', 'lessons', 'files', 'courses', 'news'], array_keys($found));
        $this->assertSame(['ورقة الخوارزميات'], array_column($found['files'], 'title'));
        $this->assertCount(3, $found['courses']);
        $this->assertSame(['/news/n-1'], array_column($found['news'], 'href'));

        // Every result opens; a locked course sends to the plans
        foreach (collect($found)->flatten(1)->pluck('href') as $href) {
            $this->assertContains($this->get($href)->getStatusCode(), [200, 302], $href);
        }

        $this->assertSame([], $this->search($this->teacher, 'INV-777'));
        $this->assertSame([], $this->search($this->teacher, 'سعد'));
    }

    public function test_an_admin_finds_accounts_payments_and_everything_unpublished(): void
    {
        $found = $this->search($this->admin, 'الخوارزميات');
        $this->assertCount(2, $found['files']);
        $this->assertCount(6, $found['courses']);
        $this->assertCount(2, $found['news']);
        $this->assertCount(1, $found['units']);
        foreach (collect($found)->flatten(1)->pluck('href') as $href) {
            $this->get($href)->assertOk();
        }

        $person = $this->search($this->admin, 'سعد');
        $this->assertSame("/users/{$this->teacher->id}", $person['users'][0]['href']);
        $this->assertSame('INV-777', $person['invoices'][0]['title']);
        $this->get($person['invoices'][0]['href'])->assertInertia(fn ($page) => $page->where('invoices.total', 1));
    }

    public function test_staff_results_follow_their_permissions(): void
    {
        $this->admin->role->permissions()->detach();
        $this->admin->update(['role_id' => Role::create(['slug' => 'clerk', 'name_ar' => 'موظف', 'name_en' => 'Clerk'])->id]);

        $found = $this->search($this->admin->fresh(), 'سعد');
        $this->assertArrayNotHasKey('users', $found);
        $this->assertArrayNotHasKey('invoices', $found);
    }

    public function test_short_words_wildcards_and_spelling(): void
    {
        $this->assertSame([], $this->search($this->admin, 'ا'));
        $this->assertSame([], $this->search($this->teacher, '%%'));
        $this->assertArrayHasKey('subjects', $this->search($this->teacher, 'ماده الخوارزميات'));
        $this->assertArrayHasKey('lessons', $this->search($this->teacher, 'درس خوارزميات') + $this->search($this->teacher, 'درس الخوار'));
    }

    public function test_visitors_cannot_search(): void
    {
        $this->getJson('/search?q=test')->assertUnauthorized();
    }
}
