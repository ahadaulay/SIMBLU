<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public const CAPTCHA_CODE_SESSION_KEY = 'login_captcha_code';

    public const CAPTCHA_EXPIRES_SESSION_KEY = 'login_captcha_expires_at';

    private const CAPTCHA_ALPHABET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    private const CAPTCHA_LENGTH = 5;

    private const CAPTCHA_TTL_SECONDS = 600;

    public function showLogin(): View
    {
        return view('Auth.Login.index', [
            'captchaVersion' => Str::random(8),
        ]);
    }

    public function captcha(Request $request): Response
    {
        $code = $this->generateCaptchaCode();

        $request->session()->put([
            self::CAPTCHA_CODE_SESSION_KEY => $code,
            self::CAPTCHA_EXPIRES_SESSION_KEY => now()->addSeconds(self::CAPTCHA_TTL_SECONDS)->timestamp,
        ]);

        return response($this->renderCaptchaSvg($code), 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $email = $data['email'];
        $throttleKey = $this->throttleKey($email, $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        $identityField = str_contains($email, '@') ? 'email' : 'username';
        if (! Auth::attempt([$identityField => $email, 'password' => $data['password'], 'active' => true], $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);

            return back()->withErrors([
                'email' => 'Email, username, atau kata sandi tidak sesuai, atau akun nonaktif.',
            ])->onlyInput('email');
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function showRegister(): View
    {
        return view('Auth.Register.index');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('success', 'Akun berhasil dibuat.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function throttleKey(string $email, ?string $ip): string
    {
        return Str::transliterate($email.'|'.($ip ?? 'unknown'));
    }

    private function generateCaptchaCode(): string
    {
        $maxIndex = strlen(self::CAPTCHA_ALPHABET) - 1;
        $code = '';

        for ($i = 0; $i < self::CAPTCHA_LENGTH; $i++) {
            $code .= self::CAPTCHA_ALPHABET[random_int(0, $maxIndex)];
        }

        return $code;
    }

    private function renderCaptchaSvg(string $code): string
    {
        $palette = ['#233446', '#566a7f', '#696cff', '#3b4856', '#4b5563'];
        $noiseColors = ['#cfd5e2', '#b8c1d6', '#d8deea'];

        $elements = [];

        for ($i = 0; $i < 5; $i++) {
            $x1 = random_int(0, 45);
            $y1 = random_int(4, 44);
            $x2 = random_int(135, 180);
            $y2 = random_int(4, 44);
            $cx = random_int(60, 120);
            $cy = random_int(4, 44);
            $color = $noiseColors[random_int(0, count($noiseColors) - 1)];

            $elements[] = sprintf(
                '<path d="M %d %d Q %d %d %d %d" fill="none" stroke="%s" stroke-width="1.3" opacity="0.8"/>',
                $x1,
                $y1,
                $cx,
                $cy,
                $x2,
                $y2,
                $color,
            );
        }

        for ($i = 0; $i < 18; $i++) {
            $cx = random_int(6, 174);
            $cy = random_int(6, 42);
            $r = random_int(1, 2);
            $color = $noiseColors[random_int(0, count($noiseColors) - 1)];

            $elements[] = sprintf(
                '<circle cx="%d" cy="%d" r="%d" fill="%s" opacity="0.7"/>',
                $cx,
                $cy,
                $r,
                $color,
            );
        }

        $chars = str_split($code);
        foreach ($chars as $index => $char) {
            $x = 24 + ($index * 32) + random_int(-3, 3);
            $y = random_int(31, 36);
            $angle = random_int(-16, 16);
            $fontSize = random_int(23, 27);
            $color = $palette[random_int(0, count($palette) - 1)];

            $elements[] = sprintf(
                '<text x="%d" y="%d" fill="%s" font-family="DejaVu Sans, Arial, Helvetica, sans-serif" font-size="%d" font-weight="700" text-anchor="middle" transform="rotate(%d %d %d)">%s</text>',
                $x,
                $y,
                $color,
                $fontSize,
                $angle,
                $x,
                $y,
                $char,
            );
        }

        $body = implode('', $elements);

        return '<?xml version="1.0" encoding="UTF-8"?>'
            .'<svg xmlns="http://www.w3.org/2000/svg" width="180" height="48" viewBox="0 0 180 48" role="img" aria-label="Kode captcha">'
            .'<rect width="180" height="48" rx="6" fill="#f5f5f9"/>'
            .$body
            .'</svg>';
    }
}
