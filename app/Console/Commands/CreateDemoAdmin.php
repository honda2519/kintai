<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/** デモ公開用: 環境変数の名前・パスワードで管理者を作る(未設定なら何もしない) */
class CreateDemoAdmin extends Command
{
    protected $signature = 'kintai:create-demo-admin';

    protected $description = '環境変数 DEMO_ADMIN_NAME / DEMO_ADMIN_PASSWORD で管理者を作成する';

    public function handle(): int
    {
        $name = trim((string) env('DEMO_ADMIN_NAME', ''));
        $password = (string) env('DEMO_ADMIN_PASSWORD', '');

        if ($name === '' || $password === '') {
            $this->warn('DEMO_ADMIN_NAME / DEMO_ADMIN_PASSWORD が未設定のため、管理者は作成しません。');

            return self::SUCCESS;
        }
        if (mb_strlen($password) < 8) {
            $this->error('DEMO_ADMIN_PASSWORD は8文字以上にしてください。');

            return self::FAILURE;
        }

        $user = User::firstOrNew(['name' => $name]);
        $user->email = $user->email ?: (string) env('DEMO_ADMIN_EMAIL', 'admin@example.com');
        $user->password = $password; // モデルの hashed キャストでハッシュ化される
        $user->role = 'admin';
        $user->hourly_wage = $user->hourly_wage ?: 1100;
        $user->email_verified_at = $user->email_verified_at ?: now();
        $user->save();

        $this->info("管理者「{$name}」を作成しました。");

        return self::SUCCESS;
    }
}
