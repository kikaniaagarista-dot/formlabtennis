<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications | FORMLAB Admin</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="any">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ md5_file(public_path('css/admin.css')) }}">
</head>
<body>
<div class="admin-container">

    @include('admin.partials.sidebar')

    <main class="main-content">
        <div class="topbar">
            <h1>Notifications</h1>
            @include('admin.partials.profile-chip')
        </div>

        <x-admin-hero
            kicker="NOTIFICATIONS"
            title="All Notifications"
            text="New bookings, payments, and expired bookings appear here automatically."
            icon="🔔"
            :chips="['Dihapus otomatis setelah 3 hari']"
        >
            @if(auth()->user()->unreadNotifications()->exists())
                <form action="{{ route('admin.notifications.read-all') }}" method="POST">
                    @csrf
                    <button type="submit">Mark all as read</button>
                </form>
            @endif
        </x-admin-hero>

        @if(session('success'))
            <p class="notif-flash">{{ session('success') }}</p>
        @endif

        @include('admin.partials.notification-list', ['items' => $notifications])

        <div class="booking-pagination">
            <div>Page {{ $notifications->currentPage() }} of {{ $notifications->lastPage() }}</div>
            <div>{{ $notifications->links('pagination::simple-tailwind') }}</div>
        </div>
    </main>

</div>
</body>
</html>