<?php

namespace App\Services;

use App\Models\CouponRedemption;
use App\Models\Invoice;
use App\Models\PaymentGateway;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class PaymentGatewayService
{
    public function __construct(
        private readonly SubscriptionService $subscriptions,
        private readonly FinanceService $finance,
    ) {}

    /**
     * Start a subscription checkout via an active payment gateway.
     *
     * @return array{ok: bool, message: string, redirect_url?: string, external?: bool, transaction?: Transaction, subscription?: Subscription}
     */
    public function initiateCheckout(
        User $user,
        SubscriptionPlan $plan,
        string $gatewayCode,
        ?string $couponCode,
        Request $request,
    ): array {
        $isAr = app()->getLocale() === 'ar';

        if (! $plan->is_active) {
            return ['ok' => false, 'message' => $isAr ? 'هذه الباقة غير متاحة حالياً.' : 'This plan is currently unavailable.'];
        }

        $gateway = PaymentGateway::where('code', $gatewayCode)->where('is_active', true)->first();
        if (! $gateway) {
            return ['ok' => false, 'message' => $isAr ? 'بوابة الدفع المختارة غير مفعلة.' : 'Selected payment gateway is not active.'];
        }

        $originalPrice = (float) $plan->price;
        $discountAmount = 0.0;
        $finalPrice = $originalPrice;
        $coupon = null;

        if ($couponCode && trim($couponCode) !== '') {
            $check = $this->subscriptions->validateCoupon($couponCode, $plan, $user);
            if (! $check['valid']) {
                return ['ok' => false, 'message' => $check['message']];
            }
            $coupon = $check['coupon'];
            $discountAmount = $check['discount_amount'];
            $finalPrice = $check['final_price'];
        }

        $taxRate = FinanceService::DEFAULT_TAX_RATE;
        $taxAmount = round($finalPrice - ($finalPrice / (1 + ($taxRate / 100))), 2);

        [$subscription, $invoice, $transaction] = DB::transaction(function () use (
            $user,
            $plan,
            $coupon,
            $gateway,
            $originalPrice,
            $discountAmount,
            $finalPrice,
            $taxRate,
            $taxAmount
        ) {
            $sub = Subscription::create([
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'coupon_id' => $coupon?->id,
                'status' => Subscription::STATUS_PENDING,
                'original_price' => $originalPrice,
                'discount_amount' => $discountAmount,
                'final_price' => $finalPrice,
                'currency' => $plan->currency,
                'starts_at' => now(),
                'ends_at' => now()->addDays($plan->duration_days),
            ]);

            $inv = Invoice::create([
                'invoice_number' => $this->finance->generateInvoiceNumber(),
                'user_id' => $user->id,
                'subscription_id' => $sub->id,
                'coupon_id' => $coupon?->id,
                'subtotal' => $originalPrice,
                'discount_amount' => $discountAmount,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'total' => $finalPrice,
                'currency' => $plan->currency,
                'status' => Invoice::STATUS_PENDING,
                'payment_method' => $gateway->code,
                'due_at' => now()->addDays(3),
            ]);

            $txn = Transaction::create([
                'reference' => $this->finance->generateReference('PAY'),
                'invoice_id' => $inv->id,
                'user_id' => $user->id,
                'gateway_code' => $gateway->code,
                'type' => Transaction::TYPE_PAYMENT,
                'status' => Transaction::STATUS_PENDING,
                'amount' => $finalPrice,
                'currency' => $plan->currency,
                'metadata' => [
                    'subscription_id' => $sub->id,
                    'plan_id' => $plan->id,
                    'mode' => $gateway->mode,
                ],
            ]);

            return [$sub, $inv, $txn];
        });

        // If 100% discounted (0 SAR), activate immediately without payment
        if ($finalPrice <= 0) {
            $this->completePayment($transaction, $user, $request, 'FREE_COUPON');

            return [
                'ok' => true,
                'message' => $isAr ? 'تم تفعيل اشتراكك مجاناً بنجاح.' : 'Your subscription has been activated.',
                'redirect_url' => route('subscriptions.index'),
                'external' => false,
                'transaction' => $transaction->fresh(),
                'subscription' => $subscription->fresh(),
            ];
        }

        // Direct Paylink.sa hosted checkout when API ID & Secret Key are configured
        if ($gateway->code === 'paylink' && ! empty($gateway->config['api_id']) && ! empty($gateway->config['secret_key'])) {
            $externalUrl = $this->createPaylinkSession($gateway, $transaction, $invoice, $plan, $user);
            if ($externalUrl) {
                return [
                    'ok' => true,
                    'message' => $isAr ? 'جاري التوجيه إلى بوابة الدفع Paylink...' : 'Redirecting to Paylink payment gateway...',
                    'redirect_url' => $externalUrl,
                    'external' => true,
                    'transaction' => $transaction,
                    'subscription' => $subscription,
                ];
            }

            if ($gateway->mode === 'live') {
                return [
                    'ok' => false,
                    'message' => $isAr
                        ? 'تعذر الاتصال ببوابة الدفع Paylink حالياً. يرجى التحقق من بيانات الربط أو المحاولة لاحقاً.'
                        : 'Could not connect to Paylink payment gateway. Please check API credentials or try again later.',
                ];
            }
        }

        // Local sandbox checkout page when Paylink keys are not yet configured
        return [
            'ok' => true,
            'message' => $isAr ? 'تم تجهيز صفحة الدفع.' : 'Checkout session ready.',
            'redirect_url' => route('checkout.show', ['reference' => $transaction->reference]),
            'external' => false,
            'transaction' => $transaction,
            'subscription' => $subscription,
        ];
    }

    public function completePayment(Transaction $transaction, ?User $actor, Request $request, ?string $gatewayRef = null): void
    {
        if ($transaction->status === Transaction::STATUS_COMPLETED) {
            return;
        }

        $invoice = $transaction->invoice;
        $subscription = $invoice?->subscription;
        $user = $transaction->user;

        DB::transaction(function () use ($transaction, $invoice, $subscription, $user, $actor, $gatewayRef) {
            $transaction->update([
                'status' => Transaction::STATUS_COMPLETED,
                'gateway_reference' => $gatewayRef ?: $transaction->gateway_reference,
                'processed_by' => $actor?->id,
            ]);

            if ($invoice) {
                $invoice->update([
                    'status' => Invoice::STATUS_PAID,
                    'paid_at' => now(),
                ]);
            }

            if ($subscription) {
                // Cancel previous active subscriptions
                $user->subscriptions()
                    ->where('id', '!=', $subscription->id)
                    ->where('status', Subscription::STATUS_ACTIVE)
                    ->update([
                        'status' => Subscription::STATUS_CANCELLED,
                        'cancelled_at' => now(),
                    ]);

                $plan = $subscription->plan;
                $subscription->update([
                    'status' => Subscription::STATUS_ACTIVE,
                    'starts_at' => now(),
                    'ends_at' => now()->addDays($plan?->duration_days ?? 30),
                ]);

                if ($subscription->coupon) {
                    $alreadyRedeemed = CouponRedemption::where('subscription_id', $subscription->id)->exists();
                    if (! $alreadyRedeemed) {
                        $subscription->coupon->increment('used_count');
                        CouponRedemption::create([
                            'coupon_id' => $subscription->coupon_id,
                            'user_id' => $user->id,
                            'subscription_id' => $subscription->id,
                            'discount_amount' => $subscription->discount_amount,
                            'redeemed_at' => now(),
                        ]);
                    }
                }

                if ($plan && $plan->max_devices > $user->max_devices) {
                    $user->update(['max_devices' => $plan->max_devices]);
                }
            }
        });

        ActivityLogger::log(
            category: 'subscriptions',
            action: 'subscription.created',
            description: "Payment completed ({$transaction->reference}) via {$transaction->gateway_code} for {$user->email}",
            actor: $actor ?? $user,
            target: $user,
            metadata: [
                'reference' => $transaction->reference,
                'gateway' => $transaction->gateway_code,
                'amount' => (float) $transaction->amount,
            ],
            request: $request,
        );
    }

    public function failPayment(Transaction $transaction, ?User $actor, Request $request): void
    {
        if ($transaction->status === Transaction::STATUS_COMPLETED) {
            return;
        }

        DB::transaction(function () use ($transaction, $actor) {
            $transaction->update([
                'status' => Transaction::STATUS_FAILED,
                'processed_by' => $actor?->id,
            ]);

            if ($transaction->invoice) {
                $transaction->invoice->update(['status' => Invoice::STATUS_FAILED]);
                if ($transaction->invoice->subscription) {
                    $transaction->invoice->subscription->update([
                        'status' => Subscription::STATUS_CANCELLED,
                        'cancelled_at' => now(),
                    ]);
                }
            }
        });

        ActivityLogger::log(
            category: 'finance',
            action: 'finance.payment_failed',
            description: "Payment failed ({$transaction->reference}) via {$transaction->gateway_code}",
            actor: $actor ?? $transaction->user,
            target: $transaction->user,
            metadata: ['reference' => $transaction->reference],
            request: $request,
        );
    }

    public function verifyPaylinkPayment(Transaction $transaction, ?string $transactionNo = null): ?bool
    {
        $gateway = PaymentGateway::where('code', 'paylink')->first();
        if (! $gateway || empty($gateway->config['api_id']) || empty($gateway->config['secret_key'])) {
            return null;
        }

        $txnNo = $transactionNo ?: $transaction->gateway_reference;
        if (! $txnNo) {
            return false;
        }

        $baseUrl = $this->paylinkBaseUrl($gateway);
        $token = $this->paylinkAuthToken($gateway, $baseUrl);
        if (! $token) {
            return false;
        }

        try {
            $res = Http::withToken($token)
                ->acceptJson()
                ->timeout(15)
                ->get("{$baseUrl}/api/getInvoice/{$txnNo}");

            if (! $res->successful()) {
                return false;
            }

            $orderStatus = strtolower((string) $res->json('orderStatus'));

            return $orderStatus === 'paid';
        } catch (\Throwable) {
            return false;
        }
    }

    private function paylinkBaseUrl(PaymentGateway $gateway): string
    {
        return $gateway->mode === 'live'
            ? 'https://restapi.paylink.sa'
            : 'https://restpilot.paylink.sa';
    }

    private function paylinkAuthToken(PaymentGateway $gateway, string $baseUrl): ?string
    {
        try {
            $res = Http::acceptJson()
                ->timeout(15)
                ->post("{$baseUrl}/api/auth", [
                    'apiId' => (string) ($gateway->config['api_id'] ?? ''),
                    'secretKey' => (string) ($gateway->config['secret_key'] ?? ''),
                    'persistToken' => false,
                ]);

            if ($res->successful() && $res->json('id_token')) {
                return (string) $res->json('id_token');
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    private function createPaylinkSession(
        PaymentGateway $gateway,
        Transaction $transaction,
        Invoice $invoice,
        SubscriptionPlan $plan,
        User $user,
    ): ?string {
        $baseUrl = $this->paylinkBaseUrl($gateway);
        $token = $this->paylinkAuthToken($gateway, $baseUrl);
        if (! $token) {
            return null;
        }

        $callbackUrl = route('checkout.callback', ['reference' => $transaction->reference]);
        $amount = round((float) $transaction->amount, 2);

        try {
            $res = Http::withToken($token)
                ->acceptJson()
                ->timeout(15)
                ->post("{$baseUrl}/api/addInvoice", [
                    'amount' => $amount,
                    'callBackUrl' => $callbackUrl,
                    'cancelUrl' => route('subscriptions.index'),
                    'clientEmail' => $user->email,
                    'clientMobile' => $user->phone ?: '0500000000',
                    'clientName' => $user->name,
                    'note' => "Invoice {$invoice->invoice_number} - {$plan->name_ar}",
                    'orderNumber' => $transaction->reference,
                    'products' => [
                        [
                            'title' => $plan->name_ar ?: $plan->name_en,
                            'price' => $amount,
                            'qty' => 1,
                        ],
                    ],
                ]);

            if ($res->successful() && $res->json('url')) {
                $transaction->update([
                    'gateway_reference' => $res->json('transactionNo'),
                ]);

                return (string) $res->json('url');
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }
}
