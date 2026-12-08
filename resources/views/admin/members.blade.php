
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Members | FORMLAB Admin</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
<div class="admin-container">

    @include('admin.partials.sidebar')


    <main class="main-content">
        <div class="topbar">
            <h1>Members Management</h1>
            <div class="admin-profile">Administrator</div>
        </div>

        <h2>All Members</h2>
        <p>View and monitor registered FORMLAB members.</p>
        
            <form action="/admin/members" method="GET" class="booking-search">

                <div class="search-box">
                    <input
                        type="text"
                        name="search"
                        placeholder="Cari nama atau email member..."
                        value="{{ request('search') }}"
                    >
                </div>

                <button type="submit">Cari</button>

                <a href="/admin/members">Reset</a>

            </form>

        @if (session('success'))
            <div class="notif-flash">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="notif-flash error">{{ $errors->first() }}</div>
        @endif

        <div class="table-toolbar">
            <p class="booking-total">
                Menampilkan {{ $members->count() }} dari {{ $members->total() }} member
            </p>

            {{-- Form hapus massal. Kotak centang di tabel terhubung lewat atribut form="bulkForm". --}}
            <form id="bulkForm" action="{{ route('admin.members.bulk-destroy') }}" method="POST" class="bulk-bar">
                @csrf
                @method('DELETE')
                <span id="bulkCount">0 dipilih</span>
                <button type="submit" id="bulkDelete" disabled>Hapus terpilih</button>
            </form>
        </div>

        <div class="booking-table">
            <table>
                <thead>
                    <tr>
                    <tr>
                        <th class="col-check">
                            <input type="checkbox" id="checkAll" title="Pilih semua di halaman ini">
                        </th>
                        <th>No.</th>
                        <th>Member Name</th>
                        <th>Email</th>
                        <th>Joined Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($members as $member)
                         <tr>
                            <td class="col-check">
                                <input type="checkbox" name="ids[]" value="{{ $member->id }}" form="bulkForm" class="row-check">
                            </td>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $member->name }}</td>
                            <td>{{ $member->email }}</td>
                            <td>{{ $member->created_at->format('d M Y') }}</td>
                            <td>
                                <form action="/admin/members/{{ $member->id }}"
                                    method="POST"
                                    onsubmit="return confirm('Are you sure you want to delete this member?');">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align:center;">
                                No members registered yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="booking-pagination">

            <div>
                Halaman {{ $members->currentPage() }}
                dari {{ $members->lastPage() }}
            </div>

            <div>
                {{ $members->links('pagination::simple-tailwind') }}
            </div>

        </div>

    </main>

</div>

<script>
// Pilih banyak member lalu hapus sekaligus.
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

    bulkForm.addEventListener('submit', function (event) {
        const total = document.querySelectorAll('.row-check:checked').length;

        if (! confirm('Hapus ' + total + ' member terpilih? Semua booking mereka juga ikut terhapus.')) {
            event.preventDefault();
        }
    });

    refresh();
});
</script>
</body>
</html>
