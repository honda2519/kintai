<?php

namespace App\Listeners;

use App\Support\DemoData;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Carbon;

/**
 * デモアカウントがログアウトしたら、デモデータを初期状態に戻す。
 * (app/Listeners は Laravel が自動で見つけるので、登録の記述は要りません)
 */
class ResetDemoDataOnLogout
{
    public function handle(Logout $event): void
    {
        if (! DemoData::enabled() || ! DemoData::isDemoUser($event->user)) {
            return;
        }

        $started = session('demo_started_at');

        DemoData::reset($started ? Carbon::parse($started) : null);
    }
}
