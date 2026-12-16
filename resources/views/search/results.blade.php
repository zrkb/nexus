@forelse ($groups as $resource => $results)
    <div class="list-group list-group-flush" role="group" aria-labelledby="global-search-{{ $resource::uriKey() }}">
        <h6 class="header-pretitle px-4 pt-4 pb-2 mb-0" id="global-search-{{ $resource::uriKey() }}">
            {{ $resource::label() }}
        </h6>

        @foreach ($results as $result)
            <a href="{{ $result->url() }}" class="list-group-item list-group-item-action d-flex align-items-center px-4 py-3"
                id="global-search-{{ $resource::uriKey() }}-{{ $loop->index }}" role="option" aria-selected="false" tabindex="-1">
                @if ($image = $result->image())
                    <span class="avatar avatar-sm flex-shrink-0 me-3">
                        <img src="{{ $image }}" class="avatar-img rounded" alt="" loading="lazy">
                    </span>
                @endif

                <span class="text-truncate">
                    <span class="d-block text-body fw-medium text-truncate">{{ $result->title() }}</span>

                    @if ($subtitle = $result->subtitle())
                        <small class="d-block text-muted text-truncate">{{ $subtitle }}</small>
                    @endif
                </span>
            </a>
        @endforeach
    </div>
@empty
    <p class="small text-muted text-center px-4 py-4 mb-0">@lang('nexus::messages.search-empty')</p>
@endforelse
