<?php

namespace App\Services;

use App\Models\ContentAttachment;
use App\Models\ContentDownload;
use App\Models\ContentItem;
use App\Models\CourseLesson;
use App\Models\ProfessionalCourse;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use App\Support\AccessColumns;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Support\Collection;

class SubscriptionAccessService
{
    public function __construct(private readonly FreeContent $free) {}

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

        if ($this->free->isFree($item)) {
            return ['allowed' => true, 'code' => null, 'message' => null];
        }

        $isAr = app()->getLocale() === 'ar';
        $subscriptions = $this->contentSubscriptions($user);

        if ($subscriptions->contains(fn (Subscription $s) => $s->allowsContentItem($item))) {
            return ['allowed' => true, 'code' => null, 'message' => null];
        }

        if ($subscriptions->isEmpty()) {
            return [
                'allowed' => false,
                'code' => 'no_subscription',
                'message' => $isAr
                    ? 'تحميل الملفات يتطلب اشتراكاً نشطاً. يرجى اختيار باقة للمتابعة.'
                    : 'Downloading attachments requires an active subscription. Please choose a plan.',
            ];
        }

        if (! $subscriptions->contains(fn (Subscription $s) => $s->plan->allowsStage((int) $item->educational_stage_id))) {
            return [
                'allowed' => false,
                'code' => 'stage_restricted',
                'message' => $isAr
                    ? 'باقتك الحالية لا تشمل هذه المرحلة التعليمية. يمكنك ترقية باقتك للوصول إليها.'
                    : 'Your current plan does not cover this educational stage. Upgrade your plan to access it.',
            ];
        }

        if (! $subscriptions->contains(fn (Subscription $s) => $s->plan->allowsGrade((int) $item->grade_id)
            && $s->plan->allowsSubject((int) $item->subject_id)
            && $s->allowsSubject((int) $item->grade_id, (int) $item->subject_id, $item->academic_track_id))) {
            return [
                'allowed' => false,
                'code' => 'subject_restricted',
                'message' => $isAr
                    ? 'اشتراكك الحالي لا يشمل هذا المقرر. يمكنك إضافته باشتراك جديد دون أن يتأثر اشتراكك الحالي.'
                    : 'Your subscription does not include this subject. You can add it without affecting your current one.',
            ];
        }

        return [
            'allowed' => false,
            'code' => 'content_type_restricted',
            'message' => $isAr
                ? 'باقتك الحالية لا تشمل هذا النوع من الملفات. يمكنك ترقية باقتك للوصول إليه.'
                : 'Your current plan does not include this content type. Upgrade your plan to unlock it.',
        ];
    }

    /** @return Collection<int, Subscription> the active ones that include files, not only courses */
    public function contentSubscriptions(User $user): Collection
    {
        return $user->activeSubscriptions()->filter(fn (Subscription $s) => $s->plan?->coversContent())->values();
    }

    /**
     * Adds can_download and is_free to files shown in a list, without asking about each one.
     *
     * @param  Collection<int, ContentItem>  $items
     */
    public function markDownloadable(User $user, Collection $items): Collection
    {
        if ($items->isEmpty()) {
            return $items;
        }

        $isStaff = $this->isStaff($user);
        $subscriptions = $isStaff ? collect() : $this->contentSubscriptions($user);
        $free = $this->free->freeIds($items);

        return $items->each(function (ContentItem $item) use ($isStaff, $subscriptions, $free) {
            $isFree = in_array($item->id, $free, true);
            $item->setAttribute('is_free', $isFree);
            $item->setAttribute('can_download', $isStaff || $isFree || $subscriptions->contains(fn (Subscription $s) => $s->allowsContentItem($item)));
        });
    }

    /**
     * Answers for many courses with one query.
     *
     * @return Closure(ProfessionalCourse): bool
     */
    public function courseCheck(User $user): Closure
    {
        $isStaff = $this->isStaff($user) || $user->hasPermission('content.view');
        $subscriptions = $isStaff ? collect() : $user->activeSubscriptions();

        return fn (ProfessionalCourse $course) => $isStaff
            || $course->is_free
            || $subscriptions->contains(fn (Subscription $s) => $s->allowsCourse($course->id));
    }

    public function canOpenLesson(User $user, CourseLesson $lesson): bool
    {
        return $lesson->is_free || $lesson->standard?->is_free || ($lesson->course && $this->courseCheck($user)($lesson->course));
    }

    /**
     * Check scope + download quota (daily/monthly). Re-downloading the same file is always free.
     *
     * @return array{allowed: bool, code: ?string, message: ?string, is_redownload?: bool, subscription_id?: ?int}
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

        if ($this->free->isFree($attachment->contentItem)) {
            return ['allowed' => true, 'code' => null, 'message' => null, 'is_redownload' => true];
        }

        // Re-downloading a file previously downloaded by this user does not consume quota
        $alreadyDownloaded = ContentDownload::where('user_id', $user->id)
            ->where('content_attachment_id', $attachment->id)
            ->exists();

        if ($alreadyDownloaded) {
            return ['allowed' => true, 'code' => null, 'message' => null, 'is_redownload' => true];
        }

        // Each subscription has its own limit; one bought ahead is used only when nothing current covers the file
        $covering = $this->contentSubscriptions($user)->filter(fn (Subscription $s) => $s->allowsContentItem($attachment->contentItem));
        $started = $covering->filter(fn (Subscription $s) => ! $s->starts_at?->isFuture());
        $refusal = null;

        foreach ($started->isNotEmpty() ? $started : $covering as $subscription) {
            $refusal = $this->limitReached($user, $subscription);
            if ($refusal === null) {
                return ['allowed' => true, 'code' => null, 'message' => null, 'is_redownload' => false, 'subscription_id' => $subscription->id];
            }
        }

        return $refusal;
    }

    /** @return ?array{allowed: bool, code: string, message: string} null when another file can be downloaded */
    private function limitReached(User $user, Subscription $subscription): ?array
    {
        $isAr = app()->getLocale() === 'ar';
        $plan = $subscription->plan;

        if ($plan->daily_download_limit !== null
            && $this->downloadsSince($user, $subscription, now()->startOfDay()) >= $plan->daily_download_limit) {
            return [
                'allowed' => false,
                'code' => 'daily_limit_reached',
                'message' => $isAr
                    ? "وصلت للحد اليومي للتحميل ({$plan->daily_download_limit} ملفات). يمكنك الترقية لباقة أعلى أو المحاولة غداً."
                    : "You reached your daily download limit ({$plan->daily_download_limit} files). Upgrade your plan or try again tomorrow.",
            ];
        }

        if ($plan->monthly_download_limit !== null
            && $this->downloadsSince($user, $subscription, now()->startOfMonth()) >= $plan->monthly_download_limit) {
            return [
                'allowed' => false,
                'code' => 'monthly_limit_reached',
                'message' => $isAr
                    ? "وصلت للحد الشهري للتحميل ({$plan->monthly_download_limit} ملف). يمكنك ترقية باقتك لفتح تحميلات إضافية."
                    : "You reached your monthly download limit ({$plan->monthly_download_limit} files). Upgrade your plan for more downloads.",
            ];
        }

        return null;
    }

    /** Downloads made before each one was linked to a subscription count for all of them. */
    private function downloadsSince(User $user, Subscription $subscription, CarbonInterface $since): int
    {
        return ContentDownload::where('user_id', $user->id)
            ->where('downloaded_at', '>=', $since)
            ->when(AccessColumns::ready(), fn ($q) => $q
                ->where(fn ($w) => $w->where('subscription_id', $subscription->id)->orWhereNull('subscription_id')))
            ->count();
    }

    /** @param  array<string, mixed>  $check  the answer of checkAttachmentDownload */
    public function recordDownload(User $user, ContentAttachment $attachment, array $check): void
    {
        // Free files, repeated downloads and staff do not use up a limit
        if ($this->isStaff($user) || ($check['is_redownload'] ?? false)) {
            return;
        }

        ContentDownload::create([
            'user_id' => $user->id,
            'content_attachment_id' => $attachment->id,
            'content_item_id' => $attachment->content_item_id,
            'downloaded_at' => now(),
            ...(AccessColumns::ready() ? ['subscription_id' => $check['subscription_id'] ?? null] : []),
        ]);
    }
}
