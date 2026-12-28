<?php

namespace Tests\Feature;

use App\Models\Curriculum;
use App\Models\Grade;
use App\Models\Role;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\EducationalSystemSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The «+ add» option at the top of a list: what it saves is told back, so the list can choose it. */
class QuickAddTest extends TestCase
{
    use RefreshDatabase;

    private Curriculum $curriculum;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, EducationalSystemSeeder::class]);
        $this->curriculum = Curriculum::with('units')->has('units')->firstOrFail();
        $this->signIn(Role::ADMIN);
    }

    private function signIn(string $role): void
    {
        $user = User::factory()->create(['role_id' => Role::where('slug', $role)->value('id'), 'is_active' => true, 'email_verified_at' => now()]);
        $this->actingAs($user)->withHeaders(['X-Device-ID' => "quick-{$user->id}"]);
    }

    public function test_every_list_is_told_the_id_of_what_was_added_from_it(): void
    {
        $c = $this->curriculum;
        foreach ([
            ['/curriculum/years', 'academic_years', ['name_ar' => 'جديد']],
            ['/curriculum/semesters', 'semesters', ['name_ar' => 'جديد', 'academic_year_id' => $c->academic_year_id]],
            ['/edu/stages', 'educational_stages', ['name_ar' => 'جديد']],
            ['/edu/grades', 'grades', ['name_ar' => 'جديد', 'educational_stage_id' => $c->educational_stage_id]],
            ['/edu/tracks', 'academic_tracks', ['name_ar' => 'جديد', 'educational_stage_id' => $c->educational_stage_id]],
            ['/edu/subjects', 'subjects', ['name_ar' => 'جديد']],
            ['/curriculum/units', 'curriculum_units', ['title_ar' => 'جديد', 'curriculum_id' => $c->id]],
            ['/curriculum/lessons', 'curriculum_lessons', ['title_ar' => 'جديد', 'curriculum_unit_id' => $c->units[0]->id]],
            ['/edu/taxonomy', 'content_types', ['name_ar' => 'جديد', 'kind' => 'content_type']],
            ['/edu/taxonomy', 'question_types', ['name_ar' => 'جديد', 'kind' => 'question_type']],
            ['/edu/taxonomy', 'difficulty_levels', ['name_ar' => 'جديد', 'kind' => 'difficulty_level']],
            ['/store-management/categories', 'store_categories', ['name_ar' => 'جديد']],
        ] as [$url, $table, $data]) {
            $this->post($url, $data)->assertSessionHasNoErrors()->assertSessionHas('added');
            $this->assertDatabaseHas($table, ['id' => session('added'), isset($data['title_ar']) ? 'title_ar' : 'name_ar' => 'جديد']);
        }

        // A new grade goes to the end of its stage
        $this->assertSame('جديد', Grade::where('educational_stage_id', $c->educational_stage_id)->orderBy('sort_order')->get()->last()->name_ar);
    }

    public function test_a_subject_named_from_the_list_of_a_grade_is_reused_or_created(): void
    {
        $grade = Grade::create(['educational_stage_id' => $this->curriculum->educational_stage_id, 'name_ar' => 'صف جديد', 'sort_order' => 99]);
        $place = [...$this->curriculum->only(['academic_year_id', 'educational_stage_id', 'semester_id']), 'grade_id' => $grade->id];
        $known = $this->curriculum->subject;
        $before = Subject::count();

        $this->post('/curriculum/assign', [...$place, 'subject_name' => $known->name_ar])->assertSessionHas('added', $known->id);
        $this->assertSame($before, Subject::count());

        $this->post('/curriculum/assign', [...$place, 'subject_name' => 'مادة جديدة'])->assertSessionHasNoErrors();
        $new = Subject::where('name_ar', 'مادة جديدة')->firstOrFail();
        $this->assertSame($new->id, session('added'));
        $curriculum = Curriculum::where(['grade_id' => $grade->id, 'subject_id' => $new->id])->firstOrFail();

        $this->getJson('/edu/cascade/options?'.http_build_query([...$place, 'subject_id' => $new->id]))
            ->assertOk()->assertJsonPath('curriculum_id', $curriculum->id)->assertJsonCount(2, 'subjects');

        $this->post('/curriculum/assign', $place)->assertSessionHasErrors('subject_id');
        $this->signIn(Role::TEACHER);
        $this->post('/curriculum/assign', [...$place, 'subject_name' => 'أخرى'])->assertForbidden();
    }
}
