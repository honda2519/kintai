<?php

declare(strict_types=1);

namespace App\Services;

/**
 * 1日分の勤務時間計算結果(単位はすべて「分」)
 */
final class WorkTimeResult
{
    public function __construct(
        public readonly int $workMinutes,            // 実労働時間(休憩除く)
        public readonly int $regularMinutes,         // 所定内・昼間
        public readonly int $regularNightMinutes,    // 所定内・深夜
        public readonly int $overtimeMinutes,        // 法定外残業・昼間
        public readonly int $overtimeNightMinutes,   // 法定外残業・深夜
        public readonly int $holidayMinutes,         // 法定休日労働・昼間
        public readonly int $holidayNightMinutes,    // 法定休日労働・深夜
        public readonly int $wageAmount,             // 賃金合計(円)
    ) {
    }

    /** Attendanceモデルのカラム名に対応した配列 */
    public function toArray(): array
    {
        return [
            'work_minutes' => $this->workMinutes,
            'regular_minutes' => $this->regularMinutes,
            'regular_night_minutes' => $this->regularNightMinutes,
            'overtime_minutes' => $this->overtimeMinutes,
            'overtime_night_minutes' => $this->overtimeNightMinutes,
            'holiday_minutes' => $this->holidayMinutes,
            'holiday_night_minutes' => $this->holidayNightMinutes,
            'wage_amount' => $this->wageAmount,
        ];
    }
}
