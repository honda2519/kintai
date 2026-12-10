<x-guest-layout>
    <div class="text-center space-y-4">
        <h2 class="text-lg font-semibold text-gray-900">Registration is complete</h2>
        <p class="text-sm text-gray-600">
            @if (session('registered_name'))
                {{ session('registered_name') }} You created an account.
            @else
                You created an account。
            @endif
            Please log in with the name and password you registered.
        </p>
        <a href="{{ route('login') }}"
            class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
            login
        </a>
    </div>
</x-guest-layout>
