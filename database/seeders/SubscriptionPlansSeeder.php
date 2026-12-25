<?php

namespace Database\Seeders;

use App\Models\Coupon;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

class SubscriptionPlansSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'slug' => 'basic-monthly',
                'name_ar' => 'الباقة الأساسية',
                'name_en' => 'Basic Plan',
                'description_ar' => 'مناسبة للمعلمين الجدد لتجربة المنصة.',
                'description_en' => 'Ideal for teachers getting started on the platform.',
                'price' => 49.00,
                'currency' => 'SAR',
                'duration_days' => 30,
                'max_devices' => 2,
                'features_ar' => ['جهازان معتمدان', 'إشعارات بريد إلكتروني', 'دعم فني أساسي'],
                'features_en' => ['2 approved devices', 'Email notifications', 'Standard support'],
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'slug' => 'pro-monthly',
                'name_ar' => 'الباقة الاحترافية الشهرية',
                'name_en' => 'Pro Monthly',
                'description_ar' => 'مرونة كاملة مع عدد أجهزة أكبر وإدارة متقدمة.',
                'description_en' => 'Full flexibility with more devices and priority access.',
                'price' => 99.00,
                'currency' => 'SAR',
                'duration_days' => 30,
                'max_devices' => 4,
                'features_ar' => ['حتى 4 أجهزة معتمدة', 'أولوية اعتماد الأجهزة', 'دعم فني متقدم'],
                'features_en' => ['Up to 4 approved devices', 'Priority device approval', 'Priority support'],
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'slug' => 'pro-yearly',
                'name_ar' => 'الباقة السنوية المميزة',
                'name_en' => 'Pro Annual',
                'description_ar' => 'توفير سنوي كامل مع أقصى عدد أجهزة للمعلم.',
                'description_en' => 'Best annual savings with maximum teacher device limit.',
                'price' => 899.00,
                'currency' => 'SAR',
                'duration_days' => 365,
                'max_devices' => 6,
                'features_ar' => ['حتى 6 أجهزة معتمدة', 'توفير أكثر من 25% سنوياً', 'دعم فني مباشر'],
                'features_en' => ['Up to 6 approved devices', 'Save over 25% yearly', 'Direct support'],
                'is_active' => true,
                'sort_order' => 3,
            ],
        ];

        foreach ($plans as $plan) {
            SubscriptionPlan::updateOrCreate(['slug' => $plan['slug']], $plan);
        }

        Coupon::firstOrCreate(
            ['code' => 'WELCOME20'],
            [
                'type' => Coupon::TYPE_PERCENT,
                'value' => 20,
                'max_uses' => 100,
                'min_amount' => 40,
                'is_active' => true,
            ]
        );
    }
}
