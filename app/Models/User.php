<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'email', 'password', 'role', 'google_id', 'avatar'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'tours_done' => 'array',
            'level_dropped_at' => 'datetime',
            'level_warned_at' => 'datetime',
                        'password' => 'hashed',
        ];
    }
    
    /** Perangkat yang mengaktifkan notifikasi push. */
    public function pushSubscriptions()
    {
        return $this->hasMany(PushSubscription::class);
    }

    /**
     * Alamat gambar latar profil. Kalau belum diatur, pakai gambar bawaan.
     */
    public function coverUrl(): string
    {
        if (! $this->cover) {
            return asset('images/hero-tenis.png');
        }

        return Storage::disk(config('filesystems.avatar_disk'))->url($this->cover);
    }

    /**
     * Link foto profil siap pakai di <img>.
     * - Foto dari Google tersimpan sebagai link lengkap (https://...).
     * - Foto upload sendiri tersimpan sebagai lokasi file di penyimpanan.
     */
    public function avatarUrl(): ?string
    {
        if (! $this->avatar) {
            return null;
        }

        if (str_starts_with($this->avatar, 'http')) {
            return $this->avatar;
        }

        return Storage::disk(config('filesystems.avatar_disk'))->url($this->avatar);
    }

    /**
     * Huruf awal nama untuk pengganti foto.
     */
    public function initials(): string
    {
        return strtoupper(mb_substr($this->name ?? '?', 0, 1));
    }

    
    /**
     * Member ganti nama / email di profil → salinan di riwayat pembayaran ikut diperbarui.
     */
    protected static function booted(): void
    {
        static::updated(function (User $user) {
            if ($user->wasChanged(['name', 'email'])) {
                \App\Models\PaymentTransaction::where('user_id', $user->id)->update([
                    'member_name'  => $user->name,
                    'member_email' => $user->email,
                ]);
            }
        });
    }
}