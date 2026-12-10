<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AttendancePunchTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_出勤と退勤で自動計算される(): void
    {
        $user = User::factory()->create(['hourly_wage' => 1000]);

        Carbon::setTestNow('2026-11-18 09:00:00'); // 水曜
        $this->actingAs($user)->post('/attendance/clock-in')->assertSessionHas('status');

        Carbon::setTestNow('2026-11-18 20:00:00');
        $this->actingAs($user)->post('/attendance/clock-out')->assertSessionHas('status');

        $a = Attendance::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(60, $a->break_minutes);     // 11時間滞在 → 休憩60分
        $this->assertSame(600, $a->work_minutes);
        $this->assertSame(120, $a->overtime_minutes);
        $this->assertSame(10500, $a->wage_amount);    // 8h*1000 + 2h*1000*1.25
    }

    public function test_出勤中の二重出勤は拒否される(): void
    {
       $user = User::factory()->create(['hourly_wage' => 1000]);

       //こ↑

        Carbon::setTestNow('2026-11-18 09:00:00');
        $this->actingAs($user)->post('/attendance/clock-in');
        $this->actingAs($user)->post('/attendance/clock-in')->assertSessionHas('error');

        $this->assertSame(1, Attendance::count());
    }

    public function test_出勤直後の退勤は拒否される(): void
    {
        $user = User::factory()->create(['hourly_wage' => 1000]);

        Carbon::setTestNow('2026-11-18 09:00:10');
        $this->actingAs($user)->post('/attendance/clock-in');

        Carbon::setTestNow('2026-11-18 09:00:50');
        $this->actingAs($user)->post('/attendance/clock-out')->assertSessionHas('error');
    }

    public function test_未ログインはログイン画面へ(): void
    {
        $this->post('/attendance/clock-in')->assertRedirect('/login');
    }
}
