<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** ユーザー個別の土日祝の時給をやめたため、その列と、旧形式(金額そのもの)の共通設定を消す */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('users', 'holiday_hourly_wage')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('holiday_hourly_wage');
            });
        }

        DB::table('settings')->where('key', 'holiday_wage')->delete();
    }

    public function down(): void
    {
        // 取り消した機能なので、元には戻さない
    }
};
