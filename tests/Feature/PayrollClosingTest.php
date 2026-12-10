<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PayrollClosingTest extends TestCase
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

    private function record(User $u, string $date): void
    {
        Attendance::create([
            'user_id' => $u->id,
            'work_date' => $date,
            'clock_in' => "$date 09:00:00",
            'clock_out' => "$date 18:00:00",
            'break_minutes' => 60,
            'hourly_wage' => 1000,
            'is_legal_holiday' => false,
        ]);
    }

    public function test_管理者は締め日を保存できる(): void
    {
        $this->actingAs($this->makeUser('admin'))->put('/admin/payroll', ['closing_day' => 20])
            ->assertSessionHasNoErrors();

        $this->assertSame(20, Setting::closingDay());
    }

    public function test_一般ユーザーは締め日を変更できない(): void
    {
        $this->actingAs($this->makeUser())->put('/admin/payroll', ['closing_day' => 20])->assertForbidden();

        $this->assertSame(0, Setting::closingDay());
    }

    public function test_29日以降は指定できない(): void
    {
        $this->actingAs($this->makeUser('admin'))->put('/admin/payroll', ['closing_day' => 29])
            ->assertSessionHasErrors('closing_day');
    }

    public function test_20日締めなら前月21日から当月20日が集計される(): void
    {
        Setting::setValue('closing_day', '20');
        $user = $this->makeUser();
        foreach (['2026-11-20', '2026-11-21', '2026-12-20', '2026-12-21'] as $d) {
            $this->record($user, $d);
        }

        $this->actingAs($user)->get('/attendance/monthly?month=2026-12')
            ->assertOk()
            ->assertSee('2026年11月21日〜2026年12月20日')
            ->assertSee('毎月20日締め')
            ->assertSee('11/21')
            ->assertSee('12/20')
            ->assertDontSee('11/20')
            ->assertDontSee('12/21');
    }

    public function test_月を指定しない場合は今日を含む期間が開かれる(): void
    {
        Setting::setValue('closing_day', '20');
        Carbon::setTestNow('2026-12-25 12:00:00'); // 12/21以降なので「1月分」

        $this->actingAs($this->makeUser())->get('/attendance/monthly')
            ->assertOk()
            ->assertSee('2026年12月21日〜2027年1月20日');
    }

    public function test_締め日が未設定なら月初めから末日(): void
    {
        $user = $this->makeUser();
        $this->record($user, '2026-11-30');

        $this->actingAs($user)->get('/attendance/monthly?month=2026-11')
            ->assertOk()
            ->assertSee('2026年11月1日〜2026年11月30日')
            ->assertSee('11/30');
    }
}
