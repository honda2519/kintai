<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // ユーザー個別の土日祝の時給。空(null)なら全員共通の設定を使う
            $table->unsignedInteger('holiday_hourly_wage')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('holiday_hourly_wage');
        });
    }
};
