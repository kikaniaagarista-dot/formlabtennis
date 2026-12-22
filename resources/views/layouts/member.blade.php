{{-- Kerangka halaman area member (sidebar gelap + topbar), sama gaya dengan Dashboard member. --}}
@php $me = auth()->user(); @endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') | FORMLAB Tennis</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="any">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/page-heading.css') }}?v={{ md5_file(public_path('css/page-heading.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/member-motion.css') }}?v={{ md5_file(public_path('css/member-motion.css')) }}">

    <style>
                /* Perpindahan halaman yang halus (memudar, tanpa kedip) */
        @view-transition {
            navigation: auto;
        }

        html {
            background: #10110f;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: #10110f;
            color: #fff;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        :root {
            --lime: #b8ed43;
            --card: #171916;
            --line: #292d25;
            --muted: #8b9283;
            --soft: #1d201b;
        }

        .m-layout {
            display: flex;
            min-height: 100vh;
        }

        /* SIDEBAR */
        .m-sidebar {
            width: 245px;
            min-width: 245px;
            background: var(--card);
            border-right: 1px solid var(--line);
            padding: 30px 20px;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .m-brand {
            font-size: 27px;
            font-weight: 800;
            letter-spacing: 1px;
        }

        .m-brand span {
            color: var(--lime);
        }

        .m-brand-sub {
            font-size: 9px;
            color: #858b7e;
            letter-spacing: 2px;
            margin-top: 4px;
        }

        .m-menu-title {
            font-size: 10px;
            color: #747b6d;
            font-weight: 700;
            letter-spacing: 1.5px;
            margin: 48px 0 15px 10px;
        }

        .m-menu a {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 14px 13px;
            margin-bottom: 7px;
            border-radius: 9px;
            color: #aeb4a7;
            font-size: 12.5px;
            transition: .2s;
        }

        .m-menu a i {
            width: 17px;
            text-align: center;
        }

        .m-menu a:hover,
        .m-menu a.active {
            background: var(--lime);
            color: #171916;
            font-weight: 700;
        }

        .m-menu a.admin-link {
            border: 1px dashed #4a5240;
        }

        .m-promo {
            margin-top: auto;
            height: 170px;
            border-radius: 12px;
            overflow: hidden;
            display: flex;
            align-items: flex-end;
            padding: 15px;
            background:
                linear-gradient(to top, #11140eea, transparent),
                url('{{ asset('images/sidebar-tennis.png') }}') center/cover;
        }

        .m-promo h4 {
            font-size: 14px;
            line-height: 1.4;
            letter-spacing: .5px;
        }

        .m-promo span {
            color: var(--lime);
        }

        .m-bottom {
            margin-top: 18px;
            border-top: 1px solid #30342c;
            padding-top: 12px;
        }

        .m-logout {
            width: 100%;
            background: transparent;
            border: none;
            color: #aeb4a7;
            font-family: inherit;
            text-align: left;
            padding: 12px;
            cursor: pointer;
            font-size: 12.5px;
        }

        .m-logout i {
            margin-right: 12px;
        }

        .m-logout:hover {
            color: var(--lime);
        }

        /* MAIN */
        .m-main {
            flex: 1;
            min-width: 0;
            padding: 30px 38px 60px;
        }

        .m-topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
            margin-bottom: 26px;
        }

        .m-title {
            font-size: 22px;
            font-weight: 800;
        }

        .m-subtitle {
            color: #888f81;
            font-size: 12px;
            margin-top: 5px;
        }

        .m-chip {
            display: flex;
            align-items: center;
            gap: 12px;
            background: #1a1d18;
            border: 1px solid #30352b;
            border-radius: 12px;
            padding: 8px 14px 8px 9px;
            transition: .2s;
        }

        .m-chip:hover {
            border-color: var(--lime);
        }

        .m-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: var(--lime);
            color: #171916;
            display: flex;
            justify-content: center;
            align-items: center;
            font-weight: 800;
            overflow: hidden;
            flex: 0 0 38px;
        }

        .m-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .m-chip b {
            font-size: 12.5px;
            display: block;
        }

        .m-chip small {
            font-size: 10.5px;
            color: var(--muted);
        }

        /* KOMPONEN UMUM */
        .m-card {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 16px;
        }

        .m-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 18px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 13px;
            border: 1px solid var(--line);
            background: var(--soft);
            color: #fff;
            cursor: pointer;
            font-family: inherit;
            transition: .2s;
        }

        .m-btn:hover {
            border-color: #4a5240;
        }

        .m-btn.lime {
            background: var(--lime);
            border-color: var(--lime);
            color: #171916;
        }

        .m-btn.lime:hover {
            filter: brightness(1.05);
        }

        .m-alert {
            padding: 13px 16px;
            border-radius: 12px;
            margin-bottom: 18px;
            font-weight: 600;
            font-size: 13.5px;
        }

        .m-alert.ok {
            background: #1f2a12;
            border: 1px solid #3f5a1b;
            color: #c9f27a;
        }

        .m-alert.err {
            background: #2a1416;
            border: 1px solid #5a2a2e;
            color: #ffb4b4;
        }

        /* LAYAR SEDANG (tablet) */
        @media (max-width: 1050px) {
            .m-sidebar {
                width: 210px;
                min-width: 210px;
            }

            .m-main {
                padding: 25px 22px 50px;
            }
        }

        /* LAYAR KECIL (HP / tablet / laptop kecil): sidebar jadi bar menu di atas yang bisa digeser (sama seperti admin) */
        @media (max-width: 1024px) {
            .m-layout {
                display: block;
            }

            .m-layout .m-sidebar {
                position: sticky;
                top: 0;
                z-index: 50;
                width: 100%;
                min-width: 0;
                min-height: 0;
                padding: 12px;
                display: flex;
                flex-direction: row;
                flex-wrap: nowrap;
                align-items: center;
                justify-content: flex-start;
                gap: 6px;
                overflow-x: auto;
                scrollbar-width: none;
                border-right: none;
                border-bottom: 1px solid var(--line);
                box-shadow: 0 4px 14px rgba(0, 0, 0, .35);
            }

            .m-layout .m-sidebar::-webkit-scrollbar {
                display: none;
            }

            .m-layout .m-sidebar > div:first-child {
                flex: 0 0 auto;
            }

            .m-layout .m-sidebar .m-brand {
                margin-right: 8px;
                font-size: 19px;
                white-space: nowrap;
            }

            .m-layout .m-sidebar .m-brand-sub,
            .m-layout .m-sidebar .m-menu-title,
            .m-layout .m-sidebar .m-promo {
                display: none;
            }

            .m-layout .m-sidebar .m-menu {
                display: flex;
                flex: 0 0 auto;
                flex-wrap: nowrap;
                gap: 6px;
                margin: 0;
            }

            .m-layout .m-sidebar .m-menu a {
                flex: 0 0 auto;
                margin: 0;
                padding: 9px 13px;
                font-size: 12.5px;
                white-space: nowrap;
            }

            .m-layout .m-sidebar .m-bottom {
                flex: 0 0 auto;
                margin: 0;
                padding: 0;
                border-top: none;
            }

            .m-layout .m-sidebar .m-logout {
                width: auto;
                padding: 9px 13px;
                font-size: 12.5px;
                text-align: left;
                white-space: nowrap;
            }

            .m-layout .m-sidebar .m-logout i {
                margin-right: 6px;
            }

            .m-layout .m-main {
                padding: 20px 15px 40px;
            }

            .m-chip small {
                display: none;
            }
        }
    </style>
    @stack('styles')
</head>
<body>
<div class="m-layout">

    <aside class="m-sidebar">
        <div>
            <div class="m-brand">FORM<span>LAB</span></div>
            <div class="m-brand-sub">TENNIS CLUB</div>
        </div>

        <div class="m-menu-title">MENU</div>

        <nav class="m-menu">
            @if ($me->role === 'admin')
                <a href="{{ url('/admin') }}" class="admin-link"><i class="fa-solid fa-gauge"></i> Admin Panel</a>
            @endif
            <a href="{{ url('/member') }}" class="{{ request()->is('member') ? 'active' : '' }}"><i class="fa-solid fa-house"></i> Dashboard</a>
            <a href="{{ route('member.classes') }}" class="{{ request()->is('classes*') ? 'active' : '' }}" data-tour="menu-classes"><i class="fa-solid fa-table-tennis-paddle-ball"></i> Classes</a>
            <a href="{{ route('member.bookings.index') }}" class="{{ request()->is('my-bookings*') ? 'active' : '' }}" data-tour="menu-bookings"><i class="fa-solid fa-calendar-check"></i> My Bookings</a>
            <a href="{{ route('member.challenges') }}" class="{{ request()->is('tantangan*') ? 'active' : '' }}"><i class="fa-solid fa-trophy"></i> Tantangan</a>
            <a href="{{ route('member.guide') }}" class="{{ request()->is('panduan') ? 'active' : '' }}" data-tour="menu-guide"><i class="fa-solid fa-circle-question"></i> Panduan</a>
        </nav>

        <div class="m-promo"><h4>PLAY BETTER.<br><span>TRAIN SMARTER.</span></h4></div>

        <div class="m-bottom">
            <form action="{{ url('/logout') }}" method="POST">
                @csrf
                <button class="m-logout" type="submit"><i class="fa-solid fa-right-from-bracket"></i> Logout</button>
            </form>
        </div>
    </aside>

        <script>
        // Di HP: geser bar menu supaya menu aktif terlihat (dijalankan seketika, tanpa "lompat").
        (function () {
            const bar = document.querySelector('.m-sidebar');
            const active = bar ? bar.querySelector('a.active') : null;

            if (bar && active && active.offsetLeft + active.offsetWidth > bar.clientWidth) {
                bar.scrollLeft = active.offsetLeft - (bar.clientWidth - active.offsetWidth) / 2;
            }
        })();
    </script>

    <main class="m-main mm-enter">
        <header class="m-topbar">
            @php
                // Ikon & label kecil di atas judul, otomatis sesuai halaman.
                [$pageIcon, $pageKicker] = match (true) {
                    request()->is('classes*')     => ['fa-table-tennis-paddle-ball', 'Jadwal Latihan'],
                    request()->is('my-bookings*') => ['fa-calendar-check', 'Riwayat Booking'],
                    request()->is('tantangan*')   => ['fa-trophy', 'Tantangan Progres'],
                    request()->is('panduan')      => ['fa-circle-question', 'Bantuan'],
                    request()->is('profile*')     => ['fa-user', 'Akun Saya'],
                    default                       => ['fa-house', 'Member Area'],
                };
            @endphp

            <div class="pg-head">
                <span class="pg-icon"><i class="fa-solid {{ $pageIcon }}"></i></span>
                <div class="pg-text">
                    <div class="pg-kicker">{{ $pageKicker }}</div>
                    <h1 class="pg-title">@yield('title')</h1>
                    <div class="pg-subtitle">@yield('subtitle')</div>
                </div>
            </div>

            <a href="{{ route('profile.edit') }}" class="m-chip" title="Profil Saya" data-tour="profile">
                <span class="m-avatar">
                    @if ($me->avatarUrl())
                        <img src="{{ $me->avatarUrl() }}" alt="" referrerpolicy="no-referrer">
                    @else
                        {{ $me->initials() }}
                    @endif
                </span>
                <span><b>{{ $me->name }}</b><small>@if ($me->role === 'admin')Administrator@else{{ \App\Support\MemberLevel::info($me->level)['icon'] }} Level {{ \App\Support\MemberLevel::info($me->level)['label'] }}@endif</small></span>
            </a>
        </header>

        @yield('content')
    </main>
</div>

<script src="{{ asset('js/keep-scroll.js') }}" defer></script>
    <script src="{{ asset('js/confirm-dialog.js') }}?v={{ md5_file(public_path('js/confirm-dialog.js')) }}" defer></script>
    <script src="{{ asset('js/member-motion.js') }}?v={{ md5_file(public_path('js/member-motion.js')) }}" defer></script>
@stack('scripts')
</body>
</html>