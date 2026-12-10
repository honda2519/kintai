<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    /** 打刻画面(今日の状態 + 直近の勤怠一覧) */
    public function index(Request $request): View
    {
        $userId = $request->user()->id;

        $open = Attendance::where('user_id', $userId)
            ->whereNull('clock_out')
            ->latest('clock_in')
            ->first();

        $recent = Attendance::where('user_id', $userId)
            ->whereNotNull('clock_out')
            ->orderByDesc('work_date')
            ->limit(31)
            ->get();

        return view('attendance.index', compact('open', 'recent'));
    }

    /** 出勤 */
    public function clockIn(Request $request): RedirectResponse
    {
        $user = $request->user();
        $now = now();

        $isOpen = Attendance::where('user_id', $user->id)->whereNull('clock_out')->exists();
        if ($isOpen) {
            return back()->with('error', 'すでに出勤中です。先に退勤してください。');
        }

        $doneToday = Attendance::where('user_id', $user->id)
            ->whereDate('work_date', $now->toDateString())
            ->exists();
        if ($doneToday) {
            return back()->with('error', '本日分はすでに打刻済みです。');
        }

        Attendance::create([
            'user_id' => $user->id,
            'work_date' => $now->toDateString(),
            'clock_in' => $now,
           // 'hourly_wage' => $user->hourly_wage ?? 1100,
           'hourly_wage' => \App\Support\HourlyWage::forDate($user, $now), 
           // 日曜を法定休日として扱う(会社の休日設定に合わせて変更してください)
            'is_legal_holiday' => $now->isSunday(),
        ]);

        return back()->with('status', '出勤しました。');
    }

    /** 退勤(保存時に Attendance モデルが自動計算する) */
    public function clockOut(Request $request): RedirectResponse
    {
        $open = Attendance::where('user_id', $request->user()->id)
            ->whereNull('clock_out')
            ->latest('clock_in')
            ->first();

        if (!$open) {
            return back()->with('error', '出勤の記録がありません。');
        }

        $now = now();

        if ($now->copy()->startOfMinute()->lessThanOrEqualTo($open->clock_in->copy()->startOfMinute())) {
            return back()->with('error', '出勤から1分以上経ってから退勤してください。');
        }

        $open->clock_out = $now;
        $open->break_minutes = $this->autoBreakMinutes((int) $open->clock_in->diffInMinutes($now));
        $open->save();

        return back()->with('status', '退勤しました。お疲れさまでした。');
    }

    /** 労基法の最低休憩: 6時間超で45分、8時間超で60分 */
    private function autoBreakMinutes(int $elapsedMinutes): int
    {
        return match (true) {
            $elapsedMinutes > 480 => 60,
            $elapsedMinutes > 360 => 45,
            default => 0,
        };
    }
}
