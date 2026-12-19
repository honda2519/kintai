<?php

namespace App\Support;

use App\Models\Attendance;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * ポートフォリオ用のデモデータ。reset() を呼ぶたびに、同じ初期状態へ戻る。
 *  - デモ用ユーザー(管理者1人・一般1人・スタッフ4人)と、昨日までの約70日分の勤怠
 *  - 設定(土日祝・夜間出勤の加算200円 / 末日締め)
 * デモ用ユーザーは、IDを設定に覚えておくので、名前やメールを変えられても元に戻せる。
 */
final class DemoData
{
    /** デモアカウントのメールドメイン(ログインのボタン専用。パスワードは毎回ランダム) */
    public const DOMAIN = '@demo.invalid';

    private const DAYS = 70;

    /** key => [名前, メール, 時給, 権限, 勤務パターン] */
    private const MEMBERS = [
        'demo-admin' => ['デモ管理者', 'demo-admin'.self::DOMAIN, 1200, 'admin', 'office'],
        'demo-user' => ['デモ社員', 'demo-user'.self::DOMAIN, 1100, 'user', 'office'],
        'sato' => ['佐藤 花子', 'sato@example.com', 1200, 'user', 'office'],
        'suzuki' => ['鈴木 一郎', 'suzuki@example.com', 1100, 'user', 'evening'],
        'takahashi' => ['高橋 美咲', 'takahashi@example.com', 1350, 'user', 'night'],
        'tanaka' => ['田中 健太', 'tanaka@example.com', 1500, 'user', 'weekend'],
    ];

    public static function enabled(): bool
    {
        return (bool) config('demo.enabled');
    }

    public static function isDemoUser(?User $user): bool
    {
        return $user !== null && str_ends_with((string) $user->email, self::DOMAIN);
    }

    public static function userId(string $key): int
    {
        $ids = json_decode((string) Setting::getValue('demo_user_ids', '{}'), true) ?: [];

        return (int) ($ids[$key] ?? 0);
    }

    /**
     * デモデータを初期状態に戻す。
     * @param Carbon|null $since  これ以降に作られた「デモ用以外のユーザー」(デモ管理者が追加したもの)は削除する
     */
    public static function reset(?Carbon $since = null): void
    {
        DB::transaction(function () use ($since) {
            Setting::setValue('holiday_bonus', '200');
            Setting::setValue('closing_day', '0');

            $ids = json_decode((string) Setting::getValue('demo_user_ids', '{}'), true) ?: [];
            $users = [];

            foreach (self::MEMBERS as $key => [$name, $email, $wage, $role]) {
                $user = isset($ids[$key]) ? User::find($ids[$key]) : null;
                $user ??= User::where('email', $email)->first();
                $user ??= new User();

                // 名前やメールを、ほかのユーザーに使われていたら取り除く(ユニーク制約のため)
                User::where(function ($q) use ($name, $email) {
                    $q->where('name', $name)->orWhere('email', $email);
                })->when($user->exists, fn ($q) => $q->where('id', '!=', $user->id))->delete();

                $user->name = $name;
                $user->email = $email;
                $user->password = Str::random(40); // モデルの hashed キャストでハッシュ化される
                $user->role = $role;
                $user->hourly_wage = $wage;
                $user->email_verified_at = now();
                $user->remember_token = null;
                $user->save();

                $ids[$key] = $user->id;
                $users[$key] = $user;
            }

            Setting::setValue('demo_user_ids', json_encode($ids));

            // デモ管理者が追加したユーザーなど、デモ用以外で、指定時刻以降に作られたものを削除
            if ($since !== null) {
                User::whereNotIn('id', array_values($ids))->where('created_at', '>=', $since)->delete();
            }

            Attendance::whereIn('user_id', array_values($ids))->delete();

            // 毎回同じ内容になるように、乱数の種を固定する
            mt_srand(20261213);
            foreach (self::MEMBERS as $key => $member) {
                self::makeAttendances($users[$key], $member[4]);
            }
        });
    }

    private static function makeAttendances(User $user, string $pattern): void
    {
        $today = Carbon::today();

        for ($i = self::DAYS; $i >= 1; $i--) {
            $date = $today->copy()->subDays($i);
            $shift = self::shiftFor($pattern, $date);
            if ($shift === null) {
                continue;
            }

            [$inTime, $outTime] = $shift;
            $in = Carbon::parse($date->toDateString().' '.$inTime);
            $out = Carbon::parse($date->toDateString().' '.$outTime);
            if ($out->lessThanOrEqualTo($in)) {
                $out->addDay(); // 夜勤など、日をまたぐ勤務
            }
            if ($out->isFuture()) {
                continue;
            }

            Attendance::create([
                'user_id' => $user->id,
                'work_date' => $date->toDateString(),
                'clock_in' => $in,
                'clock_out' => $out,
                'break_minutes' => self::breakMinutes((int) $in->diffInMinutes($out)),
                'hourly_wage' => HourlyWage::forDate($user, $date, $in),
                'is_legal_holiday' => $date->isSunday(),
            ]);
        }
    }

    /** @return array{0:string,1:string}|null  [出勤, 退勤] / 休みなら null */
    private static function shiftFor(string $pattern, Carbon $date): ?array
    {
        $weekday = $date->isWeekday();
        $holiday = JapaneseHolidays::isHoliday($date);
        $dow = $date->dayOfWeekIso; // 1=月 ... 7=日
        $chance = fn (int $percent): bool => mt_rand(1, 100) <= $percent;

        switch ($pattern) {
            case 'office': // 平日9〜18時。ときどき残業、まれに休日出勤
                if ($weekday && ! $holiday) {
                    if ($chance(8)) {
                        return null;
                    }

                    return $chance(25) ? ['09:00', '20:30'] : ['09:00', '18:00'];
                }

                return $date->isSaturday() && ! $holiday && $chance(12) ? ['09:00', '15:00'] : null;

            case 'evening': // 夕方からの勤務(16時以降の出勤)
                if ($holiday && $chance(70)) {
                    return ['17:00', '22:00'];
                }
                if ($dow === 6) {
                    return $chance(40) ? ['17:00', '22:00'] : null;
                }
                if ($dow >= 1 && $dow <= 5) {
                    if ($chance(10)) {
                        return null;
                    }

                    return in_array($dow, [1, 3], true) ? ['18:00', '23:00'] : ['17:00', '22:00'];
                }

                return null;

            case 'night': // 夜勤(22時出勤 → 翌朝退勤)
                if (in_array($dow, [1, 2, 4, 5], true)) {
                    return $chance(10) ? null : ['22:00', '06:00'];
                }

                return $dow === 6 && $chance(30) ? ['22:00', '05:30'] : null;

            case 'weekend': // 土日祝が中心のパート
                if ($dow >= 6 || $holiday) {
                    return $chance(90) ? ['10:00', '17:00'] : null;
                }

                return $dow === 3 && $chance(50) ? ['17:00', '21:00'] : null;
        }

        return null;
    }

    /** 打刻と同じ基準: 6時間超で45分、8時間超で60分 */
    private static function breakMinutes(int $elapsedMinutes): int
    {
        return match (true) {
            $elapsedMinutes > 480 => 60,
            $elapsedMinutes > 360 => 45,
            default => 0,
        };
    }
}
