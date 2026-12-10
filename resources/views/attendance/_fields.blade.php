@php
    $a = $attendance ?? null;
    $isAdmin = auth()->user()->role === 'admin';
@endphp
<div class="grid grid-cols-1 gap-4 {{ $isAdmin ? 'sm:grid-cols-5' : 'sm:grid-cols-4' }}">
    <div>
        <x-input-label for="work_date" value="日付" />
        <x-text-input id="work_date" name="work_date" type="date" class="mt-1 block w-full"
            :value="old('work_date', $a?->work_date?->toDateString())" :max="now()->toDateString()" required />
        <x-input-error :messages="$errors->get('work_date')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="clock_in" value="出勤時刻" />
        <x-text-input id="clock_in" name="clock_in" type="time" class="mt-1 block w-full"
            :value="old('clock_in', $a?->clock_in?->format('H:i'))" required />
        <x-input-error :messages="$errors->get('clock_in')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="clock_out" value="退勤時刻" />
        <x-text-input id="clock_out" name="clock_out" type="time" class="mt-1 block w-full"
            :value="old('clock_out', $a?->clock_out?->format('H:i'))" required />
        <x-input-error :messages="$errors->get('clock_out')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="break_minutes" value="休憩(分)" />
        <x-text-input id="break_minutes" name="break_minutes" type="number" min="0" max="600" class="mt-1 block w-full"
            :value="old('break_minutes', $a?->break_minutes)" placeholder="空欄で自動" />
        <x-input-error :messages="$errors->get('break_minutes')" class="mt-2" />
    </div>
    @if ($isAdmin)
        <div>
            <x-input-label for="hourly_wage" value="時給(円・管理者のみ)" />
            <x-text-input id="hourly_wage" name="hourly_wage" type="number" min="1" max="100000" class="mt-1 block w-full"
                :value="old('hourly_wage', $a?->hourly_wage)" placeholder="空欄で自動(平日/土日祝)" />
            <x-input-error :messages="$errors->get('hourly_wage')" class="mt-2" />
        </div>
    @endif
</div>
<p class="mt-2 text-sm text-gray-500">
    退勤が出勤より前の時刻なら、翌日の退勤(夜勤)として扱います。休憩を空欄にすると、打刻と同じ基準(6時間超で45分、8時間超で60分)で自動設定します。
</p>
