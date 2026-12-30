<?php

namespace App\Http\Controllers;

use App\Models\PaymentGateway;
use App\Models\SubscriptionPlan;
use App\Models\Transaction;
use App\Services\FinanceService;
use App\Services\PaymentGatewayService;
use App\Services\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly PaymentGatewayService $payments,
        private readonly SubscriptionService $subscriptions,
    ) {}

    public function start(Request $request): SymfonyResponse
    {
        $data = $request->validate([
            'plan_id' => ['required', 'exists:subscription_plans,id'],
            'gateway_code' => ['required', 'string', 'exists:payment_gateways,code'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
            'subjects' => ['nullable', 'array', 'max:60'],
        ]);

        $plan = SubscriptionPlan::findOrFail($data['plan_id']);
        $result = $this->payments->initiateCheckout(
            user: $request->user(),
            plan: $plan,
            gatewayCode: $data['gateway_code'],
            couponCode: $data['coupon_code'] ?? null,
            request: $request,
            subjects: $data['subjects'] ?? [],
        );

        if (! $result['ok']) {
            return back()->with('error', $result['message']);
        }

        if (! empty($result['external'])) {
            return Inertia::location($result['redirect_url']);
        }

        return redirect()->to($result['redirect_url']);
    }

    public function show(Request $request, string $reference): Response
    {
        $transaction = Transaction::with(['invoice.subscription.plan', 'invoice.coupon'])
            ->where('reference', $reference)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $gateway = PaymentGateway::where('code', $transaction->gateway_code)->first();

        return Inertia::render('Finance/Checkout', [
            'transaction' => $transaction,
            'canSimulate' => $this->payments->canSimulate($transaction),
            'gateway' => $gateway ? [
                'code' => $gateway->code,
                'name_ar' => $gateway->name_ar,
                'name_en' => $gateway->name_en,
                'mode' => $gateway->mode,
            ] : null,
        ]);
    }

    public function callback(Request $request, string $reference): RedirectResponse
    {
        $transaction = Transaction::with(['invoice.subscription.plan', 'invoice.subscription.coupon', 'user'])
            ->where('reference', $reference)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $isAr = app()->getLocale() === 'ar';

        // Settled already. A refunded payment still reads as paid at Paylink, so it is not asked about again.
        if (in_array($transaction->status, [Transaction::STATUS_COMPLETED, Transaction::STATUS_REFUNDED], true)) {
            return redirect()->route('subscriptions.index');
        }

        if ($this->payments->canSimulate($transaction)) {
            $paid = in_array(strtolower((string) $request->input('status', '')), ['paid', 'captured', 'succeeded', 'success'], true);
        } elseif ($transaction->gateway_code === 'paylink') {
            $paid = $this->payments->verifyPaylinkPayment($transaction);
        } else {
            // Bank transfers and other manual methods are confirmed by an administrator only.
            return redirect()->route('subscriptions.index')->with('error', $isAr
                ? 'سيتم تفعيل اشتراكك بعد تأكيد الإدارة لاستلام الدفع.'
                : 'Your subscription will be activated once an administrator confirms the payment.');
        }

        if ($paid === null) {
            return redirect()->route('subscriptions.index')->with('error', $isAr
                ? 'تعذر التحقق من الدفع الآن. إذا تم الخصم فأعد المحاولة بعد قليل أو تواصل معنا.'
                : 'We could not verify the payment right now. If you were charged, try again shortly or contact us.');
        }

        if ($paid) {
            $this->payments->completePayment($transaction, $request->user(), $request, $transaction->gateway_reference);

            return redirect()->route('subscriptions.index')->with('success', $isAr
                ? 'تم الدفع وتفعيل اشتراكك بنجاح!'
                : 'Payment successful! Your subscription is now active.');
        }

        $this->payments->failPayment($transaction, $request->user(), $request);

        return redirect()->route('subscriptions.index')->with('error', $isAr
            ? 'لم تكتمل عملية الدفع.'
            : 'Payment was not completed.');
    }

    public function applyCoupon(Request $request, string $reference): RedirectResponse
    {
        $data = $request->validate([
            'coupon_code' => ['required', 'string', 'max:50'],
        ]);

        $transaction = Transaction::with(['invoice.subscription.plan', 'user'])
            ->where('reference', $reference)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        // Once Paylink has its invoice the amount is fixed there, so it stays fixed here
        if ($transaction->status !== Transaction::STATUS_PENDING || $transaction->gateway_reference || ! $transaction->invoice?->subscription?->plan) {
            return back()->with('error', app()->getLocale() === 'ar' ? 'لا يمكن تطبيق الكوبون على هذه الفاتورة.' : 'Cannot apply coupon to this invoice.');
        }

        $plan = $transaction->invoice->subscription->plan;
        $check = $this->subscriptions->validateCoupon($data['coupon_code'], $plan, $request->user());

        if (! $check['valid']) {
            return back()->with('error', $check['message']);
        }

        $coupon = $check['coupon'];
        $discount = $check['discount_amount'];
        $finalPrice = $check['final_price'];
        $taxRate = FinanceService::DEFAULT_TAX_RATE;
        $taxAmount = round($finalPrice - ($finalPrice / (1 + ($taxRate / 100))), 2);

        DB::transaction(function () use ($transaction, $coupon, $discount, $finalPrice, $taxAmount) {
            $transaction->update(['amount' => $finalPrice]);

            $transaction->invoice->update([
                'coupon_id' => $coupon->id,
                'discount_amount' => $discount,
                'tax_amount' => $taxAmount,
                'total' => $finalPrice,
            ]);

            $transaction->invoice->subscription->update([
                'coupon_id' => $coupon->id,
                'discount_amount' => $discount,
                'final_price' => $finalPrice,
            ]);
        });

        if ($finalPrice <= 0) {
            if (! $this->payments->completePayment($transaction->fresh(['invoice.subscription.plan', 'invoice.subscription.coupon', 'user']), $request->user(), $request, 'FREE_COUPON')) {
                return redirect()->route('subscriptions.index')->with('error', app()->getLocale() === 'ar' ? 'لم يعد هذا الكوبون متاحًا.' : 'This coupon is no longer available.');
            }

            return redirect()->route('subscriptions.index')->with(
                'success',
                app()->getLocale() === 'ar' ? 'تم تطبيق الكوبون وتفعيل اشتراكك مجاناً!' : 'Coupon applied and your subscription is now active!'
            );
        }

        return back()->with('success', $check['message']);
    }
}
