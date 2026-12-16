<?php

namespace Nexus\Traits;

use Illuminate\Database\Eloquent\Model;

trait HasResource
{
    public function destroy($id)
    {
        $instance = $this->getModelInstance($id);
        $redirectTo = $instance->willForceDelete() ? redirect(resource('index')) : back();
        $flashMessage = $this->getSuccessDeleteMessage($instance);

        if ($this->destroyModel($instance)) {
            session()->flash('success', $flashMessage);
        } else {
            session()->flash('danger', 'No se pudo eliminar el registro. Por favor comuníquese con el administrador.');
        }

        return $redirectTo;
    }

    /**
     * Perform delete or forceDelete acording to model status.
     *
     * @return bool|null
     */
    public function destroyModel(Model $instance)
    {
        if ($instance->hasSoftDelete() && $instance->trashed()) {

            try {
                $result = $instance->forceDelete();
            } catch (\Illuminate\Database\QueryException $exception) {
                return false;
            }

            return $result;
        }

        return $instance->delete();
    }

    public function getSuccessDeleteMessage(Model $instance) : string
    {
        return $instance->willForceDelete() ?
            'El registro se ha eliminado exitosamente de la Base de Datos' :
            'Registro inactivado exitosamente.';
    }

    /**
     * Return resource model.
     *
     * @return string
     */
    public function getModel() : string
    {
        $model = $this->resource::$model;

        return $model;
    }

    /**
     * Find the record, also when it's disabled.
     *
     * @param  int|string  $id
     * @return \Illuminate\Database\Eloquent\Model
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function getModelInstance($id)
    {
        $model = $this->getModel();

        if ((new $model)->hasSoftDelete()) {
            return $model::withTrashed()->findOrFail($id);
        }

        return $model::findOrFail($id);
    }

    /**
     * Restore a disabled record.
     *
     * @param  int|string  $id
     * @return \Illuminate\Http\RedirectResponse
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function restore($id)
    {
        $instance = $this->getModel()::withTrashed()->findOrFail($id);

        if ($instance->restore()) {
            session()->flash('info', 'El registro ha sido restaurado exitosamente.');
        } else {
            session()->flash('danger', 'No se pudo restaurar el registro. Por favor comuníquese con el administrador.');
        }

        return back();
    }
}
