<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'username' => 'required|string',
            'password' => 'required|string',
            'device_name' => 'sometimes|in:web,android',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data login tidak valid.',
                'errors' => $validator->errors(),
            ], 422);
        }
        // Buat key berdasarkan username dan IP.
        $username = trim($request->username);
        $key = 'login:' . hash(
            'sha256',
            Str::lower($username) . '|' . $request->ip()
        );
        // Periksa apakah pengguna sedang diblokir.
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $retryAfter = RateLimiter::availableIn($key);
            return response()->json([
                'status' => 'error',
                'message' => 'Terlalu banyak percobaan login. Silakan coba kembali dalam 15 menit.',
                'data' => [
                    'retry_after' => $retryAfter,
                ],
            ], 429)->header('Retry-After', $retryAfter);
        }
        // Prioritaskan admin yang masih aktif.
        $admin = Admin::where('username', $username)
            ->where('status', 'Aktif')
            ->first();
        // Periksa apakah username hanya dimiliki akun nonaktif.
        if (!$admin) {
            $adminNonaktif = Admin::where('username', $username)
                ->where('status', '!=', 'Aktif')
                ->exists();
            if ($adminNonaktif) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Akun Anda sudah nonaktif.',
                    'data' => (object) [],
                ], 403);
            }
            // Username tidak ditemukan: hitung sebagai login gagal.
            RateLimiter::hit($key, 900);
            if (RateLimiter::tooManyAttempts($key, 5)) {
                $retryAfter = RateLimiter::availableIn($key);
                return response()->json([
                    'status' => 'error',
                    'message' => 'Terlalu banyak percobaan login. Silakan coba kembali dalam 15 menit.',
                    'data' => [
                        'retry_after' => $retryAfter,
                    ],
                ], 429)->header('Retry-After', $retryAfter);
            }
            return response()->json([
                'status' => 'error',
                'message' => 'Username atau password salah.',
                'data' => (object) [],
            ], 401);
        }
        // Periksa password akun aktif.
        if (!Hash::check($request->password, $admin->password)) {
            RateLimiter::hit($key, 900);
            if (RateLimiter::tooManyAttempts($key, 5)) {
                $retryAfter = RateLimiter::availableIn($key);

                return response()->json([
                    'status' => 'error',
                    'message' => 'Terlalu banyak percobaan login. Silakan coba kembali dalam 15 menit.',
                    'data' => [
                        'retry_after' => $retryAfter,
                    ],
                ], 429)->header('Retry-After', $retryAfter);
            }
            return response()->json([
                'status' => 'error',
                'message' => 'Username atau password salah.',
                'data' => (object) [],
            ], 401);
        }
        // Login berhasil: hapus penghitung kegagalan.
        RateLimiter::clear($key);
        // Default web jika device_name tidak dikirim.
        $deviceName = $request->input('device_name', 'web');
        $expiresAt = $deviceName === 'web'
            ? now()->addHours(8)
            : now()->addDays(30);
        $token = $admin->createToken(
            $deviceName,
            ['*'],
            $expiresAt
        );
        return response()->json([
            'status' => 'success',
            'message' => 'Login berhasil.',
            'data' => [
                'token' => $token->plainTextToken,
                'token_type' => 'Bearer',
                'expires_at' => $expiresAt,
                'admin' => [
                    'id_admin' => $admin->id_admin,
                    'nama' => $admin->nama,
                    'username' => $admin->username,
                    'role' => $admin->role,
                ],
            ],
        ], 200);
    }

    public function me(Request $request)
    {
        $admin = $request->user();
        return response()->json([
            'status' => 'success',
            'message' => 'Data pengguna berhasil diambil.',
            'data' => [
                'id_admin' => $admin->id_admin,
                'nama' => $admin->nama,
                'username' => $admin->username,
                'role' => $admin->role,
            ],
        ], 200);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json([
            'status' => 'success',
            'message' => 'Logout berhasil.',
            'data' => (object) [],
        ], 200);
    }

    public function ubahPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'password_lama' => 'required|string',
            'password_baru' => 'required|string|min:8',
            'konfirmasi_password_baru' => 'required|string|same:password_baru',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data ubah password tidak valid.',
                'errors' => $validator->errors(),
            ], 422);
        }
        $admin = $request->user();
        if (!Hash::check($request->password_lama, $admin->password)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Password lama tidak sesuai.',
                'data' => (object) [],
            ], 422);
        }
        $admin->password = Hash::make($request->password_baru);
        $admin->save();
        return response()->json([
            'status' => 'success',
            'message' => 'Password berhasil diperbarui.',
            'data' => (object) [],
        ], 200);
    }
}