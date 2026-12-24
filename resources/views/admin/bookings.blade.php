<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookings | FORMLAB Admin</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="any">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ md5_file(public_path('css/admin.css')) }}">


    <style>
        
        .booking-filters {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
        }

        .booking-filters .search-box {
            flex: 1 1 260px;
        }

        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .badge-paid {
            background: #e5f9d0;
            color: #2f6b00;
        }

        .badge-pending {
            background: #fff4d6;
            color: #8a5a00;
        }

        .badge-failed {
            background: #fde2e2;
            color: #a12b2b;
        }

        .badge-gray {
            background: #eef0f3;
            color: #555555;
        }

        .cell-sub {
            display: block;
            margin-top: 3px;
            font-size: 12px;
            color: #888888;
        }

        .price {
            font-weight: 700;
            white-space: nowrap;
        }

        .reschedule-link {
            display: inline-block;
            margin: 6px 0;
            padding: 6px 12px;
            border: 1px solid #2e7d32;
            border-radius: 6px;
            color: #2e7d32;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
        }

        .reschedule-link:hover {
            background: #e8f5e9;
        }
        
    </style>
</head>
<body>

<div class="admin-container">

    @include('admin.partials.sidebar')

    <main class="main-content">

        <div class="topbar">
            <h1>Bookings Management</h1>
            @include('admin.partials.profile-chip')
        </div>

        <x-admin-hero
            kicker="BOOKINGS"
            title="All Bookings"
            text="Manage and monitor member bookings. Active bookings are on top, past or cancelled ones below."
            icon="📋"
            :chips="['Aktif di atas', 'Lewat / batal di bawah', 'Bisa reschedule']"
        />

        {{-- RINGKASAN --}}
        <div class="stats-grid">
            <div class="stat-card">
                <p>Total Bookings</p>
                <h2>{{ $summary['total'] }}</h2>
            </div>
            <div class="stat-card">
                <p>Confirmed</p>
                <h2>{{ $summary['active'] }}</h2>
            </div>
            <div class="stat-card">
                <p>Waiting for Payment</p>
                <h2>{{ $summary['waiting'] }}</h2>
            </div>
            <div class="stat-card">
                <p>Cancelled</p>
                <h2>{{ $summary['cancelled'] }}</h2>
            </div>
        </div>

        {{-- FILTER & SEARCH --}}
        <form action="/admin/bookings" method="GET" class="booking-search booking-filters">

            <div class="search-box">
                <input
                    type="text"
                    name="search"
                    placeholder="Cari nama member, kelas, atau tanggal..."
                    value="{{ request('search') }}"
                >
            </div>

            <select name="status">
                <option value="">Semua Status Booking</option>
                <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="confirmed" {{ request('status') == 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
            </select>

            <select name="payment_status">
                <option value="">Semua Pembayaran</option>
                <option value="unpaid" {{ request('payment_status') == 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                <option value="paid" {{ request('payment_status') == 'paid' ? 'selected' : '' }}>Paid</option>
            </select>

            <button type="submit">Cari</button>
            <a href="/admin/bookings">Reset</a>
        </form>

        @if (session('success'))
            <div class="notif-flash">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="notif-flash error">{{ $errors->first() }}</div>
        @endif

        <div class="table-toolbar">
            <p class="booking-total">
                Menampilkan {{ $bookings->count() }} dari {{ $bookings->total() }} booking
            </p>

            {{-- Form hapus massal. Kotak centang di tabel terhubung lewat atribut form="bulkForm". --}}
            <form id="bulkForm" action="{{ route('admin.bookings.bulk-destroy') }}" method="POST" class="bulk-bar">
                @csrf
                @method('DELETE')
                <span id="bulkCount">0 dipilih</span>
                <button type="submit" id="bulkDelete" disabled>Hapus terpilih</button>
            </form>
        </div>

        {{-- TABEL --}}
        <div class="booking-table">
            <table>
                <thead>
                    <tr>
                        <th class="col-check">
                            <input type="checkbox" id="checkAll" title="Pilih semua di halaman ini">
                        </th>
                        <th>No.</th>
                        <th>Member</th>
                        <th>Class &amp; Schedule</th>
                        <th>Participants</th>
                        <th>Price</th>
                        <th>Booking</th>
                        <th>Payment</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    @php $pastHeaderShown = false; @endphp

                    @forelse ($bookings as $booking)
                        @php
                            $bookingBadge = match ($booking->status) {
                                'confirmed'    => ['Confirmed', 'badge-paid'],
                                'pending'      => ['Pending', 'badge-pending'],
                                'cancelled'    => ['Cancelled', 'badge-failed'],
                                'needs_review' => ['Needs review', 'badge-failed'],
                                default        => [ucfirst((string) $booking->status), 'badge-gray'],
                            };

                            $paymentBadge = match ($booking->payment_status) {
                                'paid'    => ['Paid', 'badge-paid'],
                                'unpaid'  => ['Unpaid', 'badge-pending'],
                                'expired' => ['Expired', 'badge-failed'],
                                'cancelled' => ['Cancelled', 'badge-failed'],
                                default   => [ucfirst((string) $booking->payment_status), 'badge-gray'],
                            };
                        @endphp

                        @if ($booking->is_past && ! $pastHeaderShown)
                            <tr class="past-divider">
                                <td colspan="9">Sudah lewat / dibatalkan</td>
                            </tr>
                            @php $pastHeaderShown = true; @endphp
                        @endif

                        <tr class="{{ $booking->is_past ? 'is-past' : '' }}">
                            <td class="col-check">
                                <input type="checkbox" name="ids[]" value="{{ $booking->id }}" form="bulkForm" class="row-check">
                            </td>

                            <td>{{ $bookings->firstItem() + $loop->index }}</td>

                            <td>
                                {{ $booking->user->name ?? 'Unknown' }}
                                <span class="cell-sub">{{ $booking->user->email ?? '-' }}</span>
                            </td>

                            <td>
                                {{ $booking->class_name }}
                                <span class="cell-sub">
                                    Booking #{{ $booking->id }}
                                    · {{ $booking->booking_date }} {{ \Illuminate\Support\Str::of($booking->booking_time)->limit(5, '') }}
                                    @if ($booking->total_sessions > 1)
                                        · {{ $booking->total_sessions }} sessions
                                    @endif
                                </span>
                            </td>

                            <td>
                                {{ $booking->participants ?? 1 }}
                                @if ($booking->rackets > 0)
                                    <br><small>🎾 {{ $booking->rackets }} raket</small>
                                @endif
                            </td>

                            <td>
                                <span class="price">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</span>
                            </td>

                            <td>
                                <span class="badge {{ $bookingBadge[1] }}">{{ $bookingBadge[0] }}</span>
                            </td>

                            <td>
                                <span class="badge {{ $paymentBadge[1] }}">{{ $paymentBadge[0] }}</span>
                            </td>

                            <td>
                                <form action="{{ route('admin.bookings.update', $booking->id) }}" method="POST">
                                    @csrf
                                    @method('PUT')

                                    <select name="status">
                                        <option value="pending" {{ $booking->status == 'pending' ? 'selected' : '' }}>Pending</option>
                                        <option value="confirmed" {{ $booking->status == 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                                        <option value="cancelled" {{ $booking->status == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                    </select>

                                    <select name="payment_status">
                                        <option value="unpaid" {{ $booking->payment_status != 'paid' ? 'selected' : '' }}>Unpaid</option>
                                        <option value="paid" {{ $booking->payment_status == 'paid' ? 'selected' : '' }}>Paid</option>
                                    </select>

                                    <button type="submit">Update</button>
                                </form>

                                @if (! $booking->is_past)
                                    <a href="{{ route('admin.bookings.reschedule', $booking->id) }}" class="reschedule-link">
                                        Reschedule
                                    </a>
                                @endif

                                <form action="{{ route('admin.bookings.destroy', $booking->id) }}" method="POST"
                                    onsubmit="return confirm('Are you sure you want to delete this booking?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="text-align:center;">
                                No bookings available.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="booking-pagination">
            <div>
                Halaman {{ $bookings->currentPage() }}
                dari {{ $bookings->lastPage() }}
            </div>

            <div>
                {{ $bookings->links('pagination::simple-tailwind') }}
            </div>
        </div>

    </main>
</div>

<script>
// Pilih banyak booking lalu hapus sekaligus.
document.addEventListener('DOMContentLoaded', function () {
    const checkAll   = document.getElementById('checkAll');
    const rowChecks  = document.querySelectorAll('.row-check');
    const bulkForm   = document.getElementById('bulkForm');
    const bulkCount  = document.getElementById('bulkCount');
    const bulkDelete = document.getElementById('bulkDelete');

    function refresh() {
        const total = document.querySelectorAll('.row-check:checked').length;

        bulkCount.textContent = total + ' dipilih';
        bulkDelete.disabled = total === 0;
        bulkForm.classList.toggle('active', total > 0);
        bulkForm.dataset.confirm = 'Hapus ' + total + ' booking terpilih? Tindakan ini tidak bisa dibatalkan.';
        checkAll.checked = total > 0 && total === rowChecks.length;
        checkAll.indeterminate = total > 0 && total < rowChecks.length;

        rowChecks.forEach(function (box) {
            box.closest('tr').classList.toggle('is-selected', box.checked);
        });
    }

    checkAll.addEventListener('change', function () {
        rowChecks.forEach(function (box) {
            box.checked = checkAll.checked;
        });
        refresh();
    });

    rowChecks.forEach(function (box) {
        box.addEventListener('change', refresh);
    });

    refresh();
});
</script>

</body>
</html>