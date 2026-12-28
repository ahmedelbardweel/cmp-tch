<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\PaymentGateway;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Transaction;
use App\Models\User;
use App\Services\DeviceManager;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PaymentCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_web_checkout_redirects_to_gateway_and_activates_on_callback(): void
    {
        Notification::fake();

        $admin = User::where('email', 'admin@cmptch.sa')->firstOrFail();
        $plan = SubscriptionPlan::where('slug', 'all-subjects')->firstOrFail();

        $response = $this->actingAs($admin)
            ->withCookie(DeviceManager::COOKIE_NAME, 'checkout-device-001')
            ->post('/subscriptions/checkout', [
                'plan_id' => $plan->id,
                'gateway_code' => 'paylink',
                'coupon_code' => 'WELCOME20',
            ]);

        $txn = Transaction::firstOrFail();
        $response->assertRedirect(route('checkout.show', ['reference' => $txn->reference]));

        $this->assertEquals(Subscription::STATUS_PENDING, Subscription::firstOrFail()->status);
        $this->assertEquals(Invoice::STATUS_PENDING, Invoice::firstOrFail()->status);

        // Simulate successful payment callback
        $this->actingAs($admin)
            ->withCookie(DeviceManager::COOKIE_NAME, 'checkout-device-001')
            ->post("/checkout/{$txn->reference}/callback", ['status' => 'paid'])
            ->assertRedirect(route('subscriptions.index'));

        $this->assertEquals(Subscription::STATUS_ACTIVE, Subscription::firstOrFail()->status);
        $this->assertEquals(Invoice::STATUS_PAID, Invoice::firstOrFail()->status);
        $this->assertEquals(Transaction::STATUS_COMPLETED, $txn->fresh()->status);
    }

    public function test_bank_transfer_stays_pending_until_admin_marks_invoice_paid(): void
    {
        Notification::fake();

        PaymentGateway::create(['code' => 'bank_transfer', 'name_ar' => 'تحويل بنكي', 'name_en' => 'Bank Transfer', 'mode' => 'live', 'is_active' => true, 'config' => [], 'sort_order' => 2]);

        $admin = User::where('email', 'admin@cmptch.sa')->firstOrFail();
        $plan = SubscriptionPlan::where('slug', 'all-subjects')->firstOrFail();

        $this->actingAs($admin)
            ->withCookie(DeviceManager::COOKIE_NAME, 'checkout-device-002')
            ->post('/subscriptions/checkout', [
                'plan_id' => $plan->id,
                'gateway_code' => 'bank_transfer',
            ])
            ->assertRedirect();

        $invoice = Invoice::firstOrFail();
        $sub = Subscription::firstOrFail();

        $this->assertEquals(Invoice::STATUS_PENDING, $invoice->status);
        $this->assertEquals(Subscription::STATUS_PENDING, $sub->status);

        // The buyer cannot confirm their own bank transfer
        $reference = Transaction::firstOrFail()->reference;
        $this->actingAs($admin)
            ->withCookie(DeviceManager::COOKIE_NAME, 'checkout-device-002')
            ->get("/checkout/{$reference}/callback?status=paid")
            ->assertRedirect(route('subscriptions.index'));
        $this->assertEquals(Subscription::STATUS_PENDING, $sub->fresh()->status);

        // Admin marks invoice paid -> automatically activates subscription
        $this->actingAs($admin)
            ->withCookie(DeviceManager::COOKIE_NAME, 'checkout-device-002')
            ->post("/finance/invoices/{$invoice->id}/mark-paid")
            ->assertRedirect();

        $this->assertEquals(Invoice::STATUS_PAID, $invoice->fresh()->status);
        $this->assertEquals(Subscription::STATUS_ACTIVE, $sub->fresh()->status);
    }
}
