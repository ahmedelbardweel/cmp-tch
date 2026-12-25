<?php

namespace App\Services;

use App\Models\ContentAttachment;
use App\Models\ContentDownload;
use App\Models\ContentItem;
use App\Models\Role;
use App\Models\User;

class SubscriptionAccessService
{
    public function isStaff(User $user): bool
    {
        return $user->isAdmin() || $user->hasRole(Role::CONTENT_MANAGER);
    }

    /**
     * Check whether the user's plan allows accessing/downloading a given ContentItem.
     *
     * @return array{allowed: bool, code: ?string, message: ?string}
     */
    public function checkContentScope(User $user, ContentItem $item): array
    {
        if ($this->isStaff($user)) {
            return ['allowed' => true, 'code' => null, 'message' => null];
        }

        $isAr = app()->getLocale() === 'ar';
        $subscription = $user->activeSubscription();

        if (! $subscription || ! $subscription->plan) {
            return [
                'allowed' => false,
                'code' => 'no_subscription',
                'message' => $isAr
                    ? 'تحميل المرفقات يتطلب اشتراكاً نشطاً. يرجى اختيار باقة للمتابعة.'
                    : 'Downloading attachments requires an active subscription. Please choose a plan.',
            ];
        }

        $plan = $subscription->plan;

        if (! $plan->allowsStage((int) $item->educational_stage_id)) {
            return [
                'allowed' => false,
                'code' => 'stage_restricted',
                'message' => $isAr
                    ? 'باقتك الحالية لا تشمل هذه المرحلة التعليمية. يمكنك ترقية باقتك للوصول إليها.'
                    : 'Your current plan does not cover this educational stage. Upgrade your plan to access it.',
            ];
        }

        if (! $plan->allowsSubject((int) $item->subject_id)) {
            return [
                'allowed' => false,
                'code' => 'subject_restricted',
                'message' => $isAr
                    ? 'باقتك الحالية لا تشمل هذه المادة الدراسية. يمكنك ترقية باقتك للوصول إليها.'
                    : 'Your current plan does not cover this subject. Upgrade your plan to access it.',
            ];
        }

        if (! $plan->allowsContentType((int) $item->content_type_id)) {
            return [
                'allowed' => false,
                'code' => 'content_type_restricted',
                'message' => $isAr
                    ? 'باقتك الحالية لا تشمل هذا النوع من المحتوى. يمكنك ترقية باقتك للوصول إليه.'
                    : 'Your current plan does not include this content type. Upgrade your plan to unlock it.',
            ];
        }

        return ['allowed' => true, 'code' => null, 'message' => null];
    }

    /**
     * Check scope + download quota (daily/monthly). Re-downloading the same file is always free.
     *
     * @return array{allowed: bool, code: ?string, message: ?string, is_redownload?: bool}
     */
    public function checkAttachmentDownload(User $user, ContentAttachment $attachment): array
    {
        if ($this->isStaff($user)) {
            return ['allowed' => true, 'code' => null, 'message' => null, 'is_redownload' => false];
        }

        $attachment->loadMissing('contentItem');
        $scope = $this->checkContentScope($user, $attachment->contentItem);
        if (! $scope['allowed']) {
            return $scope;
        }

        // Re-downloading a file previously downloaded by this user does not consume quota
        $alreadyDownloaded = ContentDownload::where('user_id', $user->id)
            ->where('content_attachment_id', $attachment->id)
            ->exists();

        if ($alreadyDownloaded) {
            return ['allowed' => true, 'code' => null, 'message' => null, 'is_redownload' => true];
        }

        $plan = $user->activeSubscription()->plan;
        $isAr = app()->getLocale() === 'ar';

        if ($plan->daily_download_limit !== null) {
            $todayCount = ContentDownload::where('user_id', $user->id)
                ->where('downloaded_at', '>=', now()->startOfDay())
                ->count();

            if ($todayCount >= $plan->daily_download_limit) {
                return [
                    'allowed' => false,
                    'code' => 'daily_limit_reached',
                    'message' => $isAr
                        ? "وصلت للحد اليومي للتحميل ({$plan->daily_download_limit} ملفات). يمكنك الترقية لباقة أعلى أو المحاولة غداً."
                        : "You reached your daily download limit ({$plan->daily_download_limit} files). Upgrade your plan or try again tomorrow.",
                ];
            }
        }

        if ($plan->monthly_download_limit !== null) {
            $monthCount = ContentDownload::where('user_id', $user->id)
                ->where('downloaded_at', '>=', now()->startOfMonth())
                ->count();

            if ($monthCount >= $plan->monthly_download_limit) {
                return [
                    'allowed' => false,
                    'code' => 'monthly_limit_reached',
                    'message' => $isAr
                        ? "وصلت للحد الشهري للتحميل ({$plan->monthly_download_limit} ملف). يمكنك ترقية باقتك لفتح تحميلات إضافية."
                        : "You reached your monthly download limit ({$plan->monthly_download_limit} files). Upgrade your plan for more downloads.",
                ];
            }
        }

        return ['allowed' => true, 'code' => null, 'message' => null, 'is_redownload' => false];
    }

    public function recordDownload(User $user, ContentAttachment $attachment): void
    {
        if ($this->isStaff($user)) {
            return;
        }

        $exists = ContentDownload::where('user_id', $user->id)
            ->where('content_attachment_id', $attachment->id)
            ->exists();

        if (! $exists) {
            ContentDownload::create([
                'user_id' => $user->id,
                'content_attachment_id' => $attachment->id,
                'content_item_id' => $attachment->content_item_id,
                'downloaded_at' => now(),
            ]);
        }
    }

    public function summaryForUser(User $user): array
    {
        if ($this->isStaff($user)) {
            return [
                'is_staff' => true,
                'has_active_subscription' => true,
                'allow_weekly_distribution' => true,
            ];
        }

        $sub = $user->activeSubscription();
        if (! $sub || ! $sub->plan) {
            return [
                'is_staff' => false,
                'has_active_subscription' => false,
                'allow_weekly_distribution' => true,
            ];
        }

        $plan = $sub->plan;
        $dailyUsed = ContentDownload::where('user_id', $user->id)
            ->where('downloaded_at', '>=', now()->startOfDay())
            ->count();
        $monthlyUsed = ContentDownload::where('user_id', $user->id)
            ->where('downloaded_at', '>=', now()->startOfMonth())
            ->count();

        return [
            'is_staff' => false,
            'has_active_subscription' => true,
            'plan_name_ar' => $plan->name_ar,
            'plan_name_en' => $plan->name_en,
            'ends_at' => $sub->ends_at?->toDateString(),
            'max_devices' => $plan->max_devices,
            'allowed_stage_ids' => $plan->allowed_stage_ids ?: [],
            'allowed_subject_ids' => $plan->allowed_subject_ids ?: [],
            'allowed_content_type_ids' => $plan->allowed_content_type_ids ?: [],
            'daily_limit' => $plan->daily_download_limit,
            'daily_used' => $dailyUsed,
            'daily_remaining' => $plan->daily_download_limit !== null ? max(0, $plan->daily_download_limit - $dailyUsed) : null,
            'monthly_limit' => $plan->monthly_download_limit,
            'monthly_used' => $monthlyUsed,
            'monthly_remaining' => $plan->monthly_download_limit !== null ? max(0, $plan->monthly_download_limit - $monthlyUsed) : null,
            'allow_weekly_distribution' => (bool) $plan->allow_weekly_distribution,
        ];
    }
}
