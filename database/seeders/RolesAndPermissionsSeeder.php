<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'slug' => Role::ADMIN,
                'name_ar' => 'مدير النظام',
                'name_en' => 'Admin',
                'description_ar' => 'يمتلك جميع الصلاحيات لإدارة النظام والمستخدمين والأجهزة.',
                'description_en' => 'System administrator with full access to all permissions.',
                'is_system' => true,
            ],
            [
                'slug' => Role::CONTENT_MANAGER,
                'name_ar' => 'مدير المحتوى',
                'name_en' => 'Content Manager',
                'description_ar' => 'يمتلك الصلاحيات التي يمنحها له مدير النظام بشكل ديناميكي.',
                'description_en' => 'Holds permissions dynamically granted by the Admin.',
                'is_system' => true,
            ],
            [
                'slug' => Role::TEACHER,
                'name_ar' => 'المعلم',
                'name_en' => 'Teacher',
                'description_ar' => 'حساب المعلم الأساسي على منصة معلم الحاسب.',
                'description_en' => 'Standard teacher account on Computer Teacher.',
                'is_system' => true,
            ],
        ];

        foreach ($roles as $roleData) {
            Role::updateOrCreate(['slug' => $roleData['slug']], $roleData);
        }

        $permissions = [
            ['slug' => 'users.view', 'group' => 'users', 'name_ar' => 'عرض المستخدمين', 'name_en' => 'View Users'],
            ['slug' => 'users.create', 'group' => 'users', 'name_ar' => 'إضافة مستخدمين', 'name_en' => 'Create Users'],
            ['slug' => 'users.update', 'group' => 'users', 'name_ar' => 'تعديل المستخدمين', 'name_en' => 'Update Users'],
            ['slug' => 'users.delete', 'group' => 'users', 'name_ar' => 'حذف المستخدمين', 'name_en' => 'Delete Users'],
            ['slug' => 'users.toggle_status', 'group' => 'users', 'name_ar' => 'تفعيل وتعطيل الحسابات', 'name_en' => 'Activate / Deactivate Users'],
            ['slug' => 'users.assign_roles', 'group' => 'users', 'name_ar' => 'تعيين الأدوار', 'name_en' => 'Assign Roles'],
            ['slug' => 'users.manage_permissions', 'group' => 'users', 'name_ar' => 'منح وسحب الصلاحيات', 'name_en' => 'Manage User Permissions'],
            ['slug' => 'roles.view', 'group' => 'roles', 'name_ar' => 'عرض الأدوار والصلاحيات', 'name_en' => 'View Roles & Permissions'],
            ['slug' => 'roles.manage_permissions', 'group' => 'roles', 'name_ar' => 'إدارة صلاحيات الأدوار', 'name_en' => 'Manage Role Permissions'],
            ['slug' => 'devices.view', 'group' => 'devices', 'name_ar' => 'عرض الأجهزة المسجلة', 'name_en' => 'View Devices'],
            ['slug' => 'devices.manage', 'group' => 'devices', 'name_ar' => 'تحديد عدد الأجهزة المسموحة', 'name_en' => 'Manage Device Limits'],
            ['slug' => 'devices.approve', 'group' => 'devices', 'name_ar' => 'اعتماد ورفض الأجهزة', 'name_en' => 'Approve / Reject Devices'],
            ['slug' => 'devices.block', 'group' => 'devices', 'name_ar' => 'حظر وإلغاء اعتماد الأجهزة', 'name_en' => 'Block / Revoke Devices'],
            ['slug' => 'devices.remote_logout', 'group' => 'devices', 'name_ar' => 'تسجيل الخروج عن بُعد', 'name_en' => 'Remote Logout Devices'],
            ['slug' => 'activity_logs.view', 'group' => 'activity_logs', 'name_ar' => 'عرض سجل العمليات', 'name_en' => 'View Activity Logs'],
            ['slug' => 'subscriptions.view', 'group' => 'subscriptions', 'name_ar' => 'عرض جميع الاشتراكات', 'name_en' => 'View All Subscriptions'],
            ['slug' => 'subscriptions.manage', 'group' => 'subscriptions', 'name_ar' => 'إدارة خطط الاشتراكات', 'name_en' => 'Manage Subscription Plans'],
            ['slug' => 'coupons.view', 'group' => 'coupons', 'name_ar' => 'عرض كوبونات الخصم', 'name_en' => 'View Discount Coupons'],
            ['slug' => 'coupons.manage', 'group' => 'coupons', 'name_ar' => 'إدارة كوبونات الخصم', 'name_en' => 'Manage Discount Coupons'],
            ['slug' => 'finance.view', 'group' => 'finance', 'name_ar' => 'عرض التقارير المالية والفواتير', 'name_en' => 'View Finance & Invoices'],
            ['slug' => 'finance.manage', 'group' => 'finance', 'name_ar' => 'إدارة الفواتير والاسترداد', 'name_en' => 'Manage Invoices & Refunds'],
            ['slug' => 'payments.manage', 'group' => 'finance', 'name_ar' => 'إدارة بوابات الدفع', 'name_en' => 'Manage Payment Gateways'],
            ['slug' => 'notifications.manage', 'group' => 'notifications', 'name_ar' => 'إدارة وإرسال الإشعارات اليدوية', 'name_en' => 'Manage & Send Manual Notifications'],
            ['slug' => 'landing.manage', 'group' => 'settings', 'name_ar' => 'إدارة الصفحة الرئيسية (Landing Page)', 'name_en' => 'Manage Landing Page'],
            ['slug' => 'news.view', 'group' => 'news', 'name_ar' => 'عرض إدارة أخبار الموقع', 'name_en' => 'View News Management'],
            ['slug' => 'news.manage', 'group' => 'news', 'name_ar' => 'إضافة وتعديل وحذف أخبار الموقع', 'name_en' => 'Manage Site News'],
            ['slug' => 'edu_settings.manage', 'group' => 'education', 'name_ar' => 'إدارة الإعدادات التعليمية (البيانات الأساسية)', 'name_en' => 'Manage Educational Master Data'],
            ['slug' => 'curriculum.manage', 'group' => 'education', 'name_ar' => 'إدارة المناهج والأعوام والوحدات والدروس', 'name_en' => 'Manage Curricula & Academic Years'],
            ['slug' => 'content.view', 'group' => 'content', 'name_ar' => 'عرض إدارة المحتوى والمرفقات', 'name_en' => 'View Content Management'],
            ['slug' => 'content.create', 'group' => 'content', 'name_ar' => 'إضافة محتوى تعليمي جديد', 'name_en' => 'Create Educational Content'],
            ['slug' => 'content.update', 'group' => 'content', 'name_ar' => 'تعديل المحتوى التعليمي', 'name_en' => 'Update Educational Content'],
            ['slug' => 'content.review', 'group' => 'content', 'name_ar' => 'مراجعة ونشر المحتوى التعليمي', 'name_en' => 'Review & Publish Content'],
            ['slug' => 'content.delete', 'group' => 'content', 'name_ar' => 'حذف المحتوى والمرفقات', 'name_en' => 'Delete Content & Attachments'],
        ];

        foreach ($permissions as $permData) {
            Permission::updateOrCreate(['slug' => $permData['slug']], $permData);
        }

        $adminRole = Role::where('slug', Role::ADMIN)->firstOrFail();
        $contentManagerRole = Role::where('slug', Role::CONTENT_MANAGER)->firstOrFail();
        $teacherRole = Role::where('slug', Role::TEACHER)->firstOrFail();

        $adminRole->permissions()->sync(Permission::pluck('id')->all());

        // Ensure Content Manager has educational, curriculum & content permissions by default
        $cmPermIds = Permission::whereIn('slug', [
            'users.view',
            'devices.view',
            'news.view',
            'news.manage',
            'edu_settings.manage',
            'curriculum.manage',
            'content.view',
            'content.create',
            'content.update',
            'content.review',
            'content.delete',
        ])->pluck('id')->all();
        $contentManagerRole->permissions()->syncWithoutDetaching($cmPermIds);

        $isLocal = app()->environment(['local', 'testing']);

        // Seed the first Admin account. An existing account keeps its password.
        $admin = User::firstOrNew(['email' => 'admin@cmptch.sa']);
        if (! $admin->exists) {
            $password = config('services.seed.admin_password') ?: ($isLocal ? 'password' : Str::password(20));
            $admin->password = Hash::make($password);

            if (! $isLocal && ! config('services.seed.admin_password')) {
                $this->command?->warn("Admin password for {$admin->email} (shown once): {$password}");
            }
        }
        $admin->fill([
            'role_id' => $adminRole->id,
            'name' => 'مدير النظام',
            'is_active' => true,
            'max_devices' => 5,
        ]);
        $admin->forceFill(['email_verified_at' => $admin->email_verified_at ?? now()])->save();

        if (! $isLocal) {
            return;
        }

        // Sample Teacher account, for local development only
        $teacher = User::firstOrNew(['email' => 'teacher@cmptch.sa']);
        if (! $teacher->exists) {
            $teacher->fill([
                'role_id' => $teacherRole->id,
                'name' => 'معلم الحاسب',
                'password' => Hash::make('password'),
                'is_active' => true,
                'max_devices' => 2,
            ])->forceFill(['email_verified_at' => now()])->save();
        }
    }
}
