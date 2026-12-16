<?php

namespace Nexus\Tests\Feature;

use Nexus\Models\Admin;
use Nexus\Models\Permission;
use Nexus\Models\Role;
use Nexus\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * The panel's own pages: admins, roles, permissions and the profile.
 */
class AdminsTest extends TestCase
{
    /**
     * Get the form of an admin.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function form(array $data = []): array
    {
        return ['firstname' => 'Eva', 'lastname' => 'Nueva', 'email' => 'eva@example.com', 'password' => 'secret', ...$data];
    }

    #[Test]
    public function an_admin_is_created_with_its_role(): void
    {
        $this->actingAsDeveloper('add_admins', 'view_admins');
        $role = $this->createRole('Ventas', 'view_orders');

        $this->get(route('admins.create'))->assertOk()->assertSee('Ventas');
        $this->post(route('admins.store'), $this->form(['role' => [$role->id]]))
            ->assertRedirect(route('admins.index'))
            ->assertSessionHas('success');

        $admin = Admin::firstWhere('email', 'eva@example.com');
        $this->assertTrue(password_verify('secret', $admin->password));
        $this->assertTrue($admin->can('view_orders'));
        $this->get(route('admins.index'))->assertOk()->assertSee('Eva Nueva')->assertSee('Ventas');
        $this->get(route('admins.show', $admin->id))->assertOk()->assertSee('eva@example.com');
    }

    #[Test]
    public function an_admin_needs_a_valid_email_that_nobody_else_has(): void
    {
        $this->actingAsDeveloper('add_admins', 'edit_admins');
        $admin = $this->createAdmin('eva@example.com');
        $other = $this->createAdmin('otra@example.com');

        $this->post(route('admins.store'), $this->form())->assertSessionHasErrors('email');
        $this->post(route('admins.store'), $this->form(['email' => 'nada']))->assertSessionHasErrors('email');
        $this->post(route('admins.store'), $this->form(['email' => 'nueva@example.com', 'password' => '12345']))->assertSessionHasErrors('password');
        $this->put(route('admins.update', $other->id), $this->form())->assertSessionHasErrors('email');

        // Its own email is fine
        $this->put(route('admins.update', $admin->id), $this->form())->assertSessionHasNoErrors();
    }

    #[Test]
    public function the_password_only_changes_when_a_new_one_is_sent(): void
    {
        $this->actingAsDeveloper('edit_admins');
        $admin = $this->createAdmin('eva@example.com');

        $this->get(route('admins.edit', $admin->id))->assertOk()->assertSee('eva@example.com')->assertDontSee($admin->password);

        $this->put(route('admins.update', $admin->id), $this->form(['password' => null]))->assertRedirect(route('admins.show', $admin->id));
        $this->assertTrue(password_verify('secret', $admin->fresh()->password));

        $this->put(route('admins.update', $admin->id), $this->form(['password' => '12345']))->assertSessionHasErrors('password');
        $this->put(route('admins.update', $admin->id), $this->form(['password' => 'nueva-clave']))->assertSessionHasNoErrors();
        $this->assertTrue(password_verify('nueva-clave', $admin->fresh()->password));
    }

    #[Test]
    public function changing_the_role_takes_away_what_the_other_gave(): void
    {
        $this->actingAsDeveloper('edit_admins');
        $sales = $this->createRole('Ventas', 'view_orders');
        $stock = $this->createRole('Depósito', 'view_stock');
        $admin = $this->createAdmin('eva@example.com', 'view_notes');
        $admin->assignRole($sales);

        $this->put(route('admins.update', $admin->id), $this->form(['role' => [$stock->id]]))->assertSessionHasNoErrors();

        $admin = Admin::find($admin->id);
        $this->assertSame(['view_stock'], $admin->getAllPermissions()->pluck('name')->all());
    }

    #[Test]
    public function an_admin_is_disabled_before_it_is_deleted(): void
    {
        $this->actingAsDeveloper('view_admins', 'edit_admins', 'delete_admins');
        $admin = $this->createAdmin('eva@example.com');

        $this->delete(route('admins.destroy', $admin->id))->assertRedirect();
        $this->assertSoftDeleted($admin);
        $this->get(route('admins.index'))->assertOk()->assertSee('Inactivo');
        $this->get(route('admins.show', $admin->id))->assertOk()->assertSee('Restaurar');

        $this->post(route('admins.restore', $admin->id))->assertRedirect();
        $this->assertNotSoftDeleted($admin);

        $this->delete(route('admins.destroy', $admin->id));
        $this->delete(route('admins.destroy', $admin->id))->assertRedirect(route('admins.index'));
        $this->assertModelMissing($admin);
    }

    #[Test]
    public function a_role_is_created_edited_and_deleted(): void
    {
        $this->actingAsDeveloper('view_roles', 'add_roles', 'edit_roles', 'delete_roles');
        $this->permissions('view_orders', 'edit_orders');

        $this->get(route('roles.create'))->assertOk()->assertSee('value="view_orders"', false);
        $this->post(route('roles.store'), ['name' => 'Ventas', 'guard_name' => 'admin', 'permissions' => ['view_orders']])->assertRedirect(route('roles.index'));
        $role = Role::firstWhere('name', 'Ventas');
        $this->assertSame(['view_orders'], $role->permissions->pluck('name')->all());

        $this->post(route('roles.store'), ['name' => 'Ventas', 'guard_name' => 'admin'])->assertSessionHasErrors('name');

        $this->get(route('roles.edit', $role->id))->assertOk()->assertSee('Ventas');
        $this->put(route('roles.update', $role->id), ['name' => 'Pedidos', 'permissions' => ['edit_orders']])->assertRedirect(route('roles.show', $role->id));
        $this->assertSame(['edit_orders'], $role->fresh()->permissions->pluck('name')->all());
        $this->get(route('roles.show', $role->id))->assertOk()->assertSee('Pedidos');
        $this->get(route('roles.index'))->assertOk()->assertSee('Pedidos');

        $this->delete(route('roles.destroy', $role->id))->assertRedirect();
        $this->assertModelMissing($role);
    }

    #[Test]
    public function permissions_are_created_one_for_each_action(): void
    {
        $this->actingAsDeveloper('view_permissions', 'add_permissions', 'delete_permissions');

        $this->get(route('permissions.create'))->assertOk();
        $this->post(route('permissions.store'), ['name' => 'notes', 'guard_name' => 'admin'])->assertSessionHasErrors('actions');
        $this->post(route('permissions.store'), ['name' => 'notes', 'guard_name' => 'admin', 'actions' => ['view', 'edit']])->assertRedirect(route('permissions.index'));

        $created = Permission::where('name', 'like', '%_notes')->get();
        $this->assertEqualsCanonicalizing(['view_notes', 'edit_notes'], $created->pluck('name')->all());
        $this->get(route('permissions.index'))->assertOk()->assertSee('view_notes');
        $this->get(route('permissions.show', $created[0]->id))->assertOk()->assertSee($created[0]->name);

        $this->delete(route('permissions.destroy', $created[0]->id))->assertRedirect();
        $this->assertModelMissing($created[0]);
    }

    #[Test]
    public function the_profile_changes_the_admin_in_session_and_nothing_else(): void
    {
        $admin = $this->actingAsAdmin('edit_profile');
        $this->createAdmin('otra@example.com');
        $role = $this->createRole('Ventas', 'view_orders');

        $this->get(route('profile.edit'))->assertOk()->assertSee('ana@example.com');
        $this->put(route('profile.update'), $this->form(['email' => 'otra@example.com']))->assertSessionHasErrors('email');
        $this->put(route('profile.update'), $this->form(['password' => null]))->assertRedirect(route('profile.edit'));
        $this->assertSame('eva@example.com', $admin->fresh()->email);
        $this->assertTrue(password_verify('secret', $admin->fresh()->password));

        $this->put(route('profile.update'), $this->form(['password' => 'nueva-clave', 'role' => [$role->id], 'permissions' => ['view_orders']]));
        $this->assertTrue(password_verify('nueva-clave', $admin->fresh()->password));
        $this->assertFalse($admin->fresh()->can('view_orders'));
    }

    #[Test]
    public function what_admins_change_is_in_the_activity_log(): void
    {
        config(['activitylog.enabled' => true]);
        $this->actingAsDeveloper('add_admins', 'view_activities');

        $this->post(route('admins.store'), $this->form());

        $this->get(route('activities.index'))->assertOk()->assertSee('Ana Admin')->assertSee('created')->assertSee(Admin::class);
    }

    #[Test]
    public function the_activity_page_opens_with_an_empty_log(): void
    {
        $this->actingAsAdmin('view_activities');

        $this->get(route('activities.index'))->assertOk()->assertSee('No se encontraron resultados')->assertDontSee('Añadir');
    }

    #[Test]
    public function what_does_not_exist_is_not_found(): void
    {
        $this->actingAsDeveloper(...array_merge(...array_map(
            fn (string $resource) => ["view_{$resource}", "edit_{$resource}", "delete_{$resource}"],
            ['admins', 'roles', 'permissions'],
        )));

        foreach (['admins', 'roles', 'permissions'] as $resource) {
            $this->get(route("{$resource}.show", 999))->assertNotFound();
            $this->get(route("{$resource}.edit", 999))->assertNotFound();
            $this->put(route("{$resource}.update", 999), $this->form(['name' => 'x']))->assertNotFound();
            $this->delete(route("{$resource}.destroy", 999))->assertNotFound();
        }

        $this->post(route('admins.restore', 999))->assertNotFound();
    }
}
