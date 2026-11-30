@if (isset($errors) && $errors->any())
    <div class="alert alert-danger alert-dismissible fade show my-5" role="alert">
        @if ($errors->count() == 1)
            {{ $errors->first() }}
        @else
            <ul class="m-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif
