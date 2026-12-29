<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ContentAttachment;
use App\Models\ContentItem;
use App\Models\ContentType;
use App\Models\Curriculum;
use App\Models\LandingSetting;
use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\ContentReset;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\LandingSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StarterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_the_example_is_added_once_and_only_to_a_site_without_subjects(): void
    {
        $this->seed([RolesAndPermissionsSeeder::class, LandingSeeder::class]);
        [$admin, $teacher] = [$this->person(Role::ADMIN), $this->person(Role::TEACHER)];
        // A list the admin already started is used, not repeated
        ContentType::create(['slug' => 'mine', 'name_ar' => 'أوراق العمل', 'free_scope' => 'none', 'is_active' => true]);

        $this->as($teacher)->post('/setup/example')->assertForbidden();
        $this->as($admin)->get('/setup')->assertInertia(fn (Page $p) => $p->where('canFill', true));
        $this->as($admin)->post('/setup/example')->assertRedirect('/content')->assertSessionHas('success');
        $this->as($admin)->post('/setup/example')->assertSessionHas('error');

        $this->assertSame([3, 10, 58, 1], [Curriculum::count(), ContentItem::count(), ContentType::count(), AcademicYear::count()]);
        $this->assertSame(1, ContentItem::where('status', 'draft')->count());
        $this->assertFalse(SubscriptionPlan::firstOrFail()->is_active);
        $this->as($admin)->get('/dashboard')->assertInertia(fn (Page $p) => $p->component('Dashboard'));
        $this->as($admin)->get('/content')->assertInertia(fn (Page $p) => $p->where('canFill', false)->has('subjectCards', 3));
        foreach (ContentAttachment::all() as $file) {
            $this->as($admin)->get("/content/attachments/{$file->id}/file")->assertOk();
        }

        // The students see only what is marked for them
        $this->assertSame(2, ContentItem::forStudents()->where('status', 'published')->count());

        // Emptying the site takes the example away and offers it again
        app(ContentReset::class)->run($admin->fresh(), request());
        $this->assertTrue(StarterSeeder::canRun());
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
