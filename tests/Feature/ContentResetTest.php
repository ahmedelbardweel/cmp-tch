<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\ContentAttachment;
use App\Models\ContentItem;
use App\Models\ContentType;
use App\Models\Coupon;
use App\Models\CourseLesson;
use App\Models\NewsPost;
use App\Models\PaymentGateway;
use App\Models\Role;
use App\Models\StoreOrder;
use App\Models\StoreProduct;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserDevice;
use App\Services\PrivateFileStorage;
use Database\Seeders\ComputerTeacherSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class ContentResetTest extends TestCase
{
    use RefreshDatabase;

    private const KEPT = ['users', 'roles', 'permissions', 'role_permission', 'user_permission', 'user_devices', 'passkeys', 'api_tokens', 'payment_gateways', 'landing_settings', 'migrations'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(ComputerTeacherSeeder::class);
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
        // Every request writes its own session and time on the device
        return collect(self::KEPT)->mapWithKeys(fn ($t) => [$t => DB::table($t)->get()
            ->map(fn ($row) => collect($row)->except($t === 'user_devices' ? ['session_id', 'last_active_at', 'last_used_at', 'last_seen_at', 'updated_at'] : [])->all())->toJson()])->all();
    }

    public function test_only_an_admin_can_open_or_run_it(): void
    {
        foreach ([Role::TEACHER, Role::CONTENT_MANAGER] as $role) {
            $this->signIn($role);
            $this->get('/system/reset')->assertForbidden();
            $this->get('/system/reset/backup')->assertForbidden();
            $this->post('/system/reset', ['word' => 'احذف'])->assertForbidden();
        }
        $this->assertSame(68, ContentItem::count());
    }

    public function test_it_empties_the_site_once_and_keeps_accounts_and_sales(): void
    {
        [$teacher, $plan, $subscription, $product] = $this->oldData();
        $this->signIn(Role::ADMIN);
        $this->get('/system/reset')->assertInertia(fn (Page $p) => $p->component('System/Reset')->where('done', false)->where('counts.files', 136)->where('counts.news', 4)->where('counts.sales', 3));

        $this->post('/system/reset', ['word' => 'نعم'])->assertSessionHasErrors('word');
        $this->assertTrue(NewsPost::where('slug', 'old')->exists());

        $kept = $this->kept();
        DB::enableQueryLog();
        $this->post('/system/reset', ['word' => 'احذف'])->assertSessionHas('success');
        $this->assertLessThan(1100, count(DB::getQueryLog()));
        DB::disableQueryLog();

        $this->assertSame($kept, $this->kept());
        $this->assertFalse(Subject::where('code', 'MATH')->exists());
        $this->assertFalse(NewsPost::where('slug', 'old')->exists());
        $this->assertSame([7, 68, 3], [Subject::count(), ContentItem::count(), NewsPost::count()]);

        // Sales stay, and a product that was bought is hidden but still there
        $this->assertSame('active', $subscription->fresh()->status);
        $this->assertTrue(Coupon::exists());
        $this->assertSame([1, false], [StoreOrder::count(), $product->fresh()->is_active]);
        $this->assertSame(3, StoreProduct::count());
        $this->get('/store/orders/token-1/download')->assertOk()->assertDownload();

        // The plan still opens the same kind of file, and forgets a subject that is gone
        $plan->refresh();
        $this->assertSame([ContentType::where('slug', 'exam')->value('id')], $plan->allowed_content_type_ids);
        $this->assertNull($plan->allowed_subject_ids);

        $this->assertSame(1, ActivityLog::where('action', 'content.reset')->count());
        $this->post('/system/reset', ['word' => 'احذف'])->assertSessionHas('error');
        $this->get('/system/reset')->assertInertia(fn (Page $p) => $p->where('done', true));
        $this->get('/system/update')->assertInertia(fn (Page $p) => $p->where('canReset', false));
    }

    public function test_sales_are_deleted_only_when_asked(): void
    {
        $this->oldData();
        $this->signIn(Role::ADMIN);
        $this->post('/system/reset', ['word' => 'احذف', 'with_sales' => true])->assertSessionHas('success');

        foreach (['subscriptions', 'store_orders', 'invoices', 'transactions', 'coupons'] as $table) {
            $this->assertSame(0, DB::table($table)->count(), $table);
        }
        $this->assertSame(3, SubscriptionPlan::count());
        $this->assertSame(0, StoreProduct::where('is_active', true)->count());
    }

    public function test_a_failure_brings_everything_back(): void
    {
        $this->oldData();
        $this->signIn(Role::ADMIN);
        $before = [ContentItem::pluck('id')->all(), Subject::pluck('id')->all(), Subscription::count()];
        NewsPost::creating(fn () => throw new \RuntimeException('stop'));

        $this->post('/system/reset', ['word' => 'احذف', 'with_sales' => true])->assertSessionHas('error');
        NewsPost::flushEventListeners();

        $this->assertSame($before, [ContentItem::pluck('id')->all(), Subject::pluck('id')->all(), Subscription::count()]);
        $this->assertFalse(ActivityLog::where('action', 'content.reset')->exists());
    }

    public function test_backup_holds_the_deleted_rows_and_no_accounts(): void
    {
        $this->oldData();
        $this->signIn(Role::ADMIN);
        $data = json_decode(gzdecode($this->get('/system/reset/backup')->assertOk()->getContent()), true);

        $this->assertCount(68, $data['tables']['content_items']);
        $this->assertCount(1, $data['tables']['store_orders']);
        $this->assertArrayNotHasKey('users', $data['tables']);
        $this->assertArrayNotHasKey('payment_gateways', $data['tables']);
    }

    public function test_every_example_file_exists_and_cannot_be_deleted_from_the_site(): void
    {
        $files = app(PrivateFileStorage::class);
        $paths = [...ContentAttachment::pluck('file_path'), ...CourseLesson::whereNotNull('attachment_path')->pluck('attachment_path')];
        $this->assertCount(73, $paths);
        foreach ($paths as $path) {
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
