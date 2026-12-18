<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Modelo Eloquent para la tabla `sensors`.
 * Representa cada dispositivo físico o canal de medición registrado en la mina
 * y lo vincula con su área o galería correspondiente.
 */
class Sensor extends Model
{
    use HasFactory;

    protected $fillable = ['device_id','nombre','area_id','separacion_m','activo','estado'];

    public function area()
    {
        return $this->belongsTo(Area::class);
    }
}
