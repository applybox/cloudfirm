<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $tenant = app('tenant');

        $users = User::where('tenant_id', $tenant->id)
            ->whereIn('role', ['tenant_admin', 'tenant_manager', 'driver'])
            ->when($request->role, fn($q, $r) => $q->where('role', $r))
            ->when($request->search, fn($q, $s) => $q->where(fn($i) =>
                $i->where('name', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%")
            ))
            ->orderByRaw("FIELD(role, 'tenant_admin', 'tenant_manager', 'driver')")
            ->orderBy('name')
            ->paginate($request->per_page ?? 50);

        return response()->json($users);
    }

    public function store(Request $request)
    {
        $tenant = app('tenant');

        $data = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => ['required', 'email', Rule::unique('users')->where('tenant_id', $tenant->id)],
            'phone'    => 'nullable|string|max:30',
            'role'     => 'required|in:tenant_admin,tenant_manager,driver',
            'password' => 'required|string|min:8',
        ]);

        $user = User::create([
            'tenant_id' => $tenant->id,
            'name'      => $data['name'],
            'email'     => $data['email'],
            'phone'     => $data['phone'] ?? null,
            'role'      => $data['role'],
            'password'  => Hash::make($data['password']),
            'is_active' => true,
        ]);

        return response()->json($user, 201);
    }

    public function show(string $id)
    {
        $tenant = app('tenant');
        $user = User::where('tenant_id', $tenant->id)->where('public_id', $id)->firstOrFail();
        return response()->json($user);
    }

    public function update(Request $request, string $id)
    {
        $tenant = app('tenant');
        $user = User::where('tenant_id', $tenant->id)->where('public_id', $id)->firstOrFail();

        $data = $request->validate([
            'name'      => 'sometimes|string|max:255',
            'phone'     => 'nullable|string|max:30',
            'role'      => 'sometimes|in:tenant_admin,tenant_manager,driver',
            'is_active' => 'sometimes|boolean',
            'password'  => 'sometimes|string|min:8',
        ]);

        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }

        $user->update($data);
        return response()->json($user->fresh());
    }

    public function destroy(string $id)
    {
        $tenant = app('tenant');
        $user = User::where('tenant_id', $tenant->id)->where('public_id', $id)->firstOrFail();
        $user->delete();
        return response()->json(['message' => 'User removed']);
    }
}
