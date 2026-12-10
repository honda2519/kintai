<?php

declare(strict_types=1);

namespace App\Services;

use Carbon\CarbonInterface;
use InvalidArgumentException;

/**
 * 勤務時間・残業・深夜残業の計算サービス。
 *
 * 1分単位で判定して集計するため、日跨ぎ・深夜帯・休憩の扱いが単純で正確になります。
 *
 * 前提(日本の労基法ベース):
 *  - 深夜帯は 22:00〜翌5:00
 *  - 1日の法定労働時間は 8時間(480分)。超えた分は法定外残業
 *  - 法定休日の労働は全て休日労働として扱う(8時間超でも割増率は同じ)
 *  - 休憩は「日中帯の最初の N 分」から差し引く(昼休憩を想定)
 *  - 休日判定は出勤日(出勤時刻の日付)で行う
 *
 * 割増率は percent 整数で保持(125 = 1.25倍)。
 * 月給制で基本給に所定内賃金が含まれる場合は regular を 0、regular_night を 25 にする。
 */
final class WorkTimeCalculator
{
    public const DEFAULT_RATES = [
        'regular' => 100,        // 所定内・昼間
        'regular_night' => 125,  // 所定内・深夜
        'overtime' => 125,       // 法定外残業
        'overtime_night' => 150, // 法定外残業+深夜
        'holiday' => 135,        // 法定休日
        'holiday_night' => 160,  // 法定休日+深夜
    ];

    private const NIGHT_START_HOUR = 22;
    private const NIGHT_END_HOUR = 5;

    /** @var array<string,int> */
    private array $rates;

    public function __construct(
        private readonly int $legalDailyMinutes = 480,
        array $rates = [],
    ) {
        $this->rates = array_merge(self::DEFAULT_RATES, $rates);
    }

    public function calculate(
        CarbonInterface $clockIn,
        CarbonInterface $clockOut,
        int $breakMinutes,
        int $hourlyWage,
        bool $isLegalHoliday = false,
    ): WorkTimeResult {
        if ($clockOut->lessThanOrEqualTo($clockIn)) {
            throw new InvalidArgumentException('退勤時刻は出勤時刻より後にしてください。');
        }
        if ($breakMinutes < 0 || $hourlyWage < 0) {
            throw new InvalidArgumentException('休憩時間と時給は0以上にしてください。');
        }

        $buckets = array_fill_keys(array_keys(self::DEFAULT_RATES), 0);
        $breakLeft = $breakMinutes;
        $worked = 0;

        // 秒は切り捨てて分単位で扱う
        $cursor = $clockIn->copy()->startOfMinute();
        $end = $clockOut->copy()->startOfMinute();

        while ($cursor->lessThan($end)) {
            $isNight = $this->isNight($cursor);

            if ($breakLeft > 0 && !$isNight) {
                $breakLeft--;
            } else {
                if ($isLegalHoliday) {
                    $key = $isNight ? 'holiday_night' : 'holiday';
                } elseif ($worked >= $this->legalDailyMinutes) {
                    $key = $isNight ? 'overtime_night' : 'overtime';
                } else {
                    $key = $isNight ? 'regular_night' : 'regular';
                }
                $buckets[$key]++;
                $worked++;
            }

            $cursor->addMinute();
        }

        return new WorkTimeResult(
            workMinutes: $worked,
            regularMinutes: $buckets['regular'],
            regularNightMinutes: $buckets['regular_night'],
            overtimeMinutes: $buckets['overtime'],
            overtimeNightMinutes: $buckets['overtime_night'],
            holidayMinutes: $buckets['holiday'],
            holidayNightMinutes: $buckets['holiday_night'],
            wageAmount: $this->wage($buckets, $hourlyWage),
        );
    }

    private function isNight(CarbonInterface $t): bool
    {
        $h = $t->hour;

        return $h >= self::NIGHT_START_HOUR || $h < self::NIGHT_END_HOUR;
    }

    /** 分×時給×割増率を整数のまま合算し、最後に1回だけ四捨五入(円) */
    private function wage(array $buckets, int $hourlyWage): int
    {
        $sum = 0;
        foreach ($buckets as $key => $minutes) {
            $sum += $minutes * $hourlyWage * $this->rates[$key];
        }

        return (int) round($sum / 6000); // 60分 × 100(%)
    }
}
