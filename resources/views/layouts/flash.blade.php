@foreach (['danger', 'warning', 'success', 'info'] as $type)
    @if (session()->has($type))
        <div class="alert alert-{{ $type }} alert-dismissible fade show m-0 mb-5" role="alert">
            <p class="p-0 m-0">{{ session($type) }}</p>

            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
@endforeach
