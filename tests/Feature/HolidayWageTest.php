<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class HolidayWageTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makeUser(string $role = 'user'): User
    {
        return User::factory()->create(['hourly_wage' => 1000, 'role' => $role]);
    }

    private function add(User $u, string $date): void
    {
        $this->actingAs($u)->post('/attendance/records', [
            'work_date' => $date,
            'clock_in' => '09:00',
            'clock_out' => '18:00',
            'break_minutes' => '',
        ])->assertSessionHasNoErrors();
    }

    private function record(User $u, string $date, int $wage = 1000): Attendance
    {
        return Attendance::create([
            'user_id' => $u->id,
            'work_date' => $date,
            'clock_in' => "$date 09:00:00",
            'clock_out' => "$date 18:00:00",
            'break_minutes' => 60,
            'hourly_wage' => $wage,
            'is_legal_holiday' => false,
        ]);
    }

    // ---- 設定 ----

    public function test_管理者は土日祝の時給の加算を設定できる(): void
    {
        $this->actingAs($this->makeUser('admin'))
            ->put('/admin/payroll', ['closing_day' => 0, 'holiday_bonus' => 200])
            ->assertSessionHasNoErrors();

        $this->assertSame(200, Setting::holidayBonus());
    }

    public function test_空欄にすると加算なしに戻る(): void
    {
        Setting::setValue('holiday_bonus', '200');

        $this->actingAs($this->makeUser('admin'))
            ->put('/admin/payroll', ['closing_day' => 0, 'holiday_bonus' => ''])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, Setting::holidayBonus());
    }

    public function test_不正な加算額は拒否される(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->put('/admin/payroll', ['closing_day' => 0, 'holiday_bonus' => -1])
            ->assertSessionHasErrors('holiday_bonus');
        $this->actingAs($admin)->put('/admin/payroll', ['closing_day' => 0, 'holiday_bonus' => 'abc'])
            ->assertSessionHasErrors('holiday_bonus');
    }

    public function test_一般ユーザーは加算額を変更できない(): void
    {
        $this->actingAs($this->makeUser())->put('/admin/payroll', ['closing_day' => 0, 'holiday_bonus' => 200])
            ->assertForbidden();

        $this->assertSame(0, Setting::holidayBonus());
    }

    public function test_管理画面に加算の欄が出る(): void
    {
        Setting::setValue('holiday_bonus', '200');

        $this->actingAs($this->makeUser('admin'))->get('/admin/users')
            ->assertOk()
            ->assertSee('土日祝・夜間出勤の時給の加算')
            ->assertSee('1,200'); // 例: 時給1,000円の人は土日祝 1,200円
    }

    // ---- 勤怠の追加で時給が切り替わる ----

    public function test_土曜は時給に加算された金額で計算される(): void
    {
        Setting::setValue('holiday_bonus', '200');
        $user = $this->makeUser();

        $this->add($user, '2026-11-21'); // 土曜(割増なし・実働8時間)

        $a = Attendance::firstOrFail();
        $this->assertSame(1200, $a->hourly_wage); // 1000 + 200
        $this->assertSame(9600, $a->wage_amount); // 8h * 1200
    }

    public function test_平日の祝日も加算される(): void
    {
        Setting::setValue('holiday_bonus', '200');
        $user = $this->makeUser();

        $this->add($user, '2026-11-23'); // 月曜・勤労感謝の日

        $this->assertSame(1200, Attendance::firstOrFail()->hourly_wage);
    }

    public function test_平日は加算されない(): void
    {
        Setting::setValue('holiday_bonus', '200');
        $user = $this->makeUser();

        $this->add($user, '2026-11-18'); // 水曜

        $a = Attendance::firstOrFail();
        $this->assertSame(1000, $a->hourly_wage);
        $this->assertSame(8000, $a->wage_amount);
    }

    public function test_日曜は加算後の時給に法定休日の割増が上乗せされる(): void
    {
        Setting::setValue('holiday_bonus', '200');
        $user = $this->makeUser();

        $this->add($user, '2026-11-22'); // 日曜(法定休日)

        $a = Attendance::firstOrFail();
        $this->assertSame(1200, $a->hourly_wage);
        $this->assertGreaterThan(9600, $a->wage_amount); // 割増(×1.35)が上乗せされる
    }

    public function test_加算が未設定なら土曜も平日と同じ時給(): void
    {
        $user = $this->makeUser();

        $this->add($user, '2026-11-21');

        $this->assertSame(1000, Attendance::firstOrFail()->hourly_wage);
    }

    // ---- 打刻・編集 ----

    public function test_打刻でも土日祝は加算される(): void
    {
        Setting::setValue('holiday_bonus', '200');
        $user = $this->makeUser();

        Carbon::setTestNow('2026-11-21 09:00:00'); // 土曜
        $this->actingAs($user)->post('/attendance/clock-in')->assertSessionHas('status');

        $this->assertSame(1200, Attendance::firstOrFail()->hourly_wage);
    }

    public function test_日付を平日から土曜に変えると加算される(): void
    {
        Setting::setValue('holiday_bonus', '200');
        $user = $this->makeUser();
        $a = $this->record($user, '2026-11-18');

        $this->actingAs($user)->put("/attendance/records/{$a->id}", [
            'work_date' => '2026-11-21',
            'clock_in' => '09:00',
            'clock_out' => '18:00',
            'break_minutes' => '',
        ])->assertSessionHasNoErrors();

        $a->refresh();
        $this->assertSame(1200, $a->hourly_wage);
        $this->assertSame(9600, $a->wage_amount);
    }

    public function test_日付を変えなければ記録の時給は変わらない(): void
    {
        Setting::setValue('holiday_bonus', '200');
        $user = $this->makeUser();
        $a = $this->record($user, '2026-11-21', 900); // 過去の設定の時給

        $this->actingAs($user)->put("/attendance/records/{$a->id}", [
            'work_date' => '2026-11-21',
            'clock_in' => '09:00',
            'clock_out' => '19:00',
            'break_minutes' => '',
        ])->assertSessionHasNoErrors();

        $this->assertSame(900, $a->fresh()->hourly_wage);
    }

    // ---- 過去の記録への反映 ----

    public function test_開始日を入れると過去の土日祝の記録だけ加算される(): void
    {
        $admin = $this->makeUser('admin');
        $staff = $this->makeUser();
        $sat = $this->record($staff, '2026-11-21');
        $wed = $this->record($staff, '2026-11-18');
        $old = $this->record($staff, '2026-10-31'); // 開始日より前の土曜

        $this->actingAs($admin)->put('/admin/payroll', [
            'closing_day' => 0,
            'holiday_bonus' => 200,
            'apply_from' => '2026-11-01',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1200, $sat->fresh()->hourly_wage);
        $this->assertSame(9600, $sat->fresh()->wage_amount);
        $this->assertSame(1000, $wed->fresh()->hourly_wage);
        $this->assertSame(1000, $old->fresh()->hourly_wage);
    }

    public function test_ユーザーの時給を過去に反映すると土日祝は加算後の金額になる(): void
    {
        Setting::setValue('holiday_bonus', '200');
        $admin = $this->makeUser('admin');
        $staff = $this->makeUser();
        $sat = $this->record($staff, '2026-11-21', 1200);
        $wed = $this->record($staff, '2026-11-18');

        $this->actingAs($admin)->patch("/admin/users/{$staff->id}", [
            'hourly_wage' => 2000,
            'role' => 'user',
            'apply_from' => '2026-11-01',
        ])->assertSessionHasNoErrors();

        $this->assertSame(2000, $wed->fresh()->hourly_wage);
        $this->assertSame(2200, $sat->fresh()->hourly_wage); // 2000 + 200
    }
}
