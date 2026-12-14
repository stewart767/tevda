<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserManagementController extends Controller
{
    public function index(Request $request)
    {
        $scope = $request->get('scope', 'staff'); // staff | all | members
        $query = User::with('role');

        if ($scope === 'staff') {
            $query->whereHas('role', fn ($q) => $q->where('slug', '!=', 'member'));
        } elseif ($scope === 'members') {
            $query->whereHas('role', fn ($q) => $q->where('slug', 'member'));
        }

        if ($request->filled('role_id')) {
            $query->where('role_id', $request->role_id);
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $users = $query->latest()->paginate(20)->withQueryString();
        $roles = Role::orderByDesc('is_system')->orderBy('name')->get();

        $counts = [
            'staff' => User::whereHas('role', fn ($q) => $q->where('slug', '!=', 'member'))->count(),
            'members' => User::whereHas('role', fn ($q) => $q->where('slug', 'member'))->count(),
            'active_staff' => User::where('is_active', true)->whereHas('role', fn ($q) => $q->where('slug', '!=', 'member'))->count(),
        ];

        return view('admin.users.index', compact('users', 'roles', 'scope', 'counts'));
    }

    public function create()
    {
        $roles = Role::orderByDesc('is_system')->orderBy('name')->get();
        $user = new User(['is_active' => true]);

        return view('admin.users.form', compact('user', 'roles'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'nullable|string|max:30',
            'role_id' => 'required|exists:roles,id',
            'password' => ['required', 'confirmed', Password::min(8)],
            'is_active' => 'nullable|boolean',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role_id' => $validated['role_id'],
            'password' => Hash::make($validated['password']),
            'is_active' => $request->boolean('is_active', true),
            'email_verified_at' => now(),
        ]);

        $user->load('role');

        AuditLog::log('created_user', 'rbac', (string) $user->id, null, [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role?->slug,
        ]);

        return redirect()->route('admin.users.index')
            ->with('success', "Account for '{$user->name}' created with role '{$user->role?->name}'.");
    }

    public function edit(int $id)
    {
        $user = User::with('role')->findOrFail($id);
        $roles = Role::orderByDesc('is_system')->orderBy('name')->get();

        return view('admin.users.form', compact('user', 'roles'));
    }

    public function update(Request $request, int $id)
    {
        $user = User::with('role')->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => 'nullable|string|max:30',
            'role_id' => 'required|exists:roles,id',
            'password' => ['nullable', 'confirmed', Password::min(8)],
            'is_active' => 'nullable|boolean',
        ]);

        $newRole = Role::findOrFail($validated['role_id']);
        $isActive = $request->boolean('is_active', false);

        // Prevent self-lockout
        if ($user->id === auth()->id()) {
            if (!$isActive) {
                return back()->withInput()->with('error', 'You cannot deactivate your own currently logged-in account.');
            }
            if ($user->isSuperAdmin() && $newRole->slug !== 'super-admin') {
                return back()->withInput()->with('error', 'You cannot remove your own Super Administrator role.');
            }
        }

        // Prevent removing the last active Super Admin
        if ($user->isSuperAdmin() && ($newRole->slug !== 'super-admin' || !$isActive)) {
            $otherSuperAdmins = User::where('id', '!=', $user->id)
                ->where('is_active', true)
                ->whereHas('role', fn ($q) => $q->where('slug', 'super-admin'))
                ->count();
            if ($otherSuperAdmins === 0) {
                return back()->withInput()->with('error', 'At least one active Super Administrator account must remain in the system.');
            }
        }

        $oldValues = [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role?->slug,
            'is_active' => $user->is_active,
        ];

        $updateData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role_id' => $newRole->id,
            'is_active' => $isActive,
        ];

        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->update($updateData);

        AuditLog::log('updated_user', 'rbac', (string) $user->id, $oldValues, [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $newRole->slug,
            'is_active' => $user->is_active,
            'password_changed' => !empty($validated['password']),
        ]);

        return redirect()->route('admin.users.index')
            ->with('success', "Account for '{$user->name}' updated successfully.");
    }

    public function toggleStatus(int $id)
    {
        $user = User::with('role')->findOrFail($id);

        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        if ($user->isSuperAdmin() && $user->is_active) {
            $otherSuperAdmins = User::where('id', '!=', $user->id)
                ->where('is_active', true)
                ->whereHas('role', fn ($q) => $q->where('slug', 'super-admin'))
                ->count();
            if ($otherSuperAdmins === 0) {
                return back()->with('error', 'Cannot deactivate the only active Super Administrator.');
            }
        }

        $user->update(['is_active' => !$user->is_active]);

        AuditLog::log($user->is_active ? 'activated_user' : 'deactivated_user', 'rbac', (string) $user->id, null, [
            'email' => $user->email,
            'is_active' => $user->is_active,
        ]);

        return back()->with('success', "User '{$user->name}' has been " . ($user->is_active ? 'activated' : 'deactivated') . '.');
    }

    public function destroy(int $id)
    {
        $user = User::with('role')->findOrFail($id);

        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if ($user->isSuperAdmin()) {
            $otherSuperAdmins = User::where('id', '!=', $user->id)
                ->where('is_active', true)
                ->whereHas('role', fn ($q) => $q->where('slug', 'super-admin'))
                ->count();
            if ($otherSuperAdmins === 0) {
                return back()->with('error', 'Cannot delete the only active Super Administrator.');
            }
        }

        $email = $user->email;
        $name = $user->name;
        $user->delete();

        AuditLog::log('deleted_user', 'rbac', (string) $id, ['name' => $name, 'email' => $email], null);

        return redirect()->route('admin.users.index')
            ->with('success', "User '{$name}' deleted successfully.");
    }
}
