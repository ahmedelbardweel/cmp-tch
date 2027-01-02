<?php

namespace App\Services;

use App\Models\ContentDownload;
use App\Models\Role;
use App\Models\StoreOrder;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\User;
use App\Support\SchemaReady;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/** What the charts of the dashboard draw, for the days the admin chose. Each person gets only what they may see. */
class DashboardNumbers
{
    /** Days of every choice, and how many points its small lines have. The page opens with the first. */
    public const PERIODS = ['today' => [1, 7], 'week' => [7, 7], 'month' => [30, 10], 'year' => [365, 12]];

    private const TOP = 5;

    public function __construct(private readonly VisitNumbers $visits) {}

    /** @return array<string, mixed> */
    public function for(User $user, string $period): array
    {
        [$days, $points] = self::PERIODS[$period];
        // One day is no line to draw, so its cards draw the week it ends
        $drawn = max(7, $days);
        // Times are kept in UTC
        $since = $this->today()->subDays($days - 1)->utc();
        $card = fn (array $daily) => $this->card($daily, $days, $drawn, $points);

        $finance = $user->hasPermission('finance.view');
        $revenue = $finance ? $this->revenue() : [];

        return [
            'period' => $period,
            // The days the cards draw
            'since' => $this->today()->subDays($drawn - 1)->toDateString(),
            'days' => $drawn,
            'cards' => array_filter([
                'revenue' => $finance ? $card($revenue) : null,
                'subscriptions' => $user->hasPermission('subscriptions.view') ? $card($this->daily($this->sold(), 'starts_at')) : null,
                'teachers' => $user->hasPermission('users.view')
                    ? $card($this->daily(User::where('role_id', Role::where('slug', Role::TEACHER)->value('id')), 'created_at')) : null,
                'downloads' => $user->hasPermission('content.view') ? $card($this->daily(ContentDownload::query(), 'downloaded_at')) : null,
            ]),
            'visits' => $user->hasPermission('users.view') && SchemaReady::table('site_visits') ? $this->visits->cards($drawn, $points, $days) : null,
            'months' => $finance ? $this->months($revenue) : null,
            'plans' => $user->hasPermission('subscriptions.view') ? $this->plans($since) : null,
            'subjects' => $user->hasPermission('content.view') ? $this->subjects($since) : null,
            'services' => $user->hasPermission('content.view') ? $this->services($since) : null,
        ];
    }

    /** The day begins at midnight in Saudi Arabia, as it does for the visits */
    private function today(): Carbon
    {
        return now(VisitRecorder::ZONE)->startOfDay();
    }

    /** Money that came in and stayed: plans and the store. A returned payment is no longer "completed". */
    private function revenue(): array
    {
        $plans = Transaction::where('status', Transaction::STATUS_COMPLETED)->whereIn('type', [Transaction::TYPE_PAYMENT, Transaction::TYPE_MANUAL]);
        $store = StoreOrder::where('status', StoreOrder::STATUS_PAID);
        $daily = $this->daily($plans, 'created_at', 'sum(amount)');

        foreach ($this->daily($store, 'paid_at', 'sum(total)') as $day => $amount) {
            $daily[$day] = ($daily[$day] ?? 0) + $amount;
        }

        return $daily;
    }

    /** Subscriptions that really started: not waiting for payment, and not cancelled */
    private function sold(): Builder
    {
        return Subscription::whereIn('subscriptions.status', [Subscription::STATUS_ACTIVE, Subscription::STATUS_EXPIRED]);
    }

    /** @return array<string, float> a total for every day that has one, for the longest time any chart needs */
    private function daily(Builder $query, string $column, string $total = 'count(*)'): array
    {
        // Saudi Arabia is three hours ahead all year
        $day = match ($query->getConnection()->getDriverName()) {
            'sqlite' => "date({$column}, '+3 hours')",
            'pgsql' => "date({$column} + interval '3 hours')",
            default => "date(date_add({$column}, interval 3 hour))",
        };

        return $query->toBase()
            ->where($column, '>=', $this->today()->startOfMonth()->subMonths(24)->utc())
            ->where($column, '<=', now())
            ->selectRaw("{$day} as day, {$total} as total")
            ->groupByRaw($day)
            ->pluck('total', 'day')
            ->map(fn ($value) => (float) $value)
            ->all();
    }

    /**
     * The change is against the same number of days before. Today has none: it is not over, and would seem a loss every morning.
     *
     * @return array{total: float, change: ?int, points: list<float>}
     */
    private function card(array $daily, int $days, int $drawn, int $count): array
    {
        $today = Carbon::parse($this->today()->toDateString());
        $points = array_fill(0, $count, 0.0);
        $total = $before = 0.0;

        foreach ($daily as $day => $value) {
            $ago = (int) Carbon::parse($day)->diffInDays($today);
            if ($ago < $drawn) {
                $points[intdiv(($drawn - 1 - $ago) * $count, $drawn)] += $value;
            }
            if ($ago < $days) {
                $total += $value;
            } elseif ($ago < $days * 2) {
                $before += $value;
            }
        }

        return [
            'total' => round($total, 2),
            'change' => $before > 0 && $days > 1 ? (int) round(($total - $before) / $before * 100) : null,
            'points' => array_map(fn ($value) => round($value, 2), $points),
        ];
    }

    /** @return list<array{month: string, now: float, before: float}> the last twelve months, each with the same month a year earlier */
    private function months(array $daily): array
    {
        $byMonth = [];
        foreach ($daily as $day => $value) {
            $byMonth[substr($day, 0, 7)] = ($byMonth[substr($day, 0, 7)] ?? 0) + $value;
        }

        return array_map(function (int $ago) use ($byMonth) {
            $month = $this->today()->startOfMonth()->subMonths($ago);

            return [
                'month' => $month->format('Y-m'),
                'now' => round($byMonth[$month->format('Y-m')] ?? 0, 2),
                'before' => round($byMonth[$month->copy()->subYear()->format('Y-m')] ?? 0, 2),
            ];
        }, range(11, 0));
    }

    private function plans(Carbon $since): array
    {
        return $this->top($this->sold()->where('starts_at', '>=', $since)
            ->join('subscription_plans', 'subscription_plans.id', '=', 'subscriptions.plan_id'), 'subscription_plans');
    }

    private function subjects(Carbon $since): array
    {
        return $this->top($this->downloads($since)
            ->join('subjects', 'subjects.id', '=', 'content_items.subject_id')
            ->join('grades', 'grades.id', '=', 'content_items.grade_id'), 'subjects', 'grades');
    }

    private function services(Carbon $since): array
    {
        return $this->top($this->downloads($since)->join('content_types', 'content_types.id', '=', 'content_items.content_type_id'), 'content_types');
    }

    private function downloads(Carbon $since): Builder
    {
        return ContentDownload::where('downloaded_at', '>=', $since)->join('content_items', 'content_items.id', '=', 'content_downloads.content_item_id');
    }

    /** @return list<array{name: string, note: ?string, total: int}> */
    private function top(Builder $query, string $table, ?string $noteTable = null): array
    {
        $columns = ["{$table}.id", "{$table}.name_ar", ...($noteTable ? ["{$noteTable}.id", "{$noteTable}.name_ar"] : [])];

        return $query->toBase()
            ->selectRaw("{$table}.name_ar as name, ".($noteTable ? "{$noteTable}.name_ar" : 'null').' as note, count(*) as total')
            ->groupBy($columns)
            ->orderByDesc('total')
            ->orderBy("{$table}.id")
            ->limit(self::TOP)
            ->get()
            ->map(fn ($row) => ['name' => $row->name, 'note' => $row->note, 'total' => (int) $row->total])
            ->all();
    }
}
