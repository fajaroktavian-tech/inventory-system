<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - Portal S7B</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700,800" rel="stylesheet">
    <style>

        .login-layout { display: flex; min-height: 100vh; }
        .login-photo { display: none; position: relative; flex: 1; overflow: hidden; }
        .login-form-side { display: flex; width: 100%; flex-direction: column; justify-content: center; padding: 48px 24px; }
        .login-form-wrap { margin: 0 auto; width: 100%; max-width: 400px; }
        .login-mobile-brand { display: flex; align-items: center; gap: 12px; margin-bottom: 40px; }
        @media (min-width: 1024px) {
            .login-photo { display: block; }
            .login-form-side { width: 520px; padding: 48px 64px; }
            .login-mobile-brand { display: none; }
        }
        .field { position: relative; }
        .field input {
            width: 100%; background: #fff; border: 1.5px solid #e4e4e7; border-radius: 14px;
            padding: 13px 16px 13px 44px; font-size: 15px; outline: none; transition: border-color .15s, box-shadow .15s;
        }
        .field input:focus { border-color: #dc2626; box-shadow: 0 0 0 4px rgba(220,38,38,.08); }
        .field .icon {
            position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
            width: 20px; height: 20px; color: #a1a1aa; pointer-events: none;
        }
        .field .toggle-password {
            position: absolute; right: 14px; top: 50%; transform: translateY(-50%);
            font-size: 13px; font-weight: 600; color: #71717a;
            background: none; border: none; cursor: pointer; display: none;
        }
        .field.has-value .toggle-password { display: block; }
    </style>
</head>
<body class="h-full antialiased bg-white text-zinc-900" style="font-family:'Instrument Sans',system-ui,sans-serif">

<div class="login-layout">
    {{-- Sisi kiri: foto sekolah --}}
    <section class="login-photo">
        <img src="{{ asset('images/utama.jpg') }}" alt="SMKN 7 Baleendah" class="absolute inset-0 h-full w-full object-cover">
        <div class="absolute inset-0" style="background:linear-gradient(to top, rgba(9,9,11,.94) 0%, rgba(9,9,11,.78) 38%, rgba(9,9,11,.35) 65%, rgba(9,9,11,.18) 100%)"></div>
        <div class="absolute inset-0 bg-gradient-to-r from-red-950/40 to-transparent"></div>

        <div class="relative flex h-full flex-col justify-between p-12 xl:p-16">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/LogoSMKN7BE.png') }}" alt="Logo SMKN 7 Baleendah" class="h-12 w-12 rounded-xl bg-white/95 object-contain p-1">
                <div class="text-white" style="text-shadow:0 1px 8px rgba(0,0,0,.6)">
                    <p class="text-lg font-bold leading-tight">Portal S7B</p>
                    <p class="text-sm text-white/70">SMKN 7 Baleendah</p>
                </div>
            </div>

            <div class="max-w-xl text-white" style="text-shadow:0 2px 12px rgba(0,0,0,.55)">
                <h1 class="text-4xl font-extrabold leading-tight tracking-tight xl:text-5xl">
                    Satu portal untuk seluruh layanan sekolah.
                </h1>
                <p class="mt-4 text-base text-white/80">
                    Sarpras, absensi, perpustakaan, dan pelanggaran tercatat rapi dalam satu sistem.
                </p>
                <div class="mt-8 flex flex-wrap gap-2">
                    @foreach (['Sarpras Digital', 'Sistem Absensi', 'Perpustakaan', 'Pelanggaran'] as $modul)
                        <span class="rounded-full border border-white/30 bg-white/10 px-4 py-1.5 text-sm font-medium backdrop-blur">
                            {{ $modul }}
                        </span>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- Sisi kanan: form masuk --}}
    <section class="login-form-side">
        <div class="login-form-wrap">
            <div class="login-mobile-brand">
                <img src="{{ asset('images/LogoSMKN7BE.png') }}" alt="Logo SMKN 7 Baleendah" class="h-12 w-12 object-contain">
                <div>
                    <p class="text-lg font-bold leading-tight">Portal S7B</p>
                    <p class="text-sm text-zinc-500">SMKN 7 Baleendah</p>
                </div>
            </div>

            <h2 class="text-3xl font-extrabold tracking-tight">Selamat datang kembali</h2>
            <p class="mt-2 text-[15px] text-zinc-500">Masuk dengan akun yang diberikan sekolah.</p>

            @if ($errors->any())
                <div class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="mt-8 flex flex-col gap-4">
                @csrf
                <div>
                    <label for="email" class="mb-1.5 block text-sm font-semibold">Username atau email</label>
                    <div class="field">
                        <svg class="icon" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.25a8.25 8.25 0 0 1 15 0" />
                        </svg>
                        <input id="email" name="email" type="text" required autofocus
                               autocomplete="username" placeholder="cth. nama.pengguna" value="{{ old('email') }}">
                    </div>
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-sm font-semibold">Kata sandi</label>
                    <div class="field" id="password-field">
                        <svg class="icon" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                        </svg>
                        <input id="password" name="password" type="password" required
                               autocomplete="current-password" placeholder="Masukkan kata sandi">
                        <button type="button" class="toggle-password" id="toggle-password">Lihat</button>
                    </div>
                </div>

                <button type="submit"
                        class="mt-2 w-full rounded-[14px] bg-red-600 py-3.5 text-[15px] font-bold text-white shadow-lg shadow-red-600/25 transition hover:bg-red-700 active:scale-[.99]">
                    Masuk
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-zinc-500">
                Lupa kata sandi? Hubungi admin sekolah untuk diatur ulang.
            </p>

            <div class="my-8 flex items-center gap-4">
                <div class="h-px flex-1 bg-zinc-200"></div>
                <span class="text-xs font-semibold uppercase tracking-wide text-zinc-400">atau</span>
                <div class="h-px flex-1 bg-zinc-200"></div>
            </div>

            <a href="{{ route('home') }}"
               class="block w-full rounded-[14px] border-[1.5px] border-zinc-200 py-3.5 text-center text-[15px] font-semibold transition hover:border-zinc-300 hover:bg-zinc-50">
                Lihat beranda Portal S7B
            </a>

            <p class="mt-10 text-center text-xs text-zinc-400">&copy; {{ date('Y') }} SMKN 7 Baleendah</p>
        </div>
    </section>
</div>

<script>
    var passwordInput = document.getElementById('password');
    var passwordField = document.getElementById('password-field');
    var toggle = document.getElementById('toggle-password');

    passwordInput.addEventListener('input', function () {
        passwordField.classList.toggle('has-value', passwordInput.value.length > 0);
    });

    toggle.addEventListener('click', function () {
        var showing = passwordInput.type === 'text';
        passwordInput.type = showing ? 'password' : 'text';
        toggle.textContent = showing ? 'Lihat' : 'Sembunyikan';
        passwordInput.focus();
    });
</script>

</body>
</html>
