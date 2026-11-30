@if ($model->trashed())
	<span class="badge text-bg-danger-subtle">Inactivo</span>
@else
	<span class="badge text-bg-success-subtle">Activo</span>
@endif
