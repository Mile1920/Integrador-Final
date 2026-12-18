<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo Eloquent para la tabla `sensor_data`.
 * Almacena las tramas JSON crudas enviadas por ambos ESP32 (`esp32_gases_01` y
 * `esp32_signos_01`) y el registro único de configuración de IP (`esp32_config`).
 */
class SensorData extends Model
{
    protected $table = 'sensor_data';

    protected $fillable = [
        'device_id',
        'tipo',
        'payload',
        'recibido_en',
        'mpu6050_disponible',
        'aceleracion_x_g',
        'aceleracion_y_g',
        'aceleracion_z_g',
        'giroscopio_x_dps',
        'giroscopio_y_dps',
        'giroscopio_z_dps',
        'vibracion_detectada',
        'alerta_gases',
        'alerta_general',
        'estado_dispositivo',
    ];

    protected $casts = [
        'payload' => 'array',
        'recibido_en' => 'datetime',
        'mpu6050_disponible' => 'boolean',
        'aceleracion_x_g' => 'float',
        'aceleracion_y_g' => 'float',
        'aceleracion_z_g' => 'float',
        'giroscopio_x_dps' => 'float',
        'giroscopio_y_dps' => 'float',
        'giroscopio_z_dps' => 'float',
        'vibracion_detectada' => 'boolean',
        'alerta_gases' => 'boolean',
        'alerta_general' => 'boolean',
    ];

    public function sensor()
    {
        return $this->belongsTo(Sensor::class, 'device_id', 'device_id');
    }
}
