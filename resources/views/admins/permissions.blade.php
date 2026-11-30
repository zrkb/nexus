@if (admin()->can('add_admins') || admin()->can('edit_admins'))
	<div class="form-group">
		{{ Form::label('roles', 'Roles', ['class' => 'control-label']) }}

		<div class="permissions-checkbox">
			@foreach ($roles as $role)

				@php
					$adminHasRole = false;

					if (isset($admin)) {
						$assignedRoles = $admin->roles->pluck('id')->toArray();
						$adminHasRole = in_array($role->id, $assignedRoles);
					}
				@endphp

				<div class="form-check mb-3">
					{{ form()->checkbox('role[]', $role->id, $adminHasRole ?? false(), ['class' => 'form-check-input', 'id' => "role-{$role->id}"]) }}
					<label class="form-check-label m-0" for="role-{{ $role->id }}">
						{{ $role->name }}
					</label>
				</div>
			@endforeach
		</div>
	</div>
@endif
