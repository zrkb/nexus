@php
    $class = $class ?? '';
@endphp

<div class="form-check my-2">
    {{ form()->checkbox("{$name}", $value, null, ['class' => "form-check-input {$class}", 'id' => "{$id}"]) }}
    <label class="form-check-label m-0" for="{{ $id }}">
        {{ $slot }}
    </label>
    {{ $extra ?? '' }}
</div>
