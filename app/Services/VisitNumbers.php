<?php

namespace App\Services;

use App\Models\SiteVisit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

/** Counts the visits, and the different people behind them: someone who came four times is four visits and one person */
class VisitNumbers
{
    /** Days of every choice. Today is drawn beside the week it belongs to. */
    public const PERIODS = ['today' => 1, 'week' => 7, 'month' => 30];

    private const TOTALS = 'count(*) as visits, count(distinct user_id) as members,
        count(distinct case when user_id is null then visitor end) as guests,
        count(user_id) as member_visits';

    /** @return array<string, mixed> */
    public function for(string $period): array
    {
        $since = $this->since(self::PERIODS[$period]);
        $drawn = max(7, self::PERIODS[$period]);

        return [
            'period' => $period,
            'began' => $this->day(SiteVisit::min('day')),
            'totals' => $this->totals(SiteVisit::where('day', '>=', $since)->selectRaw(self::TOTALS)->toBase()->first()),
            'daily' => $this->daily($drawn),
        ];
    }

    /** @return array{visits: int, people: int} */
    public function today(): array
    {
        return array_intersect_key($this->totals(SiteVisit::where('day', $this->since(1))->selectRaw(self::TOTALS)->toBase()->first()), ['visits' => 0, 'people' => 0]);
    }

    /** Every account that came, the most frequent first */
    public function accounts(string $period): LengthAwarePaginator
    {
        return SiteVisit::query()->toBase()
            ->join('users', 'users.id', '=', 'site_visits.user_id')
            ->where('site_visits.day', '>=', $this->since(self::PERIODS[$period]))
            ->groupBy('users.id', 'users.name', 'users.email')
            ->selectRaw('users.id, users.name, users.email, count(*) as visits, max(site_visits.last_seen_at) as last_seen_at')
            ->orderByDesc('visits')->orderByDesc('last_seen_at')->orderBy('users.id')
            ->paginate(20)->withQueryString()
            ->through(fn ($row) => [
                'id' => $row->id, 'name' => $row->name, 'email' => $row->email, 'visits' => (int) $row->visits,
                'last_seen_at' => Carbon::parse($row->last_seen_at)->toIso8601String(),
            ]);
    }

    /** @return list<array{day: string, visits: int, people: int}> */
    private function daily(int $days): array
    {
        $rows = SiteVisit::where('day', '>=', $this->since($days))->groupBy('day')->selectRaw('day, '.self::TOTALS)
            ->toBase()->get()->keyBy(fn ($row) => $this->day($row->day));

        return array_map(function (int $ago) use ($rows) {
            $day = $this->since($ago + 1);
            $totals = $this->totals($rows->get($day));

            return ['day' => $day, 'visits' => $totals['visits'], 'people' => $totals['people']];
        }, range($days - 1, 0));
    }

    /** @return array<string, int> */
    private function totals(?object $row): array
    {
        $visits = (int) ($row->visits ?? 0);
        $members = (int) ($row->members ?? 0);
        $guests = (int) ($row->guests ?? 0);
        $memberVisits = (int) ($row->member_visits ?? 0);

        return ['visits' => $visits, 'people' => $members + $guests, 'members' => $members, 'guests' => $guests,
            'member_visits' => $memberVisits, 'guest_visits' => $visits - $memberVisits];
    }

    /** The first of this many days, today included, by the clock of Saudi Arabia */
    private function since(int $days): string
    {
        return now(VisitRecorder::ZONE)->subDays($days - 1)->toDateString();
    }

    private function day(?string $value): ?string
    {
        return $value ? substr($value, 0, 10) : null;
    }
}
