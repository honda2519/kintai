<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Setting;
use App\Models\User;
use App\Support\PayrollPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** 月次給与(画面表示 + ブラウザの印刷機能でPDF保存) */
class MonthlyReportController extends Controller
{
    public function show(Request $request): View
    {
        $me = $request->user();
        $isAdmin = $me->role === 'admin';

        // 管理者だけ、他のユーザーの月次も見られる
        $target = ($isAdmin && $request->filled('user_id'))
            ? User::findOrFail((int) $request->input('user_id'))
            : $me;

        // 給与の締め日(管理者が設定)。対象月 = 締め日が属する月
        $closingDay = Setting::closingDay();
        $month = $this->parseMonth($request->input('month'), $closingDay);
        [$start, $end] = PayrollPeriod::range($month, $closingDay);

        $records = Attendance::where('user_id', $target->id)
            ->whereDate('work_date', '>=', $start->toDateString())
            ->whereDate('work_date', '<=', $end->toDateString())
            ->orderBy('work_date')
            ->get();

        $totals = [
            'days' => $records->whereNotNull('clock_out')->count(),
            'work' => (int) $records->sum('work_minutes'),
            'overtime' => (int) $records->sum(fn (Attendance $a) => $a->overtime_minutes + $a->overtime_night_minutes),
            'night' => (int) $records->sum(fn (Attendance $a) => $a->regular_night_minutes + $a->overtime_night_minutes + $a->holiday_night_minutes),
            'holiday' => (int) $records->sum(fn (Attendance $a) => $a->holiday_minutes + $a->holiday_night_minutes),
            'wage' => (int) $records->sum('wage_amount'),
        ];

        return view('attendance.monthly', [
            'target' => $target,
            'isAdmin' => $isAdmin,
            'users' => $isAdmin ? User::orderBy('id')->get(['id', 'name']) : collect(),
            'month' => $month,
            'start' => $start,
            'end' => $end,
            'closingDay' => $closingDay,
            'prevMonth' => $month->copy()->subMonthNoOverflow()->format('Y-m'),
            'nextMonth' => $month->copy()->addMonthNoOverflow()->format('Y-m'),
            'records' => $records,
            'openCount' => $records->whereNull('clock_out')->count(),
            'totals' => $totals,
        ]);
    }

    private function parseMonth(?string $value, int $closingDay): Carbon
    {
        if ($value !== null && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value)) {
            return Carbon::createFromFormat('Y-m-d', $value.'-01')->startOfDay();
        }

        return PayrollPeriod::monthContaining(now(), $closingDay);
    }
}
