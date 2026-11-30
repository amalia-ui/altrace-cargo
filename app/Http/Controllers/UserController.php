<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::withCount('shipments');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('email', 'LIKE', "%{$search}%")
                    ->orWhere('company_name', 'LIKE', "%{$search}%");
            });
        }

        if ($role = $request->input('role')) {
            if ($role !== 'ALL') {
                $query->where('role', $role);
            }
        }

        $users = $query->orderBy('name')->paginate(12)->withQueryString();

        return view('users.index', compact('users'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'role' => ['required', 'in:ADMIN,OPERATOR,CUSTOMER'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'company_name' => $validated['company_name'] ?? 'Cargo Logistics Corp',
            'password' => Hash::make($validated['password']),
        ]);

        AuditService::log(
            Auth::user(),
            'CREATE_USER',
            'User',
            $user->id,
            null,
            $user->toArray(),
            "Created user {$user->name} ({$user->role})"
        );

        return redirect()->route('users.index')->with('success', "Akun pengguna {$user->name} berhasil dibuat.");
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($user->id)],
            'role' => ['required', 'in:ADMIN,OPERATOR,CUSTOMER'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $old = $user->toArray();

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->role = $validated['role'];
        $user->company_name = $validated['company_name'];

        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        AuditService::log(
            Auth::user(),
            'UPDATE_USER',
            'User',
            $user->id,
            $old,
            $user->toArray(),
            "Updated user profile {$user->name}"
        );

        return redirect()->route('users.index')->with('success', "Akun pengguna {$user->name} berhasil diperbarui.");
    }

    public function destroy($id)
    {
        if (Auth::id() == $id) {
            return redirect()->route('users.index')->with('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.');
        }

        $user = User::findOrFail($id);
        $name = $user->name;
        $user->delete();

        AuditService::log(
            Auth::user(),
            'DELETE_USER',
            'User',
            $id,
            null,
            null,
            "Deleted user {$name}"
        );

        return redirect()->route('users.index')->with('success', "Pengguna {$name} telah berhasil dihapus.");
    }
}
