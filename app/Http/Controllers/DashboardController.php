<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ContentAttachment;
use App\Models\ContentItem;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Curriculum;
use App\Models\CurriculumLesson;
use App\Models\CurriculumUnit;
use App\Models\Subscription;
use App\Models\User;
use App\Models\UserDevice;
use App\Services\FinanceService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(private readonly FinanceService $finance) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $canViewFinance = $user->hasPermission('finance.view');
        $financeSummary = $canViewFinance ? $this->finance->summary() : null;

        $stats = [
            'total_users' => $user->hasPermission('users.view') ? User::count() : null,
            'active_users' => $user->hasPermission('users.view') ? User::where('is_active', true)->count() : null,
            'pending_devices' => $user->hasPermission('devices.view')
                ? UserDevice::where('status', UserDevice::STATUS_PENDING)->count()
                : null,
            'my_devices' => $user->devices()->where('status', UserDevice::STATUS_APPROVED)->count(),
            'max_devices' => $user->max_devices,
            'two_factor_enabled' => $user->two_factor_confirmed_at !== null,

            // Subscriptions & Finance Row
            'active_subscriptions' => $user->hasPermission('subscriptions.view')
                ? Subscription::where('status', Subscription::STATUS_ACTIVE)->where('ends_at', '>', now())->count()
                : null,
            'pending_subscriptions' => $user->hasPermission('subscriptions.view')
                ? Subscription::where('status', Subscription::STATUS_PENDING)->count()
                : null,
            'net_revenue' => $financeSummary ? $financeSummary['net_revenue'] : null,
            'monthly_revenue' => $financeSummary ? $financeSummary['monthly_revenue'] : null,
            'pending_invoices' => $financeSummary ? $financeSummary['pending_invoices'] : null,
            'paid_invoices' => $financeSummary ? $financeSummary['paid_invoices'] : null,
            'active_coupons' => $user->hasPermission('coupons.view')
                ? Coupon::where('is_active', true)->count()
                : null,
            'coupon_redemptions' => $user->hasPermission('coupons.view')
                ? CouponRedemption::count()
                : null,

            // Educational Content Row
            'total_content' => $user->hasPermission('content.view') ? ContentItem::count() : null,
            'published_content' => ContentItem::where('status', ContentItem::STATUS_PUBLISHED)->count(),
            'in_review_content' => $user->hasPermission('content.view')
                ? ContentItem::where('status', ContentItem::STATUS_IN_REVIEW)->count()
                : null,
            'draft_content' => $user->hasPermission('content.view')
                ? ContentItem::where('status', ContentItem::STATUS_DRAFT)->count()
                : null,
            'total_curricula' => $user->hasPermission('content.view') ? Curriculum::count() : null,
            'total_units' => $user->hasPermission('content.view') ? CurriculumUnit::count() : null,
            'total_lessons' => $user->hasPermission('content.view') ? CurriculumLesson::count() : null,
            'total_attachments' => $user->hasPermission('content.view') ? ContentAttachment::count() : null,
            'my_bookmarks' => $user->bookmarkedContents()->count(),
        ];

        $recentLogs = $user->hasPermission('activity_logs.view')
            ? ActivityLog::with('actor:id,name,email')->latest('created_at')->limit(15)->get()
            : ActivityLog::where('actor_id', $user->id)->latest('created_at')->limit(10)->get();

        return Inertia::render('Dashboard', [
            'stats' => $stats,
            'recentLogs' => $recentLogs,
        ]);
    }
}
