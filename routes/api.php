<?php

use App\Http\Controllers\Api\V1\ActivityLogApiController;
use App\Http\Controllers\Api\V1\AuthApiController;
use App\Http\Controllers\Api\V1\CouponApiController;
use App\Http\Controllers\Api\V1\DeviceApiController;
use App\Http\Controllers\Api\V1\FinanceApiController;
use App\Http\Controllers\Api\V1\NewsApiController;
use App\Http\Controllers\Api\V1\NotificationApiController;
use App\Http\Controllers\Api\V1\ProfileApiController;
use App\Http\Controllers\Api\V1\RoleApiController;
use App\Http\Controllers\Api\V1\SubscriptionApiController;
use App\Http\Controllers\Api\V1\UserApiController;
use App\Http\Controllers\MailRunController;
use Illuminate\Support\Facades\Route;

// Sends waiting mail: called by the browser after a page is shown, and once a day by Vercel's cron (GET)
Route::match(['get', 'post'], '/mail/run', MailRunController::class)->middleware('throttle:120,1')->name('mail.run');

Route::prefix('v1')->group(function () {
    // Public Authentication API
    Route::prefix('auth')->middleware('throttle:30,1')->group(function () {
        Route::post('/register', [AuthApiController::class, 'register']);
        Route::post('/login', [AuthApiController::class, 'login']);
        Route::post('/forgot-password', [AuthApiController::class, 'forgotPassword']);
        Route::post('/reset-password', [AuthApiController::class, 'resetPassword']);
    });

    // Public Site News API
    Route::get('/news', [NewsApiController::class, 'index']);
    Route::get('/news/{slug}', [NewsApiController::class, 'show']);

    // Protected API (Bearer Token + Active Account + Approved Device + Permissions)
    Route::middleware(['api.auth', 'active'])->group(function () {
        Route::post('/auth/logout', [AuthApiController::class, 'logout']);
        Route::post('/auth/email/verification-notification', [AuthApiController::class, 'resendVerification']);

        Route::get('/profile', [ProfileApiController::class, 'show']);
    });

    Route::middleware(['api.auth', 'active', 'api.verified'])->group(function () {
        // Profile API
        Route::prefix('profile')->group(function () {
            Route::put('/', [ProfileApiController::class, 'update']);
            Route::put('/password', [ProfileApiController::class, 'updatePassword']);
            Route::put('/notifications', [ProfileApiController::class, 'updateNotifications']);
            Route::get('/devices', [ProfileApiController::class, 'devices']);
            Route::post('/devices/{device}/logout', [ProfileApiController::class, 'logoutDevice']);
        });

        // Users API
        Route::prefix('users')->group(function () {
            Route::get('/', [UserApiController::class, 'index'])->middleware('permission:users.view');
            Route::post('/', [UserApiController::class, 'store'])->middleware('permission:users.create');
            Route::get('/{user}', [UserApiController::class, 'show'])->middleware('permission:users.view');
            Route::put('/{user}', [UserApiController::class, 'update'])->middleware('permission:users.update');
            Route::delete('/{user}', [UserApiController::class, 'destroy'])->middleware('permission:users.delete');
            Route::patch('/{user}/toggle-status', [UserApiController::class, 'toggleStatus'])->middleware('permission:users.toggle_status');
            Route::put('/{user}/role', [UserApiController::class, 'assignRole'])->middleware('permission:users.assign_roles');
            Route::put('/{user}/permissions', [UserApiController::class, 'syncPermissions'])->middleware('permission:users.manage_permissions');
            Route::patch('/{user}/max-devices', [UserApiController::class, 'updateMaxDevices'])->middleware('permission:devices.manage');
        });

        // Roles & Permissions API
        Route::get('/roles', [RoleApiController::class, 'index'])->middleware('permission:roles.view');
        Route::get('/permissions', [RoleApiController::class, 'permissions'])->middleware('permission:roles.view');
        Route::put('/roles/{role}/permissions', [RoleApiController::class, 'updatePermissions'])->middleware('permission:roles.manage_permissions');

        // Device Management API
        Route::prefix('devices')->group(function () {
            Route::get('/', [DeviceApiController::class, 'index'])->middleware('permission:devices.view');
            Route::post('/{device}/approve', [DeviceApiController::class, 'approve'])->middleware('permission:devices.approve');
            Route::post('/{device}/reject', [DeviceApiController::class, 'reject'])->middleware('permission:devices.approve');
            Route::post('/{device}/block', [DeviceApiController::class, 'block'])->middleware('permission:devices.block');
            Route::post('/{device}/revoke', [DeviceApiController::class, 'revoke'])->middleware('permission:devices.block');
            Route::post('/{device}/logout', [DeviceApiController::class, 'remoteLogout'])->middleware('permission:devices.remote_logout');
        });

        // Activity Logs API
        Route::get('/activity-logs', [ActivityLogApiController::class, 'index'])->middleware('permission:activity_logs.view');

        // Subscriptions & Coupons API
        Route::get('/plans', [SubscriptionApiController::class, 'plans']);
        Route::post('/plans', [SubscriptionApiController::class, 'storePlan'])->middleware('permission:subscriptions.manage');
        Route::get('/subscriptions/me', [SubscriptionApiController::class, 'mySubscriptions']);
        Route::get('/subscriptions', [SubscriptionApiController::class, 'index'])->middleware('permission:subscriptions.view');
        // Activates a plan without payment, so staff only.
        Route::post('/subscriptions/subscribe', [SubscriptionApiController::class, 'subscribe'])->middleware('permission:subscriptions.manage');
        Route::post('/subscriptions/{subscription}/cancel', [SubscriptionApiController::class, 'cancel']);

        Route::post('/coupons/validate', [CouponApiController::class, 'validateCode']);
        Route::get('/coupons', [CouponApiController::class, 'index'])->middleware('permission:coupons.view');
        Route::post('/coupons', [CouponApiController::class, 'store'])->middleware('permission:coupons.manage');
        Route::patch('/coupons/{coupon}/toggle', [CouponApiController::class, 'toggle'])->middleware('permission:coupons.manage');
        Route::delete('/coupons/{coupon}', [CouponApiController::class, 'destroy'])->middleware('permission:coupons.manage');

        // Finance & Payment Gateways API
        Route::get('/finance/summary', [FinanceApiController::class, 'summary'])->middleware('permission:finance.view');
        Route::get('/finance/invoices', [FinanceApiController::class, 'invoices'])->middleware('permission:finance.view');
        Route::post('/finance/invoices/{invoice}/mark-paid', [FinanceApiController::class, 'markPaid'])->middleware('permission:finance.manage');
        Route::get('/finance/transactions', [FinanceApiController::class, 'transactions'])->middleware('permission:finance.view');
        Route::post('/finance/transactions/{transaction}/refund', [FinanceApiController::class, 'refund'])->middleware('permission:finance.manage');
        Route::get('/payment-gateways', [FinanceApiController::class, 'gateways'])->middleware('permission:payments.manage');
        Route::put('/payment-gateways/{gateway}', [FinanceApiController::class, 'updateGateway'])->middleware('permission:payments.manage');

        // Notifications API
        Route::get('/notifications/me', [NotificationApiController::class, 'myNotifications']);
        Route::post('/notifications/{notification}/read', [NotificationApiController::class, 'markRead']);
        Route::post('/notifications/read-all', [NotificationApiController::class, 'markAllRead']);
        Route::get('/notifications/broadcasts', [NotificationApiController::class, 'broadcasts'])->middleware('permission:notifications.manage');
        Route::post('/notifications/send', [NotificationApiController::class, 'send'])->middleware('permission:notifications.manage');

        // News Management API
        Route::post('/news', [NewsApiController::class, 'store'])->middleware('permission:news.manage');
        Route::put('/news/{newsPost}', [NewsApiController::class, 'update'])->middleware('permission:news.manage');
        Route::delete('/news/{newsPost}', [NewsApiController::class, 'destroy'])->middleware('permission:news.manage');
    });
});
