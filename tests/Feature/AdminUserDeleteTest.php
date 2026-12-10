<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserDeleteTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['hourly_wage' => 1000, 'role' => 'admin']); // パスワードは 'password'
    }

    private function staffWithRecord(): User
    {
        $staff = User::factory()->create(['hourly_wage' => 1000, 'role' => 'user']);
        Attendance::create([
            'user_id' => $staff->id,
            'work_date' => '2026-11-18',
            'clock_in' => '2026-11-18 09:00:00',
            'clock_out' => '2026-11-18 18:00:00',
            'break_minutes' => 60,
            'hourly_wage' => 1000,
            'is_legal_holiday' => false,
        ]);

        return $staff;
    }

    public function test_管理者は自分のパスワードを入れてアカウントを削除できる(): void
    {
        $admin = $this->admin();
        $staff = $this->staffWithRecord();

        $this->actingAs($admin)->delete("/admin/users/{$staff->id}", ['password' => 'password'])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/users');

        $this->assertDatabaseMissing('users', ['id' => $staff->id]);
        $this->assertSame(0, Attendance::count()); // 勤怠記録も一緒に削除される
    }

    public function test_パスワードが違うと削除されない(): void
    {
        $admin = $this->admin();
        $staff = $this->staffWithRecord();

        $this->actingAs($admin)->delete("/admin/users/{$staff->id}", ['password' => 'wrong'])
            ->assertSessionHasErrors('password');

        $this->assertDatabaseHas('users', ['id' => $staff->id]);
        $this->assertSame(1, Attendance::count());
    }

    public function test_パスワード未入力では削除されない(): void
    {
        $admin = $this->admin();
        $staff = $this->staffWithRecord();

        $this->actingAs($admin)->delete("/admin/users/{$staff->id}")->assertSessionHasErrors('password');

        $this->assertDatabaseHas('users', ['id' => $staff->id]);
    }

    public function test_自分自身は削除できない(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->delete("/admin/users/{$admin->id}", ['password' => 'password'])
            ->assertSessionHasErrors('password');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_一般ユーザーは削除できない(): void
    {
        $user = User::factory()->create(['hourly_wage' => 1000, 'role' => 'user']);
        $other = $this->staffWithRecord();

        $this->actingAs($user)->delete("/admin/users/{$other->id}", ['password' => 'password'])->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $other->id]);
    }

    public function test_名前が重複するユーザーは追加できない(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/users', [
            'name' => $admin->name,
            'email' => 'new@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'hourly_wage' => 1100,
            'role' => 'user',
        ])->assertSessionHasErrors('name');
    }
}
