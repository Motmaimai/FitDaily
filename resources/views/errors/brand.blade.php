<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="/icons/calo-mark.svg">
    <title>@yield('title') · Calo Mỗi Ngày</title>
    <style>
        body { margin: 0; color: #172b22; background: #f5f7f6; font: 1rem/1.6 system-ui, sans-serif; }
        main { max-width: 32rem; margin: 12vh auto; padding: 2rem; }
        a { color: #116746; font-weight: 600; }
    </style>
</head>
<body>
    <main>
        <img width="44" height="44" src="/icons/calo-mark.svg" alt="Calo Mỗi Ngày">
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <a href="/">Về trang chủ</a>
    </main>
</body>
</html>
