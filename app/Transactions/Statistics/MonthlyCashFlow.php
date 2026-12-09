<?php

namespace App\Transactions\Statistics;

use App\Transactions\Ingest\Enums\Source;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class MonthlyCashFlow
{
    public function summarize(Builder $transactions): array
    {
        $today = CarbonImmutable::today();
        $days = $transactions->toBase()
            ->where('date', '<=', $today->toDateString())
            ->select('date')
            ->selectRaw("SUM(CASE WHEN type = 'credit' THEN amount ELSE 0 END) AS inflow")
            ->selectRaw("SUM(CASE WHEN type = 'debit' THEN amount ELSE 0 END) AS outflow")
            ->selectRaw(
                "SUM(CASE WHEN source_provider = ? AND source_type = ? AND type = 'credit'
                    THEN amount ELSE 0 END) AS dividend_inflow",
                [Source::TradeRepublic->value, 'DIVIDEND']
            )
            ->selectRaw(
                "SUM(CASE WHEN source_provider = ? AND source_type = ? THEN
                    CASE WHEN type = 'credit' THEN amount WHEN type = 'debit' THEN -CAST(amount AS SIGNED) ELSE 0 END
                    ELSE 0 END) AS dividends",
                [Source::TradeRepublic->value, 'DIVIDEND']
            )
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $currentMonth = $today->startOfMonth();
        $months = [];
        if ($days->isNotEmpty()) {
            $byMonth = $days->groupBy(fn ($day) => substr($day->date, 0, 7));
            for ($month = CarbonImmutable::parse($days->first()->date)->startOfMonth();
                $month <= $currentMonth; $month = $month->addMonth()) {
                $key = $month->format('Y-m');
                $entries = $byMonth->get($key, collect());
                $months[] = [
                    'month' => $key,
                    'inflow' => $entries->sum('inflow'),
                    'dividend_inflow' => $entries->sum('dividend_inflow'),
                    'outflow' => $entries->sum('outflow'),
                    'dividends' => $entries->sum('dividends'),
                ];
            }
        }

        return [
            'months' => $months,
            'current_month' => $currentMonth->format('Y-m'),
            'default_from' => $currentMonth->subMonths(12)->format('Y-m'),
        ];
    }
}
