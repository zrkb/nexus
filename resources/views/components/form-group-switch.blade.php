@php
    $checked = false;

    if (old()) {
        $checked = null;
    } else {
        if (isset($model) && $model) {
            $checked = (bool) $model->{$field};
        } else {
            $checked = $default ?? null;
        }
    }
@endphp

<div class="row">
    <div class="col-12 col-md-6">

        <div class="form-group">

            @isset($title)
                {{ form()->label($field, $title, ['class' => 'control-label']) }}
            @endisset

            @isset($description)
                <small class="form-text text-muted">
                    {{ $description }}
                </small>
            @endisset
        </div>
        <!-- END form-group -->

    </div>
    <!-- END col -->

    <div class="col-12 col-md-6 text-end d-flex align-items-center justify-content-end">
        <div class="form-group">
            <!-- Switch -->
            <div class="form-check form-switch d-inline-block">
                {{ form()->checkbox($field, $value ?? 1, $checked, ['class' => 'form-check-input', 'id' => $field]) }}
                <label class="form-check-label" for="{{ $field }}"></label>
            </div>
        </div>
        <!-- END form-group -->

    </div>
    <!-- END col -->
</div>
<!-- END row -->
