<?php

namespace Tests\Feature;

use App\Models\AcademicTrack;
use App\Models\AcademicYear;
use App\Models\ContentAttachment;
use App\Models\ContentItem;
use App\Models\ContentType;
use App\Models\CourseStandard;
use App\Models\Curriculum;
use App\Models\Grade;
use App\Models\LandingSetting;
use App\Models\ProfessionalCourse;
use App\Models\Role;
use App\Models\StoreProduct;
use App\Models\Subject;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\ContentReset;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\FullSeeder;
use Database\Seeders\LandingSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class SetupTest extends TestCase
{
    use RefreshDatabase;

    private function person(string $role): User
    {
        return User::factory()->create(['role_id' => Role::where('slug', $role)->value('id'), 'is_active' => true, 'email_verified_at' => now()]);
    }

    private function as(User $user): static
    {
        return $this->actingAs($user->fresh())->withHeaders(['X-Device-ID' => "setup-{$user->id}"]);
    }

    public function test_the_setup_steps_open_once_for_the_first_admin(): void
    {
        $this->seed(DatabaseSeeder::class);
        [$admin, $second, $teacher] = [$this->person(Role::ADMIN), $this->person(Role::ADMIN), $this->person(Role::TEACHER)];

        $this->as($teacher)->get('/dashboard')->assertRedirect('/start');
        $this->as($teacher)->get('/setup')->assertForbidden();
        $this->as($teacher)->put('/setup/contact', ['contact_phone' => '1'])->assertForbidden();
        $this->as($teacher)->post('/setup/finish')->assertForbidden();

        $this->as($admin)->get('/dashboard')->assertRedirect('/setup');
        $this->as($admin)->get('/setup')->assertOk()->assertInertia(fn (Page $p) => $p->component('Setup')->has('stages')->has('subjects')->has('years')->has('contentTypes')->has('used.grades'));
        $this->as($admin)->put('/setup/contact', ['contact_email' => 'no'])->assertSessionHasErrors('contact_email');
        $this->as($admin)->put('/setup/contact', ['contact_phone' => '966501234567', 'contact_email' => null])->assertSessionHasNoErrors();
        $this->assertSame('966501234567', LandingSetting::current()->contact_phone);

        $this->as($admin)->post('/setup/finish')->assertRedirect('/dashboard');
        // The tour comes after the setup, and taking it again does not bring the setup back
        $this->as($admin)->get('/dashboard')->assertInertia(fn (Page $p) => $p->component('Dashboard')->where('tours', ['guide']));
        $this->as($admin)->postJson('/tours', ['tour' => 'guide'])->assertNoContent();
        $this->as($admin)->delete('/tours');
        $this->as($admin)->get('/dashboard')->assertInertia(fn (Page $p) => $p->component('Dashboard')->where('tours', ['guide']));
        $this->as($second)->get('/dashboard')->assertInertia(fn (Page $p) => $p->component('Dashboard'));
    }

    public function test_the_dashboard_opens_until_the_database_is_updated(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = $this->person(Role::ADMIN);
        Schema::table('users', fn ($t) => $t->dropColumn('tours_seen'));

        $this->as($admin)->get('/dashboard')->assertInertia(fn (Page $p) => $p->component('Dashboard'));
    }

    public function test_the_whole_site_is_filled_once_and_only_while_it_has_no_subjects(): void
    {
        $this->seed([RolesAndPermissionsSeeder::class, LandingSeeder::class]);
        [$admin, $teacher] = [$this->person(Role::ADMIN), $this->person(Role::TEACHER)];
        // A list the admin already started is used, not repeated
        ContentType::create(['slug' => 'mine', 'name_ar' => 'أوراق العمل', 'free_scope' => 'none', 'is_active' => true]);

        Subject::create(['name_ar' => 'المهارات الرقمية', 'is_active' => true]);

        $this->as($teacher)->post('/setup/fill')->assertForbidden();
        $this->as($admin)->get('/setup')->assertInertia(fn (Page $p) => $p->where('canFill', true));
        DB::enableQueryLog();
        $this->as($admin)->post('/setup/fill')->assertRedirect('/content')->assertSessionHas('success');
        // The host's database is far from the site: every query costs time there
        $this->assertLessThan(320, count(DB::getQueryLog()));
        DB::disableQueryLog();
        $items = ContentItem::count();
        $this->as($admin)->post('/setup/fill')->assertSessionHas('error');
        $this->assertSame($items, ContentItem::count());

        $this->assertSame([22, 58, 2, 8, 12, 5], [Curriculum::count(), ContentType::count(), AcademicYear::count(), Subject::count(), Grade::count(), AcademicTrack::count()]);
        $this->assertSame([7, 8, 4, 1], [SubscriptionPlan::where('is_active', true)->count(), StoreProduct::where('is_active', true)->count(), ProfessionalCourse::count(), AcademicYear::where('is_active', true)->count()]);
        // Every subject has content, and one of them has something in every service of the list
        $this->assertSame(22, ContentItem::distinct()->get(['grade_id', 'academic_track_id', 'semester_id', 'subject_id'])->count());
        $shown = ContentItem::whereHas('grade', fn ($q) => $q->where('name_ar', 'الأول المتوسط'))->whereHas('semester', fn ($q) => $q->where('sort_order', 1));
        $this->assertSame(57, (clone $shown)->distinct()->count('content_type_id'));
        $this->assertSame(9, ContentItem::where('status', 'draft')->count());
        $this->assertSame(0, ContentItem::where('status', 'published')->whereNull('body')->whereDoesntHave('attachments')->count());
        // Lessons are worded for a woman too, and what has two versions has both
        $this->assertGreaterThan(200, ContentItem::where('two_versions', true)->count());
        $this->assertSame(ContentAttachment::where('audience', 'male')->count(), ContentAttachment::where('audience', 'female')->count());
        $this->assertSame(0, ContentItem::where('two_versions', false)->whereHas('attachments', fn ($q) => $q->whereNotNull('audience'))->count());
        $this->assertStringContainsString('أن تسمّي الطالبة', ContentItem::where('title', 'أهداف درس مكونات جهاز الحاسب')->value('body_female'));
        $this->assertSame(8, CourseStandard::whereHas('lessons')->count());
        $this->as($admin)->get('/dashboard')->assertInertia(fn (Page $p) => $p->component('Dashboard'));
        $this->as($admin)->get('/content')->assertInertia(fn (Page $p) => $p->where('canFill', false)->has('subjectCards', 11));
        foreach (ContentAttachment::get()->unique('file_path') as $file) {
            $this->as($admin)->get("/content/attachments/{$file->id}/file")->assertOk();
        }

        // The students see only what is marked for them
        $this->assertGreaterThan(20, ContentItem::forStudents()->count());
        $this->assertSame(0, ContentItem::forStudents()->where('free_access', '!=', true)->count());

        // Emptying the site takes it all away and offers it again
        app(ContentReset::class)->run($admin->fresh(), request());
        $this->assertTrue(FullSeeder::canRun());
    }

    public function test_the_list_of_services_completes_a_site_that_has_some(): void
    {
        $this->seed([RolesAndPermissionsSeeder::class, LandingSeeder::class]);
        [$admin, $teacher] = [$this->person(Role::ADMIN), $this->person(Role::TEACHER)];
        $old = ContentType::create(['slug' => 'worksheet', 'name_ar' => 'أوراق العمل', 'free_scope' => 'all', 'is_active' => true]);
        $own = ContentType::create(['slug' => 'own', 'name_ar' => 'خدمة خاصة', 'free_scope' => 'all', 'is_active' => true]);

        $this->as($teacher)->post('/edu/services')->assertForbidden();
        $this->as($admin)->get('/edu/setup')->assertInertia(fn (Page $p) => $p->where('missingServices', 56));
        $this->as($admin)->post('/edu/services')->assertSessionHas('success');
        $this->as($admin)->post('/edu/services')->assertSessionHasNoErrors();

        $this->assertSame(58, ContentType::count());
        $this->assertSame(['أوراق العمل والمشاريع', 'booklets', 'all'], array_values($old->fresh()->only(['name_ar', 'category', 'free_scope'])));
        $this->assertSame('خدمة خاصة', $own->fresh()->name_ar);
    }
}
