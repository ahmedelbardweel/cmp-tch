<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FinanceService
{
    public const DEFAULT_TAX_RATE = 15.00;

    public function generateInvoiceNumber(): string
    {
        $year = now()->format('Y');
        $next = (Invoice::max('id') ?? 0) + 1;

        return sprintf('INV-%s-%05d', $year, $next);
    }

    public function generateReference(string $prefix = 'TXN'): string
    {
        return $prefix.'-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
    }

    /**
     * Automatically issue a paid invoice and completed transaction when a subscription is created.
     */
    public function recordSubscriptionPayment(
        Subscription $subscription,
        string $gatewayCode = 'moyasar',
        ?User $actor = null,
        ?Request $request = null,
    ): Invoice {
        $subtotal = (float) $subscription->original_price;
        $discount = (float) $subscription->discount_amount;
        $taxable = max(0, round($subtotal - $discount, 2));
        // Tax-inclusive breakdown (15% VAT included in final price)
        $taxRate = self::DEFAULT_TAX_RATE;
        $taxAmount = round($taxable - ($taxable / (1 + ($taxRate / 100))), 2);

        $invoice = Invoice::create([
            'invoice_number' => $this->generateInvoiceNumber(),
            'user_id' => $subscription->user_id,
            'subscription_id' => $subscription->id,
            'coupon_id' => $subscription->coupon_id,
            'subtotal' => $subtotal,
            'discount_amount' => $discount,
            'tax_rate' => $taxRate,
            'tax_amount' => $taxAmount,
            'total' => $taxable,
            'currency' => $subscription->currency,
            'status' => Invoice::STATUS_PAID,
            'payment_method' => $gatewayCode,
            'paid_at' => now(),
            'due_at' => now(),
        ]);

        Transaction::create([
            'reference' => $this->generateReference('PAY'),
            'invoice_id' => $invoice->id,
            'user_id' => $subscription->user_id,
            'gateway_code' => $gatewayCode,
            'type' => Transaction::TYPE_PAYMENT,
            'status' => Transaction::STATUS_COMPLETED,
            'amount' => $taxable,
            'currency' => $subscription->currency,
            'processed_by' => $actor?->id,
            'metadata' => ['subscription_id' => $subscription->id],
        ]);

        return $invoice;
    }

    /**
     * @return array{ok: bool, message: string, transaction?: Transaction}
     */
    public function refundTransaction(Transaction $transaction, User $actor, Request $request): array
    {
        $isAr = app()->getLocale() === 'ar';

        if ($transaction->type !== Transaction::TYPE_PAYMENT || $transaction->status !== Transaction::STATUS_COMPLETED) {
            return [
                'ok' => false,
                'message' => $isAr ? 'لا يمكن استرداد هذه العملية.' : 'This transaction cannot be refunded.',
            ];
        }

        $refund = DB::transaction(function () use ($transaction, $actor) {
            $transaction->update(['status' => Transaction::STATUS_REFUNDED]);

            if ($transaction->invoice) {
                $transaction->invoice->update(['status' => Invoice::STATUS_REFUNDED]);
            }

            return Transaction::create([
                'reference' => $this->generateReference('RFD'),
                'invoice_id' => $transaction->invoice_id,
                'user_id' => $transaction->user_id,
                'gateway_code' => $transaction->gateway_code,
                'type' => Transaction::TYPE_REFUND,
                'status' => Transaction::STATUS_COMPLETED,
                'amount' => $transaction->amount,
                'currency' => $transaction->currency,
                'processed_by' => $actor->id,
                'metadata' => ['refunded_transaction_id' => $transaction->id],
            ]);
        });

        ActivityLogger::log(
            category: 'finance',
            action: 'finance.refunded',
            description: "Refunded {$transaction->amount} {$transaction->currency} ({$transaction->reference})",
            actor: $actor,
            target: $transaction->user,
            metadata: ['reference' => $transaction->reference, 'refund_reference' => $refund->reference],
            request: $request,
        );

        return [
            'ok' => true,
            'message' => $isAr ? 'تم تنفيذ الاسترداد بنجاح.' : 'Refund processed successfully.',
            'transaction' => $refund,
        ];
    }

    public function markInvoicePaid(Invoice $invoice, User $actor, Request $request): void
    {
        if ($invoice->status === Invoice::STATUS_PAID) {
            return;
        }

        DB::transaction(function () use ($invoice, $actor) {
            $invoice->update([
                'status' => Invoice::STATUS_PAID,
                'paid_at' => now(),
            ]);

            $pendingTxn = $invoice->transactions()
                ->where('status', Transaction::STATUS_PENDING)
                ->latest()
                ->first();

            if ($pendingTxn) {
                $pendingTxn->update([
                    'status' => Transaction::STATUS_COMPLETED,
                    'processed_by' => $actor->id,
                ]);
            } else {
                Transaction::create([
                    'reference' => $this->generateReference('PAY'),
                    'invoice_id' => $invoice->id,
                    'user_id' => $invoice->user_id,
                    'gateway_code' => $invoice->payment_method ?: 'bank_transfer',
                    'type' => Transaction::TYPE_MANUAL,
                    'status' => Transaction::STATUS_COMPLETED,
                    'amount' => $invoice->total,
                    'currency' => $invoice->currency,
                    'processed_by' => $actor->id,
                ]);
            }

            if ($invoice->subscription && $invoice->subscription->status === Subscription::STATUS_PENDING) {
                $sub = $invoice->subscription;
                $user = $invoice->user;
                $plan = $sub->plan;

                $user->subscriptions()
                    ->where('id', '!=', $sub->id)
                    ->where('status', Subscription::STATUS_ACTIVE)
                    ->update(['status' => Subscription::STATUS_CANCELLED, 'cancelled_at' => now()]);

                $sub->update([
                    'status' => Subscription::STATUS_ACTIVE,
                    'starts_at' => now(),
                    'ends_at' => now()->addDays($plan?->duration_days ?? 30),
                ]);

                if ($plan && $plan->max_devices > $user->max_devices) {
                    $user->update(['max_devices' => $plan->max_devices]);
                }
            }
        });

        ActivityLogger::log(
            category: 'finance',
            action: 'finance.invoice_paid',
            description: "Marked invoice {$invoice->invoice_number} as paid ({$invoice->total} {$invoice->currency})",
            actor: $actor,
            target: $invoice->user,
            metadata: ['invoice_number' => $invoice->invoice_number],
            request: $request,
        );
    }

    /**
     * @return array<string, float|int>
     */
    public function summary(): array
    {
        $grossRevenue = (float) Transaction::whereIn('type', [Transaction::TYPE_PAYMENT, Transaction::TYPE_MANUAL])
            ->where('status', Transaction::STATUS_COMPLETED)
            ->sum('amount');

        $totalRefunds = (float) Transaction::where('type', Transaction::TYPE_REFUND)
            ->where('status', Transaction::STATUS_COMPLETED)
            ->sum('amount');

        $monthlyRevenue = (float) Transaction::whereIn('type', [Transaction::TYPE_PAYMENT, Transaction::TYPE_MANUAL])
            ->where('status', Transaction::STATUS_COMPLETED)
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('amount');

        $totalDiscounts = (float) Invoice::where('status', Invoice::STATUS_PAID)->sum('discount_amount');
        $totalVat = (float) Invoice::where('status', Invoice::STATUS_PAID)->sum('tax_amount');

        return [
            'net_revenue' => round(max(0, $grossRevenue - $totalRefunds), 2),
            'gross_revenue' => round($grossRevenue, 2),
            'monthly_revenue' => round($monthlyRevenue, 2),
            'total_refunds' => round($totalRefunds, 2),
            'total_discounts' => round($totalDiscounts, 2),
            'total_vat' => round($totalVat, 2),
            'paid_invoices' => Invoice::where('status', Invoice::STATUS_PAID)->count(),
            'pending_invoices' => Invoice::where('status', Invoice::STATUS_PENDING)->count(),
        ];
    }
}
