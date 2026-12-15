<?php

namespace App\Support;

class Fmt
{
    /** 1400 -> "1.4K", 2000000 -> "2M" */
    public static function k(int $n): string
    {
        if ($n >= 1000000) {
            return rtrim(rtrim(number_format($n / 1000000, 1, '.', ''), '0'), '.').'M';
        }
        if ($n >= 1000) {
            return rtrim(rtrim(number_format($n / 1000, 1, '.', ''), '0'), '.').'K';
        }
        return (string)$n;
    }
}
