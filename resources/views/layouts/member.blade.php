{{-- Kerangka halaman area member (sidebar gelap + topbar), sama gaya dengan Dashboard member. --}}
@php $me = auth()->user(); @endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') | FORMLAB Tennis</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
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

        /* LAYAR KECIL (HP) */
        @media (max-width: 760px) {
            .m-layout {
                display: block;
            }

            .m-sidebar {
                width: 100%;
                min-width: 0;
                min-height: 0;
                padding: 18px 16px;
            }

            .m-menu-title,
            .m-promo,
            .m-brand-sub {
                display: none;
            }

            .m-menu {
                display: flex;
                flex-wrap: wrap;
                gap: 6px;
                margin-top: 14px;
            }

            .m-menu a {
                padding: 9px 11px;
                margin: 0;
                font-size: 11.5px;
            }

            .m-bottom {
                margin-top: 10px;
                padding-top: 6px;
            }

            .m-main {
                padding: 20px 16px 50px;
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
            <a href="{{ route('member.classes') }}" class="{{ request()->is('classes*') ? 'active' : '' }}"><i class="fa-solid fa-table-tennis-paddle-ball"></i> Classes</a>
            <a href="{{ route('member.bookings.index') }}" class="{{ request()->is('my-bookings*') ? 'active' : '' }}"><i class="fa-solid fa-calendar-check"></i> My Bookings</a>
        </nav>

        <div class="m-promo"><h4>PLAY BETTER.<br><span>TRAIN SMARTER.</span></h4></div>

        <div class="m-bottom">
            <form action="{{ url('/logout') }}" method="POST">
                @csrf
                <button class="m-logout" type="submit"><i class="fa-solid fa-right-from-bracket"></i> Logout</button>
            </form>
        </div>
    </aside>

    <main class="m-main">
        <header class="m-topbar">
            <div>
                <div class="m-title">@yield('title')</div>
                <div class="m-subtitle">@yield('subtitle')</div>
            </div>

            <a href="{{ route('profile.edit') }}" class="m-chip" title="Profil Saya">
                <span class="m-avatar">
                    @if ($me->avatarUrl())
                        <img src="{{ $me->avatarUrl() }}" alt="" referrerpolicy="no-referrer">
                    @else
                        {{ $me->initials() }}
                    @endif
                </span>
                <span><b>{{ $me->name }}</b><small>{{ $me->role === 'admin' ? 'Administrator' : 'FORMLAB Member' }}</small></span>
            </a>
        </header>

        @yield('content')
    </main>
</div>

<script src="{{ asset('js/keep-scroll.js') }}" defer></script>
    <script src="{{ asset('js/confirm-dialog.js') }}?v={{ md5_file(public_path('js/confirm-dialog.js')) }}" defer></script>
@stack('scripts')
</body>
</html>