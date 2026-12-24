<?php

namespace App\Support;

use App\Models\PushSubscription;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Pengirim notifikasi push (standar Web Push) tanpa paket tambahan.
 *
 * - Isi pesan dienkripsi sesuai RFC 8291 (aes128gcm), jadi hanya HP member yang bisa membacanya.
 * - Setiap kiriman ditandatangani kunci VAPID (RFC 8292) supaya server push tahu ini dari FORMLAB.
 * Hanya memakai fungsi openssl bawaan PHP.
 */
class WebPush
{
    /** Awalan DER untuk kunci publik EC P-256 (SubjectPublicKeyInfo). */
    private const P256_SPKI_PREFIX = '3059301306072a8648ce3d020106082a8648ce3d030107034200';

    /** Sudah diatur? (kunci VAPID ada di .env) */
    public static function configured(): bool
    {
        return filled(config('formlab.vapid.public_key')) && filled(config('formlab.vapid.private_key'));
    }

    /** Buat sepasang kunci VAPID baru (base64url). */
    public static function generateKeys(): array
    {
        $key = self::newKeyPair();

        $ec = openssl_pkey_get_details($key)['ec'];

        return [
            'public'  => self::b64url("\x04" . self::pad32($ec['x']) . self::pad32($ec['y'])),
            'private' => self::b64url(self::pad32($ec['d'])),
        ];
    }

    /**
     * Kirim satu notifikasi ke satu langganan.
     * Langganan yang sudah mati (HP mencabut izin / data browser dihapus) otomatis dihapus.
     *
     * @return bool true kalau diterima server push
     */
    public static function send(PushSubscription $subscription, array $payload): bool
    {
        if (! self::configured()) {
            return false;
        }

        try {
            $body = self::encrypt(
                json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                $subscription->public_key,
                $subscription->auth_token
            );

            $response = Http::timeout(10)
                ->withHeaders([
                    'Authorization'    => self::vapidHeader($subscription->endpoint),
                    'Content-Encoding' => 'aes128gcm',
                    'TTL'              => '86400',
                    'Urgency'          => 'normal',
                ])
                ->withBody($body, 'application/octet-stream')
                ->post($subscription->endpoint);
        } catch (\Throwable $e) {
            Log::warning('Web push gagal dikirim: ' . $e->getMessage());

            return false;
        }

        // 404/410 = langganan sudah tidak berlaku → hapus supaya tidak dikirimi lagi.
        if (in_array($response->status(), [404, 410], true)) {
            $subscription->delete();

            return false;
        }

        if (! $response->successful()) {
            Log::warning('Web push ditolak server push', ['status' => $response->status()]);

            return false;
        }

        return true;
    }

    /** Enkripsi isi pesan (RFC 8291, content-encoding aes128gcm). */
    public static function encrypt(string $plaintext, string $userPublicKey, string $userAuth): string
    {
        $uaPublic = self::b64urlDecode($userPublicKey);
        $authSecret = self::b64urlDecode($userAuth);

        if (strlen($uaPublic) !== 65 || $uaPublic[0] !== "\x04" || strlen($authSecret) !== 16) {
            throw new RuntimeException('Kunci langganan push tidak valid.');
        }

        // Kunci sementara milik server untuk pesan ini saja.
        $local = self::newKeyPair();
        $ec = openssl_pkey_get_details($local)['ec'];
        $asPublic = "\x04" . self::pad32($ec['x']) . self::pad32($ec['y']);

        $sharedSecret = openssl_pkey_derive(self::publicKeyPem($uaPublic), $local, 32);

        if ($sharedSecret === false) {
            throw new RuntimeException('Gagal membuat kunci bersama (ECDH).');
        }

        // HKDF sesuai RFC 8291.
        $prkKey = hash_hmac('sha256', $sharedSecret, $authSecret, true);
        $keyInfo = "WebPush: info\x00" . $uaPublic . $asPublic;
        $ikm = hash_hmac('sha256', $keyInfo . "\x01", $prkKey, true);

        $salt = random_bytes(16);
        $prk = hash_hmac('sha256', $ikm, $salt, true);
        $cek = substr(hash_hmac('sha256', "Content-Encoding: aes128gcm\x00\x01", $prk, true), 0, 16);
        $nonce = substr(hash_hmac('sha256', "Content-Encoding: nonce\x00\x01", $prk, true), 0, 12);

        // \x02 = penanda record terakhir.
        $tag = '';
        $cipher = openssl_encrypt($plaintext . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag);

        if ($cipher === false) {
            throw new RuntimeException('Gagal mengenkripsi pesan push.');
        }

        // Header: salt (16) | record size (4) | panjang key id (1) | key id (kunci publik server).
        return $salt . pack('N', 4096) . chr(strlen($asPublic)) . $asPublic . $cipher . $tag;
    }

    /** Header Authorization VAPID untuk server push tujuan. */
    public static function vapidHeader(string $endpoint): string
    {
        $parts = parse_url($endpoint);
        $audience = $parts['scheme'] . '://' . $parts['host'];

        $header = self::b64url(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $claims = self::b64url(json_encode([
            'aud' => $audience,
            'exp' => time() + 12 * 3600,
            'sub' => config('formlab.vapid.subject'),
        ], JSON_UNESCAPED_SLASHES));

        $signingInput = $header . '.' . $claims;

        if (! openssl_sign($signingInput, $derSignature, self::privateKeyPem(), OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Gagal menandatangani VAPID.');
        }

        $jwt = $signingInput . '.' . self::b64url(self::derToRaw($derSignature));

        return 'vapid t=' . $jwt . ', k=' . config('formlab.vapid.public_key');
    }
    /**
     * Buat kunci EC P-256 baru.
     * Di Windows (mis. Laragon) PHP kadang tidak menemukan openssl.cnf, jadi dicoba juga
     * file openssl.cnf bawaan PHP (folder extras\ssl) atau yang ditulis di OPENSSL_CONF_PATH.
     */
    private static function newKeyPair()
    {
        $options = [
            'private_key_type' => OPENSSL_KEYTYPE_EC,
            'curve_name'       => 'prime256v1',
        ];

        $key = openssl_pkey_new($options);

        if ($key === false) {
            $candidates = array_filter([
                env('OPENSSL_CONF_PATH'),
                dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'extras' . DIRECTORY_SEPARATOR . 'ssl' . DIRECTORY_SEPARATOR . 'openssl.cnf',
                dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'extras' . DIRECTORY_SEPARATOR . 'openssl' . DIRECTORY_SEPARATOR . 'openssl.cnf',
            ]);

            foreach ($candidates as $config) {
                if (is_file($config)) {
                    $key = openssl_pkey_new($options + ['config' => $config]);

                    if ($key !== false) {
                        break;
                    }
                }
            }
        }

        // Bersihkan antrean pesan error openssl supaya tidak tercampur ke proses lain.
        while (openssl_error_string() !== false) {
        }

        if ($key === false) {
            throw new RuntimeException('OpenSSL gagal membuat kunci. Isi OPENSSL_CONF_PATH di .env dengan lokasi file openssl.cnf.');
        }

        return $key;
    }
    
    /** Kunci privat VAPID (base64url dari .env) → PEM yang dimengerti openssl. */
    private static function privateKeyPem()
    {
        $d = self::b64urlDecode(config('formlab.vapid.private_key'));
        $public = self::b64urlDecode(config('formlab.vapid.public_key'));

        if (strlen($d) !== 32 || strlen($public) !== 65) {
            throw new RuntimeException('Kunci VAPID di .env tidak valid. Jalankan php artisan push:vapid.');
        }

        // SEC1 ECPrivateKey untuk kurva P-256.
        $der = hex2bin('30770201010420') . $d
            . hex2bin('a00a06082a8648ce3d030107a144034200') . $public;

        $pem = "-----BEGIN EC PRIVATE KEY-----\n"
            . chunk_split(base64_encode($der), 64, "\n")
            . "-----END EC PRIVATE KEY-----\n";

        $key = openssl_pkey_get_private($pem);

        if ($key === false) {
            throw new RuntimeException('Kunci VAPID tidak bisa dibaca.');
        }

        return $key;
    }

    /** Kunci publik mentah 65 byte → PEM. */
    private static function publicKeyPem(string $raw): string
    {
        $der = hex2bin(self::P256_SPKI_PREFIX) . $raw;

        return "-----BEGIN PUBLIC KEY-----\n"
            . chunk_split(base64_encode($der), 64, "\n")
            . "-----END PUBLIC KEY-----\n";
    }

    /** Tanda tangan ECDSA format DER → r||s (64 byte) seperti yang diminta JWT. */
    private static function derToRaw(string $der): string
    {
        $offset = 2;

        if (ord($der[1]) & 0x80) {
            $offset += ord($der[1]) & 0x7f;
        }

        $parts = [];

        for ($i = 0; $i < 2; $i++) {
            $offset++; // tag INTEGER (0x02)
            $length = ord($der[$offset++]);
            $value = ltrim(substr($der, $offset, $length), "\x00");
            $parts[] = str_pad($value, 32, "\x00", STR_PAD_LEFT);
            $offset += $length;
        }

        return $parts[0] . $parts[1];
    }

    private static function pad32(string $value): string
    {
        return str_pad($value, 32, "\x00", STR_PAD_LEFT);
    }

    public static function b64url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public static function b64urlDecode(string $data): string
    {
        $data = strtr($data, '-_', '+/');

        return base64_decode($data . str_repeat('=', (4 - strlen($data) % 4) % 4), true) ?: '';
    }
}