<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassSchedule;
use App\Models\TennisClass;
use App\Models\TrainingLocation;
use App\Support\PushNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ClassScheduleController extends Controller
{
    public function index(Request $request)
    {
        // Tab yang dibuka: kalender (default), kelas, lokasi, atau daftar.
        $tab = in_array($request->query('tab'), ['kalender', 'kelas', 'lokasi', 'daftar'])
            ? $request->query('tab')
            : 'kalender';

        /* ---------- TAB DAFTAR (tabel lama) ---------- */
        $search = $request->input('search');

        $query = ClassSchedule::with(['tennisClass', 'location'])
            ->withSum([
                'bookingsMany as booked_participants' => fn ($q) => $q->where('bookings.status', '!=', 'cancelled'),
            ], 'participants');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('schedule_date', 'like', "%{$search}%")
                    ->orWhereHas('tennisClass', function ($class) use ($search) {
                        $class->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('location', function ($location) use ($search) {
                        $location->where('name', 'like', "%{$search}%");
                    });
            });
        }

        // Default: hanya jadwal yang belum selesai (atau selesai < 3 jam lalu).
        // ?riwayat=1 → tampilkan jadwal yang sudah lewat (riwayat yang punya booking).
        $showHistory = $request->boolean('riwayat');
        $cutoff = now('Asia/Makassar')->subHours(\App\Console\Commands\DeletePastSchedules::HOURS_AFTER_END);

        $upcoming = function ($q) use ($cutoff) {
            $q->whereDate('schedule_date', '>', $cutoff->toDateString())
                ->orWhere(function ($q) use ($cutoff) {
                    $q->whereDate('schedule_date', $cutoff->toDateString())
                        ->where('end_time', '>', $cutoff->format('H:i:s'));
                });
        };

        if ($showHistory) {
            $query->whereNot($upcoming)->latest('schedule_date')->orderByDesc('start_time');
        } else {
            $query->where($upcoming)->orderBy('schedule_date')->orderBy('start_time');
        }

        $schedules = $query->paginate(10)->withQueryString()->appends(['tab' => 'daftar']);

        /* ---------- TAB KALENDER ---------- */
        // Bulan yang ditampilkan, dari ?month=2026-12. Kalau kosong → bulan ini (WITA).
        $today = now('Asia/Makassar')->startOfDay();
        $month = $today->copy()->startOfMonth();

        if (preg_match('/^\d{4}-\d{2}$/', (string) $request->query('month'))) {
            $month = Carbon::createFromFormat('Y-m-d', $request->query('month') . '-01', 'Asia/Makassar')->startOfDay();
        }

        // Kotak kalender mulai Senin sebelum tanggal 1, sampai Minggu setelah akhir bulan.
        $gridStart = $month->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd   = $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY)->startOfDay();

        $calendarSchedules = ClassSchedule::with([
                'tennisClass',
                'location',
                'bookingsMany' => fn ($q) => $q->where('bookings.status', '!=', 'cancelled')->with('user'),
            ])
            ->whereDate('schedule_date', '>=', $gridStart->toDateString())
            ->whereDate('schedule_date', '<=', $gridEnd->toDateString())
            ->orderBy('schedule_date')
            ->orderBy('start_time')
            ->get();

        $calendarData = $calendarSchedules
            ->map(fn (ClassSchedule $schedule) => $this->calendarItem($schedule, $today))
            ->values();

        // Ringkasan bulan ini (hanya jadwal di dalam bulan, bukan sisa minggu bulan lain).
        $monthItems = $calendarData->filter(
            fn ($item) => substr($item['date'], 0, 7) === $month->format('Y-m')
        );

        $stats = [
            'schedules'    => $monthItems->count(),
            'participants' => $monthItems->sum('booked'),
            'fill'         => $monthItems->sum('capacity') > 0
                ? round($monthItems->sum('booked') / $monthItems->sum('capacity') * 100)
                : 0,
            'full'         => $monthItems->filter(fn ($item) => $item['booked'] >= $item['capacity'])->count(),
        ];

        /* ---------- TAB KELAS & LOKASI ---------- */
        $monthCountByClass = $monthItems->countBy('class_id');

        $classes = TennisClass::orderBy('name')->get();

        $locations = TrainingLocation::orderBy('name')->get();
        $monthCountByLocation = $monthItems->countBy('location_id');

        return view('admin.schedules.index', compact(
            'tab',
            'schedules',
            'showHistory',
            'month',
            'today',
            'gridStart',
            'gridEnd',
            'calendarData',
            'stats',
            'classes',
            'locations',
            'monthCountByClass',
            'monthCountByLocation'
        ));
    }

    /**
     * Data satu jadwal untuk kalender (dipakai JavaScript di halaman).
     */
    private function calendarItem(ClassSchedule $schedule, Carbon $today): array
    {
        $bookings = $schedule->bookingsMany;
        $booked   = (int) $bookings->sum('participants');

        $activeCount = $bookings->count();
        // Jadwal hari ini atau setelahnya = belum berlangsung.
        $isUpcoming  = $schedule->schedule_date->format('Y-m-d') >= $today->format('Y-m-d');

        return [
            'id'          => $schedule->id,
            'date'        => $schedule->schedule_date->format('Y-m-d'),
            'start'       => substr($schedule->start_time, 0, 5),
            'end'         => substr($schedule->end_time, 0, 5),
            'class_id'    => $schedule->class_id,
            'class'       => $schedule->tennisClass->name ?? '-',
            'color'       => $schedule->tennisClass->color ?? '#22c55e',
            'location_id' => $schedule->location_id,
            'location'    => $schedule->location->name ?? '-',
            'maps'        => $schedule->location->google_maps_link ?? null,
            'capacity'    => (int) $schedule->capacity,
            'booked'      => $booked,
            'rackets'     => (int) $schedule->rackets,
            'racketsUsed' => (int) $bookings->sum('rackets'),
            'available'   => (bool) $schedule->is_available,
            'note'        => $schedule->note,
            'people'      => $bookings->map(fn ($booking) => [
                'name'         => $booking->user->name ?? 'Member',
                'participants' => (int) $booking->participants,
                'rackets'      => (int) $booking->rackets,
                'package'      => TennisClass::PACKAGES[$booking->payment_method]['label'] ?? 'Booking',
                'paid'         => $booking->payment_status === 'paid',
            ])->values(),
            'edit_url'    => route('admin.schedules.edit', $schedule->id),
            'delete_url'  => route('admin.schedules.destroy', $schedule->id),
            'confirm'     => ($isUpcoming && $activeCount > 0)
                ? "Jadwal ini masih dipakai {$activeCount} booking aktif yang BELUM berlangsung. Data booking & pembayaran tetap tersimpan, tapi member perlu dihubungi untuk reschedule/refund. Tetap hapus jadwal ini?"
                : 'Yakin ingin menghapus jadwal ini?',
        ];
    }

    public function create()
    {
        // Form tambah jadwal sekarang ada di kalender halaman Schedules.
        return redirect()->route('admin.schedules.index', ['tab' => 'kalender']);
    }

        public function store(Request $request)
    {
        $validated = $request->validate([
            'class_id'      => 'required|exists:classes,id',
            'location_id'   => 'required|exists:training_locations,id',
            'schedule_date' => 'required|date|after_or_equal:today',
            'start_time'    => 'required|date_format:H:i',
            'capacity'      => 'required|integer|min:1|max:100',
            'rackets'       => 'nullable|integer|min:0|max:100',
            'note'          => 'nullable|string|max:1000',
            // Ulangi tiap minggu: 1 = tidak diulang, 2–12 = jumlah minggu.
            'repeat_weeks'  => 'nullable|integer|min:1|max:12',
        ]);

        // Kelas Regular maksimal 6 peserta.
        $tennisClass = TennisClass::findOrFail($validated['class_id']);

        if (stripos($tennisClass->name, 'regular') !== false
            && $validated['capacity'] > 6) {
            return back()
                ->withInput()
                ->withErrors([
                    'capacity' => 'Kapasitas kelas Regular maksimal 6 peserta.'
                ]);
        }

        // Setiap pertemuan berlangsung selama 2 jam.
        $start = Carbon::createFromFormat('H:i', $validated['start_time']);
        $startTime = $start->format('H:i:s');
        $endTime   = $start->copy()->addHours(2)->format('H:i:s');

        $weeks     = (int) ($validated['repeat_weeks'] ?? 1);
        $firstDate = Carbon::parse($validated['schedule_date']);

        $created = [];
        $skipped = [];

        DB::transaction(function () use ($validated, $weeks, $firstDate, $startTime, $endTime, &$created, &$skipped) {
            for ($i = 0; $i < $weeks; $i++) {
                $date = $firstDate->copy()->addWeeks($i);

                // Cegah jadwal bertabrakan di lokasi yang sama.
                $overlap = ClassSchedule::where('location_id', $validated['location_id'])
                    ->whereDate('schedule_date', $date->toDateString())
                    ->where('start_time', '<', $endTime)
                    ->where('end_time', '>', $startTime)
                    ->exists();

                if ($overlap) {
                    $skipped[] = $date->locale('id')->translatedFormat('d M');
                    continue;
                }

                ClassSchedule::create([
                    'class_id'      => $validated['class_id'],
                    'location_id'   => $validated['location_id'],
                    'schedule_date' => $date->toDateString(),
                    'start_time'    => $startTime,
                    'end_time'      => $endTime,
                    'capacity'      => $validated['capacity'],
                    'rackets'       => (int) ($validated['rackets'] ?? 0),
                    'note'          => $validated['note'] ?? null,
                    'is_available'  => true,
                ]);

                $created[] = $date->locale('id')->translatedFormat('d M');
            }
        });

        // Semua tanggal bentrok → tidak ada yang tersimpan.
        if (empty($created)) {
            return back()
                ->withInput()
                ->withErrors([
                    'start_time' => 'Jadwal tidak dapat disimpan karena waktu yang dipilih bertabrakan dengan jadwal lain pada lokasi yang sama. Silakan pilih waktu atau lokasi yang berbeda.'
                ]);
        }
        
        // Kabari member lewat notifikasi push (dikirim setelah halaman admin tampil).
        PushNotifier::toMembers(
            'Jadwal baru: ' . $tennisClass->name . ' 🎾',
            implode(', ', $created) . ' · ' . substr($startTime, 0, 5) . ' WITA. Yuk booking sebelum penuh!',
            route('member.classes')
        );

        $message = count($created) === 1
            ? 'Jadwal latihan berhasil ditambahkan!'
            : count($created) . ' jadwal berhasil ditambahkan (' . implode(', ', $created) . ').';

        $redirect = redirect()->route('admin.schedules.index', [
            'tab'   => 'kalender',
            'month' => $firstDate->format('Y-m'),
        ])->with('success', $message);

        if (! empty($skipped)) {
            $redirect->with('error', 'Dilewati karena bentrok di lokasi & jam yang sama: ' . implode(', ', $skipped) . '.');
        }

        return $redirect;
    }

    public function show(ClassSchedule $schedule)
    {
        return redirect()->route('admin.schedules.edit', $schedule);
    }

    public function edit(ClassSchedule $schedule)
    {
        $classes = TennisClass::where('is_active', true)->get();

        $locations = TrainingLocation::where('is_active', true)
            ->orWhere('id', $schedule->location_id)
            ->get();

        return view('admin.schedules.edit', compact(
            'schedule',
            'classes',
            'locations'
        ));
    }

    public function update(Request $request, ClassSchedule $schedule)
    {
        $validated = $request->validate([
            'class_id' => 'required|exists:classes,id',
            'location_id' => 'required|exists:training_locations,id',
            'schedule_date' => 'required|date',
            'start_time' => 'required|date_format:H:i',
            'capacity' => 'required|integer|min:1|max:100',
            'rackets' => 'nullable|integer|min:0|max:100',
            'note' => 'nullable|string|max:1000',
            'is_available' => 'required|boolean',
        ]);

        // Raket yang sudah dipinjam member tidak boleh "hilang" karena stok dikurangi.
        $validated['rackets'] = (int) ($validated['rackets'] ?? 0);
        $racketsUsed = $schedule->racketsUsed();

        if ($validated['rackets'] < $racketsUsed) {
            return back()
                ->withInput()
                ->withErrors([
                    'rackets' => "Sudah ada {$racketsUsed} raket yang dipinjam member di jadwal ini, jadi jumlah raket minimal {$racketsUsed}.",
                ]);
        }

        $tennisClass = TennisClass::findOrFail($validated['class_id']);

        if (stripos($tennisClass->name, 'regular') !== false
            && $validated['capacity'] > 6) {
            return back()
                ->withInput()
                ->withErrors([
                    'capacity' => 'Kapasitas kelas Regular maksimal 6 peserta.'
                ]);
        }

        $start = Carbon::createFromFormat(
            'H:i',
            $validated['start_time']
        );

        $end = $start->copy()->addHours(2);

        $validated['end_time'] = $end->format('H:i:s');

        $overlap = ClassSchedule::where(
            'location_id',
            $validated['location_id']
        )
        ->where('schedule_date', $validated['schedule_date'])
        ->where('id', '!=', $schedule->id)
        ->where('start_time', '<', $validated['end_time'])
        ->where('end_time', '>', $validated['start_time'])
        ->exists();

        if ($overlap) {
            return back()
                ->withInput()
                ->withErrors([
                    'start_time' => 'Jadwal tidak dapat disimpan karena waktu yang dipilih bertabrakan dengan jadwal lain pada lokasi yang sama. Silakan pilih waktu atau lokasi yang berbeda.'
                ]);
        }

        DB::transaction(function () use ($schedule, $validated) {
            $schedule->update($validated);

            // Booking yang menyimpan tanggal/jam jadwal ini ikut diperbarui,
            // supaya yang dilihat member dan admin tetap sama dengan jadwalnya.
            $schedule->bookings()->update([
                'booking_date' => $schedule->schedule_date->format('Y-m-d'),
                'booking_time' => $schedule->start_time,
            ]);
        });

        return redirect()
            ->route('admin.schedules.index')
            ->with('success', 'Jadwal berhasil diperbarui!');
    }

    public function destroy(ClassSchedule $schedule)
    {
        $warnings = $this->deleteSchedules(collect([$schedule]));

        // Kembali ke halaman & tab yang sedang dibuka (Daftar / Kalender, termasuk pencarian & halaman).
        return back()->with('success', 'Jadwal berhasil dihapus!' . $warnings);
    }

    /**
     * Hapus banyak jadwal sekaligus dari tab Daftar.
     */
    public function bulkDestroy(Request $request)
    {
        $data = $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer',
        ], [
            'ids.required' => 'Pilih minimal satu jadwal untuk dihapus.',
        ]);

        $schedules = ClassSchedule::whereIn('id', $data['ids'])->get();
        $warnings = $this->deleteSchedules($schedules);

        return back()->with('success', $schedules->count() . ' jadwal berhasil dihapus.' . $warnings);
    }

    /**
     * Hapus jadwal + lepas ikatan booking-nya (data booking & pembayaran TETAP disimpan).
     * Mengembalikan peringatan kalau ada jadwal mendatang yang masih dipakai booking aktif.
     */
    private function deleteSchedules($schedules): string
    {
        $affected = collect();

        foreach ($schedules as $schedule) {
            // Booking aktif yang memakai jadwal ini (per-pertemuan maupun paket).
            $activeBookingIds = $schedule->bookingsMany()
                ->where('bookings.status', '!=', 'cancelled')
                ->pluck('bookings.id')
                ->merge($schedule->bookings()->where('status', '!=', 'cancelled')->pluck('id'));

            $isUpcoming = $schedule->schedule_date->toDateString() >= now('Asia/Makassar')->toDateString();

            if ($isUpcoming) {
                $affected = $affected->merge($activeBookingIds);
            }

            DB::transaction(function () use ($schedule) {
                DB::table('booking_schedules')->where('schedule_id', $schedule->id)->delete();
                $schedule->delete();
            });
        }

        $affected = $affected->unique()->sort()->values();

        if ($affected->isEmpty()) {
            return '';
        }

        return ' Perhatian: jadwal yang dihapus dipakai booking aktif #'
            . $affected->implode(', #')
            . '. Data booking & pembayarannya tetap tersimpan. '
            . 'Hubungi member tersebut untuk reschedule atau refund.';
    }
}
