<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\PaymentGateway;
use App\Models\SubscriptionPlan;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\SystemEventNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_subscription_creates_invoice_transaction_and_supports_refund_and_gateways(): void
    {
        Notification::fake();

        $admin = User::where('email', 'admin@cmptch.sa')->firstOrFail();
        $token = $this->withHeaders(['X-Device-ID' => 'fin-admin-dev'])
            ->postJson('/api/v1/auth/login', [
                'email' => 'admin@cmptch.sa',
                'password' => 'password',
            ])->json('token');

        $plan = SubscriptionPlan::where('slug', 'pro-monthly')->firstOrFail();

        // Subscribe -> auto-generates invoice + payment transaction
        $this->withToken($token)
            ->postJson('/api/v1/subscriptions/subscribe', [
                'plan_id' => $plan->id,
                'coupon_code' => 'WELCOME20',
            ])
            ->assertCreated();

        $invoice = Invoice::firstOrFail();
        $txn = Transaction::where('type', Transaction::TYPE_PAYMENT)->firstOrFail();

        $this->assertEquals(79.2, (float) $invoice->total);
        $this->assertEquals(19.8, (float) $invoice->discount_amount);

        // Finance summary reflects revenue
        $this->withToken($token)
            ->getJson('/api/v1/finance/summary')
            ->assertOk()
            ->assertJsonPath('summary.net_revenue', 79.2)
            ->assertJsonPath('summary.paid_invoices', 1);

        // Refund transaction
        $this->withToken($token)
            ->postJson("/api/v1/finance/transactions/{$txn->id}/refund")
            ->assertOk();

        Notification::assertSentTo($admin, SystemEventNotification::class, fn ($n) => $n->actionKey === 'finance.refunded');

        $this->assertEquals(Invoice::STATUS_REFUNDED, $invoice->fresh()->status);

        // Update payment gateway settings
        $gateway = PaymentGateway::where('code', 'moyasar')->firstOrFail();
        $this->withToken($token)
            ->putJson("/api/v1/payment-gateways/{$gateway->id}", [
                'mode' => 'live',
                'is_active' => true,
                'config' => ['publishable_key' => 'pk_live_test'],
            ])
            ->assertOk()
            ->assertJsonPath('gateway.mode', 'live');
    }
}
