<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tantangan | FORMLAB Admin</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="any">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ md5_file(public_path('css/admin.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin-community.css') }}?v={{ md5_file(public_path('css/admin-community.css')) }}">
</head>
<body>
<div class="admin-container">
    @include('admin.partials.sidebar')

    <main class="main-content">
        <div class="topbar">
            <h1>Tantangan</h1>
            @include('admin.partials.profile-chip')
        </div>

        <x-admin-hero
            kicker="TANTANGAN PROGRES"
            title="Tantangan & Hadiah"
            text="Buat tantangan latihan. Member menekan &quot;minta dicek&quot;, coach melihat langsung saat latihan, lalu admin menyetujui untuk mengirim voucher pribadi otomatis."
            icon="🏆"
            :chips="['Voucher 1x pakai', 'Berlaku 30 hari', 'Email otomatis']"
        />

        @if (session('success'))
            <div class="notif-flash">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="notif-flash error">{{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="notif-flash error">{{ $errors->first() }}</div>
        @endif

        {{-- 1. Member yang minta dicek --}}
        <div class="cm-card">
            <div class="cm-tabs">
                <a href="?tab=cek" class="{{ $tab === 'cek' ? 'on' : '' }}">Perlu dicek ({{ $pendingCount }})</a>
                <a href="?tab=riwayat" class="{{ $tab === 'riwayat' ? 'on' : '' }}">Riwayat</a>
            </div>

            <div class="cm-scroll">
                <table class="cm-table">
                    <tr>
                        <th>Member</th>
                        <th>Tantangan</th>
                        <th>{{ $tab === 'cek' ? 'Aksi' : 'Hasil' }}</th>
                    </tr>

                    @forelse ($submissions as $sub)
                        <tr>
                            <td>
                                <b>{{ $sub->user->name ?? 'Member dihapus' }}</b><br>
                                <small>{{ $sub->created_at->timezone('Asia/Makassar')->format('d M Y H:i') }}</small>
                            </td>
                            <td>
                                {{ $sub->challenge->title ?? '-' }}<br>
                                <small>{{ $sub->challenge?->rewardLabel() }}</small>
                                @if ($sub->note)
                                    <br><small>💬 {{ $sub->note }}</small>
                                @endif
                            </td>
                            <td>
                                @if ($sub->status === 'pending')
                                    <div class="cm-actions">
                                        <form action="{{ route('admin.challenges.approve', $sub) }}" method="POST"
                                              data-confirm="Setujui tantangan {{ $sub->user->name ?? 'member' }}? Voucher langsung dikirim lewat email.">
                                            @csrf
                                            <button type="submit" class="ok">✓ Setujui</button>
                                        </form>

                                        <form action="{{ route('admin.challenges.reject', $sub) }}" method="POST">
                                            @csrf
                                            <input type="text" name="admin_note" maxlength="500" placeholder="Alasan ditolak" required>
                                            <button type="submit" class="danger">Tolak</button>
                                        </form>
                                    </div>
                                @elseif ($sub->status === 'approved')
                                    <span class="cm-badge green">Disetujui</span>
                                    <span class="cm-code">{{ $sub->promoCode->code ?? '-' }}</span>
                                @else
                                    <span class="cm-badge red">Ditolak</span><br>
                                    <small>{{ $sub->admin_note }}</small>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" style="text-align: center; color: #999999;">
                                {{ $tab === 'cek' ? 'Tidak ada member yang menunggu dicek.' : 'Belum ada riwayat.' }}
                            </td>
                        </tr>
                    @endforelse
                </table>
            </div>

            {{ $submissions->links() }}
        </div>

        {{-- 2. Buat tantangan --}}
        <div class="cm-card">
            <h3>Buat Tantangan Baru</h3>

            <form action="{{ route('admin.challenges.store') }}" method="POST" class="cm-form">
                @csrf

                <label class="cm-half">
                    Judul
                    <input type="text" name="title" value="{{ old('title') }}" maxlength="120" placeholder="Rally 20 pukulan tanpa putus" required>
                </label>

                <label>
                    Tingkat
                    <select name="difficulty">
                        @foreach (\App\Models\Challenge::DIFFICULTIES as $key => $info)
                            <option value="{{ $key }}" @selected(old('difficulty') === $key)>{{ $info['icon'] }} {{ $info['label'] }}</option>
                        @endforeach
                    </select>
                </label>

                <label>
                    Hadiah diskon (%)
                    <input type="number" name="reward_percent" value="{{ old('reward_percent', 10) }}" min="1" max="{{ \App\Models\Challenge::MAX_REWARD_PERCENT }}" required>
                </label>

                <label class="cm-wide">
                    Cara & syarat lolos
                    <textarea name="description" rows="3" maxlength="1000" placeholder="Contoh: Rally dengan coach minimal 20 pukulan tanpa bola jatuh.">{{ old('description') }}</textarea>
                </label>

                <label>
                    Maks. potongan (Rp)
                    <input type="number" name="reward_max" value="{{ old('reward_max', 50000) }}" min="5000" max="{{ \App\Models\Challenge::MAX_REWARD_RUPIAH }}" step="5000" required>
                </label>

                <button type="submit">+ Buat Tantangan</button>
            </form>

            <p class="cm-hint">
                Saran aman: Mudah 5%, Sedang 10%, Sulit 15%, dengan maks. potongan Rp50.000.
                Batas sistem: maks. {{ \App\Models\Challenge::MAX_REWARD_PERCENT }}% dan Rp{{ number_format(\App\Models\Challenge::MAX_REWARD_RUPIAH, 0, ',', '.') }}.
            </p>
        </div>

        {{-- 3. Daftar tantangan --}}
        <div class="cm-card">
            <h3>Daftar Tantangan</h3>

            <div class="cm-scroll">
                <table class="cm-table">
                    <tr>
                        <th>Tantangan</th>
                        <th>Tingkat</th>
                        <th>Hadiah</th>
                        <th>Selesai</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>

                    @forelse ($challenges as $challenge)
                        <tr class="{{ $challenge->is_active ? '' : 'cm-off' }}">
                            <td><b>{{ $challenge->title }}</b></td>
                            <td>{{ $challenge->difficultyInfo()['icon'] }} {{ $challenge->difficultyInfo()['label'] }}</td>
                            <td>{{ $challenge->rewardLabel() }}</td>
                            <td>{{ $challenge->approved_count }} member</td>
                            <td>{{ $challenge->is_active ? 'Aktif' : 'Disembunyikan' }}</td>
                            <td>
                                <div class="cm-actions">
                                    <form action="{{ route('admin.challenges.toggle', $challenge) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit">{{ $challenge->is_active ? 'Sembunyikan' : 'Aktifkan' }}</button>
                                    </form>

                                    <form action="{{ route('admin.challenges.destroy', $challenge) }}" method="POST"
                                          data-confirm="Hapus tantangan {{ $challenge->title }}?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="danger">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; color: #999999;">Belum ada tantangan.</td>
                        </tr>
                    @endforelse
                </table>
            </div>
        </div>
    </main>
</div>
</body>
</html>