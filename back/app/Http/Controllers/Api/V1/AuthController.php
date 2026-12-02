<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/** Token auth for the owner only. There is deliberately no register endpoint. */
class AuthController extends Controller
{
    /** POST /api/v1/auth/login */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::query()->where('email', $request->validated('email'))->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            return response()->json(['message' => 'Invalid credentials.'], 401);
        }

        // one active session: signing in elsewhere signs the old token out
        $user->tokens()->delete();

        return response()->json([
            'data' => [
                'user' => ['name' => $user->name, 'email' => $user->email],
                'token' => $user->createToken('admin')->plainTextToken,
                'token_type' => 'Bearer',
            ],
        ]);
    }

    /** GET /api/v1/auth/me */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json(['data' => ['name' => $user->name, 'email' => $user->email]]);
    }

    /** POST /api/v1/auth/logout */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Signed out.']);
    }
}
