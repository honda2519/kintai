<?php

namespace App\Support;

use DateTimeImmutable;
use DateTimeInterface;

/**
 * 日本の祝日判定(2020年以降を想定)。
 * 春分・秋分は 1980〜2099年向けの近似式。法改正で祝日が増減した場合は forYear() を更新すること。
 */
final class JapaneseHolidays
{
    /** @var array<int, array<string, string>> */
    private static array $cache = [];

    public static function isHoliday(DateTimeInterface $date): bool
    {
        return isset(self::forYear((int) $date->format('Y'))[$date->format('Y-m-d')]);
    }

    public static function name(DateTimeInterface $date): ?string
    {
        return self::forYear((int) $date->format('Y'))[$date->format('Y-m-d')] ?? null;
    }

    /** @return array<string, string> 'Y-m-d' => 祝日名 */
    public static function forYear(int $year): array
    {
        if (isset(self::$cache[$year])) {
            return self::$cache[$year];
        }

        $h = [];
        $add = function (int $m, int $d, string $name) use (&$h, $year): void {
            $h[sprintf('%04d-%02d-%02d', $year, $m, $d)] = $name;
        };

        $add(1, 1, '元日');
        $add(1, self::nthMonday($year, 1, 2), '成人の日');
        $add(2, 11, '建国記念の日');
        $add(2, 23, '天皇誕生日');
        $add(3, self::springEquinox($year), '春分の日');
        $add(4, 29, '昭和の日');
        $add(5, 3, '憲法記念日');
        $add(5, 4, 'みどりの日');
        $add(5, 5, 'こどもの日');

        // 2020・2021年はオリンピックに伴う特例日
        if ($year === 2020) {
            $add(7, 23, '海の日');
            $add(7, 24, 'スポーツの日');
            $add(8, 10, '山の日');
        } elseif ($year === 2021) {
            $add(7, 22, '海の日');
            $add(7, 23, 'スポーツの日');
            $add(8, 8, '山の日');
        } else {
            $add(7, self::nthMonday($year, 7, 3), '海の日');
            $add(8, 11, '山の日');
            $add(10, self::nthMonday($year, 10, 2), 'スポーツの日');
        }

        $add(9, self::nthMonday($year, 9, 3), '敬老の日');
        $add(9, self::autumnEquinox($year), '秋分の日');
        $add(11, 3, '文化の日');
        $add(11, 23, '勤労感謝の日');

        // 振替休日: 日曜の祝日は、次の「祝日でない日」が休日になる
        $base = $h;
        ksort($base);
        foreach (array_keys($base) as $date) {
            $d = new DateTimeImmutable($date);
            if ($d->format('w') !== '0') {
                continue;
            }
            $next = $d->modify('+1 day');
            while (isset($h[$next->format('Y-m-d')])) {
                $next = $next->modify('+1 day');
            }
            $h[$next->format('Y-m-d')] = '振替休日';
        }

        // 国民の休日: 前日と翌日が祝日に挟まれた平日
        $day = new DateTimeImmutable("$year-01-02");
        $end = new DateTimeImmutable("$year-12-30");
        while ($day <= $end) {
            $key = $day->format('Y-m-d');
            if (
                !isset($h[$key])
                && $day->format('w') !== '0'
                && isset($h[$day->modify('-1 day')->format('Y-m-d')])
                && isset($h[$day->modify('+1 day')->format('Y-m-d')])
            ) {
                $h[$key] = '国民の休日';
            }
            $day = $day->modify('+1 day');
        }

        ksort($h);

        return self::$cache[$year] = $h;
    }

    private static function nthMonday(int $year, int $month, int $n): int
    {
        $first = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
        $isoDow = (int) $first->format('N'); // 月=1 … 日=7
        $firstMonday = 1 + ((8 - $isoDow) % 7);

        return $firstMonday + 7 * ($n - 1);
    }

    private static function springEquinox(int $year): int
    {
        return (int) floor(20.8431 + 0.242194 * ($year - 1980) - floor(($year - 1980) / 4));
    }

    private static function autumnEquinox(int $year): int
    {
        return (int) floor(23.2488 + 0.242194 * ($year - 1980) - floor(($year - 1980) / 4));
    }
}
