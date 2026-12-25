<?php

namespace Database\Seeders;

use App\Models\PaymentGateway;
use Illuminate\Database\Seeder;

class FinanceSeeder extends Seeder
{
    public function run(): void
    {
        $gateways = [
            [
                'code' => 'moyasar',
                'name_ar' => 'ميسر (Moyasar — مدى / فيزا / Apple Pay)',
                'name_en' => 'Moyasar (Mada / Visa / Apple Pay)',
                'mode' => 'sandbox',
                'is_active' => true,
                'config' => ['publishable_key' => '', 'secret_key' => ''],
                'sort_order' => 1,
            ],
            [
                'code' => 'tap',
                'name_ar' => 'تاب للمدفوعات (Tap Payments)',
                'name_en' => 'Tap Payments',
                'mode' => 'sandbox',
                'is_active' => false,
                'config' => ['publishable_key' => '', 'secret_key' => ''],
                'sort_order' => 2,
            ],
            [
                'code' => 'stripe',
                'name_ar' => 'سترايب (Stripe)',
                'name_en' => 'Stripe',
                'mode' => 'sandbox',
                'is_active' => false,
                'config' => ['publishable_key' => '', 'secret_key' => '', 'webhook_secret' => ''],
                'sort_order' => 3,
            ],
            [
                'code' => 'bank_transfer',
                'name_ar' => 'التحويل البنكي المباشر',
                'name_en' => 'Direct Bank Transfer',
                'mode' => 'live',
                'is_active' => true,
                'config' => ['bank_name' => 'مصرف الراجحي', 'account_name' => 'معلم الحاسب', 'iban' => ''],
                'sort_order' => 4,
            ],
        ];

        foreach ($gateways as $gateway) {
            PaymentGateway::firstOrCreate(['code' => $gateway['code']], $gateway);
        }
    }
}
