<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\ClassSchedule;
use App\Models\PaymentTransaction;
use App\Models\TennisClass;
use App\Models\TrainingLocation;
use App\Models\User;
use App\Services\MidtransService;
use App\Notifications\TrainingReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Tes otomatis alur booking & pembayaran FORMLAB.
 * Jalankan dengan: php artisan test
 *
 * Tes ini memakai database sementara (SQLite di memori),
 * jadi database laptop maupun database online TIDAK tersentuh.
 * Midtrans juga tidak benar-benar dihubungi (diganti jawaban palsu).
 */
class BookingPaymentTest extends TestCase
{
    use RefreshDatabase;

    // ------------------------------------------------------------------
    // Bahan-bahan tes
    // ------------------------------------------------------------------

    private function member(): User
    {
        return User::factory()->create(['role' => 'member']);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function regularClass(int $price = 100000): TennisClass
    {
        return TennisClass::create([
            'name'      => 'Kelas Tes',
            'price'     => $price,
            'capacity'  => 6,
            'is_active' => true,
            'type'      => 'regular',
            'color'     => '#22c55e',
        ]);
    }

    private function schedule(TennisClass $class, int $capacity = 2, int $daysAhead = 3): ClassSchedule
    {
        $location = TrainingLocation::firstOrCreate(
            ['name' => 'Lapangan Tes'],
            ['address' => 'Samarinda', 'google_maps_link' => 'https://maps.google.com', 'is_active' => true]
        );

        return ClassSchedule::create([
            'class_id'      => $class->id,
            'location_id'   => $location->id,
            'schedule_date' => now('Asia/Makassar')->addDays($daysAhead)->toDateString(),
            'start_time'    => '08:00',
            'end_time'      => '10:00',
            'capacity'      => $capacity,
            'is_available'  => true,
        ]);
    }

    private function book(User $user, TennisClass $class, array $scheduleIds, int $participants = 1, string $package = 'per_meeting')
    {
        return $this->actingAs($user)->post("/classes/{$class->id}/book", [
            'payment_method' => $package,
            'schedule_ids'   => $scheduleIds,
            'participants'   => $participants,
        ]);
    }

    private function pendingTransaction(Booking $booking): PaymentTransaction
    {
        return PaymentTransaction::create([
            'booking_id'         => $booking->id,
            'order_id'           => 'FLB-' . $booking->id . '-TES',
            'snap_token'         => 'token-tes',
            'gross_amount'       => $booking->total_price,
            'transaction_status' => 'pending',
            'expiry_time'        => now()->addMinutes(15),
        ]);
    }

    /** Ganti "cek status ke Midtrans" dengan jawaban palsu. */
    private function fakeMidtransStatus(?array $status): void
    {
        $this->partialMock(MidtransService::class, function ($mock) use ($status) {
            if ($status === null) {
                $mock->shouldReceive('fetchStatus')->andThrow(new \Exception('404 Transaction not found'));
            } else {
                $mock->shouldReceive('fetchStatus')->andReturn($status);
            }

            $mock->shouldReceive('expireTransaction')->andReturnNull();
        });
    }

    private function settlement(PaymentTransaction $trx, ?int $amount = null): array
    {
        return [
            'order_id'           => $trx->order_id,
            'transaction_status' => 'settlement',
            'transaction_id'     => 'trx-tes',
            'payment_type'       => 'bank_transfer',
            'gross_amount'       => (string) ($amount ?? (int) $trx->gross_amount) . '.00',
            'status_code'        => '200',
            'signature_key'      => 'salah',
        ];
    }

    // ------------------------------------------------------------------
    // 1. BOOKING & OVERBOOKING
    // ------------------------------------------------------------------

    public function test_member_bisa_booking_dan_harga_paket_benar(): void
    {
        $class = $this->regularClass(100000);
        $ids = collect(range(1, 4))->map(fn ($i) => $this->schedule($class, 6, $i)->id)->all();

        $this->book($this->member(), $class, $ids, 2, 'monthly_4')->assertRedirect();

        $booking = Booking::first();
        $this->assertSame('pending', $booking->status);
        $this->assertSame('unpaid', $booking->payment_status);
        // 100.000 x 4 sesi x (1 - 10%) = 360.000 per orang, x 2 orang
        $this->assertEquals(720000, $booking->total_price);
        $this->assertCount(4, $booking->schedules);
    }

    public function test_slot_penuh_tidak_bisa_dibooking_lagi(): void
    {
        $class = $this->regularClass();
        $schedule = $this->schedule($class, capacity: 2);

        $this->book($this->member(), $class, [$schedule->id], 2)->assertRedirect();
        $this->book($this->member(), $class, [$schedule->id], 1)->assertSessionHasErrors('participants');

        $this->assertSame(1, Booking::count());
    }

    public function test_booking_yang_dibatalkan_melepas_slot(): void
    {
        $class = $this->regularClass();
        $schedule = $this->schedule($class, capacity: 2);

        $this->book($this->member(), $class, [$schedule->id], 2);
        Booking::first()->update(['status' => 'cancelled']);

        $this->book($this->member(), $class, [$schedule->id], 2)->assertSessionHasNoErrors();
        $this->assertSame(2, Booking::count());
    }

    public function test_jadwal_yang_sudah_lewat_tidak_bisa_dibooking(): void
    {
        $class = $this->regularClass();
        $past = $this->schedule($class, 6, daysAhead: -1);

        $this->book($this->member(), $class, [$past->id])->assertSessionHasErrors('schedule_ids');
        $this->assertSame(0, Booking::count());
    }

    // ------------------------------------------------------------------
    // 2. WEBHOOK MIDTRANS
    // ------------------------------------------------------------------

    private function pendingBooking(int $participants = 1): Booking
    {
        $class = $this->regularClass();
        $schedule = $this->schedule($class, 6);
        $this->book($this->member(), $class, [$schedule->id], $participants);

        return Booking::latest('id')->first();
    }

    public function test_webhook_settlement_membuat_booking_lunas(): void
    {
        $booking = $this->pendingBooking();
        $trx = $this->pendingTransaction($booking);
        $this->fakeMidtransStatus($this->settlement($trx));

        $this->postJson('/midtrans/notification', ['order_id' => $trx->order_id])->assertOk();

        $booking->refresh();
        $this->assertSame('confirmed', $booking->status);
        $this->assertSame('paid', $booking->payment_status);
        $this->assertNotNull($trx->fresh()->paid_at);
    }

    public function test_webhook_dengan_nominal_berbeda_ditolak(): void
    {
        $booking = $this->pendingBooking();
        $trx = $this->pendingTransaction($booking);
        $this->fakeMidtransStatus($this->settlement($trx, amount: 1000));

        $this->postJson('/midtrans/notification', ['order_id' => $trx->order_id]);

        $this->assertSame('unpaid', $booking->fresh()->payment_status);
    }

    public function test_webhook_order_tidak_dikenal_diabaikan(): void
    {
        $this->postJson('/midtrans/notification', ['order_id' => 'ORDER-ASING'])
            ->assertOk()
            ->assertJson(['message' => 'ignored']);
    }

    public function test_status_lunas_tidak_bisa_turun_lagi(): void
    {
        $booking = $this->pendingBooking();
        $trx = $this->pendingTransaction($booking);
        $service = app(MidtransService::class);

        $service->applyStatus($this->settlement($trx));
        $result = $service->applyStatus(['transaction_status' => 'expire'] + $this->settlement($trx));

        $this->assertSame('already_paid', $result);
        $this->assertSame('paid', $booking->fresh()->payment_status);
    }

    // ------------------------------------------------------------------
    // 3. BATAS WAKTU 15 MENIT
    // ------------------------------------------------------------------

    public function test_booking_lewat_15_menit_otomatis_batal(): void
    {
        $old = $this->pendingBooking();
        $old->forceFill(['created_at' => now()->subMinutes(16)])->save();
        $fresh = $this->pendingBooking();

        $this->artisan('bookings:expire-unpaid')->assertSuccessful();

        $this->assertSame('cancelled', $old->fresh()->status);
        $this->assertSame('expired', $old->fresh()->payment_status);
        $this->assertSame('pending', $fresh->fresh()->status);
    }

    // ------------------------------------------------------------------
    // 4. MEMBER MEMBATALKAN SENDIRI
    // ------------------------------------------------------------------

    public function test_member_bisa_membatalkan_booking_belum_bayar(): void
    {
        $booking = $this->pendingBooking();
        $trx = $this->pendingTransaction($booking);
        $this->fakeMidtransStatus(null); // belum pilih metode bayar

        $this->actingAs($booking->user)
            ->post("/bookings/{$booking->id}/cancel")
            ->assertRedirect("/bookings/{$booking->id}/payment");

        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertSame('cancelled', $booking->fresh()->payment_status);
        $this->assertSame('cancel', $trx->fresh()->transaction_status);
    }

    public function test_batal_tidak_jadi_kalau_ternyata_sudah_bayar(): void
    {
        $booking = $this->pendingBooking();
        $trx = $this->pendingTransaction($booking);
        $this->fakeMidtransStatus($this->settlement($trx));

        $this->actingAs($booking->user)->post("/bookings/{$booking->id}/cancel");

        $this->assertSame('confirmed', $booking->fresh()->status);
        $this->assertSame('paid', $booking->fresh()->payment_status);
    }

    public function test_member_tidak_bisa_membatalkan_booking_orang_lain(): void
    {
        $booking = $this->pendingBooking();

        $this->actingAs($this->member())
            ->post("/bookings/{$booking->id}/cancel")
            ->assertNotFound();

        $this->assertSame('pending', $booking->fresh()->status);
    }

    // ------------------------------------------------------------------
    // 5. ADMIN
    // ------------------------------------------------------------------

    public function test_member_tidak_bisa_membuka_halaman_admin(): void
    {
        $this->actingAs($this->member())->get('/admin/bookings')->assertForbidden();
    }

    public function test_akun_admin_tidak_bisa_dihapus_dari_halaman_members(): void
    {
        $admin = $this->admin();
        $otherAdmin = $this->admin();

        $this->actingAs($admin)
            ->delete("/admin/members/{$otherAdmin->id}")
            ->assertNotFound();

        $this->assertNotNull($otherAdmin->fresh());
    }

    
    // ------------------------------------------------------------------
    // 6. EMAIL PENGINGAT H-1
    // ------------------------------------------------------------------

    public function test_pengingat_h1_hanya_untuk_booking_lunas_dan_tidak_dobel(): void
    {
        Notification::fake();
        $this->travelTo(now('Asia/Makassar')->setTime(18, 0)); // jam kirim pengingat

        $class = $this->regularClass();
        $besok = $this->schedule($class, 6, daysAhead: 1);
        $lusa = $this->schedule($class, 6, daysAhead: 2);

        $lunas = $this->member();
        $belumBayar = $this->member();
        $lunasLusa = $this->member();

        $this->book($lunas, $class, [$besok->id]);
        Booking::latest('id')->first()->update(['status' => 'confirmed', 'payment_status' => 'paid']);

        $this->book($belumBayar, $class, [$besok->id]);

        $this->book($lunasLusa, $class, [$lusa->id]);
        Booking::latest('id')->first()->update(['status' => 'confirmed', 'payment_status' => 'paid']);

        $this->artisan('bookings:remind-tomorrow')->assertSuccessful();
        $this->artisan('bookings:remind-tomorrow')->assertSuccessful(); // dijalankan 2x

        Notification::assertSentToTimes($lunas, TrainingReminder::class, 1);
        Notification::assertNotSentTo($belumBayar, TrainingReminder::class);
        Notification::assertNotSentTo($lunasLusa, TrainingReminder::class);
    }

    
    // ------------------------------------------------------------------
    // 7. MAINTENANCE
    // ------------------------------------------------------------------

    public function test_admin_bisa_menonaktifkan_pembayaran_dan_booking_baru_ditahan(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/maintenance/payments', ['paused' => '1', 'message' => 'Maintenance sampai jam 10'])
            ->assertRedirect('/admin/maintenance');

        $class = $this->regularClass();
        $schedule = $this->schedule($class, 6);

        $this->book($this->member(), $class, [$schedule->id])->assertSessionHasErrors('payment');
        $this->assertSame(0, Booking::count());

        $this->actingAs($this->admin())->post('/admin/maintenance/payments', ['paused' => '0']);

        $this->book($this->member(), $class, [$schedule->id])->assertSessionHasNoErrors();
        $this->assertSame(1, Booking::count());
    }

    public function test_tombol_bayar_ditolak_saat_maintenance(): void
    {
        $booking = $this->pendingBooking();
        \App\Models\SiteSetting::set('payments_paused', '1');

        $this->actingAs($booking->user)
            ->postJson("/bookings/{$booking->id}/snap-token")
            ->assertStatus(503);

        $this->actingAs($booking->user)
            ->get("/bookings/{$booking->id}/payment")
            ->assertOk()
            ->assertSee('maintenance')
            ->assertDontSee('id="payButton"', false);
    }

    public function test_saklar_seluruh_website_menutup_member_tapi_admin_tetap_bisa_masuk(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post('/admin/maintenance/site', ['paused' => '1', 'message' => 'Tutup sebentar'])
            ->assertRedirect('/admin/maintenance');

        $this->actingAs($this->member())->get('/my-bookings')
            ->assertStatus(503)
            ->assertSee('Tutup sebentar');

        auth()->logout();
        $this->get('/login')->assertOk();
        $this->actingAs($admin)->get('/admin/maintenance')->assertOk();
        $this->postJson('/midtrans/notification', ['order_id' => 'X'])->assertOk();

        $this->actingAs($admin)->post('/admin/maintenance/site', ['paused' => '0']);
        $this->actingAs($this->member())->get('/my-bookings')->assertOk();
    }

    
    // ------------------------------------------------------------------
    // 8. BUKTI BAYAR PDF
    // ------------------------------------------------------------------

    public function test_bukti_bayar_pdf_hanya_untuk_pemilik_booking_yang_lunas(): void
    {
        $booking = $this->pendingBooking();

        // Belum lunas → dikembalikan ke halaman pembayaran.
        $this->actingAs($booking->user)
            ->get("/bookings/{$booking->id}/receipt")
            ->assertRedirect("/bookings/{$booking->id}/payment");

        $trx = $this->pendingTransaction($booking);
        app(MidtransService::class)->applyStatus($this->settlement($trx));

        // Sudah lunas → PDF terunduh.
        $this->actingAs($booking->user)
            ->get("/bookings/{$booking->id}/receipt")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        // Member lain → tidak ditemukan.
        $this->actingAs($this->member())
            ->get("/bookings/{$booking->id}/receipt")
            ->assertNotFound();
    }
    
    // ------------------------------------------------------------------
    // 9. RESCHEDULE OLEH ADMIN
    // ------------------------------------------------------------------

    public function test_admin_bisa_memindah_jadwal_dan_member_dapat_email(): void
    {
        \Illuminate\Support\Facades\Notification::fake();

        $class = $this->regularClass();
        $lama = $this->schedule($class, 6, daysAhead: 3);
        $baru = $this->schedule($class, 6, daysAhead: 5);

        $member = $this->member();
        $this->book($member, $class, [$lama->id], 2);
        $booking = Booking::first();
        $booking->update(['status' => 'confirmed', 'payment_status' => 'paid']);

        $this->actingAs($this->admin())
            ->get("/admin/bookings/{$booking->id}/reschedule")
            ->assertOk()
            ->assertSee('sisa 6 slot');

        $this->actingAs($this->admin())
            ->put("/admin/bookings/{$booking->id}/reschedule", ['moves' => [$lama->id => $baru->id]])
            ->assertRedirect('/admin/bookings');

        $booking->refresh();
        $this->assertSame([$baru->id], $booking->schedules()->pluck('class_schedules.id')->all());
        $this->assertSame($baru->schedule_date->format('Y-m-d'), \Carbon\Carbon::parse($booking->booking_date)->format('Y-m-d'));
        $this->assertSame('paid', $booking->payment_status);

        \Illuminate\Support\Facades\Notification::assertSentTo($member, \App\Notifications\BookingRescheduled::class);
    }

    public function test_reschedule_ditolak_kalau_slot_jadwal_baru_tidak_cukup(): void
    {
        $class = $this->regularClass();
        $lama = $this->schedule($class, 6, daysAhead: 3);
        $penuh = $this->schedule($class, 2, daysAhead: 5);

        $this->book($this->member(), $class, [$penuh->id], 2);         // jadwal baru sudah penuh
        $this->book($this->member(), $class, [$lama->id], 1);
        $booking = Booking::latest('id')->first();

        $this->actingAs($this->admin())
            ->put("/admin/bookings/{$booking->id}/reschedule", ['moves' => [$lama->id => $penuh->id]])
            ->assertSessionHasErrors();

        $this->assertSame([$lama->id], $booking->schedules()->pluck('class_schedules.id')->all());
    }

    public function test_member_tidak_bisa_membuka_halaman_reschedule(): void
    {
        $booking = $this->pendingBooking();

        $this->actingAs($booking->user)
            ->get("/admin/bookings/{$booking->id}/reschedule")
            ->assertForbidden();
    }
    
    // ------------------------------------------------------------------
    // 10. LAPORAN ADMIN
    // ------------------------------------------------------------------

    public function test_laporan_menghitung_pendapatan_dan_bisa_export_csv(): void
    {
        $booking = $this->pendingBooking(2);
        $trx = $this->pendingTransaction($booking);
        app(MidtransService::class)->applyStatus($this->settlement($trx));

        $year = now('Asia/Makassar')->year;
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get('/admin/reports?year=' . $year)
            ->assertOk()
            ->assertSee('Rp200.000')
            ->assertSee('Kelas Tes');

        $csv = $this->actingAs($admin)->get('/admin/reports/export?year=' . $year);
        $csv->assertOk();

        $content = $csv->streamedContent();
        $this->assertStringContainsString($trx->order_id, $content);
        $this->assertStringContainsString('TOTAL;200000', $content);
    }

    public function test_member_tidak_bisa_membuka_laporan(): void
    {
        $this->actingAs($this->member())->get('/admin/reports')->assertForbidden();
    }

    
    // ------------------------------------------------------------------
    // 11. KODE PROMO
    // ------------------------------------------------------------------

    private function promo(array $attrs = []): \App\Models\PromoCode
    {
        return \App\Models\PromoCode::create($attrs + [
            'code'           => 'TENIS10',
            'type'           => 'percent',
            'value'          => 10,
            'one_per_member' => true,
            'is_active'      => true,
        ]);
    }

    private function bookWithPromo(User $user, string $code, int $participants = 1)
    {
        $class = TennisClass::first() ?? $this->regularClass();
        $schedule = ClassSchedule::first() ?? $this->schedule($class, 6);

        return $this->actingAs($user)->post("/classes/{$class->id}/book", [
            'payment_method' => 'per_meeting',
            'schedule_ids'   => [$schedule->id],
            'participants'   => $participants,
            'promo_code'     => $code,
        ]);
    }

    public function test_admin_membuat_kode_promo_dan_member_dapat_diskon(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/promos', ['code' => 'tenis10', 'type' => 'percent', 'value' => 10, 'one_per_member' => 1])
            ->assertRedirect('/admin/promos');

        $this->assertDatabaseHas('promo_codes', ['code' => 'TENIS10']);

        $member = $this->member();

        $this->actingAs($member)
            ->getJson('/promo/check?code=tenis10')
            ->assertOk()
            ->assertJson(['ok' => true, 'type' => 'percent', 'value' => 10]);

        $this->bookWithPromo($member, 'tenis10', 2)->assertSessionHasNoErrors();

        $booking = Booking::first();
        $this->assertSame('TENIS10', $booking->promo_code);
        $this->assertEquals(20000, $booking->discount_amount);   // 10% dari 200.000
        $this->assertEquals(180000, $booking->total_price);
    }

    public function test_kode_promo_satu_kali_per_member_dan_kuota(): void
    {
        $this->promo(['max_uses' => 2]);
        $member = $this->member();

        $this->bookWithPromo($member, 'TENIS10')->assertSessionHasNoErrors();
        $this->bookWithPromo($member, 'TENIS10')->assertSessionHasErrors('promo_code');   // sudah pernah

        $this->bookWithPromo($this->member(), 'TENIS10')->assertSessionHasNoErrors();
        $this->bookWithPromo($this->member(), 'TENIS10')->assertSessionHasErrors('promo_code'); // kuota habis

        // Booking yang dibatalkan mengembalikan kuota.
        Booking::first()->update(['status' => 'cancelled']);
        $this->bookWithPromo($this->member(), 'TENIS10')->assertSessionHasNoErrors();
    }

    public function test_kode_promo_salah_kedaluwarsa_atau_nonaktif_ditolak(): void
    {
        $this->promo(['code' => 'LAMA', 'ends_at' => now()->subDays(2)->toDateString()]);
        $this->promo(['code' => 'MATI', 'is_active' => false]);
        $member = $this->member();

        $this->bookWithPromo($member, 'NGAWUR')->assertSessionHasErrors('promo_code');
        $this->bookWithPromo($member, 'LAMA')->assertSessionHasErrors('promo_code');
        $this->bookWithPromo($member, 'MATI')->assertSessionHasErrors('promo_code');
        $this->assertSame(0, Booking::count());
    }

    public function test_potongan_rupiah_tidak_membuat_total_di_bawah_minimum(): void
    {
        $this->promo(['code' => 'GRATIS', 'type' => 'fixed', 'value' => 999999]);

        $this->bookWithPromo($this->member(), 'GRATIS')->assertSessionHasNoErrors();

        $this->assertEquals(\App\Models\PromoCode::MIN_TOTAL, Booking::first()->total_price);
    }

    
    // ------------------------------------------------------------------
    // 12. DAFTAR TUNGGU (antre urut, giliran 15 menit, tutup H-1)
    // ------------------------------------------------------------------

    private function fullSchedule(int $daysAhead = 3): array
    {
        $class = $this->regularClass();
        $schedule = $this->schedule($class, 1, $daysAhead);
        $this->book($this->member(), $class, [$schedule->id], 1);   // jadwal penuh (1/1)

        return [$class, $schedule, Booking::first()];
    }

    private function joinWaitlist(User $user, $schedule)
    {
        return $this->actingAs($user)->postJson("/schedules/{$schedule->id}/waitlist", ['participants' => 1]);
    }

    public function test_slot_kosong_ditahan_15_menit_untuk_antrean_pertama(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        [$class, $schedule, $penuh] = $this->fullSchedule();

        $pertama = $this->member();
        $kedua = $this->member();
        $this->joinWaitlist($pertama, $schedule)->assertOk()->assertJson(['position' => 1]);
        $this->joinWaitlist($kedua, $schedule)->assertOk()->assertJson(['position' => 2]);

        // Belum ada slot → belum ada email.
        $this->artisan('waitlist:notify')->assertSuccessful();
        \Illuminate\Support\Facades\Notification::assertNothingSent();

        // Ada yang batal → hanya antrean pertama yang dapat giliran (sekali saja).
        $penuh->update(['status' => 'cancelled']);
        $this->artisan('waitlist:notify')->assertSuccessful();
        $this->artisan('waitlist:notify')->assertSuccessful();

        \Illuminate\Support\Facades\Notification::assertSentToTimes($pertama, \App\Notifications\WaitlistSlotOpen::class, 1);
        \Illuminate\Support\Facades\Notification::assertNotSentTo($kedua, \App\Notifications\WaitlistSlotOpen::class);

        // Selama giliran, member lain tidak bisa mengambil slotnya.
        $this->book($this->member(), $class, [$schedule->id], 1)->assertSessionHasErrors('participants');

        // Pemilik giliran bisa booking → otomatis keluar dari daftar tunggu.
        $this->book($pertama, $class, [$schedule->id], 1)->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('waitlists', ['user_id' => $pertama->id]);
    }

    public function test_giliran_habis_pindah_ke_antrean_berikutnya(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        [, $schedule, $penuh] = $this->fullSchedule();

        $pertama = $this->member();
        $kedua = $this->member();
        $this->joinWaitlist($pertama, $schedule);
        $this->joinWaitlist($kedua, $schedule);

        $penuh->update(['status' => 'cancelled']);
        $this->artisan('waitlist:notify');

        // 16 menit kemudian pemilik giliran belum booking.
        $this->travel(16)->minutes();
        $this->artisan('waitlist:notify');

        \Illuminate\Support\Facades\Notification::assertSentTo($pertama, \App\Notifications\WaitlistEnded::class,
            fn ($n) => $n->reason === 'expired');
        \Illuminate\Support\Facades\Notification::assertSentTo($kedua, \App\Notifications\WaitlistSlotOpen::class);
        $this->assertDatabaseMissing('waitlists', ['user_id' => $pertama->id]);
    }

    public function test_daftar_tunggu_ditutup_h1_dan_member_dapat_kabar(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        [, $schedule] = $this->fullSchedule(daysAhead: 3);

        $menunggu = $this->member();
        $this->joinWaitlist($menunggu, $schedule)->assertOk();

        // Lompat ke 23 jam sebelum jadwal mulai (sudah lewat batas H-1).
        $this->travelTo(\App\Models\Waitlist::startsAt($schedule->fresh())->subHours(23));
        $this->artisan('waitlist:notify');

        \Illuminate\Support\Facades\Notification::assertSentTo($menunggu, \App\Notifications\WaitlistEnded::class,
            fn ($n) => $n->reason === 'closed');
        $this->assertDatabaseCount('waitlists', 0);

        // Setelah ditutup, tidak bisa gabung lagi.
        $this->joinWaitlist($this->member(), $schedule)->assertStatus(422);
    }

    public function test_tidak_bisa_masuk_daftar_tunggu_kalau_slot_masih_ada(): void
    {
        $class = $this->regularClass();
        $schedule = $this->schedule($class, capacity: 6);

        $this->joinWaitlist($this->member(), $schedule)->assertStatus(422);
        $this->assertDatabaseCount('waitlists', 0);
    }

    public function test_member_bisa_keluar_dan_admin_bisa_melihat_daftar_tunggu(): void
    {
        [, $schedule] = $this->fullSchedule();

        $member = $this->member();
        $this->joinWaitlist($member, $schedule)->assertOk();

        $this->actingAs($this->admin())
            ->get('/admin/waitlists')
            ->assertOk()
            ->assertSee($member->email)
            ->assertSee('Antrean ke-1');

        $this->actingAs($member)->get('/member')->assertOk()->assertSee('Daftar Tungguku');
        $this->actingAs($member)->get('/classes')->assertOk()->assertSee('1 orang di daftar tunggu');
        $this->actingAs($member)->get('/admin/waitlists')->assertForbidden();

        $this->actingAs($member)->deleteJson("/schedules/{$schedule->id}/waitlist")->assertOk();
        $this->assertDatabaseCount('waitlists', 0);
    }
    
    // ------------------------------------------------------------------
    // 13. HAPUS JADWAL (tetap di tab yang sama + hapus massal)
    // ------------------------------------------------------------------

    public function test_hapus_jadwal_kembali_ke_tab_yang_sama_dan_bisa_hapus_banyak(): void
    {
        $class = $this->regularClass();
        $a = $this->schedule($class, 6, 3);
        $b = $this->schedule($class, 6, 4);
        $c = $this->schedule($class, 6, 5);
        $admin = $this->admin();

        // Hapus satu dari tab Daftar → kembali ke tab Daftar.
        $this->actingAs($admin)
            ->from('/admin/schedules?tab=daftar&page=1')
            ->delete("/admin/schedules/{$a->id}")
            ->assertRedirect('/admin/schedules?tab=daftar&page=1');

        // Hapus banyak sekaligus.
        $this->actingAs($admin)
            ->from('/admin/schedules?tab=daftar')
            ->delete('/admin/schedules-bulk', ['ids' => [$b->id, $c->id]])
            ->assertRedirect('/admin/schedules?tab=daftar')
            ->assertSessionHas('success', '2 jadwal berhasil dihapus.');

        $this->assertDatabaseCount('class_schedules', 0);
    }

    public function test_jadwal_hilang_otomatis_3_jam_setelah_selesai_kecuali_ada_booking(): void
    {
        $this->travelTo(now('Asia/Makassar')->setTime(14, 0));

        $class = $this->regularClass();
        $location = TrainingLocation::firstOrCreate(
            ['name' => 'Lapangan Tes'],
            ['address' => 'Samarinda', 'google_maps_link' => 'https://maps.google.com', 'is_active' => true]
        );
        $make = fn ($start, $end) => ClassSchedule::create([
            'class_id' => $class->id, 'location_id' => $location->id,
            'schedule_date' => now('Asia/Makassar')->toDateString(),
            'start_time' => $start, 'end_time' => $end, 'capacity' => 6, 'is_available' => true,
        ]);

        $lama = $make('08:00', '10:00');          // selesai 4 jam lalu → dihapus
        $baru = $make('11:00', '12:00');          // selesai 2 jam lalu → tetap
        $adaBooking = $make('07:00', '09:00');    // selesai 5 jam lalu, tapi ada booking → disimpan

        $booking = new Booking();
        $booking->forceFill([
            'user_id' => $this->member()->id, 'class_name' => 'Kelas Tes', 'booking_date' => now()->toDateString(),
            'booking_time' => '07:00', 'status' => 'confirmed', 'payment_status' => 'paid',
            'total_price' => 100000, 'participants' => 1, 'total_sessions' => 1,
        ])->save();
        $booking->schedules()->attach($adaBooking->id);

        // Tab Daftar default hanya menampilkan jadwal yang belum selesai > 3 jam.
        $this->actingAs($this->admin())->get('/admin/schedules?tab=daftar')
            ->assertOk()
            ->assertSee('11:00 - 12:00')
            ->assertDontSee('08:00 - 10:00');

        $this->artisan('schedules:delete-past')->assertSuccessful();

        $this->assertDatabaseMissing('class_schedules', ['id' => $lama->id]);
        $this->assertDatabaseHas('class_schedules', ['id' => $baru->id]);
        $this->assertDatabaseHas('class_schedules', ['id' => $adaBooking->id]);
    }

    
    // ------------------------------------------------------------------
    // 14. ANTI-BOT REGISTER
    // ------------------------------------------------------------------

    private function registerForm(array $overrides = []): array
    {
        return $overrides + [
            'name'                  => 'Ariq Sastra',
            'email'                 => 'ariq.' . uniqid() . '@gmail.com',
            'password'              => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            \App\Support\RegistrationGuard::TIMER => \App\Support\RegistrationGuard::token(),
        ];
    }

    public function test_manusia_biasa_bisa_daftar(): void
    {
        $form = $this->registerForm(['name' => "Kikania Agarista-O'Neil"]);
        $this->travel(10)->seconds();

        $this->post('/register', $form)->assertRedirect('/login')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => $form['email'], 'role' => 'member']);
    }

    public function test_bot_yang_mengisi_jebakan_atau_terlalu_cepat_tidak_jadi_akun(): void
    {
        // Mengisi kolom jebakan.
        $form = $this->registerForm(['contact_note' => 'https://spam.example']);
        $this->travel(10)->seconds();
        $this->post('/register', $form)->assertRedirect('/login');

        // Terlalu cepat (langsung kirim tanpa jeda).
        $this->post('/register', $this->registerForm());

        // Tanpa token waktu / token palsu.
        $this->post('/register', array_merge($this->registerForm(), [\App\Support\RegistrationGuard::TIMER => 'palsu']));

        $this->assertDatabaseCount('users', 0);
    }

    public function test_nama_berisi_link_dan_email_sementara_ditolak(): void
    {
        $spam = $this->registerForm(['name' => 'SCAM SERVICE 24/7: https://myxa.cc/abc']);
        $temp = $this->registerForm(['email' => 'abc@merepost.com']);
        $this->travel(10)->seconds();

        $this->post('/register', $spam)->assertSessionHasErrors('name');
        $this->post('/register', $temp)->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_pendaftaran_dibatasi_5_kali_per_jam(): void
    {
        $forms = collect(range(1, 6))->map(fn () => $this->registerForm());
        $this->travel(10)->seconds();

        foreach ($forms->take(5) as $form) {
            $this->post('/register', $form)->assertRedirect('/login');
        }

        $this->post('/register', $forms->last())->assertStatus(429);
    }

    // ------------------------------------------------------------------
    // 15. PENGAMAN LOGIN ADMIN
    // ------------------------------------------------------------------

    public function test_admin_wajib_google_tidak_bisa_masuk_pakai_password(): void
    {
        config(['services.admin.google_only' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'password' => 'rahasia123']);

        $this->post('/login', ['email' => $admin->email, 'password' => 'rahasia123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // Member biasa tetap bisa login pakai password.
        $member = User::factory()->create(['role' => 'member', 'password' => 'rahasia123']);
        $this->post('/login', ['email' => $member->email, 'password' => 'rahasia123'])->assertRedirect('/');
        $this->assertAuthenticatedAs($member);
    }

    public function test_admin_masuk_lewat_google_kalau_email_terdaftar(): void
    {
        config(['services.admin.google_only' => true, 'services.admin.emails' => ['bos@gmail.com']]);
        User::factory()->create(['role' => 'admin', 'email' => 'bos@gmail.com']);

        $google = \Mockery::mock(\Laravel\Socialite\Two\User::class);
        $google->shouldReceive('getEmail')->andReturn('bos@gmail.com');
        $google->shouldReceive('getId')->andReturn('g-123');
        $google->shouldReceive('getName')->andReturn('Bos');
        $google->shouldReceive('getAvatar')->andReturn(null);
        $google->user = ['email_verified' => true];
        \Laravel\Socialite\Facades\Socialite::shouldReceive('driver->user')->andReturn($google);

        $this->get('/auth/google/callback')->assertRedirect('/admin');
        $this->get('/admin')->assertOk();
    }

    public function test_role_admin_dengan_email_tidak_terdaftar_ditolak(): void
    {
        config(['services.admin.emails' => ['bos@gmail.com']]);
        $penyusup = User::factory()->create(['role' => 'admin', 'email' => 'lain@gmail.com']);

        $this->actingAs($penyusup)->get('/admin')->assertForbidden();
        $this->assertGuest();
    }

    
    // ------------------------------------------------------------------
    // 16. RIWAYAT PEMBAYARAN TETAP MENAMPILKAN NAMA MEMBER
    // ------------------------------------------------------------------

    public function test_nama_member_tetap_tampil_walau_booking_dan_akun_dihapus(): void
    {
        $member  = User::factory()->create(['role' => 'member', 'name' => 'Rina Putri']);
        $booking = Booking::create([
            'user_id' => $member->id, 'class_name' => 'Kelas Pemula', 'booking_date' => '2026-12-20',
            'booking_time' => '07:00:00', 'status' => 'confirmed', 'total_price' => 5000,
            'payment_status' => 'paid', 'participants' => 2,
        ]);
        $payment = PaymentTransaction::create([
            'booking_id' => $booking->id, 'order_id' => 'FLB-T-1', 'gross_amount' => 5000,
            'transaction_status' => 'settlement', 'paid_at' => now(),
        ]);

        $this->assertSame('Rina Putri', $payment->fresh()->member_name);

        // Member ganti nama di profil → halaman Payments ikut nama terbaru.
        $member->update(['name' => 'Rina Putri Ayu']);
        $this->actingAs($this->admin())->get('/admin/payments')->assertSee('Rina Putri Ayu');

        // Booking & akun dihapus → nama terakhir yang tersimpan tetap muncul.
        $booking->delete();
        $member->delete();
        $this->get('/admin/payments')->assertSee('Rina Putri Ayu')->assertSee('Kelas Pemula')->assertDontSee('Unknown');
    }
    
    // ------------------------------------------------------------------
    // 17. CEK KEAMANAN TAMBAHAN
    // ------------------------------------------------------------------

    public function test_nama_berisi_link_ditolak_juga_di_halaman_profil(): void
    {
        $member = $this->member();

        $this->actingAs($member)->put('/profile', [
            'name' => 'SCAM 24/7 https://myxa.cc', 'email' => $member->email,
        ])->assertSessionHasErrors('name');

        $this->assertNotSame('SCAM 24/7 https://myxa.cc', $member->fresh()->name);
    }

    public function test_akun_yang_didaftarkan_orang_lain_dikunci_saat_pemilik_gmail_login_google(): void
    {
        // Penyerang mendaftar duluan memakai Gmail korban + password miliknya.
        $akun = User::factory()->create([
            'role' => 'member', 'email' => 'korban@gmail.com',
            'password' => 'passwordpenyerang', 'email_verified_at' => null, 'google_id' => null,
        ]);

        $google = \Mockery::mock(\Laravel\Socialite\Two\User::class);
        $google->shouldReceive('getEmail')->andReturn('korban@gmail.com');
        $google->shouldReceive('getId')->andReturn('g-korban');
        $google->shouldReceive('getName')->andReturn('Korban');
        $google->shouldReceive('getAvatar')->andReturn(null);
        $google->user = ['email_verified' => true];
        \Laravel\Socialite\Facades\Socialite::shouldReceive('driver->user')->andReturn($google);

        $this->get('/auth/google/callback')->assertRedirect('/');
        $this->post('/logout');

        // Password penyerang sudah tidak berlaku.
        $this->post('/login', ['email' => 'korban@gmail.com', 'password' => 'passwordpenyerang'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertNotNull($akun->fresh()->email_verified_at);
    }

    public function test_maksimal_3_booking_belum_dibayar(): void
    {
        $member = $this->member();
        $class  = $this->regularClass();
        $ids    = collect(range(1, 4))->map(fn ($d) => $this->schedule($class, 6, $d)->id);

        foreach ($ids->take(3) as $id) {
            $this->book($member, $class, [$id])->assertSessionHasNoErrors();
        }

        $this->book($member, $class, [$ids->last()])->assertSessionHasErrors('payment');
        $this->assertSame(3, Booking::where('user_id', $member->id)->count());
    }

    public function test_login_dibatasi_5_kali_per_menit_per_email(): void
    {
        $member = User::factory()->create(['role' => 'member', 'password' => 'rahasia123']);

        foreach (range(1, 5) as $i) {
            $this->post('/login', ['email' => $member->email, 'password' => 'salah' . $i])
                ->assertSessionHasErrors('email');
        }

        // Percobaan ke-6 ditolak walaupun dari alamat internet lain.
        $this->withServerVariables(['REMOTE_ADDR' => '10.9.9.9'])
            ->post('/login', ['email' => $member->email, 'password' => 'rahasia123'])
            ->assertStatus(429);
    }

    public function test_halaman_memakai_header_keamanan(): void
    {
        $this->get('/login')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    // ------------------------------------------------------------------
    // 18. TUR PANDUAN MEMBER BARU + HALAMAN PANDUAN
    // ------------------------------------------------------------------

    public function test_tur_muncul_sekali_untuk_member_baru(): void
    {
        $member = $this->member();

        $this->actingAs($member)->get('/member')->assertOk()->assertSee('"autostart":true', false);

        // Selesai / lewati tur → tersimpan, tidak muncul otomatis lagi.
        $this->postJson('/tour/dashboard/done')->assertOk();
        $this->assertSame(['dashboard'], $member->fresh()->tours_done);
        $this->get('/member')->assertSee('"autostart":false', false);

        // Tombol "Ulangi tur" tetap bisa memunculkannya.
        $this->get('/member?tour=dashboard')->assertSee('"autostart":true', false);

        // Nama tur yang tidak dikenal ditolak.
        $this->postJson('/tour/sembarang/done')->assertNotFound();
    }

    public function test_halaman_panduan_dan_tur_booking_tersedia(): void
    {
        $member = $this->member();
        $class  = $this->regularClass();
        $this->schedule($class);

        $this->actingAs($member)->get('/panduan')->assertOk()->assertSee('Booking dalam 4 langkah');
        $this->get('/classes')->assertOk()->assertSee('flTourConfig', false);
        $this->get("/classes/{$class->id}/book")->assertOk()->assertSee('Lanjut ke Pembayaran', false)->assertSee('"name":"booking"', false);
    }

    public function test_admin_bisa_cek_ip_di_halaman_maintenance(): void
    {
        $this->actingAs($this->admin())->get('/admin/maintenance')->assertOk()->assertSee('Cek IP pengunjung');
    }
    
    // ------------------------------------------------------------------
    // 19. SYARAT & KETENTUAN, KEBIJAKAN REFUND, KONTAK WHATSAPP
    // ------------------------------------------------------------------

    public function test_halaman_kebijakan_bisa_dibuka_tanpa_login(): void
    {
        $this->get('/syarat-ketentuan')->assertOk()->assertSee('Syarat &amp; Ketentuan', false);
        $this->get('/kebijakan-refund')->assertOk()->assertSee('48 jam')->assertSee('wa.me/6281932600755', false);
        $this->get('/register')->assertOk()->assertSee('Dengan mendaftar, kamu menyetujui');
    }

    public function test_booking_lunas_punya_tombol_whatsapp_pindah_jadwal(): void
    {
        $member   = $this->member();
        $class    = $this->regularClass();
        $schedule = $this->schedule($class, 6, 5);

        $this->book($member, $class, [$schedule->id]);
        $booking = Booking::where('user_id', $member->id)->firstOrFail();
        $booking->update(['status' => 'confirmed', 'payment_status' => 'paid']);

        $this->actingAs($member)->get('/my-bookings')
            ->assertOk()
            ->assertSee('Pindah Jadwal / Refund')
            ->assertSee('Booking%20%23' . $booking->id, false);
    }

    // ------------------------------------------------------------------
    // 20. DISKON PAKET (4 sesi 10%, 6 sesi 15%)
    // ------------------------------------------------------------------

    public function test_harga_dan_label_diskon_paket(): void
    {
        $class = $this->regularClass(); // harga 100.000

        $this->assertSame([
            'per_meeting' => 100000,
            'monthly_4'   => 360000,
            'monthly_6'   => 510000,
        ], $class->packagePrices());

        $this->actingAs($this->member())->get("/classes/{$class->id}/book")
            ->assertSee('-10%')
            ->assertSee('-15%')
            ->assertSee('Rp360.000')
            ->assertSee('Rp510.000');
    }
    
    // ------------------------------------------------------------------
    // 21. LEVEL MEMBER + VOUCHER
    // ------------------------------------------------------------------

    /** Buat booking lunas untuk jadwal-jadwal tertentu (hari relatif dari sekarang, negatif = sudah lewat). */
    private function paidSessions(User $user, array $days, string $package = 'per_meeting'): Booking
    {
        $class = TennisClass::first() ?? $this->regularClass();
        $schedules = collect($days)->map(fn ($d) => $this->schedule($class, 6, $d));

        $booking = Booking::create([
            'user_id' => $user->id, 'class_name' => $class->name,
            'booking_date' => $schedules->first()->schedule_date, 'booking_time' => '08:00:00',
            'status' => 'confirmed', 'payment_status' => 'paid', 'payment_method' => $package,
            'total_price' => 100000, 'participants' => 1, 'total_sessions' => count($days), 'used_sessions' => 0,
        ]);
        $booking->schedules()->attach($schedules->pluck('id'));

        return $booking;
    }

    public function test_naik_level_setelah_6_sesi_dan_dapat_voucher_pribadi(): void
    {
        Notification::fake();
        $member = $this->member();
        $this->paidSessions($member, [-10, -9, -8, -7, -6, -5]);

        $this->artisan('members:sync-levels')->assertSuccessful();

        $member->refresh();
        $this->assertSame('rally', $member->level);
        $voucher = \App\Models\PromoCode::where('user_id', $member->id)->firstOrFail();
        $this->assertEquals(10, $voucher->value);
        $this->assertStringStartsWith('RALLY-', $voucher->code);
        Notification::assertSentTo($member, \App\Notifications\LevelChanged::class, fn ($n) => $n->type === 'up');

        // Voucher pribadi tidak bisa dipakai member lain, dan potongannya maks. Rp100.000.
        $this->assertNull($voucher->problemFor($member));
        $this->assertNotNull($voucher->problemFor($this->member()));
        $voucher->update(['value' => 25]);
        $this->assertSame(100000, $voucher->discountFor(1000000));

        $this->actingAs($member)->get('/member')->assertSee('Rally')->assertSee($voucher->code);
    }

    public function test_beli_paket_6_sesi_langsung_rally(): void
    {
        Notification::fake();
        $member = $this->member();
        $this->paidSessions($member, [2, 3, 4, 5, 6, 7], 'monthly_6');

        \App\Support\MemberLevel::sync($member);

        $this->assertSame('rally', $member->fresh()->level);
    }

    public function test_level_turun_setelah_14_hari_dengan_peringatan_hari_ke_7(): void
    {
        Notification::fake();
        $member = $this->member();
        $this->paidSessions($member, [-12, -11, -10, -9, -8, -2]);
        \App\Support\MemberLevel::sync($member);
        $this->assertSame('rally', $member->fresh()->level);

        // Hari ke-7 sejak latihan terakhir → peringatan.
        $this->travel(6)->days();
        $this->assertSame('warned', \App\Support\MemberLevel::sync($member->fresh()));
        Notification::assertSentTo($member, \App\Notifications\LevelChanged::class, fn ($n) => $n->type === 'warning');

        // Hari ke-14 → turun satu level.
        $this->travel(7)->days();
        $this->assertSame('down', \App\Support\MemberLevel::sync($member->fresh()));
        $this->assertSame('rookie', $member->fresh()->level);

        // Latihan lagi (besoknya) → kembali ke Rally, TANPA voucher kedua.
        $this->paidSessions($member, [0]);
        $this->travel(1)->days();
        $this->assertSame('up', \App\Support\MemberLevel::sync($member->fresh()));
        $this->assertSame('rally', $member->fresh()->level);
        $this->assertSame(1, \App\Models\PromoCode::where('user_id', $member->id)->count());
    }

    public function test_level_tidak_turun_kalau_masih_punya_jadwal_lunas(): void
    {
        Notification::fake();
        $member = $this->member();
        $this->paidSessions($member, [-30, -29, -28, -27, -26, -25]);
        $this->paidSessions($member, [5]); // jadwal yang akan datang (misalnya dipindah FORMLAB)

        // Latihan terakhir 25 hari lalu, tapi masih ada jadwal lunas → tidak turun / tidak diperingatkan.
        \App\Support\MemberLevel::sync($member);
        $this->travel(3)->days();
        $this->assertNull(\App\Support\MemberLevel::sync($member->fresh()));
        $this->assertSame('rally', $member->fresh()->level);
    }

    // ---------- Minimal 3 peserta (H-1) ----------

    private function paidOn(ClassSchedule $schedule, int $participants): Booking
    {
        $booking = Booking::create([
            'user_id' => $this->member()->id, 'class_name' => 'Kelas Tes',
            'booking_date' => $schedule->schedule_date, 'booking_time' => '08:00:00',
            'status' => 'confirmed', 'payment_status' => 'paid', 'payment_method' => 'per_meeting',
            'total_price' => 100000, 'participants' => $participants, 'total_sessions' => 1, 'used_sessions' => 0,
        ]);
        $booking->schedules()->attach($schedule->id);

        return $booking;
    }

    private function scheduleInHours(int $hours): ClassSchedule
    {
        $start = now('Asia/Makassar')->addHours($hours)->startOfHour();
        $schedule = $this->schedule($this->regularClass(), 6);
        $schedule->update([
            'schedule_date' => $start->toDateString(),
            'start_time'    => $start->format('H:i'),
            'end_time'      => $start->copy()->addHours(2)->format('H:i'),
        ]);

        return $schedule->fresh();
    }

    public function test_h1_kurang_peserta_kabari_member_dan_admin_sekali_saja(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $schedule = $this->scheduleInHours(20);
        $a = $this->paidOn($schedule, 1);
        $b = $this->paidOn($schedule, 1);

        $this->artisan('schedules:check-minimum')->assertSuccessful();
        $this->artisan('schedules:check-minimum')->assertSuccessful();

        Notification::assertSentToTimes($a->user, \App\Notifications\SessionBelowMinimum::class, 1);
        Notification::assertSentToTimes($b->user, \App\Notifications\SessionBelowMinimum::class, 1);
        Notification::assertSentToTimes($admin, \App\Notifications\AdminAlert::class, 1);
    }

    public function test_cukup_peserta_atau_masih_jauh_tidak_dikabari(): void
    {
        Notification::fake();
        $this->admin();

        $cukup = $this->scheduleInHours(20);
        $this->paidOn($cukup, 2);
        $this->paidOn($cukup, 1);

        $jauh = $this->scheduleInHours(40);
        $this->paidOn($jauh, 1);

        $this->artisan('schedules:check-minimum')->assertSuccessful();

        Notification::assertNothingSent();
    }
    
    // ---------- Tantangan progres ----------

    public function test_tantangan_minta_dicek_disetujui_dapat_voucher_pribadi(): void
    {
        Notification::fake();

        $admin = $this->admin();
        $member = $this->member();

        $this->actingAs($admin)->post('/admin/challenges', [
            'title' => 'Rally 20 pukulan', 'difficulty' => 'mudah', 'reward_percent' => 10, 'reward_max' => 50000,
        ])->assertSessionHas('success');
        $challenge = \App\Models\Challenge::first();

        $this->actingAs($member)->get('/tantangan')->assertOk()->assertSee('Rally 20 pukulan');

        $this->actingAs($member)->post("/tantangan/{$challenge->id}", ['note' => 'Siap dicek Sabtu'])
            ->assertSessionHas('success');

        // Tidak bisa minta dobel selagi menunggu.
        $this->actingAs($member)->post("/tantangan/{$challenge->id}")->assertSessionHas('error');

        $sub = \App\Models\ChallengeSubmission::first();
        $this->actingAs($admin)->get('/admin/challenges')->assertOk()->assertSee('Siap dicek Sabtu');

        $this->actingAs($admin)->post("/admin/challenge-submissions/{$sub->id}/approve")->assertSessionHas('success');

        $sub->refresh();
        $this->assertSame('approved', $sub->status);
        $this->assertSame($member->id, $sub->promoCode->user_id);
        $this->assertSame(10, (int) $sub->promoCode->value);
        $this->assertSame(50000, (int) $sub->promoCode->max_discount);
        Notification::assertSentTo($member, \App\Notifications\ChallengeResult::class);

        // Voucher hanya bisa dipakai pemiliknya, dan tantangan tidak bisa diulang.
        $this->assertNull($sub->promoCode->problemFor($member));
        $this->assertNotNull($sub->promoCode->problemFor($this->member()));
        $this->actingAs($member)->post("/tantangan/{$challenge->id}")->assertSessionHas('error');
    }

    public function test_tantangan_ditolak_member_bisa_minta_dicek_lagi(): void
    {
        Notification::fake();

        $admin = $this->admin();
        $member = $this->member();
        $challenge = \App\Models\Challenge::create(['title' => 'Servis masuk 5x', 'difficulty' => 'mudah', 'reward_percent' => 5, 'reward_max' => 50000]);

        $this->actingAs($member)->post("/tantangan/{$challenge->id}")->assertSessionHas('success');
        $sub = \App\Models\ChallengeSubmission::first();

        $this->actingAs($admin)->post("/admin/challenge-submissions/{$sub->id}/reject", ['admin_note' => 'Baru 3x masuk'])
            ->assertSessionHas('success');

        $this->assertSame(0, \App\Models\PromoCode::count());
        Notification::assertSentTo($member, \App\Notifications\ChallengeResult::class);

        $this->actingAs($member)->post("/tantangan/{$challenge->id}")->assertSessionHas('success');
    }

    public function test_hadiah_tantangan_dibatasi_dan_hanya_admin_yang_bisa_membuat(): void
    {
        $this->actingAs($this->member())->post('/admin/challenges', [
            'title' => 'X', 'difficulty' => 'mudah', 'reward_percent' => 10, 'reward_max' => 50000,
        ])->assertForbidden();

        $this->actingAs($this->admin())->post('/admin/challenges', [
            'title' => 'Terlalu besar', 'difficulty' => 'sulit', 'reward_percent' => 50, 'reward_max' => 500000,
        ])->assertSessionHasErrors(['reward_percent', 'reward_max']);

        $this->assertSame(0, \App\Models\Challenge::count());
    }
}