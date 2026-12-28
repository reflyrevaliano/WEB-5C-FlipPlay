<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        // Kolom 'role' tidak ada di $fillable; default DB otomatis 'user'
        $user = User::create($request->validated());
        $user->refresh();

        return response()->json([
            'message' => 'Registrasi berhasil.',
            'user' => new UserResource($user),
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $credentials = [
            'email' => $validated['email'],
            'password' => $validated['password'],
        ];
        $expectedRole = $validated['expected_role'] ?? null;

        if (! $token = auth('api')->attempt($credentials)) {
            return response()->json([
                'message' => 'Email atau password tidak sesuai.',
            ], 401);
        }

        /** @var User $user */
        $user = auth('api')->user();

        if ($expectedRole !== null && $user->role !== $expectedRole) {
            // Batalkan token JWT yang baru dibuat jika akun salah portal login
            auth('api')->logout();

            $message = $expectedRole === 'creator'
                ? 'Akses ditolak. Akun User tidak dapat masuk melalui menu Login Admin / Creator.'
                : 'Akses ditolak. Akun Admin / Creator hanya dapat masuk melalui menu Login Admin / Creator.';

            return response()->json([
                'message' => $message,
            ], 403);
        }

        return response()->json([
            'message' => 'Login berhasil.',
            'user' => new UserResource($user),
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60,
        ], 200);
    }

    public function me(): JsonResponse
    {
        return response()->json([
            'user' => new UserResource(auth('api')->user()),
        ], 200);
    }

    public function logout(): JsonResponse
    {
        auth('api')->logout();

        return response()->json([
            'message' => 'Logout berhasil. Token JWT telah dinonaktifkan.',
        ], 200);
    }
}
