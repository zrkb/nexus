@inject('globalSearch', 'Nexus\Search\GlobalSearch')

@if ($globalSearch->isAvailable())
    @include('nexus::search/bar')
@else
    <div></div>
@endif
