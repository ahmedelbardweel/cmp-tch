<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class TourTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->teacher = User::factory()->create(['role_id' => Role::where('slug', Role::TEACHER)->value('id'), 'is_active' => true, 'email_verified_at' => now()]);
        $this->signIn();
    }

    /** Signs in with the account as it is stored now */
    private function signIn(): void
    {
        $this->actingAs($this->teacher->fresh())->withHeaders(['X-Device-ID' => 'tour']);
    }

    private function assertTours(?array $tours): void
    {
        $this->signIn();
        $this->get('/profile')->assertOk()->assertInertia(fn (Page $page) => $page->where('tours', $tours));
    }

    public function test_a_tour_is_offered_until_it_is_finished_and_can_be_taken_again(): void
    {
        $this->assertTours(['home', 'subject', 'file']);

        $this->postJson('/tours', ['tour' => 'home'])->assertNoContent();
        $this->assertTours(['subject', 'file']);

        // Skipping ends them all
        $this->postJson('/tours', ['tour' => 'all'])->assertNoContent();
        $this->assertTours([]);

        $this->delete('/tours')->assertRedirect('/dashboard');
        $this->assertTours(['home', 'subject', 'file']);

        $this->postJson('/tours', ['tour' => 'other'])->assertUnprocessable();
    }

    public function test_pages_work_without_tours_until_the_database_is_updated(): void
    {
        Schema::table('users', fn ($t) => $t->dropColumn('tours_seen'));

        $this->assertTours(null);
        $this->postJson('/tours', ['tour' => 'home'])->assertNoContent();
        $this->delete('/tours')->assertRedirect('/dashboard');
    }
}
