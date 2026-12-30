<?php

namespace App\Services;

use App\Models\StoreOrder;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Someone who paid and closed the page before coming back would stay without what they bought.
 * This asks Paylink about recent unfinished payments and completes only those it confirms as paid.
 */
class PendingPayments
{
    public function __construct(
        private readonly PaymentGatewayService $payments,
        private readonly PaylinkClient $paylink,
        private readonly StoreOrders $orders,
    ) {}

    /** When a teacher opens the subscriptions page: their own last payment, once a minute at most. */
    public function forUser(User $user, Request $request): void
    {
        $payment = $this->recent(Transaction::where('user_id', $user->id)->where('type', Transaction::TYPE_PAYMENT))->latest('id')->first();

        if ($payment && Cache::add("payments.check.{$user->id}", true, 60)) {
            rescue(fn () => $this->checkPayment($payment, $request));
        }
    }

    /** With the mail run: everyone's, a few at a time and once in ten minutes at most. */
    public function all(Request $request): void
    {
        if (! Cache::add('payments.check', true, 600)) {
            return;
        }

        $before = now()->subMinutes(10);

        foreach ($this->recent(Transaction::where('type', Transaction::TYPE_PAYMENT))->where('created_at', '<=', $before)->latest('id')->limit(5)->get() as $payment) {
            if ($this->checkPayment($payment, $request) === null) {
                return;
            }
        }

        $gateway = $this->paylink->gateway();
        if (! $this->paylink->isConfigured($gateway)) {
            return;
        }

        foreach ($this->recent(StoreOrder::query())->where('created_at', '<=', $before)->latest('id')->limit(5)->get() as $order) {
            $paid = $this->paylink->verify($gateway, $order->gateway_reference, $order->order_number, (float) $order->total);
            if ($paid === null) {
                return;
            }
            if ($paid) {
                $this->orders->complete($order, $order->gateway_reference, $request);
            }
        }
    }

    private function checkPayment(Transaction $payment, Request $request): ?bool
    {
        $paid = $this->payments->verifyPaylinkPayment($payment);

        if ($paid) {
            $this->payments->completePayment($payment, null, $request, $payment->gateway_reference);
        }

        return $paid;
    }

    private function recent(Builder $query): Builder
    {
        return $query->where('status', 'pending')
            ->where('gateway_code', 'paylink')
            ->whereNotNull('gateway_reference')
            ->where('created_at', '>=', now()->subDays(2));
    }
}
