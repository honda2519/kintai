<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonInterface;

/**
 * その日に適用する時給を決める。
 *  - 通常: ユーザーの時給
 *  - 土曜・日曜・祝日、または 16時〜翌朝7時 の間に出勤: ユーザーの時給 + 管理者が設定した「加算」(全員共通)
 *    (両方に当てはまっても加算は1回だけ)
 * 残業・深夜・日曜(法定休日)の割増は、ここで決めた時給にそのまま上乗せされる(WorkTimeCalculator)。
 */
final class HourlyWage
{
    /** 加算の対象か(土日祝、または夜間の出勤) */
    public static function qualifies(CarbonInterface $date, ?CarbonInterface $clockIn): bool
    {
        return DayKind::isOffDay($date) || DayKind::isEveningTime($clockIn);
    }

    /**
     * $clockIn を省略したときは、$date に時刻が入っていればそれを出勤時刻とみなす
     * (打刻のように「いま」を渡す場合)。日付だけ(0:00)のときは時刻なし=夜間判定なし。
     */
    public static function forDate(User $user, CarbonInterface $date, ?CarbonInterface $clockIn = null): int
    {
        if ($clockIn === null && $date->format('H:i:s') !== '00:00:00') {
            $clockIn = $date;
        }

        $base = (int) ($user->hourly_wage ?? 1100);

        return self::qualifies($date, $clockIn) ? $base + Setting::holidayBonus() : $base;
    }
}
