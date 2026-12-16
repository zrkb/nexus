<?php

namespace Nexus\Tests\Feature;

use Nexus\Models\Activity;
use Nexus\Models\Admin;
use Nexus\Models\Permission;
use Nexus\Models\Role;
use Nexus\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * Who can do what, and that nobody can give more than they have.
 */
class PermissionsTest extends TestCase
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

    /**
     * The permission that each page asks for.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function pages(): array
    {
        $pages = [
            'activities.index' => ['GET', 'activities', 'view_activities'],
            'profile.edit' => ['GET', 'settings/profile', 'edit_profile'],
            'profile.update' => ['PUT', 'settings/profile', 'edit_profile'],
            'admins.restore' => ['POST', 'admins/1/restore', 'edit_admins'],
        ];

        foreach (['admins', 'roles', 'permissions'] as $resource) {
            $pages += [
                "{$resource}.index" => ['GET', $resource, "view_{$resource}"],
                "{$resource}.show" => ['GET', "{$resource}/1", "view_{$resource}"],
                "{$resource}.create" => ['GET', "{$resource}/create", "add_{$resource}"],
                "{$resource}.store" => ['POST', $resource, "add_{$resource}"],
                "{$resource}.edit" => ['GET', "{$resource}/1/edit", "edit_{$resource}"],
                "{$resource}.update" => ['PUT', "{$resource}/1", "edit_{$resource}"],
                "{$resource}.destroy" => ['DELETE', "{$resource}/1", "delete_{$resource}"],
            ];
        }

        return $pages;
    }

    /**
     * Every other permission is not enough, whatever the action. It signs in a
     * developer because some pages are only for them, besides the permission.
     */
    #[Test]
    #[DataProvider('pages')]
    public function each_page_asks_for_its_permission(string $method, string $path, string $permission): void
    {
        $others = array_diff(array_unique(array_column(self::pages(), 2)), [$permission]);
        $admin = $this->actingAsDeveloper(...$others);
        $form = $path === 'settings/profile' ? $this->form() : [];
        Activity::create(['description' => 'created']);

        $this->call($method, "/admin/{$path}", $form)->assertForbidden()->assertSee('Acceso Denegado');
        $this->json($method, "/admin/{$path}", $form)->assertForbidden()->assertJson(['success' => false]);

        $admin->givePermissionTo($this->permissions($permission));

        $this->assertContains($this->call($method, "/admin/{$path}", $form)->status(), [200, 302]);
    }

    #[Test]
    public function admins_can_give_the_roles_and_permissions_they_have(): void
    {
        $this->actingAsAdmin('add_admins', 'view_roles', 'edit_notes');
        $role = $this->createRole('Ventas', 'view_roles');

        $this->post(route('admins.store'), $this->form(['role' => [$role->id]]))->assertSessionHasNoErrors();

        $this->assertTrue(Admin::firstWhere('email', 'eva@example.com')->hasRole('Ventas'));
    }

    #[Test]
    public function admins_can_not_create_one_with_more_permissions_than_theirs(): void
    {
        $this->actingAsAdmin('add_admins', 'view_roles');
        $more = $this->createRole('Gerencia', 'view_roles', 'delete_admins');
        $developer = $this->createRole(dev_role());
        $same = $this->createRole('Ventas', 'view_roles');
        $permission = Permission::firstWhere('name', 'delete_admins');

        $this->post(route('admins.store'), $this->form(['role' => [$more->id]]))->assertSessionHasErrors('role');
        $this->post(route('admins.store'), $this->form(['role' => [$same->id, $more->id]]))->assertSessionHasErrors('role');
        // Developers can do everything, whatever permissions the role has
        $this->post(route('admins.store'), $this->form(['role' => [$developer->id]]))->assertSessionHasErrors('role');

        // Permissions are accepted by name and by id
        $this->post(route('admins.store'), $this->form(['role' => [$same->id], 'permissions' => ['delete_admins']]))->assertSessionHasErrors('permissions');
        $this->post(route('admins.store'), $this->form(['role' => [$same->id], 'permissions' => [$permission->id]]))->assertSessionHasErrors('permissions');
        $this->post(route('admins.store'), $this->form(['role' => [$same->id], 'permissions' => [['x' => [$permission->id]]]]))->assertSessionHasErrors('permissions');

        $this->assertNull(Admin::firstWhere('email', 'eva@example.com'));
    }

    #[Test]
    public function admins_can_not_give_themselves_more(): void
    {
        $admin = $this->actingAsAdmin('edit_admins');
        $more = $this->createRole('Gerencia', 'delete_admins');
        $same = $this->createRole('Ventas', 'edit_admins');
        $form = $this->form(['email' => $admin->email, 'password' => null]);

        $this->put(route('admins.update', $admin->id), [...$form, 'role' => [$more->id]])->assertSessionHasErrors('role');
        $this->put(route('admins.update', $admin->id), [...$form, 'role' => [$same->id], 'permissions' => ['delete_admins']])->assertSessionHasErrors('permissions');

        $this->assertFalse($admin->fresh()->can('delete_admins'));
    }

    /**
     * Changing the password of someone with more permissions is enough to get them.
     */
    #[Test]
    public function admins_can_not_manage_one_with_more_permissions(): void
    {
        $this->actingAsAdmin('view_admins', 'edit_admins', 'delete_admins');
        $boss = $this->createAdmin('boss@example.com', 'edit_admins', 'view_roles');
        $developer = $this->createAdmin('dev@example.com');
        $developer->assignRole($this->createRole(dev_role()));

        foreach ([$boss, $developer] as $admin) {
            $this->get(route('admins.edit', $admin->id))->assertForbidden();
            $this->put(route('admins.update', $admin->id), $this->form())->assertForbidden();
            $this->delete(route('admins.destroy', $admin->id))->assertForbidden();
            $this->assertNotSoftDeleted($admin);

            $admin->delete();
            $this->post(route('admins.restore', $admin->id))->assertForbidden();
            $this->delete(route('admins.destroy', $admin->id))->assertForbidden();
            $this->assertSoftDeleted($admin);
        }

        $equal = $this->createAdmin('equal@example.com', 'edit_admins');
        $this->get(route('admins.edit', $equal->id))->assertOk();
        $this->put(route('admins.update', $equal->id), $this->form())->assertRedirect(route('admins.show', $equal->id));
        $this->assertSame('eva@example.com', $equal->fresh()->email);
    }

    #[Test]
    public function roles_can_not_get_permissions_their_editor_does_not_have(): void
    {
        $this->actingAsAdmin('add_roles', 'edit_roles', 'view_roles');
        $role = $this->createRole('Ventas', 'view_orders');
        $this->permissions('delete_admins');

        $this->post(route('roles.store'), ['name' => 'Otro', 'guard_name' => 'admin', 'permissions' => ['view_roles', 'delete_admins']])->assertSessionHasErrors('permissions');
        $this->assertNull(Role::firstWhere('name', 'Otro'));

        $this->put(route('roles.update', $role->id), ['name' => 'Ventas', 'permissions' => ['view_orders', 'delete_admins']])->assertSessionHasErrors('permissions');

        // It keeps the ones it had, even if the editor doesn't have them
        $this->put(route('roles.update', $role->id), ['name' => 'Ventas', 'permissions' => ['view_orders', 'view_roles']])->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing(['view_orders', 'view_roles'], $role->fresh()->permissions->pluck('name')->all());
    }

    #[Test]
    public function only_developers_can_manage_their_role(): void
    {
        $this->actingAsAdmin('add_roles', 'edit_roles', 'delete_roles');
        $role = $this->createRole('Ventas');

        // Nobody has the role yet, and whoever creates it could give it later
        $this->post(route('roles.store'), ['name' => dev_role(), 'guard_name' => 'admin'])->assertForbidden();
        $this->put(route('roles.update', $role->id), ['name' => dev_role()])->assertForbidden();
        $this->assertSame('Ventas', $role->fresh()->name);

        $developer = $this->createRole(dev_role());
        $this->get(route('roles.edit', $developer->id))->assertForbidden();
        $this->put(route('roles.update', $developer->id), ['name' => 'Otro'])->assertForbidden();
        $this->delete(route('roles.destroy', $developer->id))->assertForbidden();
        $this->assertModelExists($developer);
    }

    #[Test]
    public function the_developer_role_always_has_every_permission(): void
    {
        $developer = $this->actingAsDeveloper('edit_roles');
        $this->permissions('view_orders', 'view_notes');

        $this->put(route('roles.update', $developer->roles->first()->id), ['name' => dev_role(), 'permissions' => ['edit_roles']])->assertSessionHasNoErrors();

        $this->assertSame(3, $developer->roles->first()->fresh()->permissions->count());
    }

    /**
     * Whoever has a permission would get the new one in its place.
     */
    #[Test]
    public function only_developers_can_rename_permissions(): void
    {
        $permission = $this->permissions('view_notes')[0];
        $form = ['name' => 'delete_admins', 'guard_name' => 'admin'];

        $this->actingAsAdmin('edit_permissions', 'view_notes');
        $this->get(route('permissions.edit', $permission->id))->assertForbidden();
        $this->put(route('permissions.update', $permission->id), $form)->assertForbidden();
        $this->assertSame('view_notes', $permission->fresh()->name);

        $this->actingAsDeveloper('edit_permissions');
        $this->get(route('permissions.edit', $permission->id))->assertOk();
        $this->put(route('permissions.update', $permission->id), $form)->assertRedirect();
        $this->assertSame('delete_admins', $permission->fresh()->name);
    }
}
