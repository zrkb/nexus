<div class="card">
    <div class="card-header">
        <h4 class="card-header-title">
            <i class="bx bx-info-circle text-primary me-2"></i>
            Información Adicional
        </h4>
    </div>

    <div class="card-body">

        @modelProperty(['title' => 'Creado el'])
            {{ $model->created_at->locale('es')->isoFormat('DD [de] MMMM [de] YYYY, HH:mm:ss') }}
        @endmodelProperty

        @modelProperty(['title' => 'Última Modificación'])
            {{ $model->updated_at->locale('es')->isoFormat('DD [de] MMMM [de] YYYY, HH:mm:ss') }}
        @endmodelProperty

        @if (method_exists($model, 'trashed'))
            @modelProperty(['title' => 'Estado'])
                @include('nexus::misc/models/status-badge')
            @endmodelProperty
        @endif

        {{ $slot ?? '' }}

    </div>
</div>
