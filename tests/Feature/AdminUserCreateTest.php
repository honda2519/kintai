<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserCreateTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['hourly_wage' => 1000, 'role' => 'admin']);
    }

    private function payload(array $over = []): array
    {
        return array_merge([
            'name' => '新人 太郎',
            'email' => 'Taro@Example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'hourly_wage' => 1200,
            'role' => 'user',
        ], $over);
    }

    public function test_管理者はユーザーを追加できる(): void
    {
        $this->actingAs($this->admin())->post('/admin/users', $this->payload())
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/users');

        $u = User::where('email', 'taro@example.com')->firstOrFail(); // メールは小文字に揃える
        $this->assertSame('新人 太郎', $u->name);
        $this->assertSame(1200, $u->hourly_wage);
        $this->assertSame('user', $u->role);
        $this->assertTrue(Hash::check('password123', $u->password));
    }

    public function test_追加するユーザーを管理者にできる(): void
    {
        $this->actingAs($this->admin())->post('/admin/users', $this->payload(['role' => 'admin']))
            ->assertSessionHasNoErrors();

        $this->assertSame('admin', User::where('email', 'taro@example.com')->firstOrFail()->role);
    }

    public function test_一般ユーザーは追加できない(): void
    {
        $user = User::factory()->create(['hourly_wage' => 1000, 'role' => 'user']);

        $this->actingAs($user)->post('/admin/users', $this->payload())->assertForbidden();
        $this->assertSame(1, User::count());
    }

    public function test_メールの重複とパスワード不備は拒否される(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/users', $this->payload(['email' => $admin->email]))
            ->assertSessionHasErrors('email');
        $this->actingAs($admin)->post('/admin/users', $this->payload(['password' => 'short', 'password_confirmation' => 'short']))
            ->assertSessionHasErrors('password');
        $this->actingAs($admin)->post('/admin/users', $this->payload(['password_confirmation' => 'different123']))
            ->assertSessionHasErrors('password');

        $this->assertSame(1, User::count());
    }

    public function test_管理画面に追加フォームが表示される(): void
    {
        $this->actingAs($this->admin())->get('/admin/users')->assertOk()->assertSee('ユーザーを追加');
    }
}
