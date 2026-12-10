<x-guest-layout>
    <div class="text-center space-y-4">
        <h2 class="text-lg font-semibold text-gray-900">ページの有効期限が切れました</h2>
        <p class="text-sm text-gray-600">
            しばらく操作がなかったか、別の画面でログイン・ログアウトした可能性があります。
            登録がお済みの方は、ログインしてください。
        </p>
        <div class="flex items-center justify-center gap-4">
            <a href="{{ route('login') }}"
                class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                ログイン
            </a>
            <a href="{{ route('register') }}" class="text-sm text-gray-600 underline hover:text-gray-900">登録画面へ</a>
        </div>
    </div>
</x-guest-layout>
