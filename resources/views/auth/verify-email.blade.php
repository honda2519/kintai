<x-guest-layout>
    <div class="mb-4 text-sm text-gray-600">
        ご登録ありがとうございます。メールに届いたリンクを押して、メールアドレスを確認してください。メールが届いていない場合は、下のボタンからもう一度お送りします。
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 font-medium text-sm text-green-600">
            新しい確認用のリンクを、登録したメールアドレスに送りました。
        </div>
    @endif

    <div class="mt-4 flex items-center justify-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <div>
                <x-primary-button>確認メールをもう一度送る</x-primary-button>
            </div>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">ログアウト</button>
        </form>
    </div>
</x-guest-layout>
