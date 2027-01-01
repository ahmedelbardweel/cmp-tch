<?php

namespace Tests\Feature;

use App\Models\AcademicTrack;
use App\Models\ContentItem;
use App\Models\ContentType;
use App\Models\Curriculum;
use App\Models\CurriculumLesson;
use App\Models\CurriculumUnit;
use App\Models\Role;
use App\Models\Semester;
use App\Models\User;
use Database\Seeders\EducationalSystemSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class ContentExperienceTest extends TestCase
{
    use RefreshDatabase;

    private Curriculum $curriculum;

    private CurriculumLesson $lesson;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, EducationalSystemSeeder::class]);
        // One subject only, so every count below is known
        $this->curriculum = Curriculum::firstOrFail();
        Curriculum::whereKeyNot($this->curriculum->id)->delete();
        $this->lesson = CurriculumLesson::firstOrFail();
        $this->lesson->update(['title_en' => 'Computer Parts']);
    }

    private function user(string $role): User
    {
        return User::factory()->create([
            'role_id' => Role::where('slug', $role)->value('id'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    private function signIn(string $role): User
    {
        $user = $this->user($role);
        $this->actingAs($user)->withHeaders(['X-Device-ID' => "device-{$user->id}"]);

        return $user;
    }

    /** @param array<string, mixed> $with */
    private function file(string $title, array $with = []): ContentItem
    {
        return ContentItem::create([
            ...$this->curriculum->only(['academic_year_id', 'educational_stage_id', 'grade_id', 'academic_track_id', 'semester_id', 'subject_id']),
            'curriculum_unit_id' => $this->lesson->curriculum_unit_id,
            'curriculum_lesson_id' => $this->lesson->id,
            'content_type_id' => ContentType::value('id'),
            'title' => $title,
            'status' => ContentItem::STATUS_PUBLISHED,
            'published_at' => now(),
            ...$with,
        ]);
    }

    public function test_content_page_opens_on_the_current_semester_and_follows_the_subject(): void
    {
        $this->signIn(Role::CONTENT_MANAGER);
        $second = Semester::where('sort_order', 2)->firstOrFail();

        $this->patch("/curriculum/semesters/{$second->id}/current")->assertSessionHas('success');
        $this->get('/content')->assertInertia(fn (Page $page) => $page->where('place.semester_id', $second->id)->where('place.grade_id', null));

        // Same subject in the other semester opens directly; a missing one falls back to the grade
        $place = ['grade_id' => $this->curriculum->grade_id, 'subject_id' => $this->curriculum->subject_id];
        $this->get('/content?'.http_build_query([...$place, 'semester_id' => $this->curriculum->semester_id]))
            ->assertInertia(fn (Page $page) => $page->where('curriculum.id', $this->curriculum->id));
        $this->get('/content?'.http_build_query([...$place, 'semester_id' => $second->id]))
            ->assertInertia(fn (Page $page) => $page->where('curriculum', null)->where('place.grade_id', $this->curriculum->grade_id));
    }

    public function test_files_and_counts_stay_with_their_own_track(): void
    {
        $this->signIn(Role::CONTENT_MANAGER);
        $other = Curriculum::create([
            ...$this->curriculum->only(['academic_year_id', 'educational_stage_id', 'grade_id', 'semester_id', 'subject_id']),
            'academic_track_id' => AcademicTrack::value('id'),
        ]);
        $unit = CurriculumUnit::create(['curriculum_id' => $other->id, 'title_ar' => 'وحدة المسار']);
        $this->file('ملف المادة');
        $this->file('ملف المسار', ['curriculum_unit_id' => $unit->id, 'curriculum_lesson_id' => null, 'academic_track_id' => $other->academic_track_id]);

        foreach ([[$this->curriculum, 'ملف المادة'], [$other, 'ملف المسار']] as [$curriculum, $title]) {
            $this->get("/content?curriculum_id={$curriculum->id}")->assertInertia(fn (Page $page) => $page
                ->has('files', 1)->where('files.0.title', $title)
                ->where('subjects.0.files_count', 1)->where('subjects.1.files_count', 1));
        }
    }

    public function test_content_opens_on_its_service_and_an_older_file_keeps_its_lesson(): void
    {
        $this->signIn(Role::ADMIN);
        $type = ContentType::firstOrFail();
        $payload = [
            ...$this->curriculum->only(['academic_year_id', 'educational_stage_id', 'grade_id', 'semester_id', 'subject_id']),
            'content_type_id' => $type->id,
            'title' => 'مقدمة في التقنية',
        ];

        $page = route('content.index', ['curriculum_id' => $this->curriculum->id, 'type' => $type->slug]);
        $this->post('/content', [...$payload, 'status' => 'published'])->assertSessionHasNoErrors()->assertRedirect($page);
        $this->get($page)->assertInertia(fn (Page $page) => $page->has('files', 1));
        $this->assertNull(ContentItem::firstOrFail()->curriculum_unit_id);

        $old = $this->file('ملف قديم');
        $this->put("/content/{$old->id}", $payload)->assertSessionHasNoErrors();
        $this->assertSame($this->lesson->id, $old->refresh()->curriculum_lesson_id);
        $this->put("/content/{$old->id}", [...$payload, 'subject_id' => $this->curriculum->subject_id + 1])->assertSessionHasNoErrors();
        $this->assertNull($old->refresh()->curriculum_lesson_id);
    }

    public function test_written_text_is_only_sent_to_those_who_may_read_it(): void
    {
        $this->signIn(Role::ADMIN);
        $this->post('/content', [
            ...$this->curriculum->only(['academic_year_id', 'educational_stage_id', 'grade_id', 'semester_id', 'subject_id']),
            'content_type_id' => ContentType::value('id'),
            'title' => 'أسئلة', 'body' => 'ما وظيفة المعالج؟', 'status' => 'published', 'free_access' => false, 'for_students' => false,
        ])->assertSessionHasNoErrors();
        $item = ContentItem::firstOrFail();
        $this->get("/content/{$item->id}/edit")->assertInertia(fn (Page $page) => $page->where('item.body', 'ما وظيفة المعالج؟'));

        $this->signIn(Role::TEACHER);
        $subject = "/library?curriculum_id={$this->curriculum->id}";
        $this->get("/library/content/{$item->id}")->assertInertia(fn (Page $page) => $page->where('itemAccess.allowed', false)->where('item.has_text', true)->missing('item.body'));
        $this->get($subject)->assertInertia(fn (Page $page) => $page->where('files.0.has_text', true)->missing('files.0.body'));
        $this->get("/students?curriculum_id={$this->curriculum->id}")->assertInertia(fn (Page $page) => $page->has('files', 0));
        // The grade alone opens its subject
        $place = http_build_query(['year_id' => $this->curriculum->academic_year_id, 'semester_id' => $this->curriculum->semester_id, 'grade_id' => $this->curriculum->grade_id]);
        $this->get("/students?{$place}")->assertInertia(fn (Page $page) => $page->where('curriculum.grade_id', $this->curriculum->grade_id)->where('curriculum.semester_id', $this->curriculum->semester_id));
        $this->get('/students')->assertInertia(fn (Page $page) => $page->where('curriculum', null)
            ->where('stages', fn ($stages) => collect($stages)->flatMap(fn ($s) => collect($s['grades'])->pluck('id'))->sort()->values()->all()
                === Curriculum::where('academic_year_id', $this->curriculum->academic_year_id)->distinct()->pluck('grade_id')->sort()->values()->all()));

        $item->update(['free_access' => true, 'for_students' => true]);
        $this->get("/library/content/{$item->id}")->assertInertia(fn (Page $page) => $page->where('item.body', 'ما وظيفة المعالج؟'));
        $this->get($subject)->assertInertia(fn (Page $page) => $page->where('files.0.can_download', true)->missing('files.0.body'));
        $this->get("/students?curriculum_id={$this->curriculum->id}")->assertInertia(fn (Page $page) => $page->where('files.0.body', 'ما وظيفة المعالج؟'));
    }

    public function test_a_service_has_named_sections_and_each_file_says_who_opens_it(): void
    {
        $this->signIn(Role::ADMIN);
        $place = $this->curriculum->only(['academic_year_id', 'educational_stage_id', 'grade_id', 'semester_id', 'subject_id']);
        $book = ContentType::orderBy('id')->firstOrFail();
        $book->update(['free_scope' => ContentType::FREE_ALL, 'for_students' => true]);
        $payload = [...$place, 'content_type_id' => $book->id, 'body' => 'نص', 'status' => 'published'];

        // The whole book is for everyone; the lessons are for subscribers only
        $this->post('/content', [...$payload, 'title' => 'الكتاب كاملًا'])->assertSessionHasNoErrors();
        $this->post('/content', [...$payload, 'title' => 'الدرس الأول', 'section' => ' الوحدة الأولى ', 'free_access' => false])->assertSessionHasNoErrors();
        $this->post('/content', [...$payload, 'title' => 'الدرس الثاني', 'section' => 'الوحدة الأولى', 'free_access' => false])->assertSessionHasNoErrors();
        $names = '/content/sections?'.http_build_query([...collect($place)->only(['semester_id', 'grade_id', 'subject_id']), 'content_type_id' => $book->id]);
        $this->getJson($names)->assertExactJson(['الوحدة الأولى']);

        $url = "/content/subjects/{$this->curriculum->id}/services/{$book->id}/section";
        $this->patch($url, ['from' => 'الوحدة الأولى', 'title_ar' => 'الوحدة 1'])->assertSessionHas('success');
        $this->assertSame(2, ContentItem::where('section', 'الوحدة 1')->count());

        $this->get("/students?curriculum_id={$this->curriculum->id}")->assertInertia(fn (Page $page) => $page->has('files', 1)->where('files.0.title', 'الكتاب كاملًا'));
        $this->signIn(Role::TEACHER);
        $this->get("/library?curriculum_id={$this->curriculum->id}")->assertInertia(fn (Page $page) => $page->has('files', 3)
            ->where('files', fn ($files) => collect($files)->sortBy('id')->pluck('can_download')->values()->all() === [true, false, false]));
        $this->patch($url, ['from' => 'الوحدة 1', 'title_ar' => 'x'])->assertForbidden();
    }

    public function test_the_site_works_before_the_database_is_updated(): void
    {
        Schema::table('content_items', fn ($table) => $table->dropColumn(['body', 'section']));
        $this->file('ملف');
        $this->signIn(Role::ADMIN);
        $this->get('/content/create')->assertInertia(fn (Page $page) => $page->where('canWrite', false));
        $this->post('/content', [
            ...$this->curriculum->only(['academic_year_id', 'educational_stage_id', 'grade_id', 'semester_id', 'subject_id']),
            'content_type_id' => ContentType::value('id'), 'title' => 'x', 'body' => 'y',
        ])->assertSessionHasNoErrors();
        $this->get("/content?curriculum_id={$this->curriculum->id}")->assertInertia(fn (Page $page) => $page->has('files', 2));
    }

    public function test_reviewer_sends_a_file_back_with_a_note_and_the_creator_is_told(): void
    {
        $creator = $this->user(Role::CONTENT_MANAGER);
        $item = $this->file('ورقة عمل', ['status' => ContentItem::STATUS_IN_REVIEW, 'created_by' => $creator->id, 'published_at' => null]);

        $this->signIn(Role::ADMIN);
        $this->get('/content?view=queue')->assertRedirect(route('content.review'));
        $this->get('/content/review')->assertInertia(fn (Page $page) => $page->has('items.data', 1)->where('counts.waiting', 1));
        $this->patch("/content/{$item->id}/status", ['status' => 'draft', 'note' => 'أضف الإجابات'])->assertSessionHas('success');

        $this->assertSame('أضف الإجابات', $item->refresh()->review_note);
        $this->assertStringContainsString('أضف الإجابات', $creator->inAppNotifications()->firstOrFail()->body);
        $this->get('/content/review?tab=returned')->assertInertia(fn (Page $page) => $page->has('items.data', 1)->where('counts.draft', 0));

        // Fixing it and sending it again clears the note
        $this->put("/content/{$item->id}", [
            ...$item->only(['academic_year_id', 'educational_stage_id', 'grade_id', 'semester_id', 'subject_id', 'curriculum_unit_id', 'curriculum_lesson_id', 'content_type_id', 'title']),
            'status' => 'in_review',
            'from' => 'review',
        ])->assertRedirect(route('content.review'));
        $this->assertSame([ContentItem::STATUS_IN_REVIEW, null], [$item->refresh()->status, $item->review_note]);
    }

    public function test_units_and_lessons_can_be_renamed_and_only_empty_ones_deleted(): void
    {
        $this->signIn(Role::CONTENT_MANAGER);
        $unitId = $this->lesson->curriculum_unit_id;
        $item = $this->file('ملف');

        $this->patch("/curriculum/lessons/{$this->lesson->id}", ['title_ar' => 'أجزاء الحاسب'])->assertSessionHas('success');
        $this->patch("/curriculum/units/{$unitId}", ['title_ar' => 'الحاسب من حولنا'])->assertSessionHas('success');
        $this->assertSame(['أجزاء الحاسب', 'Computer Parts'], [$this->lesson->refresh()->title_ar, $this->lesson->title_en]);

        $this->delete("/curriculum/lessons/{$this->lesson->id}")->assertSessionHas('error');
        $this->delete("/curriculum/units/{$unitId}")->assertSessionHas('error');
        $this->delete("/curriculum/semesters/{$this->curriculum->semester_id}")->assertSessionHas('error');
        $this->assertModelExists($this->lesson);

        $item->delete();
        $this->delete("/curriculum/lessons/{$this->lesson->id}")->assertSessionHas('success');
        $this->delete("/curriculum/units/{$unitId}")->assertSessionHas('success');
        $this->assertDatabaseMissing('curriculum_units', ['id' => $unitId]);

        $this->signIn(Role::TEACHER);
        $this->post('/curriculum/units', ['curriculum_id' => $this->curriculum->id, 'title_ar' => 'x'])->assertForbidden();
    }

    public function test_teacher_picks_subjects_once_and_then_opens_them_directly(): void
    {
        $teacher = $this->signIn(Role::TEACHER);
        $this->file('منشور');
        $this->file('مسودة', ['status' => ContentItem::STATUS_DRAFT]);

        $this->get('/library')->assertInertia(fn (Page $page) => $page->where('choosing', true)->has('available', 1));

        $choice = $this->curriculum->only(['grade_id', 'subject_id', 'academic_track_id']);
        $this->put('/library/subjects', ['subjects' => [$choice, $choice]])->assertRedirect(route('library.index'));
        $this->assertSame(1, $teacher->teacherSubjects()->count());

        $this->get('/library')->assertInertia(fn (Page $page) => $page
            ->where('choosing', false)
            ->where('mySubjects.0.curriculum_id', $this->curriculum->id)
            ->where('mySubjects.0.files_count', 1));

        // Only published files. The service is free, unless the file itself says otherwise
        ContentType::query()->update(['free_scope' => ContentType::FREE_ALL]);
        $this->get("/library?curriculum_id={$this->curriculum->id}")->assertInertia(fn (Page $page) => $page->where('files.0.can_download', true));
        ContentItem::where('title', 'منشور')->update(['free_access' => false]);
        $this->get("/library?curriculum_id={$this->curriculum->id}")->assertInertia(fn (Page $page) => $page
            ->has('files', 1)->where('files.0.title', 'منشور')->where('files.0.can_download', false));
    }

    public function test_a_service_is_added_to_a_subject_first_and_its_content_goes_inside(): void
    {
        $service = ContentType::where('slug', 'summary')->firstOrFail();
        $url = "/content/subjects/{$this->curriculum->id}/services";
        $this->signIn(Role::TEACHER);
        $this->post($url, ['content_type_id' => $service->id])->assertForbidden();

        $this->signIn(Role::CONTENT_MANAGER);
        $this->post($url, ['content_type_id' => 9999])->assertNotFound();
        $inside = route('content.index', ['curriculum_id' => $this->curriculum->id, 'type' => 'summary']);
        $this->post($url, ['content_type_id' => $service->id])->assertRedirect($inside);
        $this->post($url, ['content_type_id' => $service->id])->assertRedirect($inside);
        $this->get("/content?curriculum_id={$this->curriculum->id}")->assertInertia(fn (Page $page) => $page->where('curriculum.service_ids', [$service->id])->has('files', 0));

        $this->delete("{$url}/{$service->id}")->assertRedirect(route('content.index', ['curriculum_id' => $this->curriculum->id]));
        $this->assertNull($this->curriculum->fresh()->service_ids);

        // Before the database update the service opens all the same
        Schema::table('curricula', fn ($table) => $table->dropColumn('service_ids'));
        $this->post($url, ['content_type_id' => $service->id])->assertRedirect($inside);
        $this->get($inside)->assertOk();
    }

    public function test_content_can_have_a_version_for_men_and_another_for_women(): void
    {
        Storage::fake('local');
        $manager = $this->signIn(Role::CONTENT_MANAGER);
        $place = $this->curriculum->only(['academic_year_id', 'educational_stage_id', 'grade_id', 'semester_id', 'subject_id']);
        $data = [...$place, 'content_type_id' => ContentType::value('id'), 'title' => 'بنسختين', 'two_versions' => '1'];
        $this->post('/content', [
            ...$data,
            'body' => 'اكتب', 'body_female' => 'اكتبي',
            'attachments' => [UploadedFile::fake()->create('his.pdf', 5), UploadedFile::fake()->create('hers.pdf', 5)],
            'attachment_audiences' => ['male', 'female'],
        ])->assertSessionHasNoErrors();
        $item = ContentItem::where('title', 'بنسختين')->firstOrFail();
        $this->assertTrue($item->two_versions);
        $this->assertSame(['his.pdf' => 'male', 'hers.pdf' => 'female'], $item->attachments()->pluck('audience', 'original_name')->all());

        // The one who may open it gets both texts; a list never carries them
        $this->get("/library/content/{$item->id}")->assertInertia(fn (Page $page) => $page->where('item.body_female', 'اكتبي')->has('item.attachments', 2)->where('item.attachments.1.audience', 'female'));
        $item->update(['status' => ContentItem::STATUS_PUBLISHED, 'free_access' => false, 'for_students' => true]);
        $this->signIn(Role::TEACHER);
        $this->get("/library?curriculum_id={$this->curriculum->id}")->assertInertia(fn (Page $page) => $page->where('files.0.attachments.1.audience', 'female')->missing('files.0.body')->missing('files.0.body_female'));
        $this->get("/library/content/{$item->id}")->assertInertia(fn (Page $page) => $page->missing('item.body_female'));
        $this->get("/students?curriculum_id={$this->curriculum->id}")->assertInertia(fn (Page $page) => $page->where('files.0.body_female', 'اكتبي'));

        // A file can change sides, a wrong value is refused, and one version for both clears everything
        $this->actingAs($manager)->withHeaders(['X-Device-ID' => "device-{$manager->id}"]);
        $id = $item->attachments()->where('original_name', 'his.pdf')->value('id');
        $this->put("/content/{$item->id}", [...$data, 'audiences' => [$id => 'someone']])->assertSessionHasErrors("audiences.{$id}");
        $this->put("/content/{$item->id}", [...$data, 'body_female' => 'اكتبي', 'audiences' => [$id => '']])->assertSessionHasNoErrors();
        $this->assertNull($item->attachments()->find($id)->audience);
        $this->put("/content/{$item->id}", [...$data, 'two_versions' => '0', 'body' => 'نص', 'body_female' => 'اكتبي'])->assertSessionHasNoErrors();
        $this->assertNull($item->fresh()->body_female);
        $this->assertSame(0, $item->attachments()->whereNotNull('audience')->count());
    }

    public function test_versions_wait_for_the_database_update(): void
    {
        (require database_path('migrations/2026_12_30_030001_add_versions_for_men_and_women.php'))->down();
        $this->signIn(Role::CONTENT_MANAGER);
        $this->get('/content/create')->assertInertia(fn (Page $page) => $page->where('canSplit', false)->where('auth.user.can_set_gender', false));
        $this->post('/content', [
            ...$this->curriculum->only(['academic_year_id', 'educational_stage_id', 'grade_id', 'semester_id', 'subject_id']),
            'content_type_id' => ContentType::value('id'), 'title' => 'قبل التحديث', 'body' => 'نص', 'two_versions' => '0', 'status' => 'published',
        ])->assertSessionHasNoErrors();
        $this->signIn(Role::TEACHER);
        $this->get("/library?curriculum_id={$this->curriculum->id}")->assertOk();
        $this->put('/profile/gender', ['gender' => 'female'])->assertSessionHasNoErrors();
        $this->get('/library/content/'.ContentItem::where('title', 'قبل التحديث')->value('id'))->assertOk();
    }

    public function test_a_teacher_says_once_whether_a_man_or_a_woman(): void
    {
        $teacher = $this->signIn(Role::TEACHER)->fresh();
        $this->actingAs($teacher)->get('/profile')->assertInertia(fn (Page $page) => $page->where('auth.user.gender', null)->where('auth.user.can_set_gender', true));
        $this->put('/profile/gender', ['gender' => 'other'])->assertSessionHasErrors('gender');
        $this->put('/profile/gender', ['gender' => 'female'])->assertSessionHasNoErrors();
        $this->assertSame('female', $teacher->fresh()->gender);
    }
}
