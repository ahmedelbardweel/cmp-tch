<?php

namespace Database\Seeders;

use App\Models\LandingSetting;
use Illuminate\Database\Seeder;

/** The home page in the words of the owner's list of services. Everything here can be edited from the site. */
class LandingSeeder extends Seeder
{
    public function run(): void
    {
        // Never replaces what the owner wrote
        if (LandingSetting::exists()) {
            return;
        }

        LandingSetting::create([
            ...LandingSetting::defaults(),
            ...LandingSetting::texts(),
            'social_twitter' => 'https://x.com/mo3alemlhaseb',
            'social_instagram' => 'https://instagram.com/mo3alemlhaseb',
            'social_youtube' => 'https://youtube.com/@mo3alemlhaseb',
            'social_telegram' => 'https://t.me/mo3alemlhaseb',
            'social_tiktok' => null,
        ]);
    }
}
