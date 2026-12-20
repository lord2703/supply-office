<?php

namespace App\Support;

use App\Models\Ris;
use App\Models\Transaction;
use Illuminate\Support\Carbon;

// Days, weeks, months and years a report can cover.
class ReportPeriod
{
    // Gets the one-click periods: label => [from, to].
    public static function quick(): array
    {
        $today     = today();
        $lastMonth = $today->copy()->subMonthNoOverflow();

        return array_map(fn($range) => [$range[0]->toDateString(), $range[1]->toDateString()], [
            'Today'      => [$today, $today],
            'Yesterday'  => [$today->copy()->subDay(), $today->copy()->subDay()],
            'This Week'  => [$today->copy()->startOfWeek(), $today->copy()->endOfWeek()],
            'This Month' => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()],
            'Last Month' => [$lastMonth->copy()->startOfMonth(), $lastMonth->copy()->endOfMonth()],
            'This Year'  => [$today->copy()->startOfYear(), $today->copy()->endOfYear()],
        ]);
    }

    // Gets the years that have records, newest first.
    public static function years(): array
    {
        $first = collect([Transaction::min('created_at'), Ris::min('created_at')])->filter()->min();

        return range(now()->year, $first ? min(now()->year, Carbon::parse($first)->year) : now()->year);
    }

    // Gets the month (0 for a whole year) and year a range covers, or nulls if it is something else.
    public static function monthAndYear(?string $from, ?string $to): array
    {
        if ($from && $to) {
            [$start, $end] = [Carbon::parse($from), Carbon::parse($to)];

            if ($start->isSameDay($start->copy()->startOfMonth()) && $end->isSameDay($start->copy()->endOfMonth())) {
                return [$start->month, $start->year];
            }
            if ($start->isSameDay($start->copy()->startOfYear()) && $end->isSameDay($start->copy()->endOfYear())) {
                return [0, $start->year];
            }
        }

        return [null, null];
    }

    // Describes a range, e.g. "December 2026" or "December 1, 2026 to December 15, 2026".
    public static function label(?string $from, ?string $to): string
    {
        [$month, $year] = self::monthAndYear($from, $to);
        $day = fn(string $date) => Carbon::parse($date)->format('F j, Y');

        return match (true) {
            !$from && !$to => 'All dates',
            $month === 0   => "Year $year",
            $month !== null => Carbon::create($year, $month)->format('F Y'),
            !$to           => 'From ' . $day($from),
            !$from         => 'Up to ' . $day($to),
            $day($from) === $day($to) => $day($from),
            default        => $day($from) . ' to ' . $day($to),
        };
    }
}
