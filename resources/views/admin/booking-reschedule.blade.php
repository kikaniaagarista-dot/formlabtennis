<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reschedule Booking #{{ $booking->id }} | FORMLAB Admin</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="any">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ md5_file(public_path('css/admin.css')) }}">

    <style>
        .rs-info {
            display: flex;
            flex-wrap: wrap;
            gap: 10px 28px;
            margin: 16px 0 22px;
            padding: 16px 20px;
            border: 1px solid #e3e7e3;
            border-radius: 12px;
            background: #f7f9f7;
            font-size: 14px;
        }

        .rs-info span {
            color: #777;
        }

        .rs-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .rs-row {
            display: grid;
            grid-template-columns: 40px 1fr 1.3fr;
            align-items: center;
            gap: 14px;
            padding: 14px 18px;
            border: 1px solid #e3e7e3;
            border-radius: 12px;
            background: #fff;
        }

        .rs-row.is-past {
            opacity: 0.55;
        }

        .rs-no {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #101510;
            color: #d9ff43;
            font-weight: 800;
            line-height: 32px;
            text-align: center;
        }

        .rs-current b {
            display: block;
            font-size: 14px;
        }

        .rs-current small {
            color: #777;
            font-size: 12px;
        }

        .rs-row select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 13px;
        }

        .rs-note {
            color: #999;
            font-size: 13px;
        }

        .rs-actions {
            display: flex;
            gap: 10px;
            margin-top: 22px;
        }

        .rs-actions button {
            padding: 12px 22px;
            border: none;
            border-radius: 8px;
            background: #2e7d32;
            color: #fff;
            font-weight: 700;
            cursor: pointer;
        }

        .rs-actions a {
            padding: 12px 22px;
            border: 1px solid #ccc;
            border-radius: 8px;
            color: #333;
            text-decoration: none;
        }

        @media (max-width: 768px) {
            .rs-row {
                grid-template-columns: 32px 1fr;
            }

            .rs-row select,
            .rs-row .rs-note {
                grid-column: 1 / -1;
            }
        }
    </style>
</head>
<body>
<div class="admin-container">

    @include('admin.partials.sidebar')

    <main class="main-content">
        <div class="topbar">
            <h1>Reschedule Booking</h1>
            @include('admin.partials.profile-chip')
        </div>

        <h2>Booking #{{ $booking->id }}</h2>
        <p>Pilih jadwal pengganti untuk sesi yang ingin dipindah. Sesi yang tidak diubah biarkan "Tetap di jadwal ini".</p>

        @if ($errors->any())
            <div class="notif-flash error">{{ $errors->first() }}</div>
        @endif

        <div class="rs-info">
            <div><span>Member:</span> <b>{{ $booking->user?->name ?? '-' }}</b></div>
            <div><span>Kelas:</span> <b>{{ $booking->class_name }}</b></div>
            <div><span>Peserta:</span> <b>{{ $booking->participants }} orang</b></div>
            <div><span>Pembayaran:</span> <b>{{ $booking->payment_status === 'paid' ? 'Lunas' : 'Belum lunas' }}</b></div>
        </div>

        <form
            action="{{ route('admin.bookings.reschedule.update', $booking->id) }}"
            method="POST"
            data-confirm="Pindahkan jadwal ini? Member akan menerima email pemberitahuan."
        >
            @csrf
            @method('PUT')

            <div class="rs-list">
                @foreach ($sessions as $item)
                    @php $s = $item['session']; @endphp

                    <div class="rs-row {{ $item['isPast'] ? 'is-past' : '' }}">
                        <div class="rs-no">{{ $loop->iteration }}</div>

                        <div class="rs-current">
                            <b>{{ $s->schedule_date->locale('id')->translatedFormat('l, d M Y') }}</b>
                            <small>
                                {{ substr((string) $s->start_time, 0, 5) }}–{{ substr((string) $s->end_time, 0, 5) }} WITA
                                · {{ $s->location->name ?? '-' }}
                            </small>
                        </div>

                        @if ($item['isPast'])
                            <div class="rs-note">Sudah lewat, tidak bisa dipindah.</div>
                        @elseif ($item['options']->isEmpty())
                            <div class="rs-note">Belum ada jadwal lain yang slotnya cukup.</div>
                        @else
                            <select name="moves[{{ $s->id }}]">
                                <option value="">Tetap di jadwal ini</option>
                                @foreach ($item['options'] as $option)
                                    @php $o = $option['schedule']; @endphp
                                    <option value="{{ $o->id }}">
                                        → {{ $o->schedule_date->locale('id')->translatedFormat('D, d M Y') }}
                                        · {{ substr((string) $o->start_time, 0, 5) }}
                                        · {{ $o->location->name ?? '-' }}
                                        (sisa {{ $option['left'] }} slot)
                                    </option>
                                @endforeach
                            </select>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="rs-actions">
                <button type="submit">Simpan Perubahan</button>
                <a href="/admin/bookings">Batal</a>
            </div>
        </form>
    </main>

</div>
</body>
</html>