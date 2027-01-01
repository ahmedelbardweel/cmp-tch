<?php

namespace Tests\Feature;

use App\Models\ContentAttachment;
use App\Models\ContentItem;
use App\Models\ContentType;
use App\Models\CourseLesson;
use App\Models\Curriculum;
use App\Models\PaymentGateway;
use App\Models\ProfessionalCourse;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Transaction;
use App\Models\User;
use App\Services\FinanceService;
use App\Services\PaymentGatewayService;
use App\Services\SubscriptionAccessService;
use App\Services\SubscriptionService;
use Database\Seeders\EducationalSystemSeeder;
use Database\Seeders\FinanceSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

/** Free teacher, subscriber, course buyer and student: who can open what. */
class AccessLevelsTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $admin;

    private Curriculum $first;

    private Curriculum $second;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, EducationalSystemSeeder::class]);
        Storage::fake('local');

        $user = fn (string $role) => User::factory()->create([
            'role_id' => Role::where('slug', $role)->value('id'), 'is_active' => true, 'email_verified_at' => now(),
        ]);
        $this->teacher = $user(Role::TEACHER);
        $this->admin = $user(Role::ADMIN);

        // The same subject in two grades: a plan for one must not open the other
        [$this->first, $this->second] = Curriculum::orderBy('id')->get()
            ->groupBy(fn ($c) => "{$c->semester_id}-{$c->subject_id}")
            ->first(fn ($group) => $group->pluck('grade_id')->unique()->count() > 1)
            ->unique('grade_id')->take(2)->values()->all();
        foreach ([$this->first, $this->second] as $curriculum) {
            $curriculum->units()->delete();
            foreach ([1, 2] as $u) {
                $unit = $curriculum->units()->create(['title_ar' => "وحدة {$u}", 'sort_order' => $u]);
                foreach ([1, 2] as $l) {
                    $unit->lessons()->create(['title_ar' => "درس {$u}.{$l}", 'sort_order' => $l]);
                }
            }
        }
        $this->withHeaders(['X-Device-ID' => 'levels-001']);
    }

    private function file(string $type, Curriculum $curriculum, int $unit = 0, int $lesson = 0, array $extra = []): ContentAttachment
    {
        $unitModel = $curriculum->units()->with('lessons')->get()[$unit];
        $item = ContentItem::create([
            ...$curriculum->only(['academic_year_id', 'educational_stage_id', 'grade_id', 'academic_track_id', 'semester_id', 'subject_id']),
            'curriculum_unit_id' => $unitModel->id,
            'curriculum_lesson_id' => $unitModel->lessons->sortBy('sort_order')->values()[$lesson]->id,
            'content_type_id' => ContentType::where('slug', $type)->value('id'),
            'title' => "{$type} {$unit}.{$lesson}",
            'status' => ContentItem::STATUS_PUBLISHED,
            'published_at' => now(),
            ...$extra,
        ]);
        $path = "content-attachments/{$item->id}.pdf";
        Storage::disk('local')->put($path, '%PDF-1.4');

        return $item->attachments()->create(['original_name' => 'f.pdf', 'file_path' => "local:{$path}", 'extension' => 'pdf', 'mime_type' => 'application/pdf', 'file_size' => 8]);
    }

    private function plan(array $extra = []): SubscriptionPlan
    {
        return SubscriptionPlan::create([
            'slug' => 'p'.uniqid(), 'name_ar' => 'باقة', 'name_en' => 'Plan', 'price' => 50, 'currency' => 'SAR',
            'duration_days' => 30, 'max_devices' => 2, 'is_active' => true, ...$extra,
        ])->refresh();
    }

    private function buy(SubscriptionPlan $plan, array $subjects = []): array
    {
        return app(SubscriptionService::class)->subscribe($this->teacher, $plan, null, $this->admin, Request::create('/'), $subjects);
    }

    private function row(Curriculum $curriculum): array
    {
        return $curriculum->only(['grade_id', 'subject_id', 'academic_track_id']);
    }

    private function opens(ContentAttachment $attachment): bool
    {
        return app(SubscriptionAccessService::class)->checkAttachmentDownload($this->teacher, $attachment->fresh())['allowed'];
    }

    public function test_what_the_older_rules_made_free_stays_free_after_the_update(): void
    {
        // The rules of before: worksheets free in the first lesson, exams in the first unit
        ContentType::where('slug', 'worksheet')->update(['free_scope' => ContentType::FREE_LESSON]);
        ContentType::where('slug', 'exam')->update(['free_scope' => ContentType::FREE_UNIT]);
        $cases = [
            [$this->file('worksheet', $this->first), true],
            [$this->file('worksheet', $this->first, 0, 1), false],
            [$this->file('worksheet', $this->first, 1), false],
            [$this->file('exam', $this->first, 0, 1), true],
            [$this->file('exam', $this->first, 1), false],
            [$this->file('worksheet', $this->first, 1, 1, ['free_access' => true]), true],
            [$this->file('worksheet', $this->first, 0, 0, ['free_access' => false]), false],
        ];
        $migration = require database_path('migrations/2026_12_30_010001_arrange_content_by_service.php');
        $migration->up();
        $migration->up();
        $this->assertSame(['none', 'none'], ContentType::whereIn('slug', ['worksheet', 'exam'])->pluck('free_scope')->all());
        $this->actingAs($this->teacher);
        foreach ($cases as $i => [$attachment, $free]) {
            $response = $this->get("/library/attachments/{$attachment->id}/download");
            $free ? $response->assertOk() : $response->assertRedirect('/subscriptions');
            $this->get("/library/content/{$attachment->content_item_id}")
                ->assertInertia(fn (Page $page) => $page->where('itemAccess.allowed', $free));
        }
        $this->assertDatabaseCount('content_downloads', 0);

        $this->get("/library?curriculum_id={$this->first->id}")->assertInertia(fn (Page $page) => $page
            ->where('files', fn ($files) => collect($files)->where('can_download', true)->pluck('id')->sort()->values()->all()
                === collect($cases)->filter(fn ($c) => $c[1])->map(fn ($c) => $c[0]->content_item_id)->sort()->values()->all()));
    }

    public function test_teacher_subscribes_to_one_subject_and_adds_another_without_losing_the_first(): void
    {
        $a = $this->file('worksheet', $this->first, 1);
        $b = $this->file('worksheet', $this->second, 1);
        $plan = $this->plan(['subjects_limit' => 1]);

        $this->assertFalse($this->buy($plan)['ok']);
        $this->assertFalse($this->buy($plan, [$this->row($this->first), $this->row($this->second)])['ok']);
        $this->assertFalse($this->buy($plan, [['grade_id' => 9999, 'subject_id' => 1]])['ok']);
        $this->assertDatabaseCount('subscriptions', 0);

        $this->assertTrue($this->buy($plan, [$this->row($this->first)])['ok']);
        $this->assertSame([true, false], [$this->opens($a), $this->opens($b)]);

        $this->assertTrue($this->buy($plan, [$this->row($this->second)])['ok']);
        $this->assertSame([true, true], [$this->opens($a), $this->opens($b)]);
        $this->assertSame(2, $this->teacher->activeSubscriptions()->count());

        // A plan limited to one grade refuses a subject of another
        $limited = $this->plan(['subjects_limit' => 1, 'allowed_grade_ids' => [$this->first->grade_id]]);
        $this->assertFalse($this->buy($limited, [$this->row($this->second)])['ok']);
    }

    public function test_renewing_adds_days_after_the_current_end(): void
    {
        $plan = $this->plan();
        $old = $this->buy($plan)['subscription'];
        $this->travel(20)->days();
        $new = $this->buy($plan)['subscription'];

        $this->assertTrue($new->ends_at->equalTo($old->fresh()->ends_at->copy()->addDays(30)));
        $this->assertSame('active', $old->fresh()->status);

        $this->travel(25)->days();
        $this->assertTrue($this->opens($this->file('worksheet', $this->first, 1)));
    }

    public function test_course_is_sold_alone_or_with_a_plan_and_separating_it_keeps_old_buyers(): void
    {
        $license = ProfessionalCourse::create(['title_ar' => 'الرخصة المهنية', 'is_published' => true]);
        $other = ProfessionalCourse::create(['title_ar' => 'دورة أخرى', 'is_published' => true]);
        Storage::disk('local')->put('v.mp4', 'video');
        $lessons = collect([1, 2])->map(fn ($n) => CourseLesson::create([
            'professional_course_id' => $license->id, 'title_ar' => "معيار {$n}", 'video_path' => 'local:v.mp4', 'attachment_path' => 'local:v.mp4',
            'video_url' => "https://youtu.be/secret{$n}", 'sort_order' => $n, 'is_published' => true,
        ]));
        $this->actingAs($this->teacher);

        // No subscription: every door is closed
        $this->get("/courses/{$license->id}")->assertRedirect('/subscriptions');
        $this->get("/courses/lessons/{$lessons[1]->id}/stream")->assertForbidden();
        $this->get("/courses/lessons/{$lessons[1]->id}/attachment")->assertRedirect('/subscriptions');
        $this->post("/courses/lessons/{$lessons[1]->id}/toggle-complete")->assertForbidden();

        // A free first lesson opens without giving away the others
        $lessons[0]->update(['is_free' => true]);
        $this->get("/courses/{$license->id}")->assertOk()->assertDontSee('secret2')
            ->assertInertia(fn (Page $page) => $page->where('isOpen', false)->where('currentLesson.id', $lessons[0]->id)->where('lessons.1.locked', true));
        $this->get("/courses/{$license->id}?lesson={$lessons[1]->id}")->assertRedirect('/subscriptions');
        $this->get("/courses/lessons/{$lessons[0]->id}/stream")->assertOk();

        // Course only: opens that course, not the files and not other courses
        $courseOnly = $this->buy($this->plan(['covers_content' => false, 'allowed_course_ids' => [$license->id]]))['subscription'];
        $this->get("/courses/{$license->id}?lesson={$lessons[1]->id}")->assertOk();
        $this->get("/courses/{$other->id}")->assertRedirect('/subscriptions');
        $this->assertFalse($this->opens($this->file('worksheet', $this->first, 1)));

        app(SubscriptionService::class)->cancel($courseOnly, $this->admin, Request::create('/'));
        $this->get("/courses/{$license->id}?lesson={$lessons[1]->id}")->assertRedirect('/subscriptions');

        // Files plan with the course; the owner separates them later
        $plan = $this->plan();
        $this->buy($plan);
        $plan->update(['includes_courses' => false]);
        $this->get("/courses/{$license->id}?lesson={$lessons[1]->id}")->assertOk();

        $newcomer = User::factory()->create(['role_id' => $this->teacher->role_id, 'is_active' => true, 'email_verified_at' => now()]);
        $this->teacher = $newcomer;
        $this->buy($plan->fresh());
        $this->assertFalse(app(SubscriptionAccessService::class)->courseCheck($newcomer)($license));
    }

    public function test_each_subscription_has_its_own_download_limit(): void
    {
        $plan = $this->plan(['subjects_limit' => 1, 'daily_download_limit' => 1]);
        $this->buy($plan, [$this->row($this->first)]);
        $this->buy($plan, [$this->row($this->second)]);
        $this->actingAs($this->teacher);

        $download = fn (Curriculum $c) => $this->get("/library/attachments/{$this->file('worksheet', $c, 1)->id}/download");
        $download($this->first)->assertOk();
        $download($this->first)->assertRedirect('/subscriptions');
        $download($this->second)->assertOk();
    }

    public function test_students_download_without_an_account_and_only_their_files(): void
    {
        ContentType::where('slug', 'presentation')->update(['for_students' => true]);
        $shown = $this->file('presentation', $this->first);
        $chosen = $this->file('worksheet', $this->first, 1, 0, ['for_students' => true]);
        $hidden = [
            $this->file('exam', $this->first),
            $this->file('presentation', $this->first, 0, 0, ['for_students' => false]),
            $this->file('presentation', $this->first, 0, 0, ['status' => ContentItem::STATUS_DRAFT]),
        ];

        $this->get("/students?curriculum_id={$this->first->id}")->assertOk()->assertInertia(fn (Page $page) => $page
            ->component('Students/Index')->has('files', 2)
            ->where('subjects', fn ($rows) => collect($rows)->firstWhere('id', $this->first->id)['files_count'] === 2));
        foreach ([$shown, $chosen] as $attachment) {
            $this->get("/students/files/{$attachment->id}")->assertOk();
        }
        foreach ($hidden as $attachment) {
            $this->get("/students/files/{$attachment->id}")->assertNotFound();
        }
        $this->assertGuest();
    }

    public function test_every_download_shows_the_size_and_how_often_it_was_downloaded(): void
    {
        $free = $this->file('worksheet', $this->first, 0, 0, ['free_access' => true]);
        $downloads = fn () => (int) $free->fresh()->downloads;

        // Pressing twice is one download, and another day it is a second one
        $this->actingAs($this->teacher)->get("/library/attachments/{$free->id}/download")->assertOk();
        $this->get("/library/attachments/{$free->id}/download")->assertOk();
        $this->assertSame(1, $downloads());
        $this->travel(1)->days();
        $this->get("/library/attachments/{$free->id}/download")->assertOk();
        $this->assertSame(2, $downloads());
        $this->get("/library/content/{$free->content_item_id}")->assertInertia(fn (Page $page) => $page
            ->where('item.attachments.0.file_size', 8)->where('item.attachments.0.downloads', 2));

        // Staff who check the file are not counted, and a refused download is not either
        $locked = $this->file('worksheet', $this->first, 1);
        $this->get("/library/attachments/{$locked->id}/download")->assertRedirect('/subscriptions');
        $this->actingAs($this->admin)->get("/content/attachments/{$free->id}/file?download=1")->assertOk();
        $this->get("/library/attachments/{$free->id}/download");
        $this->assertSame([2, 0], [$downloads(), (int) $locked->fresh()->downloads]);

        // Course files: the size is read from the file itself
        $course = ProfessionalCourse::create(['title_ar' => 'دورة', 'is_published' => true, 'is_free' => true]);
        Storage::disk('local')->put('course-attachments/a.pdf', str_repeat('x', 2048));
        $standard = $course->standards()->create(['title_ar' => 'معيار', 'sort_order' => 1]);
        $file = $standard->items()->create(['kind' => 'file', 'title' => 'ملف', 'file_path' => 'local:course-attachments/a.pdf', 'file_name' => 'a.pdf']);
        $link = $standard->items()->create(['kind' => 'test', 'title' => 'اختبار', 'url' => 'https://example.test/quiz']);
        $lesson = $course->lessons()->create(['title_ar' => 'درس', 'is_published' => true, 'is_free' => true, 'attachment_path' => 'local:course-attachments/a.pdf', 'attachment_name' => 'a.pdf']);

        $this->actingAs($this->teacher);
        $standard->forceFill(['is_free' => true])->save();
        $this->get("/courses/items/{$file->id}")->assertOk();
        $this->get("/courses/items/{$link->id}")->assertRedirect('https://example.test/quiz');
        $this->get("/courses/lessons/{$lesson->id}/attachment")->assertOk();
        $this->get("/courses/{$course->id}")->assertInertia(fn (Page $page) => $page
            ->where('currentLesson.attachment_size', 2048)->where('currentLesson.downloads', 1)
            ->where('standards.0.items', fn ($items) => collect($items)->map(fn ($i) => [$i['size'], $i['downloads']])->all() === [[2048, 1], [null, null]]));
    }

    public function test_downloads_work_before_the_database_is_updated(): void
    {
        $free = $this->file('worksheet', $this->first, 0, 0, ['free_access' => true]);
        $migration = require database_path('migrations/2027_01_02_010001_count_downloads_of_every_file.php');
        $migration->down();

        $this->actingAs($this->teacher)->get("/library/attachments/{$free->id}/download")->assertOk();
        $this->get("/library?curriculum_id={$this->first->id}")->assertOk();
        $this->get("/library/content/{$free->content_item_id}")->assertInertia(fn (Page $page) => $page->where('item.attachments.0.file_size', 8)->missing('item.attachments.0.downloads'));

        // The known downloads are the start of the count
        \App\Models\ContentDownload::create(['user_id' => $this->teacher->id, 'content_attachment_id' => $free->id, 'content_item_id' => $free->content_item_id, 'downloaded_at' => now()]);
        $migration->up();
        $this->assertSame(1, (int) $free->fresh()->downloads);
    }

    public function test_admin_sets_the_plans(): void
    {
        // Free or for subscribers is chosen on each file, so the old page leads to the content
        $this->actingAs($this->admin)->get('/content-access')->assertRedirect('/content');

        $plan = ['name_ar' => 'الرخصة', 'name_en' => 'License', 'price' => 99, 'duration_days' => 90, 'max_devices' => 2, 'covers_content' => false, 'includes_courses' => true, 'subjects_limit' => 3];
        $this->post('/subscriptions/plans', $plan)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('subscription_plans', ['name_ar' => 'الرخصة', 'covers_content' => false, 'subjects_limit' => null]);
        $this->post('/subscriptions/plans', [...$plan, 'includes_courses' => false])->assertSessionHasErrors('covers_content');
        $this->get('/subscriptions')->assertOk();
        $this->get("/users/{$this->teacher->id}")->assertOk();
        $this->get('/users')->assertOk();
    }

    public function test_checkout_keeps_the_chosen_subject_and_a_refund_ends_only_that_subscription(): void
    {
        $this->seed(FinanceSeeder::class);
        $keep = $this->buy($this->plan())['subscription'];
        $plan = $this->plan(['subjects_limit' => 1]);
        PaymentGateway::updateOrCreate(['code' => 'bank_transfer'], ['name_ar' => 'تحويل بنكي', 'name_en' => 'Bank transfer', 'is_active' => true]);

        $this->actingAs($this->teacher);
        $this->post('/subscriptions/checkout', ['plan_id' => $plan->id, 'gateway_code' => 'bank_transfer'])->assertSessionHas('error');
        $this->post('/subscriptions/checkout', ['plan_id' => $plan->id, 'gateway_code' => 'bank_transfer', 'subjects' => [$this->row($this->first)]]);

        $pending = Subscription::where('plan_id', $plan->id)->sole();
        $this->assertSame(['pending', $this->first->grade_id], [$pending->status, $pending->chosen_subjects[0]['grade_id']]);

        $transaction = Transaction::whereHas('invoice', fn ($q) => $q->where('subscription_id', $pending->id))->sole();
        app(PaymentGatewayService::class)->completePayment($transaction, $this->admin, Request::create('/'));
        $this->assertSame(['active', 'active'], [$pending->fresh()->status, $keep->fresh()->status]);

        app(FinanceService::class)->refundTransaction($transaction->fresh(), $this->admin, Request::create('/'));
        $this->assertSame(['cancelled', 'active'], [$pending->fresh()->status, $keep->fresh()->status]);
    }

    public function test_teacher_home_shows_own_subjects_and_the_free_notice_ends_with_a_subscription(): void
    {
        $this->file('presentation', $this->first);
        $this->file('presentation', $this->second);
        $this->teacher->teacherSubjects()->create($this->row($this->first));

        $this->actingAs($this->teacher)->get('/dashboard')->assertInertia(fn (Page $page) => $page
            ->component('TeacherHome')
            ->where('freeAccount', true)
            ->has('subjects', 1)
            ->where('subjects.0.grade_id', $this->first->grade_id));

        $this->teacher->subscriptions()->create([
            'plan_id' => $this->plan()->id, 'status' => 'active',
            'starts_at' => now(), 'ends_at' => now()->addMonth(), 'original_price' => 50, 'final_price' => 50, 'currency' => 'SAR',
        ]);
        $this->get('/dashboard')->assertInertia(fn (Page $page) => $page->where('freeAccount', false)->has('subscriptions', 1));

        $this->actingAs($this->admin)->get('/dashboard')->assertInertia(fn (Page $page) => $page->component('Dashboard')->where('freeAccount', false));
    }

    public function test_admin_pages_show_what_waits_and_every_subject_as_a_card(): void
    {
        $this->file('presentation', $this->first)->contentItem->update(['status' => ContentItem::STATUS_IN_REVIEW]);
        $place = ['academic_year_id' => $this->first->academic_year_id, 'semester_id' => $this->first->semester_id];

        $this->actingAs($this->admin)->get('/dashboard')->assertInertia(fn (Page $page) => $page
            ->component('Dashboard')
            ->where('stats.in_review_content', 1)
            ->where('stats.new_messages', 0)
            ->where('stats.pending_reviews', 0));

        $this->get('/content?'.http_build_query($place))->assertInertia(fn (Page $page) => $page
            ->has('subjectCards', Curriculum::where($place)->count())
            ->has('contentTypes'));
        $this->get('/content?curriculum_id='.$this->first->id)->assertInertia(fn (Page $page) => $page->has('subjectCards', 0));
        $this->get('/content/attachments')->assertInertia(fn (Page $page) => $page
            ->where('attachments.data.0.content_item.content_type.slug', 'presentation'));

        // Teachers never reach these pages
        $this->actingAs($this->teacher)->get('/content/attachments')->assertForbidden();
    }
}
