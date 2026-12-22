<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Challenge;
use App\Models\ChallengeSubmission;
use App\Models\PromoCode;
use App\Notifications\ChallengeResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ChallengeController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab') === 'riwayat' ? 'riwayat' : 'cek';

        $challenges = Challenge::withCount([
                'submissions as approved_count' => fn ($q) => $q->where('status', 'approved'),
            ])
            ->orderByDesc('is_active')
            ->latest('id')
            ->get();

        $submissions = ChallengeSubmission::with(['challenge', 'user', 'promoCode'])
            ->when($tab === 'cek', fn ($q) => $q->where('status', 'pending')->oldest())
            ->when($tab === 'riwayat', fn ($q) => $q->where('status', '!=', 'pending')->latest('reviewed_at'))
            ->paginate(20)
            ->withQueryString();

        $pendingCount = ChallengeSubmission::where('status', 'pending')->count();

        return view('admin.challenges', compact('challenges', 'submissions', 'tab', 'pendingCount'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'          => ['required', 'string', 'max:120'],
            'description'    => ['nullable', 'string', 'max:1000'],
            'difficulty'     => ['required', 'in:' . implode(',', array_keys(Challenge::DIFFICULTIES))],
            'reward_percent' => ['required', 'integer', 'between:1,' . Challenge::MAX_REWARD_PERCENT],
            'reward_max'     => ['required', 'integer', 'between:5000,' . Challenge::MAX_REWARD_RUPIAH],
        ]);

        Challenge::create($data + ['is_active' => true]);

        return back()->with('success', 'Tantangan dibuat dan langsung tampil untuk member.');
    }

    public function toggle(Challenge $challenge)
    {
        $challenge->update(['is_active' => ! $challenge->is_active]);

        return back()->with('success', $challenge->is_active ? 'Tantangan diaktifkan.' : 'Tantangan disembunyikan dari member.');
    }

    public function destroy(Challenge $challenge)
    {
        if ($challenge->submissions()->exists()) {
            return back()->with('error', 'Tantangan ini sudah punya pengajuan member. Nonaktifkan saja supaya riwayatnya tetap ada.');
        }

        $challenge->delete();

        return back()->with('success', 'Tantangan dihapus.');
    }

    /** Setujui: buat voucher pribadi lalu kirim email ke member. */
    public function approve(ChallengeSubmission $submission)
    {
        if ($submission->status !== 'pending') {
            return back()->with('error', 'Pengajuan ini sudah diproses.');
        }

        $challenge = $submission->challenge;

        DB::transaction(function () use ($submission, $challenge) {
            do {
                $code = 'CHAL-' . strtoupper(Str::random(5));
            } while (PromoCode::where('code', $code)->exists());

            $promo = PromoCode::create([
                'user_id'        => $submission->user_id,
                'code'           => $code,
                'type'           => 'percent',
                'value'          => $challenge->reward_percent,
                'max_discount'   => $challenge->reward_max,
                'max_uses'       => 1,
                'one_per_member' => true,
                'starts_at'      => now('Asia/Makassar')->toDateString(),
                'ends_at'        => now('Asia/Makassar')->addDays(Challenge::VOUCHER_DAYS)->toDateString(),
                'is_active'      => true,
                'source'         => 'challenge:' . $challenge->id,
            ]);

            $submission->update([
                'status'        => 'approved',
                'promo_code_id' => $promo->id,
                'reviewed_at'   => now(),
            ]);
        });

        $this->notify($submission->fresh(['challenge', 'user', 'promoCode']));

        return back()->with('success', 'Disetujui. Voucher terkirim ke ' . ($submission->user->name ?? 'member') . '.');
    }

    public function reject(Request $request, ChallengeSubmission $submission)
    {
        if ($submission->status !== 'pending') {
            return back()->with('error', 'Pengajuan ini sudah diproses.');
        }

        $data = $request->validate([
            'admin_note' => ['required', 'string', 'max:500'],
        ], [
            'admin_note.required' => 'Tulis alasan singkat supaya member tahu apa yang perlu diperbaiki.',
        ]);

        $submission->update([
            'status'      => 'rejected',
            'admin_note'  => $data['admin_note'],
            'reviewed_at' => now(),
        ]);

        $this->notify($submission->fresh(['challenge', 'user']));

        return back()->with('success', 'Ditolak. Member bisa minta dicek lagi setelah latihan.');
    }

    private function notify(ChallengeSubmission $submission): void
    {
        try {
            $submission->user?->notify(new ChallengeResult($submission));
        } catch (\Throwable $e) {
            Log::warning('Email hasil tantangan gagal dikirim', ['submission_id' => $submission->id, 'error' => $e->getMessage()]);
        }
    }
}