<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo Eloquent para la tabla `alertas`.
 * Gestiona las alertas operativas y técnicas generadas por gases tóxicos,
 * signos vitales, desconexión de dispositivos y eventos de trabajadores.
 */
class Alerta extends Model
{
    protected $table = 'alertas';

    protected $fillable = [
        'tipo',
        'nivel',
        'mensaje',
        'origen',
        'sensor_nombre',
        'valor_registrado',
        'umbral_aplicado',
        'area',
        'leida',
        'estado',
        'fecha_alerta',
        'ultima_medicion_en',
        'resuelta_en',
        'observaciones',
    ];

    protected $casts = [
        'leida' => 'boolean',
        'valor_registrado' => 'float',
        'umbral_aplicado' => 'float',
        'fecha_alerta' => 'datetime',
        'ultima_medicion_en' => 'datetime',
        'resuelta_en' => 'datetime',
    ];

    public function scopeNoLeidas($query)
    {
        return $query->where('leida', false);
    }

    public function scopeActivas($query)
    {
        return $query->where(function ($q) {
            $q->where('estado', 'activa')->orWhereNull('estado');
        });
    }

    public function scopeRecientes($query, $minutos = 10)
    {
        return $query->where('fecha_alerta', '>=', now()->subMinutes($minutos));
    }

    public function scopeCriticas($query)
    {
        return $query->where('nivel', 'critico');
    }
}
