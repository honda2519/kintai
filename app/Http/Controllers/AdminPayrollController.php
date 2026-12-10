<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Setting;
use App\Support\HourlyWage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminPayrollController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'closing_day' => ['required', 'integer', 'between:0,28'],
            'holiday_bonus' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'apply_from' => ['nullable', 'date'],
        ], [
            'closing_day.*' => '締め日が正しくありません。',
            'holiday_bonus.*' => '土日祝の時給の加算は0〜100000円の整数で入力してください。',
            'apply_from.date' => '反映の開始日を正しく入力してください。',
        ]);

        Setting::setValue('closing_day', (string) (int) $data['closing_day']);
        // 空欄 = 加算なし(0円)
        Setting::setValue('holiday_bonus', (string) (int) ($data['holiday_bonus'] ?? 0));

        $updated = 0;
        if (! empty($data['apply_from'])) {
            // 開始日以降の「土日祝・夜間出勤の記録」だけ、いまの設定で時給を付け直して賃金を再計算する
            DB::transaction(function () use ($data, &$updated) {
                Attendance::with('user')
                    ->whereDate('work_date', '>=', $data['apply_from'])
                    ->get()
                    ->each(function (Attendance $a) use (&$updated) {
                        if ($a->user && HourlyWage::qualifies($a->work_date, $a->clock_in)) {
                            $a->hourly_wage = HourlyWage::forDate($a->user, $a->work_date, $a->clock_in);
                            $a->save();
                            $updated++;
                        }
                    });
            });
        }

        $message = '給与の設定を保存しました。';
        if (! empty($data['apply_from'])) {
            $message .= "（{$data['apply_from']} 以降の土日祝・夜間出勤の記録 {$updated} 件の時給も変更しました）";
        }

        return redirect()->route('admin.users.index')->with('status', $message);
    }
}
