<?php

namespace Tests\Feature;

use App\Jobs\SendResetPasswordEmailJob;
use App\Mail\ResetPasswordMail;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthPasswordResetTest extends TestCase
{
    use DatabaseTransactions;

    protected function makeUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'username' => 'auth_' . uniqid(),
            'nama_lengkap' => 'Auth Test User',
            'email' => uniqid('reset_') . '@bas.test',
            'password' => Hash::make('OldPassword123'),
            'jabatan' => 'staff',
            'role' => 'user',
            'departemen' => 'Engineering',
            'bagian' => 'Technical',
            'nik' => random_int(100000, 999999),
        ], $overrides));
    }

    public function test_login_page_autofocuses_username_and_tabs_directly_to_password(): void
    {
        $html = $this->get(route('login'))
            ->assertStatus(200)
            ->getContent();

        $this->assertMatchesRegularExpression('/<input[^>]*id="username"[^>]*tabindex="1"[^>]*autofocus/i', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*id="password"[^>]*tabindex="2"/i', $html);
        $this->assertMatchesRegularExpression('/<button[^>]*type="submit"[^>]*tabindex="3"/i', $html);
        $this->assertMatchesRegularExpression('/<a[^>]*tabindex="4"[^>]*>Forgot Password\?<\/a>/i', $html);
        $this->assertMatchesRegularExpression('/<button[^>]*id="togglePassword"[^>]*tabindex="-1"/i', $html);
    }

    public function test_forgot_password_dispatches_email_job_and_reset_password_updates_password(): void
    {
        Queue::fake();
        Mail::fake();

        $user = $this->makeUser();

        // 1. Request reset link -> dispatches SendResetPasswordEmailJob on 'emails' queue & stores hashed token
        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect()
            ->assertSessionHas('status');

        $dispatchedJob = null;
        Queue::assertPushedOn('emails', SendResetPasswordEmailJob::class, function (SendResetPasswordEmailJob $job) use ($user, &$dispatchedJob) {
            $dispatchedJob = $job;
            return $job->user->id === $user->id
                && str_contains($job->resetUrl, '/reset-password/')
                && str_contains($job->resetUrl, urlencode($user->email));
        });

        $this->assertNotNull($dispatchedJob);

        // Execute worker job handler -> sends ResetPasswordMail
        $dispatchedJob->handle();

        Mail::assertSent(ResetPasswordMail::class, function (ResetPasswordMail $mail) use ($user, $dispatchedJob) {
            return $mail->hasTo($user->email)
                && $mail->resetUrl === $dispatchedJob->resetUrl;
        });

        $capturedUrl = $dispatchedJob->resetUrl;

        $tokenRow = DB::table('password_reset_tokens')->where('email', $user->email)->first();
        $this->assertNotNull($tokenRow);

        // Extract raw token from URL & confirm DB stores hashed version (not raw plaintext)
        $path = parse_url($capturedUrl, PHP_URL_PATH);
        $rawToken = basename((string) $path);
        $this->assertNotEquals($rawToken, $tokenRow->token);
        $this->assertTrue(Hash::check($rawToken, $tokenRow->token));

        // 2. Visit reset link -> email pre-filled
        $this->get($capturedUrl)
            ->assertStatus(200)
            ->assertSee($user->email, false);

        // 3. Submit new password -> updates password, deletes token, redirects to login with status
        $this->post(route('password.update'), [
            'token' => $rawToken,
            'email' => $user->email,
            'password' => 'NewPassword456',
            'password_confirmation' => 'NewPassword456',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $user->refresh();
        $this->assertTrue(Hash::check('NewPassword456', $user->password));
        $this->assertFalse(Hash::check('OldPassword123', $user->password));
        $this->assertNull(DB::table('password_reset_tokens')->where('email', $user->email)->first());
    }

    public function test_expired_or_invalid_reset_token_is_rejected(): void
    {
        $user = $this->makeUser();

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'email' => $user->email,
                'token' => Hash::make('valid-but-expired-token'),
                'created_at' => now()->subMinutes(120),
            ]
        );

        // Wrong token rejected
        $this->post(route('password.update'), [
            'token' => 'wrong-token',
            'email' => $user->email,
            'password' => 'NewPassword789',
            'password_confirmation' => 'NewPassword789',
        ])->assertSessionHasErrors('email');

        // Expired token rejected & cleaned up
        $this->post(route('password.update'), [
            'token' => 'valid-but-expired-token',
            'email' => $user->email,
            'password' => 'NewPassword789',
            'password_confirmation' => 'NewPassword789',
        ])->assertSessionHasErrors('email');

        $this->assertNull(DB::table('password_reset_tokens')->where('email', $user->email)->first());
    }

    public function test_login_is_rate_limited_after_five_failed_attempts_and_clears_on_success(): void
    {
        $userA = $this->makeUser(['password' => Hash::make('SecretPass123')]);
        $userB = $this->makeUser(['password' => Hash::make('SecretPass456')]);

        $keyA = Str::transliterate(Str::lower($userA->username)) . '|127.0.0.1';
        $keyB = Str::transliterate(Str::lower($userB->username)) . '|127.0.0.1';
        RateLimiter::clear($keyA);
        RateLimiter::clear($keyB);

        // 5 failed attempts return 401 with decreasing remaining_attempts
        for ($i = 1; $i <= 5; $i++) {
            $this->postJson(route('login.submit'), [
                'username' => $userA->username,
                'password' => 'WrongPass',
            ])->assertStatus(401)
                ->assertJson([
                    'success' => false,
                    'remaining_attempts' => 5 - $i,
                ]);
        }

        // 6th attempt is blocked with 429 even if password is correct
        $blocked = $this->postJson(route('login.submit'), [
            'username' => $userA->username,
            'password' => 'SecretPass123',
        ]);
        $blocked->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertJson(['success' => false])
            ->assertJsonStructure(['success', 'message', 'retry_after']);

        // Another user from the same IP is NOT locked out, and successful login clears their limiter
        $this->postJson(route('login.submit'), [
            'username' => $userB->username,
            'password' => 'WrongPass',
        ])->assertStatus(401);

        $this->postJson(route('login.submit'), [
            'username' => $userB->username,
            'password' => 'SecretPass456',
        ])->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertEquals(0, RateLimiter::attempts($keyB));

        RateLimiter::clear($keyA);
        RateLimiter::clear($keyB);
    }
}
