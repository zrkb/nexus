<form class="d-none d-md-flex position-relative me-4" style="width: 24rem" role="search"
    data-global-search="{{ route('nexus.search') }}"
    data-error="{{ __('nexus::messages.search-error') }}">
    <div class="input-group input-group-flush input-group-merge input-group-reverse">
        <input type="search" class="form-control" placeholder="{{ __('nexus::messages.search-placeholder') }}"
            aria-label="{{ __('nexus::messages.search-placeholder') }}" autocomplete="off" spellcheck="false" maxlength="100"
            role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="global-search-results">

        <div class="input-group-text">
            <i class="bx bx-search"></i>
        </div>
    </div>

    <div class="dropdown-menu dropdown-menu-card top-100 start-0 w-100">
        <div class="card-body p-0" style="max-height: min(70vh, 36rem)" id="global-search-results" role="listbox"
            aria-label="{{ __('nexus::messages.search-placeholder') }}"></div>
    </div>
</form>
