<?php

namespace App\Support;

class CsvSanitizer
{
    public static function sanitize(mixed $value): string
    {
        $value = (string) $value;

        if ($value === '') {
            return '';
        }

        $firstChar = $value[0];
        if (in_array($firstChar, ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
