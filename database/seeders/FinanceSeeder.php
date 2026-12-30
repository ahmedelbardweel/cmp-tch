<?php

namespace Database\Seeders;

use App\Models\PaymentGateway;
use Illuminate\Database\Seeder;

class FinanceSeeder extends Seeder
{
    public function run(): void
    {
        // Keep Paylink.sa as the sole official payment gateway
        PaymentGateway::where('code', '!=', 'paylink')->delete();

        // Only when missing: running this again must not clear the keys the admin saved
        PaymentGateway::firstOrCreate(
            ['code' => 'paylink'],
            [
                'name_ar' => 'باي لينك (Paylink.sa — مدى / فيزا / ماستركارد / Apple Pay)',
                'name_en' => 'Paylink.sa (Mada / Visa / Mastercard / Apple Pay)',
                'mode' => 'sandbox',
                'is_active' => true,
                'config' => [
                    'api_id' => '',
                    'secret_key' => '',
                ],
                'sort_order' => 1,
            ]
        );
    }
}
