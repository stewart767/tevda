<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RolePermissionController extends Controller
{
    public function index()
    {
        $roles = Role::withCount('users')
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get();

        $permissions = Permission::orderBy('group')->orderBy('name')->get();
        $groupedPermissions = $permissions->groupBy('group');

        return view('admin.roles.index', compact('roles', 'permissions', 'groupedPermissions'));
    }

    public function create()
    {
        $groupedPermissions = Permission::orderBy('group')->orderBy('name')->get()->groupBy('group');
        $role = new Role(['permissions' => []]);

        return view('admin.roles.form', compact('role', 'groupedPermissions'));
    }

    public function store(Request $request)
    {
        $validSlugs = Permission::pluck('slug')->toArray();

        $validated = $request->validate([
            'name' => 'required|string|max:120|unique:roles,name',
            'slug' => 'nullable|string|max:120|alpha_dash|unique:roles,slug',
            'description' => 'nullable|string|max:500',
            'permissions' => 'nullable|array',
            'permissions.*' => ['string', Rule::in($validSlugs)],
        ]);

        $slug = Str::slug($validated['slug'] ?: $validated['name']);
        if (Role::where('slug', $slug)->exists()) {
            return back()->withInput()->withErrors(['slug' => 'A role with this slug already exists.']);
        }

        $role = Role::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'permissions' => array_values(array_unique($validated['permissions'] ?? [])),
            'is_system' => false,
        ]);

        AuditLog::log('created_role', 'rbac', (string) $role->id, null, [
            'name' => $role->name,
            'slug' => $role->slug,
            'permissions_count' => count($role->permissions ?? []),
        ]);

        return redirect()->route('admin.roles.index')
            ->with('success', "Role '{$role->name}' created successfully.");
    }

    public function edit(int $id)
    {
        $role = Role::withCount('users')->findOrFail($id);
        $groupedPermissions = Permission::orderBy('group')->orderBy('name')->get()->groupBy('group');

        return view('admin.roles.form', compact('role', 'groupedPermissions'));
    }

    public function update(Request $request, int $id)
    {
        $role = Role::findOrFail($id);
        $validSlugs = Permission::pluck('slug')->toArray();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('roles', 'name')->ignore($role->id)],
            'description' => 'nullable|string|max:500',
            'permissions' => 'nullable|array',
            'permissions.*' => ['string', Rule::in($validSlugs)],
        ]);

        $oldValues = [
            'name' => $role->name,
            'permissions' => $role->permissions,
        ];

        if ($role->slug === 'super-admin') {
            // Super Admin always retains wildcard + all permissions to prevent lockout
            $permissions = array_values(array_unique(array_merge(['*'], $validSlugs)));
        } elseif ($role->slug === 'member') {
            // Member role has no administrative permissions
            $permissions = [];
        } else {
            $permissions = array_values(array_unique($validated['permissions'] ?? []));
        }

        $role->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'permissions' => $permissions,
        ]);

        AuditLog::log('updated_role', 'rbac', (string) $role->id, $oldValues, [
            'name' => $role->name,
            'permissions' => $role->permissions,
        ]);

        return redirect()->route('admin.roles.index')
            ->with('success', "Role '{$role->name}' and its permissions updated successfully.");
    }

    public function destroy(int $id)
    {
        $role = Role::withCount('users')->findOrFail($id);

        if ($role->is_system) {
            return back()->with('error', "System role '{$role->name}' cannot be deleted.");
        }

        if ($role->users_count > 0) {
            return back()->with('error', "Cannot delete '{$role->name}' because {$role->users_count} user(s) are currently assigned to it. Reassign those users first.");
        }

        $roleName = $role->name;
        $roleId = (string) $role->id;
        $role->delete();

        AuditLog::log('deleted_role', 'rbac', $roleId, ['name' => $roleName], null);

        return redirect()->route('admin.roles.index')
            ->with('success', "Role '{$roleName}' deleted successfully.");
    }

    public function storePermission(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9._-]+$/', 'unique:permissions,slug'],
            'group' => 'required|string|max:60',
            'description' => 'nullable|string|max:255',
        ], [
            'slug.regex' => 'Permission slug may only contain lowercase letters, numbers, dots, underscores, and hyphens (e.g. fleet.manage).',
        ]);

        $permission = Permission::create([
            'name' => $validated['name'],
            'slug' => strtolower(trim($validated['slug'])),
            'group' => strtolower(trim($validated['group'])),
            'description' => $validated['description'] ?? null,
        ]);

        // Keep super-admin role synced with all permissions
        $superAdmin = Role::where('slug', 'super-admin')->first();
        if ($superAdmin) {
            $perms = $superAdmin->permissions ?? ['*'];
            if (!in_array($permission->slug, $perms, true)) {
                $perms[] = $permission->slug;
                $superAdmin->update(['permissions' => array_values(array_unique($perms))]);
            }
        }

        AuditLog::log('created_permission', 'rbac', (string) $permission->id, null, $permission->only(['name', 'slug', 'group']));

        return redirect()->route('admin.roles.index', ['tab' => 'permissions'])
            ->with('success', "Permission '{$permission->name}' ({$permission->slug}) created successfully.");
    }

    public function destroyPermission(int $id)
    {
        $permission = Permission::findOrFail($id);
        $slug = $permission->slug;
        $name = $permission->name;

        // Remove the permission slug from all roles that reference it
        Role::all()->each(function (Role $role) use ($slug) {
            $perms = $role->permissions ?? [];
            if (in_array($slug, $perms, true)) {
                $role->update([
                    'permissions' => array_values(array_diff($perms, [$slug])),
                ]);
            }
        });

        $permission->delete();

        AuditLog::log('deleted_permission', 'rbac', (string) $id, ['name' => $name, 'slug' => $slug], null);

        return redirect()->route('admin.roles.index', ['tab' => 'permissions'])
            ->with('success', "Permission '{$name}' ({$slug}) removed from the system.");
    }
}
