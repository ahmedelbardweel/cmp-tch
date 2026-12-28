<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Notifications\SystemEventNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SubscriptionAndCouponTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_user_can_validate_coupon_subscribe_and_prevent_duplicate_redemption(): void
    {
        Notification::fake();

        $admin = User::where('email', 'admin@cmptch.sa')->firstOrFail();
        $token = $this->withHeaders(['X-Device-ID' => 'sub-admin-dev'])
            ->postJson('/api/v1/auth/login', [
                'email' => 'admin@cmptch.sa',
                'password' => 'password',
            ])->json('token');

        $plan = SubscriptionPlan::where('slug', 'all-subjects')->firstOrFail();

        // Validate seeded WELCOME20 coupon (20% off 99 = 19.80 -> 79.20)
        $this->withToken($token)
            ->postJson('/api/v1/coupons/validate', [
                'code' => 'WELCOME20',
                'plan_id' => $plan->id,
            ])
            ->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('discount_amount', 19.8)
            ->assertJsonPath('final_price', 79.2);

        // Subscribe using coupon
        $subResponse = $this->withToken($token)
            ->postJson('/api/v1/subscriptions/subscribe', [
                'plan_id' => $plan->id,
                'coupon_code' => 'WELCOME20',
            ])
            ->assertCreated();

        $subId = $subResponse->json('subscription.id');

        $this->assertEquals(1, Coupon::where('code', 'WELCOME20')->value('used_count'));
        Notification::assertSentTo($admin, SystemEventNotification::class, fn ($n) => $n->actionKey === 'subscription.created');

        // Redeeming same coupon again by same user is blocked
        $this->withToken($token)
            ->postJson('/api/v1/coupons/validate', [
                'code' => 'WELCOME20',
                'plan_id' => $plan->id,
            ])
            ->assertStatus(422)
            ->assertJsonPath('valid', false);

        // Cancel subscription
        $this->withToken($token)
            ->postJson("/api/v1/subscriptions/{$subId}/cancel")
            ->assertOk();

        Notification::assertSentTo($admin, SystemEventNotification::class, fn ($n) => $n->actionKey === 'subscription.cancelled');
    }
}
