<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Support\RegistrationGuard;

class AuthController extends Controller
{
        public function showLogin()
        {
            return view('auth.login');
        }

        public function showRegister()
        {
            return view('auth.register');
        }

        public function register(Request $request)
        {
            // 1. Jebakan bot: pura-pura berhasil supaya bot tidak tahu dia diblokir.
            if ($reason = RegistrationGuard::botReason($request)) {
                RegistrationGuard::logBlocked($request, $reason);

                return redirect('/login')->with('success', 'Registration successful!');
            }

            // 2. Form dibuka terlalu lama → minta isi ulang (token waktu kedaluwarsa).
            if (RegistrationGuard::expired($request)) {
                return back()
                    ->withErrors(['name' => 'Halaman terlalu lama dibuka. Silakan isi ulang formnya.'])
                    ->withInput($request->only('name', 'email'));
            }

            // 3. Validasi data. Nama hanya huruf, spasi, titik, apostrof, dan strip (tanpa link / angka).
            $request->merge(['name' => trim(preg_replace('/\s+/', ' ', (string) $request->input('name')))]);

            $request->validate([
                'name' => ['required', 'string', 'min:2', 'max:60', "regex:/^[\pL\s.'-]+$/u"],
                'email' => [
                    'required', 'email:rfc', 'max:255', 'unique:users,email',
                    function ($attribute, $value, $fail) {
                        if (RegistrationGuard::isDisposable($value)) {
                            $fail('Gunakan email pribadi yang aktif (bukan email sementara).');
                        }
                    },
                ],
                'password' => 'required|min:8|confirmed',
            ], [
                'name.regex' => 'Nama hanya boleh berisi huruf dan spasi (tanpa angka atau link).',
                'name.min'   => 'Nama terlalu pendek.',
                'name.max'   => 'Nama maksimal 60 karakter.',
            ]);

            User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => 'member',
            ]);

            return redirect('/login')->with('success', 'Registration successful!');
        }


        public function login(Request $request)
        {
            $credentials = $request->validate([
                'email' => 'required|email',
                'password' => 'required',
            ]);

            if (Auth::attempt($credentials)) {
                $request->session()->regenerate();

                if (Auth::user()->role === 'admin') {
                    return redirect('/admin')->with('success', 'Welcome Admin!');
                }

                return redirect('/')->with('success', 'Login successful!');
            }

            return back()->withErrors([
                'email' => 'Email atau password salah.',
            ])->onlyInput('email');
        }


        public function logout(Request $request)
        {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/');
        }
}
