@extends('layouts.member')

@section('title', 'Tantangan')
@section('subtitle', 'Selesaikan tantangan, tunjukkan ke coach, dapatkan voucher')

@push('styles')
<style>
    .ch-hero {
        margin-bottom: 22px;
        padding: 26px;
        border: 1px solid #2a2f28;
        border-radius: 22px;
        background:
            radial-gradient(circle at 88% 15%, rgba(217, 255, 67, 0.16), transparent 45%),
            linear-gradient(135deg, #141713 0%, #1b2419 100%);
        color: #ffffff;
    }

    .ch-hero small {
        color: #d9ff43;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 2px;
    }

    .ch-hero h2 {
        margin: 8px 0 6px;
        font-size: 24px;
    }

    .ch-hero p {
        max-width: 600px;
        margin: 0;
        color: #b9c2b5;
        line-height: 1.6;
    }

    .ch-steps {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 14px;
    }

    .ch-steps span {
        padding: 6px 12px;
        border: 1px solid #3a4236;
        border-radius: 999px;
        color: #e6ecdf;
        font-size: 12px;
    }

    .ch-flash {
        margin-bottom: 16px;
        padding: 12px 16px;
        border-radius: 12px;
        background: #ecfccb;
        color: #365314;
        font-weight: 600;
    }

    .ch-flash.error {
        background: #fee2e2;
        color: #991b1b;
    }

    .ch-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 16px;
    }

    .ch-card {
        display: flex;
        flex-direction: column;
        gap: 10px;
        padding: 20px;
        border: 1px solid #e3e7e3;
        border-radius: 18px;
        background: #ffffff;
    }

    .ch-card.is-done {
        border-color: #a3e635;
        background: #f7fee7;
    }

    .ch-card,
    .ch-card h3,
    .ch-top span:first-child {
        color: #171717;
    }

    .ch-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        font-size: 12px;
        font-weight: 700;
    }

    .ch-reward {
        padding: 4px 10px;
        border-radius: 999px;
        background: #171717;
        color: #d9ff43;
    }

    .ch-card h3 {
        margin: 0;
        font-size: 17px;
    }

    .ch-card p {
        margin: 0;
        color: #555555;
        font-size: 13px;
        line-height: 1.6;
        white-space: pre-line;
    }

    .ch-status {
        padding: 10px 12px;
        border-radius: 10px;
        font-size: 13px;
        line-height: 1.5;
    }

    .ch-status.pending {
        background: #fef9c3;
        color: #854d0e;
    }

    .ch-status.approved {
        background: #dcfce7;
        color: #166534;
    }

    .ch-status.rejected {
        background: #fee2e2;
        color: #991b1b;
    }

    .ch-copy {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin: 6px 0 2px;
        padding: 8px 12px;
        border: 1px dashed #16a34a;
        border-radius: 10px;
        background: #ffffff;
        color: #14532d;
        font-family: monospace;
        font-size: 15px;
        font-weight: 700;
        letter-spacing: 1px;
        cursor: pointer;
        transition: background 0.15s, transform 0.1s;
    }

    .ch-copy:hover {
        background: #f0fdf4;
    }

    .ch-copy:active {
        transform: scale(0.97);
    }

    .ch-copy i {
        color: #16a34a;
        font-size: 14px;
    }

    .ch-copy.is-copied {
        border-style: solid;
        background: #16a34a;
        color: #ffffff;
    }

    .ch-copy.is-copied i {
        color: #ffffff;
    }

    .ch-form {
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin-top: auto;
        padding-top: 10px;
        border-top: 1px dashed #e3e7e3;
    }

    .ch-form textarea {
        box-sizing: border-box;
        width: 100%;
        min-width: 0;
        padding: 9px 11px;
        border: 1px solid #cccccc;
        border-radius: 10px;
        font: inherit;
        font-size: 13px;
    }

    .ch-form button {
        padding: 11px;
        border: 0;
        border-radius: 999px;
        background: #171717;
        color: #d9ff43;
        font-weight: 700;
        cursor: pointer;
    }

    .ch-empty {
        padding: 30px;
        border: 1px dashed #cccccc;
        border-radius: 18px;
        color: #777777;
        text-align: center;
    }
</style>
@endpush

@section('content')
    <div class="ch-hero">
        <small>TANTANGAN PROGRES</small>
        <h2>🏆 {{ $doneCount }} tantangan selesai</h2>
        <p>Latih skill-nya, lalu tekan "Minta dicek coach" dan tunjukkan di sesi latihan berikutnya. Kalau coach setuju, kamu dapat voucher diskon untuk booking berikutnya.</p>
        <div class="ch-steps">
            <span>1. Pilih tantangan</span>
            <span>2. Minta dicek coach</span>
            <span>3. Tunjukkan saat latihan</span>
            <span>4. Dapat voucher 🎁</span>
        </div>
    </div>

    @if (session('success'))
        <div class="ch-flash">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="ch-flash error">{{ session('error') }}</div>
    @endif

    @if ($errors->any())
        <div class="ch-flash error">{{ $errors->first() }}</div>
    @endif

    @if ($challenges->isEmpty())
        <div class="ch-empty">Belum ada tantangan. Nantikan tantangan pertama dari coach ya!</div>
    @else
        <div class="ch-grid">
            @foreach ($challenges as $challenge)
                @php
                    $sub = $latest->get($challenge->id);
                    $info = $challenge->difficultyInfo();
                @endphp

                <div class="ch-card {{ $sub?->status === 'approved' ? 'is-done' : '' }}">
                    <div class="ch-top">
                        <span>{{ $info['icon'] }} {{ $info['label'] }}</span>
                        <span class="ch-reward">🎁 {{ $challenge->reward_percent }}%</span>
                    </div>

                    <h3>{{ $challenge->title }}</h3>

                    @if ($challenge->description)
                        <p>{{ $challenge->description }}</p>
                    @endif

                    <p><b>Hadiah:</b> {{ $challenge->rewardLabel() }}</p>

                    @if ($sub?->status === 'approved')
                        <div class="ch-status approved">
                        <div class="ch-status approved">
                            ✅ Selesai! Voucher kamu:<br>
                            <button type="button" class="ch-copy" data-code="{{ $sub->promoCode->code ?? '' }}" title="Klik untuk menyalin">
                                <span>{{ $sub->promoCode->code ?? '-' }}</span>
                                <i class="fa-regular fa-copy"></i>
                            </button>
                            @if ($sub->promoCode?->ends_at)
                                <br><small>Berlaku sampai {{ $sub->promoCode->ends_at->locale('id')->translatedFormat('d M Y') }} · klik kode untuk menyalin</small>
                            @endif
                        </div>
                    @elseif ($sub?->status === 'pending')
                        <div class="ch-status pending">⏳ Menunggu dicek coach. Tunjukkan di sesi latihan berikutnya, hasilnya dikirim lewat email.</div>
                    @else
                        @if ($sub?->status === 'rejected')
                            <div class="ch-status rejected">
                                ❌ Belum disetujui: {{ $sub->admin_note }}<br>
                                <small>Latihan lagi, lalu minta dicek ulang.</small>
                            </div>
                        @endif

                        <form action="{{ route('member.challenges.store', $challenge) }}" method="POST" class="ch-form">
                            @csrf

                            <textarea name="note" maxlength="500" rows="2" placeholder="Catatan untuk coach (opsional), contoh: siap dicek di sesi Sabtu"></textarea>

                            <button type="submit">✋ Saya sudah bisa, minta dicek coach</button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
@endsection

@push('scripts')
<script>
    // Klik kode voucher untuk menyalin.
    document.querySelectorAll('.ch-copy').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const code = btn.dataset.code;
            const label = btn.querySelector('span');
            const icon = btn.querySelector('i');

            const done = function () {
                btn.classList.add('is-copied');
                label.textContent = 'Tersalin!';
                icon.className = 'fa-solid fa-check';

                setTimeout(function () {
                    btn.classList.remove('is-copied');
                    label.textContent = code;
                    icon.className = 'fa-regular fa-copy';
                }, 1800);
            };

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(code).then(done);
            } else {
                // Cadangan untuk browser lama / http://localhost tertentu.
                const tmp = document.createElement('textarea');
                tmp.value = code;
                document.body.appendChild(tmp);
                tmp.select();
                document.execCommand('copy');
                tmp.remove();
                done();
            }
        });
    });
</script>
@endpush