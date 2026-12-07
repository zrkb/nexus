@php
    // Moment.js format tokens, which callers pass, to their flatpickr equivalents
    $dateRangeFormat = strtr($format ?? 'YYYY-MM-DD', [
        'YYYY' => 'Y', 'YY' => 'y',
        'MMMM' => 'F', 'MMM' => 'M', 'MM' => 'm', 'M' => 'n',
        'dddd' => 'l', 'ddd' => 'D', 'DD' => 'd', 'D' => 'j',
        'HH' => 'H', 'H' => 'H', 'hh' => 'G', 'h' => 'h',
        'mm' => 'i', 'ss' => 'S', 'A' => 'K', 'a' => 'K',
    ]);

    $dateRangeOptions = [
        'dateFormat' => $dateRangeFormat,
        'enableTime' => isset($timePicker) && $timePicker === true,
        'minuteIncrement' => $timePickerIncrement ?? 1,
        'time_24hr' => ! (isset($timePicker24Hour) && $timePicker24Hour === false),
        'position' => ['left' => 'auto right', 'right' => 'auto left'][$opens ?? 'center'] ?? 'auto center',
    ];
@endphp

@push('scripts')
    <script>
        // Read by resources/assets/js/daterangepicker.js
        window.nexusDateRange = {{ Illuminate\Support\Js::from($dateRangeOptions) }};
    </script>
@endpush
