<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceMonthlyTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(array $attrs = []): User
    {
        return User::factory()->create(array_merge(['hourly_wage' => 1000, 'role' => 'user'], $attrs));
    }

    /** 休憩60分の勤務を作る(09:00-18:00 なら実働8時間 = 時給1000円で8000円) */
    private function record(User $u, string $date, string $in = '09:00', string $out = '18:00'): Attendance
    {
        return Attendance::create([
            'user_id' => $u->id,
            'work_date' => $date,
            'clock_in' => "$date $in:00",
            'clock_out' => "$date $out:00",
            'break_minutes' => 60,
            'hourly_wage' => $u->hourly_wage,
            'is_legal_holiday' => false,
        ]);
    }

    // ---- 月次給与 ----

    public function test_月次画面に月の合計が出る(): void
    {
        $user = $this->makeUser();
        $this->record($user, '2026-11-18');
        $this->record($user, '2026-11-30'); // 月末日も含まれる

        $this->actingAs($user)->get('/attendance/monthly?month=2026-11')
            ->assertOk()
            ->assertSee('2026年11月分')
            ->assertSee('11/30')
            ->assertSee('16,000');
    }

    public function test_別の月の記録は含まれない(): void
    {
        $user = $this->makeUser();
        $this->record($user, '2026-10-31');

        $this->actingAs($user)->get('/attendance/monthly?month=2026-11')
            ->assertOk()
            ->assertDontSee('10/31')
            ->assertSee('この月の記録はありません');
    }

    public function test_一般ユーザーは他人の月次を見られない(): void
    {
        $user = $this->makeUser();
        $other = $this->makeUser();
        $this->record($other, '2026-11-18');

        $this->actingAs($user)->get('/attendance/monthly?month=2026-11&user_id='.$other->id)
            ->assertOk()
            ->assertSee('この月の記録はありません');
    }

    public function test_管理者は他人の月次を見られる(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $staff = $this->makeUser();
        $this->record($staff, '2026-11-18');

        $this->actingAs($admin)->get('/attendance/monthly?month=2026-11&user_id='.$staff->id)
            ->assertOk()
            ->assertSee('11/18')
            ->assertSee('8,000');
    }

    // ---- 色分け ----

    public function test_土曜は赤になる(): void
    {
        $user = $this->makeUser();
        $this->record($user, '2026-11-21'); // 土曜

        $this->actingAs($user)->get('/attendance/records')->assertSee('bg-red-50');
    }

    public function test_平日の祝日は赤になる(): void
    {
        $user = $this->makeUser();
        $this->record($user, '2026-11-23'); // 月曜・勤労感謝の日

        $this->actingAs($user)->get('/attendance/records')->assertSee('bg-red-50');
    }

    public function test_16時以降の出勤は青になる(): void
    {
        $user = $this->makeUser();
        $this->record($user, '2026-11-18', '17:00', '22:00'); // 水曜

        $this->actingAs($user)->get('/attendance/records')
            ->assertSee('bg-blue-50')
            ->assertDontSee('bg-red-50');
    }

    public function test_平日の日中勤務は色が付かない(): void
    {
        $user = $this->makeUser();
        $this->record($user, '2026-11-18', '15:59', '20:00'); // 15:59出勤は青にならない

        $this->actingAs($user)->get('/attendance/records')
            ->assertDontSee('bg-blue-50')
            ->assertDontSee('bg-red-50');
    }

    public function test_土日祝で夕方出勤なら行は赤で出勤時刻は青(): void
    {
        $user = $this->makeUser();
        $this->record($user, '2026-11-21', '17:00', '22:00'); // 土曜

        $this->actingAs($user)->get('/attendance/records')
            ->assertSee('bg-red-50')
            ->assertDontSee('bg-blue-50')
            ->assertSee('text-blue-600 font-semibold');
    }

    public function test_打刻画面の一覧にも色が付く(): void
    {
        $user = $this->makeUser();
        $this->record($user, '2026-11-21'); // 土曜

        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('bg-red-50');
    }

    // ---- 過去の記録への時給の反映 ----

    public function test_開始日を指定すると過去の記録の時給と賃金も変わる(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $staff = $this->makeUser();
        $old = $this->record($staff, '2026-11-10');
        $new = $this->record($staff, '2026-11-18');

        $this->actingAs($admin)->patch("/admin/users/{$staff->id}", [
            'hourly_wage' => 2000,
            'role' => 'user',
            'apply_from' => '2026-11-15',
        ])->assertSessionHasNoErrors();

        $this->assertSame(2000, $staff->fresh()->hourly_wage);
        $this->assertSame(1000, $old->fresh()->hourly_wage);
        $this->assertSame(8000, $old->fresh()->wage_amount);
        $this->assertSame(2000, $new->fresh()->hourly_wage);
        $this->assertSame(16000, $new->fresh()->wage_amount);
    }

    public function test_開始日が空なら過去の記録は変わらない(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $staff = $this->makeUser();
        $rec = $this->record($staff, '2026-11-18');

        $this->actingAs($admin)->patch("/admin/users/{$staff->id}", [
            'hourly_wage' => 2000,
            'role' => 'user',
            'apply_from' => '',
        ])->assertSessionHasNoErrors();

        $this->assertSame(2000, $staff->fresh()->hourly_wage);
        $this->assertSame(1000, $rec->fresh()->hourly_wage);
        $this->assertSame(8000, $rec->fresh()->wage_amount);
    }
}
