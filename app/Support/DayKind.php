<?php

namespace App\Support;

use App\Models\Attendance;
use Carbon\CarbonInterface;

/** 勤怠の行の色分け用の区分 */
final class DayKind
{
    /** 16時〜翌朝7時 の出勤を「夜間の出勤」として扱う */
    public const EVENING_FROM_HOUR = 16;
    public const EVENING_UNTIL_HOUR = 7;

    /** @return 'holiday'|'evening'|null  土日祝=holiday(赤) / 16時以降の出勤=evening(青) */
    public static function of(Attendance $a): ?string
    {
        if (self::isOffDay($a->work_date)) {
            return 'holiday';
        }
        if (self::isEveningStart($a)) {
            return 'evening';
        }

        return null;
    }

    /** 土曜・日曜・祝日か */
    public static function isOffDay(CarbonInterface $date): bool
    {
        return $date->isSaturday() || $date->isSunday() || JapaneseHolidays::isHoliday($date);
    }

    public static function isEveningStart(Attendance $a): bool
    {
        return self::isEveningTime($a->clock_in);
    }

    /** 16:00〜翌朝6:59 の時刻か */
    public static function isEveningTime(?CarbonInterface $time): bool
    {
        if ($time === null) {
            return false;
        }
        $h = (int) $time->format('G');

        return $h >= self::EVENING_FROM_HOUR || $h < self::EVENING_UNTIL_HOUR;
    }
}
