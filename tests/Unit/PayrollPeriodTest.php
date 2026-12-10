<?php

namespace Tests\Unit;

use App\Support\PayrollPeriod;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class PayrollPeriodTest extends TestCase
{
    private function range(string $month, int $closing): string
    {
        [$s, $e] = PayrollPeriod::range(Carbon::parse($month.'-01'), $closing);

        return $s->toDateString().' 〜 '.$e->toDateString();
    }

    public function test_末日締めは月初めから月末(): void
    {
        $this->assertSame('2026-11-01 〜 2026-11-30', $this->range('2026-11', 0));
        $this->assertSame('2026-02-01 〜 2026-02-28', $this->range('2026-02', 0));
    }

    public function test_20日締めは前月21日から当月20日(): void
    {
        $this->assertSame('2026-11-21 〜 2026-12-20', $this->range('2026-12', 20));
        $this->assertSame('2025-12-21 〜 2026-01-20', $this->range('2026-01', 20));
    }

    public function test_28日締めと1日締め(): void
    {
        $this->assertSame('2026-01-29 〜 2026-02-28', $this->range('2026-02', 28));
        $this->assertSame('2026-11-02 〜 2026-12-01', $this->range('2026-12', 1));
    }

    public function test_指定日を含む期間の対象月(): void
    {
        $this->assertSame('2026-12', PayrollPeriod::monthContaining(Carbon::parse('2026-12-20'), 20)->format('Y-m'));
        $this->assertSame('2027-01', PayrollPeriod::monthContaining(Carbon::parse('2026-12-21'), 20)->format('Y-m'));
        $this->assertSame('2026-12', PayrollPeriod::monthContaining(Carbon::parse('2026-12-31'), 0)->format('Y-m'));
    }
}
