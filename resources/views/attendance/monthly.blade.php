@php
    // 分 → "h:mm"
    $fmt = fn (int $m) => sprintf('%d:%02d', intdiv($m, 60), $m % 60);
    $weekdays = ['日', '月', '火', '水', '木', '金', '土'];
    $pdfTitle = '給与明細_'.$target->name.'_'.$month->format('Y-m');
    $navParams = fn (string $m) => array_filter([
        'month' => $m,
        'user_id' => $isAdmin ? $target->id : null,
    ]);
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">月次給与</h2>
    </x-slot>

    <style>
        @media print {
            @page { size: A4 landscape; margin: 12mm; }
            nav, header, .no-print { display: none !important; }
            body, .min-h-screen { background: #fff !important; }
            * { -webkit-print-color-adjust: exact; print-color-adjust: exact; box-shadow: none !important; }
        }
    </style>
    <script>
        function printPdf() {
            document.title = @json($pdfTitle);
            window.print();
        }
    </script>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- 操作部分(印刷には出ない) --}}
            <div class="no-print bg-white shadow sm:rounded-lg p-4 space-y-3">
                <form method="GET" action="{{ route('attendance.monthly') }}" class="flex flex-wrap items-end gap-4">
                    @if ($isAdmin)
                        <div>
                            <x-input-label for="user_id" value="ユーザー" />
                            <select id="user_id" name="user_id"
                                class="mt-1 block border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @foreach ($users as $u)
                                    <option value="{{ $u->id }}" @selected($u->id === $target->id)>{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div>
                        <x-input-label for="month" value="対象月(締め日の属する月)" />
                        <x-text-input id="month" name="month" type="month" class="mt-1 block" :value="$month->format('Y-m')" />
                    </div>
                    <x-primary-button>表示</x-primary-button>
                </form>

                <div class="flex flex-wrap items-center gap-4 text-sm">
                    <a href="{{ route('attendance.monthly', $navParams($prevMonth)) }}" class="text-indigo-600 hover:underline">← 前の月</a>
                    <a href="{{ route('attendance.monthly', $navParams($nextMonth)) }}" class="text-indigo-600 hover:underline">次の月 →</a>
                    <x-primary-button type="button" onclick="printPdf()">PDFで保存(印刷)</x-primary-button>
                    <span class="text-gray-500">印刷画面の「送信先」で「PDFに保存」を選んでください。</span>
                </div>

                @if ($openCount > 0)
                    <div class="rounded-md bg-yellow-50 p-3 text-sm text-yellow-800">
                        退勤が未入力の日が {{ $openCount }} 日あります(賃金は0円で集計されます)。「勤怠の追加・修正」から退勤時刻を入れてください。
                    </div>
                @endif
            </div>

            {{-- 給与明細(ここが印刷される) --}}
            <div class="bg-white shadow sm:rounded-lg p-6">
                <div class="flex flex-wrap items-baseline justify-between gap-2 border-b pb-3">
                    <h3 class="text-xl font-semibold text-gray-900">給与明細　{{ $month->format('Y年n月') }}分</h3>
                    <div class="text-gray-700">氏名: {{ $target->name }}</div>
                </div>
                <p class="mt-2 text-sm text-gray-600">
                    対象期間: {{ $start->format('Y年n月j日') }}〜{{ $end->format('Y年n月j日') }}
                    @if ($closingDay === 0)
                        (月初め〜末日)
                    @else
                        (毎月{{ $closingDay }}日締め)
                    @endif
                </p>

                <dl class="mt-4 grid grid-cols-2 gap-4 text-sm sm:grid-cols-6">
                    <div><dt class="text-gray-500">出勤日数</dt><dd class="text-lg font-semibold">{{ $totals['days'] }}日</dd></div>
                    <div><dt class="text-gray-500">実働合計</dt><dd class="text-lg font-semibold">{{ $fmt($totals['work']) }}</dd></div>
                    <div><dt class="text-gray-500">残業</dt><dd class="text-lg font-semibold">{{ $fmt($totals['overtime']) }}</dd></div>
                    <div><dt class="text-gray-500">深夜</dt><dd class="text-lg font-semibold">{{ $fmt($totals['night']) }}</dd></div>
                    <div><dt class="text-gray-500">休日</dt><dd class="text-lg font-semibold">{{ $fmt($totals['holiday']) }}</dd></div>
                    <div><dt class="text-gray-500">支給額</dt><dd class="text-lg font-semibold">¥{{ number_format($totals['wage']) }}</dd></div>
                </dl>

                <div class="mt-6 overflow-x-auto">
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
                            @forelse ($records as $a)
                                <x-attendance-row :attendance="$a">
                                    <td class="px-3 py-1.5 whitespace-nowrap text-left">{{ $a->work_date->format('n/j') }}({{ $weekdays[$a->work_date->dayOfWeek] }})</td>
                                    <td class="px-3 py-1.5 text-right {{ \App\Support\DayKind::isEveningStart($a) ? 'text-blue-600 font-semibold' : '' }}">{{ $a->clock_in->format('H:i') }}</td>
                                    @if ($a->clock_out)
                                        <td class="px-3 py-1.5 text-right">{{ $a->clock_out->format('H:i') }}</td>
                                        <td class="px-3 py-1.5 text-right">{{ $a->break_minutes }}分</td>
                                        <td class="px-3 py-1.5 text-right">{{ $fmt($a->work_minutes) }}</td>
                                        <td class="px-3 py-1.5 text-right">{{ $fmt($a->overtime_minutes + $a->overtime_night_minutes) }}</td>
                                        <td class="px-3 py-1.5 text-right">{{ $fmt($a->regular_night_minutes + $a->overtime_night_minutes + $a->holiday_night_minutes) }}</td>
                                        <td class="px-3 py-1.5 text-right">{{ $fmt($a->holiday_minutes + $a->holiday_night_minutes) }}</td>
                                    @else
                                        <td class="px-3 py-1.5 text-center text-gray-500" colspan="6">退勤未入力</td>
                                    @endif
                                    <td class="px-3 py-1.5 text-right">¥{{ number_format($a->hourly_wage) }}</td>
                                    <td class="px-3 py-1.5 text-right font-semibold">¥{{ number_format($a->wage_amount) }}</td>
                                </x-attendance-row>
                            @empty
                                <tr><td colspan="10" class="py-4 text-gray-500">この月の記録はありません。</td></tr>
                            @endforelse
                        </tbody>
                        @if ($records->isNotEmpty())
                            <tfoot>
                                <tr class="border-t-2 font-semibold">
                                    <td class="px-3 py-2 text-left" colspan="4">合計</td>
                                    <td class="px-3 py-2 text-right">{{ $fmt($totals['work']) }}</td>
                                    <td class="px-3 py-2 text-right">{{ $fmt($totals['overtime']) }}</td>
                                    <td class="px-3 py-2 text-right">{{ $fmt($totals['night']) }}</td>
                                    <td class="px-3 py-2 text-right">{{ $fmt($totals['holiday']) }}</td>
                                    <td class="px-3 py-2"></td>
                                    <td class="px-3 py-2 text-right">¥{{ number_format($totals['wage']) }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>

                <p class="mt-4 text-xs text-gray-500">
                    <span class="text-red-600">赤</span> = 土日祝日、<span class="text-blue-600">青</span> = 16時〜翌朝7時の出勤(どちらも時給に加算あり)。
                    残業・深夜・休日の時間は割増の対象となる時間で、賃金には割増が含まれます。
                </p>
            </div>

            <a href="{{ route('dashboard') }}" class="no-print text-sm text-gray-600 hover:underline">← 打刻画面に戻る</a>
        </div>
    </div>
</x-app-layout>
