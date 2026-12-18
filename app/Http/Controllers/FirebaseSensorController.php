<?php

namespace App\Http\Controllers;

use App\Services\FirebaseService;
use App\Models\Sensor;
use App\Support\TableQuery;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;

class FirebaseSensorController extends Controller
{
    protected $firebaseService;

    public function __construct(FirebaseService $firebaseService)
    {
        $this->firebaseService = $firebaseService;
    }

    /**
     * Mostrar dashboard de sensores Firebase
     */
    public function index()
    {
        $sensorData = $this->firebaseService->getSensorData();
        $activeSensors = $this->firebaseService->getActiveSensors();

        // Estadísticas
        $totalSensors = count($activeSensors);
        $totalReadings = 0;
        $alerts = 0;

        if ($sensorData) {
            foreach ($sensorData as $sensorId => $sensor) {
                if (isset($sensor['lecturas'])) {
                    $totalReadings += count($sensor['lecturas']);
                }
                if (isset($sensor['alertas'])) {
                    $alerts += count($sensor['alertas']);
                }
            }
        }

        return view('firebase-sensors.index', compact(
            'sensorData',
            'activeSensors',
            'totalSensors',
            'totalReadings',
            'alerts'
        ));
    }

    /**
     * Mostrar detalles de un sensor específico
     */
    public function show($sensorId)
    {
        $sensor = $this->firebaseService->getSensorById($sensorId);
        $recentReadings = $this->firebaseService->getRecentReadings($sensorId);

        if (!$sensor) {
            abort(404, 'Sensor no encontrado');
        }

        return view('firebase-sensors.show', compact('sensor', 'sensorId', 'recentReadings'));
    }

    /**
     * API endpoint para obtener datos de sensores
     */
    public function apiData(Request $request): JsonResponse
    {
        $sensorData = $this->firebaseService->getSensorData();

        return response()->json([
            'success' => true,
            'data' => $sensorData,
            'timestamp' => now()->toISOString()
        ]);
    }

    /**
     * Dashboard de sensores para admins
     */
    public function dashboard(Request $request)
    {
        $sensorData = $this->firebaseService->getSensorData();
        $activeSensorsData = $this->firebaseService->getActiveSensors();
        $activeSensorsAll = array_keys($activeSensorsData);

        // Estadísticas globales
        $totalSensors = count($activeSensorsAll);
        $totalReadings = 0;
        $alerts = 0;
        $avgTemperature = null;
        $avgHumidity = null;
        $temperatureCount = 0;
        $humidityCount = 0;
        $temperatureTotal = 0;
        $humidityTotal = 0;

        if ($sensorData) {
            foreach ($sensorData as $sensorId => $sensor) {
                if (isset($sensor['lecturas'])) {
                    $totalReadings += count($sensor['lecturas']);
                    foreach ($sensor['lecturas'] as $reading) {
                        if (isset($reading['temperatura'])) {
                            $temperatureTotal += (float) $reading['temperatura'];
                            $temperatureCount++;
                        }
                        if (isset($reading['humedad'])) {
                            $humidityTotal += (float) $reading['humedad'];
                            $humidityCount++;
                        }
                    }
                }
                if (isset($sensor['alertas'])) {
                    $alerts += count($sensor['alertas']);
                }
            }
        }

        if ($temperatureCount > 0) $avgTemperature = $temperatureTotal / $temperatureCount;
        if ($humidityCount > 0) $avgHumidity = $humidityTotal / $humidityCount;

        $esp32Mac = config('esp32.mac', '00:4B:12:35:3E:00');
        $telemetrySvc = app(\App\Services\Esp32TelemetryService::class);
        // Consultar únicamente las lecturas de gases tóxicos por defecto, con filtros opcionales de fecha/hora/dispositivo
        $selectedDevice = $request->input('esp32_device', config('esp32.device_id', 'esp32_gases_01'));
        $esp32Query = $selectedDevice === 'all'
            ? \App\Models\SensorData::query()->whereIn('device_id', [config('esp32.device_id', 'esp32_gases_01'), config('esp32.vital_device_id', 'esp32_signos_01')])
            : $telemetrySvc->latestTelemetryQuery($selectedDevice);

        if ($request->filled('fecha_desde')) {
            $esp32Query->where('recibido_en', '>=', \Carbon\Carbon::parse($request->input('fecha_desde')));
        }
        if ($request->filled('fecha_hasta')) {
            $esp32Query->where('recibido_en', '<=', \Carbon\Carbon::parse($request->input('fecha_hasta')));
        }

        $esp32Sort = TableQuery::sort($request, [
            'id' => 'id',
            'created_at' => 'created_at',
        ], 'created_at', 'desc', 'esp32_sort', 'esp32_dir');
        TableQuery::applySort($esp32Query, $esp32Sort, 'id', 'desc');
        $esp32Lecturas = $esp32Query
            ->paginate(TableQuery::perPage($request, 'esp32_per_page'), ['*'], 'esp32_page')
            ->withQueryString();

        $vitalLecturas = $telemetrySvc->latestTelemetryQuery(config('esp32.vital_device_id', 'esp32_signos_01'))
            ->paginate(10, ['*'], 'vital_page')
            ->withQueryString();

        $esp32Ip = $telemetrySvc->getServerIp();

        $localQuery = \App\Models\Sensor::with('area');
        $localSort = TableQuery::sort($request, [
            'id' => 'id',
            'device_id' => 'device_id',
            'nombre' => 'nombre',
            'estado' => 'estado',
            'created_at' => 'created_at',
        ], 'created_at', 'desc', 'local_sort', 'local_dir');
        TableQuery::applySort($localQuery, $localSort, 'id', 'desc');
        $localSensores = $localQuery
            ->paginate(TableQuery::perPage($request, 'local_per_page'), ['*'], 'local_page')
            ->withQueryString();

        // Sensores Firebase paginados y ordenados en backend
        $fbCollection = collect($activeSensorsAll);
        $fbSort = TableQuery::sort($request, [
            'id' => 'id',
            'tipo' => 'tipo',
            'area' => 'area',
            'ultima_lectura' => 'ultima_lectura',
        ], 'id', 'asc', 'fb_sort', 'fb_dir');

        $fbSorted = TableQuery::sortCollection($fbCollection, $fbSort['key'], $fbSort['dir'], [
            'id' => fn ($id) => (string) $id,
            'tipo' => fn ($id) => (string) ($sensorData[$id]['tipo'] ?? ''),
            'area' => fn ($id) => (string) ($sensorData[$id]['area'] ?? ''),
            'ultima_lectura' => fn ($id) => strtotime((string) ($sensorData[$id]['ultima_lectura'] ?? '')) ?: 0,
        ]);
        $activeSensors = TableQuery::paginateCollection(
            $fbSorted,
            $request,
            TableQuery::perPage($request, 'fb_per_page'),
            'fb_page'
        );

        $areas = \App\Models\Area::orderBy('nombre')->get();

        return view('sensor-dashboard', compact(
            'sensorData',
            'activeSensors',
            'totalSensors',
            'totalReadings',
            'alerts',
            'avgTemperature',
            'avgHumidity',
            'esp32Lecturas',
            'vitalLecturas',
            'esp32Ip',
            'esp32Mac',
            'localSensores',
            'areas',
            'esp32Sort',
            'localSort',
            'fbSort'
        ));
    }

    /**
     * Mostrar formulario para crear sensor
     */
    public function create()
    {
        return view('firebase-sensors.create');
    }

    /**
     * Guardar nuevo sensor en Firebase
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'sensor_id' => ['required', 'string', 'max:100', 'alpha_dash', Rule::unique('sensors', 'device_id')],
            'tipo' => 'required|in:movimiento_tierra,gases_toxicos,signos_vitales',
            'area_id' => 'required|integer|exists:areas,id',
        ]);

        $area = \App\Models\Area::findOrFail($data['area_id']);

        $sensorData = [
            'activo' => true,
            'tipo' => $data['tipo'],
            'area' => $area->nombre,
            'lecturas' => [],
        ];

        // Registrar únicamente metadatos; las mediciones llegan del dispositivo real.
        $localSensor = Sensor::create([
            'device_id' => $data['sensor_id'],
            'nombre' => $data['sensor_id'],
            'area_id' => $area->id,
            'activo' => true,
            'estado' => 'activo',
        ]);

        // Crear el registro remoto sin fabricar una lectura.
        $firebaseSuccess = $this->firebaseService->sendSensorData($data['sensor_id'], $sensorData);

        $message = 'Sensor creado exitosamente en el sistema local';
        $type = 'success';

        if ($firebaseSuccess) {
            $message = 'Sensor registrado en Firebase y en el sistema local; aún no tiene lecturas recibidas.';
        } else {
            $message .= ' (Firebase no disponible, funciona solo localmente)';
            $type = 'warning';
        }

        // Registrar en auditoría
        \App\Helpers\AuditLogger::log(
            'CREAR_SENSOR',
            'sensors',
            $localSensor->id,
            "Sensor {$data['sensor_id']} de tipo {$data['tipo']} registrado en área {$area->nombre}"
        );

        return redirect()->route('sensor-dashboard')->with($type, $message);
    }

    /**
     * API endpoint para datos de un sensor específico
     */
    public function apiSensorData($sensorId): JsonResponse
    {
        $sensor = $this->firebaseService->getSensorById($sensorId);
        $readings = $this->firebaseService->getRecentReadings($sensorId);

        return response()->json([
            'success' => true,
            'sensor' => $sensor,
            'readings' => $readings,
            'timestamp' => now()->toISOString()
        ]);
    }
}
