<?php

namespace App\Http\Controllers;

use App\Models\Ingreso;
use App\Models\Trabajador;
use App\Models\Alerta;
use App\Support\TableQuery;
use Illuminate\Http\Request;
use App\Services\FirebaseService;
use Illuminate\Support\Facades\DB;
use App\Models\SensorData;

class AlertController extends Controller
{
    protected $firebaseService;

    public function __construct(FirebaseService $firebaseService)
    {
        $this->firebaseService = $firebaseService;
    }

    public function index(Request $request)
    {
        $alerts = [];

        // 1. Alertas de Firebase (sensores IoT)
        $sensorData = $this->firebaseService->getSensorData();
        if ($sensorData) {
            foreach ($sensorData as $sensorId => $sensor) {
                if (isset($sensor['alertas']) && is_array($sensor['alertas'])) {
                    foreach ($sensor['alertas'] as $alert) {
                        $alerts[] = $this->makeAlert(
                            $sensorId, $sensor['tipo'] ?? 'desconocido',
                            $sensor['area'] ?? 'Sin área',
                            $alert['mensaje'] ?? 'Alerta detectada',
                            $alert['nivel'] ?? 'medio',
                            $alert['timestamp'] ?? now()->toISOString()
                        );
                    }
                }
                $alerts = array_merge($alerts, $this->checkSensorThresholds($sensorId, $sensor));
            }
        }

        // 2. Alertas de trabajadores con ingreso sin salida (>8 horas)
        $limite = now()->subHours(8);
        $ingresosSinSalida = Ingreso::where('tipo', 'ingreso')
            ->where('registrado_en', '<=', $limite)
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('ingresos', 'salidas')
                    ->whereColumn('salidas.trabajador_id', 'ingresos.trabajador_id')
                    ->where('salidas.tipo', 'salida')
                    ->whereRaw('salidas.registrado_en > ingresos.registrado_en');
            })
            ->with('trabajador')
            ->get();

        foreach ($ingresosSinSalida as $ingreso) {
            $trabajador = $ingreso->trabajador;
            if (!$trabajador) continue;

            $horas = now()->diffInHours($ingreso->registrado_en);
            $areaNombre = $trabajador->area?->nombre ?? 'Sin área';
            $horaIngreso = $ingreso->registrado_en ? $ingreso->registrado_en->format('H:i') : '--:--';
            $timestamp = $ingreso->registrado_en ? $ingreso->registrado_en->toISOString() : now()->toISOString();
            $alerts[] = $this->makeAlert(
                'TRABAJADOR-' . $trabajador->id,
                'salida_pendiente',
                $areaNombre,
                "{$trabajador->nombre_completo} lleva {$horas}h sin registrar salida (ingreso: {$horaIngreso})",
                $horas >= 12 ? 'critico' : 'alto',
                $timestamp
            );
        }

        // 3. Alertas persistentes desde la tabla alertas (incluye ESP32 deduplicadas y desconexión)
        $alertasDb = Alerta::orderBy('fecha_alerta', 'desc')->limit(100)->get();
        foreach ($alertasDb as $a) {
            $alerts[] = $this->makeAlert(
                $a->sensor_nombre ? "{$a->origen} ({$a->sensor_nombre})" : $a->origen,
                $a->tipo,
                $a->area ?? 'Sin área',
                $a->mensaje . ($a->estado === 'resuelta' ? ' [Resuelta]' : ''),
                $a->nivel,
                ($a->ultima_medicion_en ?? $a->fecha_alerta)->toISOString()
            );
        }

        $allAlerts = collect($alerts);
        $areasDisponibles = $allAlerts->pluck('area')->filter()->unique()->sort()->values();
        $resumen = [
            'total' => $allAlerts->count(),
            'critico' => $allAlerts->where('nivel', 'critico')->count(),
            'alto' => $allAlerts->where('nivel', 'alto')->count(),
            'medio' => $allAlerts->where('nivel', 'medio')->count(),
            'bajo' => $allAlerts->where('nivel', 'bajo')->count(),
        ];

        // Filtros en backend
        if ($request->filled('nivel')) {
            $allAlerts = $allAlerts->where('nivel', $request->input('nivel'));
        }
        if ($request->filled('tipo')) {
            $allAlerts = $allAlerts->where('tipo', $request->input('tipo'));
        }
        if ($request->filled('area')) {
            $allAlerts = $allAlerts->where('area', $request->input('area'));
        }
        if ($request->filled('q')) {
            $needle = mb_strtolower(trim((string) $request->input('q')), 'UTF-8');
            $allAlerts = $allAlerts->filter(function ($a) use ($needle) {
                $haystack = mb_strtolower(
                    ($a['sensor'] ?? '') . ' ' . ($a['area'] ?? '') . ' ' . ($a['tipo'] ?? '') . ' ' . ($a['mensaje'] ?? ''),
                    'UTF-8'
                );
                return str_contains($haystack, $needle);
            });
        }

        $sort = TableQuery::sort($request, [
            'timestamp' => 'timestamp',
            'sensor' => 'sensor',
            'area' => 'area',
            'tipo' => 'tipo',
            'nivel' => 'nivel',
        ], 'timestamp', 'desc');

        $sorted = TableQuery::sortCollection($allAlerts, $sort['key'], $sort['dir'], [
            'timestamp' => fn ($a) => strtotime((string) ($a['timestamp'] ?? '')) ?: 0,
            'sensor' => fn ($a) => (string) ($a['sensor'] ?? ''),
            'area' => fn ($a) => (string) ($a['area'] ?? ''),
            'tipo' => fn ($a) => (string) ($a['tipo'] ?? ''),
            'nivel' => fn ($a) => match ($a['nivel'] ?? '') {
                'critico' => 4,
                'alto' => 3,
                'medio' => 2,
                default => 1,
            },
        ]);

        $alerts = TableQuery::paginateCollection($sorted, $request, TableQuery::perPage($request));

        return view('alerts.index', compact('alerts', 'areasDisponibles', 'resumen', 'sort'));
    }

    private function makeAlert($sensor, $tipo, $area, $mensaje, $nivel, $timestamp)
    {
        return compact('sensor', 'tipo', 'area', 'mensaje', 'nivel', 'timestamp');
    }

    private function checkSensorThresholds($sensorId, $sensor)
    {
        $alerts = [];
        if (!isset($sensor['tipo'])) return $alerts;

        switch ($sensor['tipo']) {
            case 'gases_toxicos':
                if (($sensor['co'] ?? 0) > 50) {
                    $alerts[] = $this->makeAlert($sensorId, 'gases_toxicos', $sensor['area'] ?? 'Sin área',
                        'Nivel de CO crítico: ' . ($sensor['co'] ?? 0) . ' ppm', 'critico', now()->toISOString());
                }
                break;
            case 'movimiento_tierra':
                if (($sensor['movimiento'] ?? 0) > 5) {
                    $alerts[] = $this->makeAlert($sensorId, 'movimiento_tierra', $sensor['area'] ?? 'Sin área',
                        'Movimiento de tierra excesivo: ' . ($sensor['movimiento'] ?? 0) . ' mm', 'critico', now()->toISOString());
                }
                break;
            case 'signos_vitales':
                $hr = $sensor['frecuencia_cardiaca'] ?? 0;
                if ($hr > 120 || ($hr < 50 && $hr > 0)) {
                    $alerts[] = $this->makeAlert($sensorId, 'signos_vitales', $sensor['area'] ?? 'Sin área',
                        'Frecuencia cardíaca anormal: ' . $hr . ' bpm', 'critico', now()->toISOString());
                }
                break;
        }
        return $alerts;
    }
}
