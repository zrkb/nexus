<?php

namespace Nexus\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Nexus\Models\Role;
use Nexus\Traits\HasResource;
use Nexus\Traits\PermissionModerator;

class AdminController extends BaseController
{
    use PermissionModerator;
    use HasResource {
        destroy as protected destroyAdmin;
        restore as protected restoreAdmin;
    }

    protected $resource = '\Nexus\Resources\Admin';

    public function index()
    {
        $admins = config('nexus.models.admin')::withTrashed()->get();

        return view('nexus::admins/index', compact('admins'));
    }

    /**
     * Show an admin.
     *
     * @param  int|string  $id
     * @return \Illuminate\Contracts\View\View
     */
    public function show($id)
    {
        $admin = config('nexus.models.admin')::withTrashed()->findOrFail($id);

        return view('nexus::admins/show', compact('admin'));
    }

    public function create()
    {
        $roles = Role::all();

        return view('nexus::admins/create', compact('roles'));
    }

    public function store(Request $request)
    {
        $creationRules = $this->creationRules();
        $this->validate($request, $creationRules);

        $this->ensureCanGrantRoles($this->requestedRoles($request));
        $this->ensureCanGrantPermissions($this->requestedPermissions($request));

        // Encrypt password
        $request->merge(['password' => bcrypt($request->password)]);

        // Remove unexistent data from rules
        $data = array_intersect_key($request->all(), $creationRules);

        $admin = config('nexus.models.admin')::create(array_merge($data, [
            'email_verified_at' => now(),
            'remember_token'    => Str::random(10),
        ]));

        if ($admin) {
            $this->manageAdmin($request, $admin);
            session()->flash('success', 'El registro ha sido creado exitosamente.');
        } else {
            session()->flash('danger', 'Error al crear el registro. Consulte con el administrador.');
        }

        return redirect(resource('index'));
    }

    /**
     * Show the form to edit an admin.
     *
     * @param  int|string  $id
     * @return \Illuminate\Contracts\View\View
     */
    public function edit($id)
    {
        $admin = config('nexus.models.admin')::withTrashed()->findOrFail($id);
        $this->ensureCanManageAdmin($admin);

        $roles = Role::all();

        return view('nexus::admins/edit', compact('admin', 'roles'));
    }

    /**
     * Update an admin.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int|string  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, $id)
    {
        $admin = config('nexus.models.admin')::withTrashed()->findOrFail($id);
        $this->ensureCanManageAdmin($admin);

        $updateRules = $this->updateRules($admin->id);
        $this->validate($request, $updateRules);

        $this->ensureCanGrantRoles($this->requestedRoles($request), $admin->roles);
        $this->ensureCanGrantPermissions($this->requestedPermissions($request), $admin->permissions);

        // Encrypt password
        if ($request->password) {
            $passwordRules = ['password' => 'sometimes|nullable|string|min:6|max:255'];
            $this->validate($request, $passwordRules);

            $request->merge(['password' => bcrypt($request->password)]);

            $updateRules = array_merge($updateRules, $passwordRules);
        }

        // Remove unexistent data from rules
        $data = array_intersect_key($request->all(), $updateRules);

        if ($admin->update($data)) {
            $this->manageAdmin($request, $admin);
            session()->flash('success', 'El registro ha sido modificado exitosamente.');
        } else {
            session()->flash('danger', 'Error al modificar el registro. Consulte con el administrador.');
        }

        return redirect(resource('show', $id));
    }

    /**
     * Disable the admin, or delete it if it's already disabled.
     *
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        $this->ensureCanManageAdmin(config('nexus.models.admin')::withTrashed()->findOrFail($id));

        return $this->destroyAdmin($id);
    }

    /**
     * Restore a disabled admin.
     *
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function restore($id)
    {
        $this->ensureCanManageAdmin(config('nexus.models.admin')::withTrashed()->findOrFail($id));

        return $this->restoreAdmin($id);
    }

    private function creationRules() : array
    {
        return [
            'firstname'    => 'required|string|max:255',
            'lastname'     => 'required|string|max:255',
            'email'         => 'required|string|max:255|email|unique:admins,email',
            'password'      => 'required|string|min:6|max:255',
        ];
    }

    private function updateRules($id) : array
    {
        return [
            'firstname'    => 'required|string|max:255',
            'lastname'     => 'required|string|max:255',
            'email'         => 'required|string|max:255|email|unique:admins,email,' . $id,
        ];
    }
}
