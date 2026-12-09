{{-- Chip profil admin di pojok kanan atas: foto + nama, bisa diklik ke Profil Saya. --}}
@php $me = auth()->user(); @endphp

<a href="{{ route('profile.edit') }}" class="admin-chip" title="Profil Saya">
    <span class="admin-chip-avatar">
        @if ($me->avatarUrl())
            <img src="{{ $me->avatarUrl() }}" alt="" referrerpolicy="no-referrer">
        @else
            {{ $me->initials() }}
        @endif
    </span>

    <span class="admin-chip-text">
        <b>{{ $me->name }}</b>
        <small>Administrator</small>
    </span>
</a>