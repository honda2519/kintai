<x-guest-layout>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- 名前 -->
        <div>
            <x-input-label for="name" value="名前" />
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- パスワード -->
        <div class="mt-4">
            <x-input-label for="password" value="パスワード" />
            <x-text-input id="password" class="block mt-1 w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- ログイン状態の保持 -->
        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" name="remember">
                <span class="ms-2 text-sm text-gray-600">ログイン状態を保持する</span>
            </label>
        </div>

        <div class="flex items-center justify-end mt-4">
            <x-primary-button>ログイン</x-primary-button>
        </div>
    </form>

    <div class="mt-6 border-t border-gray-200 pt-4 text-center">
        <p class="mb-3 text-sm text-gray-600">アカウントをお持ちでない方はこちら</p>
        <a href="{{ route('register') }}"
            class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
            アカウント登録
        </a>
    </div>

    @if (config('demo.enabled'))
        <div class="mt-6 rounded-md border border-indigo-200 bg-indigo-50 p-4 text-center">
            <p class="text-sm font-medium text-indigo-900">デモアカウントで試す</p>
            <p class="mt-1 text-xs text-indigo-700">パスワードは不要です。操作内容は、ログアウトすると元に戻ります。</p>
            <div class="mt-3 flex justify-center gap-3">
                <form method="POST" action="{{ route('demo.login') }}">
                    @csrf
                    <input type="hidden" name="as" value="admin">
                    <button type="submit"
                        class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white tracking-widest hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                        管理者としてログイン
                    </button>
                </form>
                <form method="POST" action="{{ route('demo.login') }}">
                    @csrf
                    <input type="hidden" name="as" value="user">
                    <button type="submit"
                        class="inline-flex items-center px-4 py-2 bg-white border border-indigo-300 rounded-md font-semibold text-xs text-indigo-700 tracking-widest hover:bg-indigo-100 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                        一般ユーザーとしてログイン
                    </button>
                </form>
            </div>
        </div>
    @endif
</x-guest-layout>
