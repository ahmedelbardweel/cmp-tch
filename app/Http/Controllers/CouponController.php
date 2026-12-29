<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\SubscriptionPlan;
use App\Services\ActivityLogger;
use App\Services\SubscriptionService;
use App\Support\Words;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CouponController extends Controller
{
    public function __construct(private readonly SubscriptionService $service) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search'));

        return Inertia::render('Coupons/Index', [
            'coupons' => Coupon::with('creator:id,name')
                ->when($search !== '', fn ($q) => $q->where('code', 'like', Words::like($search)))
                ->latest()->paginate(15)->withQueryString(),
            'filters' => ['search' => $search],
            'plans' => SubscriptionPlan::orderBy('sort_order')->orderBy('price')->get(['id', 'name_ar', 'name_en']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:coupons,code'],
            'type' => ['required', 'in:percent,fixed'],
            'value' => ['required', 'numeric', 'min:0.01'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'min_amount' => ['nullable', 'numeric', 'min:0'],
            'allowed_plan_ids' => ['nullable', 'array'],
            'allowed_plan_ids.*' => ['integer', 'exists:subscription_plans,id'],
            'expires_at' => ['nullable', 'date'],
        ]);

        if ($data['type'] === 'percent' && (float) $data['value'] > 100) {
            return back()->withErrors(['value' => app()->getLocale() === 'ar' ? 'لا يمكن أن تتجاوز النسبة 100%.' : 'Percentage cannot exceed 100%.']);
        }

        $coupon = Coupon::create([
            'code' => strtoupper(trim($data['code'])),
            'type' => $data['type'],
            'value' => $data['value'],
            'max_uses' => $data['max_uses'] ?: null,
            'min_amount' => $data['min_amount'] !== null && $data['min_amount'] !== '' ? $data['min_amount'] : null,
            'allowed_plan_ids' => ! empty($data['allowed_plan_ids']) ? array_values(array_map('intval', $data['allowed_plan_ids'])) : null,
            'expires_at' => $data['expires_at'] ?: null,
            'is_active' => true,
            'created_by' => $request->user()->id,
        ]);

        ActivityLogger::log('subscriptions', 'coupon.created', "Created coupon {$coupon->code}", $request->user(), $coupon, [], $request);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم إنشاء كوبون الخصم بنجاح.' : 'Coupon created successfully.');
    }

    public function toggle(Request $request, Coupon $coupon): RedirectResponse
    {
        $coupon->update(['is_active' => ! $coupon->is_active]);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم تحديث حالة الكوبون.' : 'Coupon status updated.');
    }

    public function destroy(Request $request, Coupon $coupon): RedirectResponse
    {
        $code = $coupon->code;
        $coupon->delete();

        ActivityLogger::log('subscriptions', 'coupon.deleted', "Deleted coupon {$code}", $request->user(), null, ['code' => $code], $request);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم حذف الكوبون.' : 'Coupon deleted.');
    }

    public function validateCode(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'plan_id' => ['required', 'exists:subscription_plans,id'],
        ]);

        $plan = SubscriptionPlan::findOrFail($data['plan_id']);
        $result = $this->service->validateCoupon($data['code'], $plan, $request->user());

        return response()->json([
            'valid' => $result['valid'],
            'message' => $result['message'],
            'original_price' => $result['original_price'] ?? (float) $plan->price,
            'discount_amount' => $result['discount_amount'] ?? 0,
            'final_price' => $result['final_price'] ?? (float) $plan->price,
            'currency' => $plan->currency,
        ], $result['valid'] ? 200 : 422);
    }
}
