<?php

namespace App\Models;

use App\Services\WorkTimeCalculator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'work_date', 'clock_in', 'clock_out',
        'break_minutes', 'hourly_wage', 'is_legal_holiday',
    ];

    protected $casts = [
        'work_date' => 'date',
        'clock_in' => 'datetime',
        'clock_out' => 'datetime',
        'is_legal_holiday' => 'boolean',
    ];

    protected static function booted(): void
    {
        // 退勤時刻が入っていれば、保存のたびに自動で再計算する
        static::saving(function (Attendance $a) {
            if ($a->clock_in === null || $a->clock_out === null) {
                return;
            }

            $result = app(WorkTimeCalculator::class)->calculate(
                clockIn: $a->clock_in,
                clockOut: $a->clock_out,
                breakMinutes: (int) $a->break_minutes,
                hourlyWage: (int) $a->hourly_wage,
                isLegalHoliday: (bool) $a->is_legal_holiday,
            );

            $a->forceFill($result->toArray());
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
