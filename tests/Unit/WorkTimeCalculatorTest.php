<?php

namespace Tests\Unit;

use App\Services\WorkTimeCalculator;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class WorkTimeCalculatorTest extends TestCase
{
    private function calc(string $in, string $out, int $break, bool $holiday = false)
    {
        return (new WorkTimeCalculator())->calculate(
            Carbon::parse($in), Carbon::parse($out), $break, 1000, $holiday
        );
    }

    public function test_通常勤務は残業なし(): void
    {
        $r = $this->calc('2026-11-19 09:00', '2026-11-19 18:00', 60);

        $this->assertSame(480, $r->workMinutes);
        $this->assertSame(480, $r->regularMinutes);
        $this->assertSame(0, $r->overtimeMinutes);
        $this->assertSame(8000, $r->wageAmount);
    }

    public function test_8時間超は残業(): void
    {
        $r = $this->calc('2026-11-19 09:00', '2026-11-19 20:00', 60);

        $this->assertSame(600, $r->workMinutes);
        $this->assertSame(120, $r->overtimeMinutes);
        $this->assertSame(10500, $r->wageAmount); // 8000 + 2h*1000*1.25
    }

    public function test_残業が22時を超えると深夜残業(): void
    {
        $r = $this->calc('2026-11-19 09:00', '2026-11-19 23:00', 60);

        $this->assertSame(480, $r->regularMinutes);
        $this->assertSame(240, $r->overtimeMinutes);
        $this->assertSame(60, $r->overtimeNightMinutes);
        $this->assertSame(14500, $r->wageAmount);
    }

    public function test_法定休日労働(): void
    {
        $r = $this->calc('2026-11-22 09:00', '2026-11-22 23:00', 60, holiday: true);

        $this->assertSame(720, $r->holidayMinutes);
        $this->assertSame(60, $r->holidayNightMinutes);
        $this->assertSame(0, $r->overtimeMinutes);
        $this->assertSame(17800, $r->wageAmount);
    }

    public function test_日跨ぎの夜勤(): void
    {
        $r = $this->calc('2026-11-19 22:00', '2026-11-20 07:00', 60);

        $this->assertSame(480, $r->workMinutes);
        $this->assertSame(420, $r->regularNightMinutes);
        $this->assertSame(60, $r->regularMinutes);
        $this->assertSame(9750, $r->wageAmount);
    }
}
