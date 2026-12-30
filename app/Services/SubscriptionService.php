<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Curriculum;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Support\AccessColumns;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SubscriptionService
{
    /**
     * Validate a coupon code against a plan and user.
     *
     * @return array{valid: bool, message: string, coupon?: Coupon, original_price?: float, discount_amount?: float, final_price?: float}
     */
    public function validateCoupon(string $rawCode, SubscriptionPlan $plan, ?User $user = null): array
    {
        $isAr = app()->getLocale() === 'ar';
        $code = strtoupper(trim($rawCode));

        $coupon = Coupon::where('code', $code)->first();

        if (! $coupon || ! $coupon->is_active) {
            return ['valid' => false, 'message' => $isAr ? 'كود الخصم غير صالح أو غير مفعل.' : 'Coupon code is invalid or inactive.'];
        }

        if ($coupon->starts_at && $coupon->starts_at->isFuture()) {
            return ['valid' => false, 'message' => $isAr ? 'لم يبدأ وقت استخدام هذا الكوبون بعد.' : 'This coupon is not active yet.'];
        }

        if ($coupon->expires_at && $coupon->expires_at->isPast()) {
            return ['valid' => false, 'message' => $isAr ? 'انتهت صلاحية كود الخصم.' : 'This coupon has expired.'];
        }

        if ($coupon->max_uses !== null && $coupon->used_count >= $coupon->max_uses) {
            return ['valid' => false, 'message' => $isAr ? 'تم استنفاد الحد الأقصى لاستخدام هذا الكوبون.' : 'This coupon has reached its usage limit.'];
        }

        if (! $coupon->appliesToPlan((int) $plan->id)) {
            return [
                'valid' => false,
                'message' => $isAr
                    ? 'هذا الكوبون غير مخصص لهذه الباقة.'
                    : 'This coupon does not apply to the selected plan.',
            ];
        }

        $originalPrice = (float) $plan->price;

        if ($coupon->min_amount !== null && $originalPrice < (float) $coupon->min_amount) {
            return [
                'valid' => false,
                'message' => $isAr
                    ? "الحد الأدنى لاستخدام هذا الكوبون هو {$coupon->min_amount} {$plan->currency}."
                    : "Minimum order amount for this coupon is {$coupon->min_amount} {$plan->currency}.",
            ];
        }

        $alreadyUsed = $user
            ? CouponRedemption::where('coupon_id', $coupon->id)
                ->where('user_id', $user->id)
                ->exists()
            : false;

        if ($alreadyUsed) {
            return ['valid' => false, 'message' => $isAr ? 'لقد استخدمت هذا الكوبون مسبقاً.' : 'You have already redeemed this coupon.'];
        }

        $discount = $coupon->calculateDiscount($originalPrice);
        $finalPrice = max(0, round($originalPrice - $discount, 2));

        return [
            'valid' => true,
            'message' => $isAr ? 'تم تطبيق كود الخصم بنجاح.' : 'Coupon applied successfully.',
            'coupon' => $coupon,
            'original_price' => $originalPrice,
            'discount_amount' => $discount,
            'final_price' => $finalPrice,
        ];
    }

    /**
     * Checks the subjects picked for a plan that is sold by number of subjects.
     *
     * @param  array<int, array<string, mixed>>  $subjects
     * @return array{ok: bool, message: string, subjects: ?list<array<string, ?int>>}
     */
    public function chooseSubjects(SubscriptionPlan $plan, array $subjects): array
    {
        if (! $plan->subjects_limit || ! $plan->coversContent()) {
            return ['ok' => true, 'message' => '', 'subjects' => null];
        }

        $isAr = app()->getLocale() === 'ar';
        $rows = collect($subjects)
            ->map(fn ($row) => [
                'grade_id' => (int) ($row['grade_id'] ?? 0),
                'subject_id' => (int) ($row['subject_id'] ?? 0),
                'academic_track_id' => ((int) ($row['academic_track_id'] ?? 0)) ?: null,
            ])
            ->unique(fn ($row) => implode('-', $row))
            ->sortBy(fn ($row) => implode('-', $row))
            ->values();

        $allowed = $rows->every(function (array $row) use ($plan) {
            $stageId = Curriculum::where($row)->value('educational_stage_id');

            return $stageId
                && $plan->allowsStage((int) $stageId)
                && $plan->allowsGrade($row['grade_id'])
                && $plan->allowsSubject($row['subject_id']);
        });

        $message = match (true) {
            $rows->isEmpty() => $isAr ? 'اختر مقرراتك أولاً لإكمال الاشتراك.' : 'Choose your subjects first.',
            $rows->count() > $plan->subjects_limit => $isAr
                ? "عدد المقررات المسموح في هذه الباقة: {$plan->subjects_limit}."
                : "This plan allows {$plan->subjects_limit} subjects.",
            ! $allowed => $isAr ? 'أحد المقررات المختارة غير متاح في هذه الباقة.' : 'One of the chosen subjects is not part of this plan.',
            default => '',
        };

        return ['ok' => $message === '', 'message' => $message, 'subjects' => $rows->all()];
    }

    /**
     * What this purchase includes, stored with it so later changes to the plan do not affect it.
     *
     * @return array<string, mixed>
     */
    public function bought(SubscriptionPlan $plan, ?array $subjects): array
    {
        return AccessColumns::ready() ? [
            'chosen_subjects' => $subjects,
            'includes_courses' => $plan->includes_courses ?? true,
            'allowed_course_ids' => $plan->allowed_course_ids,
        ] : [];
    }

    /**
     * Starts a paid subscription. Other subscriptions stay as they are;
     * buying the same plan for the same subjects again adds its days after the current end.
     */
    public function activate(Subscription $subscription): void
    {
        $user = $subscription->user;
        $plan = $subscription->plan;

        $current = $user->activeSubscriptions()
            ->filter(fn (Subscription $other) => $other->id !== $subscription->id
                && $other->plan_id === $subscription->plan_id
                && $other->chosen_subjects == $subscription->chosen_subjects)
            ->max('ends_at');
        $start = $current ?? now();

        $subscription->update([
            'status' => Subscription::STATUS_ACTIVE,
            'starts_at' => $start,
            'ends_at' => $start->copy()->addDays($plan?->duration_days ?? 30),
            'cancelled_at' => null,
        ]);

        if ($plan && $plan->max_devices > $user->max_devices) {
            $user->update(['max_devices' => $plan->max_devices]);
        }
    }

    /**
     * @return array{ok: bool, message: string, subscription?: Subscription}
     */
    public function subscribe(
        User $user,
        SubscriptionPlan $plan,
        ?string $couponCode,
        User $actor,
        Request $request,
        array $subjects = [],
    ): array {
        $isAr = app()->getLocale() === 'ar';

        if (! $plan->is_active) {
            return ['ok' => false, 'message' => $isAr ? 'هذه الباقة غير متاحة حالياً.' : 'This plan is currently unavailable.'];
        }

        $choice = $this->chooseSubjects($plan, $subjects);
        if (! $choice['ok']) {
            return $choice;
        }

        $originalPrice = (float) $plan->price;
        $discountAmount = 0.0;
        $finalPrice = $originalPrice;
        $coupon = null;

        if ($couponCode && trim($couponCode) !== '') {
            $check = $this->validateCoupon($couponCode, $plan, $user);
            if (! $check['valid']) {
                return ['ok' => false, 'message' => $check['message']];
            }
            $coupon = $check['coupon'];
            $discountAmount = $check['discount_amount'];
            $finalPrice = $check['final_price'];
        }

        $subscription = DB::transaction(function () use ($user, $plan, $coupon, $originalPrice, $discountAmount, $finalPrice, $choice) {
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
                ...$this->bought($plan, $choice['subjects']),
            ]);
            $this->activate($sub);

            if ($coupon) {
                $coupon->increment('used_count');
                CouponRedemption::create([
                    'coupon_id' => $coupon->id,
                    'user_id' => $user->id,
                    'subscription_id' => $sub->id,
                    'discount_amount' => $discountAmount,
                    'redeemed_at' => now(),
                ]);
            }

            return $sub;
        });

        app(FinanceService::class)->recordSubscriptionPayment(
            subscription: $subscription,
            gatewayCode: (string) $request->input('payment_method', 'manual'),
            actor: $actor,
            request: $request,
        );

        ActivityLogger::log(
            category: 'subscriptions',
            action: 'subscription.created',
            description: "Subscribed {$user->email} to {$plan->name_en} ({$finalPrice} {$plan->currency})",
            actor: $actor,
            target: $user,
            metadata: [
                'plan' => $plan->slug,
                'coupon' => $coupon?->code,
                'original_price' => $originalPrice,
                'discount_amount' => $discountAmount,
                'final_price' => $finalPrice,
            ],
            request: $request,
        );

        return [
            'ok' => true,
            'message' => $isAr ? 'تم تفعيل الاشتراك بنجاح.' : 'Subscription activated successfully.',
            'subscription' => $subscription->load(['plan', 'coupon']),
        ];
    }

    public function cancel(Subscription $subscription, User $actor, Request $request): void
    {
        $subscription->update([
            'status' => Subscription::STATUS_CANCELLED,
            'cancelled_at' => now(),
        ]);

        ActivityLogger::log(
            category: 'subscriptions',
            action: 'subscription.cancelled',
            description: "Cancelled subscription #{$subscription->id} for {$subscription->user->email}",
            actor: $actor,
            target: $subscription->user,
            metadata: ['subscription_id' => $subscription->id],
            request: $request,
        );
    }
}
