<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | {{ config('app.name') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #f4f7fb; color: #172033; font-family: Arial, Helvetica, sans-serif; }
        .error-card { width: min(560px, calc(100% - 32px)); padding: 48px 40px; text-align: center; background: #fff; border: 1px solid #e5eaf2; border-radius: 16px; box-shadow: 0 18px 50px rgba(30, 41, 59, .10); }
        .code { color: #3563a9; font-size: 64px; line-height: 1; font-weight: 700; letter-spacing: 2px; }
        h1 { margin: 18px 0 10px; font-size: 24px; }
        p { margin: 0 auto 28px; max-width: 430px; color: #64748b; line-height: 1.6; }
        a { display: inline-block; padding: 11px 18px; border-radius: 8px; background: #3563a9; color: #fff; text-decoration: none; font-weight: 600; }
        a:hover { background: #284e89; }
        @media (max-width: 520px) { .error-card { padding: 36px 24px; } .code { font-size: 52px; } }
    </style>
</head>
<body>
    <main class="error-card">
        @yield('content')
    </main>
</body>
</html>
