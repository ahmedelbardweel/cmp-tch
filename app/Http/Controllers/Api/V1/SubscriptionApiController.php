<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SubscriptionApiController extends Controller
{
    public function __construct(private readonly SubscriptionService $service) {}

    public function plans(): JsonResponse
    {
        return response()->json([
            'plans' => SubscriptionPlan::where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function mySubscriptions(Request $request): JsonResponse
    {
        return response()->json([
            'active_subscription' => $request->user()->activeSubscription(),
            'active_subscriptions' => $request->user()->activeSubscriptions(),
            'history' => $request->user()->subscriptions()->with(['plan', 'coupon'])->latest()->get(),
        ]);
    }

    public function index(): JsonResponse
    {
        return response()->json(
            Subscription::with(['user:id,name,email', 'plan:id,name_ar,name_en', 'coupon:id,code'])->latest()->paginate(15)
        );
    }

    public function subscribe(Request $request): JsonResponse
    {
        $data = $request->validate([
            'plan_id' => ['required', 'exists:subscription_plans,id'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
            'subjects' => ['nullable', 'array', 'max:60'],
        ]);

        $plan = SubscriptionPlan::findOrFail($data['plan_id']);
        $result = $this->service->subscribe($request->user(), $plan, $data['coupon_code'] ?? null, $request->user(), $request, $data['subjects'] ?? []);

        return response()->json($result, $result['ok'] ? 201 : 422);
    }

    public function cancel(Request $request, Subscription $subscription): JsonResponse
    {
        if ($subscription->user_id !== $request->user()->id && ! $request->user()->hasPermission('subscriptions.manage')) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $this->service->cancel($subscription, $request->user(), $request);

        return response()->json(['message' => 'Subscription cancelled.', 'subscription' => $subscription->fresh()]);
    }

    public function storePlan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:120'],
            'name_en' => ['nullable', 'string', 'max:120'],
            'description_ar' => ['nullable', 'string', 'max:255'],
            'description_en' => ['nullable', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'max_devices' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $data['name_en'] = ($data['name_en'] ?? null) ?: $data['name_ar'];
        $plan = SubscriptionPlan::create([
            ...$data,
            'slug' => (Str::slug($data['name_en']) ?: 'plan').'-'.Str::lower(Str::random(4)),
            'currency' => 'SAR',
            'is_active' => true,
        ]);

        return response()->json(['plan' => $plan], 201);
    }
}
