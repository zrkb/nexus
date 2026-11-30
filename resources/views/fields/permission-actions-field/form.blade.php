<div class="form-group">
	{{ form()->label('actions', 'Acciones', ['class' => 'control-label']) }}

	{{ old('actions[]') }}

	@foreach($field->actions() as $action => $label)
		<div class="form-check mt-3">
				{{ form()->checkbox("actions[{$action}]", $action, true, ['id' => "action_{$action}", 'class' => 'form-check-input']) }}
			<label class="form-check-label" for="action_{{ $action }}">
				{{ $label }}
			</label>
		</div>
	@endforeach
</div>
