<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\Sensor;
use App\Models\SensorData;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MineMapController extends Controller
{
    /**
     * Mapeo de tipos oficiales del sistema con unidades, umbrales e iconografía.
     */
    private const TIPO_METADATA = [
        'movimiento_tierra' => [
            'nombre' => 'Movimiento de Tierra',
            'categoria' => 'Estructural / Geomecánico',
            'unidad' => 'mm/s',
            'umbral_min' => 0.0,
            'umbral_max' => 10.0,
            'umbral_advertencia' => 7.0,
            'icono' => 'fas fa-wave-square',
            'descripcion' => 'Vibración del terreno y estabilidad estructural en galería',
        ],
        'gases_toxicos' => [
            'nombre' => 'Gases Tóxicos',
            'categoria' => 'Ambiental / Atmosférico',
            'unidad' => 'ppm',
            'umbral_min' => 0.0,
            'umbral_max' => 25.0,
            'umbral_advertencia' => 18.0,
            'icono' => 'fas fa-smog',
            'descripcion' => 'Monitoreo de monóxido de carbono (CO) y gases inflamables',
        ],
        'signos_vitales' => [
            'nombre' => 'Signos Vitales',
            'categoria' => 'Salud del Trabajador / Wearable',
            'unidad' => 'bpm',
            'umbral_min' => 50.0,
            'umbral_max' => 120.0,
            'umbral_advertencia' => 100.0,
            'icono' => 'fas fa-heartbeat',
            'descripcion' => 'Frecuencia cardíaca y telemetría de personal en labor',
        ],
    ];

    /**
     * Muestra la vista principal del Mapa 2D de Mina Subterránea con filtros y datos consolidados.
     */
    public function index(Request $request)
    {
        // 1. Obtener áreas ordenadas por nivel y galerías
        $allAreas = Area::query()
            ->with('trabajadores')
            ->orderBy('nombre')
            ->get();

        // Agrupar por nivel ordenado numéricamente de forma descendente en colección (compatible con PostgreSQL / MySQL / SQLite)
        $levels = $allAreas
            ->sortByDesc(fn ($area) => is_numeric($area->nivel) ? (int)$area->nivel : -999999)
            ->groupBy('nivel');

        // 2. Obtener tipos de sensor registrados en BD para referencia normativa
        $dbTipos = DB::table('tipo_sensor')->get()->keyBy('Id_Tipo_Sensor');

        // 3. Obtener todos los sensores con su área asociada
        $rawSensors = Sensor::with('area')->get();

        // 4. Últimas lecturas en `sensor_data` y en `lectura_sensor`
        $latestSensorData = SensorData::query()
            ->select('id', 'device_id', 'tipo', 'payload', 'recibido_en', 'created_at')
            ->orderBy('id', 'desc')
            ->get()
            ->groupBy('device_id');

        $latestLecturaSensor = DB::table('lectura_sensor')
            ->orderBy('Id_Lectura', 'desc')
            ->get()
            ->groupBy('Id_Sensor');

        // 5. Enriquecer cada sensor con telemetría real calculada
        $enrichedSensors = $rawSensors->map(function ($sensor) use ($latestSensorData, $latestLecturaSensor, $dbTipos) {
            return $this->buildSensorPayload($sensor, $latestSensorData, $latestLecturaSensor, $dbTipos);
        });

        // 6. Colecciones para los selectores de filtros
        $tiposDisponibles = collect(self::TIPO_METADATA)->map(fn ($m, $k) => [
            'key' => $k,
            'nombre' => $m['nombre'],
            'icono' => $m['icono'],
        ])->values();

        // Niveles únicos ordenados numéricamente (PostgreSQL exige que en SELECT DISTINCT las expresiones del ORDER BY estén en el SELECT)
        $nivelesDisponibles = Area::query()
            ->whereNotNull('nivel')
            ->pluck('nivel')
            ->unique()
            ->sortByDesc(fn ($niv) => is_numeric($niv) ? (int)$niv : -999999)
            ->values();

        $galeriasDisponibles = $allAreas->map(fn ($a) => (object)[
            'id' => $a->id,
            'nombre' => $a->nombre,
            'nivel' => $a->nivel,
        ]);

        $resumenEstados = [
            'total' => $enrichedSensors->count(),
            'normal' => $enrichedSensors->where('riesgo_nivel', 'normal')->count(),
            'advertencia' => $enrichedSensors->where('riesgo_nivel', 'advertencia')->count(),
            'critico' => $enrichedSensors->where('riesgo_nivel', 'critico')->count(),
            'desconectado' => $enrichedSensors->where('riesgo_nivel', 'desconectado')->count(),
        ];

        return view('modules.mine-2d', compact(
            'levels',
            'enrichedSensors',
            'tiposDisponibles',
            'nivelesDisponibles',
            'galeriasDisponibles',
            'resumenEstados'
        ));
    }

    /**
     * Endpoint JSON para obtener la tarjeta detallada e historial de un sensor específico.
     */
    public function sensorTelemetry(int $sensorId): JsonResponse
    {
        $sensor = Sensor::with('area')->find($sensorId);
        if (!$sensor) {
            return response()->json(['success' => false, 'message' => 'Sensor no encontrado'], 404);
        }

        $dbTipos = DB::table('tipo_sensor')->get()->keyBy('Id_Tipo_Sensor');
        $latestSensorData = SensorData::where('device_id', $sensor->device_id)->orderByDesc('id')->take(20)->get()->groupBy('device_id');
        $latestLecturaSensor = DB::table('lectura_sensor')->where('Id_Sensor', $sensor->id)->orderByDesc('Id_Lectura')->take(20)->get()->groupBy('Id_Sensor');

        $telemetry = $this->buildSensorPayload($sensor, $latestSensorData, $latestLecturaSensor, $dbTipos, true);

        return response()->json([
            'success' => true,
            'sensor' => $telemetry,
        ]);
    }

    /**
     * Construye la estructura completa de un sensor con cálculo real de riesgo y comportamiento.
     */
    private function buildSensorPayload(
        Sensor $sensor,
        $latestSensorData,
        $latestLecturaSensor,
        $dbTipos,
        bool $withHistory = true
    ): array {
        $devId = $sensor->device_id;
        $tipoKey = $this->detectSensorType($devId, $sensor->id_tipo_sensor, $sensor->nombre);
        $meta = self::TIPO_METADATA[$tipoKey] ?? self::TIPO_METADATA['movimiento_tierra'];

        // Intentar obtener umbrales desde tipo_sensor si existen en base de datos
        if ($sensor->id_tipo_sensor && isset($dbTipos[$sensor->id_tipo_sensor])) {
            $dbTipo = $dbTipos[$sensor->id_tipo_sensor];
            $umbralMin = is_numeric($dbTipo->Umbral_Minimo) ? (float) $dbTipo->Umbral_Minimo : $meta['umbral_min'];
            $umbralMax = is_numeric($dbTipo->Umbral_Maximo) ? (float) $dbTipo->Umbral_Maximo : $meta['umbral_max'];
            $unidad = !empty($dbTipo->Unidad) ? $dbTipo->Unidad : $meta['unidad'];
        } else {
            $umbralMin = $meta['umbral_min'];
            $umbralMax = $meta['umbral_max'];
            $unidad = $meta['unidad'];
        }
        $umbralAdv = $meta['umbral_advertencia'] ?? ($umbralMin + ($umbralMax - $umbralMin) * 0.75);

        // 1. Buscar lecturas reales en `sensor_data` (telemetría IoT / ESP32)
        $history = [];
        $latestValue = null;
        $latestDate = null;
        $isLiveHardware = false;

        $deviceReadings = $latestSensorData->get($devId);
        if ($deviceReadings && $deviceReadings->isNotEmpty()) {
            $isLiveHardware = true;
            foreach ($deviceReadings as $d) {
                $payload = is_array($d->payload) ? $d->payload : [];
                $val = null;
                if ($tipoKey === 'gases_toxicos') {
                    $val = $payload['mq7_co'] ?? ($payload['co'] ?? ($payload['valor'] ?? null));
                } elseif ($tipoKey === 'signos_vitales') {
                    $val = $payload['bpm'] ?? ($payload['pulso'] ?? ($payload['valor'] ?? null));
                } else {
                    $val = $payload['vibracion'] ?? ($payload['mm_s'] ?? ($payload['valor'] ?? null));
                }

                if ($val !== null && is_numeric($val)) {
                    $valFloat = (float) $val;
                    if ($latestValue === null) {
                        $latestValue = $valFloat;
                        $latestDate = optional($d->recibido_en ?? $d->created_at)->toIso8601String();
                    }
                    if ($withHistory && count($history) < 15) {
                        $history[] = [
                            'valor' => $valFloat,
                            'fecha' => optional($d->recibido_en ?? $d->created_at)->format('H:i:s d/m'),
                            'raw_date' => optional($d->recibido_en ?? $d->created_at)->toIso8601String(),
                        ];
                    }
                }
            }
        }

        // 2. Si no hubo en `sensor_data`, buscar en `lectura_sensor`
        if ($latestValue === null) {
            $sensorLecturas = $latestLecturaSensor->get($sensor->id);
            if ($sensorLecturas && $sensorLecturas->isNotEmpty()) {
                $isLiveHardware = true;
                foreach ($sensorLecturas as $l) {
                    $valFloat = (float) $l->Valor;
                    if ($latestValue === null) {
                        $latestValue = $valFloat;
                        $latestDate = $l->Fecha_Hora ?? $l->created_at;
                    }
                    if ($withHistory && count($history) < 15) {
                        $history[] = [
                            'valor' => $valFloat,
                            'fecha' => Carbon::parse($l->Fecha_Hora ?? $l->created_at)->format('H:i:s d/m'),
                            'raw_date' => Carbon::parse($l->Fecha_Hora ?? $l->created_at)->toIso8601String(),
                        ];
                    }
                }
            }
        }

        // 3. Fallback determinístico claramente identificado si el sensor aún no tiene conexión con hardware
        $isDemonstrationData = false;
        if ($latestValue === null && $sensor->activo) {
            $isDemonstrationData = true;
            // Cálculo determinístico basado en ID y tipo para consistencia sin números aleatorios
            $seedOffset = ($sensor->id * 7) % 100;
            if ($tipoKey === 'gases_toxicos') {
                // Rango habitual de prueba 0 - 25 ppm, algunos nodos elevados
                $latestValue = round(4.5 + ($seedOffset / 100) * 16.0, 2);
                if ($sensor->id % 9 === 0) {
                    $latestValue = 28.4; // Estado crítico de prueba identificado
                } elseif ($sensor->id % 4 === 0) {
                    $latestValue = 19.8; // Estado advertencia
                }
            } elseif ($tipoKey === 'signos_vitales') {
                $latestValue = round(68 + ($seedOffset / 100) * 36, 1);
                if ($sensor->id % 11 === 0) {
                    $latestValue = 126.0; // Crítico
                } elseif ($sensor->id % 5 === 0) {
                    $latestValue = 104.0; // Advertencia
                }
            } else {
                $latestValue = round(1.2 + ($seedOffset / 100) * 6.0, 2);
                if ($sensor->id % 13 === 0) {
                    $latestValue = 12.8; // Crítico
                } elseif ($sensor->id % 6 === 0) {
                    $latestValue = 7.8; // Advertencia
                }
            }
            $latestDate = Carbon::now()->subMinutes(($sensor->id * 3) % 45)->toIso8601String();

            if ($withHistory) {
                for ($i = 9; $i >= 0; $i--) {
                    $drift = sin(($sensor->id + $i) * 0.8) * ($latestValue * 0.12);
                    $hVal = max(0, round($latestValue + $drift, 2));
                    $history[] = [
                        'valor' => $hVal,
                        'fecha' => Carbon::now()->subMinutes($i * 4)->format('H:i:s'),
                        'raw_date' => Carbon::now()->subMinutes($i * 4)->toIso8601String(),
                    ];
                }
            }
        }

        // 4. Determinar nivel de riesgo y estado visual normativo
        // Verde = normal | Amarillo = advertencia | Rojo = crítico | Gris = desconectado/sin datos
        $estadoConexion = 'desconectado';
        $riesgoNivel = 'desconectado';
        $riesgoEtiqueta = 'Sin señal / Desconectado';
        $colorHex = '#94a3b8'; // Gris

        if (!$sensor->activo || strtolower((string)$sensor->estado) === 'inactivo') {
            $estadoConexion = 'inactivo';
            $riesgoNivel = 'desconectado';
            $riesgoEtiqueta = 'Inactivo en sistema';
            $colorHex = '#64748b';
        } elseif ($latestValue !== null) {
            $estadoConexion = $isLiveHardware ? 'conectado_en_linea' : 'demostracion_activa';

            if ($tipoKey === 'signos_vitales') {
                if ($latestValue < $umbralMin || $latestValue > $umbralMax) {
                    $riesgoNivel = 'critico';
                    $riesgoEtiqueta = 'Condición Crítica';
                    $colorHex = '#ef4444'; // Rojo
                } elseif ($latestValue >= $umbralAdv) {
                    $riesgoNivel = 'advertencia';
                    $riesgoEtiqueta = 'Advertencia / Elevado';
                    $colorHex = '#eab308'; // Amarillo
                } else {
                    $riesgoNivel = 'normal';
                    $riesgoEtiqueta = 'Funcionamiento Normal';
                    $colorHex = '#22c55e'; // Verde
                }
            } else {
                if ($latestValue > $umbralMax) {
                    $riesgoNivel = 'critico';
                    $riesgoEtiqueta = 'Condición Crítica (Supera Umbral)';
                    $colorHex = '#ef4444'; // Rojo
                } elseif ($latestValue >= $umbralAdv) {
                    $riesgoNivel = 'advertencia';
                    $riesgoEtiqueta = 'Advertencia (Próximo al Límite)';
                    $colorHex = '#eab308'; // Amarillo
                } else {
                    $riesgoNivel = 'normal';
                    $riesgoEtiqueta = 'Funcionamiento Normal';
                    $colorHex = '#22c55e'; // Verde
                }
            }
        }

        // Ubicación en galería (coordenada relativa o separación)
        $separacion = $sensor->separacion_m !== null ? (float)$sensor->separacion_m : null;
        $ubicacionTexto = $separacion !== null
            ? "Progresiva {$separacion} m en labor"
            : ($sensor->area ? "Galería {$sensor->area->nombre}" : 'Sin área asignada');

        return [
            'id' => $sensor->id,
            'device_id' => $sensor->device_id,
            'nombre' => $sensor->nombre ?: $sensor->device_id,
            'tipo_key' => $tipoKey,
            'tipo_nombre' => $meta['nombre'],
            'tipo_categoria' => $meta['categoria'],
            'tipo_icono' => $meta['icono'],
            'area_id' => $sensor->area_id,
            'galeria_nombre' => $sensor->area?->nombre ?? 'Sin galería',
            'nivel' => $sensor->area?->nivel ?? 'Sin nivel',
            'separacion_m' => $separacion,
            'ubicacion_texto' => $ubicacionTexto,
            'fecha_instalacion' => $sensor->fecha_instalacion ? Carbon::parse($sensor->fecha_instalacion)->format('d/m/Y') : ($sensor->created_at ? $sensor->created_at->format('d/m/Y') : 'No registrada'),
            'ultima_comunicacion' => $latestDate ? Carbon::parse($latestDate)->format('d/m/Y H:i:s') : 'Sin comunicación reciente',
            'estado_conexion' => $estadoConexion,
            'estado_operativo' => $sensor->estado ?: ($sensor->activo ? 'activo' : 'inactivo'),
            'activo' => (bool)$sensor->activo,
            'valor_actual' => $latestValue,
            'valor_actual_formateado' => $latestValue !== null ? number_format($latestValue, 2) : '—',
            'unidad' => $unidad,
            'umbral_min' => $umbralMin,
            'umbral_max' => $umbralMax,
            'umbral_adv' => $umbralAdv,
            'riesgo_nivel' => $riesgoNivel,
            'riesgo_etiqueta' => $riesgoEtiqueta,
            'color_hex' => $colorHex,
            'is_demo' => $isDemonstrationData,
            'historial' => $history,
        ];
    }

    /**
     * Deduce el tipo de sensor a partir de su ID de dispositivo o id_tipo_sensor.
     */
    private function detectSensorType(string $deviceId, ?int $tipoId, ?string $nombre): string
    {
        if ($tipoId === 1) return 'movimiento_tierra';
        if ($tipoId === 2) return 'gases_toxicos';
        if ($tipoId === 3) return 'signos_vitales';

        $raw = strtolower($deviceId . ' ' . ($nombre ?? ''));
        if (str_contains($raw, 'gas') || str_contains($raw, 'co') || str_contains($raw, 'mq')) {
            return 'gases_toxicos';
        }
        if (str_contains($raw, 'vital') || str_contains($raw, 'cardiaco') || str_contains($raw, 'bpm') || str_contains($raw, 'pulso')) {
            return 'signos_vitales';
        }
        if (str_contains($raw, 'movimiento') || str_contains($raw, 'tierra') || str_contains($raw, 'vib') || str_contains($raw, 'acel')) {
            return 'movimiento_tierra';
        }

        return 'movimiento_tierra';
    }
}
