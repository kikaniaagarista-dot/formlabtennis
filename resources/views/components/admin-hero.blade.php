{{--
    Banner judul halaman admin (gaya FORMLAB).
    Contoh:
    <x-admin-hero kicker="BOOKINGS" title="All Bookings" text="..." icon="📋" :chips="['Aktif di atas']" />
    Isi di antara tag (slot) tampil sebagai tombol aksi di banner.
--}}
@props([
    'kicker' => 'ADMIN PANEL',
    'title',
    'text'   => null,
    'icon'   => '🎾',
    'chips'  => [],
])

<div class="page-hero">
    <div class="page-hero-text">
        <small>{{ $kicker }}</small>
        <h2>{{ $title }}</h2>

        @if ($text)
            <p>{{ $text }}</p>
        @endif

        @if (! empty($chips))
            <div class="page-hero-chips">
                @foreach ($chips as $chip)
                    <span>{{ $chip }}</span>
                @endforeach
            </div>
        @endif

        @if (trim($slot) !== '')
            <div class="page-hero-actions">{{ $slot }}</div>
        @endif
    </div>

    <span class="page-hero-icon">{{ $icon }}</span>
</div>