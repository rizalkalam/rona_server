<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AkunController extends Controller
{
    public function daftar(Request $request): JsonResponse
    {
        $this->hurufKecilkanEmail($request);

        $data = $request->validate([
            'nama_panggilan' => ['required', 'string', 'max:50'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:72'],
        ]);

        try {
            $user = User::create($data);
        } catch (UniqueConstraintViolationException) {
            // Dua pendaftaran bersamaan. Kalau dibiarkan, email ikut tertulis di log.
            throw ValidationException::withMessages([
                'email' => __('validation.unique', ['attribute' => 'email']),
            ]);
        }

        return $this->sesi($user, 201);
    }

    public function masuk(Request $request): JsonResponse
    {
        $this->hurufKecilkanEmail($request);

        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Email atau kata sandi salah.'], 401);
        }

        return $this->sesi($user, 200);
    }

    public function keluar(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    private function hurufKecilkanEmail(Request $request): void
    {
        // Isian yang bukan teks dibiarkan, supaya ditolak validasi dengan 422.
        if (is_string($email = $request->input('email'))) {
            $request->merge(['email' => Str::lower($email)]);
        }
    }

    private function sesi(User $user, int $status): JsonResponse
    {
        return response()->json([
            'token' => $user->createToken('android')->plainTextToken,
            'user' => new UserResource($user),
        ], $status);
    }
}
