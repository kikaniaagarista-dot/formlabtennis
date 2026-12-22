{{-- Daftar notifikasi admin. Variabel: $items (koleksi notifikasi) --}}
@php
    $icons = [
        'new_booking'     => ['🆕', 'notif-blue'],
        'payment_paid'    => ['✅', 'notif-green'],
        'payment_failed'  => ['❌', 'notif-red'],
        'booking_expired' => ['⏰', 'notif-gray'],
        'needs_review'    => ['⚠️', 'notif-red'],
        'below_minimum'   => ['👥', 'notif-orange'],
        'challenge'       => ['🏆', 'notif-blue'],
    ];
@endphp

<div class="notif-list">
    @forelse($items as $notification)
        @php
            [$icon, $color] = $icons[$notification->data['type'] ?? ''] ?? ['🔔', 'notif-gray'];
        @endphp

        <a href="{{ route('admin.notifications.open', $notification->id) }}"
           class="notif-item {{ $color }} {{ $notification->read_at ? '' : 'notif-unread' }}">
            <span class="notif-icon">{{ $icon }}</span>
            <span class="notif-body">
                <strong>{{ $notification->data['title'] ?? 'Notification' }}</strong>
                <span>{{ $notification->data['message'] ?? '' }}</span>
                <small>{{ $notification->created_at->copy()->timezone('Asia/Makassar')->format('d M Y, H:i') }} WITA
                    · {{ $notification->created_at->diffForHumans() }}</small>
            </span>
            @unless($notification->read_at)
                <span class="notif-dot"></span>
            @endunless
        </a>
    @empty
        <p class="notif-empty">No notifications yet.</p>
    @endforelse
</div>