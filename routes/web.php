<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\ApiDocsController;
use App\Http\Controllers\AvatarController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ContactMessageController;
use App\Http\Controllers\ContentAttachmentController;
use App\Http\Controllers\ContentItemController;
use App\Http\Controllers\CouponController;
use App\Http\Controllers\CourseStandardController;
use App\Http\Controllers\CurriculumController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ContentResetController;
use App\Http\Controllers\DatabaseUpdateController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\EducationalSettingsController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\GoogleSettingsController;
use App\Http\Controllers\GoogleSignInController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProblemReportController;
use App\Http\Controllers\ProfessionalCourseController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\R2UploadController;
use App\Http\Controllers\RegistrationOtpController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\ServiceFolderController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\StoreAdminController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\StoreSwitchController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\TeacherLibraryController;
use App\Http\Controllers\TeacherReviewController;
use App\Http\Controllers\TeacherStartController;
use App\Http\Controllers\TourController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VisitController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', [LandingController::class, 'show'])->name('home');
Route::get('/plans', [LandingController::class, 'plans'])->name('home.plans');
Route::get('/licence', [LandingController::class, 'licence'])->name('home.licence');
Route::get('/about', [LandingController::class, 'about'])->name('home.about');
Route::get('/media/{path}', MediaController::class)->where('path', '.*')->name('media');
Route::post('/contact', [ContactMessageController::class, 'store'])->middleware('throttle:10,1,contact')->name('contact.store');
Route::post('/reviews', [TeacherReviewController::class, 'submitByVisitor'])->middleware('throttle:5,10,review')->name('reviews.visitor');
Route::post('/coupons/preview', [CouponController::class, 'validateCode'])->middleware('throttle:30,1,coupon-preview')->name('coupons.preview');

Route::get('/design-system', function () {
    return Inertia::render('DesignSystem');
})->name('design-system');

// The site had a news page; its old links go to the home page
Route::redirect('/news/{slug?}', '/');

// Students read and download without an account
Route::prefix('students')->group(function () {
    Route::get('/', [StudentController::class, 'index'])->name('students.index');
    Route::get('/files/{attachment}', [StudentController::class, 'download'])->middleware('throttle:60,1,student-files')->name('students.download');
});

// The page says that someone is here, for the numbers of visits
Route::post('/present', [VisitController::class, 'store'])->middleware('throttle:120,1,present')->name('visits.store');

// Public Digital Store (Guest & Authenticated Checkout)
Route::prefix('store')->group(function () {
    Route::get('/', [StoreController::class, 'index'])->middleware('store.open')->name('store.index');
    Route::get('/orders/{token}', [StoreController::class, 'showOrder'])->name('store.orders.show');
    Route::match(['get', 'post'], '/orders/{token}/callback', [StoreController::class, 'callback'])->middleware('throttle:30,1,store-callback')->name('store.orders.callback');
    Route::get('/orders/{token}/download', [StoreController::class, 'download'])->middleware('throttle:30,1,store-download')->name('store.orders.download');
    Route::post('/{product}/checkout', [StoreController::class, 'checkout'])->middleware(['store.open', 'throttle:15,1,store-checkout'])->name('store.checkout');
    Route::get('/{slug}', [StoreController::class, 'show'])->middleware('store.open')->name('store.show');
});

// Pre-registration Email OTP verification (guest only)
Route::middleware('guest')->group(function () {
    Route::post('/register/otp/send', [RegistrationOtpController::class, 'sendOtp'])->middleware('throttle:10,1,otp-send')->name('register.otp.send');
    Route::post('/register/otp/verify', [RegistrationOtpController::class, 'verifyAndRegister'])->middleware('throttle:20,1,otp-verify')->name('register.otp.verify');

    // Teachers sign in or register with their Google account
    Route::get('/auth/google', [GoogleSignInController::class, 'redirect'])->middleware('throttle:20,1,google')->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleSignInController::class, 'callback'])->middleware('throttle:20,1,google-callback')->name('google.callback');
    Route::get('/register/google', [GoogleSignInController::class, 'create'])->name('google.register');
    Route::post('/register/google', [GoogleSignInController::class, 'store'])->middleware('throttle:20,1,google-register')->name('google.register.store');
});

// Pending / rejected / blocked device screen (authenticated, active, before device approval)
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/device-pending', [DeviceController::class, 'pendingNotice'])->name('device.pending');
    Route::post('/device-pending/replace/{device}', [DeviceController::class, 'replace'])->middleware(['verified', 'throttle:10,1,device-replace'])->name('device.replace');
});

// Protected application routes (auth + active + verified + approved device)
Route::middleware(['auth', 'active', 'verified', 'approved.device'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/search', SearchController::class)->middleware('throttle:120,1,search')->name('search');

    // First sign-in of the admin
    Route::get('/setup', [SetupController::class, 'show'])->name('setup');
    Route::put('/setup/contact', [SetupController::class, 'contact'])->name('setup.contact');
    Route::post('/setup/fill', [SetupController::class, 'fill'])->middleware('throttle:6,1,setup')->name('setup.fill');
    Route::post('/setup/finish', [SetupController::class, 'finish'])->name('setup.finish');

    // First sign-in of a teacher
    Route::get('/start', [TeacherStartController::class, 'show'])->name('start');
    Route::post('/start/finish', [TeacherStartController::class, 'finish'])->name('start.finish');

    // First-visit tours
    Route::post('/tours', [TourController::class, 'store'])->name('tours.store');
    Route::delete('/tours', [TourController::class, 'restart'])->name('tours.restart');

    // Profile, Password, 2FA, Notifications & Own Devices
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profile/avatar', [AvatarController::class, 'update'])->name('profile.avatar.update');
    Route::delete('/profile/avatar', [AvatarController::class, 'destroy'])->name('profile.avatar.destroy');
    Route::put('/profile/gender', [ProfileController::class, 'updateGender'])->name('profile.gender');
    Route::put('/profile/notifications', [ProfileController::class, 'updateNotifications'])->name('profile.notifications.update');
    Route::post('/profile/notifications/test', [ProfileController::class, 'sendTestNotification'])->middleware('throttle:5,1,test-mail')->name('profile.notifications.test');
    Route::post('/profile/devices/{device}/logout', [ProfileController::class, 'remoteLogoutOwnDevice'])->name('profile.devices.logout');
    Route::post('/profile/devices/logout-others', [ProfileController::class, 'logoutOtherDevices'])->name('profile.devices.logout-others');
    Route::patch('/profile/devices/{device}', [ProfileController::class, 'renameOwnDevice'])->name('profile.devices.rename');
    Route::delete('/profile/devices/{device}', [ProfileController::class, 'removeOwnDevice'])->name('profile.devices.remove');

    // Users Management
    Route::get('/users', [UserController::class, 'index'])->middleware('permission:users.view')->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->middleware(['permission:users.create', 'protect.admins'])->name('users.store');
    Route::get('/users/{user}', [UserController::class, 'show'])->middleware('permission:users.view')->name('users.show');
    Route::put('/users/{user}', [UserController::class, 'update'])->middleware(['permission:users.update', 'protect.admins'])->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->middleware(['permission:users.delete', 'protect.admins'])->name('users.destroy');
    Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->middleware(['permission:users.toggle_status', 'protect.admins'])->name('users.toggle-status');
    Route::put('/users/{user}/role', [UserController::class, 'assignRole'])->middleware(['permission:users.assign_roles', 'protect.admins'])->name('users.assign-role');
    Route::put('/users/{user}/permissions', [UserController::class, 'syncPermissions'])->middleware(['permission:users.manage_permissions', 'protect.admins'])->name('users.sync-permissions');
    Route::patch('/users/{user}/max-devices', [UserController::class, 'updateMaxDevices'])->middleware('permission:devices.manage')->name('users.max-devices');
    Route::post('/users/{user}/subscription', [UserController::class, 'activateSubscription'])->middleware('permission:subscriptions.manage')->name('users.subscription.activate');

    // Roles & Permissions
    Route::get('/roles', [RoleController::class, 'index'])->middleware('permission:roles.view')->name('roles.index');
    Route::put('/roles/{role}/permissions', [RoleController::class, 'updatePermissions'])->middleware(['permission:roles.manage_permissions', 'protect.admins'])->name('roles.permissions.update');

    // Devices Management
    Route::get('/devices', [DeviceController::class, 'index'])->middleware('permission:devices.view')->name('devices.index');
    Route::post('/devices/{device}/approve', [DeviceController::class, 'approve'])->middleware('permission:devices.approve')->name('devices.approve');
    Route::post('/devices/{device}/reject', [DeviceController::class, 'reject'])->middleware('permission:devices.approve')->name('devices.reject');
    Route::post('/devices/{device}/block', [DeviceController::class, 'block'])->middleware('permission:devices.block')->name('devices.block');
    Route::post('/devices/{device}/revoke', [DeviceController::class, 'revoke'])->middleware('permission:devices.block')->name('devices.revoke');
    Route::post('/devices/{device}/logout', [DeviceController::class, 'remoteLogout'])->middleware('permission:devices.remote_logout')->name('devices.logout');
    Route::delete('/devices/{device}', [DeviceController::class, 'destroy'])->middleware('permission:devices.block')->name('devices.destroy');

    // Activity Logs
    Route::get('/system/update', [DatabaseUpdateController::class, 'index'])->name('system.update');
    Route::post('/system/update', [DatabaseUpdateController::class, 'store'])->middleware('throttle:6,1,update')->name('system.update.run');
    Route::get('/system/google', [GoogleSettingsController::class, 'show'])->name('system.google');
    Route::put('/system/google', [GoogleSettingsController::class, 'update'])->middleware('throttle:20,1,google-settings')->name('system.google.update');
    Route::get('/system/store', [StoreSwitchController::class, 'show'])->name('system.store');
    Route::put('/system/store', [StoreSwitchController::class, 'update'])->middleware('throttle:20,1,store-switch')->name('system.store.update');
    Route::get('/system/reset', [ContentResetController::class, 'index'])->name('system.reset');
    Route::get('/system/reset/backup', [ContentResetController::class, 'backup'])->middleware('throttle:6,1,backup')->name('system.reset.backup');
    Route::post('/system/reset', [ContentResetController::class, 'store'])->middleware('throttle:6,1,reset')->name('system.reset.run');

    Route::get('/visits', [VisitController::class, 'index'])->middleware('permission:users.view')->name('visits.index');
    Route::delete('/visits', [VisitController::class, 'reset'])->middleware('throttle:6,1,visits-reset')->name('visits.reset');
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->middleware('permission:activity_logs.view')->name('activity-logs.index');

    // Subscriptions & Plans
    Route::get('/subscriptions', [SubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::get('/subscriptions/history', [SubscriptionController::class, 'history'])->name('subscriptions.history');
    // Activates a plan without payment, so staff only. Everyone else goes through checkout.
    Route::post('/subscriptions/subscribe', [SubscriptionController::class, 'subscribe'])->middleware('permission:subscriptions.manage')->name('subscriptions.subscribe');
    Route::post('/subscriptions/checkout', [CheckoutController::class, 'start'])->middleware('throttle:15,1,checkout')->name('checkout.start');
    Route::get('/checkout/{reference}', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout/{reference}/coupon', [CheckoutController::class, 'applyCoupon'])->middleware('throttle:20,1,checkout-coupon')->name('checkout.coupon');
    Route::match(['get', 'post'], '/checkout/{reference}/callback', [CheckoutController::class, 'callback'])->middleware('throttle:30,1,checkout-callback')->name('checkout.callback');
    Route::post('/subscriptions/{subscription}/cancel', [SubscriptionController::class, 'cancel'])->name('subscriptions.cancel');
    Route::post('/subscriptions/plans', [SubscriptionController::class, 'storePlan'])->middleware('permission:subscriptions.manage')->name('subscriptions.plans.store');
    Route::put('/subscriptions/plans/{plan}', [SubscriptionController::class, 'updatePlan'])->middleware('permission:subscriptions.manage')->name('subscriptions.plans.update');
    Route::patch('/subscriptions/plans/{plan}/toggle', [SubscriptionController::class, 'togglePlan'])->middleware('permission:subscriptions.manage')->name('subscriptions.plans.toggle');

    // What is free for teachers and what students can see
    // Free or for subscribers is chosen on each file now
    Route::redirect('/content-access', '/content');

    // Discount Coupons
    Route::post('/coupons/validate', [CouponController::class, 'validateCode'])->middleware('throttle:20,1,coupons')->name('coupons.validate');
    Route::get('/coupons', [CouponController::class, 'index'])->middleware('permission:coupons.view')->name('coupons.index');
    Route::post('/coupons', [CouponController::class, 'store'])->middleware('permission:coupons.manage')->name('coupons.store');
    Route::patch('/coupons/{coupon}/toggle', [CouponController::class, 'toggle'])->middleware('permission:coupons.manage')->name('coupons.toggle');
    Route::delete('/coupons/{coupon}', [CouponController::class, 'destroy'])->middleware('permission:coupons.manage')->name('coupons.destroy');

    // Finance, Invoices & Payment Gateways
    Route::get('/finance', [FinanceController::class, 'index'])->middleware('permission:finance.view')->name('finance.index');
    Route::get('/finance/export', [FinanceController::class, 'export'])->middleware('permission:finance.view')->name('finance.export');
    Route::post('/finance/invoices/{invoice}/mark-paid', [FinanceController::class, 'markPaid'])->middleware('permission:finance.manage')->name('finance.invoices.paid');
    Route::post('/finance/transactions/{transaction}/refund', [FinanceController::class, 'refund'])->middleware('permission:finance.manage')->name('finance.transactions.refund');
    Route::get('/payment-gateways', [FinanceController::class, 'gateways'])->middleware('permission:payments.manage')->name('payment-gateways.index');
    Route::put('/payment-gateways/{gateway}', [FinanceController::class, 'updateGateway'])->middleware('permission:payments.manage')->name('payment-gateways.update');

    // In-App & Manual Notifications Management
    Route::get('/my-notifications', [NotificationController::class, 'mine'])->name('my-notifications.index');
    Route::get('/my-notifications/latest', [NotificationController::class, 'latest'])->name('my-notifications.latest');
    Route::get('/my-notifications/{notification}/open', [NotificationController::class, 'open'])->name('my-notifications.open');
    Route::post('/my-notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('my-notifications.read');
    Route::post('/my-notifications/read-all', [NotificationController::class, 'markAllRead'])->name('my-notifications.read-all');
    Route::get('/notifications-management', [NotificationController::class, 'index'])->middleware('permission:notifications.manage')->name('notifications.index');
    Route::post('/notifications-management/send', [NotificationController::class, 'send'])->middleware('permission:notifications.manage')->name('notifications.send');

    // Landing Page Management, Contact Messages, Digital Store Admin & Site API Docs
    Route::get('/landing-management', [LandingController::class, 'edit'])->middleware('permission:landing.manage')->name('landing.edit');
    Route::post('/landing-management/video', [LandingController::class, 'video'])->middleware(['permission:landing.manage', 'throttle:30,1,home-video'])->name('landing.video');
    Route::put('/landing-management', [LandingController::class, 'update'])->middleware('permission:landing.manage')->name('landing.update');
    Route::post('/problem-reports', [ProblemReportController::class, 'store'])->middleware('throttle:10,10,problem-reports')->name('problem-reports.store');
    Route::get('/problem-reports', [ProblemReportController::class, 'index'])->middleware('permission:landing.manage')->name('problem-reports.index');
    Route::patch('/problem-reports/{problemReport}', [ProblemReportController::class, 'update'])->middleware('permission:landing.manage')->name('problem-reports.update');
    Route::delete('/problem-reports/{problemReport}', [ProblemReportController::class, 'destroy'])->middleware('permission:landing.manage')->name('problem-reports.destroy');
    Route::get('/contact-messages', [ContactMessageController::class, 'index'])->middleware('permission:landing.manage')->name('contact-messages.index');
    Route::patch('/contact-messages/{contactMessage}/status', [ContactMessageController::class, 'updateStatus'])->middleware('permission:landing.manage')->name('contact-messages.status');
    Route::delete('/contact-messages/{contactMessage}', [ContactMessageController::class, 'destroy'])->middleware('permission:landing.manage')->name('contact-messages.destroy');
    Route::get('/api-docs', [ApiDocsController::class, 'index'])->middleware('permission:landing.manage')->name('api-docs.index');

    // Direct Browser-to-R2 Pre-Signed Upload Endpoint (bypasses Vercel 4.5MB limit)
    Route::post('/r2/presign-upload', [R2UploadController::class, 'presign'])->middleware('throttle:240,1,presign')->name('r2.presign');
    Route::post('/uploads/part', [R2UploadController::class, 'part'])->middleware('throttle:1200,1,upload-part')->name('uploads.part');

    // Digital Store — Buyer History & Admin Management
    Route::get('/my-purchases', [StoreController::class, 'myOrders'])->name('store.my-purchases');
    Route::middleware('permission:landing.manage')->group(function () {
        Route::get('/store-management', [StoreAdminController::class, 'manage'])->name('store.manage');
        Route::post('/store-management/categories', [StoreAdminController::class, 'storeCategory'])->name('store.categories.store');
        Route::delete('/store-management/categories/{category}', [StoreAdminController::class, 'destroyCategory'])->name('store.categories.destroy');
        Route::post('/store-management/products', [StoreAdminController::class, 'storeProduct'])->name('store.products.store');
        Route::put('/store-management/products/{product}', [StoreAdminController::class, 'updateProduct'])->name('store.products.update');
        Route::patch('/store-management/products/{product}/toggle', [StoreAdminController::class, 'toggleProduct'])->name('store.products.toggle');
        Route::delete('/store-management/products/{product}', [StoreAdminController::class, 'destroyProduct'])->name('store.products.destroy');
        Route::get('/store-orders', [StoreAdminController::class, 'orders'])->name('store.orders.index');
        Route::post('/store-orders/{order}/resend-email', [StoreAdminController::class, 'resendEmail'])->name('store.orders.resend');
        Route::post('/store-orders/{order}/reset-downloads', [StoreAdminController::class, 'resetDownloads'])->name('store.orders.reset');
        Route::post('/store-orders/{order}/mark-paid', [StoreAdminController::class, 'markPaid'])->name('store.orders.mark-paid');
    });

    // Smart Cascading Options API (Stage -> Grades/Tracks -> Subjects -> Units -> Lessons)
    Route::get('/edu/cascade/options', [CurriculumController::class, 'cascadeOptions'])->name('edu.cascade');

    // 1. Educational Settings (Master Data)
    Route::middleware('permission:edu_settings.manage')->prefix('edu')->group(function () {
        Route::get('/setup', [EducationalSettingsController::class, 'setup'])->name('edu.setup');
        Route::post('/services', [EducationalSettingsController::class, 'addServices'])->middleware('throttle:6,1,services')->name('edu.services.add');
        // The older pages of the same lists
        Route::get('/stages-grades', fn () => redirect('/edu/setup?section=stages'))->name('edu.stages-grades');
        Route::post('/stages', [EducationalSettingsController::class, 'storeStage'])->name('edu.stages.store');
        Route::delete('/stages/{stage}', [EducationalSettingsController::class, 'destroyStage'])->name('edu.stages.destroy');
        Route::post('/grades', [EducationalSettingsController::class, 'storeGrade'])->name('edu.grades.store');
        Route::delete('/grades/{grade}', [EducationalSettingsController::class, 'destroyGrade'])->name('edu.grades.destroy');

        Route::get('/tracks', fn () => redirect('/edu/setup?section=tracks'))->name('edu.tracks');
        Route::post('/tracks', [EducationalSettingsController::class, 'storeTrack'])->name('edu.tracks.store');
        Route::delete('/tracks/{track}', [EducationalSettingsController::class, 'destroyTrack'])->name('edu.tracks.destroy');

        Route::get('/subjects', fn () => redirect('/edu/setup?section=subjects'))->name('edu.subjects');
        Route::post('/subjects', [EducationalSettingsController::class, 'storeSubject'])->name('edu.subjects.store');
        Route::delete('/subjects/{subject}', [EducationalSettingsController::class, 'destroySubject'])->name('edu.subjects.destroy');

        Route::get('/content-types', fn () => redirect('/edu/setup?section=taxonomies'))->name('edu.content-types');
        Route::patch('/services/{contentType}', [EducationalSettingsController::class, 'moveService'])->name('edu.services.move');
        Route::post('/taxonomy', [EducationalSettingsController::class, 'storeTaxonomy'])->name('edu.taxonomy.store');
        Route::delete('/taxonomy/{kind}/{id}', [EducationalSettingsController::class, 'destroyTaxonomy'])->name('edu.taxonomy.destroy');
    });

    // 2. Curriculum Management
    Route::middleware('permission:curriculum.manage')->prefix('curriculum')->group(function () {
        Route::get('/years', [CurriculumController::class, 'years'])->name('curriculum.years');
        Route::post('/years', [CurriculumController::class, 'storeYear'])->name('curriculum.years.store');
        Route::patch('/years/{year}/current', [CurriculumController::class, 'setCurrentYear'])->name('curriculum.years.current');
        Route::post('/years/{year}/clone', [CurriculumController::class, 'cloneYear'])->name('curriculum.years.clone');
        Route::post('/semesters', [CurriculumController::class, 'storeSemester'])->name('curriculum.semesters.store');
        Route::patch('/semesters/{semester}/current', [CurriculumController::class, 'setCurrentSemester'])->name('curriculum.semesters.current');
        Route::delete('/semesters/{semester}', [CurriculumController::class, 'destroySemester'])->name('curriculum.semesters.destroy');

        // Older pages about units and lessons
        Route::redirect('/builder', '/content');
        Route::redirect('/distribution', '/content');
        Route::post('/assign', [CurriculumController::class, 'storeCurriculum'])->name('curriculum.assign');
        Route::post('/units', [CurriculumController::class, 'storeUnit'])->name('curriculum.units.store');
        Route::patch('/units/{unit}', [CurriculumController::class, 'updateUnit'])->name('curriculum.units.update');
        Route::delete('/units/{unit}', [CurriculumController::class, 'destroyUnit'])->name('curriculum.units.destroy');
        Route::post('/lessons', [CurriculumController::class, 'storeLesson'])->name('curriculum.lessons.store');
        Route::patch('/lessons/{lesson}', [CurriculumController::class, 'updateLesson'])->name('curriculum.lessons.update');
        Route::delete('/lessons/{lesson}', [CurriculumController::class, 'destroyLesson'])->name('curriculum.lessons.destroy');
        Route::post('/objectives', [CurriculumController::class, 'storeObjective'])->name('curriculum.objectives.store');
    });

    // 3. Content Management & Attachments Library
    Route::prefix('content')->group(function () {
        Route::get('/', [ContentItemController::class, 'index'])->middleware('permission:content.view')->name('content.index');
        Route::get('/create', [ContentItemController::class, 'create'])->middleware('permission:content.create')->name('content.create');
        Route::post('/', [ContentItemController::class, 'store'])->middleware('permission:content.create')->name('content.store');
        Route::post('/subjects/{curriculum}/services', [ContentItemController::class, 'addService'])->middleware('permission:content.create')->name('content.services.add');
        Route::delete('/subjects/{curriculum}/services/{contentType}', [ContentItemController::class, 'removeService'])->middleware('permission:content.create')->name('content.services.remove');
        Route::patch('/subjects/{curriculum}/services/{contentType}/section', [ContentItemController::class, 'renameSection'])->middleware('permission:content.update')->name('content.sections.rename');
        Route::get('/sections', [ContentItemController::class, 'sections'])->middleware('permission:content.view')->name('content.sections');
        Route::get('/review', [ContentItemController::class, 'review'])->middleware('permission:content.view')->name('content.review');
        Route::get('/attachments', [ContentAttachmentController::class, 'index'])->middleware('permission:content.view')->name('content.attachments');
        Route::get('/attachments/{attachment}/file', [ContentAttachmentController::class, 'show'])->middleware('permission:content.view')->name('content.attachments.file');
        Route::delete('/attachments/{attachment}', [ContentAttachmentController::class, 'destroy'])->middleware('permission:content.delete')->name('content.attachments.destroy');
        Route::get('/{contentItem}/edit', [ContentItemController::class, 'edit'])->middleware('permission:content.update')->name('content.edit');
        Route::put('/{contentItem}', [ContentItemController::class, 'update'])->middleware('permission:content.update')->name('content.update');
        Route::patch('/{contentItem}/status', [ContentItemController::class, 'updateStatus'])->middleware('permission:content.review')->name('content.status');
        Route::delete('/{contentItem}', [ContentItemController::class, 'destroy'])->middleware('permission:content.delete')->name('content.destroy');
    });

    // Everyone's own folders of services, on the teacher's and the staff's subject pages
    Route::put('/service-folders', [ServiceFolderController::class, 'update'])->middleware('throttle:60,1,service-folders')->name('service-folders.update');

    // Teacher Card-Based Educational Library
    Route::prefix('library')->group(function () {
        Route::get('/', [TeacherLibraryController::class, 'index'])->name('library.index');
        Route::put('/subjects', [TeacherLibraryController::class, 'saveSubjects'])->name('library.subjects');
        Route::post('/services', [TeacherLibraryController::class, 'saveServices'])->name('library.services');
        // The page of favorite files is gone; older links open the subjects
        Route::redirect('/bookmarks', '/library');
        Route::get('/content/{contentItem}', [TeacherLibraryController::class, 'show'])->name('library.show');
        Route::get('/attachments/{attachment}/download', [TeacherLibraryController::class, 'downloadAttachment'])->name('library.download');
    });

    // Teacher Reviews (Submit & Admin Moderation)
    Route::get('/my-review', [TeacherReviewController::class, 'teacherForm'])->name('reviews.submit');
    Route::post('/my-review', [TeacherReviewController::class, 'submitByTeacher'])->name('reviews.store');

    Route::prefix('reviews-management')->middleware('permission:landing.manage')->group(function () {
        Route::get('/', [TeacherReviewController::class, 'adminIndex'])->name('reviews.manage');
        Route::post('/', [TeacherReviewController::class, 'adminStore'])->name('reviews.admin-store');
        Route::patch('/toggle-section', [TeacherReviewController::class, 'toggleSection'])->name('reviews.toggle');
        Route::patch('/{review}/status', [TeacherReviewController::class, 'updateStatus'])->name('reviews.status');
        Route::delete('/{review}', [TeacherReviewController::class, 'destroy'])->name('reviews.destroy');
    });

    // Professional Courses (Teacher View + Progress Tracking)
    Route::prefix('courses')->group(function () {
        Route::get('/', [ProfessionalCourseController::class, 'index'])->name('courses.index');
        Route::get('/{course}', [ProfessionalCourseController::class, 'show'])->name('courses.show');
        Route::get('/lessons/{lesson}/stream', [ProfessionalCourseController::class, 'streamVideo'])->name('courses.lessons.stream');
        Route::get('/lessons/{lesson}/attachment', [ProfessionalCourseController::class, 'downloadAttachment'])->name('courses.lessons.attachment');
        Route::get('/items/{item}', [CourseStandardController::class, 'openItem'])->name('courses.items.open');
        Route::post('/lessons/{lesson}/toggle-complete', [ProfessionalCourseController::class, 'toggleComplete'])->name('courses.lessons.toggle');
    });

    // Professional Courses Management (Admin & Content Manager)
    Route::prefix('courses-management')->middleware('permission:content.view')->group(function () {
        Route::get('/', [ProfessionalCourseController::class, 'manage'])->name('courses.manage');
        Route::post('/', [ProfessionalCourseController::class, 'storeCourse'])->middleware('permission:content.create')->name('courses.store');
        Route::patch('/{course}/toggle', [ProfessionalCourseController::class, 'togglePublish'])->middleware('permission:content.update')->name('courses.toggle');
        Route::post('/{course}/cover', [ProfessionalCourseController::class, 'updateCover'])->middleware('permission:content.update')->name('courses.cover');
        Route::delete('/{course}/cover', [ProfessionalCourseController::class, 'destroyCover'])->middleware('permission:content.update')->name('courses.cover.destroy');
        Route::patch('/{course}/free', [ProfessionalCourseController::class, 'toggleFree'])->middleware('permission:content.update')->name('courses.free');
        Route::patch('/lessons/{lesson}/free', [ProfessionalCourseController::class, 'toggleLessonFree'])->middleware('permission:content.update')->name('courses.lessons.free');
        Route::delete('/{course}', [ProfessionalCourseController::class, 'destroyCourse'])->middleware('permission:content.delete')->name('courses.destroy');
        Route::post('/{course}/lessons', [ProfessionalCourseController::class, 'storeLesson'])->middleware('permission:content.create')->name('courses.lessons.store');
        Route::post('/lessons/{lesson}', [ProfessionalCourseController::class, 'updateLesson'])->middleware('permission:content.update')->name('courses.lessons.update');
        Route::patch('/lessons/{lesson}/move', [ProfessionalCourseController::class, 'moveLesson'])->middleware('permission:content.update')->name('courses.lessons.move');
        Route::post('/{course}/standards', [CourseStandardController::class, 'store'])->middleware('permission:content.create')->name('courses.standards.store');
        Route::post('/{course}/standards/computer', [CourseStandardController::class, 'storeComputer'])->middleware('permission:content.create')->name('courses.standards.computer');
        Route::patch('/standards/{standard}', [CourseStandardController::class, 'update'])->middleware('permission:content.update')->name('courses.standards.update');
        Route::patch('/standards/{standard}/move', [CourseStandardController::class, 'move'])->middleware('permission:content.update')->name('courses.standards.move');
        Route::patch('/standards/{standard}/free', [CourseStandardController::class, 'toggleFree'])->middleware('permission:content.update')->name('courses.standards.free');
        Route::delete('/standards/{standard}', [CourseStandardController::class, 'destroy'])->middleware('permission:content.delete')->name('courses.standards.destroy');
        Route::post('/standards/{standard}/items', [CourseStandardController::class, 'storeItem'])->middleware('permission:content.create')->name('courses.items.store');
        Route::delete('/items/{item}', [CourseStandardController::class, 'destroyItem'])->middleware('permission:content.delete')->name('courses.items.destroy');
        Route::delete('/lessons/{lesson}', [ProfessionalCourseController::class, 'destroyLesson'])->middleware('permission:content.delete')->name('courses.lessons.destroy');
    });
});
