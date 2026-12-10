<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class EveningWageTest extends TestCase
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

    private function add(User $u, string $date, string $in, string $out): void
    {
        $this->actingAs($u)->post('/attendance/records', [
            'work_date' => $date,
            'clock_in' => $in,
            'clock_out' => $out,
            'break_minutes' => '',
        ])->assertSessionHasNoErrors();
    }

    private function record(User $u, string $date, string $in, string $out, int $wage = 1000): Attendance
    {
        return Attendance::create([
            'user_id' => $u->id,
            'work_date' => $date,
            'clock_in' => "$date $in:00",
            'clock_out' => "$date $out:00",
            'break_minutes' => 0,
            'hourly_wage' => $wage,
            'is_legal_holiday' => false,
        ]);
    }

    public function test_16時以降の出勤は加算される(): void
    {
        Setting::setValue('holiday_bonus', '200');
        $this->add($this->makeUser(), '2026-11-18', '16:00', '22:00'); // 水曜

        $this->assertSame(1200, Attendance::firstOrFail()->hourly_wage);
    }

    public function test_16時より前の出勤は加算されない(): void
    {
        Setting::setValue('holiday_bonus', '200');
        $this->add($this->makeUser(), '2026-11-18', '15:59', '20:00');

        $this->assertSame(1000, Attendance::firstOrFail()->hourly_wage);
    }

    public function test_早朝7時より前の出勤は加算される(): void
    {
        Setting::setValue('holiday_bonus', '200');
        $this->add($this->makeUser(), '2026-11-18', '06:59', '12:00');

        $this->assertSame(1200, Attendance::firstOrFail()->hourly_wage);
    }

    public function test_7時ちょうどの出勤は加算されない(): void
    {
        Setting::setValue('holiday_bonus', '200');
        $this->add($this->makeUser(), '2026-11-18', '07:00', '12:00');

        $this->assertSame(1000, Attendance::firstOrFail()->hourly_wage);
    }

    public function test_夜勤の日跨ぎでも加算される(): void
    {
        Setting::setValue('holiday_bonus', '200');
        $this->add($this->makeUser(), '2026-11-18', '22:00', '06:00');

        $this->assertSame(1200, Attendance::firstOrFail()->hourly_wage);
    }

    public function test_土日祝かつ夜間でも加算は1回だけ(): void
    {
        Setting::setValue('holiday_bonus', '200');
        $this->add($this->makeUser(), '2026-11-21', '18:00', '22:00'); // 土曜の夜

        $this->assertSame(1200, Attendance::firstOrFail()->hourly_wage);
    }

    public function test_加算が未設定なら夜間でも時給は変わらない(): void
    {
        $this->add($this->makeUser(), '2026-11-18', '18:00', '22:00');

        $this->assertSame(1000, Attendance::firstOrFail()->hourly_wage);
    }

    public function test_夜間の打刻でも加算される(): void
    {
        Setting::setValue('holiday_bonus', '200');
        $user = $this->makeUser();

        Carbon::setTestNow('2026-11-18 22:00:00'); // 水曜の夜
        $this->actingAs($user)->post('/attendance/clock-in')->assertSessionHas('status');

        $this->assertSame(1200, Attendance::firstOrFail()->hourly_wage);
    }

    public function test_昼の打刻は加算されない(): void
    {
        Setting::setValue('holiday_bonus', '200');
        $user = $this->makeUser();

        Carbon::setTestNow('2026-11-18 10:00:00');
        $this->actingAs($user)->post('/attendance/clock-in')->assertSessionHas('status');

        $this->assertSame(1000, Attendance::firstOrFail()->hourly_wage);
    }

    public function test_出勤時刻を夜間に直すと加算され昼に戻すと外れる(): void
    {
        Setting::setValue('holiday_bonus', '200');
        $user = $this->makeUser();
        $a = $this->record($user, '2026-11-18', '09:00', '18:00');

        $this->actingAs($user)->put("/attendance/records/{$a->id}", [
            'work_date' => '2026-11-18', 'clock_in' => '17:00', 'clock_out' => '22:00', 'break_minutes' => '',
        ])->assertSessionHasNoErrors();
        $this->assertSame(1200, $a->fresh()->hourly_wage);

        $this->actingAs($user)->put("/attendance/records/{$a->id}", [
            'work_date' => '2026-11-18', 'clock_in' => '09:00', 'clock_out' => '18:00', 'break_minutes' => '',
        ])->assertSessionHasNoErrors();
        $this->assertSame(1000, $a->fresh()->hourly_wage);
    }

    public function test_対象かどうかが変わらなければ記録の時給は保たれる(): void
    {
        Setting::setValue('holiday_bonus', '200');
        $user = $this->makeUser();
        $a = $this->record($user, '2026-11-18', '17:00', '22:00', 900); // 過去の設定の時給

        $this->actingAs($user)->put("/attendance/records/{$a->id}", [
            'work_date' => '2026-11-18', 'clock_in' => '18:00', 'clock_out' => '23:00', 'break_minutes' => '',
        ])->assertSessionHasNoErrors();

        $this->assertSame(900, $a->fresh()->hourly_wage);
    }

    public function test_開始日を入れると過去の夜間出勤の記録にも加算される(): void
    {
        $admin = $this->makeUser('admin');
        $staff = $this->makeUser();
        $night = $this->record($staff, '2026-11-18', '17:00', '22:00');
        $day = $this->record($staff, '2026-11-19', '09:00', '18:00');
        $old = $this->record($staff, '2026-10-14', '17:00', '22:00');

        $this->actingAs($admin)->put('/admin/payroll', [
            'closing_day' => 0, 'holiday_bonus' => 200, 'apply_from' => '2026-11-01',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1200, $night->fresh()->hourly_wage);
        $this->assertSame(1000, $day->fresh()->hourly_wage);
        $this->assertSame(1000, $old->fresh()->hourly_wage);
    }

    public function test_ユーザーの時給を過去に反映すると夜間出勤は加算後の金額になる(): void
    {
        Setting::setValue('holiday_bonus', '200');
        $admin = $this->makeUser('admin');
        $staff = $this->makeUser();
        $night = $this->record($staff, '2026-11-18', '17:00', '22:00', 1200);
        $day = $this->record($staff, '2026-11-19', '09:00', '18:00');

        $this->actingAs($admin)->patch("/admin/users/{$staff->id}", [
            'hourly_wage' => 2000, 'role' => 'user', 'apply_from' => '2026-11-01',
        ])->assertSessionHasNoErrors();

        $this->assertSame(2200, $night->fresh()->hourly_wage);
        $this->assertSame(2000, $day->fresh()->hourly_wage);
    }

    public function test_月次画面と打刻画面に時給が表示される(): void
    {
        Setting::setValue('holiday_bonus', '200');
        $user = $this->makeUser();
        $this->add($user, '2026-11-18', '17:00', '22:00');

        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('¥1,200');
        $this->actingAs($user)->get('/attendance/monthly?month=2026-11')->assertOk()->assertSee('¥1,200');
    }
}
