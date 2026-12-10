<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Carbon\CarbonInterface;

/**
 * 給与の集計期間。締め日が属する月を「対象月」と呼ぶ。
 * 例: 締め日20日 → 2026年12月分 = 2026/11/21 〜 2026/12/20
 */
final class PayrollPeriod
{
    /** @return array{0: Carbon, 1: Carbon} [開始日, 締め日] */
    public static function range(CarbonInterface $month, int $closingDay): array
    {
        $first = Carbon::create($month->year, $month->month, 1)->startOfDay();

        if ($closingDay <= 0) {
            return [$first->copy(), $first->copy()->endOfMonth()->startOfDay()];
        }

        $end = $first->copy()->day($closingDay);
        $start = $first->copy()->subMonthNoOverflow()->day($closingDay)->addDay();

        return [$start, $end];
    }

    /** 指定日を含む期間の対象月(その月の1日を返す) */
    public static function monthContaining(CarbonInterface $date, int $closingDay): Carbon
    {
        $month = Carbon::create($date->year, $date->month, 1)->startOfDay();
        if ($closingDay > 0 && $date->day > $closingDay) {
            $month->addMonthNoOverflow();
        }

        return $month;
    }
}
