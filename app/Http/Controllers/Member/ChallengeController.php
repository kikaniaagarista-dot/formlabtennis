<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Challenge;
use App\Models\ChallengeSubmission;
use App\Support\AdminNotifier;
use Illuminate\Http\Request;

class ChallengeController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $challenges = Challenge::where('is_active', true)
            ->orderByRaw("CASE difficulty WHEN 'mudah' THEN 1 WHEN 'sedang' THEN 2 ELSE 3 END")
            ->orderBy('id')
            ->get();

        // Pengajuan terakhir member untuk tiap tantangan.
        $latest = ChallengeSubmission::with('promoCode')
            ->where('user_id', $user->id)
            ->latest('id')
            ->get()
            ->unique('challenge_id')
            ->keyBy('challenge_id');

        $doneCount = ChallengeSubmission::where('user_id', $user->id)
            ->where('status', 'approved')
            ->distinct('challenge_id')
            ->count('challenge_id');

        return view('member.challenges', compact('challenges', 'latest', 'doneCount'));
    }

    /** Member minta dicek coach (tanpa upload, coach melihat langsung saat latihan). */
    public function store(Request $request, Challenge $challenge)
    {
        abort_unless($challenge->is_active, 404);

        $user = $request->user();

        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        // Tidak bisa minta lagi kalau masih menunggu atau sudah disetujui.
        $existing = ChallengeSubmission::where('user_id', $user->id)
            ->where('challenge_id', $challenge->id)
            ->whereIn('status', ['pending', 'approved'])
            ->first();

        if ($existing) {
            return back()->with('error', $existing->status === 'approved'
                ? 'Tantangan ini sudah kamu selesaikan.'
                : 'Kamu sudah minta dicek. Tunjukkan ke coach saat latihan ya.');
        }

        $submission = ChallengeSubmission::create([
            'challenge_id' => $challenge->id,
            'user_id'      => $user->id,
            'note'         => $data['note'] ?? null,
            'status'       => 'pending',
        ]);

        AdminNotifier::challengeSubmitted($submission);

        return back()->with('success', 'Siap! Tunjukkan ke coach di sesi latihan berikutnya. Hasilnya dikirim lewat email.');
    }
}