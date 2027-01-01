<?php

namespace Tests\Feature;

use App\Models\ContentItem;
use App\Models\ContentType;
use App\Models\Curriculum;
use App\Models\LandingSetting;
use App\Models\ProblemReport;
use App\Models\Role;
use App\Models\User;
use App\Services\MailOutbox;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class ProblemReportTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->teacher = User::factory()->create(['name' => 'سارة', 'role_id' => Role::where('slug', Role::TEACHER)->value('id'), 'is_active' => true, 'email_verified_at' => now()]);
        $this->admin = User::where('email', 'admin@cmptch.sa')->firstOrFail();
    }

    private function as(User $user): static
    {
        return $this->actingAs($user)->withHeaders(['X-Device-ID' => "report-{$user->id}"]);
    }

    private function published(): ContentItem
    {
        return ContentItem::create([
            ...Curriculum::firstOrFail()->only(['academic_year_id', 'educational_stage_id', 'grade_id', 'academic_track_id', 'semester_id', 'subject_id']),
            'content_type_id' => ContentType::value('id'),
            'title' => 'تحضير: مكونات جهاز الحاسب',
            'status' => ContentItem::STATUS_PUBLISHED,
            'published_at' => now(),
            'created_by' => $this->admin->id,
        ]);
    }

    public function test_a_report_is_kept_with_its_place_and_mailed_to_the_admin_and_the_support(): void
    {
        LandingSetting::current()->update(['contact_email' => 'help@example.test']);
        $item = $this->published();
        $this->as($this->teacher)->get('/library')->assertInertia(fn (Page $page) => $page->where('canReport', true));
        DB::table('jobs')->delete();

        $this->post('/problem-reports', ['kind' => 'file', 'id' => $item->id, 'reason' => 'mistake', 'message' => 'السؤال الثالث بلا إجابة'])
            ->assertRedirect()->assertSessionHas('success');

        $report = ProblemReport::sole();
        $this->assertSame([$this->teacher->id, "/library/content/{$item->id}", 'new'], [$report->user_id, $report->path, $report->status]);
        $this->assertStringEndsWith('تحضير: مكونات جهاز الحاسب', $report->place);
        $this->get($report->path)->assertOk();

        // One message for every admin and one for the support address, with the link to the place
        config(['mail.default' => 'array']);
        app(MailOutbox::class)->run();
        $sent = Mail::mailer('array')->getSymfonyTransport()->messages();
        $to = $sent->map(fn ($m) => $m->getEnvelope()->getRecipients()[0]->getAddress())->all();
        $this->assertContains('admin@cmptch.sa', $to);
        $this->assertContains('help@example.test', $to);
        $this->assertSame(count($to), count(array_unique($to)));
        foreach ($sent as $message) {
            $html = $message->getOriginalMessage()->getHtmlBody();
            $this->assertStringContainsString(url($report->path), $html);
            $this->assertStringContainsString('السؤال الثالث بلا إجابة', $html);
            $this->assertStringContainsString('سارة', $html);
        }
    }

    public function test_every_kind_of_card_leads_to_its_place_and_what_is_hidden_cannot_be_reported(): void
    {
        $item = $this->published();
        $curriculum = Curriculum::firstOrFail();
        $this->as($this->teacher);

        $this->post('/problem-reports', ['kind' => 'service', 'id' => $item->content_type_id, 'curriculum_id' => $curriculum->id, 'reason' => 'missing'])->assertRedirect();
        $this->post('/problem-reports', ['kind' => 'subject', 'id' => $curriculum->id, 'reason' => 'broken'])->assertRedirect();
        $this->assertSame(
            ["/content?curriculum_id={$curriculum->id}&type={$item->contentType->slug}", "/content?curriculum_id={$curriculum->id}"],
            ProblemReport::orderBy('id')->pluck('path')->all(),
        );

        $item->update(['status' => ContentItem::STATUS_DRAFT]);
        $this->post('/problem-reports', ['kind' => 'file', 'id' => $item->id, 'reason' => 'broken'])->assertNotFound();
        $this->post('/problem-reports', ['kind' => 'page', 'id' => 1, 'reason' => 'broken'])->assertSessionHasErrors('kind');
        $this->post('/problem-reports', ['kind' => 'subject', 'id' => $curriculum->id, 'reason' => 'other'])->assertSessionHasErrors('message');
        $this->assertSame(2, ProblemReport::count());
    }

    public function test_the_admin_sees_solves_and_deletes_reports_and_nobody_else_does(): void
    {
        $report = ProblemReport::create(['user_id' => $this->teacher->id, 'kind' => 'subject', 'target_id' => 1, 'place' => 'أ ← ب', 'path' => '/content', 'reason' => 'other', 'message' => 'نص', 'status' => 'new']);

        $this->as($this->teacher)->get('/problem-reports')->assertForbidden();
        $this->patch("/problem-reports/{$report->id}", ['status' => 'solved'])->assertForbidden();
        $this->delete("/problem-reports/{$report->id}")->assertForbidden();

        $this->as($this->admin)->get('/problem-reports?status=new')->assertOk()->assertInertia(fn (Page $page) => $page
            ->component('Site/ProblemReports')->has('reports.data', 1)->where('reports.data.0.user.name', 'سارة')->where('counts', ['all' => 1, 'new' => 1, 'solved' => 0]));
        $this->patch("/problem-reports/{$report->id}", ['status' => 'solved'])->assertRedirect();
        $this->get('/problem-reports?status=new')->assertInertia(fn (Page $page) => $page->has('reports.data', 0)->where('counts.solved', 1));
        $this->delete("/problem-reports/{$report->id}")->assertRedirect();
        $this->assertSame(0, ProblemReport::count());
    }

    public function test_a_visitor_cannot_report_and_nothing_breaks_before_the_database_update(): void
    {
        $this->post('/problem-reports', ['kind' => 'subject', 'id' => 1, 'reason' => 'broken'])->assertRedirect('/login');

        Schema::drop('problem_reports');
        $this->as($this->teacher)->get('/library')->assertOk()->assertInertia(fn (Page $page) => $page->where('canReport', false));
        $this->post('/problem-reports', ['kind' => 'subject', 'id' => 1, 'reason' => 'broken'])->assertNotFound();
        $this->as($this->admin)->get('/problem-reports')->assertRedirect('/dashboard');
        $this->admin->forceFill(['tours_seen' => ['setup']])->save();
        $this->as($this->admin->fresh())->get('/dashboard')->assertOk()->assertInertia(fn (Page $page) => $page->where('stats.new_reports', null));
    }
}
