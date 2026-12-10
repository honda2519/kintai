<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** 画面から変更できる全体設定(key / value) */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        return static::where('key', $key)->value('value') ?? $default;
    }

    public static function setValue(string $key, string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /** 土日祝の時給の加算(全員共通・円)。土曜・日曜・祝日は、ユーザーの時給にこの金額が足される。未設定は 0 */
    public static function holidayBonus(): int
    {
        return max(0, (int) static::getValue('holiday_bonus', '0'));
    }

    /** 給与の締め日。0 = 末日締め(月初め〜月末)、1〜28 = 毎月その日に締め */
    public static function closingDay(): int
    {
        return max(0, min(28, (int) static::getValue('closing_day', '0')));
    }
}
