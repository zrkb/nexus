<?php

if (! function_exists('parse_amount')) {
    /**
     * Parse amount string like (#.###.###,##) and converting it to (#######.##)
     *
     * @param string $string
     * @param bool $truncate
     */
    function parse_amount(string $string, bool $truncate = false) : float {
        $string = str_replace('.', '', $string);
        $string = str_replace(',', '.', $string);

        $float = (float) $string;

        if ($truncate === true) {
            $float = number_format($float, cons('numeric_precision', 2), '.', '');
        }

        return $float;
    }
}

if (! function_exists('add_thousands_separator')) {
    /**
     * Format a number with decimal and thousands separators.
     *
     * @param  int|float|string  $string
     * @param  int|null  $precision  Defaults to the numeric_precision constant.
     * @param  string  $decimalPoint
     * @param  string  $thousandsSeparator
     * @return string
     */
    function add_thousands_separator($string, ?int $precision = null, $decimalPoint = ',', $thousandsSeparator = '.') {
        $number = (float) $string;
        $number = number_format($number, $precision ?? cons('numeric_precision', 2), $decimalPoint, $thousandsSeparator);

        return $number;
    }
}

if (! function_exists('remove_thousands_separator')) {
    /**
     * Removes thousand separators from string.
     *
     * @param string $string
     * @param string $separator
     * @param string $replace
     *
     * @return string
     */
    function remove_thousands_separator($string, $separator = '.', $replace = '') : string {
        $string = str_replace($separator, $replace, $string);

        return $string;
    }
}

if (! function_exists('format_amount')) {
    /**
     * Format an amount as money with a currency prefix (alias of money()).
     *
     * @param  int|float|string  $amount
     * @param  string  $prefix
     * @param  int|null  $precision  Defaults to the numeric_precision constant.
     * @param  string  $decimalPoint
     * @param  string  $thousandsSeparator
     * @return string
     */
    function format_amount($amount, $prefix = 'Gs. ', ?int $precision = null, $decimalPoint = ',', $thousandsSeparator = '.') : string {
        return money($amount, $prefix, $precision, $decimalPoint, $thousandsSeparator);
    }
}

if (! function_exists('money')) {
    /**
     * Format an amount with a currency prefix and thousands separators.
     *
     * @param  int|float|string  $amount
     * @param  string  $prefix
     * @param  int|null  $precision  Defaults to the numeric_precision constant.
     * @param  string  $decimalPoint
     * @param  string  $thousandsSeparator
     * @return string
     */
    function money($amount, $prefix = 'Gs. ', ?int $precision = null, $decimalPoint = ',', $thousandsSeparator = '.') : string {
        return $prefix . add_thousands_separator($amount, $precision, $decimalPoint, $thousandsSeparator);
    }
}
