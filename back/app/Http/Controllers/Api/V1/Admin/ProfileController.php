<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateProfileRequest;
use Illuminate\Http\JsonResponse;

class ProfileController extends Controller
{
    /** PUT /admin/profile  { name?, email?, password?, password_confirmation?, current_password? } */
    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->safe()->only(['name', 'email']);

        if ($request->filled('password')) {
            $data['password'] = $request->input('password'); // hashed by the model cast
        }

        $user->update($data);

        // a new password signs every OTHER device out; this session stays
        if ($request->filled('password')) {
            $keep = $user->currentAccessToken()->id ?? null;
            $user->tokens()->when($keep, fn ($q) => $q->where('id', '!=', $keep))->delete();
        }

        return response()->json(['data' => ['name' => $user->name, 'email' => $user->email]]);
    }
}
