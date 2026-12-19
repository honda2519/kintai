<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') @yield('title') | 勤怠管理</title>
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center;
               background: #f3f4f6; color: #374151; font-family: system-ui, "Hiragino Sans", "Yu Gothic", Meiryo, sans-serif; }
        .box { text-align: center; padding: 24px; }
        .code { font-size: 64px; font-weight: 700; color: #4f46e5; letter-spacing: .05em; line-height: 1; }
        h1 { font-size: 20px; margin: 16px 0 8px; }
        p { margin: 0 0 24px; color: #6b7280; }
        a { display: inline-block; padding: 10px 20px; border-radius: 6px; background: #4f46e5; color: #fff; text-decoration: none; font-size: 14px; }
        a:hover { background: #4338ca; }
    </style>
</head>
<body>
    <div class="box">
        <div class="code">@yield('code')</div>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <a href="{{ url('/') }}">トップへ戻る</a>
    </div>
</body>
</html>
