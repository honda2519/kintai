<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Setting;
use App\Models\User;
use App\Support\HourlyWage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(): View
    {
        return view('admin.users', [
            'users' => User::orderBy('id')->get(),
            'closingDay' => Setting::closingDay(),
            'holidayBonus' => Setting::holidayBonus(),
        ]);
    }

    /** 管理者がユーザーを追加する */
    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:users,name'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'hourly_wage' => ['required', 'integer', 'min:1', 'max:100000'],
            'role' => ['required', Rule::in(['user', 'admin'])],
        ], [
            'name.required' => '名前を入力してください。',
            'name.unique' => 'この名前はすでに使われています。(名前はログインに使うため、重複できません)',
            'email.required' => 'メールアドレスを入力してください。',
            'email.email' => 'メールアドレスの形式が正しくありません。',
            'email.unique' => 'このメールアドレスはすでに登録されています。',
            'password.required' => 'パスワードを入力してください。',
            'password.min' => 'パスワードは8文字以上にしてください。',
            'password.confirmed' => 'パスワード(確認)が一致しません。',
            'hourly_wage.required' => '時給を入力してください。',
            'hourly_wage.integer' => '時給は整数で入力してください。',
            'hourly_wage.min' => '時給は1円以上で入力してください。',
            'hourly_wage.max' => '時給は100000円以下で入力してください。',
            'role.*' => '権限が正しくありません。',
        ]);

        $user = new User();
        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->password = Hash::make($data['password']);
        $user->hourly_wage = (int) $data['hourly_wage'];
        $user->role = $data['role'];
        $user->email_verified_at = now();
        $user->save();

        return redirect()->route('admin.users.index')->with('status', $user->name.' さんを追加しました。');
    }

    /** アカウントの削除(管理者本人のパスワードの再入力が必要。勤怠記録も一緒に削除される) */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            throw ValidationException::withMessages([
                'password' => '自分自身のアカウントは削除できません。',
            ]);
        }

        $request->validate([
            'password' => ['required', 'current_password'],
        ], [
            'password.required' => '削除するには、あなた(管理者)のパスワードを入力してください。',
            'password.current_password' => 'パスワードが違います。',
        ]);

        $name = $user->name;
        $user->delete(); // 勤怠記録は外部キーのカスケードで一緒に削除される

        return redirect()->route('admin.users.index')->with('status', $name.' さんのアカウントを削除しました。');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'hourly_wage' => ['required', 'integer', 'min:1', 'max:100000'],
            'role' => ['required', Rule::in(['user', 'admin'])],
            'apply_from' => ['nullable', 'date'],
        ], [
            'apply_from.date' => '反映の開始日を正しく入力してください。',
            'hourly_wage.required' => '時給を入力してください。',
            'hourly_wage.integer' => '時給は整数で入力してください。',
            'hourly_wage.min' => '時給は1円以上で入力してください。',
            'hourly_wage.max' => '時給は100000円以下で入力してください。',
            'role.*' => '権限が正しくありません。',
        ]);

        // 管理者がいなくなるのを防ぐため、自分自身の管理者権限は外せない
        if ($user->is($request->user()) && $data['role'] !== 'admin') {
            throw ValidationException::withMessages([
                'role' => '自分自身の管理者権限は外せません。',
            ]);
        }

        $wage = (int) $data['hourly_wage'];
        $updated = 0;

        DB::transaction(function () use ($user, $data, $wage, &$updated) {
            $user->hourly_wage = $wage;
            $user->role = $data['role'];
            $user->save();

            // 開始日が入っていれば、その日以降の記録の時給も変更して賃金を再計算する
            if (! empty($data['apply_from'])) {
                Attendance::where('user_id', $user->id)
                    ->whereDate('work_date', '>=', $data['apply_from'])
                    ->get()
                    ->each(function (Attendance $a) use ($user, &$updated) {
                        // 通常の記録は新しい時給、土日祝・夜間出勤の記録は加算つきの時給
                        $a->hourly_wage = HourlyWage::forDate($user, $a->work_date, $a->clock_in);
                        $a->save(); // 保存時に残業・深夜・賃金が再計算される
                        $updated++;
                    });
            }
        });

        $message = $user->name.' さんの設定を保存しました。';
        if (! empty($data['apply_from'])) {
            $message .= "（{$data['apply_from']} 以降の記録 {$updated} 件の時給も変更しました）";
        }

        return redirect()->route('admin.users.index')->with('status', $message);
    }
}
