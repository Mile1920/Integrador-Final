<?php

namespace App\Http\Controllers;

use App\Models\SensorData;
use App\Models\Alerta;
use App\Models\Sensor;
use App\Services\Esp32TelemetryService;
use App\Support\TableQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use App\Models\Auditoria;

class Esp32SensorController extends Controller
{
    public function __construct(protected Esp32TelemetryService $telemetryService)
    {
    }

    public function index(Request $request)
    {
        $deviceId = config('esp32.device_id', 'esp32_gases_01');
        $ip = $this->telemetryService->getServerIp();
        $mac = config('esp32.mac', '00:4B:12:35:3E:00');
        $sensorKey = config('esp32.sensor_secret', '');
        $thresholds = config('esp32.thresholds');

        $lecturasQuery = $this->telemetryService->latestTelemetryQuery($deviceId);

        if ($request->filled('q')) {
            TableQuery::applySearch($lecturasQuery, $request->input('q'), ['device_id', 'tipo']);
        }

        $sort = TableQuery::sort($request, [
            'id' => 'id',
            'tipo' => 'tipo',
            'recibido_en' => 'raw:COALESCE(recibido_en, created_at)',
            'created_at' => 'created_at',
        ], 'recibido_en', 'desc');
        TableQuery::applySort($lecturasQuery, $sort, 'id', 'desc');

        $ultimaConexion = (clone $this->telemetryService->latestTelemetryQuery($deviceId))->first()?->recibido_en;
        $lecturas = $lecturasQuery->paginate(TableQuery::perPage($request))->withQueryString();

        $device = Sensor::with('area')->where('device_id', $deviceId)->first();
        $alertasEsp32 = Alerta::where('origen', $deviceId)
            ->orderByRaw("CASE WHEN estado = 'activa' THEN 0 ELSE 1 END")
            ->orderByDesc('fecha_alerta')
            ->limit(15)
            ->get();

        return view('sensors.esp32', compact(
            'deviceId',
            'ip',
            'mac',
            'lecturas',
            'ultimaConexion',
            'sensorKey',
            'sort',
            'thresholds',
            'device',
            'alertasEsp32'
        ));
    }

    /**
     * Endpoint principal de ingesta HTTP POST para ambos ESP32 (`/api/sensor/esp32/recibir`).
     * Valida la clave `X-SENSOR-KEY`, diferencia el esquema según `tipo` (`gases_toxicos` o
     * `signos_vitales`) y delega el almacenamiento transaccional y alertas a Esp32TelemetryService.
     */
    public function recibir(Request $request)
    {
        $secret = (string) config('esp32.sensor_secret', '');
        $key = (string) $request->header('X-SENSOR-KEY', '');
        if ($secret === '') {
            return response()->json(['success' => false, 'message' => 'Recepción de sensores no configurada'], 503);
        }
        if ($key === '' || !hash_equals($secret, $key)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }
        if (strlen($request->getContent()) > 4096) {
            return response()->json(['success' => false, 'message' => 'El paquete supera el tamaño permitido'], 413);
        }

        $validator = validator($request->all(), [
            'device_id' => 'required|string|max:100|regex:/\A[a-zA-Z0-9._:-]+\z/',
            'tipo' => 'required|string|in:gases_toxicos,signos_vitales|max:50',
            'mediciones' => 'required|array',
            // Campos requeridos únicamente cuando el paquete corresponde a gases tóxicos (ESP32 N.º 1)
            'mediciones.mq7_co' => 'required_if:tipo,gases_toxicos|integer|between:0,4095',
            'mediciones.mq135_aire' => 'required_if:tipo,gases_toxicos|integer|between:0,4095',
            'mediciones.alerta' => 'required_if:tipo,gases_toxicos|boolean',
            // Campos opcionales de MPU-6050 y SW-1801P para ESP32 N.º 1
            'mediciones.mpu6050_disponible' => 'sometimes|nullable|boolean',
            'mediciones.aceleracion_x_g' => 'sometimes|nullable|numeric|between:-32,32',
            'mediciones.aceleracion_y_g' => 'sometimes|nullable|numeric|between:-32,32',
            'mediciones.aceleracion_z_g' => 'sometimes|nullable|numeric|between:-32,32',
            'mediciones.giroscopio_x_dps' => 'sometimes|nullable|numeric|between:-4000,4000',
            'mediciones.giroscopio_y_dps' => 'sometimes|nullable|numeric|between:-4000,4000',
            'mediciones.giroscopio_z_dps' => 'sometimes|nullable|numeric|between:-4000,4000',
            'mediciones.vibracion_detectada' => 'sometimes|nullable|boolean',
            'mediciones.alerta_gases' => 'sometimes|nullable|boolean',
            // Campos requeridos únicamente cuando el paquete corresponde a signos vitales (ESP32 N.º 2)
            'mediciones.bpm' => 'nullable|numeric|between:0,250',
            'mediciones.spo2' => 'nullable|numeric|between:0,100',
            'mediciones.senal_valida' => 'required_if:tipo,signos_vitales|boolean',
            'mediciones.estado' => $request->input('tipo') === 'signos_vitales'
                ? 'required|string|in:activo,senal_insuficiente,sin_senal'
                : 'sometimes|nullable|string|max:50',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Datos inválidos',
                'errors' => $validator->errors()
            ], 422);
        }

        $payload = $validator->validated();
        try {
            $result = $this->telemetryService->ingest($payload, $request->ip());

            return response()->json([
                'success' => true,
                'message' => 'Datos recibidos correctamente',
                'recibido' => $result['recibido'],
                'estado_general' => $result['estado_general'],
                'tipo_alerta' => $result['tipo_alerta'] ?? null,
                'area' => $result['area'],
                'sensores' => $result['sensores'],
            ]);
        } catch (\Exception $e) {
            Log::error("[ESP32] Error al guardar datos: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error interno del servidor'
            ], 500);
        }
    }

    public function health()
    {
        return response()->json([
            'status' => 'ok',
            'ip' => $this->telemetryService->getServerIp(),
            'mac' => config('esp32.mac', '00:4B:12:35:3E:00'),
            'timestamp' => now()->toIso8601String(),
            'version' => '1.0',
            'server' => 'Mina Porco - API ESP32'
        ]);
    }

    public function disconnect(Request $request)
    {
        $deviceId = $request->input('device_id', config('esp32.device_id', 'esp32_gases_01'));
        Cache::put("esp32_manual_disconnect_{$deviceId}", now(), now()->addDays(7));
        if ($deviceId === config('esp32.device_id', 'esp32_gases_01')) {
            Cache::put('esp32_disconnected_at', now(), now()->addDays(7));
            Cache::put('esp32_connected', false, now()->addDays(7));
        }

        Log::info("[ESP32] Desconexión manual solicitada para {$deviceId}");

        return response()->json([
            'success' => true,
            'device_id' => $deviceId,
            'message' => "Dispositivo {$deviceId} marcado como desconectado manualmente",
        ]);
    }

    public function connect(Request $request)
    {
        $deviceId = $request->input('device_id', config('esp32.device_id', 'esp32_gases_01'));
        $vitalDeviceId = config('esp32.vital_device_id', 'esp32_signos_01');
        $ip = $this->telemetryService->getServerIp();
        $mac = config('esp32.mac', '00:4B:12:35:3E:00');

        Cache::forget("esp32_manual_disconnect_{$deviceId}");
        if ($deviceId === config('esp32.device_id', 'esp32_gases_01')) {
            Cache::forget('esp32_disconnected_at');
        }

        $state = $deviceId === $vitalDeviceId
            ? $this->telemetryService->evaluateVitalConnectionState($deviceId, false)
            : $this->telemetryService->evaluateConnectionState($deviceId, false);
        $connected = $state['connected'];

        if ($deviceId !== $vitalDeviceId) {
            Cache::put('esp32_connected', $connected, $connected ? 300 : 60);
        }

        $connectedSeconds = (int) config('esp32.connected_seconds', 30);

        return response()->json([
            'device_id' => $deviceId,
            'connected' => $connected,
            'connection_state' => $state['connection_state'],
            'ip' => $ip,
            'mac' => $mac,
            'metodo' => 'datos_recientes',
            'ultima_conexion' => $state['ultima_conexion_humana'],
            'mensaje' => $connected
                ? "{$deviceId} conectado (datos recibidos {$state['ultima_conexion_humana']})"
                : "{$deviceId} no conectado en los últimos {$connectedSeconds}s. Verificá que envíe datos a http://{$ip}/api/sensor/esp32/recibir",
            'checked_at' => now()->toIso8601String()
        ]);
    }

    public function status()
    {
        $deviceId = config('esp32.device_id', 'esp32_gases_01');
        $ip = $this->telemetryService->getServerIp();
        $mac = config('esp32.mac', '00:4B:12:35:3E:00');

        $state = $this->telemetryService->evaluateConnectionState($deviceId, true);

        return response()->json(array_merge($state, [
            'ip' => $ip,
            'mac' => $mac,
            'checked_at' => now()->toIso8601String(),
        ]));
    }

    /**
     * Endpoint de telemetría incremental para el dashboard (`/api/sensor/esp32/live`).
     * Devuelve de forma separada los datos del ESP32 de gases (`esp32_gases_01`) y del
     * ESP32 de signos vitales (`esp32_signos_01`), filtrando por `since_id` y `since_vitals_id`.
     */
    public function live(Request $request)
    {
        $deviceId = config('esp32.device_id', 'esp32_gases_01');
        $vitalDeviceId = config('esp32.vital_device_id', 'esp32_signos_01');
        $ip = $this->telemetryService->getServerIp();
        $mac = config('esp32.mac', '00:4B:12:35:3E:00');
        $sinceId = max(0, $request->integer('since_id', 0));
        $sinceVitalsId = max(0, $request->integer('since_vitals_id', 0));

        $state = $this->telemetryService->evaluateConnectionState($deviceId, true);
        $device = Sensor::with('area')->where('device_id', $deviceId)->first();

        $baseQuery = $this->telemetryService->latestTelemetryQuery($deviceId);
        $totalLecturas = (clone $baseQuery)->count();
        $latestId = (int) ((clone $baseQuery)->max('id') ?? 0);

        $lecturasQuery = $this->telemetryService->latestTelemetryQuery($deviceId);
        if ($sinceId > 0) {
            $lecturasQuery->where('id', '>', $sinceId)->limit(20);
        } else {
            $lecturasQuery->limit(20);
        }

        $ultimasLecturas = $lecturasQuery->get()->map(function ($row) {
            $payload = is_array($row->payload) ? $row->payload : [];
            $fecha = $row->recibido_en ?? $row->created_at;
            $mpuDisponible = $row->mpu6050_disponible ?? (array_key_exists('mpu6050_disponible', $payload) ? (bool) $payload['mpu6050_disponible'] : null);
            $vibracion = (bool) ($row->vibracion_detectada ?? ($payload['vibracion_detectada'] ?? false));
            $alertaGases = (bool) ($row->alerta_gases ?? ($payload['alerta_gases'] ?? ($payload['alerta'] ?? false)));
            $alertaGeneral = (bool) ($row->alerta_general ?? ($payload['alerta'] ?? ($alertaGases || $vibracion)));
            $tipoAlerta = ($alertaGases && $vibracion)
                ? 'alerta_combinada'
                : ($alertaGases ? 'alerta_gases' : ($vibracion ? 'alerta_vibracion' : ($alertaGeneral ? 'alerta_gases' : 'normal')));

            return [
                'id' => $row->id,
                'device_id' => $row->device_id,
                'tipo' => $row->tipo,
                'mq7_co' => isset($payload['mq7_co']) ? (int) $payload['mq7_co'] : null,
                'mq135_aire' => isset($payload['mq135_aire']) ? (int) $payload['mq135_aire'] : null,
                'temperatura' => $payload['temperatura'] ?? null,
                'humedad' => $payload['humedad'] ?? null,
                'mpu6050_disponible' => $mpuDisponible,
                'aceleracion_x_g' => $row->aceleracion_x_g ?? ($payload['aceleracion_x_g'] ?? null),
                'aceleracion_y_g' => $row->aceleracion_y_g ?? ($payload['aceleracion_y_g'] ?? null),
                'aceleracion_z_g' => $row->aceleracion_z_g ?? ($payload['aceleracion_z_g'] ?? null),
                'giroscopio_x_dps' => $row->giroscopio_x_dps ?? ($payload['giroscopio_x_dps'] ?? null),
                'giroscopio_y_dps' => $row->giroscopio_y_dps ?? ($payload['giroscopio_y_dps'] ?? null),
                'giroscopio_z_dps' => $row->giroscopio_z_dps ?? ($payload['giroscopio_z_dps'] ?? null),
                'vibracion_detectada' => $vibracion,
                'alerta_gases' => $alertaGases,
                'alerta' => $alertaGeneral,
                'estado_dispositivo' => $row->estado_dispositivo ?? ($payload['estado'] ?? null),
                'tipo_alerta' => $tipoAlerta,
                'payload' => $payload,
                'hora' => $fecha?->format('H:i:s'),
                'fecha' => $fecha?->format('d/m/Y H:i:s'),
                'fecha_iso' => $fecha?->toIso8601String(),
            ];
        })->values();

        $alertasActivas = Alerta::activas()->where('origen', $deviceId)->count();
        $alertas = Alerta::where('origen', $deviceId)
            ->orderByRaw("CASE WHEN estado = 'activa' THEN 0 ELSE 1 END")
            ->orderByDesc('fecha_alerta')
            ->limit(10)
            ->get()
            ->map(function ($a) {
                return [
                    'id' => $a->id,
                    'tipo' => $a->tipo,
                    'nivel' => $a->nivel,
                    'estado' => $a->estado ?? 'activa',
                    'sensor_nombre' => $a->sensor_nombre ?? $a->origen,
                    'valor_registrado' => $a->valor_registrado,
                    'umbral_aplicado' => $a->umbral_aplicado,
                    'mensaje' => $a->mensaje,
                    'area' => $a->area ?? 'Mina Subterránea',
                    'leida' => (bool) $a->leida,
                    'fecha' => $a->fecha_alerta?->format('d/m/Y H:i:s'),
                    'ultima_medicion' => $a->ultima_medicion_en?->format('d/m/Y H:i:s'),
                ];
            })->values();

        // Telemetría independiente del ESP32 N.º 2 (Signos Vitales MAX30102)
        $vitalState = $this->telemetryService->evaluateVitalConnectionState($vitalDeviceId, true);
        $vitalBaseQuery = $this->telemetryService->latestTelemetryQuery($vitalDeviceId);
        $vitalTotal = (clone $vitalBaseQuery)->count();
        $vitalLatestId = (int) ((clone $vitalBaseQuery)->max('id') ?? 0);

        $vitalLecturasQuery = $this->telemetryService->latestTelemetryQuery($vitalDeviceId);
        if ($sinceVitalsId > 0) {
            $vitalLecturasQuery->where('id', '>', $sinceVitalsId)->limit(20);
        } else {
            $vitalLecturasQuery->limit(15);
        }

        $vitalLecturas = $vitalLecturasQuery->get()->map(function ($row) {
            $payload = is_array($row->payload) ? $row->payload : [];
            $fecha = $row->recibido_en ?? $row->created_at;
            $senalValida = (bool) ($payload['senal_valida'] ?? false) && (($payload['estado'] ?? '') === 'activo');
            return [
                'id' => $row->id,
                'device_id' => $row->device_id,
                'tipo' => $row->tipo,
                'bpm' => $senalValida && isset($payload['bpm']) ? (float) $payload['bpm'] : null,
                'spo2' => $senalValida && isset($payload['spo2']) ? (float) $payload['spo2'] : null,
                'senal_valida' => $senalValida,
                'estado' => (string) ($payload['estado'] ?? 'sin_senal'),
                'hora' => $fecha?->format('H:i:s'),
                'fecha' => $fecha?->format('d/m/Y H:i:s'),
            ];
        })->values();

        $vitalAlertasActivas = Alerta::activas()->where('origen', $vitalDeviceId)->count();

        return response()->json([
            'device' => [
                'nombre' => $device?->nombre ?? 'ESP32 Gases Tóxicos',
                'device_id' => $deviceId,
                'mac' => $mac,
                'ip' => $ip,
                'area' => $device?->area?->nombre ?? 'Mina Subterránea',
            ],
            'status' => $state,
            'indicators' => [
                'total_lecturas' => $totalLecturas,
                'latest_id' => $latestId,
                'alertas_activas' => $alertasActivas,
                'ultima_transmision' => $state['ultima_conexion_humana'] ?? 'Nunca',
            ],
            'thresholds' => config('esp32.thresholds'),
            'incremental' => $sinceId > 0,
            'lecturas' => $ultimasLecturas,
            'alertas' => $alertas,
            'vital_signs' => [
                'device_id' => $vitalDeviceId,
                'status' => $vitalState,
                'indicators' => [
                    'total_lecturas' => $vitalTotal,
                    'latest_id' => $vitalLatestId,
                    'alertas_activas' => $vitalAlertasActivas,
                    'ultima_transmision' => $vitalState['ultima_conexion_humana'] ?? 'Nunca',
                ],
                'incremental' => $sinceVitalsId > 0,
                'lecturas' => $vitalLecturas,
            ],
            'checked_at' => now()->format('H:i:s'),
        ]);
    }

    public function updateConfig(Request $request)
    {
        $data = $request->validate([
            'ip' => 'required|ipv4',
        ]);

        try {
            $saved = $this->telemetryService->setServerIp($data['ip']);

            Log::info("[ESP32] IP del servidor actualizada: IP={$saved['ip']}, MAC={$saved['mac']}");

            return response()->json([
                'success' => true,
                'ip' => $saved['ip'],
                'mac' => $saved['mac'],
                'message' => "Dirección IP del servidor actualizada a {$saved['ip']}",
            ]);
        } catch (\Throwable $e) {
            Log::error('[ESP32] Error al guardar IP del servidor: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'No se pudo guardar la dirección IP del servidor',
            ], 500);
        }
    }

    public function getConfig()
    {
        return response()->json([
            'ip' => $this->telemetryService->getServerIp(),
            'mac' => config('esp32.mac', '00:4B:12:35:3E:00'),
        ]);
    }
}
