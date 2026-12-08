<?php

namespace Nexus\Http\Controllers;

use Illuminate\Http\Request;
use Nexus\Exceptions\AuthorityException;
use Nexus\Http\Controllers\BaseController;
use Nexus\Models\Permission;

class PermissionsController extends BaseResourceController
{
    protected $resource = '\Nexus\Resources\PermissionResource';

    public function create()
    {
        $item = $this->resource::newModel(['guard_name' => 'admin']);
        $resource = new $this->resource($item);

        return view($resource->viewForCreation, compact('item', 'resource'));
    }

    public function store(Request $request)
    {
        $model = $this->resource::newModel();
        $resource = new $this->resource($model);

        $this->validate($request, $resource->createRules());

        foreach ($request->actions as $action) {
            Permission::create([
                'name' => $action . '_' . $request->name,
                'guard_name' => $request->guard_name,
            ]);
        }

        session()->flash('success', 'Los Permisos han sido añadidos exitosamente.');

        return redirect(resource('index'));
    }

    /**
     * Show the form to edit a permission.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\View\View
     */
    public function edit(Request $request, $id)
    {
        $this->ensureIsDeveloper();

        return parent::edit($request, $id);
    }

    /**
     * Update a permission.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, $id)
    {
        $this->ensureIsDeveloper();

        return parent::update($request, $id);
    }

    /**
     * Only developers can rename a permission: whoever has it would get the new
     * one in its place.
     *
     * @return void
     *
     * @throws \Nexus\Exceptions\AuthorityException
     */
    private function ensureIsDeveloper()
    {
        if (! admin()->isDeveloper()) {
            throw new AuthorityException();
        }
    }
}
