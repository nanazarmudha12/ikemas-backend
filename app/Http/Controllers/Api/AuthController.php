<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AuthController extends Controller
{
    private function kirimOtp(User $user): ?string
    {
        $otp = (string) random_int(100000, 999999);

        $user->update([
            'otp' => Hash::make($otp),
            'otp_expires_at' => now()->addMinutes(5),
        ]);

        Log::info("OTP untuk {$user->email}: {$otp}");

        try {
            Mail::raw(
                "Kode OTP IKEMAS kamu: {$otp}\nBerlaku 5 menit. Jangan bagikan kode ini ke siapa pun.",
                fn ($m) => $m->to($user->email)->subject('Kode OTP IKEMAS')
            );
        } catch (\Throwable $e) {
            Log::error('Gagal kirim email OTP: ' . $e->getMessage());
        }

        // OTP ikut di response hanya kalau email belum dipakai sungguhan (mode log)
        return config('mail.default') === 'log' ? $otp : null;
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'password' => 'required|string|min:6',
            'no_hp' => 'nullable|string|max:20',
        ]);

        $user = User::create($data);
        $otp = $this->kirimOtp($user);

        return response()->json([
            'message' => 'Registrasi berhasil, silakan verifikasi OTP',
            'otp' => $otp,
        ], 201);
    }

    public function verifyOtp(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'otp' => 'required|string',
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! $user->otp || ! Hash::check($data['otp'], $user->otp)) {
            return response()->json(['message' => 'OTP salah'], 422);
        }

        if ($user->otp_expires_at->isPast()) {
            return response()->json(['message' => 'OTP kedaluwarsa'], 422);
        }

        $user->forceFill([
            'email_verified_at' => now(),
            'otp' => null,
            'otp_expires_at' => null,
        ])->save();

        return response()->json([
            'user' => $user,
            'token' => $user->createToken('auth')->plainTextToken,
        ]);
    }

    public function resendOtp(Request $request)
    {
        $data = $request->validate(['email' => 'required|email']);

        $user = User::where('email', $data['email'])->first();

        if (! $user || $user->email_verified_at) {
            return response()->json(['message' => 'Akun tidak ditemukan atau sudah terverifikasi'], 422);
        }

        return response()->json([
            'message' => 'OTP dikirim ulang',
            'otp' => $this->kirimOtp($user),
        ]);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Email atau password salah'], 401);
        }

        if (! $user->email_verified_at) {
            return response()->json(['message' => 'Akun belum diverifikasi OTP'], 403);
        }

        return response()->json([
            'user' => $user,
            'token' => $user->createToken('auth')->plainTextToken,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logout berhasil']);
    }
}