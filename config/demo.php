<?php

return [
    /*
     | デモモード(ポートフォリオ公開用)。.env / Render の環境変数で DEMO_MODE=true にしたときだけ有効。
     | 有効にすると、ログイン画面にデモアカウント用のボタンが出ます。
     | デモアカウントの操作は、ログアウトすると元に戻ります。
     */
    'enabled' => (bool) env('DEMO_MODE', false),
];
