<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Jobs\SendResetPasswordEmailJob;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ForgotPasswordController extends Controller
{
    public function showLinkRequestForm()
    {
        return view('auth.passwords.email');
    }

    public function sendResetLinkEmail(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
        ]);

        $email = trim((string) $validated['email']);
        $user = User::where('email', $email)->first();

        if (!$user) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun dengan alamat email tersebut tidak ditemukan.']);
        }

        $token = Str::random(64);
        $expireMinutes = (int) config('auth.passwords.users.expire', 60);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'email' => $user->email,
                'token' => Hash::make($token),
                'created_at' => now(),
            ]
        );

        $resetUrl = route('password.reset', [
            'token' => $token,
            'email' => $user->email,
        ]);

        try {
            SendResetPasswordEmailJob::dispatch($user, $resetUrl, $expireMinutes);
        } catch (Throwable $e) {
            Log::error('Gagal memasukkan job email reset password ke antrean.', [
                'email' => $user->email,
                'error' => $e->getMessage(),
            ]);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Gagal memproses pengiriman email reset password. Silakan coba beberapa saat lagi.']);
        }

        return back()->with('status', 'Link reset password telah dijadwalkan untuk dikirim ke email Anda. Silakan cek kotak masuk atau folder spam.');
    }
}
