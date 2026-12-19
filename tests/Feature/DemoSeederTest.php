<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_ダミーデータが作られる(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertSame(6, User::count());
        $this->assertTrue(User::where('name', 'デモ管理者')->where('role', 'admin')->exists());
        $this->assertTrue(User::where('name', 'デモ社員')->where('role', 'user')->exists());
        $this->assertSame(200, Setting::holidayBonus());
        $this->assertGreaterThan(100, Attendance::count());
    }

    public function test_全ユーザーに勤怠があり_賃金が計算されている(): void
    {
        $this->seed(DemoSeeder::class);

        foreach (User::all() as $user) {
            $this->assertTrue(Attendance::where('user_id', $user->id)->exists(), "{$user->name} の勤怠がありません");
        }
        $this->assertSame(0, Attendance::whereNull('clock_out')->count());
        $this->assertSame(0, Attendance::where('wage_amount', '<=', 0)->count());
    }

    public function test_土日祝と夜間出勤は加算された時給になる(): void
    {
        $this->seed(DemoSeeder::class);

        $night = User::where('name', '高橋 美咲')->firstOrFail(); // 時給1,350・夜勤
        $this->assertTrue(Attendance::where('user_id', $night->id)->where('hourly_wage', 1550)->exists());

        $weekend = User::where('name', '田中 健太')->firstOrFail(); // 時給1,500・土日祝中心
        $this->assertTrue(Attendance::where('user_id', $weekend->id)->where('hourly_wage', 1700)->exists());
    }

    public function test_2回実行しても勤怠とユーザーは増えない(): void
    {
        $this->seed(DemoSeeder::class);
        $users = User::count();
        $records = Attendance::count();

        $this->seed(DemoSeeder::class);

        $this->assertSame($users, User::count());
        $this->assertSame($records, Attendance::count());
    }

    public function test_デモ用以外のユーザーと勤怠には触れない(): void
    {
        $other = User::factory()->create(['name' => '一般 太郎', 'hourly_wage' => 1000]);
        Attendance::create([
            'user_id' => $other->id,
            'work_date' => '2026-11-18',
            'clock_in' => '2026-11-18 09:00:00',
            'clock_out' => '2026-11-18 18:00:00',
            'break_minutes' => 60,
            'hourly_wage' => 1000,
            'is_legal_holiday' => false,
        ]);

        $this->seed(DemoSeeder::class);

        $this->assertTrue(User::where('name', '一般 太郎')->exists());
        $this->assertSame(1, Attendance::where('user_id', $other->id)->count());
    }
}
