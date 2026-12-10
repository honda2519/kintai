<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 名前でログインするため、名前は重複できない
        $dups = DB::table('users')->select('name')->groupBy('name')->havingRaw('COUNT(*) > 1')->pluck('name');
        if ($dups->isNotEmpty()) {
            throw new RuntimeException(
                '同じ名前のユーザーがいるため、名前を一意にできません。名前を変更してから、もう一度 migrate してください: '.$dups->implode(', ')
            );
        }

        Schema::table('users', function (Blueprint $table) {
            $table->unique('name');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['name']);
        });
    }
};
