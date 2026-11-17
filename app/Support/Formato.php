<?php

namespace App\Support;

class Formato
{
    public static function pesos(?float $v): string
    {
        // "-$ 5.000" (no "$ -5.000"); un valor que redondea a cero nunca lleva signo
        $redondo = round((float) $v);

        return ($redondo < 0 ? '-' : '').'$ '.number_format(abs($redondo), 0, ',', '.');
    }

    public static function num(?float $v, int $dec = 0): string
    {
        $s = number_format((float) $v, $dec, ',', '.');

        return $dec > 0 ? rtrim(rtrim($s, '0'), ',') : $s;
    }

    /** "1 venta" / "12 ventas" con separador de miles. */
    public static function cuenta(int $n, string $singular, string $plural): string
    {
        return number_format($n, 0, ',', '.').' '.($n === 1 ? $singular : $plural);
    }

    public static function moneda(?float $v, string $moneda = 'EUR'): string
    {
        $simbolo = ['EUR' => '€', 'USD' => 'US$', 'COP' => '$'][$moneda] ?? $moneda;

        return $simbolo.' '.number_format((float) $v, 2, ',', '.');
    }
}
