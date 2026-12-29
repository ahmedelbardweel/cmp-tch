<?php

namespace Tests\Feature;

use App\Models\Curriculum;
use App\Models\Role;
use App\Models\User;
use App\Services\SubjectBrowser;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class TeacherStartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function person(string $role = Role::TEACHER): User
    {
        return User::factory()->create(['role_id' => Role::where('slug', $role)->value('id'), 'is_active' => true, 'email_verified_at' => now()]);
    }

    private function as(User $user): static
    {
        return $this->actingAs($user->fresh())->withHeaders(['X-Device-ID' => "start-{$user->id}"]);
    }

    private function subject(): array
    {
        return app(SubjectBrowser::class)->availableSubjects()->first()->only(['grade_id', 'subject_id', 'academic_track_id']);
    }

    public function test_each_new_teacher_goes_through_the_steps_once(): void
    {
        [$teacher, $second] = [$this->person(), $this->person()];

        $this->as($teacher)->get('/dashboard')->assertRedirect('/start');
        $this->as($teacher)->get('/start')->assertOk()->assertInertia(fn (Page $p) => $p->component('Start')->has('stages')->has('available.0')->where('subjects', []));
        $this->as($teacher)->put('/library/subjects', ['start' => true, 'subjects' => [$this->subject()]])->assertRedirect('/start');
        $this->as($teacher)->get('/start')->assertInertia(fn (Page $p) => $p->has('subjects', 1));

        // Left in the middle: the steps go on although subjects are already chosen
        $this->as($teacher)->get('/dashboard')->assertRedirect('/start');
        $this->as($teacher)->post('/start/finish')->assertRedirect('/dashboard');
        $this->as($teacher)->get('/dashboard')->assertInertia(fn (Page $p) => $p->component('TeacherHome'));

        // Taking the tour again does not bring the steps back
        $this->as($teacher)->delete('/tours');
        $this->as($teacher)->get('/dashboard')->assertInertia(fn (Page $p) => $p->component('TeacherHome'));

        $this->as($second)->get('/dashboard')->assertRedirect('/start');
    }

    public function test_finishing_opens_the_plans_or_the_files(): void
    {
        $teacher = $this->person();
        $this->as($teacher)->post('/start/finish', ['to' => 'plans'])->assertRedirect('/subscriptions');
        $this->as($teacher)->post('/start/finish', ['to' => 'files'])->assertRedirect('/library');
    }

    public function test_a_teacher_with_subjects_does_not_see_the_steps(): void
    {
        $teacher = $this->person();
        $teacher->teacherSubjects()->create($this->subject());

        $this->as($teacher)->get('/dashboard')->assertInertia(fn (Page $p) => $p->component('TeacherHome'));
    }

    public function test_the_home_page_opens_when_the_steps_are_not_possible(): void
    {
        $teacher = $this->person();
        $this->as($this->person(Role::ADMIN))->get('/start')->assertForbidden();

        Curriculum::query()->delete();
        $this->as($teacher)->get('/dashboard')->assertInertia(fn (Page $p) => $p->component('TeacherHome'));

        Schema::table('users', fn ($t) => $t->dropColumn('tours_seen'));
        $this->as($teacher)->get('/dashboard')->assertInertia(fn (Page $p) => $p->component('TeacherHome'));
    }
}
