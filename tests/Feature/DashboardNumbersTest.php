<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\StoreOrder;
use App\Models\StoreProduct;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Transaction;
use App\Models\User;
use App\Services\DashboardNumbers;
use App\Services\FinanceService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class DashboardNumbersTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-15 10:00:00');
        $this->seed(DatabaseSeeder::class);
        config(['inertia.ssr.enabled' => false]);
        Transaction::query()->delete();
        Subscription::query()->delete();
        $this->admin = $this->person(Role::ADMIN);
        $this->admin->forceFill(['tours_seen' => ['setup']])->save();
    }

    private function person(string $role): User
    {
        return User::factory()->create(['role_id' => Role::where('slug', $role)->value('id'), 'is_active' => true, 'max_devices' => 5, 'email_verified_at' => now()]);
    }

    private function paid(float $amount, string $at, array $with = []): void
    {
        $row = Transaction::create(['reference' => uniqid('T'), 'user_id' => $this->admin->id, 'type' => 'payment', 'status' => 'completed', 'amount' => $amount, ...$with]);
        $row->forceFill(['created_at' => $at])->save();
    }

    public function test_revenue_adds_plans_and_the_store_and_leaves_out_what_did_not_stay(): void
    {
        $this->paid(100, '2026-12-15 01:00:00');
        $this->paid(50, '2026-11-20 01:00:00', ['type' => 'manual']);
        $this->paid(900, '2026-12-10 01:00:00', ['status' => 'refunded']);
        $this->paid(900, '2026-12-10 01:00:00', ['type' => 'refund']);
        $this->paid(900, '2026-12-10 01:00:00', ['status' => 'pending']);
        // The 30 days before these, and the same month a year earlier
        $this->paid(80, '2026-11-01 01:00:00');
        $this->paid(40, '2025-12-03 01:00:00');
        $product = StoreProduct::create(['slug' => 'slides', 'title_ar' => 'عروض', 'title_en' => 'Slides', 'price' => 10, 'file_name' => 'a.zip']);
        StoreOrder::create(['order_number' => 'S1', 'product_id' => $product->id, 'buyer_name' => 'س', 'buyer_email' => 's@example.com', 'buyer_phone' => '0', 'subtotal' => 10, 'total' => 10,
            'status' => StoreOrder::STATUS_PAID, 'paid_at' => '2026-12-14 01:00:00', 'download_token' => 'x1']);

        $numbers = app(DashboardNumbers::class)->for($this->admin, 'month');
        $this->assertSame([160.0, 100], [$numbers['cards']['revenue']['total'], $numbers['cards']['revenue']['change']]);
        $this->assertSame([100.0, 10], [last($numbers['cards']['revenue']['points']) - 10, count($numbers['cards']['revenue']['points'])]);
        $this->assertSame(['month' => '2026-12', 'now' => 110.0, 'before' => 40.0], last($numbers['months']));
        $this->assertCount(12, $numbers['months']);
    }

    public function test_today_begins_at_midnight_in_saudi_arabia(): void
    {
        // Half past midnight on the 15th there, and still the 14th in UTC
        $this->travelTo('2026-12-14 21:30:00');
        $this->paid(100, '2026-12-14 21:10:00');
        $this->paid(60, '2026-12-14 20:50:00');
        $this->paid(5, '2026-12-08 20:50:00');

        $today = app(DashboardNumbers::class)->for($this->admin, 'today');
        $this->assertSame(['total' => 100.0, 'change' => null, 'points' => [0.0, 0.0, 0.0, 0.0, 0.0, 60.0, 100.0]], $today['cards']['revenue']);
        $this->assertSame(['2026-12-09', 7], [$today['since'], $today['days']]);
        $this->assertSame(1, $today['visits']['counted']);

        $week = app(DashboardNumbers::class)->for($this->admin, 'week');
        $this->assertSame([160.0, 3100], [$week['cards']['revenue']['total'], $week['cards']['revenue']['change']]);
    }

    public function test_a_refund_leaves_the_net_revenue_once(): void
    {
        $this->paid(100, '2026-12-15 01:00:00');
        $this->paid(60, '2026-12-14 01:00:00');
        $finance = app(FinanceService::class);
        $this->assertTrue($finance->refundTransaction(Transaction::where('amount', 60)->sole(), $this->admin, Request::create('/'))['ok']);

        $summary = $finance->summary();
        $this->assertSame([160.0, 60.0, 100.0, 100.0], [$summary['gross_revenue'], $summary['total_refunds'], $summary['net_revenue'], $summary['monthly_revenue']]);
        $this->assertSame(100.0, app(DashboardNumbers::class)->for($this->admin, 'month')['cards']['revenue']['total']);
    }

    public function test_plans_are_ranked_and_unpaid_ones_do_not_count(): void
    {
        [$first, $second] = SubscriptionPlan::orderBy('id')->take(2)->get();
        $sell = fn ($plan, $status, $at) => Subscription::create(['user_id' => $this->admin->id, 'plan_id' => $plan->id, 'status' => $status, 'original_price' => 1, 'final_price' => 1, 'starts_at' => $at, 'ends_at' => '2027-12-01']);
        $sell($first, 'active', '2026-12-01');
        $sell($second, 'active', '2026-12-02');
        $sell($second, 'expired', '2026-12-03');
        $sell($first, 'pending', '2026-12-04');
        $sell($first, 'cancelled', '2026-12-04');
        $sell($first, 'active', '2026-06-01');

        $this->actingAs($this->admin)->get('/dashboard?period=month')->assertInertia(fn (Page $p) => $p
            ->component('Dashboard')
            ->where('numbers.period', 'month')
            ->where('numbers.days', 30)
            ->where('numbers.since', now()->subDays(29)->toDateString())
            ->where('numbers.cards.subscriptions.total', 3)
            ->where('numbers.plans.0.total', 2)
            ->where('numbers.plans.1.total', 1)
            ->has('numbers.subjects')->has('numbers.services'));
        foreach (['?period=nothing', '?period[]=month', ''] as $query) {
            $this->get('/dashboard'.$query)->assertInertia(fn (Page $p) => $p->where('numbers.period', 'today')->where('numbers.cards.subscriptions.total', 0));
        }
        $this->get('/dashboard?period=year')->assertInertia(fn (Page $p) => $p->where('numbers.cards.subscriptions.total', 4));
    }

    public function test_staff_get_only_the_numbers_they_may_see(): void
    {
        $role = Role::whereNotIn('slug', [Role::ADMIN, Role::TEACHER])->get()->first(fn ($role) => ! $role->permissions()->where('slug', 'finance.view')->exists());
        $numbers = app(DashboardNumbers::class)->for($this->person($role->slug), 'year');
        $this->assertArrayNotHasKey('revenue', $numbers['cards']);
        $this->assertNull($numbers['months']);
    }
}
