<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\Cargo;
use App\Models\Incidente;
use App\Models\Ingreso;
use App\Models\Trabajador;
use App\Models\User;
use App\Services\FirebaseService;
use App\Support\TableQuery;
use Carbon\Carbon;
use Illuminate\Http\Request;
use PDF;

class ReporteController extends Controller
{
    protected $firebaseService;

    public function __construct(FirebaseService $firebaseService)
    {
        $this->firebaseService = $firebaseService;
    }

    public function index()
    {
        $stats = [
            'total_usuarios' => User::count(),
            'total_trabajadores' => Trabajador::where('activo', true)->count(),
            'total_areas' => Area::where('activo', true)->count(),
            'total_cargos' => Cargo::where('activo', true)->count(),
            'ingresos_hoy' => Ingreso::whereDate('registrado_en', today())->count(),
            'incidentes_pendientes' => Incidente::where('estado', 'pendiente')->count(),
            'incidentes_mes' => Incidente::whereMonth('created_at', now()->month)->count(),
        ];

        $sensorData = $this->firebaseService->getSensorData();
        $sensorStats = $this->calculateSensorStats($sensorData);

        return view('reportes.index', compact('stats', 'sensorStats'));
    }

    public function ingresos(Request $request)
    {
        $fechaInicio = $request->get('fecha_inicio', now()->startOfMonth()->format('Y-m-d'));
        $fechaFin = $request->get('fecha_fin', now()->endOfMonth()->format('Y-m-d'));

        $query = $this->consultaIngresos($request, $fechaInicio, $fechaFin);

        $allStatsRows = (clone $query)->get(['ingresos.id', 'ingresos.tipo', 'ingresos.trabajador_id']);
        $stats = [
            'total_registros' => $allStatsRows->count(),
            'ingresos' => $allStatsRows->where('tipo', 'ingreso')->count(),
            'salidas' => $allStatsRows->where('tipo', 'salida')->count(),
            'trabajadores_unicos' => $allStatsRows->pluck('trabajador_id')->unique()->count(),
        ];

        $sort = TableQuery::sort($request, [
            'id' => 'ingresos.id',
            'fecha' => 'ingresos.registrado_en',
            'nombre' => 'trabajadors.nombre',
            'ap_paterno' => 'trabajadors.ap_paterno',
            'ap_materno' => 'trabajadors.ap_materno',
            'ci' => 'trabajadors.ci',
            'tipo' => 'ingresos.tipo',
            'area' => 'areas.nombre',
            'observacion' => 'ingresos.observacion',
        ], 'fecha', 'desc');

        TableQuery::applySort($query, $sort, 'ingresos.id', 'desc');

        $perPage = TableQuery::perPage($request);
        $ingresos = $query->paginate($perPage)->withQueryString();

        $areas = Area::where('activo', true)->orderBy('nombre')->get();
        $trabajadores = Trabajador::where('activo', true)->orderBy('ap_paterno')->orderBy('nombre')->get();

        return view('reportes.ingresos', compact(
            'ingresos',
            'stats',
            'sort',
            'perPage',
            'fechaInicio',
            'fechaFin',
            'areas',
            'trabajadores'
        ));
    }

    public function incidentes(Request $request)
    {
        $query = $this->consultaIncidentes($request);

        $allStatsRows = (clone $query)->get(['incidentes.id', 'incidentes.estado', 'incidentes.gravedad']);
        $stats = [
            'total' => $allStatsRows->count(),
            'pendientes' => $allStatsRows->where('estado', 'pendiente')->count(),
            'en_proceso' => $allStatsRows->where('estado', 'en_proceso')->count(),
            'completados' => $allStatsRows->where('estado', 'completado')->count(),
            'criticos' => $allStatsRows->where('gravedad', 'critica')->count(),
            'altos' => $allStatsRows->where('gravedad', 'alta')->count(),
        ];

        $sort = TableQuery::sort($request, [
            'id' => 'incidentes.id',
            'fecha' => 'raw:COALESCE(incidentes.fecha_reporte, incidentes.created_at)',
            'nombre' => 'trabajadors.nombre',
            'ap_paterno' => 'trabajadors.ap_paterno',
            'ap_materno' => 'trabajadors.ap_materno',
            'ci' => 'trabajadors.ci',
            'gravedad' => 'incidentes.gravedad',
            'estado' => 'incidentes.estado',
        ], 'fecha', 'desc');

        TableQuery::applySort($query, $sort, 'incidentes.id', 'desc');

        $perPage = TableQuery::perPage($request);
        $incidentes = $query->paginate($perPage)->withQueryString();

        return view('reportes.incidentes', compact('incidentes', 'stats', 'sort', 'perPage'));
    }

    public function sensores(Request $request)
    {
        $sensorData = $this->firebaseService->getSensorData();
        $perPage = TableQuery::perPage($request);

        $sort = TableQuery::sort($request, [
            'id' => 'id',
            'tipo' => 'tipo',
            'area' => 'area',
            'activo' => 'activo',
            'ultima_lectura' => 'ultima_lectura',
            'alertas_count' => 'alertas_count',
        ], 'id', 'asc');

        if (!$sensorData) {
            return view('reportes.sensores', [
                'sensores' => TableQuery::paginateCollection(collect(), $request, $perPage),
                'stats' => ['total' => 0, 'activos' => 0, 'alertas' => 0],
                'sort' => $sort,
                'perPage' => $perPage,
            ]);
        }

        $sensores = collect();
        $stats = ['total' => 0, 'activos' => 0, 'alertas' => 0];

        foreach ($sensorData as $sensorId => $sensor) {
            $sensores->push([
                'id' => $sensorId,
                'tipo' => $sensor['tipo'] ?? 'desconocido',
                'area' => $sensor['area'] ?? 'Sin área',
                'activo' => $sensor['activo'] ?? false,
                'ultima_lectura' => $sensor['ultima_lectura'] ?? null,
                'alertas_count' => isset($sensor['alertas']) ? count($sensor['alertas']) : 0,
                'datos' => $this->extractSensorData($sensor),
            ]);

            $stats['total']++;
            if ($sensor['activo'] ?? false) {
                $stats['activos']++;
            }
            if (isset($sensor['alertas'])) {
                $stats['alertas'] += count($sensor['alertas']);
            }
        }

        if ($request->filled('tipo')) {
            $sensores = $sensores->where('tipo', $request->tipo);
        }

        if ($request->filled('estado')) {
            $estado = $request->estado === 'activo';
            $sensores = $sensores->where('activo', $estado);
        }

        if ($request->filled('q')) {
            $needle = mb_strtolower(trim((string) $request->input('q')), 'UTF-8');
            $sensores = $sensores->filter(function ($s) use ($needle) {
                $haystack = mb_strtolower(
                    ($s['id'] ?? '') . ' ' . ($s['tipo'] ?? '') . ' ' . ($s['area'] ?? ''),
                    'UTF-8'
                );
                return str_contains($haystack, $needle);
            });
        }

        $sensores = TableQuery::sortCollection($sensores, $sort['key'], $sort['dir'], [
            'id' => fn ($s) => (string) ($s['id'] ?? ''),
            'tipo' => fn ($s) => (string) ($s['tipo'] ?? ''),
            'area' => fn ($s) => (string) ($s['area'] ?? ''),
            'activo' => fn ($s) => ($s['activo'] ?? false) ? 1 : 0,
            'ultima_lectura' => fn ($s) => (string) ($s['ultima_lectura'] ?? ''),
            'alertas_count' => fn ($s) => (int) ($s['alertas_count'] ?? 0),
        ]);

        $sensores = TableQuery::paginateCollection($sensores, $request, $perPage);

        return view('reportes.sensores', compact('sensores', 'stats', 'sort', 'perPage'));
    }

    public function completo(Request $request)
    {
        $fechaInicio = $request->get('fecha_inicio', now()->startOfMonth()->format('Y-m-d'));
        $fechaFin = $request->get('fecha_fin', now()->endOfMonth()->format('Y-m-d'));

        $stats = [
            'periodo' => ['inicio' => $fechaInicio, 'fin' => $fechaFin],
            'trabajadores' => [
                'total' => Trabajador::where('activo', true)->count(),
                'nuevos_mes' => Trabajador::whereBetween('created_at', [$fechaInicio . ' 00:00:00', $fechaFin . ' 23:59:59'])->count(),
            ],
            'ingresos' => [
                'total' => Ingreso::whereBetween('registrado_en', [$fechaInicio . ' 00:00:00', $fechaFin . ' 23:59:59'])->count(),
                'ingresos' => Ingreso::where('tipo', 'ingreso')->whereBetween('registrado_en', [$fechaInicio . ' 00:00:00', $fechaFin . ' 23:59:59'])->count(),
                'salidas' => Ingreso::where('tipo', 'salida')->whereBetween('registrado_en', [$fechaInicio . ' 00:00:00', $fechaFin . ' 23:59:59'])->count(),
            ],
            'incidentes' => [
                'total' => Incidente::whereBetween('created_at', [$fechaInicio . ' 00:00:00', $fechaFin . ' 23:59:59'])->count(),
                'pendientes' => Incidente::where('estado', 'pendiente')->count(),
                'criticos' => Incidente::where('gravedad', 'critica')->whereBetween('created_at', [$fechaInicio . ' 00:00:00', $fechaFin . ' 23:59:59'])->count(),
            ],
        ];

        $sensorData = $this->firebaseService->getSensorData();
        $stats['sensores'] = $this->calculateSensorStats($sensorData);

        // Tabla 1: Ingresos paginados y ordenables
        $ingSort = TableQuery::sort($request, [
            'fecha' => 'ingresos.registrado_en',
            'nombre' => 'trabajadors.nombre',
            'ap_paterno' => 'trabajadors.ap_paterno',
            'ap_materno' => 'trabajadors.ap_materno',
            'ci' => 'trabajadors.ci',
            'tipo' => 'ingresos.tipo',
            'area' => 'areas.nombre',
        ], 'fecha', 'desc', 'ing_sort', 'ing_dir');

        $ingPerPage = TableQuery::perPage($request, 'ing_per_page');
        $ingQuery = Ingreso::with(['trabajador', 'area'])
            ->leftJoin('trabajadors', 'ingresos.trabajador_id', '=', 'trabajadors.id')
            ->leftJoin('areas', 'ingresos.area_id', '=', 'areas.id')
            ->select('ingresos.*')
            ->whereBetween('ingresos.registrado_en', [$fechaInicio . ' 00:00:00', $fechaFin . ' 23:59:59']);

        if ($request->filled('ing_q')) {
            TableQuery::applySearch($ingQuery, $request->input('ing_q'), [
                'trabajadors.nombre',
                'trabajadors.ap_paterno',
                'trabajadors.ap_materno',
                'trabajadors.ci',
                'areas.nombre',
                'ingresos.tipo',
            ]);
        }

        TableQuery::applySort($ingQuery, $ingSort, 'ingresos.id', 'desc');
        $ingresosPaginados = $ingQuery->paginate($ingPerPage, ['*'], 'ing_page')->withQueryString();

        // Tabla 2: Incidentes paginados y ordenables
        $incSort = TableQuery::sort($request, [
            'fecha' => 'raw:COALESCE(incidentes.fecha_reporte, incidentes.created_at)',
            'nombre' => 'trabajadors.nombre',
            'ap_paterno' => 'trabajadors.ap_paterno',
            'ap_materno' => 'trabajadors.ap_materno',
            'ci' => 'trabajadors.ci',
            'gravedad' => 'incidentes.gravedad',
            'estado' => 'incidentes.estado',
        ], 'fecha', 'desc', 'inc_sort', 'inc_dir');

        $incPerPage = TableQuery::perPage($request, 'inc_per_page');
        $incQuery = Incidente::with('trabajador')
            ->leftJoin('trabajadors', 'incidentes.trabajador_id', '=', 'trabajadors.id')
            ->select('incidentes.*')
            ->whereRaw('COALESCE(incidentes.fecha_reporte, incidentes.created_at) BETWEEN ? AND ?', [
                $fechaInicio . ' 00:00:00',
                $fechaFin . ' 23:59:59',
            ]);

        if ($request->filled('inc_q')) {
            TableQuery::applySearch($incQuery, $request->input('inc_q'), [
                'trabajadors.nombre',
                'trabajadors.ap_paterno',
                'trabajadors.ap_materno',
                'trabajadors.ci',
                'incidentes.gravedad',
                'incidentes.estado',
                'incidentes.descripcion',
            ]);
        }

        TableQuery::applySort($incQuery, $incSort, 'incidentes.id', 'desc');
        $incidentesPaginados = $incQuery->paginate($incPerPage, ['*'], 'inc_page')->withQueryString();

        $actividad = [
            'ingresos_recientes' => $ingresosPaginados,
            'incidentes_recientes' => $incidentesPaginados,
        ];

        return view('reportes.completo', compact(
            'stats',
            'actividad',
            'fechaInicio',
            'fechaFin',
            'ingSort',
            'incSort',
            'ingPerPage',
            'incPerPage'
        ));
    }

    private function calculateSensorStats($sensorData)
    {
        if (!$sensorData) {
            return ['total' => 0, 'activos' => 0, 'alertas' => 0, 'tipos' => []];
        }

        $stats = ['total' => 0, 'activos' => 0, 'alertas' => 0, 'tipos' => []];

        foreach ($sensorData as $sensor) {
            $stats['total']++;
            if ($sensor['activo'] ?? false) {
                $stats['activos']++;
            }

            if (isset($sensor['alertas'])) {
                $stats['alertas'] += count($sensor['alertas']);
            }

            $tipo = $sensor['tipo'] ?? 'desconocido';
            if (!isset($stats['tipos'][$tipo])) {
                $stats['tipos'][$tipo] = 0;
            }
            $stats['tipos'][$tipo]++;
        }

        return $stats;
    }

    private function extractSensorData($sensor)
    {
        $data = [];

        switch ($sensor['tipo'] ?? null) {
            case 'movimiento_tierra':
                $data = [
                    'movimiento' => $sensor['movimiento'] ?? null,
                    'aceleracion' => $sensor['aceleracion'] ?? null,
                ];
                break;
            case 'gases_toxicos':
                $data = [
                    'co' => $sensor['co'] ?? null,
                    'co2' => $sensor['co2'] ?? null,
                    'metano' => $sensor['metano'] ?? null,
                    'oxigeno' => $sensor['oxigeno'] ?? null,
                ];
                break;
            case 'signos_vitales':
                $data = [
                    'frecuencia_cardiaca' => $sensor['frecuencia_cardiaca'] ?? null,
                    'temperatura_corporal' => $sensor['temperatura_corporal'] ?? null,
                    'saturacion_oxigeno' => $sensor['saturacion_oxigeno'] ?? null,
                    'presion_arterial' => $sensor['presion_arterial'] ?? null,
                ];
                break;
        }

        return array_filter($data, function ($value) {
            return $value !== null;
        });
    }

    public function ingresosPDF(Request $request)
    {
        $fechaInicio = $request->get('fecha_inicio', now()->startOfMonth()->format('Y-m-d'));
        $fechaFin = $request->get('fecha_fin', now()->endOfMonth()->format('Y-m-d'));

        $ingresos = $this->consultaIngresos($request, $fechaInicio, $fechaFin)
            ->orderBy('ingresos.registrado_en', 'desc')
            ->get();

        $stats = [
            'total_registros' => $ingresos->count(),
            'ingresos' => $ingresos->where('tipo', 'ingreso')->count(),
            'salidas' => $ingresos->where('tipo', 'salida')->count(),
            'trabajadores_unicos' => $ingresos->pluck('trabajador_id')->unique()->count(),
            'periodo' => ['inicio' => $fechaInicio, 'fin' => $fechaFin],
        ];

        $pdf = PDF::loadView('reportes.pdf.ingresos', compact('ingresos', 'stats'));
        return $pdf->download('reporte-ingresos-' . $fechaInicio . '-a-' . $fechaFin . '.pdf');
    }

    public function incidentesPDF(Request $request)
    {
        $incidentes = $this->consultaIncidentes($request)
            ->orderByRaw('COALESCE(incidentes.fecha_reporte, incidentes.created_at) DESC')
            ->get();

        $stats = [
            'total' => $incidentes->count(),
            'pendientes' => $incidentes->where('estado', 'pendiente')->count(),
            'en_proceso' => $incidentes->where('estado', 'en_proceso')->count(),
            'completados' => $incidentes->where('estado', 'completado')->count(),
            'criticos' => $incidentes->where('gravedad', 'critica')->count(),
            'altos' => $incidentes->where('gravedad', 'alta')->count(),
        ];

        $pdf = PDF::loadView('reportes.pdf.incidentes', compact('incidentes', 'stats'));
        return $pdf->download('reporte-incidentes-' . now()->format('Y-m-d') . '.pdf');
    }

    public function trabajadores(Request $request)
    {
        $sort = TableQuery::sort($request, [
            'id' => 'trabajadors.id',
            'nombre' => 'trabajadors.nombre',
            'ap_paterno' => 'trabajadors.ap_paterno',
            'ap_materno' => 'trabajadors.ap_materno',
            'ci' => 'trabajadors.ci',
            'area' => 'areas.nombre',
            'cargo' => 'cargos.nombre',
            'fecha' => 'trabajadors.created_at',
            'estado' => 'trabajadors.activo',
        ], 'ap_paterno', 'asc');

        $query = $this->consultaTrabajadores($request, $sort);

        $allStatsRows = (clone $query)->get(['trabajadors.id', 'trabajadors.activo', 'trabajadors.user_id']);
        $stats = [
            'total' => $allStatsRows->count(),
            'activos' => $allStatsRows->where('activo', true)->count(),
            'inactivos' => $allStatsRows->where('activo', false)->count(),
            'con_usuario' => $allStatsRows->whereNotNull('user_id')->count(),
        ];

        $perPage = TableQuery::perPage($request);
        $trabajadores = $query->paginate($perPage)->withQueryString();

        $areas = Area::where('activo', true)->orderBy('nombre')->get();

        return view('reportes.trabajadores', compact('trabajadores', 'stats', 'areas', 'sort', 'perPage'));
    }

    public function trabajadoresPDF(Request $request)
    {
        $trabajadores = $this->consultaTrabajadores($request)->get();

        $stats = [
            'total' => $trabajadores->count(),
            'activos' => $trabajadores->where('activo', true)->count(),
            'inactivos' => $trabajadores->where('activo', false)->count(),
            'con_usuario' => $trabajadores->whereNotNull('user_id')->count(),
        ];

        $pdf = PDF::loadView('reportes.pdf.trabajadores', compact('trabajadores', 'stats'));
        return $pdf->download('reporte-trabajadores-' . now()->format('Y-m-d') . '.pdf');
    }

    private function consultaIngresos(Request $request, string $fechaInicio, string $fechaFin)
    {
        $query = Ingreso::with(['trabajador.area', 'trabajador.cargo', 'area'])
            ->leftJoin('trabajadors', 'ingresos.trabajador_id', '=', 'trabajadors.id')
            ->leftJoin('areas', 'ingresos.area_id', '=', 'areas.id')
            ->select('ingresos.*')
            ->whereBetween('ingresos.registrado_en', [$fechaInicio . ' 00:00:00', $fechaFin . ' 23:59:59']);

        if ($request->filled('area_id')) {
            $query->where('ingresos.area_id', $request->area_id);
        }

        if ($request->filled('trabajador_id')) {
            $query->where('ingresos.trabajador_id', $request->trabajador_id);
        }

        if ($request->filled('q')) {
            TableQuery::applySearch(
                $query,
                $request->input('q'),
                [
                    'trabajadors.nombre',
                    'trabajadors.ap_paterno',
                    'trabajadors.ap_materno',
                    'trabajadors.ci',
                    'areas.nombre',
                    'ingresos.tipo',
                    'ingresos.observacion',
                ],
                [
                    "COALESCE(trabajadors.nombre, '') || ' ' || COALESCE(trabajadors.ap_paterno, '') || ' ' || COALESCE(trabajadors.ap_materno, '')",
                ]
            );
        }

        return $query;
    }

    private function consultaIncidentes(Request $request)
    {
        $query = Incidente::with(['trabajador.area', 'trabajador.cargo'])
            ->leftJoin('trabajadors', 'incidentes.trabajador_id', '=', 'trabajadors.id')
            ->select('incidentes.*');

        if ($request->filled('estado')) {
            $query->where('incidentes.estado', $request->estado);
        }

        if ($request->filled('gravedad')) {
            $query->where('incidentes.gravedad', $request->gravedad);
        }

        if ($request->filled('fecha_inicio') && $request->filled('fecha_fin')) {
            $query->whereRaw('COALESCE(incidentes.fecha_reporte, incidentes.created_at) BETWEEN ? AND ?', [
                $request->fecha_inicio . ' 00:00:00',
                $request->fecha_fin . ' 23:59:59',
            ]);
        }

        if ($request->filled('q')) {
            TableQuery::applySearch(
                $query,
                $request->input('q'),
                [
                    'trabajadors.nombre',
                    'trabajadors.ap_paterno',
                    'trabajadors.ap_materno',
                    'trabajadors.ci',
                    'incidentes.descripcion',
                    'incidentes.estado',
                    'incidentes.gravedad',
                ],
                [
                    "COALESCE(trabajadors.nombre, '') || ' ' || COALESCE(trabajadors.ap_paterno, '') || ' ' || COALESCE(trabajadors.ap_materno, '')",
                ]
            );
        }

        return $query;
    }

    /**
     * Consulta base del reporte de trabajadores (con filtros opcionales).
     */
    private function consultaTrabajadores(Request $request, ?array $sort = null)
    {
        $query = Trabajador::with(['cargo', 'area', 'user'])
            ->leftJoin('areas', 'trabajadors.area_id', '=', 'areas.id')
            ->leftJoin('cargos', 'trabajadors.cargo_id', '=', 'cargos.id')
            ->select('trabajadors.*');

        if ($request->filled('q')) {
            TableQuery::applySearch(
                $query,
                $request->input('q'),
                [
                    'trabajadors.nombre',
                    'trabajadors.ap_paterno',
                    'trabajadors.ap_materno',
                    'trabajadors.ci',
                    'trabajadors.n_ficha',
                    'trabajadors.pin',
                    'areas.nombre',
                    'cargos.nombre',
                ],
                [
                    "COALESCE(trabajadors.nombre, '') || ' ' || COALESCE(trabajadors.ap_paterno, '') || ' ' || COALESCE(trabajadors.ap_materno, '')",
                ]
            );
        }

        if ($request->filled('area_id')) {
            $query->where('trabajadors.area_id', $request->area_id);
        }

        if ($request->filled('estado')) {
            $query->where('trabajadors.activo', $request->estado === 'activo');
        }

        if ($sort) {
            return TableQuery::applySort($query, $sort, 'trabajadors.id', 'desc');
        }

        return $query->orderBy('trabajadors.ap_paterno')
            ->orderBy('trabajadors.ap_materno')
            ->orderBy('trabajadors.nombre');
    }

    public function completoPDF(Request $request)
    {
        $fechaInicio = $request->get('fecha_inicio', now()->startOfMonth()->format('Y-m-d'));
        $fechaFin = $request->get('fecha_fin', now()->endOfMonth()->format('Y-m-d'));

        $stats = [
            'periodo' => ['inicio' => $fechaInicio, 'fin' => $fechaFin],
            'trabajadores' => [
                'total' => Trabajador::where('activo', true)->count(),
                'nuevos_mes' => Trabajador::whereBetween('created_at', [$fechaInicio . ' 00:00:00', $fechaFin . ' 23:59:59'])->count(),
            ],
            'ingresos' => [
                'total' => Ingreso::whereBetween('registrado_en', [$fechaInicio . ' 00:00:00', $fechaFin . ' 23:59:59'])->count(),
                'ingresos' => Ingreso::where('tipo', 'ingreso')->whereBetween('registrado_en', [$fechaInicio . ' 00:00:00', $fechaFin . ' 23:59:59'])->count(),
                'salidas' => Ingreso::where('tipo', 'salida')->whereBetween('registrado_en', [$fechaInicio . ' 00:00:00', $fechaFin . ' 23:59:59'])->count(),
            ],
            'incidentes' => [
                'total' => Incidente::whereBetween('created_at', [$fechaInicio . ' 00:00:00', $fechaFin . ' 23:59:59'])->count(),
                'pendientes' => Incidente::where('estado', 'pendiente')->count(),
                'criticos' => Incidente::where('gravedad', 'critica')->whereBetween('created_at', [$fechaInicio . ' 00:00:00', $fechaFin . ' 23:59:59'])->count(),
            ],
        ];

        $sensorData = $this->firebaseService->getSensorData();
        $stats['sensores'] = $this->calculateSensorStats($sensorData);

        $actividad = [
            'ingresos_recientes' => Ingreso::with('trabajador')->orderBy('registrado_en', 'desc')->limit(10)->get(),
            'incidentes_recientes' => Incidente::with('trabajador')->orderBy('created_at', 'desc')->limit(10)->get(),
        ];

        $pdf = PDF::loadView('reportes.pdf.completo', compact('stats', 'actividad'));
        return $pdf->download('reporte-completo-' . $fechaInicio . '-a-' . $fechaFin . '.pdf');
    }
}
