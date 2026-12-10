<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">勤怠を編集</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow sm:rounded-lg">
                <form method="POST" action="{{ route('attendance.records.update', $attendance) }}">
                    @csrf
                    @method('PUT')
                    @include('attendance._fields', ['attendance' => $attendance])
                    <div class="mt-4 flex items-center gap-4">
                        <x-primary-button>保存する</x-primary-button>
                        <a href="{{ route('attendance.records') }}" class="text-sm text-gray-600 hover:underline">キャンセル</a>
                    </div>
                </form>
                <p class="mt-4 text-sm text-gray-500">
                    保存すると、残業・深夜・賃金が自動で再計算されます。
                    @if (auth()->user()->role === 'admin')
                        時給を変えると、この記録の賃金もその時給で再計算されます。
                    @else
                        時給は記録時点の金額（{{ number_format($attendance->hourly_wage) }}円）のままです。時給の変更は管理者に依頼してください。
                    @endif
                </p>
            </div>
        </div>
    </div>
</x-app-layout>
