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
    <a href="{{ route('admin.waitlists.index') }}" class="{{ request()->is('admin/waitlists*') ? 'active' : '' }}">Daftar Tunggu</a>
    <a href="{{ route('admin.promos.index') }}" class="{{ request()->is('admin/promos*') ? 'active' : '' }}">Promo</a>
    <a href="{{ route('admin.challenges.index') }}" class="{{ request()->is('admin/challenges*') ? 'active' : '' }}">
        Tantangan
        @if($pendingChallenges = \App\Models\ChallengeSubmission::where('status', 'pending')->count())
            <span class="notif-badge">{{ $pendingChallenges }}</span>
        @endif
    </a>
    <a href="{{ route('admin.reports.index') }}" class="{{ request()->is('admin/reports*') ? 'active' : '' }}">Laporan</a>
    <a href="{{ route('admin.notes.index') }}" class="{{ request()->is('admin/notes*') ? 'active' : '' }}">Notes</a>
    <a href="{{ route('admin.maintenance.index') }}" class="{{ request()->is('admin/maintenance*') ? 'active' : '' }}">Maintenance</a>

    <a href="{{ route('profile.edit') }}" class="{{ request()->is('profile*') ? 'active' : '' }}">Profil Saya</a>
    <a href="/">Back to Website</a>
    <script src="{{ asset('js/keep-scroll.js') }}" defer></script>
        <script src="{{ asset('js/confirm-dialog.js') }}?v={{ md5_file(public_path('js/confirm-dialog.js')) }}" defer></script>
        <script>
        // Di HP: geser bar menu supaya menu aktif terlihat (dijalankan seketika, tanpa "lompat").
        (function () {
            const bar = document.querySelector('.sidebar');
            const active = bar ? bar.querySelector('a.active') : null;

            if (bar && active && active.offsetLeft + active.offsetWidth > bar.clientWidth) {
                bar.scrollLeft = active.offsetLeft - (bar.clientWidth - active.offsetWidth) / 2;
            }
        })();
    </script>
    </aside>
