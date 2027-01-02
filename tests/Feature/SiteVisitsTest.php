<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\SiteVisit;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\VisitRecorder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class SiteVisitsTest extends TestCase
{
    use RefreshDatabase;

    private const PHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 Version/18.0 Mobile Safari/604.1';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        // Ten in the morning in Saudi Arabia
        $this->travelTo('2027-01-10 07:00:00');
    }

    private function person(string $role): User
    {
        return User::factory()->create(['role_id' => Role::where('slug', $role)->value('id'), 'is_active' => true, 'email_verified_at' => now()]);
    }

    /** Someone is here, in the browser with this cookie */
    private function here(string $browser, ?User $user = null, ?int $idle = null, string $agent = self::PHONE): void
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        if ($user) {
            $this->actingAs($user);
        }
        $this->withCredentials()->withCookie(VisitRecorder::COOKIE, $browser)->withHeader('User-Agent', $agent)
            ->postJson('/present', $idle === null ? [] : ['idle' => $idle])->assertNoContent();
    }

    private function numbers(string $period, callable $check): void
    {
        $this->actingAs($this->admin ??= $this->person(Role::ADMIN))->get("/visits?period={$period}")->assertOk()->assertInertia($check);
    }

    private ?User $admin = null;

    public function test_someone_who_comes_four_times_is_four_visits_and_one_person(): void
    {
        $teacher = $this->person(Role::TEACHER);
        [$phone, $laptop] = [(string) Str::uuid(), (string) Str::uuid()];

        // Moving between pages is the same visit, on a second device too
        $this->here($phone, $teacher);
        $this->travel(29)->minutes();
        $this->here($phone, $teacher);
        $this->travel(10)->minutes();
        $this->here($laptop, $teacher);
        $this->assertSame(1, SiteVisit::count());

        foreach ([$phone, $laptop, $phone] as $browser) {
            $this->travel(30)->minutes();
            $this->here($browser, $teacher);
        }
        $this->travel(2)->minutes();
        $this->here((string) Str::uuid());

        $this->numbers('today', fn (Page $page) => $page->component('Visits/Index')
            ->where('numbers.cards.totals', ['visits' => 5, 'people' => 2, 'members' => 1, 'guests' => 1, 'member_visits' => 4, 'guest_visits' => 1,
                'subscribers' => 0, 'others' => 2, 'subscriber_visits' => 0, 'other_visits' => 5])
            ->where('numbers.cards.points.visits', [0, 0, 0, 0, 0, 0, 5])
            ->where('numbers.daily.6', ['day' => '2027-01-10', 'visits' => 5, 'people' => 2])
            ->has('accounts.data', 1)->where('accounts.data.0.name', $teacher->name)->where('accounts.data.0.visits', 4)
            ->where('accounts.data.0.last_seen_at', now()->subMinutes(2)->toIso8601String()));
        $this->actingAs($this->admin)->get('/dashboard?period=month')->assertInertia(fn (Page $page) => $page
            ->where('numbers.visits.today.visits', 5)->where('numbers.visits.totals.visits', 5)->where('numbers.visits.totals.people', 2)
            ->where('numbers.visits.points.visits', [...array_fill(0, 9, 0), 5])->where('numbers.visits.points.people', [...array_fill(0, 9, 0), 2]));
    }

    public function test_the_time_between_two_signs_does_not_split_a_visit(): void
    {
        $browser = (string) Str::uuid();
        $this->here($browser);

        // Last heard 34 minutes ago, though the person was reading until 29 minutes ago
        $this->travel(34)->minutes();
        $this->here($browser, null, 29 * 60);
        $this->assertSame(1, SiteVisit::count());

        $this->travel(34)->minutes();
        $this->here($browser, null, 31 * 60);
        $this->assertSame(2, SiteVisit::count());

        // A note in the browser cannot join visits that are hours apart
        $this->travel(3)->hours();
        $this->here($browser, null, 60);
        $this->assertSame(3, SiteVisit::count());
    }

    public function test_a_visitor_who_signs_in_is_the_same_person(): void
    {
        $teacher = $this->person(Role::TEACHER);
        $browser = (string) Str::uuid();

        $this->here($browser);
        $this->travel(5)->minutes();
        $this->here($browser, $teacher);
        $this->assertSame(1, SiteVisit::count());

        // Signed out, in the same browser
        $this->travel(2)->hours();
        $this->here($browser);
        $this->assertSame([$teacher->id, $teacher->id], SiteVisit::orderBy('id')->pluck('user_id')->all());

        // Another person who uses the same computer is another person
        $this->travel(1)->minutes();
        $this->here($browser, $this->person(Role::TEACHER));
        $this->numbers('today', fn (Page $page) => $page->where('numbers.cards.totals.visits', 3)->where('numbers.cards.totals.people', 2)->where('numbers.cards.totals.guests', 0));
    }

    public function test_the_cards_put_every_day_in_its_own_point(): void
    {
        $teacher = $this->person(Role::TEACHER);
        $today = '2027-06-30';
        $this->travelTo("{$today} 09:00:00");
        // Every day of a year once, and the day before it, which no card shows
        foreach (range(0, 365) as $ago) {
            $day = now()->subDays($ago);
            SiteVisit::create(['user_id' => $teacher->id, 'visitor' => (string) Str::uuid(), 'day' => $day->toDateString(), 'started_at' => $day, 'last_seen_at' => $day]);
        }
        foreach (['month' => [30, 10], 'quarter' => [90, 15], 'year' => [365, 12]] as $period => [$days, $count]) {
            // The division the other cards use
            $expected = array_fill(0, $count, 0);
            foreach (range(0, $days - 1) as $n) {
                $expected[intdiv($n * $count, $days)]++;
            }
            $this->actingAs($this->admin ??= $this->person(Role::ADMIN))->get("/dashboard?period={$period}")->assertInertia(fn (Page $page) => $page
                ->where('numbers.visits.totals.visits', $days)->where('numbers.visits.totals.people', 1)
                ->where('numbers.visits.points.visits', $expected)->where('numbers.visits.points.people', array_fill(0, $count, 1)));
        }
    }

    private function subscribe(User $user, string $from, string $to, string $status = 'active'): Subscription
    {
        $plan = SubscriptionPlan::first() ?? SubscriptionPlan::forceCreate(['slug' => 'trial', 'name_ar' => 'باقة', 'name_en' => 'Plan', 'price' => 99, 'duration_days' => 30]);

        return Subscription::create(['user_id' => $user->id, 'plan_id' => $plan->id, 'status' => $status, 'original_price' => 99, 'final_price' => 99, 'starts_at' => $from, 'ends_at' => $to]);
    }

    public function test_visitors_with_a_subscription_and_without_one_make_up_everybody(): void
    {
        [$paying, $unpaid, $ended, $later, $free] = array_map(fn () => $this->person(Role::TEACHER), range(1, 5));
        $subscription = $this->subscribe($paying, '2027-01-01', '2027-02-01');
        $this->subscribe($unpaid, '2027-01-01', '2027-02-01', 'pending');
        $this->subscribe($ended, '2026-12-01', '2027-01-09');
        $browser = (string) Str::uuid();

        foreach ([$paying, $unpaid, $ended, $later, $free] as $teacher) {
            $this->here((string) Str::uuid(), $teacher);
        }
        $this->here($browser);
        $this->travel(1)->hours();
        $this->here((string) Str::uuid(), $paying);
        $check = fn (array $numbers) => $this->actingAs($this->admin ??= $this->person(Role::ADMIN))->get('/dashboard?period=month')
            ->assertInertia(fn (Page $page) => $page->where('numbers.visits.subscriptions', true)
                ->where('numbers.visits.totals', fn ($totals) => collect($totals)->only(array_keys($numbers))->all() == $numbers)
                ->where('numbers.visits.points.subscribers.9', $numbers['subscribers'])->where('numbers.visits.points.others.9', $numbers['others']));
        $check(['visits' => 7, 'people' => 6, 'subscribers' => 1, 'others' => 5, 'subscriber_visits' => 2, 'other_visits' => 5, 'members' => 5]);

        // Cancelled today: the visits before it were those of a subscriber, and stay so
        $subscription->update(['status' => 'cancelled', 'cancelled_at' => now()]);
        $this->travel(1)->hours();
        $this->here((string) Str::uuid(), $paying);
        $check(['visits' => 8, 'people' => 6, 'subscribers' => 1, 'others' => 5, 'subscriber_visits' => 2, 'other_visits' => 6]);

        // Subscribes in the middle of a visit
        $this->here((string) Str::uuid(), $later);
        $this->subscribe($later, now()->toDateTimeString(), '2027-02-01');
        $this->travel(6)->minutes();
        $this->here((string) Str::uuid(), $later);
        $check(['visits' => 9, 'people' => 6, 'subscribers' => 2, 'others' => 4, 'subscriber_visits' => 3, 'other_visits' => 6]);
    }

    public function test_the_first_visits_learn_their_subscription_and_the_site_works_before_that(): void
    {
        $migration = require database_path('migrations/2027_01_01_030001_add_subscribed_to_site_visits.php');
        $migration->down();
        [$paying, $free] = [$this->person(Role::TEACHER), $this->person(Role::TEACHER)];
        $this->subscribe($paying, '2027-01-01', '2027-02-01');
        $this->here((string) Str::uuid(), $paying);
        $this->here((string) Str::uuid(), $free);
        $this->admin = $this->person(Role::ADMIN);
        $this->actingAs($this->admin)->get('/dashboard')->assertInertia(fn (Page $page) => $page->where('numbers.visits.subscriptions', false)->where('numbers.visits.totals.people', 2));

        $migration->up();
        $this->assertSame([$paying->id], SiteVisit::where('subscribed', true)->pluck('user_id')->all());
    }

    public function test_days_follow_saudi_arabia_and_a_person_is_counted_once_in_a_week(): void
    {
        $teacher = $this->person(Role::TEACHER);
        $browser = (string) Str::uuid();

        // 23:50 on the tenth there, then 00:30 on the eleventh: both the tenth in London
        $this->travelTo('2027-01-10 20:50:00');
        $this->here($browser, $teacher);
        $this->travelTo('2027-01-10 21:30:00');
        $this->here($browser, $teacher);
        $this->travelTo('2027-01-12 09:00:00');
        $this->here($browser, $teacher);

        // Today is counted alone, and drawn beside the days before it
        $this->numbers('today', fn (Page $page) => $page->where('numbers.cards.totals.visits', 1)->where('numbers.cards.points.visits', [0, 0, 0, 0, 1, 1, 1]));
        $this->numbers('week', fn (Page $page) => $page->where('numbers.cards.totals.visits', 3)->where('numbers.cards.totals.people', 1)
            ->where('numbers.began', '2027-01-10')
            ->where('numbers.daily', fn ($days) => collect($days)->pluck('visits', 'day')->slice(-3)->all() === ['2027-01-10' => 1, '2027-01-11' => 1, '2027-01-12' => 1]));

        $this->travelTo('2027-01-18 09:00:00');
        $this->numbers('week', fn (Page $page) => $page->where('numbers.cards.totals.visits', 1));
        $this->numbers('month', fn (Page $page) => $page->where('numbers.cards.totals.visits', 3)->has('numbers.daily', 30));
    }

    public function test_staff_robots_and_browsers_without_cookies_are_not_counted(): void
    {
        $browser = (string) Str::uuid();

        // The owner looks at the site first, and then signs in
        $this->here($browser);
        $this->assertSame(1, SiteVisit::count());
        $this->here($browser, $this->person(Role::ADMIN));
        $this->here('staff');
        $this->here((string) Str::uuid(), $this->person(Role::CONTENT_MANAGER));
        $this->here((string) Str::uuid(), null, null, 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)');
        $this->here((string) Str::uuid(), null, null, 'Mozilla/5.0 (Windows NT 10.0) AppleWebKit/537.36 Claude/20.1 Chrome/156.0 Safari/537.36');
        $this->assertSame(0, SiteVisit::count());
    }

    public function test_an_admin_starts_the_counting_again(): void
    {
        $guest = (string) Str::uuid();
        $this->here($guest);
        $this->actingAs($this->person(Role::CONTENT_MANAGER))->delete('/visits')->assertForbidden();
        $this->assertSame(1, SiteVisit::count());

        $this->actingAs($this->admin = $this->person(Role::ADMIN))->delete('/visits')->assertSessionHas('success');
        $this->assertSame(0, SiteVisit::count());
        // Without a choice the page shows the same days as the dashboard
        $this->get('/visits')->assertInertia(fn (Page $page) => $page
            ->where('numbers.period', 'year')->where('numbers.began', null)->where('numbers.cards.counted', 365)->has('numbers.cards.points.visits', 12)->has('numbers.daily', 30)->where('numbers.cards.totals.visits', 0)->where('canReset', true));

        // Whoever comes next is counted
        $this->here($guest);
        $this->assertSame(1, SiteVisit::count());
    }

    public function test_a_browser_that_keeps_no_cookies_is_not_counted(): void
    {
        $this->withHeader('User-Agent', self::PHONE)->postJson('/present')->assertNoContent();
        $this->assertSame(0, SiteVisit::count());
    }

    public function test_only_those_who_may_see_accounts_see_the_visits(): void
    {
        $this->get('/visits')->assertRedirect('/login');
        $this->actingAs($this->person(Role::TEACHER))->get('/visits')->assertForbidden();
        $this->numbers('nonsense', fn (Page $page) => $page->where('numbers.period', 'year')->where('numbers.began', null)->where('numbers.cards.totals.visits', 0));
    }

    public function test_visits_outlive_the_account(): void
    {
        $teacher = $this->person(Role::TEACHER);
        $this->here((string) Str::uuid(), $teacher);
        $teacher->delete();

        $this->numbers('today', fn (Page $page) => $page->where('numbers.cards.totals.visits', 1)->where('numbers.cards.totals.people', 1)->has('accounts.data', 0));
    }
}
