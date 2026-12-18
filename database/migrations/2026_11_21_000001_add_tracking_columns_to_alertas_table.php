<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alertas', function (Blueprint $table) {
            if (!Schema::hasColumn('alertas', 'estado')) {
                $table->string('estado', 20)->default('activa')->after('leida');
            }
            if (!Schema::hasColumn('alertas', 'sensor_nombre')) {
                $table->string('sensor_nombre', 100)->nullable()->after('origen');
            }
            if (!Schema::hasColumn('alertas', 'valor_registrado')) {
                $table->decimal('valor_registrado', 10, 2)->nullable()->after('sensor_nombre');
            }
            if (!Schema::hasColumn('alertas', 'umbral_aplicado')) {
                $table->decimal('umbral_aplicado', 10, 2)->nullable()->after('valor_registrado');
            }
            if (!Schema::hasColumn('alertas', 'ultima_medicion_en')) {
                $table->timestamp('ultima_medicion_en')->nullable()->after('fecha_alerta');
            }
            if (!Schema::hasColumn('alertas', 'resuelta_en')) {
                $table->timestamp('resuelta_en')->nullable()->after('ultima_medicion_en');
            }
            if (!Schema::hasColumn('alertas', 'observaciones')) {
                $table->text('observaciones')->nullable()->after('resuelta_en');
            }

            $table->index(['origen', 'sensor_nombre', 'estado'], 'idx_alertas_origen_sensor_estado');
        });
    }

    public function down(): void
    {
        Schema::table('alertas', function (Blueprint $table) {
            $table->dropIndex('idx_alertas_origen_sensor_estado');
            foreach (['estado', 'sensor_nombre', 'valor_registrado', 'umbral_aplicado', 'ultima_medicion_en', 'resuelta_en', 'observaciones'] as $col) {
                if (Schema::hasColumn('alertas', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
