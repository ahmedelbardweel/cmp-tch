<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\StoreOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StoreOrders
{
    /** @return bool false when the order was already settled or refunded, or its free coupon ran out */
    public function complete(StoreOrder $order, ?string $gatewayRef, Request $request): bool
    {
        $completed = DB::transaction(function () use ($order, $gatewayRef) {
            // Lock the row so two simultaneous callbacks cannot complete the same order twice.
            $locked = StoreOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! in_array($locked->status, [StoreOrder::STATUS_PENDING, StoreOrder::STATUS_FAILED], true)) {
                return false;
            }

            $coupon = $locked->coupon_code ? Coupon::where('code', $locked->coupon_code)->lockForUpdate()->first() : null;

            // Nothing was paid, so the coupon itself has to be still good at this moment
            if ((float) $locked->total <= 0 && $locked->coupon_code
                && (! $coupon || ($coupon->max_uses !== null && $coupon->used_count >= $coupon->max_uses))) {
                $locked->update(['status' => StoreOrder::STATUS_FAILED]);

                return false;
            }

            $locked->update([
                'status' => StoreOrder::STATUS_PAID,
                'gateway_reference' => $gatewayRef ?: $locked->gateway_reference,
                'paid_at' => now(),
            ]);

            $locked->product?->increment('sales_count');
            $coupon?->increment('used_count');

            return true;
        });

        $order->refresh()->load('product');

        if (! $completed) {
            return false;
        }

        // The buyer is taken straight to the download page, so the email does not hold them up
        rescue(fn () => app(MailOutbox::class)->queue([$order->mailRecipient()], $order->deliveryMessage(app()->getLocale())));

        ActivityLogger::log(
            category: 'store',
            action: 'store.order_paid',
            description: "Store order {$order->order_number} paid ({$order->total} {$order->currency}) by {$order->buyer_email}",
            actor: $request->user(),
            target: $order,
            request: $request,
        );

        return true;
    }

    /** Only an order still waiting: one paid a moment ago stays paid. */
    public function fail(StoreOrder $order): void
    {
        StoreOrder::whereKey($order->id)->where('status', StoreOrder::STATUS_PENDING)->update(['status' => StoreOrder::STATUS_FAILED]);
        $order->refresh();
    }
}
