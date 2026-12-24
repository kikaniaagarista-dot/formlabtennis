<?php

namespace App\Support;

use App\Models\PushSubscription;
use App\Models\User;

/**
 * Kirim notifikasi push ke member (dijalankan setelah halaman admin selesai dimuat,
 * supaya admin tidak menunggu proses kirim).
 */
class PushNotifier
{
    /** Kirim ke semua member yang mengaktifkan notifikasi. */
    public static function toMembers(string $title, string $body, string $url): void
    {
        if (! WebPush::configured()) {
            return;
        }

        dispatch(function () use ($title, $body, $url) {
            PushSubscription::whereHas('user', fn ($query) => $query->where('role', 'member'))
                ->chunkById(100, function ($subscriptions) use ($title, $body, $url) {
                    foreach ($subscriptions as $subscription) {
                        WebPush::send($subscription, self::payload($title, $body, $url));
                    }
                });
        })->afterResponse();
    }

    /** Kirim ke semua perangkat milik satu user (mis. notifikasi uji saat baru diaktifkan). */
    public static function toUser(User $user, string $title, string $body, string $url): void
    {
        if (! WebPush::configured()) {
            return;
        }

        $userId = $user->id;

        dispatch(function () use ($userId, $title, $body, $url) {
            PushSubscription::where('user_id', $userId)->get()
                ->each(fn ($subscription) => WebPush::send($subscription, self::payload($title, $body, $url)));
        })->afterResponse();
    }

    private static function payload(string $title, string $body, string $url): array
    {
        return [
            'title' => $title,
            'body'  => $body,
            'url'   => $url,
            'icon'  => asset('apple-touch-icon.png'),
            'tag'   => 'formlab-' . md5($title . $body),
        ];
    }
}