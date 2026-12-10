@php
    // 分 → "h:mm"
    $fmt = fn (int $m) => sprintf('%d:%02d', intdiv($m, 60), $m % 60);
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">勤怠打刻</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div class="p-4 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="p-4 bg-red-100 text-red-800 rounded">{{ session('error') }}</div>
            @endif

            {{-- 打刻ボタン --}}
            <div class="bg-white shadow sm:rounded-lg p-6">
                <p class="text-gray-600 mb-4">
                    @if ($open)
                        出勤中({{ $open->clock_in->format('n/j H:i') }} から)
                    @else
                        現在は勤務外です
                    @endif
                </p>

                <div class="mb-4 space-x-4 text-sm">
                    <a href="{{ route('attendance.records') }}" class="text-indigo-600 hover:underline">勤怠の追加・修正</a>
                    <a href="{{ route('attendance.monthly') }}" class="text-indigo-600 hover:underline">月次給与(PDF)</a>
                    @if (auth()->user()->role === 'admin')
                        <a href="{{ route('admin.users.index') }}" class="text-indigo-600 hover:underline">ユーザー管理</a>
                    @endif
                </div>

                <div class="flex gap-4">
                    <form method="POST" action="{{ route('attendance.clock-in') }}">
                        @csrf
                        <button type="submit" @disabled($open)
                            class="px-6 py-3 rounded text-white bg-blue-600 hover:bg-blue-700 disabled:opacity-40 disabled:cursor-not-allowed">
                            出勤
                        </button>
                    </form>

                    <form method="POST" action="{{ route('attendance.clock-out') }}">
                        @csrf
                        <button type="submit" @disabled(!$open)
                            class="px-6 py-3 rounded text-white bg-orange-600 hover:bg-orange-700 disabled:opacity-40 disabled:cursor-not-allowed">
                            退勤
                        </button>
                    </form>
                </div>
            </div>

            {{-- 勤怠一覧 --}}
            <div class="bg-white shadow sm:rounded-lg p-6 overflow-x-auto">
                <h3 class="font-semibold text-gray-800 mb-1">直近の勤怠</h3>
                <p class="mb-4 text-xs text-gray-500">
                    <span class="text-red-600">赤</span> = 土日祝日、<span class="text-blue-600">青</span> = 16時〜翌朝7時の出勤(どちらも時給に加算あり)
                </p>
                <table class="min-w-full text-sm tabular-nums">
                    <thead class="border-b bg-gray-50 text-xs text-gray-500">
                        <tr>
                            <th class="px-3 py-2 whitespace-nowrap text-left">日付</th>
                            <th class="px-3 py-2 whitespace-nowrap text-right">出勤</th>
                            <th class="px-3 py-2 whitespace-nowrap text-right">退勤</th>
                            <th class="px-3 py-2 whitespace-nowrap text-right">休憩</th>
                            <th class="px-3 py-2 whitespace-nowrap text-right">実働</th>
                            <th class="px-3 py-2 whitespace-nowrap text-right">残業</th>
                            <th class="px-3 py-2 whitespace-nowrap text-right">深夜</th>
                            <th class="px-3 py-2 whitespace-nowrap text-right">休日</th>
                            <th class="px-3 py-2 whitespace-nowrap text-right">時給</th>
                            <th class="px-3 py-2 whitespace-nowrap text-right">賃金</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recent as $a)
                            <x-attendance-row :attendance="$a">
                                <td class="px-3 py-2 whitespace-nowrap text-left">{{ $a->work_date->format('n/j') }}({{ ['日','月','火','水','木','金','土'][$a->work_date->dayOfWeek] }})</td>
                                <td class="px-3 py-2 text-right {{ \App\Support\DayKind::isEveningStart($a) ? 'text-blue-600 font-semibold' : '' }}">{{ $a->clock_in->format('H:i') }}</td>
                                <td class="px-3 py-2 text-right">{{ $a->clock_out->format('H:i') }}</td>
                                <td class="px-3 py-2 text-right">{{ $a->break_minutes }}分</td>
                                <td class="px-3 py-2 text-right">{{ $fmt($a->work_minutes) }}</td>
                                <td class="px-3 py-2 text-right">{{ $fmt($a->overtime_minutes + $a->overtime_night_minutes) }}</td>
                                <td class="px-3 py-2 text-right">{{ $fmt($a->regular_night_minutes + $a->overtime_night_minutes + $a->holiday_night_minutes) }}</td>
                                <td class="px-3 py-2 text-right">{{ $fmt($a->holiday_minutes + $a->holiday_night_minutes) }}</td>
                                <td class="px-3 py-2 text-right">¥{{ number_format($a->hourly_wage) }}</td>
                                <td class="px-3 py-2 text-right font-semibold">¥{{ number_format($a->wage_amount) }}</td>
                            </x-attendance-row>
                        @empty
                            <tr><td colspan="10" class="px-3 py-4 text-gray-500">まだ記録がありません。</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
