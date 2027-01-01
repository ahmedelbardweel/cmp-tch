<?php

namespace Tests\Feature;

use App\Models\PaymentGateway;
use App\Models\Role;
use App\Models\StoreOrder;
use App\Models\StoreProduct;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PaymentSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Notification::fake();
        Mail::fake();
        Http::preventStrayRequests();
    }

    private function teacher(): User
    {
        return User::factory()->create([
            'role_id' => Role::where('slug', Role::TEACHER)->value('id'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    private function configurePaylink(): void
    {
        PaymentGateway::where('code', 'paylink')->firstOrFail()
            ->update(['mode' => 'live', 'is_active' => true, 'config' => ['api_id' => 'id', 'secret_key' => 'key']]);
    }

    private function product(): StoreProduct
    {
        return StoreProduct::create([
            'slug' => 'p1', 'title_ar' => 'منتج', 'title_en' => 'Product', 'price' => 100, 'currency' => 'SAR',
            'file_source' => 'external', 'file_url' => 'https://example.test/file', 'max_downloads' => 3, 'is_active' => true,
        ]);
    }

    private function order(?string $reference = 'TXN-OURS'): StoreOrder
    {
        return StoreOrder::create([
            'order_number' => 'STR-1', 'product_id' => $this->product()->id, 'buyer_name' => 'Buyer',
            'buyer_email' => 'buyer@example.test', 'buyer_phone' => '0500000000', 'subtotal' => 100,
            'discount_amount' => 0, 'total' => 100, 'currency' => 'SAR', 'status' => StoreOrder::STATUS_PENDING,
            'gateway_code' => 'paylink', 'gateway_reference' => $reference, 'download_token' => 'token-1',
            'download_count' => 0, 'max_downloads' => 3,
        ]);
    }

    /** @param array<string, mixed> $invoice */
    private function fakePaylink(array $invoice, int $status = 200): void
    {
        Http::fake([
            '*/api/auth' => Http::response(['id_token' => 'jwt']),
            '*/api/getInvoice/*' => Http::response($invoice, $status),
        ]);
    }

    public function test_teacher_cannot_activate_a_plan_without_paying(): void
    {
        $teacher = $this->teacher();
        $plan = SubscriptionPlan::firstOrFail();

        $this->actingAs($teacher)->withHeaders(['X-Device-ID' => 'pay-sec-001'])
            ->post('/subscriptions/subscribe', ['plan_id' => $plan->id])
            ->assertForbidden();

        $this->assertSame(0, Subscription::count());
    }

    public function test_store_callback_checks_our_own_invoice_and_ignores_the_requested_one(): void
    {
        $this->configurePaylink();
        $order = $this->order();
        $this->fakePaylink(['orderStatus' => 'Pending']);

        $this->get('/store/orders/token-1/callback?transactionNo=SOMEONE-ELSES-PAID-INVOICE');

        $this->assertNotSame(StoreOrder::STATUS_PAID, $order->fresh()->status);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/api/getInvoice/TXN-OURS'));
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'SOMEONE-ELSES'));
    }

    public function test_the_buyer_sees_the_size_of_the_file_only_after_paying(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        \Illuminate\Support\Facades\Storage::disk('local')->put('store-products/a.pdf', str_repeat('x', 4096));
        $order = $this->order();
        $order->product->forceFill(['file_source' => 'upload', 'file_disk' => 'local', 'file_path' => 'store-products/a.pdf'])->save();

        $this->get('/store/orders/token-1')->assertInertia(fn ($page) => $page->where('fileSizes', []));
        $order->update(['status' => StoreOrder::STATUS_PAID]);
        $this->get('/store/orders/token-1')->assertInertia(fn ($page) => $page->where('fileSizes', [4096])->missing('order.product.file_path'));
    }

    public function test_store_callback_rejects_wrong_amount_or_order_number(): void
    {
        $this->configurePaylink();
        $order = $this->order();
        Http::fake([
            '*/api/auth' => Http::response(['id_token' => 'jwt']),
            '*/api/getInvoice/*' => Http::sequence()
                ->push(['orderStatus' => 'Paid', 'amount' => 1])
                ->push(['orderStatus' => 'Paid', 'amount' => 100, 'gatewayOrderRequest' => ['orderNumber' => 'STR-OTHER']]),
        ]);

        $this->get('/store/orders/token-1/callback');
        $this->assertNotSame(StoreOrder::STATUS_PAID, $order->fresh()->status);

        $this->get('/store/orders/token-1/callback');
        $this->assertNotSame(StoreOrder::STATUS_PAID, $order->fresh()->status);
    }

    public function test_store_callback_completes_a_genuine_payment_once(): void
    {
        $this->configurePaylink();
        $order = $this->order();
        $this->fakePaylink(['orderStatus' => 'Paid', 'amount' => 100, 'gatewayOrderRequest' => ['orderNumber' => 'STR-1']]);

        $this->get('/store/orders/token-1/callback');
        $this->get('/store/orders/token-1/callback');

        $this->assertSame(StoreOrder::STATUS_PAID, $order->fresh()->status);
        $this->assertSame(1, $order->product->fresh()->sales_count);
    }

    public function test_unreachable_paylink_leaves_the_order_pending(): void
    {
        $this->configurePaylink();
        $order = $this->order();
        $this->fakePaylink([], 500);

        $this->get('/store/orders/token-1/callback');

        $this->assertSame(StoreOrder::STATUS_PENDING, $order->fresh()->status);
    }

    public function test_payment_simulator_is_closed_in_production(): void
    {
        $order = $this->order(null);
        $this->app['env'] = 'production';

        $this->get('/store/orders/token-1/callback?status=paid')->assertNotFound();
        $this->assertSame(StoreOrder::STATUS_PENDING, $order->fresh()->status);

        $teacher = $this->teacher();
        $this->actingAs($teacher)->withHeaders(['X-Device-ID' => 'pay-sec-002'])
            ->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class)
            ->post('/subscriptions/checkout', ['plan_id' => SubscriptionPlan::firstOrFail()->id, 'gateway_code' => 'paylink'])
            ->assertSessionHas('error');
        $this->assertSame(0, Transaction::count());
    }

    public function test_subscription_callback_verifies_our_own_invoice(): void
    {
        $this->configurePaylink();
        $teacher = $this->teacher();
        $plan = SubscriptionPlan::firstOrFail();
        Http::fake([
            '*/api/auth' => Http::response(['id_token' => 'jwt']),
            '*/api/addInvoice' => Http::response(['url' => 'https://paylink.test/pay', 'transactionNo' => 'TXN-SUB']),
            '*/api/getInvoice/TXN-SUB' => Http::sequence()
                ->push(['orderStatus' => 'Pending'])
                ->push(['orderStatus' => 'Paid', 'amount' => (float) $plan->price]),
        ]);
        $client = $this->actingAs($teacher)->withHeaders(['X-Device-ID' => 'pay-sec-003']);

        $client->post('/subscriptions/checkout', ['plan_id' => $plan->id, 'gateway_code' => 'paylink']);
        $reference = Transaction::firstOrFail()->reference;

        $client->get("/checkout/{$reference}/callback?transactionNo=OTHER&status=paid");
        $this->assertNull($teacher->activeSubscription());

        $client->get("/checkout/{$reference}/callback");
        $this->assertNotNull($teacher->activeSubscription());
    }
}
