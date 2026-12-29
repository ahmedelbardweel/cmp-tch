<?php

namespace Tests\Feature;

use App\Models\LandingSetting;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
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

        $this->as($teacher)->get('/dashboard')->assertInertia(fn (Page $p) => $p->component('TeacherHome'));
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
}
