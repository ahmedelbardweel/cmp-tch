<?php

namespace Tests\Feature;

use App\Models\ContentAttachment;
use App\Models\ContentItem;
use App\Models\ContentType;
use App\Models\Curriculum;
use App\Models\Invoice;
use App\Models\Role;
use App\Models\User;
use App\Models\UserDevice;
use App\Services\R2StorageService;
use Database\Seeders\EducationalSystemSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;
use ZipArchive;

class AdminPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, EducationalSystemSeeder::class]);
        $this->admin = $this->user(Role::ADMIN);
        $this->actingAs($this->admin)->withHeaders(['X-Device-ID' => 'admin-device']);
    }

    private function user(string $role, array $with = []): User
    {
        return User::factory()->create(['role_id' => Role::where('slug', $role)->value('id'), 'is_active' => true, 'email_verified_at' => now(), ...$with]);
    }

    private function invoice(string $number, string $when, string $status = 'paid', string $name = 'أحمد & <سارة>'): Invoice
    {
        $invoice = Invoice::create([
            'invoice_number' => $number, 'user_id' => $this->user('teacher', ['name' => $name])->id, 'subtotal' => 100, 'discount_amount' => 0,
            'tax_rate' => 15, 'tax_amount' => 15, 'total' => 115, 'currency' => 'SAR', 'status' => $status,
        ]);
        $invoice->forceFill(['created_at' => $when])->save();

        return $invoice;
    }

    public function test_invoices_follow_the_chosen_days_of_saudi_arabia(): void
    {
        // Half past ten at night in UTC is already the next day in Riyadh
        $this->invoice('INV-A', '2026-10-31 22:30:00');
        $this->invoice('INV-B', '2026-11-30 20:59:00');
        $this->invoice('INV-C', '2026-11-30 21:30:00');
        $this->invoice('INV-D', '2026-11-10 10:00:00', 'pending');

        $this->get('/finance?from=2026-11-01&to=2026-11-30')->assertInertia(fn (Page $page) => $page
            ->where('invoices.total', 3)->where('period.count', 2)->where('period.total', 230)->where('filters.from', '2026-11-01'));
        // The other way round means the same days, and a day that does not exist is ignored
        $this->get('/finance?from=2026-11-30&to=2026-11-01')->assertInertia(fn (Page $page) => $page->where('invoices.total', 3));
        $this->get('/finance?from=2026-02-31')->assertInertia(fn (Page $page) => $page->where('invoices.total', 4)->where('period', null));

        $file = $this->get('/finance/export?from=2026-11-01&to=2026-11-30&status=paid')->assertOk()->assertDownload('invoices-2026-11-01-to-2026-11-30.xlsx');
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($file->baseResponse->getFile()->getPathname()));
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        foreach (['[Content_Types].xml', 'xl/workbook.xml', 'xl/styles.xml', 'xl/worksheets/sheet1.xml'] as $part) {
            $this->assertNotFalse(simplexml_load_string($zip->getFromName($part)), $part);
        }
        $zip->close();
        $this->assertStringContainsString('INV-A', $sheet);
        $this->assertStringContainsString('INV-B', $sheet);
        $this->assertStringNotContainsString('INV-C', $sheet);
        $this->assertStringNotContainsString('INV-D', $sheet);
        $this->assertStringContainsString('أحمد &amp; &lt;سارة&gt;', $sheet);
        $this->assertStringContainsString('<v>115.00</v>', $sheet);

        $this->actingAs($this->user('teacher'))->get('/finance/export')->assertForbidden();
    }

    public function test_all_files_show_their_grade_and_open_in_the_browser(): void
    {
        $subject = Curriculum::firstOrFail();
        $item = ContentItem::create([
            ...$subject->only(['academic_year_id', 'educational_stage_id', 'grade_id', 'academic_track_id', 'semester_id', 'subject_id']),
            'content_type_id' => ContentType::value('id'), 'title' => 'مقدمة بايثون', 'status' => 'published',
        ]);
        $add = fn (string $ext) => ContentAttachment::create([
            'content_item_id' => $item->id, 'original_name' => "file.{$ext}", 'file_path' => 'sample:'.($ext === 'pdf' ? 'python-intro-quiz.pdf' : 'python-intro-plan.docx'),
            'extension' => $ext, 'mime_type' => 'application/octet-stream', 'file_size' => 10,
        ]);
        $pdf = $add('pdf');
        $add('docx');

        $this->get("/content/attachments?grade={$subject->grade_id}")->assertInertia(fn (Page $page) => $page
            ->where('attachments.total', 2)->where('attachments.data.0.content_item.grade.id', $subject->grade_id)
            ->has('grades', 1)->where('viewable', ['pdf', 'png', 'jpg', 'jpeg']));
        $this->get('/content/attachments?grade=999999')->assertInertia(fn (Page $page) => $page->where('attachments.total', 0));

        $open = $this->get("/content/attachments/{$pdf->id}/file")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringNotContainsString('attachment', (string) $open->headers->get('Content-Disposition'));
        $this->assertStringContainsString('attachment', $this->get("/content/attachments/{$pdf->id}/file?download=1")->headers->get('Content-Disposition'));
    }

    public function test_a_stored_pdf_is_asked_for_as_a_page_to_show(): void
    {
        config(['filesystems.disks.s3' => ['key' => 'k', 'secret' => 's', 'bucket' => 'b', 'region' => 'auto', 'endpoint' => 'https://files.test']]);
        $url = app(R2StorageService::class)->presignedStreamUrl('content-attachments/a.pdf', 600, 'application/pdf');
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        $this->assertSame(['inline', 'application/pdf'], [$query['response-content-disposition'], $query['response-content-type']]);
        // A signature covers the query in alphabetical order
        $keys = array_keys(array_diff_key($query, ['X-Amz-Signature' => 1]));
        $sorted = $keys;
        sort($sorted);
        $this->assertSame($sorted, $keys);
    }

    public function test_users_and_devices_are_searched_and_show_what_waits(): void
    {
        $teacher = $this->user('teacher', ['name' => 'سارة العتيبي', 'phone' => '0501112223']);
        UserDevice::create(['user_id' => $teacher->id, 'device_uuid' => 'x-1', 'device_name' => 'Chrome', 'status' => 'pending']);

        $this->get('/users?search=0501112223')->assertInertia(fn (Page $page) => $page->where('users.total', 1)->where('pendingDevices', 1));
        $this->get('/devices?search='.urlencode($teacher->email))->assertInertia(fn (Page $page) => $page->where('users.total', 1)->where('pendingDevices', 1));
        $this->get('/notifications-management')->assertInertia(fn (Page $page) => $page
            ->where('everyone', User::where('is_active', true)->count())
            ->where('roles', fn ($roles) => collect($roles)->firstWhere('slug', 'teacher')['people'] === User::where('is_active', true)->where('role_id', $teacher->role_id)->count()));
    }

    public function test_forms_save_with_arabic_only(): void
    {
        $this->post('/subscriptions/plans', ['name_ar' => 'باقة المهارات الرقمية', 'price' => 99, 'duration_days' => 30, 'max_devices' => 2])->assertSessionHasNoErrors();
        $plan = \App\Models\SubscriptionPlan::where('name_ar', 'باقة المهارات الرقمية')->firstOrFail();
        $this->assertSame($plan->name_ar, $plan->name_en);
        $this->assertMatchesRegularExpression('/^[a-z0-9]+(-[a-z0-9]+)+$/', $plan->slug);

        $this->put('/landing-management', [
            'hero_title_ar' => 'كل ما يحتاجه معلم الحاسب',
            'show_about' => true, 'show_features' => false, 'show_pricing' => true, 'show_faq' => true, 'show_cta' => false, 'show_contact' => true,
            'about_points' => [['title_ar' => 'ملفات جاهزة', 'title_en' => '', 'desc_ar' => 'أوراق عمل بايثون', 'desc_en' => '']],
            'faqs' => [['q_ar' => 'هل توجد ملفات مجانية؟', 'q_en' => '', 'a_ar' => 'نعم', 'a_en' => '']],
        ])->assertSessionHasNoErrors();
        $this->assertSame('كل ما يحتاجه معلم الحاسب', \App\Models\LandingSetting::current()->hero_title_ar);
        $this->get('/')->assertOk();

        $this->post('/store-management/categories', ['name_ar' => 'عروض تقديمية'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('store_categories', ['name_ar' => 'عروض تقديمية']);
    }
}
