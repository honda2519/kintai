<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/register')->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        // 登録後は自動ログインせず、登録完了画面へ
        $this->assertGuest();
        $response->assertRedirect(route('register.complete'));
        $this->assertDatabaseHas('users', ['email' => 'test@example.com', 'name' => 'Test User']);
    }

    public function test_登録完了画面にログインボタンが出る(): void
    {
        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->get('/register/complete')
            ->assertOk()
            ->assertSee('登録が完了しました')
            ->assertSee('ログイン');
    }

    public function test_同じ名前では登録できない(): void
    {
        User::factory()->create(['name' => 'Taro']);

        $this->post('/register', [
            'name' => 'Taro',
            'email' => 'other@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('name');

        $this->assertSame(1, User::count());
    }

    public function test_有効期限切れの419画面にもログインボタンが出る(): void
    {
        $this->get('/login')->assertOk(); // ルート確認
        $html = view('errors.419')->render();

        $this->assertStringContainsString('有効期限が切れました', $html);
        $this->assertStringContainsString(route('login'), $html);
    }
}
