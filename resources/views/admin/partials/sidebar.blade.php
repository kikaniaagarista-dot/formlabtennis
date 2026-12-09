{{-- Muat ulang admin.css versi terbaru (anti cache) --}}
<link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ md5_file(public_path('css/admin.css')) }}">
{{-- Sidebar admin. Dipakai di semua halaman admin lewat @include('admin.partials.sidebar') --}}
<aside class="sidebar">
    <h2>FORMLAB</h2>
    <p>ADMIN PANEL</p>

    <a href="/admin" class="{{ request()->is('admin') ? 'active' : '' }}">Dashboard</a>

    <a href="/admin/notifications" class="{{ request()->is('admin/notifications*') ? 'active' : '' }}">
        Notifications
        @if($unread = auth()->user()->unreadNotifications()->count())
            <span class="notif-badge">{{ $unread }}</span>
        @endif
    </a>

    <a href="/admin/bookings" class="{{ request()->is('admin/bookings*') ? 'active' : '' }}">Bookings</a>
    <a href="/admin/members" class="{{ request()->is('admin/members*') ? 'active' : '' }}">Members</a>

    {{-- Schedules sekarang juga berisi Kelas & Lokasi --}}
    <a href="{{ route('admin.schedules.index') }}"
       class="{{ request()->is('admin/schedules*', 'admin/classes*', 'admin/locations*') ? 'active' : '' }}">
        Schedules
    </a>

    <a href="/admin/payments" class="{{ request()->is('admin/payments*') ? 'active' : '' }}">Payments</a>
    <a href="{{ route('admin.notes.index') }}" class="{{ request()->is('admin/notes*') ? 'active' : '' }}">Notes</a>

    <a href="{{ route('profile.edit') }}" class="{{ request()->is('profile*') ? 'active' : '' }}">Profil Saya</a>
    <a href="/">Back to Website</a>
    <script src="{{ asset('js/keep-scroll.js') }}" defer></script>
        <script src="{{ asset('js/confirm-dialog.js') }}?v={{ md5_file(public_path('js/confirm-dialog.js')) }}" defer></script>
</aside>