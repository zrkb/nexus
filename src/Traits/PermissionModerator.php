<?php

namespace Nexus\Traits;

use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Nexus\Exceptions\AuthorityException;
use Nexus\Models\Permission;
use Nexus\Models\Role;

trait PermissionModerator
{
    /**
     * Update Role Permissions.
     *
     * @param $request \Illuminate\Http\Request
     * @param $role \Nexus\Models\Role
     */
    public function manageRole(Request $request, $role)
    {
        $this->ensureCanManageRole($role->name);

        // Developer is untouchable
        if ($role->name === dev_role()) {
            $role->syncPermissions(Permission::all());

            return;
        }

        $permissions = $this->requestedPermissions($request, $role->guard_name);

        $this->ensureCanGrantPermissions($permissions, $role->permissions);

        $role->syncPermissions($permissions);
    }

    /**
     * Update Admin Roles.
     *
     * @param $request \Illuminate\Http\Request
     * @param $admin \Nexus\Models\Admin
     */
    public function manageAdmin(Request $request, $admin)
    {
        if (is_null($request->role)) return;

        // Get the submitted roles
        $roles = $this->requestedRoles($request);
        $permissions = $this->requestedPermissions($request);

        $this->ensureCanGrantRoles($roles, $admin->roles);
        $this->ensureCanGrantPermissions($permissions, $admin->permissions);

        // check for current role changes
        if( ! $admin->hasAllRoles( $roles ) ) {
            // reset all direct permissions for admin
            $admin->permissions()->sync([]);
        } else {
            // handle permissions
            $admin->syncPermissions($permissions);
        }

        $admin->syncRoles($roles);

        return $admin;
    }

    /**
     * Get the submitted roles.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Database\Eloquent\Collection
     */
    protected function requestedRoles(Request $request)
    {
        return Role::find(Arr::wrap($request->input('role')));
    }

    /**
     * Get the submitted permissions, sent either by name or by id.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  string  $guard
     * @return \Illuminate\Database\Eloquent\Collection
     */
    protected function requestedPermissions(Request $request, $guard = 'admin')
    {
        $requested = array_map('strval', Arr::flatten(Arr::wrap($request->input('permissions'))));

        return Permission::where('guard_name', $guard)->get()->filter(function ($permission) use ($requested) {
            return in_array($permission->name, $requested, true)
                || in_array((string) $permission->getKey(), $requested, true);
        });
    }

    /**
     * Only developers can manage developers, and nobody can manage an admin
     * with permissions they don't have: changing the password would be enough
     * to get them.
     *
     * @param  \Nexus\Models\Admin  $admin
     * @return void
     *
     * @throws \Nexus\Exceptions\AuthorityException
     */
    protected function ensureCanManageAdmin($admin)
    {
        if (admin()->isDeveloper()) {
            return;
        }

        if ($admin->hasRole(dev_role()) || ! $this->hasAllPermissions($admin->getAllPermissions())) {
            throw new AuthorityException();
        }
    }

    /**
     * Only developers can manage the developer role.
     *
     * @param  string  $name
     * @return void
     *
     * @throws \Nexus\Exceptions\AuthorityException
     */
    protected function ensureCanManageRole($name)
    {
        if ($name === dev_role() && ! admin()->isDeveloper()) {
            throw new AuthorityException();
        }
    }

    /**
     * Nobody can give a role with permissions they don't have.
     *
     * @param  \Illuminate\Database\Eloquent\Collection  $roles
     * @param  \Illuminate\Database\Eloquent\Collection|array  $current
     * @return void
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    protected function ensureCanGrantRoles($roles, $current = [])
    {
        if (admin()->isDeveloper()) {
            return;
        }

        foreach ($roles->diff($current) as $role) {
            if ($role->name === dev_role() || ! $this->hasAllPermissions($role->permissions)) {
                throw ValidationException::withMessages([
                    'role' => "No puede asignar el rol {$role->name} porque incluye permisos que usted no tiene.",
                ]);
            }
        }
    }

    /**
     * Nobody can give permissions they don't have.
     *
     * @param  \Illuminate\Database\Eloquent\Collection  $permissions
     * @param  \Illuminate\Database\Eloquent\Collection|array  $current
     * @return void
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    protected function ensureCanGrantPermissions($permissions, $current = [])
    {
        if (! $this->hasAllPermissions($permissions->diff($current))) {
            throw ValidationException::withMessages([
                'permissions' => 'No puede otorgar permisos que usted no tiene.',
            ]);
        }
    }

    /**
     * Determine if the admin in session has all the given permissions.
     *
     * @param  \Illuminate\Support\Collection  $permissions
     * @return bool
     */
    protected function hasAllPermissions($permissions)
    {
        if (admin()->isDeveloper()) {
            return true;
        }

        return $permissions->every(function ($permission) {
            return admin()->can($permission->name);
        });
    }
}
