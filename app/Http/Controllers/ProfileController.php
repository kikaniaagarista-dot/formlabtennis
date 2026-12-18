<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use App\Support\RegistrationGuard;

class ProfileController extends Controller
{
    /**
     * Halaman Profil Saya (untuk member & admin).
     */
    public function edit(Request $request)
    {
        return view('profile', ['user' => $request->user()]);
    }

    /**
     * Simpan nama, email, dan foto profil.
     */
    public function update(Request $request)
    {
        $user = $request->user();
        $isGoogle = (bool) $user->google_id;

        // Aturan nama & email sama dengan halaman Register (anti-spam).
        $request->merge(['name' => trim(preg_replace('/\s+/', ' ', (string) $request->input('name')))]);

        $validated = $request->validate([
            'name'             => ['required', 'string', 'min:2', 'max:60', "regex:/^[\pL\s.'-]+$/u"],
            // Email akun Google mengikuti Gmail-nya, jadi tidak bisa diganti di sini.
            'email'            => $isGoogle
                ? 'prohibited'
                : [
                    'required', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($user->id),
                    function ($attribute, $value, $fail) {
                        if (RegistrationGuard::isDisposable($value)) {
                            $fail('Gunakan email pribadi yang aktif (bukan email sementara).');
                        }
                    },
                ],
            'current_password' => 'nullable|string',
            'photo'            => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'remove_photo'     => 'nullable|boolean',
        ], [
            'photo.image' => 'File foto harus berupa gambar.',
            'photo.max'   => 'Ukuran foto maksimal 2 MB.',
            'name.regex'  => 'Nama hanya boleh berisi huruf dan spasi (tanpa angka atau link).',
            'name.min'    => 'Nama terlalu pendek.',
            'name.max'    => 'Nama maksimal 60 karakter.',
        ]);

        // Ganti email wajib konfirmasi sandi saat ini (demi keamanan).
        if (! $isGoogle && strtolower($validated['email']) !== strtolower($user->email)) {
            if (! Hash::check((string) ($validated['current_password'] ?? ''), $user->password)) {
                return back()
                    ->withInput()
                    ->withErrors(['current_password' => 'Sandi saat ini salah. Email tidak diganti.']);
            }

            $user->email = strtolower($validated['email']);
        }

        $user->name = $validated['name'];

        $disk = Storage::disk(config('filesystems.avatar_disk'));

        // Hapus foto lama hasil upload (foto dari Google tidak perlu dihapus).
        $deleteOldUpload = function () use ($user, $disk) {
            if ($user->avatar && ! str_starts_with($user->avatar, 'http')) {
                $disk->delete($user->avatar);
            }
        };

        if ($request->hasFile('photo')) {
            $deleteOldUpload();
            $user->avatar = $request->file('photo')->store('avatars', [
                'disk'       => config('filesystems.avatar_disk'),
                'visibility' => 'public',
            ]);
        } elseif ($request->boolean('remove_photo')) {
            $deleteOldUpload();
            $user->avatar = null;
        }

        $user->save();

        return redirect()->route('profile.edit')->with('success', 'Profil berhasil disimpan!');
    }

    /**
     * Ganti atau hapus gambar latar profil.
     */
    public function updateCover(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'cover'        => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'remove_cover' => 'nullable|boolean',
        ], [
            'cover.image' => 'File latar harus berupa gambar.',
            'cover.max'   => 'Ukuran gambar latar maksimal 4 MB.',
        ]);

        $disk = Storage::disk(config('filesystems.avatar_disk'));

        if ($request->hasFile('cover')) {
            // Hapus latar lama supaya penyimpanan tidak penuh.
            if ($user->cover) {
                $disk->delete($user->cover);
            }

            $user->cover = $request->file('cover')->store('covers', [
                'disk'       => config('filesystems.avatar_disk'),
                'visibility' => 'public',
            ]);
        } elseif ($request->boolean('remove_cover') && $user->cover) {
            $disk->delete($user->cover);
            $user->cover = null;
        }

        $user->save();

        return redirect()->route('profile.edit')->with('success', 'Gambar latar berhasil diperbarui!');
    }   
    /**
     * Ganti / buat sandi.
     */
    public function updatePassword(Request $request)
    {
        $user = $request->user();

        $rules = ['password' => 'required|string|min:8|confirmed'];

        // Akun biasa wajib isi sandi lama. Akun Google boleh membuat sandi baru langsung.
        if (! $user->google_id) {
            $rules['current_password'] = 'required|current_password';
        }

        $request->validate($rules, [
            'current_password.current_password' => 'Sandi saat ini salah.',
            'password.confirmed'                => 'Konfirmasi sandi baru tidak sama.',
            'password.min'                      => 'Sandi baru minimal 8 karakter.',
        ]);

        $user->password = $request->input('password');
        $user->save();

        return redirect()->route('profile.edit')->with('success', 'Sandi berhasil diperbarui!');
    }
}