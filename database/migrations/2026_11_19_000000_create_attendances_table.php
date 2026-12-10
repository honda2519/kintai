<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('work_date');
            $table->dateTime('clock_in');
            $table->dateTime('clock_out')->nullable();
            $table->unsignedSmallInteger('break_minutes')->default(0);
            $table->unsignedInteger('hourly_wage');              // 計算時点の時給を保存(後で時給が変わっても過去分は不変)
            $table->boolean('is_legal_holiday')->default(false);

            // 計算結果(すべて分単位。clock_out 保存時に自動計算)
            $table->unsignedSmallInteger('work_minutes')->default(0);
            $table->unsignedSmallInteger('regular_minutes')->default(0);
            $table->unsignedSmallInteger('regular_night_minutes')->default(0);
            $table->unsignedSmallInteger('overtime_minutes')->default(0);
            $table->unsignedSmallInteger('overtime_night_minutes')->default(0);
            $table->unsignedSmallInteger('holiday_minutes')->default(0);
            $table->unsignedSmallInteger('holiday_night_minutes')->default(0);
            $table->unsignedInteger('wage_amount')->default(0);

            $table->timestamps();

            $table->unique(['user_id', 'work_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
