<?php

namespace App\Http\Controllers;

use App\Models\ContentItem;
use App\Models\ContentType;
use App\Models\EducationalStage;
use App\Models\PaymentGateway;
use App\Models\ProfessionalCourse;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Services\ActivityLogger;
use App\Services\PendingPayments;
use App\Services\SubjectBrowser;
use App\Services\SubscriptionService;
use App\Support\AccessColumns;
use App\Support\Words;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class SubscriptionController extends Controller
{
    public function __construct(
        private readonly SubscriptionService $service,
        private readonly SubjectBrowser $browser,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        app(PendingPayments::class)->forUser($user, $request);
        $canManage = $user->hasPermission('subscriptions.manage');
        $canViewAll = $user->hasPermission('subscriptions.view');

        $plansQuery = SubscriptionPlan::query()->orderBy('sort_order')->orderBy('price');
        if (! $canManage) {
            $plansQuery->where('is_active', true);
        }

        return Inertia::render('Subscriptions/Index', [
            'plans' => $plansQuery->get(),
            'activeGateways' => PaymentGateway::where('is_active', true)
                ->orderBy('sort_order')
                ->get(['id', 'code', 'name_ar', 'name_en', 'mode']),
            'activeSubscriptions' => $user->activeSubscriptions(),
            'stages' => EducationalStage::with('grades:id,educational_stage_id,name_ar,name_en')->orderBy('sort_order')->get(['id', 'name_ar', 'name_en']),
            'available' => $this->browser->availableSubjects(),
            'courses' => ProfessionalCourse::when(! $canManage, fn ($q) => $q->where('is_published', true))
                ->orderBy('sort_order')->latest('id')->get(['id', 'title_ar', 'title_en']),
            'subjects' => Subject::where('is_active', true)->orderBy('name_ar')->get(['id', 'name_ar', 'name_en']),
            'contentTypes' => ContentType::ordered(activeOnly: true),
            // Services with some free files, for the comparison of free and paid
            'partlyFree' => AccessColumns::ready() ? ContentItem::where('status', ContentItem::STATUS_PUBLISHED)->where('free_access', true)->distinct()->pluck('content_type_id') : [],
        ]);
    }

    public function history(Request $request): Response
    {
        $user = $request->user();
        $canViewAll = $user->hasPermission('subscriptions.view');

        $query = Subscription::query()
            ->with(['user:id,name,email', 'plan:id,name_ar,name_en,duration_days', 'coupon:id,code']);

        if (! $canViewAll) {
            $query->where('user_id', $user->id);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search, $canViewAll) {
                $q->whereHas('plan', fn ($p) => $p->where('name_ar', 'like', Words::like($search))->orWhere('name_en', 'like', Words::like($search)));
                if ($canViewAll) {
                    $q->orWhereHas('user', fn ($u) => $u->where('name', 'like', Words::like($search))->orWhere('email', 'like', Words::like($search)));
                }
            });
        }

        return Inertia::render('Subscriptions/History', [
            'subscriptions' => $query->latest()->paginate(12)->withQueryString(),
            'canViewAll' => $canViewAll,
            'filters' => $request->only(['status', 'search']),
        ]);
    }

    public function subscribe(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'plan_id' => ['required', 'exists:subscription_plans,id'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
            'subjects' => ['nullable', 'array', 'max:60'],
        ]);

        $plan = SubscriptionPlan::findOrFail($data['plan_id']);
        $result = $this->service->subscribe($request->user(), $plan, $data['coupon_code'] ?? null, $request->user(), $request, $data['subjects'] ?? []);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function cancel(Request $request, Subscription $subscription): RedirectResponse
    {
        $user = $request->user();
        abort_unless($subscription->user_id === $user->id || $user->hasPermission('subscriptions.manage'), 403);

        $this->service->cancel($subscription, $user, $request);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم إلغاء الاشتراك.' : 'Subscription cancelled.');
    }

    public function storePlan(Request $request): RedirectResponse
    {
        $data = $this->validatePlan($request);

        $plan = SubscriptionPlan::create([
            ...$data,
            'slug' => (Str::slug($data['name_en']) ?: 'plan').'-'.Str::lower(Str::random(4)),
            'currency' => 'SAR',
            'is_active' => true,
        ]);

        ActivityLogger::log('subscriptions', 'plan.created', "Created subscription plan {$plan->name_ar}", $request->user(), $plan, [], $request);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم إضافة الباقة بنجاح.' : 'Plan created successfully.');
    }

    public function updatePlan(Request $request, SubscriptionPlan $plan): RedirectResponse
    {
        $data = $this->validatePlan($request);
        $plan->update($data);

        ActivityLogger::log('subscriptions', 'plan.updated', "Updated subscription plan {$plan->name_ar}", $request->user(), $plan, [], $request);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم تحديث إعدادات الباقة بنجاح.' : 'Plan updated successfully.');
    }

    private function validatePlan(Request $request): array
    {
        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:120'],
            'name_en' => ['nullable', 'string', 'max:120'],
            'description_ar' => ['nullable', 'string', 'max:255'],
            'description_en' => ['nullable', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'max_devices' => ['required', 'integer', 'min:1', 'max:50'],
            'covers_content' => ['boolean'],
            'subjects_limit' => ['nullable', 'integer', 'min:1', 'max:60'],
            'allowed_grade_ids' => ['nullable', 'array'],
            'allowed_grade_ids.*' => ['integer', 'exists:grades,id'],
            'includes_courses' => ['boolean'],
            'allowed_course_ids' => ['nullable', 'array'],
            'allowed_course_ids.*' => ['integer', 'exists:professional_courses,id'],
            'allowed_stage_ids' => ['nullable', 'array'],
            'allowed_stage_ids.*' => ['integer', 'exists:educational_stages,id'],
            'allowed_subject_ids' => ['nullable', 'array'],
            'allowed_subject_ids.*' => ['integer', 'exists:subjects,id'],
            'allowed_content_type_ids' => ['nullable', 'array'],
            'allowed_content_type_ids.*' => ['integer', 'exists:content_types,id'],
            'daily_download_limit' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'monthly_download_limit' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'allow_weekly_distribution' => ['boolean'],
        ]);

        $coversContent = (bool) ($data['covers_content'] ?? true);
        $includesCourses = (bool) ($data['includes_courses'] ?? true);
        if (! $coversContent && ! $includesCourses) {
            throw ValidationException::withMessages([
                'covers_content' => app()->getLocale() === 'ar' ? 'اختر ما تشمله الباقة: ملفات المواد أو الرخصة المهنية أو كليهما.' : 'Choose what the plan includes: files, courses or both.',
            ]);
        }
        $ids = fn (string $key) => ! empty($data[$key]) ? array_values(array_map('intval', $data[$key])) : null;

        return [
            ...(AccessColumns::ready() ? [
                'covers_content' => $coversContent,
                'subjects_limit' => $coversContent ? (($data['subjects_limit'] ?? null) ?: null) : null,
                'allowed_grade_ids' => $ids('allowed_grade_ids'),
                'includes_courses' => $includesCourses,
                'allowed_course_ids' => $includesCourses ? $ids('allowed_course_ids') : null,
            ] : []),
            'name_ar' => $data['name_ar'],
            'name_en' => ($data['name_en'] ?? null) ?: $data['name_ar'],
            'description_ar' => ($data['description_ar'] ?? null) ?: null,
            'description_en' => ($data['description_en'] ?? null) ?: null,
            'price' => $data['price'],
            'duration_days' => $data['duration_days'],
            'max_devices' => $data['max_devices'],
            'allowed_stage_ids' => $ids('allowed_stage_ids'),
            'allowed_subject_ids' => $ids('allowed_subject_ids'),
            'allowed_content_type_ids' => $ids('allowed_content_type_ids'),
            'daily_download_limit' => ($data['daily_download_limit'] ?? null) ?: null,
            'monthly_download_limit' => ($data['monthly_download_limit'] ?? null) ?: null,
            'allow_weekly_distribution' => (bool) ($data['allow_weekly_distribution'] ?? true),
        ];
    }

    public function togglePlan(Request $request, SubscriptionPlan $plan): RedirectResponse
    {
        $plan->update(['is_active' => ! $plan->is_active]);

        ActivityLogger::log('subscriptions', 'plan.toggled', "Toggled plan {$plan->name_ar}", $request->user(), $plan, ['is_active' => $plan->is_active], $request);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم تحديث حالة الباقة.' : 'Plan status updated.');
    }
}
