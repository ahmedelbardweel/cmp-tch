<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\PaymentGateway;
use App\Models\Transaction;
use App\Services\ActivityLogger;
use App\Services\FinanceService;
use App\Support\Words;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceController extends Controller
{
    public function __construct(private readonly FinanceService $finance) {}

    public function index(Request $request): Response
    {
        $tab = in_array($request->input('tab'), ['invoices', 'transactions'], true)
            ? $request->input('tab')
            : 'invoices';

        $search = trim((string) $request->input('search'));
        $status = $request->input('status');

        $invoicesQuery = Invoice::query()
            ->with(['user:id,name,email', 'subscription.plan:id,name_ar,name_en', 'coupon:id,code']);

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
            ],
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

    public function exportCsv(): StreamedResponse
    {
        $filename = 'finance-invoices-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Invoice #', 'User', 'Email', 'Subtotal', 'Discount', 'VAT', 'Total', 'Currency', 'Status', 'Method', 'Date']);

            Invoice::with('user:id,name,email')->latest()->chunk(200, function ($invoices) use ($out) {
                foreach ($invoices as $inv) {
                    fputcsv($out, [
                        $inv->invoice_number,
                        $inv->user?->name,
                        $inv->user?->email,
                        $inv->subtotal,
                        $inv->discount_amount,
                        $inv->tax_amount,
                        $inv->total,
                        $inv->currency,
                        $inv->status,
                        $inv->payment_method,
                        $inv->created_at?->toDateTimeString(),
                    ]);
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function gateways(): Response
    {
        return Inertia::render('Finance/Gateways', [
            'gateways' => PaymentGateway::orderBy('sort_order')->get(),
        ]);
    }

    public function updateGateway(Request $request, PaymentGateway $gateway): RedirectResponse
    {
        $data = $request->validate([
            'mode' => ['required', 'in:sandbox,live'],
            'is_active' => ['required', 'boolean'],
            'config' => ['nullable', 'array'],
        ]);

        $gateway->update([
            'mode' => $data['mode'],
            'is_active' => $data['is_active'],
            'config' => $data['config'] ?? $gateway->config,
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
