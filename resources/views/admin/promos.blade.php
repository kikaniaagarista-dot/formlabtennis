<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kode Promo | FORMLAB Admin</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="any">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ md5_file(public_path('css/admin.css')) }}">

    <style>
        .pm-card {
            margin-top: 18px;
            padding: 20px 22px;
            border: 1px solid #e3e7e3;
            border-radius: 14px;
            background: #fff;
        }

        .pm-card h3 {
            margin: 0 0 14px;
            font-size: 16px;
        }

        .pm-form {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
        }

        .pm-form label {
            display: flex;
            flex-direction: column;
            gap: 5px;
            color: #555;
            font-size: 12px;
            font-weight: 700;
        }

        .pm-form input,
        .pm-form select {
            box-sizing: border-box;
            width: 100%;
            min-width: 0;
            padding: 9px 11px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 14px;
        }

        .pm-form .pm-check input {
            width: auto;
        }

        .pm-form .pm-check {
            flex-direction: row;
            align-items: center;
            align-self: end;
            gap: 8px;
            padding-bottom: 10px;
        }

        .pm-form button {
            align-self: end;
            padding: 10px 16px;
            border: none;
            border-radius: 8px;
            background: #2e7d32;
            color: #fff;
            font-weight: 700;
            cursor: pointer;
        }

        /* Tabel bisa digeser ke samping di layar kecil, halaman tidak ikut melebar */
        .pm-scroll {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .pm-table {
            width: 100%;
            min-width: 720px;
            border-collapse: collapse;
            font-size: 14px;
        }

        .pm-table th,
        .pm-table td {
            padding: 10px 8px;
            border-bottom: 1px solid #eee;
            text-align: left;
            vertical-align: middle;
        }

        .pm-table th {
            color: #777;
            font-size: 12px;
            text-transform: uppercase;
        }

        .pm-code {
            padding: 4px 10px;
            border-radius: 6px;
            background: #101510;
            color: #d9ff43;
            font-family: monospace;
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 1px;
        }

        .pm-actions {
            display: flex;
            gap: 6px;
        }

        .pm-actions button {
            padding: 6px 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            background: #fff;
            font-size: 12px;
            cursor: pointer;
        }

        .pm-actions .danger {
            border-color: #e57373;
            color: #c62828;
        }

        tr.pm-off td {
            opacity: 0.5;
        }

        @media (max-width: 900px) {
            .pm-form {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
    </style>
</head>
<body>
<div class="admin-container">

    @include('admin.partials.sidebar')

    <main class="main-content">
        <div class="topbar">
            <h1>Kode Promo</h1>
            @include('admin.partials.profile-chip')
        </div>

        <x-admin-hero
            kicker="PROMO"
            title="Promo & Diskon"
            text="Buat kode yang bisa dimasukkan member saat booking. Kuota dihitung dari booking yang tidak dibatalkan."
            icon="🏷️"
            :chips="['Persen / Rupiah', 'Kuota & masa berlaku', '1x per member']"
        />

        @if (session('success'))
            <div class="notif-flash">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="notif-flash error">{{ $errors->first() }}</div>
        @endif

        <div class="pm-card">
            <h3>Buat Kode Baru</h3>

            <form action="{{ route('admin.promos.store') }}" method="POST" class="pm-form">
                @csrf

                <label>
                    Kode
                    <input type="text" name="code" value="{{ old('code') }}" placeholder="TENIS10" maxlength="30" required>
                </label>

                <label>
                    Jenis
                    <select name="type">
                        <option value="percent" @selected(old('type') === 'percent')>Persen (%)</option>
                        <option value="fixed" @selected(old('type') === 'fixed')>Potongan Rupiah</option>
                    </select>
                </label>

                <label>
                    Nilai
                    <input type="number" name="value" value="{{ old('value') }}" min="1" placeholder="10 atau 50000" required>
                </label>

                <label>
                    Kuota (kosong = bebas)
                    <input type="number" name="max_uses" value="{{ old('max_uses') }}" min="1" placeholder="Contoh: 20">
                </label>

                <label>
                    Mulai berlaku
                    <input type="date" name="starts_at" value="{{ old('starts_at') }}">
                </label>

                <label>
                    Berakhir
                    <input type="date" name="ends_at" value="{{ old('ends_at') }}">
                </label>

                <label class="pm-check">
                    <input type="checkbox" name="one_per_member" value="1" checked>
                    1x per member
                </label>

                <button type="submit">+ Buat Kode</button>
            </form>
        </div>

        <div class="pm-card">
            <h3>Daftar Kode</h3>

            <div class="pm-scroll">
            <table class="pm-table">
                <tr>
                    <th>Kode</th>
                    <th>Diskon</th>
                    <th>Dipakai</th>
                    <th>Berlaku</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>

                @forelse ($promos as $promo)
                    <tr class="{{ $promo->is_active ? '' : 'pm-off' }}">
                        <td><span class="pm-code">{{ $promo->code }}</span></td>
                        <td>
                            {{ $promo->label() }}
                            @if ($promo->one_per_member)
                                <br><small>1x per member</small>
                            @endif
                        </td>
                        <td>{{ $promo->used }}{{ $promo->max_uses ? ' / ' . $promo->max_uses : '' }}</td>
                        <td>
                            {{ $promo->starts_at?->format('d M Y') ?? 'Sekarang' }}
                            – {{ $promo->ends_at?->format('d M Y') ?? 'seterusnya' }}
                        </td>
                        <td>{{ $promo->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                        <td>
                            <div class="pm-actions">
                                <form action="{{ route('admin.promos.toggle', $promo) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit">{{ $promo->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </form>

                                <form
                                    action="{{ route('admin.promos.destroy', $promo) }}"
                                    method="POST"
                                    data-confirm="Hapus kode {{ $promo->code }}? Booking yang sudah memakainya tidak berubah."
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="danger">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; color: #999;">Belum ada kode promo.</td>
                    </tr>
                @endforelse
            </table>
            </div>
        </div>
    </main>

</div>
</body>
</html>