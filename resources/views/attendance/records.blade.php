<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">勤怠の追加・修正</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div class="rounded-md bg-green-50 p-4 text-green-800">{{ session('status') }}</div>
            @endif

            <div class="bg-white p-6 shadow sm:rounded-lg">
                <h3 class="mb-4 text-lg font-medium text-gray-900">打刻忘れの勤怠を追加</h3>
                <form method="POST" action="{{ route('attendance.records.store') }}">
                    @csrf
                    @include('attendance._fields', ['attendance' => null])
                    <div class="mt-4">
                        <x-primary-button>追加する</x-primary-button>
                    </div>
                </form>
            </div>

            <div class="bg-white p-6 shadow sm:rounded-lg">
                <h3 class="mb-4 text-lg font-medium text-gray-900">最近の勤怠(60件まで)</h3>
                <p class="mb-2 text-sm text-gray-500">
                    <span class="text-red-600">赤</span> = 土日祝日、<span class="text-blue-600">青</span> = 16時以降の出勤
                </p>
                <p class="mb-4 text-sm text-gray-500">退勤を打刻し忘れた記録(退勤が「-」)も、「編集」から退勤時刻を入れて完了できます。</p>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="border-b text-left text-gray-600">
                                <th class="py-2 pr-4">日付</th>
                                <th class="py-2 pr-4">出勤</th>
                                <th class="py-2 pr-4">退勤</th>
                                <th class="py-2 pr-4">休憩</th>
                                <th class="py-2 pr-4">実働</th>
                                <th class="py-2 pr-4">賃金</th>
                                <th class="py-2 pr-4">操作</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($attendances as $a)
                                <x-attendance-row :attendance="$a">
                                    <td class="py-2 pr-4">{{ $a->work_date->format('Y/m/d') }}({{ ['日','月','火','水','木','金','土'][$a->work_date->dayOfWeek] }})</td>
                                    <td class="py-2 pr-4 {{ \App\Support\DayKind::isEveningStart($a) ? 'text-blue-600 font-semibold' : '' }}">{{ $a->clock_in?->format('H:i') ?? '-' }}</td>
                                    <td class="py-2 pr-4">{{ $a->clock_out?->format('H:i') ?? '-' }}</td>
                                    <td class="py-2 pr-4">{{ $a->clock_out ? $a->break_minutes.'分' : '-' }}</td>
                                    <td class="py-2 pr-4">
                                        {{ $a->work_minutes !== null ? intdiv($a->work_minutes, 60).'時間'.($a->work_minutes % 60).'分' : '-' }}
                                    </td>
                                    <td class="py-2 pr-4">
                                        {{ $a->wage_amount !== null ? number_format($a->wage_amount).'円' : '-' }}
                                    </td>
                                    <td class="py-2 pr-4 whitespace-nowrap">
                                        <a href="{{ route('attendance.records.edit', $a) }}" class="text-indigo-600 hover:underline">編集</a>
                                        <form method="POST" action="{{ route('attendance.records.destroy', $a) }}" class="inline"
                                            onsubmit="return confirm('この勤怠を削除しますか？');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="ml-3 text-red-600 hover:underline">削除</button>
                                        </form>
                                    </td>
                                </x-attendance-row>
                            @empty
                                <tr><td colspan="7" class="py-4 text-gray-500">まだ記録がありません。</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <a href="{{ route('dashboard') }}" class="text-sm text-gray-600 hover:underline">← 打刻画面に戻る</a>
        </div>
    </div>
</x-app-layout>
