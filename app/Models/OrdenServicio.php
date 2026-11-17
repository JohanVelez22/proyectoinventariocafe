<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class OrdenServicio extends Model
{
    use Auditable;

    protected $table = 'ordenes_servicio';

    public const ESTADOS = [
        'recibida' => 'Recibida',
        'diagnostico' => 'En diagnóstico',
        'cotizada' => 'Cotizada',
        'aprobada' => 'Aprobada por el cliente',
        'en_reparacion' => 'En reparación',
        'esperando_repuesto' => 'Esperando repuesto',
        'lista' => 'Lista para entregar',
        'entregada' => 'Entregada',
        'cancelada' => 'Cancelada',
    ];

    /** Estados en los que la orden ya no admite cambios de repuestos ni mano de obra. */
    public const CERRADOS = ['entregada', 'cancelada'];

    public const TIPOS = [
        'correctivo' => 'Correctivo (reparación)',
        'preventivo' => 'Mantenimiento preventivo',
        'instalacion' => 'Instalación',
        'garantia' => 'Garantía',
        'diagnostico' => 'Solo diagnóstico',
    ];

    protected $attributes = ['estado' => 'recibida', 'tipo' => 'correctivo', 'prioridad' => 'normal', 'descuento' => 0,
        'total' => 0, 'total_mano_obra' => 0, 'total_repuestos' => 0, 'costo_repuestos' => 0];

    protected $fillable = ['numero', 'codigo_consulta', 'maquina_id', 'cliente_id', 'tecnico_id', 'lista_precio_id',
        'tipo', 'estado', 'prioridad', 'fecha_ingreso', 'fecha_estimada', 'fecha_entrega', 'falla_reportada',
        'accesorios_recibidos', 'diagnostico', 'trabajo_realizado', 'recomendaciones', 'total_mano_obra',
        'total_repuestos', 'costo_repuestos', 'descuento', 'total', 'garantia_dias', 'garantia_hasta',
        'orden_garantia_de_id', 'user_id'];

    protected $casts = [
        'fecha_ingreso' => 'date', 'fecha_estimada' => 'date', 'fecha_entrega' => 'datetime', 'garantia_hasta' => 'date',
        'total_mano_obra' => 'float', 'total_repuestos' => 'float', 'costo_repuestos' => 'float',
        'descuento' => 'float', 'total' => 'float',
    ];

    public function maquina()
    {
        return $this->belongsTo(Maquina::class);
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    public function tecnico()
    {
        return $this->belongsTo(Tecnico::class);
    }

    public function listaPrecio()
    {
        return $this->belongsTo(ListaPrecio::class);
    }

    public function fotos()
    {
        return $this->morphMany(Foto::class, 'fotografiable')->oldest('id');
    }

    public function trabajos()
    {
        return $this->hasMany(OrdenTrabajo::class);
    }

    public function repuestos()
    {
        return $this->hasMany(OrdenRepuesto::class);
    }

    public function eventos()
    {
        return $this->hasMany(OrdenEvento::class)->latest('id');
    }

    public function pagos()
    {
        return $this->morphMany(Pago::class, 'pagable');
    }

    public function ordenOriginal()
    {
        return $this->belongsTo(self::class, 'orden_garantia_de_id');
    }

    public function scopeAbiertas($q)
    {
        return $q->whereNotIn('estado', self::CERRADOS);
    }

    public function getAbiertaAttribute(): bool
    {
        return ! in_array($this->estado, self::CERRADOS, true);
    }

    public function getEstadoNombreAttribute(): string
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }

    public function getTipoNombreAttribute(): string
    {
        return self::TIPOS[$this->tipo] ?? $this->tipo;
    }

    public function getPagadoAttribute(): float
    {
        return (float) $this->pagos->where('anulado', false)->sum('monto');
    }

    public function getSaldoAttribute(): float
    {
        return $this->estado === 'cancelada' ? 0 : max(0, $this->total - $this->pagado);
    }

    public function getEnGarantiaAttribute(): bool
    {
        return $this->garantia_hasta !== null && $this->garantia_hasta->endOfDay()->isFuture();
    }
}
