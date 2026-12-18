@props(['name', 'steps', 'doneLabel' => 'Mengerti!'])

@php
    $user = auth()->user();
    $seen = in_array($name, $user?->tours_done ?? [], true);

    // Muncul otomatis sekali untuk member; bisa dipaksa dengan ?tour=nama (tombol "Ulangi tur").
    $autostart = $user && (request('tour') === $name || (! $seen && $user->role === 'member'));

    $config = [
        'name'      => $name,
        'steps'     => $steps,
        'autostart' => $autostart,
        'doneLabel' => $doneLabel,
        'saveUrl'   => route('member.tour.done', $name),
        'csrf'      => csrf_token(),
    ];
@endphp

<link rel="stylesheet" href="{{ asset('css/tour.css') }}?v={{ md5_file(public_path('css/tour.css')) }}">
<script type="application/json" id="flTourConfig">@json($config)</script>
<script src="{{ asset('js/tour.js') }}?v={{ md5_file(public_path('js/tour.js')) }}" defer></script>
