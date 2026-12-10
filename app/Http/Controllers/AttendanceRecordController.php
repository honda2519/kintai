<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Support\HourlyWage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** 打刻忘れ用: 勤怠の手入力・修正・削除(自分の記録のみ) */
class AttendanceRecordController extends Controller
{
    public function index(Request $request): View
    {
        $attendances = Attendance::where('user_id', $request->user()->id)
            ->orderByDesc('work_date')
            ->orderByDesc('clock_in')
            ->limit(60)
            ->get();

        return view('attendance.records', ['attendances' => $attendances]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $this->validated($request);
        $date = Carbon::parse($data['work_date'])->startOfDay();
        [$in, $out] = $this->resolveTimes($date, $data);
        $this->ensureNoDuplicate($user->id, $date);

        Attendance::create([
            'user_id' => $user->id,
            'work_date' => $date->toDateString(),
            'clock_in' => $in,
            'clock_out' => $out,
            'break_minutes' => $data['break_minutes'] ?? $this->autoBreakMinutes((int) $in->diffInMinutes($out)),
            'hourly_wage' => $this->requestedWage($request, $data) ?? HourlyWage::forDate($user, $date, $in),
            'is_legal_holiday' => $date->isSunday(),
        ]);

        return redirect()->route('attendance.records')->with('status', '勤怠を追加しました。');
    }

    public function edit(Request $request, Attendance $attendance): View
    {
        $this->authorizeOwner($request, $attendance);

        return view('attendance.edit', ['attendance' => $attendance]);
    }

    public function update(Request $request, Attendance $attendance): RedirectResponse
    {
        $this->authorizeOwner($request, $attendance);

        $data = $this->validated($request);
        $date = Carbon::parse($data['work_date'])->startOfDay();
        [$in, $out] = $this->resolveTimes($date, $data);
        $this->ensureNoDuplicate($attendance->user_id, $date, $attendance->id);

        $oldDate = $attendance->work_date->copy();
        $oldIn = $attendance->clock_in?->copy();
        $attendance->work_date = $date->toDateString();
        $attendance->clock_in = $in;
        $attendance->clock_out = $out;
        $attendance->break_minutes = $data['break_minutes'] ?? $this->autoBreakMinutes((int) $in->diffInMinutes($out));
        $attendance->is_legal_holiday = $date->isSunday();
        $wage = $this->requestedWage($request, $data);
        if ($wage !== null) {
            $attendance->hourly_wage = $wage;
        } elseif (HourlyWage::qualifies($oldDate, $oldIn) !== HourlyWage::qualifies($date, $in)) {
            // 加算の対象(土日祝・夜間出勤)かどうかが変わったときは、時給を切り替える
            $attendance->hourly_wage = HourlyWage::forDate($request->user(), $date, $in);
        }
        $attendance->save(); // 保存時に Attendance モデルが残業・深夜・賃金を再計算する

        return redirect()->route('attendance.records')->with('status', '勤怠を更新しました。');
    }

    public function destroy(Request $request, Attendance $attendance): RedirectResponse
    {
        $this->authorizeOwner($request, $attendance);
        $attendance->delete();

        return redirect()->route('attendance.records')->with('status', '勤怠を削除しました。');
    }

    /** 時給の変更は管理者のみ。一般ユーザーが送ってきた値は無視する */
    private function requestedWage(Request $request, array $data): ?int
    {
        if ($request->user()->role !== 'admin' || ! isset($data['hourly_wage'])) {
            return null;
        }

        return (int) $data['hourly_wage'];
    }

    private function authorizeOwner(Request $request, Attendance $attendance): void
    {
        // 他人の記録は存在しないものとして扱う
        abort_unless($attendance->user_id === $request->user()->id, 404);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'work_date' => ['required', 'date', 'before_or_equal:today'],
            'clock_in' => ['required', 'date_format:H:i'],
            'clock_out' => ['required', 'date_format:H:i'],
            'break_minutes' => ['nullable', 'integer', 'min:0', 'max:600'],
            'hourly_wage' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ], [
            'hourly_wage.integer' => '時給は整数で入力してください。',
            'hourly_wage.min' => '時給は1〜100000円で入力してください。',
            'hourly_wage.max' => '時給は1〜100000円で入力してください。',
            'work_date.required' => '日付を入力してください。',
            'work_date.date' => '日付を正しく入力してください。',
            'work_date.before_or_equal' => '未来の日付は入力できません。',
            'clock_in.required' => '出勤時刻を入力してください。',
            'clock_in.date_format' => '出勤時刻を正しく入力してください。',
            'clock_out.required' => '退勤時刻を入力してください。',
            'clock_out.date_format' => '退勤時刻を正しく入力してください。',
            'break_minutes.integer' => '休憩は整数(分)で入力してください。',
            'break_minutes.min' => '休憩は0〜600分で入力してください。',
            'break_minutes.max' => '休憩は0〜600分で入力してください。',
        ]);
    }

    /** 退勤が出勤以前の時刻なら翌日扱い(夜勤の日跨ぎ) */
    private function resolveTimes(Carbon $date, array $data): array
    {
        $in = Carbon::parse($date->toDateString().' '.$data['clock_in']);
        $out = Carbon::parse($date->toDateString().' '.$data['clock_out']);

        if ($out->equalTo($in)) {
            throw ValidationException::withMessages(['clock_out' => '出勤と退勤が同じ時刻です。']);
        }
        if ($out->lessThan($in)) {
            $out->addDay();
        }
        if ($out->isFuture()) {
            throw ValidationException::withMessages(['clock_out' => '退勤時刻が未来になっています。']);
        }
        if ($in->diffInMinutes($out) > 20 * 60) {
            throw ValidationException::withMessages(['clock_out' => '勤務時間が20時間を超えています。入力を確認してください。']);
        }

        return [$in, $out];
    }

    private function ensureNoDuplicate(int $userId, Carbon $date, ?int $ignoreId = null): void
    {
        $query = Attendance::where('user_id', $userId)->whereDate('work_date', $date->toDateString());
        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }
        if ($query->exists()) {
            throw ValidationException::withMessages([
                'work_date' => 'その日の勤怠はすでにあります。一覧の「編集」から修正してください。',
            ]);
        }
    }

    /** 打刻(AttendanceController)と同じ基準: 6時間超で45分、8時間超で60分 */
    private function autoBreakMinutes(int $elapsedMinutes): int
    {
        return match (true) {
            $elapsedMinutes > 480 => 60,
            $elapsedMinutes > 360 => 45,
            default => 0,
        };
    }
}
