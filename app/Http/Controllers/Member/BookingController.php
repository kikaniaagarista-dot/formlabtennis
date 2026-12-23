<?php

namespace App\Http\Controllers\Member;

use App\Support\AdminNotifier;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\TennisClass;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\ClassSchedule;
use App\Models\PromoCode;
use App\Models\Waitlist;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    /** Batas booking belum dibayar per member (mencegah slot ditimbun). */
    public const MAX_UNPAID_BOOKINGS = 3;

    /**
     * Halaman Classes member: kalender semua jadwal kelas + daftar kelas.
     */
    public function classes()
    {
        $classes = TennisClass::where('is_active', true)->orderBy('name')->get();

        $today = now('Asia/Makassar')->startOfDay();

        // Jadwal kelas regular yang masih akan datang (kelas privat punya halaman sendiri).
        $schedules = ClassSchedule::with(['location', 'tennisClass'])
            ->withSum([
                'bookingsMany as booked_participants' => function ($query) {
                    $query->where('bookings.status', '!=', 'cancelled');
                }
            ], 'participants')
            ->whereIn('class_id', $classes->where('type', 'regular')->pluck('id'))
            ->where('is_available', true)
            ->whereDate('schedule_date', '>=', $today->toDateString())
            ->orderBy('schedule_date')
            ->orderBy('start_time')
            ->get();

        // Daftar tunggu: slot yang ditahan untuk orang lain & jumlah yang menunggu.
        $held = Waitlist::heldMap($schedules->pluck('id'), Auth::id());
        $waitCounts = Waitlist::countMap($schedules->pluck('id'));

        $calendarData = $schedules->map(fn (ClassSchedule $schedule) => [
            'id'        => $schedule->id,
            'date'      => $schedule->schedule_date->format('Y-m-d'),
            'start'     => substr($schedule->start_time, 0, 5),
            'end'       => substr($schedule->end_time, 0, 5),
            'waitCount' => $waitCounts[$schedule->id] ?? 0,
            'class_id'  => $schedule->class_id,
            'class'     => $schedule->tennisClass->name ?? '-',
            'color'     => $schedule->tennisClass->color ?? '#22c55e',
            'price'     => (int) ($schedule->tennisClass->price ?? 0),
            'location'  => $schedule->location->name ?? '-',
            'maps'      => $schedule->location->google_maps_link ?? null,
            'capacity'  => (int) $schedule->capacity,
            'remaining' => max(0, (int) $schedule->capacity - (int) $schedule->booked_participants - ($held[$schedule->id] ?? 0)),
            'note'      => $schedule->note,
            'book_url'  => route('member.booking.create', $schedule->class_id) . '?schedule=' . $schedule->id,
        ])->values();

        // Jumlah orang yang menunggu per kelas (untuk kartu kelas).
        $classWaitCounts = $calendarData->groupBy('class_id')->map(fn ($items) => $items->sum('waitCount'));

        // Jadwal kelas privat ikut tampil di kalender (booking tetap lewat WhatsApp admin).
        $privateIds = $classes->where('type', 'private')->pluck('id');

        $privateData = $privateIds->isEmpty() ? collect() : $this->privateSchedules($privateIds->all())
            ->map(fn (ClassSchedule $schedule) => [
                'id'        => $schedule->id,
                'date'      => $schedule->schedule_date->format('Y-m-d'),
                'start'     => substr($schedule->start_time, 0, 5),
                'end'       => substr($schedule->end_time, 0, 5),
                'waitCount' => 0,
                'class_id'  => $schedule->class_id,
                'class'     => $schedule->tennisClass->name ?? '-',
                'color'     => '#a78bfa',
                'price'     => (int) ($schedule->tennisClass->price ?? 0),
                'location'  => $schedule->location->name ?? '-',
                'maps'      => $schedule->location->google_maps_link ?? null,
                'capacity'  => (int) $schedule->capacity,
                'remaining' => (int) $schedule->capacity,
                'note'      => $schedule->note,
                'private'   => true,
                'book_url'  => \App\Support\Contact::whatsappUrl(self::privateWhatsappText($schedule)),
            ]);

        $calendarData = $calendarData->concat($privateData)
            ->sortBy(fn ($item) => $item['date'] . ' ' . $item['start'])
            ->values();

        return view('member.classes', compact('classes', 'calendarData', 'today', 'classWaitCounts'));
    }

    public function create($id)
    {
        $class = TennisClass::where('is_active', true)->findOrFail($id);

        $today = now('Asia/Makassar')->startOfDay();

        $schedules = ClassSchedule::with('location')
            ->withSum([
                'bookingsMany as booked_participants' => function ($query) {
                    $query->where('bookings.status', '!=', 'cancelled');
                }
            ], 'participants')
            ->where('class_id', $class->id)
            ->where('is_available', true)
            ->whereDate('schedule_date', '>=', $today->toDateString())
            ->orderBy('schedule_date')
            ->orderBy('start_time')
            ->get();

        // Daftar tunggu: antreanku, slot yang ditahan untuk orang lain, jumlah yang menunggu.
        $myWaitlist = Waitlist::where('user_id', Auth::id())
            ->whereIn('schedule_id', $schedules->pluck('id'))
            ->get()
            ->keyBy('schedule_id');
        $held = Waitlist::heldMap($schedules->pluck('id'), Auth::id());
        $waitCounts = Waitlist::countMap($schedules->pluck('id'));

        // Data jadwal untuk kalender member (dipakai JavaScript di halaman).
        $calendarData = $schedules->map(fn (ClassSchedule $schedule) => [
            'id'        => $schedule->id,
            'date'      => $schedule->schedule_date->format('Y-m-d'),
            'start'     => substr($schedule->start_time, 0, 5),
            'end'       => substr($schedule->end_time, 0, 5),
            'location'  => $schedule->location->name ?? '-',
            'maps'      => $schedule->location->google_maps_link ?? null,
            'capacity'  => (int) $schedule->capacity,
            'remaining' => max(0, (int) $schedule->capacity - (int) $schedule->booked_participants - ($held[$schedule->id] ?? 0)),
            'note'      => $schedule->note,
            'waiting'   => $myWaitlist->has($schedule->id),
            'position'  => $myWaitlist->get($schedule->id)?->position(),
            'holdUntil' => $myWaitlist->get($schedule->id)?->isOffered()
                ? $myWaitlist->get($schedule->id)->hold_until->timezone('Asia/Makassar')->format('H:i')
                : null,
            'waitCount' => $waitCounts[$schedule->id] ?? 0,
            'waitClosed' => Waitlist::isClosed($schedule),
        ])->values();

        return view('member.booking', compact('class', 'schedules', 'calendarData', 'today'));
    }


    public function payment($id)
    {
        $booking = Booking::where('user_id', Auth::id())
            ->findOrFail($id);

        return view('member.payment', compact('booking'));
    }


    public function store(Request $request, $id)
    {
        $class = TennisClass::where('is_active', true)->findOrFail($id);

        if ($class->type !== 'regular') {
            abort(404);
        }

        // Pembayaran sedang dinonaktifkan admin: booking baru ditahan dulu,
        // supaya tidak ada booking yang tidak bisa dibayar lalu hangus.
        if (\App\Models\SiteSetting::paymentsPaused()) {
            return back()
                ->withErrors(['payment' => \App\Models\SiteSetting::paymentsPausedMessage()])
                ->withInput();
        }

        // Anti penimbunan slot: maksimal 3 booking yang belum dibayar sekaligus.
        $unpaid = Booking::where('user_id', Auth::id())
            ->where('status', 'pending')
            ->whereIn('payment_status', ['unpaid', 'pending'])
            ->count();

        if ($unpaid >= self::MAX_UNPAID_BOOKINGS) {
            return back()
                ->withErrors(['payment' => 'Kamu masih punya ' . $unpaid . ' booking yang belum dibayar. Selesaikan atau batalkan dulu di My Bookings sebelum booking lagi.'])
                ->withInput();
        }
        
        $validated = $request->validate([
            'payment_method' => 'required|in:per_meeting,monthly_4,monthly_6',
            'schedule_ids' => 'required|array',
            'schedule_ids.*' => 'required|integer|distinct|exists:class_schedules,id',
            'participants' => 'required|integer|min:1',
        ]);

        // Harga dihitung dari harga kelas yang diatur admin (lihat TennisClass::packagePrice).
        $packageConfig = TennisClass::PACKAGES[$validated['payment_method']];

        $price = $class->packagePrice($validated['payment_method']);
        $sessions = $packageConfig['sessions'];
        $package = $sessions > 1 ? $packageConfig['label'] : null;

        if (count($validated['schedule_ids']) !== $sessions) {
            return back()
                ->withErrors([
                    'schedule_ids' => "Paket yang dipilih membutuhkan tepat {$sessions} jadwal.",
                ])
                ->withInput();
        }

        $participants = (int) $validated['participants'];
        $totalPrice = $price * $participants;

        // Kode promo (opsional).
        $promo = null;

        if ($request->filled('promo_code')) {
            $promo = PromoCode::findByCode($request->input('promo_code'));
            $problem = $promo ? $promo->problemFor($request->user()) : 'Kode promo tidak ditemukan.';

            if ($problem) {
                return back()->withErrors(['promo_code' => $problem])->withInput();
            }
        }

        $booking = DB::transaction(function () use (
            $validated,
            $class,
            $price,
            $package,
            $sessions,
            $participants,
            $totalPrice,
            $promo
        ) {
            // Kunci kode promo supaya kuota terakhir tidak dipakai dua orang sekaligus.
            $discount = 0;

            if ($promo) {
                $promo = PromoCode::lockForUpdate()->find($promo->id);
                $problem = $promo?->problemFor(Auth::user());

                if (! $promo || $problem) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'promo_code' => $problem ?? 'Kode promo tidak ditemukan.',
                    ]);
                }

                $discount = $promo->discountFor($totalPrice);
            }

            $schedules = ClassSchedule::whereIn('id', $validated['schedule_ids'])
                ->where('class_id', $class->id)
                ->where('is_available', true)
                ->whereDate('schedule_date', '>=', today('Asia/Makassar'))
                ->orderBy('schedule_date')
                ->orderBy('start_time')
                ->lockForUpdate()
                ->get();

            if ($schedules->count() !== $sessions) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'schedule_ids' => 'Ada jadwal yang tidak tersedia atau tidak sesuai dengan kelas.',
                ]);
            }

            foreach ($schedules as $schedule) {
                $bookedParticipants = DB::table('booking_schedules')
                    ->join('bookings', 'booking_schedules.booking_id', '=', 'bookings.id')
                    ->where('booking_schedules.schedule_id', $schedule->id)
                    ->where('bookings.status', '!=', 'cancelled')
                    ->sum('bookings.participants');

                // Slot yang sedang ditahan untuk antrean daftar tunggu orang lain tidak boleh diambil.
                $held = Waitlist::heldMap([$schedule->id], Auth::id())[$schedule->id] ?? 0;

                $remainingCapacity = $schedule->capacity - $bookedParticipants - $held;

                if ($participants > $remainingCapacity) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'participants' => "Jadwal {$schedule->schedule_date->format('d-m-Y')} hanya memiliki sisa {$remainingCapacity} slot.",
                    ]);
                }
            }

            $firstSchedule = $schedules->first();

            $booking = Booking::create([
                'user_id' => Auth::id(),
                'class_name' => $class->name,
                'booking_date' => $firstSchedule->schedule_date->format('Y-m-d'),
                'booking_time' => $firstSchedule->start_time,
                'schedule_id' => $firstSchedule->id,
                'status' => 'pending',
                'total_price' => $totalPrice - $discount,
                'promo_code' => $promo?->code,
                'discount_amount' => $discount,
                'payment_status' => 'unpaid',
                'payment_method' => $validated['payment_method'],
                'membership_package' => $package,
                'total_sessions' => $sessions,
                'used_sessions' => 0,
                'participants' => $participants,
            ]);

            $booking->schedules()->attach($schedules->pluck('id'));

            // Sudah dapat slot → keluar otomatis dari daftar tunggu jadwal itu.
            Waitlist::where('user_id', Auth::id())
                ->whereIn('schedule_id', $schedules->pluck('id'))
                ->delete();

            return $booking;
        });

        // Kabari admin ada booking baru.
        AdminNotifier::newBooking($booking);

        return redirect()->route('member.booking.payment', $booking->id);
    }


    public function myBookings(Request $request)
    {
        $search = $request->input('search');
        $status = $request->input('status');

        $query = Booking::where('user_id', Auth::id())
            ->with(['schedules.location', 'schedules.tennisClass']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('class_name', 'like', "%{$search}%")
                    ->orWhere('membership_package', 'like', "%{$search}%");
            });
        }

        if ($status) {
            $query->where('status', $status);
        }

        $bookings = $query->latest()
            ->paginate(5)
            ->withQueryString();

        // Ringkasan untuk kotak angka di atas.
        $all = Booking::where('user_id', Auth::id());
        $stats = [
            'total'  => (clone $all)->count(),
            'active' => (clone $all)->where('status', 'confirmed')->count(),
            'unpaid' => (clone $all)->where('payment_status', '!=', 'paid')->where('status', 'pending')->count(),
            'paid'   => (clone $all)->where('payment_status', 'paid')->count(),
        ];

        return view('member.my-bookings', compact('bookings', 'stats'));
    }

    public function private($id)
    {
        $class = TennisClass::where('is_active', true)
            ->where('type', 'private')
            ->findOrFail($id);

        $schedules = $this->privateSchedules([$class->id]);

        return view('member.private-booking', compact('class', 'schedules'));
    }

    /**
     * Jadwal kelas privat yang masih tersedia, tidak termasuk yang bentrok jam dengan kelas regular.
     * Dipakai oleh halaman privat dan kalender Classes (aturannya sama persis).
     */
    private function privateSchedules(array $classIds)
    {
        $regularSchedules = ClassSchedule::whereHas('tennisClass', function ($query) {
            $query->where('type', 'regular');
        })
        ->where('is_available', true)
        ->whereDate('schedule_date', '>=', today('Asia/Makassar'))
        ->get();

        return ClassSchedule::with(['location', 'tennisClass'])
            ->whereIn('class_id', $classIds)
            ->whereDate('schedule_date', '>=', today('Asia/Makassar'))
            ->where('is_available', true)
            ->orderBy('schedule_date')
            ->orderBy('start_time')
            ->get()
            ->filter(function ($privateSchedule) use ($regularSchedules) {

                foreach ($regularSchedules as $regularSchedule) {

                    if (
                        $privateSchedule->schedule_date->format('Y-m-d') ===
                        $regularSchedule->schedule_date->format('Y-m-d')
                    ) {
                        if (
                            $privateSchedule->start_time < $regularSchedule->end_time &&
                            $privateSchedule->end_time > $regularSchedule->start_time
                        ) {
                            return false;
                        }
                    }
                }

                return true;
            })
            ->values();
    }

    /** Isi pesan WhatsApp untuk menanyakan jadwal privat. */
    public static function privateWhatsappText(ClassSchedule $schedule): string
    {
        return 'Halo Admin FORMLAB, saya ingin menanyakan booking ' . ($schedule->tennisClass->name ?? 'kelas privat')
            . ' pada ' . $schedule->schedule_date->locale('id')->translatedFormat('l, d F Y')
            . ' pukul ' . substr($schedule->start_time, 0, 5) . ' - ' . substr($schedule->end_time, 0, 5)
            . ' WITA. Apakah jadwal ini tersedia?';
    }

    /**
     * Cek kode promo dari halaman booking (dipanggil JavaScript).
     */
    public function checkPromo(Request $request)
    {
        $promo = PromoCode::findByCode($request->input('code'));
        $problem = $promo ? $promo->problemFor($request->user()) : 'Kode promo tidak ditemukan.';

        if ($problem) {
            return response()->json(['ok' => false, 'message' => $problem], 422);
        }

        return response()->json([
            'ok'        => true,
            'code'      => $promo->code,
            'type'      => $promo->type,
            'value'     => (int) $promo->value,
            'min_total' => PromoCode::MIN_TOTAL,
            'max_discount' => $promo->max_discount ? (int) $promo->max_discount : null,
            'message'   => 'Kode ' . $promo->code . ' dipakai: potongan ' . $promo->label() . '.',
        ]);
    }
}