@extends('layouts.member')

@section('title', 'Classes')
@section('subtitle', 'Pilih jadwal latihan dari kalender')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/calendar.css') }}?v={{ md5_file(public_path('css/calendar.css')) }}">
<style>
    /* Kalender di dalam kerangka member: pakai lebar & jarak dari kerangka */
    .fl-in-member .fl-wrap {
        max-width: none;
        margin: 0;
        padding: 0 0 40px;
    }

    .fl-btn-off {
        background: #1d211d;
        color: #7d857d;
        border: 1px dashed #3a403a;
        cursor: not-allowed;
        pointer-events: none;
    }
        .fl-waitbadge {
        margin: 0 0 12px;
        padding: 8px 12px;
        border: 1px solid #5a4a1f;
        border-radius: 10px;
        background: #2b2616;
        color: #ffd77a;
        font-size: 13px;
        font-weight: 700;
    }
        .fl-waitbadge b {
            font-weight: 700;
            color: #fff;
        }

</style>
@endpush

@section('content')
<div class="fl fl-dark fl-in-member">
<div class="fl-wrap">

    {{-- ================= BANNER ================= --}}
    <div class="fl-hero" style="background-image:url('{{ asset('images/program-banner.jpg') }}');min-height:200px">
        <div class="fl-hero-in">
            <div>
                <div class="fl-eyebrow">Classes · Jadwal latihan</div>
                <h1>Pilih Jadwal Latihanmu</h1>
                <p>Tanggal merah berarti ada jadwal. Klik tanggalnya untuk lihat detail, lalu booking.</p>
            </div>
        </div>
    </div>

    @php
        // Kelas regular yang masih punya jadwal ke depan.
        $classesWithSchedule = $calendarData->pluck('class_id')->unique();
    @endphp

    {{-- ================= FILTER KELAS ================= --}}
    <div class="fl-filter" id="filter" data-tour="filter" >
        <button type="button" class="on" data-class="">Semua kelas</button>
        @foreach($classes->whereIn('id', $classesWithSchedule) as $class)
            <button type="button" data-class="{{ $class->id }}"><i style="background:{{ $class->type === 'private' ? '#a78bfa' : $class->color }}"></i>{{ $class->name }}</button>
        @endforeach
    </div>

    {{-- ================= KALENDER ================= --}}
    @if($calendarData->isEmpty())
        <div class="fl-card fl-empty">Belum ada jadwal latihan yang dibuka. Cek lagi nanti ya.</div>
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

    {{-- ================= DAFTAR KELAS ================= --}}
    <div class="fl-sec" style="margin-top:26px"><span>Semua kelas</span></div>
    <div class="fl-kgrid" data-tour="class-list">
        @forelse($classes as $class)
            <div class="fl-kc" style="border-top-color:{{ $class->color }}">
                <h3><i style="background:{{ $class->color }}"></i>{{ $class->name }}</h3>
                <div class="fl-ty">{{ $class->type === 'private' ? 'Private' : 'Regular' }}</div>
                <p>{{ \Illuminate\Support\Str::limit($class->description, 120) ?: ' ' }}</p>
                <div class="fl-nums" style="grid-template-columns:1fr 1fr">
                    <div><small>Harga/sesi</small><b>Rp{{ number_format($class->price, 0, ',', '.') }}</b></div>
                    <div><small>Kapasitas</small><b>{{ $class->capacity }} org</b></div>
                </div>

                @if (($classWaitCounts[$class->id] ?? 0) > 0)
                    <div class="fl-waitbadge">🔔 {{ $classWaitCounts[$class->id] }} orang di daftar tunggu</div>
                @endif

                @if($class->type === 'private')
                    <a href="{{ route('member.private.create', $class->id) }}" class="fl-btn fl-btn-lime" style="width:100%">Lihat jadwal privat</a>
                @elseif($classesWithSchedule->contains($class->id))
                    <a href="{{ route('member.booking.create', $class->id) }}" class="fl-btn fl-btn-lime" style="width:100%">Book kelas ini</a>
                @else
                    <span class="fl-btn fl-btn-off" style="width:100%">Jadwal segera hadir</span>
                @endif

            </div>
        @empty
            <div class="fl-card fl-empty">Belum ada kelas.</div>
        @endforelse
    </div>
</div>

{{-- ================= JENDELA DETAIL JADWAL ================= --}}
<div class="fl-overlay fl fl-dark" id="detailModal">
    <div class="fl-modal">
        <div class="fl-mhead" style="background-image:url('{{ asset('images/hero-tenis.png') }}')">
            <button type="button" class="fl-x" data-close>✕</button>
            <div>
                <span class="fl-tag" id="dTag">Jadwal latihan</span>
                <h2 id="dClass"></h2>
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
                    <span class="fl-pin" id="dTimeIcon">⏰</span>
                    <span><small>Mulai dari</small><b id="dPrice"></b><small>per orang / sesi</small></span>
                </div>
            </div>

            <div class="fl-cap" id="dCap">
                <div class="fl-ring" id="dRing"><span id="dRingText"></span></div>
                <div>
                    <b id="dLeft"></b>
                    <small id="dBooked"></small>
                    <div class="fl-seats" id="dSeats"></div>
                </div>
            </div>

            <div class="fl-note" id="dNote"></div>

            <a class="fl-btn fl-btn-lime fl-cta" id="dBook">Book jadwal ini →</a>
            <p class="fl-hint" style="text-align:center" id="dHint">Di halaman berikutnya kamu bisa pilih paket (per meeting / 4 / 6 sesi) dan jumlah peserta.</p>
    </div>
</div>
@endsection

@push('scripts')
<script>
const SCHEDULES = @json($calendarData);
const TODAY = @json($today->format('Y-m-d'));
const DAYS = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

let classFilter = '';
let selectedDate = null;
let viewYear, viewMonth;

const pad = n => String(n).padStart(2, '0');
const visible = () => SCHEDULES.filter(s => !classFilter || String(s.class_id) === classFilter);

function esc(text) {
    const div = document.createElement('div');
    div.textContent = text ?? '';
    return div.innerHTML;
}

function niceDate(ymd) {
    const [y, m, d] = ymd.split('-').map(Number);
    return DAYS[new Date(y, m - 1, d).getDay()] + ', ' + d + ' ' + MONTHS[m - 1] + ' ' + y;
}

/* ---------- Kalender ---------- */
function renderCalendar() {
    if (!document.getElementById('grid')) return;

    document.getElementById('monthTitle').innerHTML = MONTHS[viewMonth] + ' <span>' + viewYear + '</span>';

    const first = new Date(viewYear, viewMonth, 1);
    const start = new Date(viewYear, viewMonth, 1 - ((first.getDay() + 6) % 7)); // mulai Senin
    let html = '';

    for (let i = 0; i < 42; i++) {
        const day = new Date(start.getFullYear(), start.getMonth(), start.getDate() + i);
        if (i >= 35 && day.getMonth() !== viewMonth) break;

        const key = day.getFullYear() + '-' + pad(day.getMonth() + 1) + '-' + pad(day.getDate());
        const items = visible().filter(s => s.date === key);

        const cls = ['fl-day'];
        if (day.getMonth() !== viewMonth) cls.push('other');
        if (day.getDay() === 0) cls.push('sun');
        if (key === TODAY) cls.push('today');
        if (key < TODAY) cls.push('past');
        if (items.length) cls.push('has');
        if (key === selectedDate) cls.push('sel');

        html += `<button type="button" class="${cls.join(' ')}" data-date="${key}"><div class="n">${day.getDate()}</div>`;
        if (items.length) {
            html += `<span class="fl-badge">${items.length}</span>`;
            html += '<div class="fl-pills">' + items.slice(0, 2).map(s =>
                `<div class="fl-pill" style="background:${s.color}26;color:${s.color};border-color:${s.color}"><b>${s.start}</b> ${s.private ? '🔒 ' : ''}${esc(s.class)}</div>`
            ).join('') + (items.length > 2 ? `<div class="fl-more">+${items.length - 2} lagi</div>` : '') + '</div>';
            html += '<div class="fl-dots">' + items.map(s => `<i style="background:${s.color}"></i>`).join('') + '</div>';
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

    const items = visible().filter(s => s.date === date);
    document.getElementById('sideTitle').textContent = niceDate(date);
    document.getElementById('sideCount').textContent = items.length ? items.length + ' jadwal · klik untuk detail' : 'Tidak ada jadwal';

    document.getElementById('sideList').innerHTML = items.length
        ? items.map(s => {
            const chip = s.private ? ['🔒 PRIVAT', s.color + '33', s.color]
                : (s.remaining <= 0 ? ['PENUH', '#3a1d1f', '#ff8f8f'] : [s.remaining + ' SLOT', s.color + '33', s.color]);
            const pct = Math.min(100, Math.round((s.capacity - s.remaining) / s.capacity * 100));
            return `<button type="button" class="fl-sess" style="border-left:5px solid ${s.color}" data-id="${s.id}">
                <div class="fl-sess-top"><span>${esc(s.class)}</span><span class="fl-chip" style="background:${chip[1]};color:${chip[2]}">${chip[0]}</span></div>
                <div class="fl-meta">⏰ ${s.start}–${s.end} · 📍 ${esc(s.location)}</div>
                ${s.private ? '' : `<div class="fl-bar"><span style="width:${pct}%;background:${s.color}"></span></div>`}
            </button>`;
        }).join('')
        : '<div class="fl-empty">Belum ada jadwal di tanggal ini.</div>';

    document.querySelectorAll('#sideList .fl-sess').forEach(btn =>
        btn.addEventListener('click', () => showDetail(Number(btn.dataset.id))));

    if (items.length === 1) showDetail(items[0].id);
}

/* ---------- Jendela detail ---------- */
function showDetail(id) {
    const s = SCHEDULES.find(item => item.id === id);
    if (!s) return;

    const booked = s.capacity - s.remaining;
    const pct = Math.min(100, Math.round(booked / s.capacity * 100));

    document.getElementById('dTag').style.background = s.color;
    document.getElementById('dClass').textContent = s.class;
    document.getElementById('dWhen').textContent = '📅 ' + niceDate(s.date) + ' · ⏰ ' + s.start + '–' + s.end + ' WITA';
    document.getElementById('dLocation').textContent = s.location;
    const maps = document.getElementById('dMaps');
    maps.style.display = s.maps ? '' : 'none';
    if (s.maps) maps.href = s.maps;

    document.getElementById('dTimeIcon').style.background = s.color;
    document.getElementById('dPrice').textContent = 'Rp' + s.price.toLocaleString('id-ID');

    document.getElementById('dRing').style.background = `conic-gradient(${s.color} ${pct}%, #2a302a 0)`;
    document.getElementById('dRingText').textContent = booked + '/' + s.capacity;
    document.getElementById('dLeft').textContent = s.remaining > 0 ? s.remaining + ' slot tersisa' : 'Kelas penuh';
    document.getElementById('dBooked').textContent = booked + ' dari ' + s.capacity + ' peserta sudah booking';
    document.getElementById('dSeats').innerHTML = Array.from({ length: s.capacity }, (_, i) =>
        `<i style="${i < booked ? 'background:' + s.color : ''}"></i>`).join('');

    const note = document.getElementById('dNote');
    note.style.display = s.note ? '' : 'none';
    note.textContent = s.note ? '📝 ' + s.note : '';

    const book = document.getElementById('dBook');
    const cap = document.getElementById('dCap');
    const hint = document.getElementById('dHint');
    document.getElementById('dTag').textContent = s.private ? '🔒 Jadwal privat' : 'Jadwal latihan';
    cap.style.display = s.private ? 'none' : '';
    book.removeAttribute('target');
    book.removeAttribute('rel');

    if (s.private) {
        // Kelas privat: booking lewat WhatsApp admin (bukan bayar di website).
        book.href = s.book_url;
        book.target = '_blank';
        book.rel = 'noopener';
        book.textContent = '💬 Hubungi Admin via WhatsApp';
        book.style.pointerEvents = '';
        book.style.opacity = '';
        hint.textContent = 'Kelas privat dipesan langsung lewat admin. Pesan WhatsApp sudah terisi tanggal & jamnya.';
    } else if (s.remaining > 0) {
        hint.textContent = 'Di halaman berikutnya kamu bisa pilih paket (per meeting / 4 / 6 sesi) dan jumlah peserta.';
        book.href = s.book_url;
        book.textContent = 'Book jadwal ini →';
        book.removeAttribute('aria-disabled');
        book.style.pointerEvents = '';
        book.style.opacity = '';
    } else {
        // Penuh → arahkan ke daftar tunggu di halaman booking.
        hint.textContent = 'Di halaman berikutnya kamu bisa pilih paket (per meeting / 4 / 6 sesi) dan jumlah peserta.';
        book.href = s.book_url;
        book.textContent = '🔔 Penuh · Gabung daftar tunggu →'
            + (s.waitCount > 0 ? ' (' + s.waitCount + ' menunggu)' : '');
        book.removeAttribute('aria-disabled');
        book.style.pointerEvents = '';
        book.style.opacity = '';
    }

    document.getElementById('detailModal').classList.add('open');
}

function closeModals() { document.querySelectorAll('.fl-overlay').forEach(m => m.classList.remove('open')); }
document.querySelectorAll('[data-close]').forEach(btn => btn.addEventListener('click', closeModals));
document.querySelectorAll('.fl-overlay').forEach(o => o.addEventListener('click', e => { if (e.target === o) closeModals(); }));
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModals(); });

/* ---------- Filter kelas ---------- */
document.querySelectorAll('#filter button').forEach(btn => btn.addEventListener('click', () => {
    classFilter = btn.dataset.class;
    document.querySelectorAll('#filter button').forEach(b => b.classList.toggle('on', b === btn));
    if (selectedDate) showDay(selectedDate); else renderCalendar();
    closeModals();
}));

/* ---------- Saat halaman dibuka ---------- */
const startFrom = SCHEDULES[0]?.date || TODAY;
viewYear = Number(startFrom.slice(0, 4));
viewMonth = Number(startFrom.slice(5, 7)) - 1;

document.getElementById('prevMonth')?.addEventListener('click', () => changeMonth(-1));
document.getElementById('nextMonth')?.addEventListener('click', () => changeMonth(1));

renderCalendar();
</script>
@endpush

@push('scripts')
    {{-- Tur panduan halaman Classes (muncul otomatis sekali) --}}
    <x-member-tour name="classes" :steps="[
        ['el' => '[data-tour=calendar]', 'icon' => '📅', 'title' => 'Kalender jadwal', 'text' => 'Tanggal berwarna berarti ada jadwal. Klik tanggalnya untuk melihat jam, lokasi, dan sisa slot.'],
        ['el' => '[data-tour=filter]', 'icon' => '🔎', 'title' => 'Filter kelas', 'text' => 'Pilih nama kelas untuk menampilkan jadwal kelas itu saja.'],
        ['el' => '[data-tour=class-list]', 'icon' => '🎾', 'title' => 'Pilih kelas', 'text' => 'Lihat harga dan kapasitas, lalu klik Book kelas ini. Kalau jadwalnya penuh, kamu bisa gabung daftar tunggu.'],
    ]" />
@endpush