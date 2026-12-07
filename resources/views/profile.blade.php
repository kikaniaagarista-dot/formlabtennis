@extends('layouts.member')

@section('title', 'Profil Saya')
@section('subtitle', 'Atur foto, nama, email, dan sandi akunmu')

@section('content')
@php $isGoogle = (bool) $user->google_id; @endphp

@if (session('success'))
    <div class="m-alert ok"><i class="fa-solid fa-circle-check"></i> {{ session('success') }}</div>
@endif

@if ($errors->any())
    <div class="m-alert err">
        @foreach ($errors->all() as $error)
            <div><i class="fa-solid fa-circle-exclamation"></i> {{ $error }}</div>
        @endforeach
    </div>
@endif

<div class="pf-grid">

    {{-- ================= KARTU IDENTITAS ================= --}}
    <aside class="m-card pf-id">
        <div class="pf-cover" style="--cover: url('{{ $user->coverUrl() }}')">
            <form action="{{ route('profile.cover') }}" method="POST" enctype="multipart/form-data" class="pf-cover-actions">
                @csrf
                @method('PUT')
                <label class="pf-cover-btn" title="Ganti gambar latar">
                    <i class="fa-solid fa-image"></i> Ganti latar
                    <input type="file" name="cover" accept="image/png,image/jpeg,image/webp" hidden onchange="this.form.submit()">
                </label>
                @if ($user->cover)
                    <button type="submit" name="remove_cover" value="1" class="pf-cover-btn" title="Kembali ke latar bawaan">
                        <i class="fa-solid fa-rotate-left"></i>
                    </button>
                @endif
            </form>
        </div>
        <div class="pf-photo" id="photoPreview">
            @if ($user->avatarUrl())
                <img src="{{ $user->avatarUrl() }}" alt="Foto profil" referrerpolicy="no-referrer">
            @else
                <span>{{ $user->initials() }}</span>
            @endif
        </div>
        <h2>{{ $user->name }}</h2>
        <p class="pf-email">{{ $user->email }}</p>

        <div class="pf-tags">
            <span class="pf-tag lime">{{ $user->role === 'admin' ? 'Administrator' : 'Member' }}</span>
            @if ($isGoogle)
                <span class="pf-tag"><i class="fa-brands fa-google"></i> Terhubung Google</span>
            @endif
        </div>

        <div class="pf-meta">
            <div><small>Bergabung</small><b>{{ $user->created_at?->locale('id')->translatedFormat('d M Y') ?? '-' }}</b></div>
            <div><small>Total booking</small><b>{{ $user->role === 'admin' ? '—' : \App\Models\Booking::where('user_id', $user->id)->count() }}</b></div>
        </div>
    </aside>

    <div class="pf-forms">

        {{-- ================= DATA PROFIL ================= --}}
        <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data" class="m-card pf-card">
            @csrf
            @method('PUT')

            <div class="pf-head">
                <span class="pf-ic"><i class="fa-solid fa-id-card"></i></span>
                <div><h3>Data Profil</h3><p>Foto dan nama tampil di dashboard & booking kamu.</p></div>
            </div>

            <label class="pf-label">Foto profil</label>
            <div class="pf-upload-row">
                <label class="m-btn lime pf-upload">
                    <i class="fa-solid fa-camera"></i> Pilih foto
                    <input type="file" name="photo" accept="image/png,image/jpeg,image/webp" id="photoInput" hidden>
                </label>
                @if ($user->avatar)
                    <label class="pf-remove"><input type="checkbox" name="remove_photo" value="1"> Hapus foto</label>
                @endif
                <span class="pf-hint" id="photoName">JPG, PNG, WEBP · maks 2 MB</span>
            </div>

            <label class="pf-label">Nama lengkap</label>
            <div class="pf-input"><i class="fa-solid fa-user"></i>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required maxlength="255">
            </div>

            <label class="pf-label">Email</label>
            @if ($isGoogle)
                <div class="pf-input locked"><i class="fa-solid fa-lock"></i>
                    <input type="email" value="{{ $user->email }}" disabled>
                </div>
                <p class="pf-hint">Akun ini terhubung dengan Google, jadi emailnya mengikuti Gmail-mu.</p>
            @else
                <div class="pf-input"><i class="fa-solid fa-envelope"></i>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="255"
                           id="emailInput" data-original="{{ $user->email }}">
                </div>

                <div id="currentPasswordBox" style="display:none">
                    <label class="pf-label">Sandi saat ini <span>(wajib kalau ganti email)</span></label>
                    <div class="pf-input pw-field"><i class="fa-solid fa-key"></i>
                        <input type="password" name="current_password" placeholder="Masukkan sandi saat ini" autocomplete="current-password">
                        @include('auth.partials.eye-button')
                    </div>
                </div>
            @endif

            <button type="submit" class="m-btn lime pf-submit"><i class="fa-solid fa-floppy-disk"></i> Simpan Profil</button>
        </form>

        {{-- ================= SANDI ================= --}}
        <form action="{{ route('profile.password') }}" method="POST" class="m-card pf-card">
            @csrf
            @method('PUT')

            <div class="pf-head">
                <span class="pf-ic"><i class="fa-solid fa-shield-halved"></i></span>
                <div>
                    <h3>{{ $isGoogle ? 'Buat / Ganti Sandi' : 'Ganti Sandi' }}</h3>
                    <p>{{ $isGoogle ? 'Opsional — supaya bisa login pakai email + sandi juga.' : 'Gunakan minimal 8 karakter.' }}</p>
                </div>
            </div>

            @unless ($isGoogle)
                <label class="pf-label">Sandi saat ini</label>
                <div class="pf-input pw-field"><i class="fa-solid fa-key"></i>
                    <input type="password" name="current_password" placeholder="Masukkan sandi saat ini" autocomplete="current-password" required>
                    @include('auth.partials.eye-button')
                </div>
            @endunless

            <div class="pf-two">
                <div>
                    <label class="pf-label">Sandi baru</label>
                    <div class="pf-input pw-field"><i class="fa-solid fa-lock"></i>
                        <input type="password" name="password" placeholder="Minimal 8 karakter" autocomplete="new-password" required minlength="8">
                        @include('auth.partials.eye-button')
                    </div>
                </div>
                <div>
                    <label class="pf-label">Ulangi sandi baru</label>
                    <div class="pf-input pw-field"><i class="fa-solid fa-lock"></i>
                        <input type="password" name="password_confirmation" placeholder="Ketik ulang" autocomplete="new-password" required minlength="8">
                        @include('auth.partials.eye-button')
                    </div>
                </div>
            </div>

            <button type="submit" class="m-btn pf-submit"><i class="fa-solid fa-check"></i> Simpan Sandi</button>
        </form>
    </div>
</div>
@endsection

@push('styles')
<style>
    .pf-grid { 
        display: grid; 
        grid-template-columns: 300px 1fr; 
        gap: 20px; 
        align-items: start; 
    }

    .pf-id { 
        overflow: hidden; 
        text-align: center; 
        padding-bottom: 22px; 
        position: sticky; 
        top: 20px; 
    }
    
    .pf-cover {
        height: 160px;
        position: relative;
        background:
            linear-gradient(to top, #171916 0%, rgba(23, 25, 22, .35) 45%, rgba(23, 25, 22, 0) 100%),
            var(--cover) center 40% / cover;
    }
    .pf-cover-actions { 
        position: absolute; 
        top: 10px; 
        right: 10px; 
        display: flex; 
        gap: 6px; 
    }

    .pf-cover-btn { 
        display: inline-flex; 
        align-items: center; 
        gap: 6px; 
        background: rgba(16, 17, 15, .7); 
        color: #fff; 
        border: 1px solid rgba(255, 255, 255, .18); 
        border-radius: 999px; 
        padding: 7px 12px; 
        font-size: 11.5px; 
        font-weight: 700; 
        font-family: inherit; 
        cursor: pointer; 
        backdrop-filter: blur(4px); 
        transition: .2s; 
    }

    .pf-cover-btn:hover { 
        background: var(--lime); 
        color: #171916; 
        border-color: var(--lime); 
    }

    .pf-photo { 
        width: 110px; 
        height: 110px; 
        border-radius: 50%; 
        margin: -58px auto 14px; 
        border: 4px solid #171916; 
        background: var(--lime); 
        display: flex; 
        align-items: center; 
        justify-content: center; 
        overflow: hidden; 
        position: relative; 
        box-shadow: 0 10px 30px rgba(0,0,0,.4); 
    }
    
    .pf-photo img { 
        width: 100%; 
        height: 100%; 
        object-fit: cover; 
    }

    .pf-photo span { 
        font-size: 40px; 
        font-weight: 800; 
        color: #171916; 
    }

    .pf-id h2 { 
        font-size: 19px; 
        padding: 0 18px; 
    }

    .pf-email { 
        color: var(--muted); 
        font-size: 12.5px; 
        margin-top: 4px; 
        word-break: break-all; 
        padding: 0 18px; 
    }

    .pf-tags { 
        display: flex; 
        gap: 6px; 
        justify-content: center; 
        flex-wrap: wrap; 
        margin: 14px 0 18px; 
    }

    .pf-tag { 
        font-size: 11px; 
        font-weight: 700; 
        padding: 5px 10px; 
        border-radius: 999px; 
        background: var(--soft); 
        border: 1px solid var(--line); 
        color: #cfd5c8; 
    }

    .pf-tag.lime { 
        background: var(--lime); 
        color: #171916; 
        border-color: var(--lime); 
    }

    .pf-meta { 
        display: grid; 
        grid-template-columns: 1fr 1fr; 
        gap: 8px; padding: 0 18px; 
    }

    .pf-meta div { 
        background: var(--soft); 
        border-radius: 12px; 
        padding: 10px; 
    }
   
    .pf-meta small { 
        display: block; 
        font-size: 10.5px; 
        color: var(--muted); 
        margin-bottom: 3px; 
    }

    .pf-meta b { font-size: 13px; }

    .pf-forms { 
        display: flex; 
        flex-direction: 
        column; gap: 20px; 
        min-width: 0; 
    }

    .pf-card { 
        padding: 24px; 
        display: flex; 
        flex-direction: column; 
    }

    .pf-head { 
        display: flex; 
        gap: 14px; 
        align-items: center; 
        margin-bottom: 20px; 
        padding-bottom: 16px; 
        border-bottom: 1px solid var(--line); 
    }

    .pf-ic { 
        width: 44px; 
        height: 44px; 
        border-radius: 12px; 
        background: #24300d; 
        color: var(--lime); 
        display: flex;
        align-items: center; 
        justify-content: center; 
        font-size: 17px; 
        flex: 0 0 44px; 
    }

    .pf-head h3 { font-size: 16px; }

    .pf-head p { 
        font-size: 12.5px; 
        color: var(--muted); 
        margin-top: 3px; 
    }

    .pf-label { 
        font-size: 12px; 
        font-weight: 700; 
        color: #cfd5c8; 
        margin: 4px 0 8px; 
        display: block; 
    }

    .pf-label span { 
        color: var(--muted); 
        font-weight: 500; 
    }

    .pf-input { 
        position: relative; 
        display: flex; 
        align-items: center; 
        background: #121411; 
        border: 1.5px solid var(--line); 
        border-radius: 12px; 
        margin-bottom: 14px; 
        transition: .2s; 
    }

    .pf-input:focus-within { border-color: var(--lime); }

    .pf-input > i { 
        color: #6f776a; 
        width: 42px; 
        text-align: center; 
        font-size: 13px; 
        flex: 0 0 42px; 
    }

    .pf-input input { 
        flex: 1; 
        min-width: 0; 
        background: transparent; 
        border: 0; 
        outline: 0; 
        color: #fff; 
        font-family: inherit; 
        font-size: 14px; 
        padding: 13px 12px 13px 0; 
    }

    .pf-input.locked { opacity: .65; }
    .pf-input.pw-field input { padding-right: 46px; }

    .pf-input .pw-toggle { 
        position: absolute; 
        right: 5px; 
        top: 50%; 
        transform: translateY(-50%); 
        width: 36px; 
        height: 36px; 
        border: 0; 
        border-radius: 50%; 
        background: transparent; 
        color: #8b9283; 
        cursor: pointer; 
        display: flex; 
        align-items: center; 
        justify-content: center; 
    }

    .pf-input .pw-toggle:hover { background: #22261f; color: #fff; }
    .pw-toggle .eye-on { display: none; }
    .pw-toggle.is-visible .eye-on { display: block; }
    .pw-toggle.is-visible .eye-off { display: none; }

    .pf-hint { 
        font-size: 11.5px; 
        color: var(--muted); 
        margin: -6px 0 14px; 
    }
    
    .pf-upload-row { 
        display: flex; 
        align-items: center; 
        gap: 14px; 
        flex-wrap: wrap; 
        margin-bottom: 18px; 
    }

    .pf-upload-row .pf-hint { margin: 0; }
    .pf-upload { cursor: pointer; }

    .pf-remove { 
        font-size: 12.5px; 
        color: #ff9d9d; 
        cursor: pointer; 
        display: flex; 
        align-items: center; 
        gap: 6px; 
    }

    .pf-two { display: grid; 
    grid-template-columns: 1fr 1fr; 
    gap: 12px; 
}

    .pf-submit { 
        align-self: flex-start; 
        margin-top: 6px; 
        padding: 13px 22px; 
    }

    @media (max-width: 950px) { .pf-grid { grid-template-columns: 1fr; } .pf-id { position: static; } }
    @media (max-width: 600px) { .pf-two { grid-template-columns: 1fr; } .pf-submit { align-self: stretch; } }
</style>
@endpush

@push('scripts')
<script>
// Pratinjau foto sebelum disimpan.
document.getElementById('photoInput')?.addEventListener('change', event => {
    const file = event.target.files[0];
    if (!file) return;
    const box = document.getElementById('photoPreview');
    box.innerHTML = '';
    const img = document.createElement('img');
    img.src = URL.createObjectURL(file);
    box.appendChild(img);
    document.getElementById('photoName').textContent = file.name + ' · klik Simpan Profil';
});

// Kolom "sandi saat ini" baru muncul kalau email diubah.
const emailInput = document.getElementById('emailInput');
if (emailInput) {
    const box = document.getElementById('currentPasswordBox');
    const check = () => {
        box.style.display = emailInput.value.trim().toLowerCase() !== emailInput.dataset.original.toLowerCase() ? '' : 'none';
    };
    emailInput.addEventListener('input', check);
    check();
}

// Tombol mata: lihat / sembunyikan sandi.
document.querySelectorAll('.pw-field').forEach(field => {
    const input = field.querySelector('input');
    const button = field.querySelector('.pw-toggle');
    button.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.classList.toggle('is-visible', show);
        input.focus();
    });
});
</script>
@endpush