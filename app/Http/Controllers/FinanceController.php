<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\PaymentGateway;
use App\Models\Transaction;
use App\Services\ActivityLogger;
use App\Services\FinanceService;
use App\Support\ExcelFile;
use App\Support\Words;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FinanceController extends Controller
{
    /** Days are the days of Saudi Arabia, while the database keeps UTC */
    private const ZONE = 'Asia/Riyadh';

    public function __construct(private readonly FinanceService $finance) {}

    public function index(Request $request): Response
    {
        $tab = in_array($request->input('tab'), ['invoices', 'transactions'], true)
            ? $request->input('tab')
            : 'invoices';

        $search = trim((string) $request->input('search'));
        $status = $request->input('status');
        [$from, $to] = $this->period($request);

        $invoicesQuery = Invoice::query()
            ->with(['user:id,name,email', 'subscription.plan:id,name_ar,name_en', 'coupon:id,code']);

        $this->within($invoicesQuery, $from, $to);
        if ($tab === 'invoices') {
            if ($status) {
                $invoicesQuery->where('status', $status);
            }
            if ($search !== '') {
                $invoicesQuery->where(function ($q) use ($search) {
                    $q->where('invoice_number', 'like', Words::like($search))
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', Words::like($search))->orWhere('email', 'like', Words::like($search)));
                });
            }
        }

        $transactionsQuery = Transaction::query()
            ->with(['user:id,name,email', 'invoice:id,invoice_number']);

        $this->within($transactionsQuery, $from, $to);
        if ($tab === 'transactions') {
            if ($status) {
                $transactionsQuery->where('status', $status);
            }
            if ($search !== '') {
                $transactionsQuery->where(function ($q) use ($search) {
                    $q->where('reference', 'like', Words::like($search))
                        ->orWhere('gateway_code', 'like', Words::like($search))
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', Words::like($search))->orWhere('email', 'like', Words::like($search)));
                });
            }
        }

        return Inertia::render('Finance/Index', [
            'summary' => $this->finance->summary(),
            'invoices' => $invoicesQuery->latest()->paginate(10, ['*'], 'invoices_page')->withQueryString(),
            'transactions' => $transactionsQuery->latest()->paginate(10, ['*'], 'transactions_page')->withQueryString(),
            'filters' => [
                'tab' => $tab,
                'status' => $status ?: '',
                'search' => $search,
                'from' => $from?->toDateString() ?? '',
                'to' => $to?->toDateString() ?? '',
            ],
            // What was paid in the chosen days
            'period' => $from || $to ? [
                'count' => $this->within(Invoice::where('status', Invoice::STATUS_PAID), $from, $to)->count(),
                'total' => (float) $this->within(Invoice::where('status', Invoice::STATUS_PAID), $from, $to)->sum('total'),
            ] : null,
        ]);
    }

    public function markPaid(Request $request, Invoice $invoice): RedirectResponse
    {
        $this->finance->markInvoicePaid($invoice, $request->user(), $request);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم تأكيد سداد الفاتورة.' : 'Invoice marked as paid.');
    }

    public function refund(Request $request, Transaction $transaction): RedirectResponse
    {
        $result = $this->finance->refundTransaction($transaction, $request->user(), $request);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    /** The invoices of the chosen days and status, as an Excel file. */
    public function export(Request $request): BinaryFileResponse
    {
        [$from, $to] = $this->period($request);
        $isAr = app()->getLocale() === 'ar';
        $status = $request->input('status');
        $columns = $isAr
            ? ['رقم الفاتورة' => 24, 'التاريخ' => 18, 'المشترك' => 26, 'البريد' => 30, 'الباقة' => 24, 'المبلغ' => 12, 'الخصم' => 12, 'الضريبة' => 12, 'الإجمالي' => 12, 'العملة' => 9, 'الحالة' => 12, 'طريقة الدفع' => 16, 'تاريخ السداد' => 18]
            : ['Invoice' => 24, 'Date' => 18, 'Subscriber' => 26, 'Email' => 30, 'Plan' => 24, 'Amount' => 12, 'Discount' => 12, 'VAT' => 12, 'Total' => 12, 'Currency' => 9, 'Status' => 12, 'Paid by' => 16, 'Paid on' => 18];
        $names = $isAr
            ? ['paid' => 'مدفوعة', 'pending' => 'معلقة', 'refunded' => 'مستردة', 'failed' => 'فاشلة', 'cancelled' => 'ملغاة']
            : ['paid' => 'Paid', 'pending' => 'Pending', 'refunded' => 'Refunded', 'failed' => 'Failed', 'cancelled' => 'Cancelled'];

        $rows = $this->within(Invoice::with(['user:id,name,email', 'subscription.plan:id,name_ar,name_en']), $from, $to)
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->lazyByIdDesc(200)
            ->map(fn (Invoice $invoice) => [
                $invoice->invoice_number,
                $invoice->created_at?->timezone(self::ZONE),
                $invoice->user?->name,
                $invoice->user?->email,
                $isAr ? $invoice->subscription?->plan?->name_ar : $invoice->subscription?->plan?->name_en,
                (float) $invoice->subtotal,
                (float) $invoice->discount_amount,
                (float) $invoice->tax_amount,
                (float) $invoice->total,
                $invoice->currency,
                $names[$invoice->status] ?? $invoice->status,
                $invoice->payment_method,
                $invoice->paid_at?->timezone(self::ZONE),
            ]);

        $days = array_filter([$from?->toDateString(), $to?->toDateString()]) ?: [now(self::ZONE)->toDateString()];

        return ExcelFile::download('invoices-'.implode('-to-', $days).'.xlsx', $isAr ? 'الفواتير' : 'Invoices', $columns, $rows, $isAr);
    }

    /** @return array{0: ?CarbonImmutable, 1: ?CarbonImmutable} the first and the last chosen day */
    private function period(Request $request): array
    {
        $day = function (string $key) use ($request) {
            $value = (string) $request->input($key);

            return preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $value, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
                ? CarbonImmutable::parse($value, self::ZONE)
                : null;
        };
        [$from, $to] = [$day('from'), $day('to')];

        // Chosen the other way round, they still mean the same days
        return $from && $to && $from->gt($to) ? [$to, $from] : [$from, $to];
    }

    private function within(Builder $query, ?CarbonImmutable $from, ?CarbonImmutable $to): Builder
    {
        return $query
            ->when($from, fn (Builder $q) => $q->where('created_at', '>=', $from->startOfDay()->utc()))
            ->when($to, fn (Builder $q) => $q->where('created_at', '<=', $to->endOfDay()->utc()));
    }

    public function gateways(): Response
    {
        return Inertia::render('Finance/Gateways', [
            'gateways' => PaymentGateway::orderBy('sort_order')->get()->map(fn (PaymentGateway $g) => [...$g->toArray(), 'config' => $g->publicConfig()]),
        ]);
    }

    public function updateGateway(Request $request, PaymentGateway $gateway): RedirectResponse
    {
        $data = $request->validate([
            'mode' => ['required', 'in:sandbox,live'],
            'is_active' => ['required', 'boolean'],
            'config' => ['nullable', 'array'],
            'config.api_id' => ['nullable', 'string', 'max:255'],
            'config.secret_key' => ['nullable', 'string', 'max:500'],
        ]);

        $gateway->update([
            'mode' => $data['mode'],
            'is_active' => $data['is_active'],
            'config' => $gateway->withTyped($data['config'] ?? null),
        ]);

        ActivityLogger::log(
            category: 'finance',
            action: 'payment_gateway.updated',
            description: "Updated payment gateway {$gateway->code} ({$gateway->mode}, active: ".($gateway->is_active ? 'yes' : 'no').')',
            actor: $request->user(),
            target: $gateway,
            request: $request,
        );

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم حفظ إعدادات بوابة الدفع.' : 'Payment gateway settings saved.');
    }
}
