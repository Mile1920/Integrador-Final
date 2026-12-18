<?php

namespace App\Services;

use App\Models\Alerta;
use App\Models\Area;
use App\Models\Auditoria;
use App\Models\Sensor;
use App\Models\SensorData;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Esp32TelemetryService
{
    public const CONFIG_DEVICE_ID = 'esp32_config';

    public function getServerIp(): string
    {
        $cached = Cache::get('esp32_server_ip');
        if (is_string($cached) && filter_var($cached, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return $cached;
        }

        try {
            $row = SensorData::where('device_id', self::CONFIG_DEVICE_ID)
                ->orderByDesc('id')
                ->first();
            $dbIp = is_array($row?->payload) ? ($row->payload['ip'] ?? null) : null;
            if (is_string($dbIp) && filter_var($dbIp, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                Cache::forever('esp32_server_ip', $dbIp);
                return $dbIp;
            }
        } catch (\Throwable) {
            // Fallback seguro a config/env si la BD no está disponible aún
        }

        return (string) config('esp32.ip', '127.0.0.1');
    }

    public function setServerIp(string $ip): array
    {
        $mac = (string) config('esp32.mac', '00:4B:12:35:3E:00');
        $now = now();

        // 1. Guardar/actualizar registro único en PostgreSQL (sin duplicados)
        $existing = SensorData::where('device_id', self::CONFIG_DEVICE_ID)->orderByDesc('id')->first();
        if ($existing) {
            $existing->update([
                'tipo' => 'config',
                'payload' => [
                    'ip' => $ip,
                    'mac' => $mac,
                    'updated_at' => $now->toIso8601String(),
                ],
                'recibido_en' => $now,
            ]);
            // Limpiar posibles duplicados antiguos si existieran
            SensorData::where('device_id', self::CONFIG_DEVICE_ID)
                ->where('id', '!=', $existing->id)
                ->delete();
        } else {
            SensorData::create([
                'device_id' => self::CONFIG_DEVICE_ID,
                'tipo' => 'config',
                'payload' => [
                    'ip' => $ip,
                    'mac' => $mac,
                    'updated_at' => $now->toIso8601String(),
                ],
                'recibido_en' => $now,
            ]);
        }

        // 2. Actualizar caché en memoria inmediatamente
        Cache::forever('esp32_server_ip', $ip);

        // 3. Sincronizar .env manteniendo la MAC sin cambios (omitido en pruebas unitarias)
        if (!app()->runningUnitTests()) {
            $envPath = base_path('.env');
            if (is_file($envPath)) {
                $envContent = file_get_contents($envPath);
                if ($envContent !== false) {
                    $envContent = preg_match('/^ESP32_IP=.*/m', $envContent)
                        ? preg_replace('/^ESP32_IP=.*/m', 'ESP32_IP=' . $ip, $envContent)
                        : ($envContent . "\nESP32_IP={$ip}");
                    file_put_contents($envPath, $envContent, LOCK_EX);
                }
            }
        }

        if (app()->configurationIsCached()) {
            \Illuminate\Support\Facades\Artisan::call('config:clear');
        }

        return ['ip' => $ip, 'mac' => $mac];
    }

    /**
     * Punto de entrada principal para procesar cualquier trama enviada por los ESP32.
     * Enruta hacia el flujo de gases tóxicos o de signos vitales según el campo `tipo`.
     */
    public function ingest(array $payload, ?string $sourceIp = null): array
    {
        if (($payload['tipo'] ?? '') === 'signos_vitales') {
            return $this->ingestVitalSigns($payload, $sourceIp);
        }

        return $this->ingestGases($payload, $sourceIp);
    }

    /**
     * Procesa e ingesta una trama del ESP32 N.º 1 (MQ-7 y MQ-135) dentro de una transacción.
     */
    private function ingestGases(array $payload, ?string $sourceIp = null): array
    {
        $deviceId = $payload['device_id'];
        $tipo = $payload['tipo'];
        $mediciones = $payload['mediciones'];
        $mq7 = (int) $mediciones['mq7_co'];
        $mq135 = (int) $mediciones['mq135_aire'];
        $esp32AlertFlag = (bool) $mediciones['alerta'];
        $alertaGasesFlag = array_key_exists('alerta_gases', $mediciones) && $mediciones['alerta_gases'] !== null
            ? (bool) $mediciones['alerta_gases']
            : null;
        $vibracionDetectada = array_key_exists('vibracion_detectada', $mediciones) && $mediciones['vibracion_detectada'] !== null
            ? (bool) $mediciones['vibracion_detectada']
            : false;
        $mpuDisponible = array_key_exists('mpu6050_disponible', $mediciones) && $mediciones['mpu6050_disponible'] !== null
            ? (bool) $mediciones['mpu6050_disponible']
            : null;
        $estadoDispositivo = isset($mediciones['estado']) ? (string) $mediciones['estado'] : null;

        // Si MPU-6050 reporta no disponible, conservar ejes en null para no almacenar valores ficticios
        $mpuActivo = ($mpuDisponible === true);
        $ax = $mpuActivo && isset($mediciones['aceleracion_x_g']) ? round((float) $mediciones['aceleracion_x_g'], 4) : null;
        $ay = $mpuActivo && isset($mediciones['aceleracion_y_g']) ? round((float) $mediciones['aceleracion_y_g'], 4) : null;
        $az = $mpuActivo && isset($mediciones['aceleracion_z_g']) ? round((float) $mediciones['aceleracion_z_g'], 4) : null;
        $gx = $mpuActivo && isset($mediciones['giroscopio_x_dps']) ? round((float) $mediciones['giroscopio_x_dps'], 4) : null;
        $gy = $mpuActivo && isset($mediciones['giroscopio_y_dps']) ? round((float) $mediciones['giroscopio_y_dps'], 4) : null;
        $gz = $mpuActivo && isset($mediciones['giroscopio_z_dps']) ? round((float) $mediciones['giroscopio_z_dps'], 4) : null;

        $now = now();
        $thresholds = config('esp32.thresholds');

        return DB::transaction(function () use (
            $deviceId,
            $tipo,
            $mediciones,
            $mq7,
            $mq135,
            $esp32AlertFlag,
            $alertaGasesFlag,
            $vibracionDetectada,
            $mpuDisponible,
            $estadoDispositivo,
            $ax,
            $ay,
            $az,
            $gx,
            $gy,
            $gz,
            $sourceIp,
            $now,
            $thresholds
        ) {
            // 1. Guardar trama cruda y columnas estructuradas en sensor_data
            $sensorData = SensorData::create([
                'device_id' => $deviceId,
                'tipo' => $tipo,
                'payload' => $mediciones,
                'recibido_en' => $now,
                'mpu6050_disponible' => $mpuDisponible,
                'aceleracion_x_g' => $ax,
                'aceleracion_y_g' => $ay,
                'aceleracion_z_g' => $az,
                'giroscopio_x_dps' => $gx,
                'giroscopio_y_dps' => $gy,
                'giroscopio_z_dps' => $gz,
                'vibracion_detectada' => array_key_exists('vibracion_detectada', $mediciones) ? $vibracionDetectada : null,
                'alerta_gases' => $alertaGasesFlag,
                'alerta_general' => $esp32AlertFlag,
                'estado_dispositivo' => $estadoDispositivo,
            ]);

            // Limpiar marca de desconexión manual al recibir nueva telemetría real
            Cache::forget("esp32_manual_disconnect_{$deviceId}");
            Cache::forget('esp32_disconnected_at');

            // 2. Asegurar/actualizar dispositivo principal y sensores individuales (MQ-7 y MQ-135)
            $deviceSensor = Sensor::firstOrCreate(
                ['device_id' => $deviceId],
                [
                    'nombre' => 'ESP32 Gases Tóxicos (' . $deviceId . ')',
                    'activo' => true,
                    'estado' => 'activo',
                ]
            );

            $areaNombre = 'Mina Subterránea';
            if ($deviceSensor->area_id) {
                $area = Area::find($deviceSensor->area_id);
                if ($area) {
                    $areaNombre = trim(($area->nivel ? "Nivel {$area->nivel} - " : '') . $area->nombre);
                }
            }

            $mq7Sensor = $this->upsertChildSensor($deviceId . '_mq7', 'MQ-7 Monóxido de Carbono (' . $deviceId . ')', $deviceSensor->area_id);
            $mq135Sensor = $this->upsertChildSensor($deviceId . '_mq135', 'MQ-135 Calidad de Aire (' . $deviceId . ')', $deviceSensor->area_id);

            // 3. Registrar mediciones diferenciadas en lectura_sensor (unidad ADC, sin simular ppm)
            $tipoGasId = DB::table('tipo_sensor')->where('Nombre_Tipo', 'like', '%Gas%')->value('Id_Tipo_Sensor');
            $this->updateSensorTypeIfEmpty($deviceSensor, $tipoGasId);
            $this->updateSensorTypeIfEmpty($mq7Sensor, $tipoGasId);
            $this->updateSensorTypeIfEmpty($mq135Sensor, $tipoGasId);

            DB::table('lectura_sensor')->insert([
                [
                    'Valor' => $mq7,
                    'Unidad' => 'ADC',
                    'Fecha_Hora' => $now,
                    'Id_Sensor' => $mq7Sensor->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'Valor' => $mq135,
                    'Unidad' => 'ADC',
                    'Fecha_Hora' => $now,
                    'Id_Sensor' => $mq135Sensor->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);

            // 4. Resolver alerta de desconexión previa si existía (recuperación)
            $this->resolveDisconnectionAlertIfActive($deviceId, $areaNombre, $sourceIp, $now);

            // 5. Evaluar umbrales independientes en backend (no confiar ciegamente en booleano del ESP32)
            $mq7Eval = $this->evaluateGasThreshold('MQ-7 (CO)', $mq7, $thresholds['mq7_co']);
            $mq135Eval = $this->evaluateGasThreshold('MQ-135 (Aire)', $mq135, $thresholds['mq135_aire']);

            $mq7AlertResult = $this->syncGasAlert($deviceId, 'MQ-7 (CO)', $mq7Eval, $areaNombre, $sourceIp, $now, $esp32AlertFlag);
            $mq135AlertResult = $this->syncGasAlert($deviceId, 'MQ-135 (Aire)', $mq135Eval, $areaNombre, $sourceIp, $now, $esp32AlertFlag);
            $vibrationAlertResult = $this->syncVibrationAlert($deviceId, $vibracionDetectada, $ax, $ay, $az, $areaNombre, $sourceIp, $now);

            $hasGasAlert = ($mq7Eval['severity'] !== 'normal' || $mq135Eval['severity'] !== 'normal' || ($alertaGasesFlag === true));
            $hardwareOnlyGasAlert = ($esp32AlertFlag || ($alertaGasesFlag === true))
                && $mq7Eval['severity'] === 'normal'
                && $mq135Eval['severity'] === 'normal'
                && !$vibracionDetectada;
            $deviceAlertResult = $this->syncDeviceFlagAlert(
                $deviceId,
                $mq7,
                $mq135,
                $hardwareOnlyGasAlert,
                $areaNombre,
                $sourceIp,
                $now
            );

            // Actualizar estado operativo de los sensores
            $mq7Sensor->update(['estado' => $mq7Eval['severity'] === 'normal' ? 'activo' : 'alerta']);
            $mq135Sensor->update(['estado' => $mq135Eval['severity'] === 'normal' ? 'activo' : 'alerta']);
            $overallAlert = ($hasGasAlert || $vibracionDetectada || $esp32AlertFlag);
            $deviceSensor->update(['estado' => $overallAlert ? 'alerta' : 'activo', 'activo' => true]);

            $tipoAlerta = ($hasGasAlert && $vibracionDetectada)
                ? 'alerta_combinada'
                : ($hasGasAlert ? 'alerta_gases' : ($vibracionDetectada ? 'alerta_vibracion' : ($esp32AlertFlag ? 'alerta_gases' : 'normal')));

            Log::info("[ESP32] Telemetría {$deviceId}: MQ-7={$mq7} ADC ({$mq7Eval['label']}), MQ-135={$mq135} ADC ({$mq135Eval['label']}), vibracion=" . ($vibracionDetectada ? 'true' : 'false') . ", tipo_alerta={$tipoAlerta}");

            $estadoGeneral = 'normal';
            if ($mq7Eval['severity'] === 'critico' || $mq135Eval['severity'] === 'critico' || ($hasGasAlert && $vibracionDetectada)) {
                $estadoGeneral = 'peligro';
            } elseif ($overallAlert) {
                $estadoGeneral = 'advertencia';
            }

            return [
                'sensor_data_id' => $sensorData->id,
                'device_id' => $deviceId,
                'area' => $areaNombre,
                'estado_general' => $estadoGeneral,
                'tipo_alerta' => $tipoAlerta,
                'sensores' => [
                    'mq7_co' => $mq7Eval + ['alert_action' => $mq7AlertResult],
                    'mq135_aire' => $mq135Eval + ['alert_action' => $mq135AlertResult],
                    'sw1801p_vibracion' => ['vibracion_detectada' => $vibracionDetectada, 'alert_action' => $vibrationAlertResult],
                    'mpu6050' => [
                        'disponible' => $mpuDisponible,
                        'aceleracion_g' => ['x' => $ax, 'y' => $ay, 'z' => $az],
                        'giroscopio_dps' => ['x' => $gx, 'y' => $gy, 'z' => $gz],
                    ],
                    'dispositivo' => ['alerta' => $esp32AlertFlag, 'alert_action' => $deviceAlertResult],
                ],
                'recibido' => $now->toIso8601String(),
            ];
        });
    }

    /**
     * Procesa e ingesta una trama del ESP32 N.º 2 (signos vitales con MAX30102 y OLED).
     * Cuando `senal_valida` es false o el estado no es `activo`, registra el estado en
     * `sensor_data` sin guardar valores nulos o anteriores en `lectura_sensor`.
     */
    private function ingestVitalSigns(array $payload, ?string $sourceIp = null): array
    {
        $deviceId = $payload['device_id'];
        $tipo = $payload['tipo'];
        $mediciones = $payload['mediciones'];
        $senalValida = (bool) ($mediciones['senal_valida'] ?? false);
        $estadoSenal = (string) ($mediciones['estado'] ?? ($senalValida ? 'activo' : 'sin_senal'));
        $lecturaActiva = $senalValida && $estadoSenal === 'activo'
            && isset($mediciones['bpm'], $mediciones['spo2'])
            && $mediciones['bpm'] !== null
            && $mediciones['spo2'] !== null;

        $bpm = $lecturaActiva ? round((float) $mediciones['bpm'], 1) : null;
        $spo2 = $lecturaActiva ? round((float) $mediciones['spo2'], 1) : null;
        $now = now();

        $vitalThresholds = config('esp32.thresholds.signos_vitales', [
            'bpm_min' => 50,
            'bpm_max' => 120,
            'spo2_min' => 90,
        ]);

        return DB::transaction(function () use (
            $deviceId,
            $tipo,
            $senalValida,
            $estadoSenal,
            $lecturaActiva,
            $bpm,
            $spo2,
            $sourceIp,
            $now,
            $vitalThresholds
        ) {
            // 1. Guardar trama cruda en sensor_data manteniendo el estado real de la señal
            $sensorData = SensorData::create([
                'device_id' => $deviceId,
                'tipo' => $tipo,
                'payload' => [
                    'bpm' => $bpm,
                    'spo2' => $spo2,
                    'senal_valida' => $lecturaActiva,
                    'estado' => $estadoSenal,
                ],
                'recibido_en' => $now,
            ]);

            Cache::forget("esp32_manual_disconnect_{$deviceId}");

            // 2. Registrar o actualizar el nodo principal y sus sensores diferenciados (BPM y SpO2)
            $deviceSensor = Sensor::firstOrCreate(
                ['device_id' => $deviceId],
                [
                    'nombre' => 'ESP32 Signos Vitales (' . $deviceId . ')',
                    'activo' => true,
                    'estado' => $lecturaActiva ? 'activo' : $estadoSenal,
                ]
            );

            $areaNombre = 'Mina Subterránea';
            if ($deviceSensor->area_id) {
                $area = Area::find($deviceSensor->area_id);
                if ($area) {
                    $areaNombre = trim(($area->nivel ? "Nivel {$area->nivel} - " : '') . $area->nombre);
                }
            }

            $bpmSensor = $this->upsertChildSensor($deviceId . '_bpm', 'MAX30102 Ritmo Cardíaco (' . $deviceId . ')', $deviceSensor->area_id);
            $spo2Sensor = $this->upsertChildSensor($deviceId . '_spo2', 'MAX30102 Saturación SpO2 (' . $deviceId . ')', $deviceSensor->area_id);

            $tipoVitalId = DB::table('tipo_sensor')->where('Nombre_Tipo', 'like', '%Vital%')->value('Id_Tipo_Sensor');
            $this->updateSensorTypeIfEmpty($deviceSensor, $tipoVitalId);
            $this->updateSensorTypeIfEmpty($bpmSensor, $tipoVitalId);
            $this->updateSensorTypeIfEmpty($spo2Sensor, $tipoVitalId);

            // 3. Registrar mediciones numéricas solo cuando la señal del MAX30102 es válida
            if ($lecturaActiva) {
                DB::table('lectura_sensor')->insert([
                    [
                        'Valor' => $bpm,
                        'Unidad' => 'bpm',
                        'Fecha_Hora' => $now,
                        'Id_Sensor' => $bpmSensor->id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                    [
                        'Valor' => $spo2,
                        'Unidad' => '%',
                        'Fecha_Hora' => $now,
                        'Id_Sensor' => $spo2Sensor->id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                ]);
            }

            // 4. Resolver alerta de desconexión técnica si existía
            $this->resolveDisconnectionAlertIfActive($deviceId, $areaNombre, $sourceIp, $now);

            // 5. Evaluar alertas fisiológicas únicamente con señal válida; si no hay señal, resolver alertas previas
            $alertAction = $this->syncVitalAlert(
                $deviceId,
                $bpm,
                $spo2,
                $lecturaActiva,
                $vitalThresholds,
                $areaNombre,
                $sourceIp,
                $now
            );

            $isAbnormal = $lecturaActiva && (
                $bpm < $vitalThresholds['bpm_min']
                || $bpm > $vitalThresholds['bpm_max']
                || $spo2 < $vitalThresholds['spo2_min']
            );

            $sensorEstado = !$lecturaActiva ? $estadoSenal : ($isAbnormal ? 'alerta' : 'activo');
            $bpmSensor->update(['estado' => $sensorEstado]);
            $spo2Sensor->update(['estado' => $sensorEstado]);
            $deviceSensor->update(['estado' => $sensorEstado, 'activo' => true]);

            Log::info("[ESP32-SIGNOS] {$deviceId}: estado={$estadoSenal}, senal_valida=" . ($lecturaActiva ? 'true' : 'false') . ', bpm=' . ($bpm ?? 'null') . ', spo2=' . ($spo2 ?? 'null'));

            return [
                'sensor_data_id' => $sensorData->id,
                'device_id' => $deviceId,
                'area' => $areaNombre,
                'estado_general' => !$lecturaActiva ? $estadoSenal : ($isAbnormal ? 'advertencia' : 'normal'),
                'sensores' => [
                    'bpm' => ['value' => $bpm, 'unit' => 'bpm', 'valid' => $lecturaActiva],
                    'spo2' => ['value' => $spo2, 'unit' => '%', 'valid' => $lecturaActiva],
                    'estado_senal' => $estadoSenal,
                    'alert_action' => $alertAction,
                ],
                'recibido' => $now->toIso8601String(),
            ];
        });
    }

    /**
     * Evalúa los umbrales de BPM y SpO2 para generar, actualizar o resolver alertas
     * sin duplicar registros mientras la condición persista.
     */
    private function syncVitalAlert(
        string $deviceId,
        ?float $bpm,
        ?float $spo2,
        bool $lecturaActiva,
        array $thresholds,
        string $areaNombre,
        ?string $sourceIp,
        $now
    ): string {
        $sensorLabel = 'MAX30102 Signos Vitales';
        $activeAlert = Alerta::activas()
            ->where('origen', $deviceId)
            ->where('sensor_nombre', $sensorLabel)
            ->where('tipo', 'signos_vitales')
            ->orderByDesc('id')
            ->first();

        $noSignalLabel = 'MAX30102 Sin Pulso / Señal';
        $activeNoSignalAlert = Alerta::activas()
            ->where('origen', $deviceId)
            ->where('sensor_nombre', $noSignalLabel)
            ->where('tipo', 'signos_vitales')
            ->orderByDesc('id')
            ->first();

        if (!$lecturaActiva) {
            if ($activeAlert) {
                $obs = trim(($activeAlert->observaciones ?? '') . "\n[{$now->format('d/m/Y H:i:s')}] Señal del sensor ausente o insuficiente; alerta fisiológica cerrada por pérdida de pulso.");
                $activeAlert->update([
                    'estado' => 'resuelta',
                    'resuelta_en' => $now,
                    'ultima_medicion_en' => $now,
                    'observaciones' => $obs,
                ]);
            }

            $noSignalMsg = "Sin detección de pulso/señal en MAX30102 ({$deviceId} · {$areaNombre}). Verificar colocación del sensor o estado del trabajador.";
            if ($activeNoSignalAlert) {
                $activeNoSignalAlert->update([
                    'mensaje' => $noSignalMsg,
                    'area' => $areaNombre,
                    'ultima_medicion_en' => $now,
                ]);
                return 'sin_pulso_actualizada';
            }

            $createdNoSignal = Alerta::create([
                'tipo' => 'signos_vitales',
                'nivel' => 'alto',
                'mensaje' => $noSignalMsg,
                'origen' => $deviceId,
                'sensor_nombre' => $noSignalLabel,
                'valor_registrado' => 0,
                'umbral_aplicado' => $thresholds['bpm_min'],
                'area' => $areaNombre,
                'leida' => false,
                'estado' => 'activa',
                'fecha_alerta' => $now,
                'ultima_medicion_en' => $now,
                'observaciones' => "[{$now->format('d/m/Y H:i:s')}] Pérdida de pulso o señal en MAX30102.",
            ]);

            Auditoria::create([
                'Id_Usuario' => null,
                'Accion' => 'alerta_signos_sin_pulso',
                'Tabla_Afectada' => 'alertas',
                'Id_Registro' => $createdNoSignal->id,
                'Detalle' => $noSignalMsg,
                'IP_Origen' => $sourceIp,
                'Fecha' => $now,
            ]);

            return 'sin_pulso_creada';
        }

        if ($activeNoSignalAlert) {
            $obs = trim(($activeNoSignalAlert->observaciones ?? '') . "\n[{$now->format('d/m/Y H:i:s')}] Pulso recuperado (BPM: {$bpm}, SpO2: {$spo2}%).");
            $activeNoSignalAlert->update([
                'estado' => 'resuelta',
                'resuelta_en' => $now,
                'ultima_medicion_en' => $now,
                'valor_registrado' => $bpm,
                'observaciones' => $obs,
            ]);
        }

        $reasons = [];
        $severity = 'normal';
        if ($bpm < $thresholds['bpm_min'] || $bpm > $thresholds['bpm_max']) {
            $reasons[] = "BPM={$bpm}";
            $severity = ($bpm < 40 || $bpm > 150) ? 'critico' : 'alto';
        }
        if ($spo2 < $thresholds['spo2_min']) {
            $reasons[] = "SpO2={$spo2}%";
            $severity = $spo2 < 85 ? 'critico' : ($severity === 'critico' ? 'critico' : 'alto');
        }

        if ($severity === 'normal') {
            if ($activeAlert) {
                $obs = trim(($activeAlert->observaciones ?? '') . "\n[{$now->format('d/m/Y H:i:s')}] Signos vitales normalizados (BPM: {$bpm}, SpO2: {$spo2}%).");
                $activeAlert->update([
                    'estado' => 'resuelta',
                    'resuelta_en' => $now,
                    'ultima_medicion_en' => $now,
                    'valor_registrado' => $bpm,
                    'observaciones' => $obs,
                ]);
                return 'resuelta';
            }
            return 'normal';
        }

        $msg = "Signos vitales fuera de rango ({$deviceId}): BPM={$bpm} bpm | SpO2={$spo2}% (" . implode(', ', $reasons) . ')';
        if ($activeAlert) {
            $escalated = ($activeAlert->nivel !== 'critico' && $severity === 'critico');
            $activeAlert->update([
                'nivel' => $severity,
                'mensaje' => $msg,
                'valor_registrado' => $bpm,
                'area' => $areaNombre,
                'ultima_medicion_en' => $now,
                'leida' => $escalated ? false : $activeAlert->leida,
            ]);
            return $escalated ? 'escalada' : 'actualizada';
        }

        $created = Alerta::create([
            'tipo' => 'signos_vitales',
            'nivel' => $severity,
            'mensaje' => $msg,
            'origen' => $deviceId,
            'sensor_nombre' => $sensorLabel,
            'valor_registrado' => $bpm,
            'umbral_aplicado' => $thresholds['bpm_max'],
            'area' => $areaNombre,
            'leida' => false,
            'estado' => 'activa',
            'fecha_alerta' => $now,
            'ultima_medicion_en' => $now,
            'observaciones' => "[{$now->format('d/m/Y H:i:s')}] Alerta de signos vitales iniciada.",
        ]);

        Auditoria::create([
            'Id_Usuario' => null,
            'Accion' => 'alerta_signos_vitales',
            'Tabla_Afectada' => 'alertas',
            'Id_Registro' => $created->id,
            'Detalle' => $msg,
            'IP_Origen' => $sourceIp,
            'Fecha' => $now,
        ]);

        return 'creada';
    }

    /**
     * Crea, actualiza o resuelve la alerta de vibración del sensor SW-1801P sin duplicar alertas activas.
     */
    private function syncVibrationAlert(
        string $deviceId,
        bool $vibracionDetectada,
        ?float $ax,
        ?float $ay,
        ?float $az,
        string $areaNombre,
        ?string $sourceIp,
        \Carbon\CarbonInterface $now
    ): string {
        $sensorLabel = 'SW-1801P Vibración';
        $activeAlert = Alerta::where('origen', $deviceId)
            ->where('sensor_nombre', $sensorLabel)
            ->where('estado', 'activa')
            ->orderByDesc('fecha_alerta')
            ->first();

        if (!$vibracionDetectada) {
            if ($activeAlert) {
                $obs = trim(($activeAlert->observaciones ?? '') . "\n[{$now->format('d/m/Y H:i:s')}] Vibración SW-1801P normalizada.");
                $activeAlert->update([
                    'estado' => 'resuelta',
                    'resuelta_en' => $now,
                    'ultima_medicion_en' => $now,
                    'valor_registrado' => 0,
                    'observaciones' => $obs,
                ]);
                return 'resuelta';
            }
            return 'normal';
        }

        $accelInfo = ($ax !== null && $ay !== null && $az !== null)
            ? sprintf(' | Aceleración (g): X=%.4f, Y=%.4f, Z=%.4f', $ax, $ay, $az)
            : '';
        $msg = "Vibración detectada por SW-1801P en {$deviceId} ({$areaNombre}){$accelInfo}. Requiere verificación operativa.";

        if ($activeAlert) {
            $activeAlert->update([
                'mensaje' => $msg,
                'valor_registrado' => 1,
                'area' => $areaNombre,
                'ultima_medicion_en' => $now,
            ]);
            return 'actualizada';
        }

        $created = Alerta::create([
            'tipo' => 'movimiento_tierra',
            'nivel' => 'alto',
            'mensaje' => $msg,
            'origen' => $deviceId,
            'sensor_nombre' => $sensorLabel,
            'valor_registrado' => 1,
            'umbral_aplicado' => 1,
            'area' => $areaNombre,
            'leida' => false,
            'estado' => 'activa',
            'fecha_alerta' => $now,
            'ultima_medicion_en' => $now,
            'observaciones' => "[{$now->format('d/m/Y H:i:s')}] Alerta de vibración SW-1801P iniciada.",
        ]);

        Auditoria::create([
            'Id_Usuario' => null,
            'Accion' => 'alerta_vibracion_sw1801p',
            'Tabla_Afectada' => 'alertas',
            'Id_Registro' => $created->id,
            'Detalle' => $msg,
            'IP_Origen' => $sourceIp,
            'Fecha' => $now,
        ]);

        return 'creada';
    }

    /**
     * Evalúa el estado de conexión y la validez de la señal del ESP32 N.º 2 (MAX30102).
     * Nunca mantiene valores anteriores de BPM o SpO2 cuando no hay señal actual válida.
     */
    public function evaluateVitalConnectionState(string $deviceId = 'esp32_signos_01', bool $manageDisconnectionAlert = true): array
    {
        $connectedSec = max(5, (int) config('esp32.connected_seconds', 30));
        $recentSec = max($connectedSec + 10, (int) config('esp32.recent_seconds', 120));

        $ultimoDato = $this->latestTelemetryQuery($deviceId)->first();
        $ultimaConexion = $ultimoDato?->recibido_en ?? $ultimoDato?->created_at;
        $segundosSinDatos = $ultimaConexion ? (int) now()->diffInSeconds($ultimaConexion, true) : null;

        $manualDisconnect = Cache::get("esp32_manual_disconnect_{$deviceId}");
        $isManualDisconnected = $manualDisconnect && (!$ultimaConexion || $manualDisconnect->gt($ultimaConexion));

        $connectionState = 'desconectado';
        $connected = false;
        if (!$isManualDisconnected && $ultimaConexion !== null) {
            if ($segundosSinDatos <= $connectedSec) {
                $connectionState = 'conectado';
                $connected = true;
            } elseif ($segundosSinDatos <= $recentSec) {
                $connectionState = 'sin_comunicacion_reciente';
            }
        }

        if ($manageDisconnectionAlert && !$isManualDisconnected && $ultimaConexion !== null && $segundosSinDatos > $recentSec) {
            $this->ensureDisconnectionAlert($deviceId, $ultimaConexion, $segundosSinDatos);
        }

        $payload = is_array($ultimoDato?->payload) ? $ultimoDato->payload : [];
        $senalValida = $connected && (bool) ($payload['senal_valida'] ?? false) && (($payload['estado'] ?? '') === 'activo');
        $estadoSenal = $connected ? (string) ($payload['estado'] ?? 'sin_senal') : 'desconectado';

        return [
            'device_id' => $deviceId,
            'connected' => $connected,
            'connection_state' => $connectionState,
            'ultima_conexion' => $ultimaConexion?->toIso8601String(),
            'ultima_conexion_humana' => $ultimaConexion?->diffForHumans(),
            'segundos_sin_datos' => $segundosSinDatos,
            'senal_valida' => $senalValida,
            'estado_senal' => $estadoSenal,
            'bpm' => $senalValida && isset($payload['bpm']) ? (float) $payload['bpm'] : null,
            'spo2' => $senalValida && isset($payload['spo2']) ? (float) $payload['spo2'] : null,
        ];
    }

    public function evaluateConnectionState(string $deviceId, bool $manageDisconnectionAlert = true): array
    {
        $connectedSec = max(5, (int) config('esp32.connected_seconds', 30));
        $recentSec = max($connectedSec + 10, (int) config('esp32.recent_seconds', 120));

        $ultimoDato = $this->latestTelemetryQuery($deviceId)->first();
        $ultimaConexion = $ultimoDato?->recibido_en ?? $ultimoDato?->created_at;
        $segundosSinDatos = $ultimaConexion ? (int) now()->diffInSeconds($ultimaConexion, true) : null;

        $manualDisconnect = Cache::get("esp32_manual_disconnect_{$deviceId}") ?? Cache::get('esp32_disconnected_at');
        $isManualDisconnected = $manualDisconnect && (!$ultimaConexion || $manualDisconnect->gt($ultimaConexion));

        $connectionState = 'desconectado';
        $connected = false;
        $wifiState = 'sin_enlace';
        $httpState = 'sin_respuesta';
        $operativeState = 'desconectado';

        if ($isManualDisconnected) {
            $connectionState = 'desconectado';
            $wifiState = 'desconectado_manual';
            $httpState = 'pausado';
            $operativeState = 'inactivo';
        } elseif ($ultimaConexion !== null) {
            if ($segundosSinDatos <= $connectedSec) {
                $connectionState = 'conectado';
                $connected = true;
                $wifiState = 'en_linea';
                $httpState = 'activo_200';
                $operativeState = 'operativo';
            } elseif ($segundosSinDatos <= $recentSec) {
                $connectionState = 'sin_comunicacion_reciente';
                $connected = false;
                $wifiState = 'inestable';
                $httpState = 'demora';
                $operativeState = 'espera';
            } else {
                $connectionState = 'desconectado';
                $connected = false;
                $wifiState = 'perdido';
                $httpState = 'timeout';
                $operativeState = 'sin_comunicacion';
            }
        }

        if ($manageDisconnectionAlert && !$isManualDisconnected && $ultimaConexion !== null && $segundosSinDatos > $recentSec) {
            $this->ensureDisconnectionAlert($deviceId, $ultimaConexion, $segundosSinDatos);
        }

        $thresholds = config('esp32.thresholds');
        $payload = is_array($ultimoDato?->payload) ? $ultimoDato->payload : [];
        $mq7Val = isset($payload['mq7_co']) ? (int) $payload['mq7_co'] : null;
        $mq135Val = isset($payload['mq135_aire']) ? (int) $payload['mq135_aire'] : null;

        $mq7State = $connectionState === 'desconectado' || $mq7Val === null
            ? ['label' => 'Sin comunicación', 'severity' => 'sin_comunicacion', 'value' => $mq7Val]
            : $this->evaluateGasThreshold('MQ-7 (CO)', $mq7Val, $thresholds['mq7_co']);

        $mq135State = $connectionState === 'desconectado' || $mq135Val === null
            ? ['label' => 'Sin comunicación', 'severity' => 'sin_comunicacion', 'value' => $mq135Val]
            : $this->evaluateGasThreshold('MQ-135 (Aire)', $mq135Val, $thresholds['mq135_aire']);

        if ($connected && ($mq7State['severity'] !== 'normal' || $mq135State['severity'] !== 'normal')) {
            $operativeState = 'en_alerta';
        }

        $mpuDisponible = $ultimoDato?->mpu6050_disponible ?? (array_key_exists('mpu6050_disponible', $payload) ? (bool) $payload['mpu6050_disponible'] : null);
        $vibracionDetectada = (bool) ($ultimoDato?->vibracion_detectada ?? ($payload['vibracion_detectada'] ?? false));
        $alertaGases = (bool) ($ultimoDato?->alerta_gases ?? ($payload['alerta_gases'] ?? ($mq7State['severity'] !== 'normal' || $mq135State['severity'] !== 'normal')));
        $alertaGeneral = (bool) ($ultimoDato?->alerta_general ?? ($payload['alerta'] ?? ($alertaGases || $vibracionDetectada)));

        if ($connected && ($vibracionDetectada || $alertaGeneral)) {
            $operativeState = 'en_alerta';
        }

        $tipoAlerta = 'normal';
        if ($connectionState !== 'desconectado') {
            if ($alertaGases && $vibracionDetectada) {
                $tipoAlerta = 'alerta_combinada';
            } elseif ($alertaGases) {
                $tipoAlerta = 'alerta_gases';
            } elseif ($vibracionDetectada) {
                $tipoAlerta = 'alerta_vibracion';
            } elseif ($alertaGeneral) {
                $tipoAlerta = 'alerta_gases';
            }
        }

        return [
            'device_id' => $deviceId,
            'connected' => $connected,
            'connection_state' => $connectionState,
            'wifi_state' => $wifiState,
            'http_state' => $httpState,
            'operative_state' => $operativeState,
            'ultima_conexion' => $ultimaConexion?->toIso8601String(),
            'ultima_conexion_humana' => $ultimaConexion?->diffForHumans(),
            'segundos_sin_datos' => $segundosSinDatos,
            'minutos_sin_datos' => $segundosSinDatos !== null ? (int) floor($segundosSinDatos / 60) : null,
            'config_intervalos' => [
                'connected_seconds' => $connectedSec,
                'recent_seconds' => $recentSec,
            ],
            'sensores' => [
                'mq7_co' => $mq7State,
                'mq135_aire' => $mq135State,
            ],
            'mpu_sw' => [
                'mpu6050_disponible' => $connectionState === 'desconectado' ? null : $mpuDisponible,
                'aceleracion_x_g' => $connectionState === 'desconectado' ? null : ($ultimoDato?->aceleracion_x_g ?? ($payload['aceleracion_x_g'] ?? null)),
                'aceleracion_y_g' => $connectionState === 'desconectado' ? null : ($ultimoDato?->aceleracion_y_g ?? ($payload['aceleracion_y_g'] ?? null)),
                'aceleracion_z_g' => $connectionState === 'desconectado' ? null : ($ultimoDato?->aceleracion_z_g ?? ($payload['aceleracion_z_g'] ?? null)),
                'giroscopio_x_dps' => $connectionState === 'desconectado' ? null : ($ultimoDato?->giroscopio_x_dps ?? ($payload['giroscopio_x_dps'] ?? null)),
                'giroscopio_y_dps' => $connectionState === 'desconectado' ? null : ($ultimoDato?->giroscopio_y_dps ?? ($payload['giroscopio_y_dps'] ?? null)),
                'giroscopio_z_dps' => $connectionState === 'desconectado' ? null : ($ultimoDato?->giroscopio_z_dps ?? ($payload['giroscopio_z_dps'] ?? null)),
                'vibracion_detectada' => $connectionState === 'desconectado' ? null : $vibracionDetectada,
                'alerta_gases' => $connectionState === 'desconectado' ? null : $alertaGases,
                'alerta_general' => $connectionState === 'desconectado' ? null : $alertaGeneral,
                'estado_dispositivo' => $connectionState === 'desconectado' ? 'desconectado' : ($ultimoDato?->estado_dispositivo ?? ($payload['estado'] ?? null)),
                'tipo_alerta' => $tipoAlerta,
            ],
        ];
    }

    /**
     * Construye la consulta base de telemetría separando estrictamente los dispositivos
     * de gases tóxicos (`esp32_gases_01`) de los de signos vitales (`esp32_signos_01`)
     * para evitar mezclar historiales o estados de conexión.
     */
    public function latestTelemetryQuery(?string $deviceId = null)
    {
        $mac = config('esp32.mac', '00:4B:12:35:3E:00');
        $macClean = str_replace(':', '', $mac);
        $targetDevice = $deviceId ?: config('esp32.device_id', 'esp32_gases_01');
        $vitalDevice = config('esp32.vital_device_id', 'esp32_signos_01');

        if ($targetDevice === $vitalDevice) {
            return SensorData::where('device_id', $vitalDevice)
                ->where('tipo', 'signos_vitales')
                ->orderByRaw('COALESCE(recibido_en, created_at) DESC')
                ->orderBy('id', 'desc');
        }

        return SensorData::where(function ($q) use ($targetDevice, $mac, $macClean) {
            $q->where('device_id', $targetDevice)
                ->orWhere('device_id', 'esp32_001')
                ->orWhere('device_id', 'esp32_gases_01')
                ->orWhere('device_id', $mac)
                ->orWhere('device_id', 'ESP32-' . $macClean);
        })
            ->where('device_id', '!=', 'esp32_config')
            ->where('device_id', '!=', $vitalDevice)
            ->orderByRaw('COALESCE(recibido_en, created_at) DESC')
            ->orderBy('id', 'desc');
    }

    private function upsertChildSensor(string $deviceId, string $nombre, ?int $areaId): Sensor
    {
        $sensor = Sensor::firstOrCreate(
            ['device_id' => $deviceId],
            [
                'nombre' => $nombre,
                'area_id' => $areaId,
                'activo' => true,
                'estado' => 'activo',
            ]
        );

        if ($areaId !== null && $sensor->area_id !== $areaId) {
            $sensor->update(['area_id' => $areaId]);
        }

        return $sensor;
    }

    private function updateSensorTypeIfEmpty(Sensor $sensor, ?int $tipoGasId): void
    {
        if ($tipoGasId && empty($sensor->id_tipo_sensor)) {
            DB::table('sensors')->where('id', $sensor->id)->update(['id_tipo_sensor' => $tipoGasId]);
        }
    }

    private function evaluateGasThreshold(string $sensorLabel, int $value, array $limits): array
    {
        $warning = (int) ($limits['warning'] ?? 2200);
        $danger = (int) ($limits['danger'] ?? 2600);

        if ($value > $danger) {
            return [
                'sensor' => $sensorLabel,
                'value' => $value,
                'unit' => 'ADC',
                'threshold' => $danger,
                'severity' => 'critico',
                'label' => 'Peligro',
            ];
        }

        if ($value > $warning) {
            return [
                'sensor' => $sensorLabel,
                'value' => $value,
                'unit' => 'ADC',
                'threshold' => $warning,
                'severity' => 'alto',
                'label' => 'Advertencia',
            ];
        }

        return [
            'sensor' => $sensorLabel,
            'value' => $value,
            'unit' => 'ADC',
            'threshold' => $warning,
            'severity' => 'normal',
            'label' => 'Normal',
        ];
    }

    private function syncGasAlert(
        string $deviceId,
        string $sensorLabel,
        array $eval,
        string $areaNombre,
        ?string $sourceIp,
        $now,
        bool $esp32Flag
    ): string {
        $activeAlert = Alerta::activas()
            ->where('origen', $deviceId)
            ->where('sensor_nombre', $sensorLabel)
            ->where('tipo', 'gases_toxicos')
            ->orderByDesc('id')
            ->first();

        if ($eval['severity'] === 'normal') {
            if ($activeAlert) {
                $obs = trim(($activeAlert->observaciones ?? '') . "\n[{$now->format('d/m/Y H:i:s')}] Resuelta automáticamente: lectura normalizada ({$eval['value']} ADC).");
                $activeAlert->update([
                    'estado' => 'resuelta',
                    'resuelta_en' => $now,
                    'ultima_medicion_en' => $now,
                    'valor_registrado' => $eval['value'],
                    'observaciones' => $obs,
                ]);

                Auditoria::create([
                    'Id_Usuario' => null,
                    'Accion' => 'alerta_resuelta',
                    'Tabla_Afectada' => 'alertas',
                    'Id_Registro' => $activeAlert->id,
                    'Detalle' => "{$sensorLabel} normalizado ({$eval['value']} ADC) en {$deviceId}",
                    'IP_Origen' => $sourceIp,
                    'Fecha' => $now,
                ]);

                return 'resuelta';
            }

            return 'normal';
        }

        $msg = "{$sensorLabel}: {$eval['value']} ADC (umbral > {$eval['threshold']} ADC) — "
            . ($eval['severity'] === 'critico' ? 'Peligro: lectura crítica' : 'Advertencia: lectura elevada');

        if ($activeAlert) {
            $escalated = ($activeAlert->nivel !== 'critico' && $eval['severity'] === 'critico');
            $deescalated = ($activeAlert->nivel === 'critico' && $eval['severity'] === 'alto');
            $obs = $activeAlert->observaciones ?? '';

            if ($escalated) {
                $obs = trim($obs . "\n[{$now->format('d/m/Y H:i:s')}] Escalamiento a CRÍTICO ({$eval['value']} ADC).");
            } elseif ($deescalated) {
                $obs = trim($obs . "\n[{$now->format('d/m/Y H:i:s')}] Descenso a ADVERTENCIA ({$eval['value']} ADC).");
            }

            $activeAlert->update([
                'nivel' => $eval['severity'],
                'mensaje' => $msg,
                'valor_registrado' => $eval['value'],
                'umbral_aplicado' => $eval['threshold'],
                'area' => $areaNombre,
                'ultima_medicion_en' => $now,
                'leida' => $escalated ? false : $activeAlert->leida,
                'observaciones' => $obs,
            ]);

            if ($escalated) {
                Auditoria::create([
                    'Id_Usuario' => null,
                    'Accion' => 'alerta_escalada',
                    'Tabla_Afectada' => 'alertas',
                    'Id_Registro' => $activeAlert->id,
                    'Detalle' => $msg,
                    'IP_Origen' => $sourceIp,
                    'Fecha' => $now,
                ]);
            }

            return $escalated ? 'escalada' : 'actualizada';
        }

        $obsInit = "[{$now->format('d/m/Y H:i:s')}] Alerta iniciada ({$eval['label']}: {$eval['value']} ADC).";
        if (!$esp32Flag) {
            $obsInit .= ' Detectado por validación de backend.';
        }

        $created = Alerta::create([
            'tipo' => 'gases_toxicos',
            'nivel' => $eval['severity'],
            'mensaje' => $msg,
            'origen' => $deviceId,
            'sensor_nombre' => $sensorLabel,
            'valor_registrado' => $eval['value'],
            'umbral_aplicado' => $eval['threshold'],
            'area' => $areaNombre,
            'leida' => false,
            'estado' => 'activa',
            'fecha_alerta' => $now,
            'ultima_medicion_en' => $now,
            'observaciones' => $obsInit,
        ]);

        Auditoria::create([
            'Id_Usuario' => null,
            'Accion' => 'alerta_gas',
            'Tabla_Afectada' => 'alertas',
            'Id_Registro' => $created->id,
            'Detalle' => $msg,
            'IP_Origen' => $sourceIp,
            'Fecha' => $now,
        ]);

        Log::warning("[ESP32] {$msg}");

        return 'creada';
    }

    private function syncDeviceFlagAlert(
        string $deviceId,
        int $mq7,
        int $mq135,
        bool $activeFlagOnly,
        string $areaNombre,
        ?string $sourceIp,
        $now
    ): string {
        $sensorLabel = 'ESP32 Gases (Dispositivo)';
        $activeAlert = Alerta::activas()
            ->where('origen', $deviceId)
            ->where('sensor_nombre', $sensorLabel)
            ->where('tipo', 'gases_toxicos')
            ->orderByDesc('id')
            ->first();

        if (!$activeFlagOnly) {
            if ($activeAlert) {
                $obs = trim(($activeAlert->observaciones ?? '') . "\n[{$now->format('d/m/Y H:i:s')}] Bandera de alerta del dispositivo normalizada (MQ-7: {$mq7} ADC, MQ-135: {$mq135} ADC).");
                $activeAlert->update([
                    'estado' => 'resuelta',
                    'resuelta_en' => $now,
                    'ultima_medicion_en' => $now,
                    'valor_registrado' => max($mq7, $mq135),
                    'observaciones' => $obs,
                ]);
                return 'resuelta';
            }
            return 'normal';
        }

        $msg = "Alerta reportada por dispositivo {$deviceId}: MQ-7={$mq7} ADC | MQ-135={$mq135} ADC";
        if ($activeAlert) {
            $activeAlert->update([
                'mensaje' => $msg,
                'valor_registrado' => max($mq7, $mq135),
                'area' => $areaNombre,
                'ultima_medicion_en' => $now,
            ]);
            return 'actualizada';
        }

        $created = Alerta::create([
            'tipo' => 'gases_toxicos',
            'nivel' => 'alto',
            'mensaje' => $msg,
            'origen' => $deviceId,
            'sensor_nombre' => $sensorLabel,
            'valor_registrado' => max($mq7, $mq135),
            'umbral_aplicado' => null,
            'area' => $areaNombre,
            'leida' => false,
            'estado' => 'activa',
            'fecha_alerta' => $now,
            'ultima_medicion_en' => $now,
            'observaciones' => "[{$now->format('d/m/Y H:i:s')}] Alerta activada por bandera del dispositivo ESP32.",
        ]);

        Auditoria::create([
            'Id_Usuario' => null,
            'Accion' => 'alerta_gas_dispositivo',
            'Tabla_Afectada' => 'alertas',
            'Id_Registro' => $created->id,
            'Detalle' => $msg,
            'IP_Origen' => $sourceIp,
            'Fecha' => $now,
        ]);

        return 'creada';
    }

    private function ensureDisconnectionAlert(string $deviceId, $ultimaConexion, int $segundosSinDatos): void
    {
        $existing = Alerta::activas()
            ->where('origen', $deviceId)
            ->where('tipo', 'desconexion_dispositivo')
            ->first();

        $msg = "Dispositivo {$deviceId} sin comunicación desde {$ultimaConexion->format('d/m/Y H:i:s')} ({$segundosSinDatos}s sin transmitir).";

        if ($existing) {
            $existing->update([
                'mensaje' => $msg,
                'ultima_medicion_en' => now(),
            ]);
            return;
        }

        $created = Alerta::create([
            'tipo' => 'desconexion_dispositivo',
            'nivel' => 'alto',
            'mensaje' => $msg,
            'origen' => $deviceId,
            'sensor_nombre' => 'ESP32 Comunicación',
            'area' => 'Mina Subterránea',
            'leida' => false,
            'estado' => 'activa',
            'fecha_alerta' => now(),
            'ultima_medicion_en' => now(),
            'observaciones' => '[' . now()->format('d/m/Y H:i:s') . '] Pérdida de comunicación detectada automáticamente.',
        ]);

        Auditoria::create([
            'Id_Usuario' => null,
            'Accion' => 'alerta_desconexion_esp32',
            'Tabla_Afectada' => 'alertas',
            'Id_Registro' => $created->id,
            'Detalle' => $msg,
            'IP_Origen' => null,
            'Fecha' => now(),
        ]);
    }

    private function resolveDisconnectionAlertIfActive(string $deviceId, string $areaNombre, ?string $sourceIp, $now): void
    {
        $active = Alerta::activas()
            ->where('origen', $deviceId)
            ->where('tipo', 'desconexion_dispositivo')
            ->get();

        foreach ($active as $alerta) {
            $obs = trim(($alerta->observaciones ?? '') . "\n[{$now->format('d/m/Y H:i:s')}] Comunicación recuperada en {$areaNombre}.");
            $alerta->update([
                'estado' => 'resuelta',
                'resuelta_en' => $now,
                'ultima_medicion_en' => $now,
                'observaciones' => $obs,
            ]);

            Auditoria::create([
                'Id_Usuario' => null,
                'Accion' => 'recuperacion_esp32',
                'Tabla_Afectada' => 'alertas',
                'Id_Registro' => $alerta->id,
                'Detalle' => "Comunicación recuperada para {$deviceId}",
                'IP_Origen' => $sourceIp,
                'Fecha' => $now,
            ]);
        }
    }
}
