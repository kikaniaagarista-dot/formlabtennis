<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\AuthController;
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
use App\Http\Controllers\Member\PaymentController as MemberPaymentController;
use App\Http\Controllers\MidtransNotificationController;

Route::get('/', function () {
    return view('home');
});

// Halaman Kebijakan Privasi (wajib untuk login Google)
Route::view('/privacy', 'privacy')->name('privacy');

// Webhook Midtrans (dipanggil server Midtrans, bukan oleh member)
Route::post('/midtrans/notification', MidtransNotificationController::class)
    ->name('midtrans.notification');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::get('/register', [AuthController::class, 'showRegister']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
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
                $query->whereDate('schedule_date', '>=', today());
            })
            ->with('schedules.location')
            ->latest()
            ->take(3)
            ->get();

        $recentBookings = Booking::where('user_id', $user->id)
            ->latest()
            ->take(5)
            ->get();

        return view('member.dashboard', compact(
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
        ->name('member.booking.store');

    Route::get('/bookings/{booking}/payment', [MemberBookingController::class, 'payment'])
        ->name('member.booking.payment');

    Route::post('/bookings/{booking}/snap-token', [MemberPaymentController::class, 'createSnapToken'])
        ->middleware('throttle:10,1')
        ->name('member.booking.snap-token');

    Route::post('/bookings/{booking}/payment-status', [MemberPaymentController::class, 'syncStatus'])
        ->middleware('throttle:20,1')
        ->name('member.booking.payment-status');

    Route::post('/bookings/{booking}/cancel', [MemberPaymentController::class, 'cancel'])
        ->middleware('throttle:10,1')
        ->name('member.booking.cancel');

    Route::get('/classes/{id}/private', [MemberBookingController::class, 'private'])
        ->name('member.private.create');

    Route::get('/my-bookings', [MemberBookingController::class, 'myBookings'])
        ->name('member.bookings.index');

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

    Route::delete('/admin/bookings-bulk', [BookingController::class, 'bulkDestroy'])
        ->name('admin.bookings.bulk-destroy');

    Route::resource('/admin/bookings', BookingController::class)
        ->only(['index', 'update', 'destroy'])
        ->names('admin.bookings');


    Route::get('/admin/members', function () {
        $search = request('search');

        $query = User::where('role', 'member');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $members = $query->latest()->paginate(10)->withQueryString();

        return view('admin.members', compact('members'));
    });

    // Hapus banyak member sekaligus (hanya akun member, admin tidak ikut).
    Route::delete('/admin/members-bulk', function () {
        $data = request()->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer',
        ], [
            'ids.required' => 'Pilih minimal satu member untuk dihapus.',
        ]);

        $deleted = User::where('role', 'member')
            ->whereIn('id', $data['ids'])
            ->delete();

        return redirect()->back()
            ->with('success', $deleted . ' member berhasil dihapus.');
    })->name('admin.members.bulk-destroy');


    Route::delete('/admin/members/{member}', function (User $member) {
    $member->delete();

    return redirect('/admin/members')
        ->with('success', 'Member deleted successfully!');
    });

    Route::resource('/admin/classes', TennisClassController::class)
        ->except(['show'])
        ->names('admin.classes');


    Route::get('/admin/payments', [AdminPaymentController::class, 'index'])
        ->name('admin.payments.index');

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

    Route::resource('admin/schedules', ClassScheduleController::class)
    ->names('admin.schedules');

    Route::resource('admin/notes', AdminNoteController::class)
    ->names('admin.notes');
});

