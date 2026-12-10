<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">ユーザー管理(時給・権限)</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div class="rounded-md bg-green-50 p-4 text-green-800">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div class="rounded-md bg-red-50 p-4 text-red-800">
                    @foreach ($errors->all() as $e)
                        <div>{{ $e }}</div>
                    @endforeach
                </div>
            @endif

            {{-- 給与の設定 --}}
            <section class="bg-white p-6 shadow sm:rounded-lg">
                <h3 class="text-lg font-medium text-gray-900">給与の設定</h3>
                <form method="POST" action="{{ route('admin.payroll.update') }}" class="mt-4 space-y-4">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 items-end gap-4 sm:grid-cols-4">
                        <div>
                            <x-input-label for="closing_day" value="給与の締め日" />
                            <select id="closing_day" name="closing_day"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="0" @selected($closingDay === 0)>末日締め(月初め〜月末)</option>
                                @for ($d = 1; $d <= 28; $d++)
                                    <option value="{{ $d }}" @selected($closingDay === $d)>毎月{{ $d }}日締め</option>
                                @endfor
                            </select>
                        </div>
                        <div>
                            <x-input-label for="holiday_bonus" value="土日祝・夜間出勤の時給の加算(円・全員共通)" />
                            <x-text-input id="holiday_bonus" name="holiday_bonus" type="number" min="0" max="100000"
                                class="mt-1 block w-full" :value="old('holiday_bonus', $holidayBonus > 0 ? $holidayBonus : null)"
                                placeholder="空欄=加算なし" />
                        </div>
                        <div>
                            <x-input-label for="payroll_apply_from" value="この日以降の土日祝の記録にも反映" />
                            <x-text-input id="payroll_apply_from" name="apply_from" type="date" class="mt-1 block w-full" />
                        </div>
                        <div>
                            <x-primary-button>保存</x-primary-button>
                        </div>
                    </div>

                    <ul class="ml-5 list-disc space-y-1 text-sm text-gray-600">
                        <li>
                            締め日:
                            @if ($closingDay === 0)
                                毎月1日〜末日が1か月分です。
                            @else
                                前月{{ $closingDay + 1 }}日〜当月{{ $closingDay }}日が1か月分です(「12月分」= 11/{{ $closingDay + 1 }}〜12/{{ $closingDay }})。
                            @endif
                            月次給与の画面に反映されます。
                        </li>
                        <li>
                            時給の加算: 土曜・日曜・祝日の出勤、または<strong>16時〜翌朝7時の間に出勤</strong>した日は、各ユーザーの時給にこの金額が足されます(両方に当てはまっても1回だけ)。
                            @if ($holidayBonus > 0)
                                (例: 時給1,000円の人は {{ number_format(1000 + $holidayBonus) }}円)
                            @endif
                            残業・深夜・日曜(法定休日)の割増は、足したあとの時給にかかります。
                        </li>
                        <li>開始日を入れると、その日以降の土日祝・夜間出勤の記録の時給も付け直されます(空欄なら過去の賃金は変わりません)。</li>
                    </ul>
                </form>
            </section>

            {{-- ユーザー追加 --}}
            <section class="bg-white p-6 shadow sm:rounded-lg">
                <h3 class="text-lg font-medium text-gray-900">ユーザーを追加</h3>
                <form method="POST" action="{{ route('admin.users.store') }}" class="mt-4 space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <x-input-label for="new_name" value="名前(ログインに使います)" />
                            <x-text-input id="new_name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required />
                        </div>
                        <div>
                            <x-input-label for="new_email" value="メールアドレス" />
                            <x-text-input id="new_email" name="email" type="email" class="mt-1 block w-full" :value="old('email')" required />
                        </div>
                        <div>
                            <x-input-label for="new_hourly_wage" value="時給(円)" />
                            <x-text-input id="new_hourly_wage" name="hourly_wage" type="number" min="1" max="100000"
                                class="mt-1 block w-full" :value="old('hourly_wage', 1100)" required />
                        </div>
                        <div>
                            <x-input-label for="new_password" value="パスワード(8文字以上)" />
                            <x-text-input id="new_password" name="password" type="password" class="mt-1 block w-full"
                                autocomplete="new-password" required />
                        </div>
                        <div>
                            <x-input-label for="new_password_confirmation" value="パスワード(確認)" />
                            <x-text-input id="new_password_confirmation" name="password_confirmation" type="password"
                                class="mt-1 block w-full" autocomplete="new-password" required />
                        </div>
                        <div>
                            <x-input-label for="new_role" value="権限" />
                            <select id="new_role" name="role"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="user" @selected(old('role', 'user') !== 'admin')>一般</option>
                                <option value="admin" @selected(old('role') === 'admin')>管理者</option>
                            </select>
                        </div>
                    </div>
                    <x-primary-button>追加する</x-primary-button>
                </form>
            </section>

            {{-- ユーザー一覧 --}}
            <section class="bg-white p-6 shadow sm:rounded-lg">
                <h3 class="text-lg font-medium text-gray-900">ユーザー一覧</h3>
                <p class="mt-1 text-sm text-gray-600">
                    時給を変更すると、<strong>変更後の打刻・追加分から</strong>新しい時給が使われます。
                    過去の記録にも反映したいときは「この日以降の記録にも反映」に開始日を入れてください(空欄なら過去の賃金は変わりません)。
                </p>

                <div class="mt-4 divide-y divide-gray-200">
                    @foreach ($users as $u)
                        <div class="py-4 first:pt-0 last:pb-0">
                            <form method="POST" action="{{ route('admin.users.update', $u) }}"
                                class="grid grid-cols-1 items-end gap-4 sm:grid-cols-6">
                                @csrf
                                @method('PATCH')
                                <div class="sm:col-span-2">
                                    <div class="font-medium text-gray-900">{{ $u->name }}</div>
                                    <div class="text-sm text-gray-500">{{ $u->email }}</div>
                                    @if ($holidayBonus > 0)
                                        <div class="text-xs text-gray-400">加算後の時給: ¥{{ number_format(($u->hourly_wage ?? 1100) + $holidayBonus) }}</div>
                                    @endif
                                </div>
                                <div>
                                    <x-input-label :for="'wage'.$u->id" value="時給(円)" />
                                    <x-text-input :id="'wage'.$u->id" name="hourly_wage" type="number" min="1" max="100000"
                                        class="mt-1 block w-full" :value="$u->hourly_wage ?? 1100" required />
                                </div>
                                <div>
                                    <x-input-label :for="'from'.$u->id" value="この日以降の記録にも反映" />
                                    <x-text-input :id="'from'.$u->id" name="apply_from" type="date" class="mt-1 block w-full" />
                                </div>
                                <div>
                                    <x-input-label :for="'role'.$u->id" value="権限" />
                                    <select id="{{ 'role'.$u->id }}" name="role"
                                        class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                        <option value="user" @selected($u->role !== 'admin')>一般</option>
                                        <option value="admin" @selected($u->role === 'admin')>管理者</option>
                                    </select>
                                </div>
                                <div>
                                    <x-primary-button>保存</x-primary-button>
                                </div>
                            </form>

                            @if ($u->id !== auth()->id())
                                <details class="mt-3 text-sm">
                                    <summary class="cursor-pointer text-red-600 hover:underline">このアカウントを削除</summary>
                                    <form method="POST" action="{{ route('admin.users.destroy', $u) }}"
                                        class="mt-2 flex flex-wrap items-end gap-3"
                                        onsubmit='return confirm(@json($u->name." さんのアカウントと勤怠記録をすべて削除します。元に戻せません。よろしいですか？"));'>
                                        @csrf
                                        @method('DELETE')
                                        <div>
                                            <x-input-label :for="'delpw'.$u->id" value="あなた(管理者)のパスワード" />
                                            <x-text-input :id="'delpw'.$u->id" name="password" type="password"
                                                class="mt-1 block" autocomplete="current-password" required />
                                        </div>
                                        <button type="submit"
                                            class="inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-500 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                            削除する
                                        </button>
                                        <span class="text-xs text-gray-500">このユーザーの勤怠記録もすべて削除されます。</span>
                                    </form>
                                </details>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>

            <a href="{{ route('dashboard') }}" class="text-sm text-gray-600 hover:underline">← 打刻画面に戻る</a>
        </div>
    </div>
</x-app-layout>
