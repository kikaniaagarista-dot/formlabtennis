<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | FORMLAB</title>

    <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="any">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ md5_file(public_path('css/admin.css')) }}">
</head>
<body>

<div class="admin-container">

    @include('admin.partials.sidebar')


    <main class="main-content">

        <div class="topbar">
            <h1>Dashboard</h1>
            <div class="admin-profile">
                Administrator
            </div>
        </div>

        <x-admin-hero
            kicker="DASHBOARD"
            :title="'Welcome Back, ' . \Illuminate\Support\Str::of(auth()->user()->name)->before(' ') . '!'"
            text="Here's what's happening with FORMLAB today."
            icon="🎾"
            :chips="[now('Asia/Makassar')->locale('id')->translatedFormat('l, d F Y')]"
        />

        <div class="stats-grid">

            <div class="stat-card">
                <p>Total Members</p>
                <h2>{{ $totalMembers }}</h2>
            </div>

            <div class="stat-card">
                <p>Total Bookings</p>
                <h2>{{ $totalBookings }}</h2>
            </div>

            <div class="stat-card">
                <p>Active Classes</p>
                <h2>{{ $activeClasses }}</h2>
            </div>

            <div class="stat-card">
                <p>Total Revenue</p>
                <h2>Rp {{ number_format($totalRevenue, 0, ',', '.') }}</h2>
            </div>
            <div class="stat-card">
                <p>Pending Payment</p>
                <h2>Rp {{ number_format($pendingPayment, 0, ',', '.') }}</h2>
            </div>
        </div>
        
        {{-- NOTIFIKASI TERBARU --}}
        <div class="notif-panel">
            <div class="notif-header">
                <h3>
                    Latest Notifications
                    @if($unread = auth()->user()->unreadNotifications()->count())
                        <span class="notif-badge">{{ $unread }} new</span>
                    @endif
                </h3>
                <a href="/admin/notifications" class="notif-link">View all</a>
            </div>

            @include('admin.partials.notification-list', [
                'items' => auth()->user()->notifications()->take(5)->get(),
            ])
        </div>

    </main>

</div>

</body>
</html>