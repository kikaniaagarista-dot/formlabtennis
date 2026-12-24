@extends('layouts.member')

@section('title', 'Book ' . $class->name)
@section('subtitle', 'Pilih paket, jumlah peserta, dan jadwal latihanmu')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/calendar.css') }}?v={{ md5_file(public_path('css/calendar.css')) }}">
<style>
    /* Kalender di dalam kerangka member: pakai lebar & jarak dari kerangka */
    .fl-in-member .fl-wrap {
        max-width: none;
        margin: 0;
        padding: 0 0 140px;
    }

        .fl-promo {
        margin-bottom: 16px;
    }

    .fl-promo-row {
        display: flex;
        gap: 8px;
        max-width: 420px;
    }

    .fl-promo-row .fl-inp {
        text-transform: uppercase;
    }

    .fl-promo-row .fl-btn {
        flex: 0 0 auto;
    }

    .fl-policy {
        margin-top: 14px;
    }

    .fl-vouchers {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
        margin-top: 10px;
        font-size: 12.5px;
    }

    .fl-voucher {
        padding: 6px 11px;
        border: 1px dashed #d9ff43;
        border-radius: 10px;
        background: #1b2014;
        color: #d9ff43;
        font-family: inherit;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
    }

    .fl-policy a {
        color: #d9ff43;
        font-weight: 700;
    }
    
    /* Bar total di bawah tidak menutupi menu samping (laptop) */
    @media (min-width: 769px) {
        .fl-in-member .fl-sumbar {
            left: 210px;
        }
    }

    @media (min-width: 1051px) {
        .fl-in-member .fl-sumbar {
            left: 245px;
        }
    }

    /* Kelas privat: tombol ambil slot & chat admin */
    .fl-sumbar .fl-btn.fl-wa {
        background: #133322;
        border: 1px solid #25d366;
        color: #7ef0a8;
    }

    .fl-sumbar .fl-btn.fl-wa:disabled {
        opacity: 0.45;
    }

    .fl-racket {
        margin-top: 18px;
        padding-top: 16px;
        border-top: 1px dashed #30352b;
    }

    .fl-racket .fl-stepper button:disabled {
        opacity: 0.35;
        cursor: not-allowed;
    }

    .fl-hold-note {
        margin: 10px 0 0;
        color: #c4b5fd;
        font-size: 12.5px;
        line-height: 1.5;
    }
</style>
@endpush

@section('content')
@php
    $packagePrices = $class->packagePrices();
    // Label diskon dibaca otomatis dari TennisClass::PACKAGES (cukup ubah diskon di sana).
    $discountLabel = function (string $key) {
        $discount = \App\Models\TennisClass::PACKAGES[$key]['discount'] ?? 0;

        return $discount > 0 ? '-' . str_replace('.', ',', (string) $discount) . '%' : null;
    };

    $packages = [
        'per_meeting' => ['label' => 'Per meeting', 'sub' => '1 jadwal', 'save' => $discountLabel('per_meeting')],
        'monthly_4'   => ['label' => 'Monthly 4 sesi', 'sub' => '4 jadwal', 'save' => $discountLabel('monthly_4')],
        'monthly_6'   => ['label' => 'Monthly 6 sesi', 'sub' => '6 jadwal', 'save' => $discountLabel('monthly_6')],
    ];
@endphp

<div class="fl fl-dark fl-in-member">
<div class="fl-wrap">

    {{-- ================= BANNER ================= --}}
    <div class="fl-hero" style="background-image:url('{{ asset('images/schedule-court.jpg') }}');min-height:220px">
        <div class="fl-hero-in">
            <div>
                <div class="fl-eyebrow">Booking · {{ $class->name }}</div>
                <h1>Pilih Jadwal Latihan</h1>
                <p>{{ \Illuminate\Support\Str::limit($class->description, 140) }}</p>
                <div class="fl-steps">
                    <div class="fl-step" id="stepPackage"><b>1</b><span>Paket</span></div>
                    <div class="fl-step" id="stepPeople"><b>2</b><span>Peserta</span></div>
                    <div class="fl-step" id="stepSchedule"><b>3</b><span>Jadwal <strong id="stepCount">0/1</strong></span></div>
                    <div class="fl-step"><b>4</b><span>Bayar</span></div>
                </div>
            </div>
            <a href="{{ route('member.classes') }}" class="fl-btn fl-btn-glass">← Kembali</a>
        </div>
    </div>

    @if (\App\Models\SiteSetting::paymentsPaused())
        <div class="fl-alert fl-alert-err">
            {{ \App\Models\SiteSetting::paymentsPausedMessage() }}
        </div>
    @endif

    @if ($errors->any())
        <div class="fl-alert fl-alert-err">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form action="{{ route('member.booking.store', $class->id) }}" method="POST" id="bookingForm">
        @csrf

        {{-- ================= 1. PAKET & 2. PESERTA ================= --}}
        <div class="fl-setup">
                <div class="fl-card" data-tour="package">
                <div class="fl-sec"><span>1 · Pilih paket</span></div>
                <div class="fl-packages">
                    @foreach($packages as $key => $package)
                        <label>
                            <input type="radio" name="payment_method" value="{{ $key }}" required
                                   @checked(old('payment_method', 'per_meeting') === $key)>
                            <span>
                                @if($package['save'])<em>{{ $package['save'] }}</em>@endif
                                <small>{{ $package['label'] }}</small>
                                <b>Rp{{ number_format($packagePrices[$key], 0, ',', '.') }}</b>
                                <small>{{ $package['sub'] }} · per orang</small>
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="fl-card" data-tour="people">
                <div class="fl-sec"><span>2 · Jumlah peserta</span></div>
                <div class="fl-stepper">
                    <button type="button" data-step="-1">−</button>
                    <input class="fl-inp" type="number" name="participants" id="participants"
                           min="1" max="{{ $class->capacity }}" required value="{{ old('participants', 1) }}">
                    <button type="button" data-step="1">＋</button>
                </div>
                <div class="fl-hint">Maksimal {{ $class->capacity }} orang. Jadwal yang slotnya kurang otomatis tidak bisa dipilih.</div>
                
                {{-- Pinjam raket coach --}}
                <div class="fl-racket">
                    <div class="fl-sec"><span>🎾 Pinjam raket coach</span></div>
                    <div class="fl-stepper">
                        <button type="button" data-rstep="-1" aria-label="Kurangi raket">−</button>
                        <input class="fl-inp" type="number" name="rackets" id="rackets"
                               min="0" max="0" value="{{ old('rackets', 0) }}" readonly>
                        <button type="button" data-rstep="1" aria-label="Tambah raket">＋</button>
                    </div>
                    <div class="fl-hint" id="racketHint">Pilih jadwal dulu untuk melihat sisa raket coach.</div>
                </div>

            </div>
        </div>

        {{-- ================= KODE PROMO (opsional) ================= --}}
        <div class="fl-card fl-promo" data-tour="promo">
            <div class="fl-sec"><span>Kode promo (opsional)</span></div>
            <div class="fl-promo-row">
                <input class="fl-inp" type="text" name="promo_code" id="promoInput"
                       value="{{ old('promo_code') }}" placeholder="Contoh: TENIS10" maxlength="30" autocomplete="off">
                <button type="button" class="fl-btn" id="promoBtn">Pakai</button>
            </div>
            <div class="fl-hint" id="promoMsg"></div>

            @php $myVouchers = \App\Support\MemberLevel::activeVouchers(auth()->user()); @endphp
            @if ($myVouchers->isNotEmpty())
                <div class="fl-vouchers">
                    <span>🎁 Voucher kamu:</span>
                    @foreach ($myVouchers as $voucher)
                        <button type="button" class="fl-voucher" data-code="{{ $voucher->code }}">
                            {{ $voucher->code }} · {{ $voucher->value }}%
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- ================= 3. KALENDER ================= --}}
        <div class="fl-sec" style="margin-top:6px"><span>3 · Pilih jadwal di kalender</span></div>

        <div class="fl-legend">
            <span><i style="background:{{ $class->color }}"></i>{{ $class->name }}</span>
            <span><i style="background:#e5484d;border-radius:50%"></i>Ada jadwal</span>
            <span><i style="background:#d9ff43;border-radius:50%"></i>Sudah kamu pilih</span>
        </div>

        @if($calendarData->isEmpty())
            <div class="fl-card fl-empty">Belum ada jadwal yang tersedia untuk kelas ini.</div>
        @else
            <div class="fl-layout" data-tour="calendar">
                <div class="fl-card">
                    <div class="fl-monthbar">
                        <h2 id="monthTitle"></h2>
                        <div class="fl-navs">
                            <button type="button" class="fl-btn" id="prevMonth">◀</button>
                            <button type="button" class="fl-btn" id="nextMonth">▶</button>
                        </div>
                    </div>
                    <div class="fl-dow">
                        <div>SEN</div><div>SEL</div><div>RAB</div><div>KAM</div><div>JUM</div><div>SAB</div><div>MIN</div>
                    </div>
                    <div class="fl-grid" id="grid"></div>
                </div>

                <div class="fl-card fl-side">
                    <div class="fl-sidehead" style="background-image:url('{{ asset('images/hero-tenis.png') }}')">
                        <div>
                            <small id="sideCount">Klik tanggal merah</small>
                            <h3 id="sideTitle">Pilih tanggal</h3>
                        </div>
                    </div>
                    <div class="fl-sidebody" id="sideList">
                        <div class="fl-empty">Tanggal merah = ada jadwal.</div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Jadwal yang dipilih dikirim lewat input tersembunyi ini (diisi JavaScript). --}}
        <div id="pickedInputs"></div>

        <p class="fl-hint fl-policy">
            Dengan lanjut ke pembayaran, kamu menyetujui
            <a href="{{ route('terms') }}" target="_blank">Syarat &amp; Ketentuan</a> dan
            <a href="{{ route('refund') }}" target="_blank">Kebijakan Refund</a>
            (pindah jadwal / refund paling lambat {{ config('formlab.cancel_hours') }} jam sebelum latihan).
        </p>

        @if ($class->type === 'private')
            <p class="fl-hint fl-hold-note">
                🔒 Kelas privat: mau tanya admin dulu? Pilih jadwal lalu tekan <b>Ambil slot &amp; chat admin</b>.
                Slot ditahan {{ (int) config('formlab.private_hold_minutes', 60) }} menit dan bisa kamu batalkan dari My Bookings.
            </p>
        @endif

        {{-- ================= BAR RINGKASAN BAWAH ================= --}}
        <div class="fl-sumbar" data-tour="summary">
            <div class="fl-sumbar-in">
                <div class="fl-progress">
                    <b id="sumCount">0 dari 1 jadwal</b>
                    <small id="sumPackage"></small>
                </div>
                <div class="fl-chips" id="sumChips"></div>
                <div class="fl-total">
                    <small>Total</small>
                    <b id="sumTotal">Rp0</b>
                </div>
                @if ($class->type === 'private')
                    {{-- Kelas privat: boleh ambil slot dulu lalu chat admin (slot ditahan sementara) --}}
                    <button type="submit" name="via_admin" value="1" class="fl-btn fl-wa" id="holdBtn" disabled>💬 Ambil slot & chat admin</button>
                @endif
                <button type="submit" class="fl-btn fl-btn-lime" id="submitBtn" disabled>Lanjut ke Pembayaran →</button>
            </div>
        </div>
    </form>
</div>

{{-- ================= JENDELA DETAIL JADWAL ================= --}}
<div class="fl-overlay fl fl-dark" id="detailModal">
    <div class="fl-modal">
        <div class="fl-mhead" style="background-image:url('{{ asset('images/hero-tenis.png') }}')">
            <button type="button" class="fl-x" data-close>✕</button>
            <div>
                <span class="fl-tag" style="background:{{ $class->color }}">Jadwal latihan</span>
                <h2>{{ $class->name }}</h2>
                <p id="dWhen"></p>
            </div>
        </div>
        <div class="fl-mbody">
            <div class="fl-info">
                <div>
                    <span class="fl-pin">📍</span>
                    <span><small>Lokasi</small><b id="dLocation"></b><a id="dMaps" target="_blank">Buka di Google Maps ↗</a></span>
                </div>
                <div>
                    <span class="fl-pin" style="background:{{ $class->color }};color:#fff">⏰</span>
                    <span><small>Waktu</small><b id="dTime"></b><small>Durasi 2 jam</small></span>
                </div>
            </div>

            <div class="fl-cap">
                <div class="fl-ring" id="dRing"><span id="dRingText"></span></div>
                <div>
                    <b id="dLeft"></b>
                    <small id="dBooked"></small>
                    <div class="fl-seats" id="dSeats"></div>
                </div>
            </div>

            <div class="fl-note" id="dNote"></div>
            <div class="fl-note" id="dRackets"></div>
            <button type="button" class="fl-btn fl-btn-lime fl-cta" id="dPick"></button>
            <p class="fl-hint" id="dHint" style="text-align:center"></p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const SCHEDULES = @json($calendarData);
const PRICES = @json($packagePrices);
const COLOR = @json($class->color);
const TODAY = @json($today->format('Y-m-d'));
const NEEDED = { per_meeting: 1, monthly_4: 4, monthly_6: 6 };
const PACKAGE_NAMES = { per_meeting: 'Per meeting', monthly_4: 'Monthly 4 sesi', monthly_6: 'Monthly 6 sesi' };
const DAYS = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

// Jadwal yang sudah dipilih (id). Kalau form gagal disimpan, pilihan lama dikembalikan.
let picked = @json(array_map('intval', old('schedule_ids', [])));
let selectedDate = null;

// Datang dari kalender halaman Classes (?schedule=ID) → jadwal itu langsung terpilih.
const fromClasses = Number(new URLSearchParams(location.search).get('schedule'));
if (!picked.length && SCHEDULES.some(s => s.id === fromClasses)) {
    picked = [fromClasses];
    selectedDate = SCHEDULES.find(s => s.id === fromClasses).date;
}
let viewYear, viewMonth;

const form = document.getElementById('bookingForm');
const participantsInput = document.getElementById('participants');
const racketsInput = document.getElementById('rackets');

function esc(text) {
    const div = document.createElement('div');
    div.textContent = text ?? '';
    return div.innerHTML;
}

function niceDate(ymd, withDay = true) {
    const [y, m, d] = ymd.split('-').map(Number);
    const date = new Date(y, m - 1, d);
    return (withDay ? DAYS[date.getDay()] + ', ' : '') + d + ' ' + MONTHS[m - 1] + ' ' + y;
}

function shortDate(ymd) {
    const [y, m, d] = ymd.split('-').map(Number);
    return DAYS[new Date(y, m - 1, d).getDay()].slice(0, 3) + ' ' + d + ' ' + MONTHS[m - 1].slice(0, 3);
}

const pad = n => String(n).padStart(2, '0');
const packageKey = () => form.querySelector('input[name=payment_method]:checked')?.value || 'per_meeting';
const needed = () => NEEDED[packageKey()];
const participants = () => Math.max(1, Number(participantsInput.value) || 1);
const findSchedule = id => SCHEDULES.find(s => s.id === id);

/* ---------- Kalender ---------- */
function renderCalendar() {
    if (!document.getElementById('grid')) return;

    document.getElementById('monthTitle').innerHTML = MONTHS[viewMonth] + ' <span>' + viewYear + '</span>';

    const first = new Date(viewYear, viewMonth, 1);
    const start = new Date(viewYear, viewMonth, 1 - ((first.getDay() + 6) % 7)); // mulai Senin
    let html = '';

    for (let i = 0; i < 42; i++) {
        const day = new Date(start.getFullYear(), start.getMonth(), start.getDate() + i);
        if (i >= 35 && day.getMonth() !== viewMonth) break; // baris ke-6 hanya kalau perlu

        const key = day.getFullYear() + '-' + pad(day.getMonth() + 1) + '-' + pad(day.getDate());
        const items = SCHEDULES.filter(s => s.date === key);
        const isPicked = items.some(s => picked.includes(s.id));

        const cls = ['fl-day'];
        if (day.getMonth() !== viewMonth) cls.push('other');
        if (day.getDay() === 0) cls.push('sun');
        if (key === TODAY) cls.push('today');
        if (key < TODAY) cls.push('past');
        if (items.length) cls.push('has');
        if (isPicked) cls.push('picked');
        if (key === selectedDate) cls.push('sel');

        html += `<button type="button" class="${cls.join(' ')}" data-date="${key}"><div class="n">${day.getDate()}</div>`;
        if (items.length) {
            html += `<span class="fl-badge">${isPicked ? '✓' : items.length}</span>`;
            html += '<div class="fl-pills">' + items.slice(0, 2).map(s =>
                `<div class="fl-pill" style="background:${COLOR}26;color:${COLOR};border-color:${COLOR}"><b>${s.start}</b> ${esc(s.location)}</div>`
            ).join('') + (items.length > 2 ? `<div class="fl-more">+${items.length - 2} lagi</div>` : '') + '</div>';
            html += '<div class="fl-dots">' + items.map(() => `<i style="background:${COLOR}"></i>`).join('') + '</div>';
        }
        html += '</button>';
    }

    document.getElementById('grid').innerHTML = html;
    document.querySelectorAll('#grid .fl-day').forEach(cell =>
        cell.addEventListener('click', () => showDay(cell.dataset.date)));
}

function changeMonth(step) {
    const d = new Date(viewYear, viewMonth + step, 1);
    viewYear = d.getFullYear();
    viewMonth = d.getMonth();
    renderCalendar();
}

/* ---------- Panel kanan ---------- */
function showDay(date) {
    selectedDate = date;
    renderCalendar();
    renderSide(date);

    // Kalau hanya ada 1 jadwal di tanggal itu, langsung buka detailnya.
    const items = SCHEDULES.filter(s => s.date === date);
    if (items.length === 1) showDetail(items[0].id);
}

function renderSide(date) {
    const items = SCHEDULES.filter(s => s.date === date);
    document.getElementById('sideTitle').textContent = niceDate(date);
    document.getElementById('sideCount').textContent = items.length ? items.length + ' jadwal · klik untuk detail' : 'Tidak ada jadwal';

    document.getElementById('sideList').innerHTML = items.length
        ? items.map(s => {
            const mine = picked.includes(s.id);
            const chip = mine ? ['DIPILIH ✓', '#d9ff43', '#111']
                : s.holdUntil ? ['⏳ GILIRANMU s/d ' + s.holdUntil, '#d9ff43', '#111']
                : s.waiting && s.remaining < participants() ? ['🔔 ANTREAN KE-' + s.position, '#2b2616', '#ffd77a']
                : s.remaining <= 0 ? ['PENUH', '#3a1d1f', '#ff8f8f']
                : s.remaining < participants() ? ['KURANG SLOT', '#3a2f15', '#fbbf24']
                : [s.remaining + ' SLOT', COLOR + '33', COLOR];
            const pct = Math.min(100, Math.round((s.capacity - s.remaining) / s.capacity * 100));
            return `<button type="button" class="fl-sess" style="border-left:5px solid ${COLOR}" data-id="${s.id}">
                <div class="fl-sess-top"><span>${s.start}–${s.end} WITA</span><span class="fl-chip" style="background:${chip[1]};color:${chip[2]}">${chip[0]}</span></div>
                <div class="fl-meta">📍 ${esc(s.location)}</div>
                <div class="fl-bar"><span style="width:${pct}%;background:${COLOR}"></span></div>
            </button>`;
        }).join('')
        : '<div class="fl-empty">Belum ada jadwal di tanggal ini.</div>';

    document.querySelectorAll('#sideList .fl-sess').forEach(btn =>
        btn.addEventListener('click', () => showDetail(Number(btn.dataset.id))));
}

/* ---------- Jendela detail ---------- */
function showDetail(id) {
    const s = findSchedule(id);
    if (!s) return;

    const booked = s.capacity - s.remaining;
    const pct = Math.min(100, Math.round(booked / s.capacity * 100));

    document.getElementById('dWhen').textContent = '📅 ' + niceDate(s.date) + ' · ⏰ ' + s.start + '–' + s.end + ' WITA';
    document.getElementById('dLocation').textContent = s.location;
    const maps = document.getElementById('dMaps');
    maps.style.display = s.maps ? '' : 'none';
    if (s.maps) maps.href = s.maps;
    document.getElementById('dTime').textContent = s.start + '–' + s.end + ' WITA';

    document.getElementById('dRing').style.background = `conic-gradient(${COLOR} ${pct}%, #2a302a 0)`;
    document.getElementById('dRingText').textContent = booked + '/' + s.capacity;
    document.getElementById('dLeft').textContent = s.remaining > 0 ? s.remaining + ' slot tersisa' : 'Kelas penuh';
    document.getElementById('dBooked').textContent = booked + ' dari ' + s.capacity + ' peserta sudah booking';
    document.getElementById('dSeats').innerHTML = Array.from({ length: s.capacity }, (_, i) =>
        `<i style="${i < booked ? 'background:' + COLOR : ''}"></i>`).join('');

    const note = document.getElementById('dNote');
    note.style.display = s.note ? '' : 'none';
    note.textContent = s.note ? '📝 ' + s.note : '';

    document.getElementById('dRackets').textContent = s.rackets > 0
        ? (s.racketsLeft > 0
            ? '🎾 Raket pinjaman coach: sisa ' + s.racketsLeft + ' dari ' + s.rackets
            : '🎾 Raket pinjaman coach sudah habis dipinjam. Bawa raket sendiri ya.')
        : '🎾 Tidak ada raket pinjaman di jadwal ini. Bawa raket sendiri ya.';

    const btn = document.getElementById('dPick');
    const hint = document.getElementById('dHint');
    const mine = picked.includes(s.id);
    const count = picked.length;

    btn.disabled = false;
    btn.className = 'fl-btn fl-btn-lime fl-cta';

    if (mine) {
        btn.textContent = '✕ Batalkan pilihan ini';
        btn.className = 'fl-btn fl-cta';
        hint.textContent = 'Jadwal ini sudah kamu pilih.';
        } else if (s.remaining < participants()) {
        // Penuh / slot kurang → daftar tunggu.
        const others = s.waitCount - (s.waiting ? 1 : 0);
        const queueInfo = others > 0 ? others + ' orang lain juga menunggu. ' : '';

        if (s.waiting) {
            btn.textContent = '✕ Keluar dari daftar tunggu';
            btn.className = 'fl-btn fl-cta';
            hint.textContent = 'Kamu antrean ke-' + s.position + '. ' + queueInfo
                + 'Kalau ada slot kosong, slotnya ditahan {{ \App\Models\Waitlist::HOLD_MINUTES }} menit untukmu dan kami kabari lewat email.';
        } else if (s.waitClosed) {
            btn.textContent = 'Daftar tunggu ditutup';
            btn.disabled = true;
            hint.textContent = 'Daftar tunggu ditutup H-1 sebelum jadwal. Pilih jadwal lain ya.';
            openModal('detailModal');
            return;
        } else {
            btn.textContent = '🔔 Gabung daftar tunggu';
            hint.textContent = (s.remaining <= 0 ? 'Jadwal ini penuh. ' : 'Sisa ' + s.remaining + ' slot, kamu butuh ' + participants() + '. ')
                + queueInfo + 'Slot hanya terbuka kalau ada yang batal atau tidak membayar — belum tentu dapat. Daftar tunggu ditutup H-1.';
        }

        btn.onclick = () => toggleWaitlist(s, btn, hint);
        openModal('detailModal');
        return;
    } else if (count >= needed()) {
        btn.textContent = 'Paket sudah penuh (' + count + '/' + needed() + ')';
        btn.disabled = true;
        hint.textContent = 'Batalkan salah satu jadwal di bar bawah dulu kalau mau ganti.';
    } else {
        btn.textContent = '✓ Pilih jadwal ini · ' + (count + 1) + ' dari ' + needed();
        const left = needed() - count - 1;
        hint.textContent = (s.holdUntil ? '⏳ Giliranmu dari daftar tunggu — slot ditahan sampai ' + s.holdUntil + ' WITA. ' : '')
            + (left > 0 ? 'Setelah ini pilih ' + left + ' jadwal lagi.' : 'Setelah ini kamu bisa lanjut ke pembayaran.');
    }

    btn.onclick = () => {
        picked = mine ? picked.filter(x => x !== s.id) : [...picked, s.id];
        closeModals();
        update();
    };

    openModal('detailModal');
}

/* ---------- Daftar tunggu ---------- */
async function toggleWaitlist(s, btn, hint) {
    btn.disabled = true;

    try {
        const res = await fetch('{{ url('/schedules') }}/' + s.id + '/waitlist', {
            method: s.waiting ? 'DELETE' : 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('input[name=_token]').value,
            },
            body: JSON.stringify({ participants: participants() }),
        });
        const data = await res.json();

        if (res.ok) {
            s.waitCount += s.waiting ? -1 : 1;
            s.waiting = !s.waiting;
            s.position = data.position || null;
            if (selectedDate) renderSide(selectedDate);
            showDetail(s.id);
        }

        hint.textContent = data.message || 'Gagal. Coba lagi.';
    } catch (e) {
        hint.textContent = 'Gagal terhubung. Coba lagi.';
    }

    btn.disabled = false;
}

function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModals() { document.querySelectorAll('.fl-overlay').forEach(m => m.classList.remove('open')); }
document.querySelectorAll('[data-close]').forEach(btn => btn.addEventListener('click', closeModals));
document.querySelectorAll('.fl-overlay').forEach(o => o.addEventListener('click', e => { if (e.target === o) closeModals(); }));
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModals(); });

/* ---------- Ringkasan, harga & input tersembunyi ---------- */
function update() {
    // Buang pilihan yang tidak valid lagi (slot kurang / kelebihan dari paket).
    picked = picked.filter(id => {
        const s = findSchedule(id);
        return s && s.remaining >= participants();
    }).slice(0, needed());

    picked.sort((a, b) => {
        const x = findSchedule(a), y = findSchedule(b);
        return (x.date + x.start).localeCompare(y.date + y.start);
    });

    // Input tersembunyi schedule_ids[] yang dikirim ke server.
    document.getElementById('pickedInputs').innerHTML = picked
        .map(id => `<input type="hidden" name="schedule_ids[]" value="${id}">`).join('');
    
    updateRackets();
    const count = picked.length;
    const subtotal = (PRICES[packageKey()] || 0) * participants();
    const discount = promoDiscount(subtotal);
    const total = subtotal - discount;

    document.getElementById('stepCount').textContent = count + '/' + needed();
    document.getElementById('stepPackage').classList.add('done');
    document.getElementById('stepPeople').classList.add('done');
    document.getElementById('stepSchedule').classList.toggle('done', count === needed());

    document.getElementById('sumCount').textContent = count + ' dari ' + needed() + ' jadwal';
    document.getElementById('sumPackage').textContent = PACKAGE_NAMES[packageKey()] + ' · ' + participants() + ' peserta'
        + (Number(racketsInput.value) > 0 ? ' · 🎾 ' + racketsInput.value + ' raket' : '');
    document.getElementById('sumTotal').innerHTML = discount > 0
        ? '<s style="opacity:.5;font-size:.7em">Rp' + subtotal.toLocaleString('id-ID') + '</s> Rp' + total.toLocaleString('id-ID')
        : 'Rp' + total.toLocaleString('id-ID');
    const chips = picked.map(id => {
        const s = findSchedule(id);
        return `<button type="button" class="fl-dchip" data-remove="${id}" title="Klik untuk batal">${shortDate(s.date)} · ${s.start} ✕</button>`;
    });
    for (let i = count; i < needed(); i++) chips.push('<span class="fl-dchip empty">+ pilih</span>');
    document.getElementById('sumChips').innerHTML = chips.join('');
    document.querySelectorAll('[data-remove]').forEach(chip => chip.addEventListener('click', () => {
        picked = picked.filter(x => x !== Number(chip.dataset.remove));
        update();
    }));

    document.getElementById('submitBtn').disabled = count !== needed();
    const holdBtn = document.getElementById('holdBtn');
    if (holdBtn) holdBtn.disabled = count !== needed();

    renderCalendar();
    if (selectedDate) renderSide(selectedDate);
}
/* ---------- Pinjam raket ---------- */
// Batasnya = sisa raket coach di jadwal yang dipilih (paket: sisa paling sedikit dari semua sesinya).
function racketMax() {
    if (!picked.length) return 0;
    return Math.min(...picked.map(id => findSchedule(id).racketsLeft));
}

function updateRackets() {
    const max = racketMax();
    racketsInput.max = max;
    racketsInput.value = Math.max(0, Math.min(Number(racketsInput.value) || 0, max));

    const chosen = picked.map(id => findSchedule(id));
    const hint = document.getElementById('racketHint');

    if (!chosen.length) {
        hint.textContent = 'Pilih jadwal dulu untuk melihat sisa raket coach.';
    } else if (chosen.every(s => s.rackets === 0)) {
        hint.textContent = 'Coach tidak menyediakan raket pinjaman di jadwal ini. Bawa raket sendiri ya.';
    } else if (max === 0) {
        hint.textContent = chosen.some(s => s.rackets === 0)
            ? 'Ada jadwal pilihanmu yang tidak menyediakan raket pinjaman, jadi raket tidak bisa dipinjam untuk pilihan ini.'
            : 'Raket coach sudah habis dipinjam member lain' + (chosen.length > 1 ? ' di salah satu jadwal pilihanmu.' : '.');
    } else if (chosen.length === 1) {
        hint.textContent = 'Coach menyediakan ' + chosen[0].rackets + ' raket · sisa ' + chosen[0].racketsLeft + '. Raket dipakai saat latihan saja.';
    } else {
        hint.textContent = 'Sisa raket coach: paling sedikit ' + max + ' di jadwal pilihanmu. Berlaku untuk setiap sesi.';
    }

    document.querySelector('[data-rstep="-1"]').disabled = Number(racketsInput.value) <= 0;
    document.querySelector('[data-rstep="1"]').disabled = Number(racketsInput.value) >= max;
}

document.querySelectorAll('[data-rstep]').forEach(btn => btn.addEventListener('click', () => {
    racketsInput.value = Math.max(0, Math.min(racketMax(), (Number(racketsInput.value) || 0) + Number(btn.dataset.rstep)));
    update();
}));

/* ---------- Paket & peserta ---------- */
form.querySelectorAll('input[name=payment_method]').forEach(radio => radio.addEventListener('change', () => {
    picked = []; // ganti paket → pilih ulang jadwal
    update();
}));

document.querySelectorAll('.fl-stepper button[data-step]').forEach(btn => btn.addEventListener('click', () => {
    const next = participants() + Number(btn.dataset.step);
    participantsInput.value = Math.max(1, Math.min(Number(participantsInput.max), next));
    update();
}));
participantsInput.addEventListener('change', update);

/* ---------- Kode promo ---------- */
// Hitungan sama persis dengan PromoCode::discountFor() di server.
let promo = null;

function promoDiscount(subtotal) {
    if (!promo) return 0;

    let raw = promo.type === 'fixed'
        ? promo.value
        : Math.floor(subtotal * promo.value / 100);

    if (promo.max_discount) raw = Math.min(raw, promo.max_discount);

    return Math.max(0, Math.min(raw, subtotal - promo.min_total));
}

const promoInput = document.getElementById('promoInput');
const promoMsg = document.getElementById('promoMsg');

async function applyPromo() {
    const code = promoInput.value.trim();

    promo = null;
    promoMsg.textContent = '';
    promoMsg.style.color = '';

    if (!code) {
        update();
        return;
    }

    try {
        const res = await fetch('{{ route('member.promo.check') }}?code=' + encodeURIComponent(code), {
            headers: { 'Accept': 'application/json' },
        });
        const data = await res.json();

        promoMsg.textContent = data.message;
        promoMsg.style.color = data.ok ? '#7bc11a' : '#e5484d';
        promo = data.ok ? data : null;
    } catch (e) {
        promoMsg.textContent = 'Gagal mengecek kode. Coba lagi.';
        promoMsg.style.color = '#e5484d';
    }

    update();
}

document.getElementById('promoBtn').addEventListener('click', applyPromo);

// Klik voucher → langsung dipakai.
document.querySelectorAll('.fl-voucher').forEach(btn => btn.addEventListener('click', () => {
    promoInput.value = btn.dataset.code;
    applyPromo();
}));

promoInput.addEventListener('keydown', e => {
    if (e.key === 'Enter') {
        e.preventDefault();
        applyPromo();
    }
});
promoInput.addEventListener('input', () => {
    if (promo) {
        promo = null;
        promoMsg.textContent = 'Klik "Pakai" untuk mengecek kode baru.';
        promoMsg.style.color = '';
        update();
    }
});

if (promoInput.value.trim()) applyPromo();

/* ---------- Saat halaman dibuka ---------- */
const startFrom = (picked.length ? findSchedule(picked[0])?.date : null) || SCHEDULES[0]?.date || TODAY;
viewYear = Number(startFrom.slice(0, 4));
viewMonth = Number(startFrom.slice(5, 7)) - 1;

document.getElementById('prevMonth')?.addEventListener('click', () => changeMonth(-1));
document.getElementById('nextMonth')?.addEventListener('click', () => changeMonth(1));

update();
</script>
@endpush

@push('scripts')
    {{-- Tur panduan halaman Booking (muncul otomatis sekali) --}}
    <x-member-tour name="booking" done-label="Siap booking!" :steps="[
        ['el' => '[data-tour=package]', 'icon' => '💳', 'title' => '1. Pilih paket', 'text' => 'Bayar per pertemuan, atau ambil paket 4 / 6 sesi yang lebih hemat.'],
        ['el' => '[data-tour=people]', 'icon' => '👥', 'title' => '2. Jumlah peserta', 'text' => 'Berapa orang yang ikut latihan. Harga dikali jumlah peserta.'],
        ['el' => '[data-tour=calendar]', 'icon' => '📅', 'title' => '3. Pilih jadwal', 'text' => 'Klik tanggal, lalu pilih jamnya. Paket 4 sesi berarti pilih 4 jadwal. Jadwal penuh bisa digabung daftar tunggu.'],
        ['el' => '[data-tour=promo]', 'icon' => '🏷️', 'title' => 'Kode promo', 'text' => 'Punya kode promo? Ketik lalu klik Pakai. Potongannya langsung terlihat di total.'],
        ['el' => '[data-tour=summary]', 'icon' => '✅', 'title' => 'Cek lalu bayar', 'text' => 'Periksa jadwal dan total, lalu klik Lanjut ke Pembayaran. Selesaikan pembayaran dalam 15 menit lewat QRIS, GoPay, atau transfer bank.'],
    ]" />
@endpush