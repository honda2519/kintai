<?php

namespace Tests\Unit;

use App\Support\JapaneseHolidays;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class JapaneseHolidaysTest extends TestCase
{
    private function dates(int $year): array
    {
        return array_map(fn ($k) => substr($k, 5), array_keys(JapaneseHolidays::forYear($year)));
    }

    public function test_2026年の祝日(): void
    {
        $this->assertSame([
            '01-01', '01-12', '02-11', '02-23', '03-20', '04-29', '05-03', '05-04', '05-05', '05-06',
            '07-20', '08-11', '09-21', '09-22', '09-23', '10-12', '11-03', '11-23',
        ], $this->dates(2026));
    }

    public function test_振替休日と国民の休日(): void
    {
        $this->assertSame('振替休日', JapaneseHolidays::name(new DateTimeImmutable('2026-05-06')));
        $this->assertSame('国民の休日', JapaneseHolidays::name(new DateTimeImmutable('2026-09-22')));
        $this->assertSame('振替休日', JapaneseHolidays::name(new DateTimeImmutable('2025-11-24')));
    }

    public function test_2025年と2027年の祝日(): void
    {
        $this->assertSame([
            '01-01', '01-13', '02-11', '02-23', '02-24', '03-20', '04-29', '05-03', '05-04', '05-05', '05-06',
            '07-21', '08-11', '09-15', '09-23', '10-13', '11-03', '11-23', '11-24',
        ], $this->dates(2025));
        $this->assertSame([
            '01-01', '01-11', '02-11', '02-23', '03-21', '03-22', '04-29', '05-03', '05-04', '05-05',
            '07-19', '08-11', '09-20', '09-23', '10-11', '11-03', '11-23',
        ], $this->dates(2027));
    }

    public function test_平日は祝日ではない(): void
    {
        $this->assertFalse(JapaneseHolidays::isHoliday(new DateTimeImmutable('2026-11-18')));
        $this->assertTrue(JapaneseHolidays::isHoliday(new DateTimeImmutable('2026-11-23')));
    }
}
