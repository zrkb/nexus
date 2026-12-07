{{-- Vendor --}}
<link rel="stylesheet" href="{{ asset('vendor/nexus/assets/libs/flatpickr/dist/flatpickr.min.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/nexus/assets/libs/quill/dist/quill.core.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/nexus/assets/libs/highlight.js/styles/vs2015.css') }}">

{{-- App --}}
<link href="{{ mix('/assets/css/' . config('nexus.theme') . '.css', 'vendor/nexus') }}" rel="stylesheet" id="stylesheetLight">

{{-- Extra --}}
@stack('styles')
