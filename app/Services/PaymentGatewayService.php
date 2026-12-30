<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Invoice;
use App\Models\PaymentGateway;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentGatewayService
{
    public function __construct(
        private readonly SubscriptionService $subscriptions,
        private readonly FinanceService $finance,
        private readonly PaylinkClient $paylink,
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
        array $subjects = [],
    ): array {
        $isAr = app()->getLocale() === 'ar';

        if (! $plan->is_active) {
            return ['ok' => false, 'message' => $isAr ? 'هذه الباقة غير متاحة حالياً.' : 'This plan is currently unavailable.'];
        }

        $choice = $this->subscriptions->chooseSubjects($plan, $subjects);
        if (! $choice['ok']) {
            return $choice;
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

        // Refuse before creating an invoice when there is no real way to pay it.
        // Bank transfers stay pending until an administrator confirms them.
        $paylinkReady = $gateway->code === 'paylink' && $this->paylink->isConfigured($gateway);
        if ($finalPrice > 0 && ! $paylinkReady && $gateway->code !== 'bank_transfer' && ! $this->paylink->simulatorAllowed()) {
            return [
                'ok' => false,
                'message' => $isAr
                    ? 'الدفع الإلكتروني غير متاح حالياً. يرجى التواصل مع الإدارة لتفعيل اشتراكك.'
                    : 'Online payment is currently unavailable. Please contact us to activate your subscription.',
            ];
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
            $taxAmount,
            $choice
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
                ...$this->subscriptions->bought($plan, $choice['subjects']),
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
            if (! $this->completePayment($transaction, $user, $request, 'FREE_COUPON')) {
                return ['ok' => false, 'message' => $isAr ? 'لم يعد هذا الكوبون متاحًا.' : 'This coupon is no longer available.'];
            }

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
        if ($paylinkReady) {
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

            return [
                'ok' => false,
                'message' => $isAr
                    ? 'تعذر الاتصال ببوابة الدفع Paylink حالياً. يرجى التحقق من بيانات الربط أو المحاولة لاحقاً.'
                    : 'Could not connect to Paylink payment gateway. Please check API credentials or try again later.',
            ];
        }

        // Bank transfer details, or the local development simulator
        return [
            'ok' => true,
            'message' => $isAr ? 'تم تجهيز صفحة الدفع.' : 'Checkout session ready.',
            'redirect_url' => route('checkout.show', ['reference' => $transaction->reference]),
            'external' => false,
            'transaction' => $transaction,
            'subscription' => $subscription,
        ];
    }

    /** @return bool false when this payment was already settled or refunded, or its free coupon ran out */
    public function completePayment(Transaction $transaction, ?User $actor, Request $request, ?string $gatewayRef = null): bool
    {
        $invoice = $transaction->invoice;
        $subscription = $invoice?->subscription;
        $user = $transaction->user;

        $completed = DB::transaction(function () use ($transaction, $invoice, $subscription, $user, $actor, $gatewayRef) {
            // Locked, so two callbacks at the same moment settle it once. A refunded payment never comes back.
            $status = Transaction::whereKey($transaction->id)->lockForUpdate()->value('status');
            if (! in_array($status, [Transaction::STATUS_PENDING, Transaction::STATUS_FAILED], true)) {
                return false;
            }

            // Nothing was paid, so the coupon itself has to be still good at this moment
            if ((float) $transaction->amount <= 0 && $subscription?->coupon_id) {
                $coupon = Coupon::whereKey($subscription->coupon_id)->lockForUpdate()->first();
                $spent = ! $coupon
                    || ($coupon->max_uses !== null && $coupon->used_count >= $coupon->max_uses)
                    || CouponRedemption::where('coupon_id', $coupon->id)->where('user_id', $user->id)->exists();

                if ($spent) {
                    $transaction->update(['status' => Transaction::STATUS_FAILED]);
                    $invoice->update(['status' => Invoice::STATUS_FAILED]);
                    $subscription->update(['status' => Subscription::STATUS_CANCELLED, 'cancelled_at' => now()]);

                    return false;
                }
            }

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
                $this->subscriptions->activate($subscription);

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
            }

            return true;
        });

        if (! $completed) {
            $transaction->refresh();

            return false;
        }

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

        return true;
    }

    public function failPayment(Transaction $transaction, ?User $actor, Request $request): void
    {
        $failed = DB::transaction(function () use ($transaction, $actor) {
            if (Transaction::whereKey($transaction->id)->lockForUpdate()->value('status') !== Transaction::STATUS_PENDING) {
                return false;
            }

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

            return true;
        });

        if (! $failed) {
            return;
        }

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

    /**
     * @return bool|null true = paid, false = not paid, null = Paylink could not be reached
     */
    public function verifyPaylinkPayment(Transaction $transaction): ?bool
    {
        $gateway = $this->paylink->gateway();

        // Only the invoice we created for this transaction counts; the request cannot choose another one.
        if (! $transaction->gateway_reference || ! $this->paylink->isConfigured($gateway)) {
            return false;
        }

        return $this->paylink->verify(
            $gateway,
            $transaction->gateway_reference,
            $transaction->reference,
            (float) $transaction->amount,
        );
    }

    /**
     * Whether the built-in payment simulator may settle this transaction.
     */
    public function canSimulate(Transaction $transaction): bool
    {
        if (! $this->paylink->simulatorAllowed() || $transaction->gateway_code === 'bank_transfer') {
            return false;
        }

        return $transaction->gateway_code !== 'paylink' || ! $this->paylink->isConfigured($this->paylink->gateway());
    }

    private function createPaylinkSession(
        PaymentGateway $gateway,
        Transaction $transaction,
        Invoice $invoice,
        SubscriptionPlan $plan,
        User $user,
    ): ?string {
        $created = $this->paylink->createInvoice($gateway, [
            'amount' => round((float) $transaction->amount, 2),
            'callback_url' => route('checkout.callback', ['reference' => $transaction->reference]),
            'cancel_url' => route('subscriptions.index'),
            'email' => $user->email,
            'phone' => $user->phone ?: '0500000000',
            'name' => $user->name,
            'note' => "Invoice {$invoice->invoice_number} - {$plan->name_ar}",
            'order_number' => $transaction->reference,
            'title' => $plan->name_ar ?: $plan->name_en,
        ]);

        if (! $created) {
            return null;
        }

        $transaction->update(['gateway_reference' => $created['transaction_no']]);

        return $created['url'];
    }
}
