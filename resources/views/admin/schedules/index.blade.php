<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedules | FORMLAB</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="any">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ md5_file(public_path('css/admin.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/calendar.css') }}">

    <style>
        /* Tab Daftar: kotak centang & baris terpilih */
        .fl-table .col-check {
            width: 42px;
            text-align: center;
        }

        .fl-table .col-check input {
            width: 17px;
            height: 17px;
            accent-color: #a3e635;
            cursor: pointer;
        }

        .fl-table tr.is-selected td {
            background: #f4fbe6;
        }

        #panel-daftar .table-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-top: 14px;
        }

        #panel-daftar .table-toolbar .booking-total {
            margin: 0;
        }
        
        .history-link {
            color: #4d7c0f;
            font-weight: 700;
            text-decoration: underline;
        }
    </style>
</head>

<body>
<div class="admin-container">

    @include('admin.partials.sidebar')

    <main class="main-content fl">

        {{-- ================= BANNER ================= --}}
        <div class="fl-hero" style="background-image:url('{{ asset('images/dashboard-hero.png') }}')">
            <div class="fl-hero-in">
                <div>
                    <div class="fl-eyebrow">Admin · Schedules</div>
                    <h1>Jadwal, Kelas &amp; Lokasi</h1>
                    <p>Semua pengaturan latihan ada di satu halaman.</p>
                </div>
                <button type="button" class="fl-btn fl-btn-lime" id="addScheduleBtn">＋ Tambah Jadwal</button>
            </div>
        </div>

        {{-- ================= PESAN ================= --}}
        @if(session('success'))
            <div class="fl-alert fl-alert-ok">{{ session('success') }}</div>
        @endif

        @if(session('error'))
            <div class="fl-alert fl-alert-err">{{ session('error') }}</div>
        @endif

        @if($errors->any())
            <div class="fl-alert fl-alert-err">
                Ada isian yang belum benar:
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- ================= TAB ================= --}}
        <nav class="fl-tabs">
            <a href="?tab=kalender" data-tab="kalender" class="{{ $tab === 'kalender' ? 'on' : '' }}">🗓 Kalender</a>
            <a href="?tab=kelas" data-tab="kelas" class="{{ $tab === 'kelas' ? 'on' : '' }}">🎾 Kelas<em>{{ $classes->count() }}</em></a>
            <a href="?tab=lokasi" data-tab="lokasi" class="{{ $tab === 'lokasi' ? 'on' : '' }}">📍 Lokasi<em>{{ $locations->count() }}</em></a>
            <a href="?tab=daftar" data-tab="daftar" class="{{ $tab === 'daftar' ? 'on' : '' }}">☰ Daftar</a>
        </nav>

                {{-- ================= TAB KALENDER ================= --}}
        <section class="fl-panel {{ $tab === 'kalender' ? 'on' : '' }}" id="panel-kalender">

            <div class="fl-stats">
                <div class="fl-stat"><span class="fl-ic" style="background:#f2ffc2">🗓</span><div><small>Jadwal bulan ini</small><b>{{ $stats['schedules'] }}</b></div></div>
                <div class="fl-stat"><span class="fl-ic" style="background:#e0f2fe">👥</span><div><small>Total peserta</small><b>{{ $stats['participants'] }}</b></div></div>
                <div class="fl-stat"><span class="fl-ic" style="background:#dcfce7">📈</span><div><small>Rata-rata terisi</small><b>{{ $stats['fill'] }}%</b></div></div>
                <div class="fl-stat"><span class="fl-ic" style="background:#ffe4e6">🔥</span><div><small>Jadwal penuh</small><b>{{ $stats['full'] }}</b></div></div>
            </div>

            <div class="fl-legend">
                @foreach($classes as $class)
                    <span><i style="background:{{ $class->color }}"></i>{{ $class->name }}</span>
                @endforeach
                <span><i style="background:#e5484d;border-radius:50%"></i>Ada jadwal</span>
            </div>

            <div class="fl-layout">
                <div class="fl-card">
                    <div class="fl-monthbar">
                        <h2>{{ $month->locale('id')->translatedFormat('F') }} <span>{{ $month->year }}</span></h2>
                        <div class="fl-navs">
                            <a class="fl-btn" href="?tab=kalender&month={{ $month->copy()->subMonth()->format('Y-m') }}">◀</a>
                            <a class="fl-btn fl-btn-dark" href="?tab=kalender">Hari ini</a>
                            <a class="fl-btn" href="?tab=kalender&month={{ $month->copy()->addMonth()->format('Y-m') }}">▶</a>
                        </div>
                    </div>

                    <div class="fl-dow">
                        <div>SEN</div><div>SEL</div><div>RAB</div><div>KAM</div><div>JUM</div><div>SAB</div><div>MIN</div>
                    </div>

                    @php
                        $byDate = $calendarData->groupBy('date');
                    @endphp

                    <div class="fl-grid">
                        @for($day = $gridStart->copy(); $day->lte($gridEnd); $day->addDay())
                            @php
                                $key   = $day->format('Y-m-d');
                                $items = $byDate->get($key, collect());
                                $cellClass = ['fl-day'];
                                if ($day->month !== $month->month) $cellClass[] = 'other';
                                if ($day->isSunday()) $cellClass[] = 'sun';
                                if ($key === $today->format('Y-m-d')) $cellClass[] = 'today';
                                if ($key < $today->format('Y-m-d')) $cellClass[] = 'past';
                                if ($items->isNotEmpty()) $cellClass[] = 'has';
                            @endphp

                            <button type="button" class="{{ implode(' ', $cellClass) }}" data-date="{{ $key }}">
                                <div class="n">{{ $day->day }}</div>

                                @if($items->isNotEmpty())
                                    <span class="fl-badge">{{ $items->count() }}</span>

                                    <div class="fl-pills">
                                        @foreach($items->take(2) as $item)
                                            <div class="fl-pill" style="background:{{ $item['color'] }}1f;color:{{ $item['color'] }};border-color:{{ $item['color'] }}">
                                                <b>{{ $item['start'] }}</b> {{ $item['class'] }}
                                            </div>
                                        @endforeach
                                        @if($items->count() > 2)
                                            <div class="fl-more">+{{ $items->count() - 2 }} lagi</div>
                                        @endif
                                    </div>

                                    <div class="fl-dots">
                                        @foreach($items as $item)
                                            <i style="background:{{ $item['color'] }}"></i>
                                        @endforeach
                                    </div>
                                @endif
                            </button>
                        @endfor
                    </div>
                </div>

                {{-- Panel kanan: diisi JavaScript saat tanggal diklik --}}
                <div class="fl-card fl-side">
                    <div class="fl-sidehead" style="background-image:url('{{ asset('images/hero-tenis.png') }}')">
                        <div>
                            <small id="sideCount">Klik tanggal di kalender</small>
                            <h3 id="sideTitle">Pilih tanggal</h3>
                        </div>
                    </div>
                    <div class="fl-sidebody">
                        <div id="sideList"><div class="fl-empty">Tanggal merah = ada jadwal.</div></div>
                        <button type="button" id="sideAdd" class="fl-btn fl-btn-dark" style="width:100%">＋ Tambah jadwal di tanggal ini</button>
                    </div>
                </div>
            </div>
        </section>

                {{-- ================= TAB KELAS ================= --}}
        <section class="fl-panel {{ $tab === 'kelas' ? 'on' : '' }}" id="panel-kelas">
            <div class="fl-kgrid">
                @foreach($classes as $class)
                    <div class="fl-kc" style="border-top-color:{{ $class->color }}">
                        <h3>
                            <i style="background:{{ $class->color }}"></i>{{ $class->name }}
                            @unless($class->is_active)<span class="fl-off">NONAKTIF</span>@endunless
                        </h3>
                        <div class="fl-ty">{{ $class->type }}</div>
                        <p>{{ \Illuminate\Support\Str::limit($class->description, 110) ?: 'Belum ada deskripsi.' }}</p>
                        <div class="fl-nums">
                            <div><small>Harga/sesi</small><b>Rp{{ number_format($class->price, 0, ',', '.') }}</b></div>
                            <div><small>Kapasitas</small><b>{{ $class->capacity }} org</b></div>
                            <div><small>Jadwal</small><b>{{ $monthCountByClass->get($class->id, 0) }} bln ini</b></div>
                        </div>
                        <div class="fl-krow">
                            <button type="button" class="fl-btn" data-edit-class="{{ json_encode($class->only(['id', 'name', 'type', 'description', 'price', 'capacity', 'color'])) }}">✏️ Edit</button>
                            <form action="{{ route('admin.classes.destroy', $class->id) }}" method="POST"
                                  onsubmit="return confirm(@js('Hapus kelas ' . $class->name . '?'))">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="fl-btn fl-btn-danger" style="flex:0 0 46px">🗑</button>
                            </form>
                        </div>
                    </div>
                @endforeach

                <button type="button" class="fl-kadd" id="addClassBtn">
                    <b>＋</b>Tambah kelas baru
                    <span style="font-size:12px;font-weight:600">nama, jenis, harga, kapasitas, warna</span>
                </button>
            </div>
        </section>

        {{-- ================= TAB LOKASI ================= --}}
        <section class="fl-panel {{ $tab === 'lokasi' ? 'on' : '' }}" id="panel-lokasi">
            @forelse($locations as $location)
                <div class="fl-lrow">
                    <span class="fl-pin">📍</span>
                    <div class="t">
                        <b>{{ $location->name }}</b>
                        <small>
                            {{ $location->address }}
                            @if($location->google_maps_link)
                                · <a href="{{ $location->google_maps_link }}" target="_blank" style="color:#4a7a00;font-weight:700">Google Maps ↗</a>
                            @endif
                        </small>
                    </div>
                    <span style="font-size:12.5px;color:#5b625b;font-weight:700">{{ $monthCountByLocation->get($location->id, 0) }} jadwal bulan ini</span>
                    @if($location->is_active)
                        <span class="fl-on-badge">AKTIF</span>
                    @else
                        <span class="fl-off-badge">NONAKTIF</span>
                    @endif
                    <button type="button" class="fl-btn" data-edit-location="{{ json_encode($location->only(['id', 'name', 'address', 'google_maps_link', 'is_active'])) }}">✏️ Edit</button>
                    <form action="{{ route('admin.locations.destroy', $location->id) }}" method="POST"
                          onsubmit="return confirm(@js('Hapus lokasi ' . $location->name . '?'))">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="fl-btn fl-btn-danger">🗑</button>
                    </form>
                </div>
            @empty
                <div class="fl-card fl-empty">Belum ada lokasi.</div>
            @endforelse

            <button type="button" class="fl-btn fl-btn-lime" id="addLocationBtn" style="margin-top:6px">＋ Tambah lokasi baru</button>
        </section>

        {{-- ================= TAB DAFTAR (tabel lama) ================= --}}
        <section class="fl-panel {{ $tab === 'daftar' ? 'on' : '' }}" id="panel-daftar">
            <div class="fl-card">
                <form action="{{ route('admin.schedules.index') }}" method="GET" class="booking-search">
                    <input type="hidden" name="tab" value="daftar">
                    @if ($showHistory)
                        <input type="hidden" name="riwayat" value="1">
                    @endif
                    <div class="search-box">
                        <input type="text" name="search" placeholder="Cari nama kelas, lokasi, atau tanggal..." value="{{ request('search') }}">
                    </div>
                    <button type="submit">Cari</button>
                    <a href="?tab=daftar">Reset</a>
                </form>

                <div class="table-toolbar">
                    <p class="booking-total">
                        Menampilkan {{ $schedules->count() }} dari {{ $schedules->total() }}
                        {{ $showHistory ? 'jadwal yang sudah lewat' : 'jadwal aktif' }}
                        ·
                        @if ($showHistory)
                            <a href="?tab=daftar" class="history-link">← Kembali ke jadwal aktif</a>
                        @else
                            <a href="?tab=daftar&riwayat=1" class="history-link">Lihat riwayat (sudah lewat)</a>
                        @endif
                    </p>

                    {{-- Hapus massal. Kotak centang di tabel terhubung lewat atribut form="scheduleBulkForm". --}}
                    <form id="scheduleBulkForm" action="{{ route('admin.schedules.bulk-destroy') }}" method="POST" class="bulk-bar">
                        @csrf
                        @method('DELETE')
                        <span id="scheduleBulkCount">0 dipilih</span>
                        <button type="submit" id="scheduleBulkDelete" disabled>Hapus terpilih</button>
                    </form>
                </div>

                <div class="fl-table-wrap">
                    <table class="fl-table">
                        <thead>
                            <tr>
                                <th class="col-check">
                                    <input type="checkbox" id="scheduleCheckAll" title="Pilih semua di halaman ini">
                                </th>
                                <th>No.</th>
                                <th>Tanggal</th>
                                <th>Kelas</th>
                                <th>Jam</th>
                                <th>Lokasi</th>
                                <th>Kapasitas</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($schedules as $schedule)
                                <tr>
                                    <td class="col-check">
                                        <input type="checkbox" name="ids[]" value="{{ $schedule->id }}" form="scheduleBulkForm" class="schedule-check">
                                    </td>
                                    <td>{{ $schedules->firstItem() + $loop->index }}</td>
                                    <td>{{ $schedule->schedule_date->format('d M Y') }}</td>
                                    <td>{{ $schedule->tennisClass->name ?? '-' }}</td>
                                    <td>{{ substr($schedule->start_time, 0, 5) }} - {{ substr($schedule->end_time, 0, 5) }}</td>
                                    <td>{{ $schedule->location->name ?? '-' }}</td>
                                    <td>
                                        {{ (int) $schedule->booked_participants }} / {{ $schedule->capacity }} peserta
                                        @if ($schedule->rackets > 0)
                                            <br><small>🎾 {{ $schedule->racketsUsed() }}/{{ $schedule->rackets }} raket</small>
                                        @endif
                                    </td>
                                    <td>{{ $schedule->is_available ? 'Available' : 'Unavailable' }}</td>
                                    <td style="white-space:nowrap">
                                        <a href="{{ route('admin.schedules.edit', $schedule->id) }}" class="fl-btn">Edit</a>

                                        @php
                                            $activeCount = $schedule->bookingsMany()
                                                ->where('bookings.status', '!=', 'cancelled')
                                                ->count();
                                            $isUpcoming = $schedule->schedule_date->isToday() || $schedule->schedule_date->isFuture();
                                            $confirmText = ($isUpcoming && $activeCount > 0)
                                                ? "Jadwal ini masih dipakai {$activeCount} booking aktif yang BELUM berlangsung. Data booking & pembayaran tetap tersimpan, tapi member perlu dihubungi untuk reschedule/refund. Tetap hapus jadwal ini?"
                                                : 'Yakin ingin menghapus jadwal ini?';
                                        @endphp

                                        <form action="{{ route('admin.schedules.destroy', $schedule->id) }}" method="POST"
                                              style="display:inline" onsubmit="return confirm(@js($confirmText))">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="fl-btn fl-btn-danger">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="9" style="text-align:center;padding:35px;color:#888">Belum ada jadwal latihan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="booking-pagination">
                    <div>Halaman {{ $schedules->currentPage() }} dari {{ $schedules->lastPage() }}</div>
                    <div>{{ $schedules->links('pagination::simple-tailwind') }}</div>
                </div>
            </div>
        </section>

    </main>
</div>

{{-- ================= JENDELA: DETAIL JADWAL ================= --}}
<div class="fl-overlay fl" id="detailModal">
    <div class="fl-modal">
        <div class="fl-mhead" style="background-image:url('{{ asset('images/hero-tenis.png') }}')">
            <button type="button" class="fl-x" data-close>✕</button>
            <div>
                <span class="fl-tag" id="dTag">Detail jadwal</span>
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
                    <span><small>Waktu</small><b id="dTime"></b><small id="dStatus"></small></span>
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

            <div class="fl-sec"><span id="dPeopleTitle">Peserta</span><span id="dPaid" style="color:#3f7a00"></span></div>
            <div class="fl-ppl" id="dPeople"></div>

            <div class="fl-acts">
                <a class="fl-btn" id="dEdit">✏️ Edit</a>
                <button type="button" class="fl-btn" id="dDuplicate">⧉ Duplikat</button>
                <form method="POST" id="dDeleteForm">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="fl-btn fl-btn-danger">🗑 Hapus</button>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- ================= JENDELA: TAMBAH / EDIT KELAS ================= --}}
@php
    $palette = ['#22c55e', '#a855f7', '#f59e0b', '#3b82f6', '#ef4444', '#ec4899', '#14b8a6', '#111827'];
@endphp
<div class="fl-overlay fl" id="classModal">
    <div class="fl-modal">
        <form method="POST" action="{{ route('admin.classes.store') }}" class="fl-mbody" id="classForm"
              data-store="{{ route('admin.classes.store') }}" data-update="{{ url('admin/classes') }}">
            @csrf
            <input type="hidden" name="_method" value="POST" id="classMethod">
            <input type="hidden" name="form_name" value="kelas">
            <input type="hidden" name="edit_id" value="{{ old('edit_id') }}">

            <div class="fl-mtitle"><h2 id="classTitle">＋ Kelas baru</h2><button type="button" class="fl-x" data-close>✕</button></div>

            <div class="fl-two">
                <div class="fl-f"><label>Nama kelas</label><input class="fl-inp" name="name" required maxlength="255" value="{{ old('name') }}"></div>
                <div class="fl-f">
                    <label>Jenis</label>
                    <select class="fl-inp" name="type" required>
                        <option value="regular" @selected(old('type') === 'regular')>Regular</option>
                        <option value="private" @selected(old('type') === 'private')>Private</option>
                    </select>
                </div>
            </div>

            <div class="fl-f"><label>Deskripsi <span>(opsional)</span></label><textarea class="fl-inp" name="description">{{ old('description') }}</textarea></div>

            <div class="fl-two">
                <div class="fl-f"><label>Harga per sesi (Rp)</label><input class="fl-inp" type="number" name="price" min="0" required value="{{ old('price') }}"></div>
                <div class="fl-f"><label>Kapasitas default</label><input class="fl-inp" type="number" name="capacity" min="1" required value="{{ old('capacity', 6) }}"></div>
            </div>

            <div class="fl-f">
                <label>Warna di kalender</label>
                <div class="fl-colors">
                    @foreach($palette as $color)
                        <label><input type="radio" name="color" value="{{ $color }}" @checked(old('color', '#22c55e') === $color)><i style="background:{{ $color }}"></i></label>
                    @endforeach
                </div>
            </div>

            <div class="fl-formbtns">
                <button type="button" class="fl-btn" data-close>Batal</button>
                <button type="submit" class="fl-btn fl-btn-lime">Simpan kelas</button>
            </div>
        </form>
    </div>
</div>

{{-- ================= JENDELA: TAMBAH / EDIT LOKASI ================= --}}
<div class="fl-overlay fl" id="locationModal">
    <div class="fl-modal">
        <form method="POST" action="{{ route('admin.locations.store') }}" class="fl-mbody" id="locationForm"
              data-store="{{ route('admin.locations.store') }}" data-update="{{ url('admin/locations') }}">
            @csrf
            <input type="hidden" name="_method" value="POST" id="locationMethod">
            <input type="hidden" name="form_name" value="lokasi">
            <input type="hidden" name="edit_id" value="{{ old('edit_id') }}">

            <div class="fl-mtitle"><h2 id="locationTitle">＋ Lokasi baru</h2><button type="button" class="fl-x" data-close>✕</button></div>

            <div class="fl-f"><label>Nama lokasi</label><input class="fl-inp" name="name" required maxlength="255" value="{{ old('name') }}"></div>
            <div class="fl-f"><label>Alamat</label><textarea class="fl-inp" name="address" required>{{ old('address') }}</textarea></div>
            <div class="fl-f"><label>Link Google Maps</label><input class="fl-inp" type="url" name="google_maps_link" required placeholder="https://maps.app.goo.gl/..." value="{{ old('google_maps_link') }}"></div>
            <div class="fl-f"><label class="fl-check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', '1'))> Lokasi aktif</label></div>

            <div class="fl-formbtns">
                <button type="button" class="fl-btn" data-close>Batal</button>
                <button type="submit" class="fl-btn fl-btn-lime">Simpan lokasi</button>
            </div>
        </form>
    </div>
</div>

{{-- ================= JENDELA: TAMBAH JADWAL ================= --}}
<div class="fl-overlay fl" id="scheduleModal">
    <div class="fl-modal">
        <div class="fl-mhead" style="height:140px;background-image:url('{{ asset('images/dashboard-hero.png') }}')">
            <button type="button" class="fl-x" data-close>✕</button>
            <div>
                <span class="fl-tag" style="background:var(--fl-lime);color:#111">＋ Tambah jadwal</span>
                <h2 id="sTitle">Jadwal baru</h2>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.schedules.store') }}" class="fl-mbody" id="scheduleForm">
            @csrf
            <input type="hidden" name="form_name" value="jadwal">

            <div class="fl-two">
                <div class="fl-f">
                    <label>Tanggal</label>
                    <input class="fl-inp" type="date" name="schedule_date" required min="{{ $today->format('Y-m-d') }}" value="{{ old('schedule_date') }}">
                </div>
                <div class="fl-f">
                    <label>Lokasi</label>
                    <select class="fl-inp" name="location_id" required>
                        @foreach($locations->where('is_active', true) as $location)
                            <option value="{{ $location->id }}" @selected(old('location_id') == $location->id)>{{ $location->name }}</option>
                        @endforeach
                    </select>
                    <div class="fl-hint">Lokasi belum ada? <button type="button" class="fl-link" id="sNewLocation">＋ Tambah lokasi</button></div>
                </div>
            </div>

            <div class="fl-f">
                <label>Kelas</label>
                <div class="fl-choices">
                    @foreach($classes->where('is_active', true) as $class)
                        <label>
                            <input type="radio" name="class_id" value="{{ $class->id }}" required
                                   data-capacity="{{ $class->capacity }}" data-regular="{{ stripos($class->name, 'regular') !== false ? 1 : 0 }}"
                                   @checked(old('class_id') == $class->id)>
                            <span><i style="background:{{ $class->color }}"></i>{{ $class->name }}</span>
                        </label>
                    @endforeach
                    <button type="button" class="fl-choice-new" id="sNewClass">＋ Kelas baru</button>
                </div>
            </div>

            <div class="fl-f">
                <label>Jam mulai <span>· selesai otomatis +2 jam</span></label>
                <div class="fl-times">
                    @foreach(['06:00', '07:00', '08:00', '14:00', '15:00', '16:00', '17:00', '19:00'] as $time)
                        <button type="button" data-time="{{ $time }}">{{ $time }}</button>
                    @endforeach
                    <input class="fl-inp" type="time" name="start_time" required value="{{ old('start_time') }}" style="width:auto">
                </div>
                <div class="fl-hint" id="sTimeHint">Pilih jam, atau ketik jam lain di kotak paling kanan.</div>
            </div>

            <div class="fl-check-box" id="sConflict"></div>

            <div class="fl-two">
                <div class="fl-f">
                    <label>Kapasitas</label>
                    <div class="fl-stepper">
                        <button type="button" data-step="-1">−</button>
                        <input class="fl-inp" type="number" name="capacity" min="1" max="100" required value="{{ old('capacity', 6) }}">
                        <button type="button" data-step="1">＋</button>
                    </div>
                    <div class="fl-hint" id="sCapHint">orang</div>
                </div>
                <div class="fl-f">
                    <label>Catatan <span>(opsional)</span></label>
                    <input class="fl-inp" name="note" maxlength="1000" placeholder="Contoh: bawa raket sendiri" value="{{ old('note') }}">
                </div>
            </div>

            <div class="fl-f">
                <label>🎾 Raket pinjaman dari coach</label>
                <input class="fl-inp" type="number" name="rackets" min="0" max="100" value="{{ old('rackets', 0) }}" style="max-width:140px">
                <div class="fl-hint">Jumlah raket yang coach bawa untuk dipinjamkan di jadwal ini. Isi 0 kalau tidak ada.</div>
            </div>

            <div class="fl-toggle">
                <div>
                    <b>🔁 Ulangi tiap minggu</b>
                    <div class="fl-hint" id="sRepeatHint">Buat jadwal yang sama di minggu-minggu berikutnya</div>
                </div>
                <select class="fl-inp" name="repeat_weeks" style="width:auto">
                    <option value="1">Tidak</option>
                    @foreach(range(2, 12) as $weeks)
                        <option value="{{ $weeks }}" @selected(old('repeat_weeks') == $weeks)>{{ $weeks }} minggu</option>
                    @endforeach
                </select>
            </div>
            <div class="fl-weeks" id="sWeeks"></div>

            <div class="fl-formbtns">
                <button type="button" class="fl-btn" data-close>Batal</button>
                <button type="submit" class="fl-btn fl-btn-lime" id="sSubmit">Simpan jadwal</button>
            </div>
        </form>
    </div>
</div>

<script>
// Data semua jadwal di kalender (dikirim dari ClassScheduleController@index).
const SCHEDULES = @json($calendarData);
const TODAY = @json($today->format('Y-m-d'));
const DAYS = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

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

/* ---------- Pindah tab tanpa reload ---------- */
document.querySelectorAll('.fl-tabs a').forEach(link => {
    link.addEventListener('click', event => {
        event.preventDefault();
        const tab = link.dataset.tab;
        document.querySelectorAll('.fl-tabs a').forEach(a => a.classList.toggle('on', a === link));
        document.querySelectorAll('.fl-panel').forEach(p => p.classList.toggle('on', p.id === 'panel-' + tab));
        const url = new URL(location.href);
        url.searchParams.set('tab', tab);
        history.replaceState(null, '', url);
    });
});

/* ---------- Tab Daftar: pilih banyak jadwal lalu hapus sekaligus ---------- */
(function () {
    const checkAll = document.getElementById('scheduleCheckAll');
    const boxes = document.querySelectorAll('.schedule-check');
    const form = document.getElementById('scheduleBulkForm');
    const count = document.getElementById('scheduleBulkCount');
    const button = document.getElementById('scheduleBulkDelete');

    if (!checkAll || !form) return;

    function refresh() {
        const total = document.querySelectorAll('.schedule-check:checked').length;

        count.textContent = total + ' dipilih';
        button.disabled = total === 0;
        form.classList.toggle('active', total > 0);
        form.dataset.confirm = 'Hapus ' + total + ' jadwal terpilih? Data booking & pembayaran tetap tersimpan.';
        checkAll.checked = total > 0 && total === boxes.length;
        checkAll.indeterminate = total > 0 && total < boxes.length;

        boxes.forEach(box => box.closest('tr').classList.toggle('is-selected', box.checked));
    }

    checkAll.addEventListener('change', () => {
        boxes.forEach(box => { box.checked = checkAll.checked; });
        refresh();
    });

    boxes.forEach(box => box.addEventListener('change', refresh));
    refresh();
})();

/* ---------- Jendela buka / tutup ---------- */
function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModals() { document.querySelectorAll('.fl-overlay').forEach(m => m.classList.remove('open')); }

document.querySelectorAll('[data-close]').forEach(btn => btn.addEventListener('click', closeModals));
document.querySelectorAll('.fl-overlay').forEach(overlay => {
    overlay.addEventListener('click', event => { if (event.target === overlay) closeModals(); });
});
document.addEventListener('keydown', event => { if (event.key === 'Escape') closeModals(); });

/* ---------- Klik tanggal → panel kanan ---------- */
function showDay(date) {
    document.querySelectorAll('.fl-day').forEach(d => d.classList.toggle('sel', d.dataset.date === date));

    const items = SCHEDULES.filter(s => s.date === date);
    document.getElementById('sideTitle').textContent = niceDate(date);
    document.getElementById('sideCount').textContent = items.length ? items.length + ' jadwal · klik untuk detail' : 'Tidak ada jadwal';
    document.getElementById('sideAdd').dataset.date = date;

    document.getElementById('sideList').innerHTML = items.length
        ? items.map(s => {
            const left = s.capacity - s.booked;
            const chip = !s.available ? ['DITUTUP', '#eee', '#777']
                : left <= 0 ? ['PENUH', '#ffe3e3', '#d33']
                : [left + ' SLOT', s.color + '22', s.color];
            return `<button type="button" class="fl-sess" style="border-left:5px solid ${s.color}" data-id="${s.id}">
                <div class="fl-sess-top"><span>${esc(s.class)}</span><span class="fl-chip" style="background:${chip[1]};color:${chip[2]}">${chip[0]}</span></div>
                <div class="fl-meta">⏰ ${s.start}–${s.end} · 📍 ${esc(s.location)}</div>
                <div class="fl-bar"><span style="width:${Math.min(100, Math.round(s.booked / s.capacity * 100))}%;background:${s.color}"></span></div>
            </button>`;
        }).join('')
        : '<div class="fl-empty">Belum ada jadwal di tanggal ini.</div>';

    document.querySelectorAll('.fl-sess').forEach(btn => btn.addEventListener('click', () => showDetail(Number(btn.dataset.id))));
}

document.querySelectorAll('.fl-day').forEach(day => day.addEventListener('click', () => showDay(day.dataset.date)));

/* ---------- Klik jadwal → jendela detail ---------- */
function showDetail(id) {
    const s = SCHEDULES.find(item => item.id === id);
    if (!s) return;

    const left = Math.max(0, s.capacity - s.booked);
    const pct = Math.min(100, Math.round(s.booked / s.capacity * 100));

    document.getElementById('dTag').style.background = s.color;
    document.getElementById('dClass').textContent = s.class;
    document.getElementById('dWhen').textContent = '📅 ' + niceDate(s.date) + ' · ⏰ ' + s.start + '–' + s.end + ' WITA';
    document.getElementById('dLocation').textContent = s.location;

    const maps = document.getElementById('dMaps');
    maps.style.display = s.maps ? '' : 'none';
    if (s.maps) maps.href = s.maps;

    document.getElementById('dTimeIcon').style.background = s.color;
    document.getElementById('dTime').textContent = s.start + '–' + s.end + ' WITA';
    document.getElementById('dStatus').textContent = s.available ? 'Booking dibuka' : 'Booking ditutup';

    document.getElementById('dRing').style.background = `conic-gradient(${s.color} ${pct}%, #eef0ea 0)`;
    document.getElementById('dRingText').textContent = s.booked + '/' + s.capacity;
    document.getElementById('dLeft').textContent = left > 0 ? left + ' slot tersisa' : 'Kelas penuh';
    document.getElementById('dBooked').textContent = s.booked + ' dari ' + s.capacity + ' peserta sudah booking';
    document.getElementById('dSeats').innerHTML = Array.from({ length: s.capacity }, (_, i) =>
        `<i style="${i < s.booked ? 'background:' + s.color : ''}"></i>`).join('');

    const note = document.getElementById('dNote');
    note.style.display = s.note ? '' : 'none';
    note.textContent = s.note ? '📝 ' + s.note : '';

    // Raket pinjaman: berapa yang sudah dipinjam dari stok coach.
    const rackets = document.getElementById('dRackets');
    rackets.style.display = s.rackets > 0 ? '' : 'none';
    rackets.textContent = s.rackets > 0
        ? '🎾 Raket: ' + s.racketsUsed + ' dipinjam dari ' + s.rackets + ' · sisa ' + Math.max(0, s.rackets - s.racketsUsed)
        : '';

    const paidCount = s.people.filter(p => p.paid).length;
    document.getElementById('dPeopleTitle').textContent = 'Peserta (' + s.booked + ')';
    document.getElementById('dPaid').textContent = s.people.length ? paidCount + ' dari ' + s.people.length + ' booking lunas' : '';
    document.getElementById('dPeople').innerHTML = s.people.length
        ? s.people.map(p => `<div class="fl-p">
            <div class="fl-av">${esc(p.name.split(' ').map(w => w[0]).join('').slice(0, 2).toUpperCase())}</div>
            <div class="fl-who"><b>${esc(p.name)}</b><small>${p.participants} peserta · ${esc(p.package)}${p.rackets > 0 ? ' · 🎾 ' + p.rackets + ' raket' : ''}</small></div>
            <span class="fl-st ${p.paid ? 'paid' : 'pend'}">${p.paid ? 'PAID' : 'PENDING'}</span>
        </div>`).join('')
        : '<div class="fl-empty">Belum ada yang booking.</div>';

    document.getElementById('dEdit').href = s.edit_url;
        document.getElementById('dDuplicate').onclick = () => {
        closeModals();
        openScheduleForm({
            date: addDays(s.date, 7),
            class_id: s.class_id,
            location_id: s.location_id,
            start: s.start,
            capacity: s.capacity,
            rackets: s.rackets,
            note: s.note,
        });
    };

    const form = document.getElementById('dDeleteForm');
    form.action = s.delete_url;
    form.onsubmit = () => confirm(s.confirm);

    openModal('detailModal');
}

/* ---------- Jendela kelas (tambah / edit) ---------- */
function openClassForm(data) {
    const form = document.getElementById('classForm');
    const isEdit = Boolean(data);

    form.action = isEdit ? form.dataset.update + '/' + data.id : form.dataset.store;
    document.getElementById('classMethod').value = isEdit ? 'PUT' : 'POST';
    document.getElementById('classTitle').textContent = isEdit ? '✏️ Edit kelas' : '＋ Kelas baru';

    if (isEdit) {
        form.elements['edit_id'].value = data.id;
        form.elements['name'].value = data.name;
        form.elements['type'].value = data.type;
        form.elements['description'].value = data.description ?? '';
        form.elements['price'].value = Math.round(data.price);
        form.elements['capacity'].value = data.capacity;
        const radio = form.querySelector(`input[name=color][value="${data.color}"]`);
        if (radio) radio.checked = true;
    } else {
        form.reset();
        form.elements['edit_id'].value = '';
    }

    openModal('classModal');
}

document.getElementById('addClassBtn').addEventListener('click', () => openClassForm(null));
document.querySelectorAll('[data-edit-class]').forEach(btn =>
    btn.addEventListener('click', () => openClassForm(JSON.parse(btn.dataset.editClass))));

/* ---------- Jendela lokasi (tambah / edit) ---------- */
function openLocationForm(data) {
    const form = document.getElementById('locationForm');
    const isEdit = Boolean(data);

    form.action = isEdit ? form.dataset.update + '/' + data.id : form.dataset.store;
    document.getElementById('locationMethod').value = isEdit ? 'PUT' : 'POST';
    document.getElementById('locationTitle').textContent = isEdit ? '✏️ Edit lokasi' : '＋ Lokasi baru';

    if (isEdit) {
        form.elements['edit_id'].value = data.id;
        form.elements['name'].value = data.name;
        form.elements['address'].value = data.address;
        form.elements['google_maps_link'].value = data.google_maps_link ?? '';
        form.elements['is_active'].checked = Boolean(data.is_active);
    } else {
        form.reset();
        form.elements['edit_id'].value = '';
    }

    openModal('locationModal');
}

document.getElementById('addLocationBtn').addEventListener('click', () => openLocationForm(null));
document.querySelectorAll('[data-edit-location]').forEach(btn =>
    btn.addEventListener('click', () => openLocationForm(JSON.parse(btn.dataset.editLocation))));

/* ---------- Jendela tambah jadwal ---------- */
const scheduleForm = document.getElementById('scheduleForm');
const sField = name => scheduleForm.elements[name];

function addDays(ymd, days) {
    const [y, m, d] = ymd.split('-').map(Number);
    const date = new Date(y, m - 1, d + days);
    return date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0') + '-' + String(date.getDate()).padStart(2, '0');
}

function plusTwoHours(hhmm) {
    const [h, m] = hhmm.split(':').map(Number);
    return String((h + 2) % 24).padStart(2, '0') + ':' + String(m).padStart(2, '0');
}

// Cek bentrok dari data kalender yang sedang tampil (server tetap mengecek ulang saat simpan).
function refreshScheduleForm() {
    const date = sField('schedule_date').value;
    const start = sField('start_time').value;
    const locationId = Number(sField('location_id').value);
    const weeks = Number(sField('repeat_weeks').value);

    document.getElementById('sTitle').textContent = date ? niceDate(date) : 'Jadwal baru';

    // Jam yang sudah terpakai di lokasi & tanggal ini dicoret.
    document.querySelectorAll('.fl-times button').forEach(btn => {
        const t = btn.dataset.time;
        const used = SCHEDULES.some(s => s.date === date && s.location_id === locationId && s.start < plusTwoHours(t) && s.end > t);
        btn.classList.toggle('used', used);
        btn.classList.toggle('on', t === start);
    });

    document.getElementById('sTimeHint').textContent = start
        ? '⏰ ' + start + ' – ' + plusTwoHours(start) + ' WITA · jam yang dicoret sudah terpakai di lokasi ini'
        : 'Pilih jam, atau ketik jam lain di kotak paling kanan.';

    const box = document.getElementById('sConflict');
    if (date && start && locationId) {
        const clash = SCHEDULES.find(s => s.date === date && s.location_id === locationId && s.start < plusTwoHours(start) && s.end > start);
        box.className = 'fl-check-box ' + (clash ? 'bad' : 'good');
        box.textContent = clash
            ? '⚠️ Bentrok dengan ' + clash.class + ' (' + clash.start + '–' + clash.end + ') di lokasi ini.'
            : '✅ Lokasi & jam ini kosong, tidak bentrok dengan jadwal lain.';
    } else {
        box.className = 'fl-check-box';
        box.textContent = '';
    }

    // Kapasitas: kelas Regular maksimal 6.
    const picked = scheduleForm.querySelector('input[name=class_id]:checked');
    const isRegular = picked && picked.dataset.regular === '1';
    sField('capacity').max = isRegular ? 6 : 100;
    document.getElementById('sCapHint').textContent = isRegular ? 'orang (kelas Regular maks 6)' : 'orang';

    // Daftar tanggal kalau diulang.
    const list = [];
    for (let i = 0; date && i < weeks; i++) list.push(addDays(date, i * 7));
    document.getElementById('sWeeks').innerHTML = weeks > 1
        ? list.map(d => '<span>' + niceDate(d).split(', ')[0].slice(0, 3) + ' ' + niceDate(d, false).split(' ').slice(0, 2).join(' ') + '</span>').join('')
        : '';
    document.getElementById('sSubmit').textContent = weeks > 1 ? 'Simpan ' + weeks + ' jadwal' : 'Simpan jadwal';
}

function openScheduleForm(prefill = {}) {
    scheduleForm.reset();
    if (prefill.date) sField('schedule_date').value = prefill.date;
    if (prefill.location_id) sField('location_id').value = prefill.location_id;
    if (prefill.start) sField('start_time').value = prefill.start;
    if (prefill.capacity) sField('capacity').value = prefill.capacity;
    if (prefill.rackets) sField('rackets').value = prefill.rackets;
    if (prefill.note) sField('note').value = prefill.note;
    if (prefill.class_id) {
        const radio = scheduleForm.querySelector(`input[name=class_id][value="${prefill.class_id}"]`);
        if (radio) radio.checked = true;
    }
    refreshScheduleForm();
    openModal('scheduleModal');
}

// Pilih kelas → kapasitas otomatis ikut kapasitas default kelas.
scheduleForm.querySelectorAll('input[name=class_id]').forEach(radio => radio.addEventListener('change', () => {
    sField('capacity').value = radio.dataset.regular === '1' ? Math.min(6, radio.dataset.capacity) : radio.dataset.capacity;
    refreshScheduleForm();
}));

document.querySelectorAll('.fl-times button').forEach(btn => btn.addEventListener('click', () => {
    sField('start_time').value = btn.dataset.time;
    refreshScheduleForm();
}));

document.querySelectorAll('.fl-stepper button').forEach(btn => btn.addEventListener('click', () => {
    const input = sField('capacity');
    const next = Number(input.value || 0) + Number(btn.dataset.step);
    input.value = Math.max(1, Math.min(Number(input.max), next));
}));

['schedule_date', 'start_time', 'location_id', 'repeat_weeks'].forEach(name =>
    sField(name).addEventListener('change', refreshScheduleForm));

document.getElementById('addScheduleBtn').addEventListener('click', () =>
    openScheduleForm({ date: document.querySelector('.fl-day.sel')?.dataset.date || TODAY }));
document.getElementById('sideAdd').addEventListener('click', event =>
    openScheduleForm({ date: event.currentTarget.dataset.date || TODAY }));

// Dari form jadwal langsung ke form kelas / lokasi baru.
document.getElementById('sNewClass').addEventListener('click', () => { closeModals(); openClassForm(null); });
document.getElementById('sNewLocation').addEventListener('click', () => { closeModals(); openLocationForm(null); });
    
/* ---------- Saat halaman dibuka ---------- */
// Pilih hari ini (kalau ada di bulan ini), atau tanggal pertama yang punya jadwal.
const firstDate = document.querySelector(`.fl-day[data-date="${TODAY}"]:not(.other)`)?.dataset.date
    || document.querySelector('.fl-day.has:not(.other)')?.dataset.date;
if (firstDate) showDay(firstDate);

// Kalau simpan kelas/lokasi gagal (ada error), buka lagi jendelanya dengan isian sebelumnya.
function reopenForm(formId, methodId, modalId, editId) {
    const form = document.getElementById(formId);
    form.action = editId ? form.dataset.update + '/' + editId : form.dataset.store;
    document.getElementById(methodId).value = editId ? 'PUT' : 'POST';
    openModal(modalId);
}

@if($errors->any() && old('form_name') === 'kelas')
    reopenForm('classForm', 'classMethod', 'classModal', @json(old('edit_id')));
@elseif($errors->any() && old('form_name') === 'lokasi')
    reopenForm('locationForm', 'locationMethod', 'locationModal', @json(old('edit_id')));
@elseif($errors->any() && old('form_name') === 'jadwal')
    refreshScheduleForm();
    openModal('scheduleModal');
@endif
</script>
<script src="{{ asset('js/keep-scroll.js') }}" defer></script>
</body>
</html>