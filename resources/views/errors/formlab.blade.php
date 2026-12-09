{{-- Kerangka halaman error FORMLAB. Sengaja berdiri sendiri (tidak memakai layouts.app),
     supaya tetap tampil walaupun database / login sedang bermasalah. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('code') · @yield('title') | FORMLAB Tennis</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 20px;
            font-family: Arial, sans-serif;
            color: #ffffff;
            background:
                radial-gradient(circle at 75% 20%, rgba(217, 255, 67, .14), transparent 45%),
                #101510;
        }

        .error-card {
            width: 100%;
            max-width: 520px;
            text-align: center;
        }

        .error-brand {
            display: inline-block;
            margin-bottom: 40px;
            color: #ffffff;
            font-size: 24px;
            font-weight: 800;
            letter-spacing: 4px;
            text-decoration: none;
        }

        .error-brand span {
            color: #d9ff43;
        }

        .error-ball {
            width: 74px;
            height: 74px;
            margin: 0 auto 22px;
            border-radius: 50%;
            background: #d9ff43;
            box-shadow: 0 0 40px rgba(217, 255, 67, .45);
            position: relative;
            overflow: hidden;
        }

        .error-ball::before,
        .error-ball::after {
            content: "";
            position: absolute;
            top: -10%;
            width: 70%;
            height: 120%;
            border: 3px solid #101510;
            border-radius: 50%;
        }

        .error-ball::before {
            left: -45%;
        }

        .error-ball::after {
            right: -45%;
        }

        .error-code {
            font-size: 86px;
            font-weight: 800;
            line-height: 1;
            letter-spacing: 4px;
            color: #d9ff43;
        }

        .error-title {
            margin-top: 14px;
            font-size: 26px;
        }

        .error-text {
            margin: 12px auto 30px;
            max-width: 420px;
            color: #a4afa5;
            font-size: 15px;
            line-height: 1.6;
        }

        .error-actions {
            display: flex;
            justify-content: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .error-btn {
            display: inline-block;
            padding: 13px 22px;
            border: 1px solid #2c342c;
            border-radius: 10px;
            background: #1a201a;
            color: #ffffff;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: .2s ease;
        }

        .error-btn:hover {
            border-color: #d9ff43;
        }

        .error-btn.primary {
            border-color: #d9ff43;
            background: #d9ff43;
            color: #101510;
        }

        .error-btn.primary:hover {
            background: #e6ff7a;
        }
    </style>
</head>
<body>
    <main class="error-card">
        <a href="{{ url('/') }}" class="error-brand">FORMLAB<span>.</span></a>

        <div class="error-ball"></div>

        <div class="error-code">@yield('code')</div>
        <h1 class="error-title">@yield('title')</h1>
        <p class="error-text">@yield('message')</p>

        <div class="error-actions">
            @hasSection('actions')
                @yield('actions')
            @else
                <a href="{{ url('/') }}" class="error-btn primary">Kembali ke Beranda</a>
                <button type="button" class="error-btn" onclick="history.back()">Halaman Sebelumnya</button>
            @endif
        </div>
    </main>
</body>
</html>