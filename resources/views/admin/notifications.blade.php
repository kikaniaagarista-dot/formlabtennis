<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications | FORMLAB Admin</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
<div class="admin-container">

    <aside class="sidebar">
        <h2>FORMLAB</h2>
        <p>ADMIN PANEL</p>

        <a href="/admin">Dashboard</a>
        <a href="/admin/notifications" class="active">Notifications</a>
        <a href="/admin/bookings">Bookings</a>
        <a href="/admin/members">Members</a>
        <a href="/admin/classes">Classes</a>
        <a href="/admin/coaches">Coaches</a>

        <a href="{{ route('admin.locations.index') }}">Locations</a>
        <a href="{{ route('admin.schedules.index') }}">Schedules</a>

        <a href="/admin/payments">Payments</a>
        <a href="/admin/settings">Settings</a>
        <a href="{{ route('admin.notes.index') }}">Notes</a>

        <a href="/">Back to Website</a>
    </aside>

    <main class="main-content">
        <div class="topbar">
            <h1>Notifications</h1>
            <div class="admin-profile">Administrator</div>
        </div>

        <div class="notif-header">
            <div>
                <h2>All Notifications</h2>
                <p>New bookings, payments, and expired bookings appear here automatically.</p>
            </div>

            @if(auth()->user()->unreadNotifications()->exists())
                <form action="{{ route('admin.notifications.read-all') }}" method="POST">
                    @csrf
                    <button type="submit" class="notif-btn">Mark all as read</button>
                </form>
            @endif
        </div>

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