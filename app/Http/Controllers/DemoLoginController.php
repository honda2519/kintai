<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\DemoData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** デモモードのときだけ使える、ボタン1つのログイン(デモ管理者 / デモ社員) */
class DemoLoginController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        abort_unless(DemoData::enabled(), 404);

        $key = $request->input('as') === 'admin' ? 'demo-admin' : 'demo-user';

        // いつでも同じ初期状態から始められるよう、入る前にも戻しておく
        DemoData::reset();

        Auth::login(User::findOrFail(DemoData::userId($key)));
        $request->session()->regenerate();
        $request->session()->put('demo_started_at', now()->toDateTimeString());

        return redirect()->route('dashboard');
    }
}
