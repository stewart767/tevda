<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RoleAndPermissionManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected function getSuperAdmin(): User
    {
        $role = Role::where('slug', 'super-admin')->firstOrFail();

        return User::where('role_id', $role->id)->first() ?? User::create([
            'name' => 'Test Super Admin',
            'email' => 'superadmin.' . uniqid() . '@tevda.or.tz',
            'password' => Hash::make('Password123!'),
            'role_id' => $role->id,
            'is_active' => true,
        ]);
    }

    public function test_super_admin_can_crud_custom_roles_and_permissions(): void
    {
        $admin = $this->getSuperAdmin();
        $this->actingAs($admin);

        // 1. Roles index loads
        $this->get(route('admin.roles.index'))
            ->assertStatus(200)
            ->assertSee('Roles & Permissions');

        // 2. Create custom permission
        $permSlug = 'fleet.test_' . uniqid();
        $this->post(route('admin.permissions.store'), [
            'name' => 'Manage Fleet Test',
            'slug' => $permSlug,
            'group' => 'fleet',
            'description' => 'Test fleet permission',
        ])->assertRedirect(route('admin.roles.index', ['tab' => 'permissions']));

        $permission = Permission::where('slug', $permSlug)->first();
        $this->assertNotNull($permission);

        // 3. Create custom role with that permission
        $roleSlug = 'regional-coord-' . uniqid();
        $this->post(route('admin.roles.store'), [
            'name' => 'Regional Coordinator ' . uniqid(),
            'slug' => $roleSlug,
            'description' => 'Coordinates regional chapters',
            'permissions' => ['members.view', $permSlug],
        ])->assertRedirect(route('admin.roles.index'));

        $role = Role::where('slug', $roleSlug)->first();
        $this->assertNotNull($role);
        $this->assertFalse($role->is_system);
        $this->assertContains('members.view', $role->permissions);
        $this->assertContains($permSlug, $role->permissions);

        // 4. Delete custom permission cleans it from role
        $this->delete(route('admin.permissions.destroy', $permission->id))
            ->assertRedirect(route('admin.roles.index', ['tab' => 'permissions']));
        $role->refresh();
        $this->assertNotContains($permSlug, $role->permissions);

        // 5. Delete custom role succeeds
        $this->delete(route('admin.roles.destroy', $role->id))
            ->assertRedirect(route('admin.roles.index'));
        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
    }

    public function test_system_role_cannot_be_deleted(): void
    {
        $admin = $this->getSuperAdmin();
        $financeRole = Role::where('slug', 'finance-officer')->firstOrFail();

        $this->actingAs($admin)
            ->delete(route('admin.roles.destroy', $financeRole->id))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('roles', ['id' => $financeRole->id]);
    }

    public function test_super_admin_can_create_staff_and_permissions_are_enforced(): void
    {
        $admin = $this->getSuperAdmin();
        $financeRole = Role::where('slug', 'finance-officer')->firstOrFail();
        $email = 'finance.officer.' . uniqid() . '@tevda.or.tz';

        // Create Finance Officer via admin UI
        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Amina Finance',
                'email' => $email,
                'phone' => '+255700112233',
                'role_id' => $financeRole->id,
                'password' => 'StrongPass123!',
                'password_confirmation' => 'StrongPass123!',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.users.index'));

        $staff = User::where('email', $email)->firstOrFail();
        $this->assertEquals($financeRole->id, $staff->role_id);

        // Finance Officer can access Dashboard & Finance & Members
        $this->actingAs($staff)->get(route('admin.dashboard'))->assertStatus(200);
        $this->actingAs($staff)->get(route('admin.finance.index'))->assertStatus(200);
        $this->actingAs($staff)->get(route('admin.members.index'))->assertStatus(200);

        // Finance Officer is blocked from Roles, Users, Settings, and Audit Logs
        $this->actingAs($staff)->get(route('admin.roles.index'))->assertStatus(403);
        $this->actingAs($staff)->get(route('admin.users.index'))->assertStatus(403);
        $this->actingAs($staff)->get(route('admin.cms.settings.index'))->assertStatus(403);
        $this->actingAs($staff)->get(route('admin.audit.index'))->assertStatus(403);
    }
}
