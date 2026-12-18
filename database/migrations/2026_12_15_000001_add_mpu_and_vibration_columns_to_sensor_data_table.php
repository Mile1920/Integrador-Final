<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agrega de forma incremental las columnas del sensor MPU-6050 y SW-1801P
     * a `sensor_data`, conservando íntegros todos los registros históricos previos.
     */
    public function up(): void
    {
        Schema::table('sensor_data', function (Blueprint $table) {
            if (!Schema::hasColumn('sensor_data', 'mpu6050_disponible')) {
                $table->boolean('mpu6050_disponible')->nullable()->after('payload');
            }
            if (!Schema::hasColumn('sensor_data', 'aceleracion_x_g')) {
                $table->decimal('aceleracion_x_g', 10, 4)->nullable()->after('mpu6050_disponible');
            }
            if (!Schema::hasColumn('sensor_data', 'aceleracion_y_g')) {
                $table->decimal('aceleracion_y_g', 10, 4)->nullable()->after('aceleracion_x_g');
            }
            if (!Schema::hasColumn('sensor_data', 'aceleracion_z_g')) {
                $table->decimal('aceleracion_z_g', 10, 4)->nullable()->after('aceleracion_y_g');
            }
            if (!Schema::hasColumn('sensor_data', 'giroscopio_x_dps')) {
                $table->decimal('giroscopio_x_dps', 10, 4)->nullable()->after('aceleracion_z_g');
            }
            if (!Schema::hasColumn('sensor_data', 'giroscopio_y_dps')) {
                $table->decimal('giroscopio_y_dps', 10, 4)->nullable()->after('giroscopio_x_dps');
            }
            if (!Schema::hasColumn('sensor_data', 'giroscopio_z_dps')) {
                $table->decimal('giroscopio_z_dps', 10, 4)->nullable()->after('giroscopio_y_dps');
            }
            if (!Schema::hasColumn('sensor_data', 'vibracion_detectada')) {
                $table->boolean('vibracion_detectada')->nullable()->after('giroscopio_z_dps');
            }
            if (!Schema::hasColumn('sensor_data', 'alerta_gases')) {
                $table->boolean('alerta_gases')->nullable()->after('vibracion_detectada');
            }
            if (!Schema::hasColumn('sensor_data', 'alerta_general')) {
                $table->boolean('alerta_general')->nullable()->after('alerta_gases');
            }
            if (!Schema::hasColumn('sensor_data', 'estado_dispositivo')) {
                $table->string('estado_dispositivo', 50)->nullable()->after('alerta_general');
            }

            $table->index(['device_id', 'recibido_en'], 'idx_sensor_data_device_fecha');
        });
    }

    public function down(): void
    {
        Schema::table('sensor_data', function (Blueprint $table) {
            $table->dropIndex('idx_sensor_data_device_fecha');
            foreach ([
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
            ] as $col) {
                if (Schema::hasColumn('sensor_data', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
