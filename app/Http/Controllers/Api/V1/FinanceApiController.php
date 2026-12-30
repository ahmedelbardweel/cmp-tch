<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\PaymentGateway;
use App\Models\Transaction;
use App\Services\FinanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FinanceApiController extends Controller
{
    public function __construct(private readonly FinanceService $finance) {}

    public function summary(): JsonResponse
    {
        return response()->json(['summary' => $this->finance->summary()]);
    }

    public function invoices(Request $request): JsonResponse
    {
        $query = Invoice::query()->with(['user:id,name,email', 'coupon:id,code']);

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        return response()->json($query->latest()->paginate((int) $request->input('per_page', 15)));
    }

    public function markPaid(Request $request, Invoice $invoice): JsonResponse
    {
        $this->finance->markInvoicePaid($invoice, $request->user(), $request);

        return response()->json(['message' => 'Invoice marked as paid.', 'invoice' => $invoice->fresh()]);
    }

    public function transactions(): JsonResponse
    {
        return response()->json(
            Transaction::with(['user:id,name,email', 'invoice:id,invoice_number'])->latest()->paginate(20)
        );
    }

    public function refund(Request $request, Transaction $transaction): JsonResponse
    {
        $result = $this->finance->refundTransaction($transaction, $request->user(), $request);

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    public function gateways(): JsonResponse
    {
        return response()->json([
            'gateways' => PaymentGateway::orderBy('sort_order')->get()->map(fn (PaymentGateway $g) => [...$g->toArray(), 'config' => $g->publicConfig()]),
        ]);
    }

    public function updateGateway(Request $request, PaymentGateway $gateway): JsonResponse
    {
        $data = $request->validate([
            'mode' => ['required', 'in:sandbox,live'],
            'is_active' => ['required', 'boolean'],
            'config' => ['nullable', 'array'],
            'config.api_id' => ['nullable', 'string', 'max:255'],
            'config.secret_key' => ['nullable', 'string', 'max:500'],
        ]);

        $gateway->update([...$data, 'config' => $gateway->withTyped($data['config'] ?? null)]);

        return response()->json(['gateway' => [...$gateway->fresh()->toArray(), 'config' => $gateway->publicConfig()]]);
    }
}
