@extends('Layout.Auth.master')

@section('title', 'Login')

@section('content')
    <h5 class="mb-2">Selamat datang di SatuData</h5>
    <p class="mb-4">Silakan login untuk mengakses pelaporan kinerja unit.</p>

    <form id="login-form" action="{{ route('login.store') }}" method="POST" class="mb-3">
        @csrf
        <div class="mb-3">
            <label for="email" class="form-label">Email atau username</label>
            <input id="email" name="email" type="text" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="Masukkan email atau username" autocomplete="username" required autofocus>
            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="mb-3 form-password-toggle">
            <label for="password" class="form-label">Password</label>
            <div class="input-group input-group-merge">
                <input id="password" name="password" type="password" class="form-control @error('password') is-invalid @enderror" placeholder="••••••••" autocomplete="current-password" required>
                <span class="input-group-text cursor-pointer"><i class="bx bx-hide"></i></span>
                @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>
        <div class="mb-3">
            <label for="captcha" class="form-label">Kode Captcha</label>
            <div class="d-flex align-items-center gap-2 mb-2">
                <img
                    id="captcha-image"
                    src="{{ route('login.captcha', ['v' => $captchaVersion]) }}"
                    alt="Kode captcha login"
                    width="180"
                    height="48"
                    class="border rounded"
                >
                <button
                    id="refresh-captcha"
                    type="button"
                    class="btn btn-outline-secondary btn-icon"
                    title="Muat ulang captcha"
                    aria-label="Muat ulang captcha"
                >
                    <i class="bx bx-refresh"></i>
                </button>
            </div>
            <input
                id="captcha"
                name="captcha"
                type="text"
                class="form-control text-uppercase @error('captcha') is-invalid @enderror"
                placeholder="Masukkan kode captcha"
                autocomplete="off"
                spellcheck="false"
                maxlength="10"
                required
            >
            @error('captcha') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="mb-3 form-check">
            <input id="remember" name="remember" type="checkbox" value="1" class="form-check-input">
            <label for="remember" class="form-check-label">Ingat saya</label>
        </div>
        <button class="btn btn-primary d-grid w-100" type="submit">Login</button>
    </form>

    <p class="text-center mb-0">Belum punya akun? <a href="{{ route('register') }}">Daftar</a></p>

    <script>
        const loginForm = document.getElementById('login-form');
        const captchaImage = document.getElementById('captcha-image');
        const captchaInput = document.getElementById('captcha');
        const refreshCaptchaButton = document.getElementById('refresh-captcha');
        const captchaBaseUrl = @json(route('login.captcha'));

        loginForm.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' && !event.isComposing && event.target.type !== 'button') {
                event.preventDefault();
                event.currentTarget.requestSubmit();
            }
        });

        refreshCaptchaButton.addEventListener('click', function () {
            captchaImage.src = `${captchaBaseUrl}?v=${Date.now()}`;
            captchaInput.value = '';
            captchaInput.focus();
        });
    </script>
@endsection
