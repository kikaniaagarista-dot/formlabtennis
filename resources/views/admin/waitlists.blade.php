<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Tunggu | FORMLAB Admin</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="any">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ md5_file(public_path('css/admin.css')) }}">

    <style>
                .wl-hero {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            margin-top: 8px;
            padding: 26px 28px;
            overflow: hidden;
            border-radius: 20px;
            background:
                radial-gradient(circle at 85% 20%, rgba(217, 255, 67, 0.18), transparent 45%),
                linear-gradient(135deg, #101510 0%, #1c2a1c 100%);
            color: #fff;
        }

        .wl-hero::before {
            content: "";
            position: absolute;
            top: 22px;
            bottom: 22px;
            left: 0;
            width: 5px;
            border-radius: 0 6px 6px 0;
            background: #d9ff43;
        }

        .wl-hero-text small {
            color: #d9ff43;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 2px;
        }

        .wl-hero-text h2 {
            margin: 6px 0 6px;
            color: #fff;
            font-size: 24px;
        }

        .wl-hero-text p {
            margin: 0;
            color: #b9c2b9;
            font-size: 14px;
            line-height: 1.6;
        }

        .wl-rules {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 14px;
        }

        .wl-rules span {
            padding: 6px 12px;
            border: 1px solid rgba(217, 255, 67, 0.35);
            border-radius: 999px;
            background: rgba(217, 255, 67, 0.08);
            color: #e9ffb0;
            font-size: 12px;
            font-weight: 700;
        }

        .wl-hero-icon {
            display: grid;
            place-items: center;
            width: 72px;
            height: 72px;
            flex-shrink: 0;
            border-radius: 20px;
            background: #d9ff43;
            font-size: 34px;
            box-shadow: 0 10px 30px rgba(217, 255, 67, 0.25);
        }

        /* ---------- Ringkasan atas ---------- */
        .wl-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 14px;
            margin: 20px 0 6px;
        }

        .wl-stat {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 16px 18px;
            border: 1px solid #e3e7e3;
            border-radius: 16px;
            background: #fff;
        }

        .wl-stat-icon {
            display: grid;
            place-items: center;
            width: 44px;
            height: 44px;
            flex-shrink: 0;
            border-radius: 12px;
            background: #101510;
            font-size: 20px;
        }

        .wl-stat small {
            display: block;
            color: #777;
            font-size: 12px;
            font-weight: 600;
        }

        .wl-stat b {
            display: block;
            margin-top: 2px;
            color: #111;
            font-size: 24px;
            line-height: 1.1;
        }

        /* ---------- Kartu per jadwal ---------- */
        .wl-card {
            margin-top: 18px;
            overflow: hidden;
            border: 1px solid #e3e7e3;
            border-radius: 18px;
            background: #fff;
            box-shadow: 0 6px 20px rgba(16, 21, 16, 0.05);
        }

        .wl-card-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 16px;
            padding: 18px 20px;
            border-bottom: 1px solid #eef1ee;
        }

        .wl-date {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            width: 62px;
            height: 66px;
            flex-shrink: 0;
            border-radius: 14px;
            background: #101510;
            color: #fff;
        }

        .wl-date small {
            color: #d9ff43;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .wl-date b {
            font-size: 24px;
            line-height: 1.1;
        }

        .wl-title {
            flex: 1 1 260px;
            min-width: 0;
        }

        .wl-title h3 {
            margin: 0;
            color: #111;
            font-size: 17px;
        }

        .wl-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 8px;
        }

        .wl-chip {
            padding: 4px 10px;
            border-radius: 999px;
            background: #f1f4f1;
            color: #444;
            font-size: 12px;
            font-weight: 600;
        }

        .wl-chip.warn {
            background: #fdecec;
            color: #b42323;
        }

        .wl-capacity {
            flex: 0 0 210px;
        }

        .wl-capacity-top {
            display: flex;
            justify-content: space-between;
            color: #555;
            font-size: 12px;
            font-weight: 600;
        }

        .wl-capacity-top b {
            color: #111;
        }

        .wl-bar {
            height: 8px;
            margin-top: 6px;
            overflow: hidden;
            border-radius: 999px;
            background: #eef1ee;
        }

        .wl-bar span {
            display: block;
            height: 100%;
            border-radius: 999px;
            background: linear-gradient(90deg, #b8ed43, #2e7d32);
        }

        .wl-capacity small {
            display: block;
            margin-top: 6px;
            color: #888;
            font-size: 12px;
        }

        /* ---------- Baris antrean ---------- */
        .wl-row {
            display: grid;
            grid-template-columns: 34px 1.6fr 0.6fr 0.9fr 1fr auto;
            align-items: center;
            gap: 12px;
            padding: 12px 20px;
            border-bottom: 1px solid #f1f4f1;
            font-size: 14px;
        }

        .wl-row:last-child {
            border-bottom: none;
        }

        .wl-row.head {
            padding-top: 10px;
            padding-bottom: 10px;
            background: #fafbfa;
            color: #888;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .wl-row.is-turn {
            background: #f7fdec;
        }

        .wl-no {
            display: grid;
            place-items: center;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: #f1f4f1;
            color: #555;
            font-size: 12px;
            font-weight: 800;
        }

        .wl-row.is-turn .wl-no {
            background: #d9ff43;
            color: #111;
        }

        .wl-member {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .wl-avatar {
            display: grid;
            place-items: center;
            width: 36px;
            height: 36px;
            flex-shrink: 0;
            border-radius: 50%;
            background: #101510;
            color: #d9ff43;
            font-size: 13px;
            font-weight: 800;
        }

        .wl-member div {
            min-width: 0;
        }

        .wl-member b {
            display: block;
            overflow: hidden;
            color: #111;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .wl-member small {
            display: block;
            overflow: hidden;
            color: #888;
            font-size: 12px;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .wl-muted {
            color: #666;
        }

        .wl-badge {
            display: inline-block;
            padding: 5px 11px;
            border-radius: 999px;
            background: #fff4d6;
            color: #8a5a00;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .wl-badge.turn {
            background: #d9ff43;
            color: #111;
        }

        .wl-badge.closed {
            background: #fdecec;
            color: #b42323;
        }

        .wl-remove {
            padding: 7px 12px;
            border: 1px solid #f0c4c4;
            border-radius: 8px;
            background: #fff;
            color: #c62828;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.15s ease;
        }

        .wl-remove:hover {
            border-color: #c62828;
            background: #fdecec;
        }

        .wl-empty {
            margin-top: 20px;
            padding: 40px 20px;
            border: 1px dashed #cfd6cf;
            border-radius: 18px;
            background: #fff;
            color: #888;
            text-align: center;
        }

        .wl-empty b {
            display: block;
            margin-bottom: 4px;
            color: #333;
            font-size: 16px;
        }

        /* ---------- HP ---------- */
        @media (max-width: 768px) {
            .wl-stats {
                gap: 8px;
            }

            .wl-stat {
                padding: 12px;
            }

            .wl-stat-icon {
                display: none;
            }

            .wl-stat b {
                font-size: 20px;
            }

            .wl-row form {
                grid-column: 2 / -1;
            }

            .wl-capacity {
                flex: 1 1 100%;
            }

            .wl-row.head {
                display: none;
            }

            .wl-row {
                grid-template-columns: 34px 1fr auto;
                row-gap: 6px;
            }

            .wl-row .wl-hide-sm {
                display: none;
            }
                        .wl-hero {
                padding: 22px 20px;
            }

            .wl-hero-icon {
                display: none;
            }

            .wl-hero-text h2 {
                font-size: 20px;
            }
        }
    </style>
</head>
<body>
<div class="admin-container">

    @include('admin.partials.sidebar')

    <main class="main-content">
        <div class="topbar">
            <h1>Daftar Tunggu</h1>
            @include('admin.partials.profile-chip')
        </div>

         <x-admin-hero
            kicker="DAFTAR TUNGGU"
            title="Antrean Jadwal Penuh"
            text="Member terdepan otomatis dapat giliran saat ada slot kosong di jadwal yang penuh."
            icon="🔔"
            :chips="['⏳ Giliran ' . \App\Models\Waitlist::HOLD_MINUTES . ' menit', '📅 Ditutup H-1', '✉️ Kabar via email']"
        />

            <span class="wl-hero-icon">🔔</span>
        </div>

        @if (session('success'))
            <div class="notif-flash">{{ session('success') }}</div>
        @endif

        <div class="wl-stats">
            <div class="wl-stat">
                <span class="wl-stat-icon">🔔</span>
                <div>
                    <small>Total menunggu</small>
                    <b>{{ $stats['waiting'] }}</b>
                </div>
            </div>
            <div class="wl-stat">
                <span class="wl-stat-icon">⏳</span>
                <div>
                    <small>Sedang dapat giliran</small>
                    <b>{{ $stats['offered'] }}</b>
                </div>
            </div>
            <div class="wl-stat">
                <span class="wl-stat-icon">📅</span>
                <div>
                    <small>Jadwal dengan antrean</small>
                    <b>{{ $stats['schedules'] }}</b>
                </div>
            </div>
        </div>

        @forelse ($groups as $group)
            @php
                $s = $group['schedule'];
                $pct = $s->capacity > 0 ? min(100, round($group['booked'] / $s->capacity * 100)) : 0;
            @endphp

            <div class="wl-card">
                <div class="wl-card-head">
                    <div class="wl-date">
                        <small>{{ $s->schedule_date->locale('id')->translatedFormat('M') }}</small>
                        <b>{{ $s->schedule_date->format('d') }}</b>
                    </div>

                    <div class="wl-title">
                        <h3>{{ $s->tennisClass->name ?? '-' }}</h3>
                        <div class="wl-chips">
                            <span class="wl-chip">{{ $s->schedule_date->locale('id')->translatedFormat('l') }}</span>
                            <span class="wl-chip">⏰ {{ substr($s->start_time, 0, 5) }}–{{ substr($s->end_time, 0, 5) }} WITA</span>
                            <span class="wl-chip">📍 {{ $s->location->name ?? '-' }}</span>
                            @if ($group['closed'])
                                <span class="wl-chip warn">Sudah lewat H-1 · ditutup</span>
                            @endif
                        </div>
                    </div>

                    <div class="wl-capacity">
                        <div class="wl-capacity-top">
                            <span>Terisi <b>{{ $group['booked'] }}/{{ $s->capacity }}</b></span>
                            <span><b>{{ $group['entries']->count() }}</b> menunggu</span>
                        </div>
                        <div class="wl-bar"><span style="width: {{ $pct }}%;"></span></div>
                        <small>Ditutup {{ $group['closesAt']->locale('id')->translatedFormat('d M, H:i') }} WITA</small>
                    </div>
                </div>

                <div class="wl-row head">
                    <span>#</span>
                    <span>Member</span>
                    <span class="wl-hide-sm">Peserta</span>
                    <span class="wl-hide-sm">Daftar</span>
                    <span>Status</span>
                    <span></span>
                </div>

                @foreach ($group['entries'] as $entry)
                    <div class="wl-row {{ $entry->isOffered() ? 'is-turn' : '' }}">
                        <span class="wl-no">{{ $loop->iteration }}</span>

                        <div class="wl-member">
                            <span class="wl-avatar">{{ strtoupper(mb_substr($entry->user->name ?? '?', 0, 1)) }}</span>
                            <div>
                                <b>{{ $entry->user->name ?? '-' }}</b>
                                <small>{{ $entry->user->email ?? '' }}</small>
                            </div>
                        </div>

                        <span class="wl-muted wl-hide-sm">{{ $entry->participants }} org</span>

                        <span class="wl-muted wl-hide-sm">
                            {{ $entry->created_at->timezone('Asia/Makassar')->locale('id')->translatedFormat('d M, H:i') }}
                        </span>

                        <span>
                            @if ($group['closed'])
                                <span class="wl-badge closed">Menunggu ditutup</span>
                            @elseif ($entry->isOffered())
                                <span class="wl-badge turn">
                                    ⏳ Giliran s/d {{ $entry->hold_until->timezone('Asia/Makassar')->format('H:i') }}
                                </span>
                            @else
                                <span class="wl-badge">Antrean ke-{{ $entry->position() }}</span>
                            @endif
                        </span>

                        <form
                            action="{{ route('admin.waitlists.destroy', $entry) }}"
                            method="POST"
                            data-confirm="Keluarkan {{ $entry->user->name ?? 'member ini' }} dari daftar tunggu?"
                        >
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="wl-remove">Keluarkan</button>
                        </form>
                    </div>
                @endforeach
            </div>
        @empty
            <div class="wl-empty">
                <b>Belum ada antrean</b>
                Member yang menunggu jadwal penuh akan muncul di sini.
            </div>
        @endforelse
    </main>

</div>
</body>
</html>