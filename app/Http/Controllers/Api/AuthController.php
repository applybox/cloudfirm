<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)
            ->where('is_active', true)
            ->with('tenant')
            ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages(['email' => 'Invalid credentials.']);
        }

        $tenant = $user->tenant;

        if (!$tenant || !$tenant->isActive()) {
            throw ValidationException::withMessages(['email' => 'Your account is suspended.']);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user'  => [
                'id'    => $user->public_id,
                'name'  => $user->name,
                'email' => $user->email,
                'role'  => $user->role,
            ],
            'tenant' => [
                'id'            => $tenant->public_id,
                'name'          => $tenant->name,
                'slug'          => $tenant->slug,
                'logo'          => $tenant->logo,
                'primary_color' => $tenant->primary_color,
            ],
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out']);
    }

    public function me(Request $request)
    {
        $user = $request->user()->load('tenant');
        return response()->json([
            'id'     => $user->public_id,
            'name'   => $user->name,
            'email'  => $user->email,
            'role'   => $user->role,
            'tenant' => [
                'id'            => $user->tenant->public_id,
                'name'          => $user->tenant->name,
                'slug'          => $user->tenant->slug,
                'logo'          => $user->tenant->logo,
                'primary_color' => $user->tenant->primary_color,
            ],
        ]);
    }

    public function register(Request $request)
    {
        return response()->json(['message' => 'Registration via invite only'], 403);
    }
}
