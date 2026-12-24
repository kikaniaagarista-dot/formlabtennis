<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Member\TourController;
use App\Http\Controllers\GoogleController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Models\Booking;
use App\Models\TennisClass;
use App\Http\Controllers\Admin\TennisClassController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Member\BookingController as MemberBookingController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\TrainingLocationController;
use App\Http\Controllers\Admin\ClassScheduleController;
use App\Http\Controllers\Admin\AdminNoteController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\MaintenanceController;
use App\Http\Controllers\Admin\RescheduleController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Member\PaymentController as MemberPaymentController;
use App\Http\Controllers\MidtransNotificationController;
use App\Http\Controllers\Admin\PromoCodeController;
use App\Http\Controllers\Member\WaitlistController;
use App\Http\Controllers\Admin\WaitlistController as AdminWaitlistController;

Route::get('/', function () {
    return view('home');
});

// Halaman awal saat aplikasi (PWA) dibuka dari layar HP: arahkan sesuai peran.
Route::get('/app', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    return redirect(auth()->user()->role === 'admin' ? '/admin' : '/member');
})->name('pwa.start');

// Halaman Kebijakan Privasi (wajib untuk login Google)
Route::view('/privacy', 'privacy')->name('privacy');
Route::view('/syarat-ketentuan', 'legal.terms')->name('terms');
Route::view('/kebijakan-refund', 'legal.refund')->name('refund');

// Webhook Midtrans (dipanggil server Midtrans, bukan oleh member)
Route::post('/midtrans/notification', MidtransNotificationController::class)
    ->name('midtrans.notification');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::get('/register', [AuthController::class, 'showRegister']);
// Anti-bot: maksimal 5 pendaftaran per jam per alamat internet.
// Login: 10 percobaan per menit per alamat internet + 5 per menit per email (lihat AppServiceProvider).
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,60');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::post('/logout', [AuthController::class, 'logout']);

// Lupa password
Route::get('/forgot-password', [PasswordResetController::class, 'showRequestForm'])
    ->name('password.request');

Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
    ->middleware('throttle:5,1')
    ->name('password.email');

Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])
    ->name('password.reset');

Route::post('/reset-password', [PasswordResetController::class, 'reset'])
    ->middleware('throttle:5,1')
    ->name('password.update');
// Login / daftar dengan akun Google
Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('google.redirect');
Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('google.callback');

Route::middleware(['auth'])->group(function () {
    
    // Profil Saya (member & admin)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::put('/profile/cover', [ProfileController::class, 'updateCover'])->name('profile.cover');

    Route::get('/member', function () {
        $user = auth()->user();

        $totalBookings = Booking::where('user_id', $user->id)->count();

        $confirmedBookings = Booking::where('user_id', $user->id)
            ->where('status', 'confirmed')
            ->count();

        $paidBookings = Booking::where('user_id', $user->id)
            ->where('payment_status', 'paid')
            ->count();

        $upcomingBookings = Booking::where('user_id', $user->id)
            ->whereHas('schedules', function ($query) {
                $query->whereDate('schedule_date', '>=', today('Asia/Makassar'));
            })
            ->with('schedules.location')
            ->latest()
            ->take(3)
            ->get();

        $recentBookings = Booking::where('user_id', $user->id)
            ->latest()
            ->take(5)
            ->get();

        // Daftar tunggu milik member ini.
        $myWaitlist = \App\Models\Waitlist::with(['schedule.tennisClass', 'schedule.location'])
            ->where('user_id', $user->id)
            ->orderBy('id')
            ->get();
        $waitCounts = \App\Models\Waitlist::countMap($myWaitlist->pluck('schedule_id'));

        return view('member.dashboard', compact(
            'myWaitlist',
            'waitCounts',
            'user',
            'totalBookings',
            'confirmedBookings',
            'paidBookings',
            'upcomingBookings',
            'recentBookings'
        ));
    })->name('member.dashboard');

    Route::get('/classes', [MemberBookingController::class, 'classes'])
        ->name('member.classes');

    Route::get('/classes/{id}/book', [MemberBookingController::class, 'create'])
        ->name('member.booking.create');

    Route::post('/classes/{id}/book', [MemberBookingController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('member.booking.store');

    Route::post('/schedules/{schedule}/waitlist', [WaitlistController::class, 'join'])
        ->middleware('throttle:20,1')
        ->name('member.waitlist.join');

    Route::delete('/schedules/{schedule}/waitlist', [WaitlistController::class, 'leave'])
        ->name('member.waitlist.leave');

    Route::get('/promo/check', [MemberBookingController::class, 'checkPromo'])
        ->middleware('throttle:20,1')
        ->name('member.promo.check');

    Route::get('/bookings/{booking}/payment', [MemberBookingController::class, 'payment'])
        ->name('member.booking.payment');

    Route::post('/bookings/{booking}/snap-token', [MemberPaymentController::class, 'createSnapToken'])
        ->middleware('throttle:10,1')
        ->name('member.booking.snap-token');

    Route::post('/bookings/{booking}/payment-status', [MemberPaymentController::class, 'syncStatus'])
        ->middleware('throttle:20,1')
        ->name('member.booking.payment-status');

    Route::get('/bookings/{booking}/receipt', [MemberPaymentController::class, 'receipt'])
        ->name('member.booking.receipt');

    Route::post('/bookings/{booking}/cancel', [MemberPaymentController::class, 'cancel'])
        ->middleware('throttle:10,1')
        ->name('member.booking.cancel');

    Route::get('/classes/{id}/private', [MemberBookingController::class, 'private'])
        ->name('member.private.create');

    // Panduan & tur untuk member baru.
    Route::get('/panduan', [TourController::class, 'guide'])->name('member.guide');
    
    // Tantangan progres.
    Route::get('/tantangan', [\App\Http\Controllers\Member\ChallengeController::class, 'index'])
        ->name('member.challenges');

    Route::post('/tantangan/{challenge}', [\App\Http\Controllers\Member\ChallengeController::class, 'store'])
        ->middleware('throttle:10,60')
        ->name('member.challenges.store');

    Route::post('/tour/{tour}/done', [TourController::class, 'done'])
        ->whereIn('tour', TourController::TOURS)
        ->middleware('throttle:30,1')
        ->name('member.tour.done');

    Route::get('/my-bookings', [MemberBookingController::class, 'myBookings'])
        ->name('member.bookings.index');

    // Notifikasi push (aktifkan / matikan di perangkat ini).
    Route::post('/push/subscribe', [\App\Http\Controllers\Member\PushSubscriptionController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('member.push.subscribe');
    Route::post('/push/unsubscribe', [\App\Http\Controllers\Member\PushSubscriptionController::class, 'destroy'])
        ->middleware('throttle:10,1')
        ->name('member.push.unsubscribe');

});


Route::middleware(['admin'])->group(function () {
    Route::get('/admin', function () {
        $totalMembers = User::where('role', 'member')->count();
        $totalBookings = Booking::count();
        $activeClasses = TennisClass::where('is_active', true)->count();
        $totalRevenue = Booking::where('payment_status', 'paid')
            ->sum('total_price');

        $pendingPayment = Booking::whereIn('payment_status', ['unpaid', 'pending'])
            ->sum('total_price');
        return view('admin.dashboard', compact(
            'totalMembers',
            'totalBookings',
            'activeClasses',
            'totalRevenue',
            'pendingPayment'
        ));
    });

    Route::get('/admin/waitlists', [AdminWaitlistController::class, 'index'])
        ->name('admin.waitlists.index');

    Route::delete('/admin/waitlists/{waitlist}', [AdminWaitlistController::class, 'destroy'])
        ->name('admin.waitlists.destroy');

    Route::get('/admin/promos', [PromoCodeController::class, 'index'])
        ->name('admin.promos.index');

    Route::post('/admin/promos', [PromoCodeController::class, 'store'])
        ->name('admin.promos.store');

    Route::patch('/admin/promos/{promo}/toggle', [PromoCodeController::class, 'toggle'])
        ->name('admin.promos.toggle');

    Route::delete('/admin/promos/{promo}', [PromoCodeController::class, 'destroy'])
        ->name('admin.promos.destroy');

    Route::get('/admin/reports', [ReportController::class, 'index'])
        ->name('admin.reports.index');

    Route::get('/admin/reports/export', [ReportController::class, 'export'])
        ->name('admin.reports.export');

    Route::get('/admin/bookings/{booking}/reschedule', [RescheduleController::class, 'edit'])
        ->name('admin.bookings.reschedule');

    Route::put('/admin/bookings/{booking}/reschedule', [RescheduleController::class, 'update'])
        ->name('admin.bookings.reschedule.update');

    Route::delete('/admin/bookings-bulk', [BookingController::class, 'bulkDestroy'])
        ->name('admin.bookings.bulk-destroy');

    Route::resource('/admin/bookings', BookingController::class)
        ->only(['index', 'update', 'destroy'])
        ->names('admin.bookings');
        
    // Tantangan progres.
    Route::get('/admin/challenges', [\App\Http\Controllers\Admin\ChallengeController::class, 'index'])->name('admin.challenges.index');
    Route::post('/admin/challenges', [\App\Http\Controllers\Admin\ChallengeController::class, 'store'])->name('admin.challenges.store');
    Route::patch('/admin/challenges/{challenge}/toggle', [\App\Http\Controllers\Admin\ChallengeController::class, 'toggle'])->name('admin.challenges.toggle');
    Route::delete('/admin/challenges/{challenge}', [\App\Http\Controllers\Admin\ChallengeController::class, 'destroy'])->name('admin.challenges.destroy');
    Route::post('/admin/challenge-submissions/{submission}/approve', [\App\Http\Controllers\Admin\ChallengeController::class, 'approve'])->name('admin.challenges.approve');
    Route::post('/admin/challenge-submissions/{submission}/reject', [\App\Http\Controllers\Admin\ChallengeController::class, 'reject'])->name('admin.challenges.reject');

    Route::get('/admin/members', [MemberController::class, 'index'])
        ->name('admin.members.index');

    // Hapus banyak member sekaligus (hanya akun member, admin tidak ikut).
    Route::delete('/admin/members-bulk', [MemberController::class, 'bulkDestroy'])
        ->name('admin.members.bulk-destroy');

    Route::delete('/admin/members/{member}', [MemberController::class, 'destroy'])
        ->name('admin.members.destroy');
        
    Route::resource('/admin/classes', TennisClassController::class)
        ->except(['show'])
        ->names('admin.classes');


    Route::get('/admin/payments', [AdminPaymentController::class, 'index'])
        ->name('admin.payments.index');

    Route::get('/admin/maintenance', [MaintenanceController::class, 'index'])
        ->name('admin.maintenance.index');

    Route::post('/admin/maintenance/{feature}', [MaintenanceController::class, 'toggle'])
        ->whereIn('feature', ['site', 'payments'])
        ->name('admin.maintenance.toggle');

    Route::get('/admin/notifications', [NotificationController::class, 'index'])
        ->name('admin.notifications.index');

    Route::post('/admin/notifications/read-all', [NotificationController::class, 'markAllRead'])
        ->name('admin.notifications.read-all');

    Route::get('/admin/notifications/{id}/open', [NotificationController::class, 'open'])
        ->name('admin.notifications.open');
    // Halaman Settings (QRIS manual) sudah dihapus; link lama diarahkan ke Payments.
    Route::redirect('/admin/settings', '/admin/payments');

    Route::resource('admin/locations', TrainingLocationController::class)
    ->names('admin.locations');

    // Hapus banyak jadwal sekaligus (harus di atas Route::resource).
    Route::delete('/admin/schedules-bulk', [ClassScheduleController::class, 'bulkDestroy'])
        ->name('admin.schedules.bulk-destroy');

    Route::resource('admin/schedules', ClassScheduleController::class)
    ->names('admin.schedules');

    Route::resource('admin/notes', AdminNoteController::class)
    ->names('admin.notes');
});

