<?php

namespace App\Support;

class Formato
{
    public static function pesos(?float $v): string
    {
        return '$ '.number_format((float) $v, 0, ',', '.');
    }

    public static function num(?float $v, int $dec = 0): string
    {
        $s = number_format((float) $v, $dec, ',', '.');

        return $dec > 0 ? rtrim(rtrim($s, '0'), ',') : $s;
    }

    public static function moneda(?float $v, string $moneda = 'EUR'): string
    {
        $simbolo = ['EUR' => '€', 'USD' => 'US$', 'COP' => '$'][$moneda] ?? $moneda;

        return $simbolo.' '.number_format((float) $v, 2, ',', '.');
    }
}
