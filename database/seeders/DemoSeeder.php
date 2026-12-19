<?php

namespace Database\Seeders;

use App\Support\DemoData;
use Illuminate\Database\Seeder;

/**
 * ポートフォリオ用のダミーデータ。
 *   php artisan db:seed --class=DemoSeeder
 * 何度実行しても、同じ初期状態になります(デモ用ユーザーの勤怠は作り直されるだけで増えません)。
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        DemoData::reset();
    }
}
