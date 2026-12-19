<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Setting;
use App\Models\User;
use App\Support\DemoData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoModeTest extends TestCase
{
    use RefreshDatabase;

    private function demoLogin(string $as): void
    {
        config(['demo.enabled' => true]);
        $this->post('/demo-login', ['as' => $as])->assertRedirect(route('dashboard'));
    }

    private function demoUser(string $key): User
    {
        return User::findOrFail(DemoData::userId($key));
    }

    // ---- ログイン ----

    public function test_デモモードでなければボタンもログインも使えない(): void
    {
        config(['demo.enabled' => false]);

        $this->get('/login')->assertOk()->assertDontSee('デモアカウントで試す');
        $this->post('/demo-login', ['as' => 'admin'])->assertNotFound();
        $this->assertGuest();
    }

    public function test_デモモードならログイン画面にボタンが出る(): void
    {
        config(['demo.enabled' => true]);

        $this->get('/login')->assertOk()
            ->assertSee('デモアカウントで試す')
            ->assertSee('管理者としてログイン')
            ->assertSee('一般ユーザーとしてログイン');
    }

    public function test_管理者のデモアカウントでログインできる(): void
    {
        $this->demoLogin('admin');

        $this->assertAuthenticated();
        $this->assertSame('デモ管理者', auth()->user()->name);
        $this->assertSame('admin', auth()->user()->role);
        $this->get('/admin/users')->assertOk();
    }

    public function test_一般のデモアカウントは管理画面に入れない(): void
    {
        $this->demoLogin('user');

        $this->assertSame('デモ社員', auth()->user()->name);
        $this->get('/admin/users')->assertForbidden();
    }

    public function test_ログインするとダミーの勤怠が入っている(): void
    {
        $this->demoLogin('user');

        $this->assertGreaterThan(20, Attendance::where('user_id', auth()->id())->count());
        $this->get('/dashboard')->assertOk()->assertSee('デモ用アカウントでログイン中');
    }

    // ---- ログアウトで元に戻る ----

    public function test_ログアウトすると管理者の操作が元に戻る(): void
    {
        $this->demoLogin('admin');
        $staff = $this->demoUser('sato');
        $originalWage = $staff->hourly_wage;
        $originalRecords = Attendance::where('user_id', $staff->id)->count();
        $record = Attendance::where('user_id', $staff->id)->firstOrFail();

        // 時給と権限を変更し、設定も変え、ユーザーを追加し、勤怠を削除する
        $this->patch("/admin/users/{$staff->id}", ['hourly_wage' => 9999, 'role' => 'admin'])->assertSessionHasNoErrors();
        $this->put('/admin/payroll', ['closing_day' => 20, 'holiday_bonus' => 5000])->assertSessionHasNoErrors();
        $this->post('/admin/users', [
            'name' => '追加した人', 'email' => 'added@example.com', 'hourly_wage' => 1000,
            'password' => 'password-1234', 'password_confirmation' => 'password-1234', 'role' => 'user',
        ])->assertSessionHasNoErrors();
        $record->delete();

        $this->assertSame(9999, $staff->fresh()->hourly_wage);
        $this->assertTrue(User::where('name', '追加した人')->exists());

        $this->post('/logout');

        $this->assertGuest();
        $this->assertSame($originalWage, $staff->fresh()->hourly_wage);
        $this->assertSame('user', $staff->fresh()->role);
        $this->assertSame(200, Setting::holidayBonus());
        $this->assertSame(0, Setting::closingDay());
        $this->assertFalse(User::where('name', '追加した人')->exists());
        $this->assertSame($originalRecords, Attendance::where('user_id', $staff->id)->count());
    }

    public function test_ログアウトすると一般アカウントの勤怠の操作が元に戻る(): void
    {
        $this->demoLogin('user');
        $me = auth()->user();
        $before = Attendance::where('user_id', $me->id)->count();

        // 勤怠を2件削除して、件数が減ったことを確かめてからログアウトする
        Attendance::where('user_id', $me->id)->limit(2)->get()->each->delete();
        $this->assertSame($before - 2, Attendance::where('user_id', $me->id)->count());

        $this->post('/logout');

        $this->assertSame($before, Attendance::where('user_id', $me->id)->count());
    }

    public function test_プロフィールの名前を変えても元に戻る(): void
    {
        $this->demoLogin('user');
        $me = auth()->user();

        $this->patch('/profile', ['name' => '書き換えた名前', 'email' => $me->email])->assertSessionHasNoErrors();
        $this->assertSame('書き換えた名前', $me->fresh()->name);

        $this->post('/logout');

        $this->assertSame('デモ社員', $me->fresh()->name);
    }

    public function test_消されたデモユーザーも復元される(): void
    {
        $this->demoLogin('admin');
        $this->post('/logout');

        $this->demoUser('tanaka')->delete();
        $this->assertFalse(User::where('name', '田中 健太')->exists());

        DemoData::reset();

        $this->assertTrue(User::where('name', '田中 健太')->exists());
        $this->assertTrue(Attendance::where('user_id', $this->demoUser('tanaka')->id)->exists());
    }

    public function test_デモ以外のユーザーはログアウトしても何も変わらない(): void
    {
        config(['demo.enabled' => true]);
        $normal = User::factory()->create(['name' => '一般 花子', 'hourly_wage' => 1000, 'role' => 'admin']);
        $this->actingAs($normal)->put('/admin/payroll', ['closing_day' => 15, 'holiday_bonus' => 300])->assertSessionHasNoErrors();

        $this->post('/logout');

        $this->assertSame(15, Setting::closingDay());
        $this->assertSame(300, Setting::holidayBonus());
        $this->assertTrue(User::where('name', '一般 花子')->exists());
    }

    public function test_デモモードでなければログアウトしても戻さない(): void
    {
        $this->demoLogin('admin');
        config(['demo.enabled' => false]);
        $this->put('/admin/payroll', ['closing_day' => 15, 'holiday_bonus' => 300])->assertSessionHasNoErrors();

        $this->post('/logout');

        $this->assertSame(300, Setting::holidayBonus());
    }
}
