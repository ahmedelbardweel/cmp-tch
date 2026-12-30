<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\ContentAttachment;
use App\Models\ContentItem;
use App\Models\ContentType;
use App\Models\CourseLesson;
use App\Models\NewsPost;
use App\Models\PaymentGateway;
use App\Models\ProfessionalCourse;
use App\Models\Role;
use App\Models\StoreOrder;
use App\Models\StoreProduct;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserDevice;
use App\Services\ContentReset;
use App\Services\FreeContent;
use App\Services\PrivateFileStorage;
use Database\Seeders\FinanceSeeder;
use Database\Seeders\FullSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class ContentResetTest extends TestCase
{
    use RefreshDatabase;

    private const KEPT = ['roles', 'permissions', 'role_permission', 'payment_gateways', 'google_sign_ins', 'migrations'];

    /** Tables that hold no data of the site */
    private const SYSTEM = ['cache', 'cache_locks', 'sqlite_sequence'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, FinanceSeeder::class, FullSeeder::class]);
    }

    private function signIn(string $role): User
    {
        $user = User::factory()->create(['role_id' => Role::where('slug', $role)->value('id'), 'is_active' => true, 'email_verified_at' => now()]);
        $this->actingAs($user)->withHeaders(['X-Device-ID' => "device-{$user->id}"]);

        return $user;
    }

    /** What an older site holds: another subject, a paying teacher and a store buyer */
    private function oldData(): array
    {
        $teacher = User::factory()->create(['role_id' => Role::where('slug', Role::TEACHER)->value('id')]);
        $maths = Subject::create(['name_ar' => 'الرياضيات', 'code' => 'MATH', 'sort_order' => 90]);
        ContentItem::query()->limit(1)->update(['subject_id' => $maths->id]);
        NewsPost::create(['slug' => 'old', 'title_ar' => 'خبر قديم', 'body_ar' => 'نص', 'is_published' => true, 'published_at' => now()]);

        $plan = SubscriptionPlan::firstOrFail();
        $plan->update(['allowed_content_type_ids' => [ContentType::where('slug', 'exam')->value('id')], 'allowed_subject_ids' => [$maths->id]]);
        $subscription = Subscription::create(['user_id' => $teacher->id, 'plan_id' => $plan->id, 'status' => 'active', 'original_price' => 49, 'final_price' => 49, 'starts_at' => now(), 'ends_at' => now()->addMonth()]);
        PaymentGateway::query()->update(['updated_at' => '2020-01-01 00:00:00']);

        $product = StoreProduct::where('slug', 'python-pack')->firstOrFail();
        $product->update(['is_active' => true]);
        StoreOrder::forceCreate([
            'order_number' => 'T-1', 'download_token' => 'token-1', 'product_id' => $product->id, 'buyer_name' => 'مشترٍ',
            'buyer_email' => 'buyer@example.com', 'buyer_phone' => '0500000000', 'subtotal' => 39, 'total' => 39, 'status' => 'paid', 'paid_at' => now(),
        ]);

        return [$teacher, $plan, $subscription, $product];
    }

    /** @return array<string, string> */
    private function kept(): array
    {
        return collect(self::KEPT)->mapWithKeys(fn ($t) => [$t => DB::table($t)->get()
            ->map(fn ($row) => (array) $row)->toJson()])->all();
    }

    public function test_only_an_admin_can_open_or_run_it(): void
    {
        foreach ([Role::TEACHER, Role::CONTENT_MANAGER] as $role) {
            $this->signIn($role);
            $this->get('/system/reset')->assertForbidden();
            $this->get('/system/reset/backup')->assertForbidden();
            $this->post('/system/reset', ['word' => 'احذف'])->assertForbidden();
        }
        $this->assertGreaterThan(500, ContentItem::count());
    }

    public function test_it_empties_the_whole_site_and_keeps_admins(): void
    {
        [$teacher] = $this->oldData();
        $other = User::factory()->create(['role_id' => Role::where('slug', Role::ADMIN)->value('id')]);
        $admin = $this->signIn(Role::ADMIN);
        UserDevice::forceCreate(['user_id' => $teacher->id, 'device_uuid' => 'old', 'device_name' => 'old', 'status' => 'approved']);
        $people = User::whereNotIn('id', User::whereHas('role', fn ($q) => $q->where('slug', Role::ADMIN))->select('id'))->count();
        $this->get('/system/reset')->assertInertia(fn (Page $p) => $p->component('System/Reset')->where('done', false)->where('counts.accounts', $people)->where('counts.news', 1));

        $this->post('/system/reset', ['word' => 'نعم'])->assertSessionHasErrors('word');
        $this->assertTrue(NewsPost::where('slug', 'old')->exists());

        // Filled with examples by the older version of this page
        ActivityLog::create(['category' => 'settings', 'action' => 'site.wiped', 'description' => 'old']);
        $this->get('/system/reset')->assertInertia(fn (Page $p) => $p->where('done', false));

        $kept = $this->kept();
        DB::enableQueryLog();
        $this->post('/system/reset', ['word' => 'احذف'])->assertSessionHas('success');
        $this->assertLessThan(1100, count(DB::getQueryLog()));
        DB::disableQueryLog();

        $this->assertSame($kept, $this->kept());
        $this->assertEqualsCanonicalizing([User::where('email', 'admin@cmptch.sa')->value('id'), $other->id, $admin->id], User::pluck('id')->all());
        $this->assertSame(0, UserDevice::whereNotIn('user_id', User::select('id'))->count());
        $filled = collect((new \ReflectionClass(ContentReset::class))->getConstant('GROUPS'))->flatten()->filter(fn ($table) => DB::table($table)->exists());
        $this->assertSame(['landing_settings', 'activity_logs'], $filled->values()->all());
        $this->assertSame('كل ما يحتاجه معلم الحاسب طوال العام', DB::table('landing_settings')->value('hero_title_ar'));
        $this->assertSame(['site.emptied'], ActivityLog::pluck('action')->all());
        $this->assertSame([], User::pluck('tours_seen')->filter()->all());

        // Again while it is being tried out, then never once someone has paid online
        NewsPost::create(['slug' => 'trial', 'title_ar' => 'خبر', 'body_ar' => 'نص', 'is_published' => true, 'published_at' => now()]);
        $this->get('/system/reset')->assertInertia(fn (Page $p) => $p->where('done', false)->where('counts.news', 1));
        $this->post('/system/reset', ['word' => 'احذف'])->assertSessionHas('success');
        $this->assertSame(0, NewsPost::count());

        Transaction::forceCreate(['reference' => 'T-1', 'user_id' => $admin->id, 'type' => Transaction::TYPE_PAYMENT, 'status' => Transaction::STATUS_COMPLETED, 'amount' => 49]);
        $this->post('/system/reset', ['word' => 'احذف'])->assertSessionHas('error');
        $this->assertSame(1, Transaction::count());
        $this->get('/system/reset')->assertInertia(fn (Page $p) => $p->where('done', true));
        $this->get('/system/update')->assertInertia(fn (Page $p) => $p->where('canReset', false));
    }

    public function test_it_can_fill_the_site_again_in_the_same_step(): void
    {
        $this->oldData();
        $admin = $this->signIn(Role::ADMIN);
        $this->post('/system/reset', ['word' => 'احذف', 'fill' => true])->assertRedirect('/content')->assertSessionHas('success');

        $this->assertFalse(NewsPost::where('slug', 'old')->exists());
        $this->assertSame(0, Subscription::count());
        $this->assertGreaterThan(500, ContentItem::count());
        $this->assertSame([User::where('email', 'admin@cmptch.sa')->value('id'), $admin->id], User::pluck('id')->all());
        $this->actingAs($admin->fresh())->get('/dashboard')->assertOk();
    }

    public function test_every_page_opens_on_the_empty_site(): void
    {
        $admin = $this->signIn(Role::ADMIN);
        $this->post('/system/reset', ['word' => 'احذف'])->assertSessionHas('success');
        $this->actingAs($admin->fresh())->get('/dashboard')->assertRedirect('/setup');
        $admin->refresh()->markSeen('setup');

        $paths = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($r) => in_array('GET', $r->methods(), true) && in_array('web', $r->gatherMiddleware(), true) && ! str_contains($r->uri(), '{'))
            ->map(fn ($r) => '/'.ltrim($r->uri(), '/'))->unique()->values();
        $this->assertGreaterThan(30, $paths->count());

        $teacher = User::factory()->create(['role_id' => Role::where('slug', Role::TEACHER)->value('id'), 'is_active' => true, 'email_verified_at' => now()]);
        foreach ([null, $admin->fresh(), $teacher->fresh()] as $person) {
            $person ? $this->actingAs($person)->withHeaders(['X-Device-ID' => "empty-{$person->id}"]) : auth()->logout();
            foreach ($paths as $path) {
                $this->assertLessThan(500, $this->get($path)->getStatusCode(), ($person?->role?->slug ?? 'guest')." {$path}");
            }
        }
    }

    public function test_no_table_is_forgotten(): void
    {
        $reset = new \ReflectionClass(ContentReset::class);
        $known = [...array_merge(...array_values($reset->getConstant('GROUPS'))), ...array_keys($reset->getConstant('ACCOUNTS')), ...self::KEPT, ...self::SYSTEM];

        $this->assertSame([], array_values(array_diff(Schema::getTableListing(schemaQualified: false), $known)));
    }

    public function test_the_free_side_follows_the_list_of_services(): void
    {
        $teacher = $this->signIn(Role::TEACHER);
        $free = fn (string $title) => app(FreeContent::class)->isFree(ContentItem::where('title', $title)->firstOrFail());

        // Files marked free, one model only, everything of a service, and nothing
        $this->assertTrue($free('تحضير: وحدات قياس البيانات'));
        $this->assertFalse($free('تحضير: مقدمة في لغة بايثون'));
        $this->assertTrue($free('اختبار وحدة تعلم الأساسيات'));
        $this->assertTrue($free('شهادة شكر: النموذج الأول'));
        $this->assertFalse($free('شهادات شكر: تسعة نماذج'));
        $this->assertTrue($free('دليل البدائل للبرامج'));
        $this->assertFalse($free('سجل متابعة الطلاب'));

        $licence = ProfessionalCourse::where('title_en', 'like', 'Professional Licence%')->firstOrFail();
        $this->assertSame(['كتاب الرخصة المهنية', 'شرح: القيم المهنية والهوية الوطنية', 'أسئلة: القيم المهنية والهوية الوطنية'],
            $licence->lessons()->where('is_free', true)->orderBy('id')->pluck('title_ar')->all());
        $this->assertSame(1, $licence->standards()->where('is_free', true)->count());
        $this->actingAs($teacher)->get('/subscriptions')->assertInertia(fn (Page $p) => $p->has('contentTypes', 57)->where('contentTypes.0.slug', 'preparation')->has('plans', 7));
    }

    public function test_a_failure_brings_everything_back(): void
    {
        $this->oldData();
        $this->signIn(Role::ADMIN);
        $before = [ContentItem::pluck('id')->all(), Subject::pluck('id')->all(), Subscription::count()];
        $stop = true;
        DB::listen(function ($query) use (&$stop) {
            if ($stop && str_starts_with($query->sql, 'delete from "users"')) {
                throw new \RuntimeException('stop');
            }
        });

        $this->post('/system/reset', ['word' => 'احذف'])->assertSessionHas('error');
        $stop = false;

        $this->assertSame($before, [ContentItem::pluck('id')->all(), Subject::pluck('id')->all(), Subscription::count()]);
        $this->assertFalse(ActivityLog::where('action', 'content.reset')->exists());
    }

    public function test_backup_holds_the_deleted_rows_and_no_passwords(): void
    {
        $this->oldData();
        $this->signIn(Role::ADMIN);
        $items = ContentItem::count();
        $data = json_decode(gzdecode($this->get('/system/reset/backup')->assertOk()->getContent()), true);

        $this->assertCount($items, $data['tables']['content_items']);
        $this->assertCount(1, $data['tables']['store_orders']);
        $this->assertCount(User::count(), $data['tables']['users']);
        $this->assertArrayNotHasKey('password', $data['tables']['users'][0]);
        $this->assertArrayNotHasKey('payment_gateways', $data['tables']);
    }

    public function test_every_example_file_exists_and_cannot_be_deleted_from_the_site(): void
    {
        $files = app(PrivateFileStorage::class);
        $paths = [...ContentAttachment::pluck('file_path'), ...CourseLesson::whereNotNull('attachment_path')->pluck('attachment_path')];
        foreach (array_unique($paths) as $path) {
            $this->assertTrue($files->exists($path), $path);
        }
        $files->delete($paths[0]);
        $this->assertTrue($files->exists($paths[0]));
        $this->assertFalse($files->exists('sample:../../.env'));

        foreach (StoreProduct::all() as $product) {
            $this->assertFileExists(resource_path('samples/'.$product->file_path));
        }

        $this->signIn(Role::ADMIN);
        $attachment = ContentAttachment::where('file_path', 'sample:python-lists-quiz.pdf')->firstOrFail();
        $this->get("/content/attachments/{$attachment->id}/file?download=1")->assertOk()->assertDownload();
    }
}
