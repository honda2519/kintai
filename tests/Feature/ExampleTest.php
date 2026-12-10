<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_トップページはログイン画面へ移動する(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_ログイン済みならトップページから打刻画面へ移動する(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/')->assertRedirect(route('dashboard'));
    }
}
