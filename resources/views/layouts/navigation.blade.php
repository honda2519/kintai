@if (config('demo.enabled') && \App\Support\DemoData::isDemoUser(Auth::user()))
    <div class="bg-amber-100 px-4 py-2 text-center text-sm text-amber-900">
        デモ用アカウントでログイン中です。操作内容は、ログアウトすると元に戻ります。
    </div>
@endif
<nav class="bg-white border-b border-gray-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            {{-- 左: 時計(押すと打刻画面へ) --}}
            <div class="flex items-center">
                <a href="{{ route('dashboard') }}" title="打刻画面へ">
                    <x-application-logo />
                </a>
            </div>

            {{-- 右: ハンバーガーメニュー(全部の画面サイズで共通) --}}
            <div class="flex items-center">
                <x-dropdown align="right" width="w-60">
                    <x-slot name="trigger">
                        <button type="button"
                            class="inline-flex items-center gap-2 rounded-md border border-transparent bg-white px-3 py-2 text-sm font-medium leading-4 text-gray-600 transition duration-150 ease-in-out hover:text-gray-800 hover:bg-gray-50 focus:outline-none"
                            aria-label="メニューを開く">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                            <span class="hidden sm:inline">{{ Auth::user()->name }}</span>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <div class="px-4 py-2 text-xs text-gray-500 sm:hidden">{{ Auth::user()->name }}</div>

                        <x-dropdown-link :href="route('dashboard')">打刻</x-dropdown-link>
                        <x-dropdown-link :href="route('attendance.records')">勤怠の追加・修正</x-dropdown-link>
                        <x-dropdown-link :href="route('attendance.monthly')">月次給与(PDF)</x-dropdown-link>
                        @if (Auth::user()->role === 'admin')
                            <x-dropdown-link :href="route('admin.users.index')">ユーザー管理</x-dropdown-link>
                        @endif

                        <div class="border-t border-gray-100"></div>

                        <x-dropdown-link :href="route('profile.edit')">プロフィール</x-dropdown-link>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown-link :href="route('logout')"
                                onclick="event.preventDefault(); this.closest('form').submit();">
                                ログアウト
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>
        </div>
    </div>
</nav>
