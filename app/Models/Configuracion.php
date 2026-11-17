<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Configuracion extends Model
{
    use Auditable;

    protected $table = 'configuraciones';

    protected $fillable = ['clave', 'valor', 'descripcion'];

    public const DEFAULTS = [
        'empresa_nombre' => '5E Ricambio Caffè S.A.S.',
        'empresa_nit' => '902090355-6',
        'empresa_direccion' => 'Altagracia 490, Pereira',
        'empresa_telefono' => '+57 321 855 5580',
        'trm_eur' => '3800',
        'trm_usd' => '3900',
        'arancel_pct' => '10',
        'iva_pct' => '19',
        'iva_como_costo' => '1',
        'umbral_costo_alto' => '2000000',
        'factor_ganancia' => '1.4',
        'factor_gastos' => '1.3',
        'factor_ganancia_alto' => '1.2',
        'factor_gastos_alto' => '1.1',
        'redondeo' => '100',
        'garantia_dias' => '30',
        'formato_impresion' => 'estandar', // estandar | pos
    ];

    public static function valor(string $clave, mixed $porDefecto = null): mixed
    {
        $todas = Cache::rememberForever('configuracion', fn () => static::query()->pluck('valor', 'clave')->all());

        return $todas[$clave] ?? self::DEFAULTS[$clave] ?? $porDefecto;
    }

    public static function num(string $clave): float
    {
        return (float) str_replace(',', '.', (string) static::valor($clave, 0));
    }

    public static function guardar(array $valores): void
    {
        foreach ($valores as $clave => $valor) {
            static::updateOrCreate(['clave' => $clave], ['valor' => $valor]);
        }
        Cache::forget('configuracion');
    }
}
