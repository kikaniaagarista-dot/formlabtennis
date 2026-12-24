<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\PushSubscription;
use App\Support\PushNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PushSubscriptionController extends Controller
{
    /** Simpan langganan notifikasi dari browser/HP member. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'endpoint'    => ['required', 'string', 'max:1000', 'starts_with:https://'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth'   => ['required', 'string', 'max:255'],
        ]);

        $subscription = PushSubscription::updateOrCreate(
            ['endpoint_hash' => hash('sha256', $data['endpoint'])],
            [
                'user_id'    => $request->user()->id,
                'endpoint'   => $data['endpoint'],
                'public_key' => $data['keys']['p256dh'],
                'auth_token' => $data['keys']['auth'],
                'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            ]
        );

        // Notifikasi uji, hanya saat perangkat ini baru pertama kali diaktifkan.
        if ($subscription->wasRecentlyCreated) {
            PushNotifier::toUser(
                $request->user(),
                'Notifikasi aktif ✅',
                'Kamu akan dapat kabar saat ada jadwal latihan baru di FORMLAB.',
                route('member.classes')
            );
        }

        return response()->json(['ok' => true]);
    }

    /** Matikan notifikasi untuk perangkat ini. */
    public function destroy(Request $request)
    {
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:1000'],
        ]);

        PushSubscription::where('endpoint_hash', hash('sha256', $data['endpoint']))
            ->where('user_id', $request->user()->id)
            ->delete();

        return response()->json(['ok' => true]);
    }
}