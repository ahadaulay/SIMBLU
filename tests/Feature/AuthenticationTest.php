<?php

namespace Tests\Feature;

use App\Http\Controllers\AuthController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_open_login_and_register_pages(): void
    {
        $response = $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk')
            ->assertSee('id="login-form"', false)
            ->assertSee('id="captcha-image"', false)
            ->assertSee('id="refresh-captcha"', false)
            ->assertSee('name="captcha"', false)
            ->assertSee('event.currentTarget.requestSubmit()', false);

        $response->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Buat akun');
    }

    public function test_guest_can_fetch_login_captcha_svg(): void
    {
        $response = $this->get(route('login.captcha'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml; charset=UTF-8');

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('<svg', $response->getContent());

        $code = session(AuthController::CAPTCHA_CODE_SESSION_KEY);
        $this->assertIsString($code);
        $this->assertSame(5, strlen($code));
        $this->assertIsInt(session(AuthController::CAPTCHA_EXPIRES_SESSION_KEY));
    }

    public function test_user_can_register_and_is_logged_in(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Admin Gedung',
            'email' => 'admin@example.test',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'admin@example.test']);
    }

    public function test_user_can_login_and_logout(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $captcha = $this->requestLoginCaptcha();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password123',
            'captcha' => strtolower($captcha),
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_rejects_invalid_captcha_and_clears_session_code(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $this->requestLoginCaptcha();

        $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password123',
            'captcha' => 'WRONG',
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'captcha' => 'Kode captcha tidak sesuai.',
            ]);

        $this->assertGuest();
        $this->assertNull(session(AuthController::CAPTCHA_CODE_SESSION_KEY));
    }

    public function test_login_rejects_expired_captcha(): void
    {
        $user = User::factory()->create(['password' => 'password123']);

        $this->withSession([
            AuthController::CAPTCHA_CODE_SESSION_KEY => 'ABCDE',
            AuthController::CAPTCHA_EXPIRES_SESSION_KEY => now()->subSecond()->timestamp,
        ])->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password123',
            'captcha' => 'ABCDE',
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'captcha' => 'Kode captcha sudah kedaluwarsa. Muat ulang dan coba lagi.',
            ]);

        $this->assertGuest();
    }

    public function test_login_prevents_reusing_captcha_after_failed_attempt(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $captcha = $this->requestLoginCaptcha();

        $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'salah-password',
            'captcha' => $captcha,
        ])->assertSessionHasErrors('email');

        $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password123',
            'captcha' => $captcha,
        ])->assertSessionHasErrors('captcha');

        $this->assertGuest();
    }

    public function test_validation_messages_are_shown_in_indonesian(): void
    {
        $this->post(route('login.store'), [])
            ->assertSessionHasErrors([
                'email' => 'email wajib diisi.',
                'password' => 'kata sandi wajib diisi.',
                'captcha' => 'kode captcha wajib diisi.',
            ]);
    }

    public function test_login_is_throttled_after_five_failed_attempts(): void
    {
        $user = User::factory()->create();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $captcha = $this->requestLoginCaptcha();

            $this->from(route('login'))->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'salah-password',
                'captcha' => $captcha,
            ])->assertSessionHasErrors('email');
        }

        $captcha = $this->requestLoginCaptcha();
        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'salah-password',
            'captcha' => $captcha,
        ])->assertSessionHasErrors('email');

        $response->assertSessionHas('errors', fn ($errors) => str_starts_with(
            $errors->first('email'),
            'Terlalu banyak percobaan login.',
        ));
    }

    public function test_registration_rejects_weak_password(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Pengguna Baru',
            'email' => 'baru@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'baru@example.test']);
    }

    public function test_authenticated_user_can_view_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee($user->name)
            ->assertSee($user->email)
            ->assertSee('Ganti Password');
    }

    public function test_user_can_change_password_with_current_password(): void
    {
        $user = User::factory()->create(['password' => 'Password123']);

        $this->actingAs($user)
            ->patch(route('profile.password.update'), [
                'current_password' => 'Password123',
                'password' => 'PasswordBaru123',
                'password_confirmation' => 'PasswordBaru123',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('PasswordBaru123', $user->fresh()->password));
    }

    public function test_password_change_rejects_incorrect_current_password(): void
    {
        $user = User::factory()->create(['password' => 'Password123']);

        $this->actingAs($user)
            ->from(route('profile.show'))
            ->patch(route('profile.password.update'), [
                'current_password' => 'PasswordSalah123',
                'password' => 'PasswordBaru123',
                'password_confirmation' => 'PasswordBaru123',
            ])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHasErrors('current_password', errorBag: 'passwordUpdate');

        $this->assertTrue(Hash::check('Password123', $user->fresh()->password));
    }

    private function requestLoginCaptcha(): string
    {
        $this->get(route('login.captcha'))->assertOk();

        return (string) session(AuthController::CAPTCHA_CODE_SESSION_KEY);
    }
}
