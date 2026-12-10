<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceManageTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(array $attrs = []): User
    {
        return User::factory()->create(array_merge(['hourly_wage' => 1000, 'role' => 'user'], $attrs));
    }

    public function test_打刻忘れの勤怠を手入力できる(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->post('/attendance/records', [
            'work_date' => '2026-11-18', // 水曜
            'clock_in' => '09:00',
            'clock_out' => '20:00',
            'break_minutes' => '',
        ])->assertSessionHasNoErrors();

        $a = Attendance::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(60, $a->break_minutes);
        $this->assertSame(600, $a->work_minutes);
        $this->assertSame(120, $a->overtime_minutes);
        $this->assertSame(10500, $a->wage_amount);
    }

    public function test_退勤が出勤より前なら翌日扱い(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->post('/attendance/records', [
            'work_date' => '2026-11-18',
            'clock_in' => '22:00',
            'clock_out' => '06:00',
            'break_minutes' => '0',
        ])->assertSessionHasNoErrors();

        $a = Attendance::firstOrFail();
        $this->assertSame('2026-11-19 06:00', $a->clock_out->format('Y-m-d H:i'));
    }

    public function test_同じ日の二重登録は拒否される(): void
    {
        $user = $this->makeUser();
        $payload = ['work_date' => '2026-11-18', 'clock_in' => '09:00', 'clock_out' => '18:00'];

        $this->actingAs($user)->post('/attendance/records', $payload);
        $this->actingAs($user)->post('/attendance/records', $payload)->assertSessionHasErrors('work_date');

        $this->assertSame(1, Attendance::count());
    }

    public function test_退勤し忘れの記録を編集して完了できる(): void
    {
        $user = $this->makeUser();
        $a = Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-11-18',
            'clock_in' => '2026-11-18 09:00:00',
            'hourly_wage' => 1000,
            'is_legal_holiday' => false,
        ]);

        $this->actingAs($user)->put("/attendance/records/{$a->id}", [
            'work_date' => '2026-11-18',
            'clock_in' => '09:00',
            'clock_out' => '18:00',
            'break_minutes' => '',
        ])->assertSessionHasNoErrors();

        $a->refresh();
        $this->assertSame(60, $a->break_minutes);
        $this->assertSame(480, $a->work_minutes);
        $this->assertSame(8000, $a->wage_amount);
    }

    public function test_他人の勤怠は編集できない(): void
    {
        $owner = $this->makeUser();
        $other = $this->makeUser();
        $a = Attendance::create([
            'user_id' => $owner->id,
            'work_date' => '2026-11-18',
            'clock_in' => '2026-11-18 09:00:00',
            'hourly_wage' => 1000,
            'is_legal_holiday' => false,
        ]);

        $this->actingAs($other)->get("/attendance/records/{$a->id}/edit")->assertNotFound();
        $this->actingAs($other)->delete("/attendance/records/{$a->id}")->assertNotFound();
        $this->assertSame(1, Attendance::count());
    }

    public function test_一般ユーザーは管理画面に入れない(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->get('/admin/users')->assertForbidden();
        $this->actingAs($user)->patch("/admin/users/{$user->id}", ['hourly_wage' => 5000, 'role' => 'admin'])
            ->assertForbidden();
    }

    public function test_管理者は時給と権限を変更できる(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $staff = $this->makeUser();

        $this->actingAs($admin)->patch("/admin/users/{$staff->id}", ['hourly_wage' => 1300, 'role' => 'user'])
            ->assertSessionHasNoErrors();

        $this->assertSame(1300, $staff->fresh()->hourly_wage);
    }

    public function test_管理者は自分の管理者権限を外せない(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);

        $this->actingAs($admin)->patch("/admin/users/{$admin->id}", ['hourly_wage' => 1000, 'role' => 'user'])
            ->assertSessionHasErrors('role');

        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_管理者は記録の時給を変更でき賃金が再計算される(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $a = Attendance::create([
            'user_id' => $admin->id,
            'work_date' => '2026-11-18',
            'clock_in' => '2026-11-18 09:00:00',
            'hourly_wage' => 1000,
            'is_legal_holiday' => false,
        ]);

        $this->actingAs($admin)->put("/attendance/records/{$a->id}", [
            'work_date' => '2026-11-18',
            'clock_in' => '09:00',
            'clock_out' => '18:00',
            'break_minutes' => '',
            'hourly_wage' => '1500',
        ])->assertSessionHasNoErrors();

        $a->refresh();
        $this->assertSame(1500, $a->hourly_wage);
        $this->assertSame(12000, $a->wage_amount); // 480分 * 1500円/時
    }

    public function test_一般ユーザーが送った時給は無視される(): void
    {
        $user = $this->makeUser();
        $a = Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-11-18',
            'clock_in' => '2026-11-18 09:00:00',
            'hourly_wage' => 1000,
            'is_legal_holiday' => false,
        ]);

        $this->actingAs($user)->put("/attendance/records/{$a->id}", [
            'work_date' => '2026-11-18',
            'clock_in' => '09:00',
            'clock_out' => '18:00',
            'break_minutes' => '',
            'hourly_wage' => '9999',
        ])->assertSessionHasNoErrors();

        $a->refresh();
        $this->assertSame(1000, $a->hourly_wage);
        $this->assertSame(8000, $a->wage_amount);
    }
}
