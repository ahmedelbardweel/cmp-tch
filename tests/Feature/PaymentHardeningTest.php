<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Invoice;
use App\Models\PaymentGateway;
use App\Models\Permission;
use App\Models\Role;
use App\Models\StoreOrder;
use App\Models\StoreProduct;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\FinanceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PaymentHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Notification::fake();
        Mail::fake();
        Http::preventStrayRequests();
        config(['inertia.ssr.enabled' => false]);
    }

    private function person(string $role = Role::TEACHER): User
    {
        return User::factory()->create([
            'role_id' => Role::where('slug', $role)->value('id'), 'is_active' => true, 'email_verified_at' => now(), 'max_devices' => 5,
        ]);
    }

    private function as(User $user): static
    {
        return $this->actingAs($user)->withHeaders(['X-Device-ID' => 'hardening-'.$user->id]);
    }

    private function paylink(string $orderStatus = 'Paid', ?float $amount = null): void
    {
        PaymentGateway::where('code', 'paylink')->firstOrFail()
            ->update(['mode' => 'live', 'is_active' => true, 'config' => ['api_id' => 'id', 'secret_key' => 'key']]);
        Http::fake([
            '*/api/auth' => Http::response(['id_token' => 'jwt']),
            '*/api/addInvoice' => Http::response(['url' => 'https://paylink.test/pay', 'transactionNo' => 'TXN-1']),
            '*/api/getInvoice/*' => Http::response(array_filter(['orderStatus' => $orderStatus, 'amount' => $amount])),
        ]);
    }

    private function startCheckout(User $teacher, array $more = []): TestResponse
    {
        return $this->as($teacher)->post('/subscriptions/checkout', ['plan_id' => SubscriptionPlan::firstOrFail()->id, 'gateway_code' => 'paylink', ...$more]);
    }

    private function coupon(array $more = []): Coupon
    {
        return Coupon::create(['code' => 'FREE100', 'type' => 'percent', 'value' => 100, 'is_active' => true, 'used_count' => 0, ...$more]);
    }

    private function order(array $more = []): StoreOrder
    {
        $product = StoreProduct::firstOrCreate(['slug' => 'hard-1'], [
            'title_ar' => 'منتج', 'title_en' => 'Product', 'price' => 100, 'currency' => 'SAR',
            'file_source' => 'external', 'file_url' => 'https://example.test/file', 'max_downloads' => 3, 'is_active' => true,
        ]);

        return StoreOrder::create([
            'order_number' => 'STR-H', 'product_id' => $product->id, 'buyer_name' => 'Buyer', 'buyer_email' => 'buyer@example.test',
            'buyer_phone' => '0500000000', 'subtotal' => 100, 'discount_amount' => 0, 'total' => 100, 'currency' => 'SAR',
            'status' => StoreOrder::STATUS_PENDING, 'gateway_code' => 'paylink', 'gateway_reference' => 'TXN-H', 'download_token' => 'hard-token',
            'download_count' => 0, 'max_downloads' => 3, 'ip_address' => '10.9.8.7', ...$more,
        ]);
    }

    public function test_a_refunded_payment_cannot_be_used_again(): void
    {
        $this->paylink();
        $teacher = $this->person();
        $this->startCheckout($teacher);
        $payment = Transaction::firstOrFail();
        $this->as($teacher)->get("/checkout/{$payment->reference}/callback");
        $this->assertNotNull($teacher->activeSubscription());

        $this->as(User::where('email', 'admin@cmptch.sa')->firstOrFail())->post("/finance/transactions/{$payment->id}/refund");
        $this->assertNull($teacher->activeSubscription());

        $this->as($teacher)->get("/checkout/{$payment->reference}/callback");
        $this->assertNull($teacher->activeSubscription());
        $this->assertSame(Transaction::STATUS_REFUNDED, $payment->fresh()->status);

        $order = $this->order(['status' => StoreOrder::STATUS_REFUNDED]);
        $this->get('/store/orders/hard-token/callback');
        $this->assertSame(StoreOrder::STATUS_REFUNDED, $order->fresh()->status);
    }

    public function test_a_free_coupon_never_gives_more_than_it_allows(): void
    {
        // Two people opened the page before the last use was taken
        $coupon = $this->coupon(['max_uses' => 1]);
        $teacher = $this->person();
        $service = app(\App\Services\PaymentGatewayService::class);
        $pay = function (User $user) use ($coupon) {
            $plan = SubscriptionPlan::firstOrFail();
            $sub = Subscription::create(['user_id' => $user->id, 'plan_id' => $plan->id, 'coupon_id' => $coupon->id, 'status' => 'pending', 'original_price' => 100, 'discount_amount' => 100, 'final_price' => 0, 'currency' => 'SAR', 'starts_at' => now(), 'ends_at' => now()->addDays(30)]);
            $invoice = Invoice::create(['invoice_number' => 'INV-'.$user->id, 'user_id' => $user->id, 'subscription_id' => $sub->id, 'coupon_id' => $coupon->id, 'subtotal' => 100, 'discount_amount' => 100, 'tax_rate' => 15, 'tax_amount' => 0, 'total' => 0, 'currency' => 'SAR', 'status' => 'pending']);

            return Transaction::create(['reference' => 'PAY-'.$user->id, 'invoice_id' => $invoice->id, 'user_id' => $user->id, 'gateway_code' => 'paylink', 'type' => 'payment', 'status' => 'pending', 'amount' => 0, 'currency' => 'SAR']);
        };
        $other = $this->person();
        [$first, $second] = [$pay($teacher), $pay($other)];
        $service->completePayment($first, $teacher, request(), 'FREE_COUPON');
        $service->completePayment($second, $other, request(), 'FREE_COUPON');

        $this->assertNotNull($teacher->activeSubscription());
        $this->assertNull($other->activeSubscription());
        $this->assertSame(1, $coupon->fresh()->used_count);
    }

    public function test_a_coupon_for_one_plan_does_not_open_the_store(): void
    {
        $this->coupon(['allowed_plan_ids' => [SubscriptionPlan::firstOrFail()->id]]);
        $product = $this->order()->product;

        $this->post("/store/{$product->id}/checkout", ['buyer_name' => 'B', 'buyer_email' => 'b@example.test', 'buyer_phone' => '0500000000', 'coupon_code' => 'FREE100'])
            ->assertSessionHasErrors('coupon_code');
        $this->assertSame(0, StoreOrder::where('status', StoreOrder::STATUS_PAID)->count());
    }

    public function test_the_price_is_fixed_once_the_payment_page_was_opened(): void
    {
        $this->paylink('Pending');
        $teacher = $this->person();
        $this->startCheckout($teacher);
        $payment = Transaction::firstOrFail();
        $this->coupon(['value' => 50]);

        $this->as($teacher)->post("/checkout/{$payment->reference}/coupon", ['coupon_code' => 'FREE100'])->assertSessionHas('error');
        $this->assertEquals($payment->amount, $payment->fresh()->amount);
    }

    public function test_someone_who_paid_and_closed_the_page_gets_the_subscription(): void
    {
        $this->paylink();
        $teacher = $this->person();
        $this->startCheckout($teacher);
        $this->assertNull($teacher->activeSubscription());

        $this->as($teacher)->get('/subscriptions')->assertOk();
        $this->assertNotNull($teacher->activeSubscription());

        // A buyer without an account is found by the scheduled run
        $order = $this->order();
        $this->travel(20)->minutes();
        $this->get('/api/mail/run')->assertOk();
        $this->assertSame(StoreOrder::STATUS_PAID, $order->fresh()->status);
    }

    public function test_a_payment_confirmed_after_a_failed_return_activates(): void
    {
        $this->paylink('Pending');
        $teacher = $this->person();
        $this->startCheckout($teacher);
        $payment = Transaction::firstOrFail();
        $this->as($teacher)->get("/checkout/{$payment->reference}/callback");
        $this->assertSame(Transaction::STATUS_FAILED, $payment->fresh()->status);

        $this->as(User::where('email', 'admin@cmptch.sa')->firstOrFail())->post("/finance/invoices/{$payment->invoice_id}/mark-paid");
        $this->assertNotNull($teacher->activeSubscription());
        $this->assertNull($teacher->activeSubscription()->cancelled_at);
    }

    public function test_the_secret_key_never_leaves_the_server(): void
    {
        $gateway = PaymentGateway::where('code', 'paylink')->firstOrFail();
        $admin = User::where('email', 'admin@cmptch.sa')->firstOrFail();
        $this->as($admin)->put("/payment-gateways/{$gateway->id}", ['mode' => 'live', 'is_active' => true, 'config' => ['api_id' => 'APP-1', 'secret_key' => 'TOP-SECRET']])->assertSessionHasNoErrors();

        $this->assertStringNotContainsString('TOP-SECRET', DB::table('payment_gateways')->value('config'));
        $this->assertSame('TOP-SECRET', $gateway->fresh()->config['secret_key']);
        $this->get('/payment-gateways')->assertOk()->assertDontSee('TOP-SECRET')->assertSee('APP-1');

        // Saving without typing it again keeps it, and updating the site never clears it
        $this->put("/payment-gateways/{$gateway->id}", ['mode' => 'live', 'is_active' => true, 'config' => ['api_id' => 'APP-2', 'secret_key' => '']]);
        $this->seed(FinanceSeeder::class);
        $this->assertSame(['api_id' => 'APP-2', 'secret_key' => 'TOP-SECRET'], $gateway->fresh()->config);
        $this->assertSame('live', $gateway->fresh()->mode);

        // A key saved before this version is still read
        DB::table('payment_gateways')->where('id', $gateway->id)->update(['config' => json_encode(['api_id' => 'A', 'secret_key' => 'old-plain'])]);
        $this->assertSame('old-plain', $gateway->fresh()->config['secret_key']);
    }

    public function test_the_order_page_hides_what_the_buyer_does_not_need(): void
    {
        $this->order(['status' => StoreOrder::STATUS_PAID]);

        $this->get('/store/orders/hard-token')->assertOk()->assertDontSee('10.9.8.7')->assertDontSee('TXN-H');
    }

    public function test_the_download_limit_holds(): void
    {
        $order = $this->order(['status' => StoreOrder::STATUS_PAID, 'max_downloads' => 1]);
        $this->get('/store/orders/hard-token/download')->assertRedirect('https://example.test/file');
        $this->get('/store/orders/hard-token/download')->assertRedirect(route('store.orders.show', 'hard-token'));
        $this->assertSame(1, $order->fresh()->download_count);
    }

    public function test_staff_cannot_take_over_or_become_an_admin(): void
    {
        $staff = $this->person(Role::CONTENT_MANAGER);
        $slugs = ['users.update', 'users.create', 'users.delete', 'users.assign_roles', 'users.manage_permissions', 'users.toggle_status', 'roles.manage_permissions'];
        $staff->directPermissions()->sync(Permission::whereIn('slug', $slugs)->pluck('id')->mapWithKeys(fn ($id) => [$id => ['type' => 'grant']])->all());
        $admin = User::where('email', 'admin@cmptch.sa')->firstOrFail();
        $adminRole = Role::where('slug', Role::ADMIN)->value('id');
        $teacher = $this->person();
        $as = $this->as($staff);

        $as->put("/users/{$admin->id}", ['name' => 'X', 'email' => $admin->email, 'password' => 'hacked-123'])->assertForbidden();
        $as->patch("/users/{$admin->id}/toggle-status")->assertForbidden();
        $as->delete("/users/{$admin->id}")->assertForbidden();
        $as->put("/users/{$staff->id}/role", ['role_id' => $adminRole])->assertForbidden();
        $as->post('/users', ['name' => 'N', 'email' => 'n@example.test', 'password' => 'secret-123', 'role_id' => $adminRole])->assertForbidden();
        $as->put("/users/{$staff->id}/permissions", ['grants' => [...$slugs, 'payments.manage'], 'revokes' => []])->assertForbidden();
        $as->put('/roles/'.$staff->role_id.'/permissions', ['permissions' => ['payments.manage']])->assertForbidden();

        // What they may do still works
        $as->put("/users/{$teacher->id}", ['name' => 'New name', 'email' => $teacher->email])->assertSessionHasNoErrors();
        $this->assertSame('New name', $teacher->fresh()->name);

        // The last admin keeps the role
        $this->as($admin)->put("/users/{$admin->id}/role", ['role_id' => $teacher->role_id])->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->isAdmin());
    }

    public function test_every_page_carries_the_protection_headers(): void
    {
        foreach (['/', '/login', '/api/mail/run'] as $path) {
            $this->get($path)
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        }
    }

    public function test_codes_and_payments_cannot_be_requested_without_end(): void
    {
        foreach (range(1, 10) as $i) {
            $this->postJson('/register/otp/send', ['email' => "a{$i}@example.test"]);
        }
        $this->postJson('/register/otp/send', ['email' => 'a11@example.test'])->assertStatus(429)->assertJsonPath('message', fn ($m) => str_contains($m, 'محاولات'));

        // One limit does not use up another
        $this->post('/contact', [])->assertStatus(302);

        $teacher = $this->person();
        foreach (range(1, 20) as $i) {
            $this->as($teacher)->post('/coupons/validate', ['code' => "GUESS{$i}", 'plan_id' => SubscriptionPlan::firstOrFail()->id]);
        }
        $this->as($teacher)->withHeaders(['X-Inertia' => 'true'])->from('/subscriptions')
            ->post('/coupons/validate', ['code' => 'GUESS', 'plan_id' => 1])->assertRedirect('/subscriptions')->assertSessionHas('error');
    }
}
