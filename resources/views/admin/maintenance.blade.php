<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maintenance | FORMLAB Admin</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="any">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ md5_file(public_path('css/admin.css')) }}">

    <style>
        .mt-list {
            display: flex;
            flex-direction: column;
            gap: 14px;
            margin-top: 18px;
        }

        .mt-card {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 18px 20px;
            border: 1px solid #cfe9b5;
            border-radius: 14px;
            background: #f3fbe9;
        }

        .mt-card.is-paused {
            border-color: #f3c2c2;
            background: #fdf0f0;
        }

        .mt-info {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            flex: 1 1 320px;
        }

        .mt-dot {
            width: 12px;
            height: 12px;
            margin-top: 5px;
            flex-shrink: 0;
            border-radius: 50%;
            background: #4caf50;
        }

        .mt-card.is-paused .mt-dot {
            background: #e53935;
        }

        .mt-info b {
            display: block;
            font-size: 16px;
        }

        .mt-status {
            display: inline-block;
            margin-left: 6px;
            padding: 2px 9px;
            border-radius: 999px;
            background: #e5f9d0;
            color: #2f6b00;
            font-size: 11px;
            font-weight: 800;
            vertical-align: middle;
        }

        .mt-card.is-paused .mt-status {
            background: #fde2e2;
            color: #a12b2b;
        }

        .mt-info small {
            display: block;
            margin-top: 4px;
            color: #666;
            font-size: 13px;
            line-height: 1.5;
        }

        .mt-info em {
            display: block;
            margin-top: 6px;
            color: #a12b2b;
            font-size: 13px;
        }

        .mt-form {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .mt-form input {
            min-width: 240px;
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 13px;
        }

        .mt-form button {
            padding: 10px 16px;
            border: none;
            border-radius: 8px;
            background: #c62828;
            color: #fff;
            font-weight: 700;
            cursor: pointer;
        }

        .mt-card.is-paused .mt-form button {
            background: #2e7d32;
        }

        .mt-note {
            margin-top: 22px;
            color: #777;
            font-size: 13px;
            line-height: 1.6;
        }
        .mt-ip {
            margin-top: 22px;
            padding: 18px 20px;
            border-radius: 16px;
            background: #fff;
            border: 1px solid #e5eae5;
        }

        .mt-ip h3 {
            margin: 0 0 4px;
            font-size: 16px;
        }

        .mt-ip > p {
            margin: 0 0 12px;
            color: #68736a;
            font-size: 13px;
            line-height: 1.6;
        }

        .mt-ip-row {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 6px 14px;
            padding: 9px 0;
            border-top: 1px dashed #e5eae5;
            font-size: 14px;
        }

        .mt-ip-row span {
            color: #68736a;
        }

        .mt-ip-row code {
            font-weight: 700;
            word-break: break-all;
        }

        @media (max-width: 768px) {
            .mt-form,
            .mt-form input,
            .mt-form button {
                width: 100%;
                min-width: 0;
            }
        }
    </style>
</head>
<body>
<div class="admin-container">

    @include('admin.partials.sidebar')

    <main class="main-content">
        <div class="topbar">
            <h1>Maintenance</h1>
            @include('admin.partials.profile-chip')
        </div>

        <x-admin-hero
            kicker="MAINTENANCE"
            title="Saklar Fitur Website"
            text="Nonaktifkan sementara fitur yang sedang diperbaiki. Admin tidak pernah ikut terkunci."
            icon="🛠️"
        />

        @if (session('success'))
            <div class="notif-flash">{{ session('success') }}</div>
        @endif

        <div class="mt-list">
            @foreach ($features as $feature)
                <div class="mt-card {{ $feature['paused'] ? 'is-paused' : '' }}">
                    <div class="mt-info">
                        <span class="mt-dot"></span>
                        <div>
                            <b>
                                {{ $feature['label'] }}
                                <span class="mt-status">{{ $feature['paused'] ? 'NONAKTIF' : 'AKTIF' }}</span>
                            </b>
                            <small>{{ $feature['info'] }}</small>

                            @if ($feature['paused'])
                                <em>Pesan ke member: "{{ $feature['message'] }}"</em>
                            @endif
                        </div>
                    </div>

                    <form
                        action="{{ route('admin.maintenance.toggle', $feature['key']) }}"
                        method="POST"
                        class="mt-form"
                        data-confirm="{{ $feature['paused']
                            ? 'Aktifkan kembali ' . $feature['label'] . '?'
                            : 'Nonaktifkan ' . $feature['label'] . '? Member akan melihat pesan maintenance.' }}"
                    >
                        @csrf
                        <input type="hidden" name="paused" value="{{ $feature['paused'] ? '0' : '1' }}">

                        @unless ($feature['paused'])
                            <input
                                type="text"
                                name="message"
                                maxlength="200"
                                placeholder="Pesan untuk member (opsional)"
                            >
                        @endunless

                        <button type="submit">
                            {{ $feature['paused'] ? 'Aktifkan' : 'Nonaktifkan' }}
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
        
        {{-- Cek alamat internet (IP) yang terbaca oleh website. Dipakai untuk batas percobaan login / register. --}}
        <div class="mt-ip">
            <h3>🌐 Cek IP pengunjung</h3>
            <p>
                Buka <b>whatismyip.com</b> di perangkat yang sama, lalu bandingkan dengan baris pertama.
                Kalau <b>sama</b>, batas percobaan login / register sudah bekerja per orang.
                Kalau <b>berbeda</b>, kirim screenshot kotak ini (aman, tidak berisi password).
            </p>
            <div class="mt-ip-row"><span>IP yang terbaca website</span><code>{{ request()->ip() }}</code></div>
            <div class="mt-ip-row"><span>IP asli dari Cloudflare</span><code>{{ request()->header('CF-Connecting-IP') ?: '-' }}</code></div>
            <div class="mt-ip-row"><span>Alamat langsung (REMOTE_ADDR)</span><code>{{ request()->server('REMOTE_ADDR') ?: '-' }}</code></div>
        </div>

        <p class="mt-note">
            Webhook Midtrans selalu tetap berjalan, jadi pembayaran yang sudah terlanjur masuk tetap tercatat.<br>
            Untuk perbaikan besar oleh pemrogram (seluruh website termasuk admin), gunakan perintah
            <code>php artisan down</code> dan <code>php artisan up</code>.
        </p>
    </main>

</div>
</body>
</html>
