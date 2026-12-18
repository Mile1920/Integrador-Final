<?php

namespace App\Services;

use App\Models\MlAnalysis;
use App\Models\MlAnalysisRun;
use App\Models\Sensor;
use App\Models\SensorData;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class MachineLearningService
{
    public const EXPERIMENTAL_SOURCES = [
        'kaggle_landslide_catalog',
        'kaggle_gas_sensor_array',
        'kaggle_worker_vitals',
    ];

    public const SOURCE_LABELS = [
        'kaggle_landslide_catalog' => 'Movimientos de Tierra (NASA / Kaggle)',
        'kaggle_gas_sensor_array' => 'Gases Dinámicos MOX (UCI / Kaggle)',
        'kaggle_worker_vitals' => 'Signos Vitales Trabajador (Salud / Kaggle)',
        'porco_sensors_gases' => 'Sensores Gases ESP32 (Porco Illapa)',
        'porco_sensors_vitals' => 'Sensores Signos Vitales ESP32 (Porco Illapa)',
        'porco_sensors_structural' => 'Sensores Estructurales (Porco Illapa)',
        'porco_sensors_ambient' => 'Sensores Ambientales (Porco Illapa)',
    ];

    private string $baseUrl;
    private ?string $apiKey;
    private ?string $adminToken;
    private int $timeout;
    private bool $autoStart;
    private string $pythonBin;
    private int $startTimeout;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.ml_service.url', 'http://127.0.0.1:8001'), '/');
        $this->apiKey = config('services.ml_service.api_key');
        $this->adminToken = config('services.ml_service.admin_token');
        $this->timeout = max(3, (int) config('services.ml_service.timeout', 15));
        $this->autoStart = (bool) config('services.ml_service.auto_start', true);
        $this->pythonBin = (string) config('services.ml_service.python_bin', '');
        $this->startTimeout = max(5, (int) config('services.ml_service.start_timeout', 12));
    }

    private function headers(?string $userRole = null, bool $includeAdmin = false): array
    {
        $headers = ['Accept' => 'application/json'];
        if (!empty($this->apiKey)) {
            $headers['X-ML-API-KEY'] = $this->apiKey;
        }
        if ($includeAdmin && !empty($this->adminToken)) {
            $headers['X-ML-ADMIN-TOKEN'] = $this->adminToken;
        }
        if ($userRole !== null) {
            $headers['X-USER-ROLE'] = $userRole;
        }
        return $headers;
    }

    public function health(): array
    {
        try {
            $response = Http::timeout(2)->acceptJson()->get("{$this->baseUrl}/health");
            if ($response->successful()) {
                Cache::forget('ml_service_starting_at');
                return [
                    'online' => true,
                    'state' => 'connected',
                    'label' => 'Conectado',
                    'data' => $response->json(),
                    'error' => null,
                ];
            }
            return [
                'online' => false,
                'state' => 'error',
                'label' => 'Error de comunicación',
                'data' => null,
                'error' => "HTTP {$response->status()}",
            ];
        } catch (Throwable $e) {
            return [
                'online' => false,
                'state' => 'disconnected',
                'label' => 'Desconectado',
                'data' => null,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function statusWithAutoStart(bool $triggerStart = true): array
    {
        $health = $this->health();
        if ($health['online']) {
            return $health;
        }

        if (!$this->autoStart || app()->runningUnitTests()) {
            return $health;
        }

        $startingAt = Cache::get('ml_service_starting_at');
        if ($startingAt && now()->diffInSeconds($startingAt) < $this->startTimeout) {
            return [
                'online' => false,
                'state' => 'starting',
                'label' => 'Iniciando servicio',
                'data' => null,
                'error' => null,
                'retry_after_ms' => 2000,
            ];
        }

        if (!$triggerStart) {
            return $health;
        }

        return $this->startAsync();
    }

    public function ensureRunning(int $maxWaitSeconds = 8): bool
    {
        if (app()->runningUnitTests() || !$this->autoStart) {
            return true;
        }

        $status = $this->statusWithAutoStart(true);
        if ($status['online']) {
            return true;
        }
        if (($status['state'] ?? '') !== 'starting') {
            return false;
        }

        $deadline = microtime(true) + max(2, $maxWaitSeconds);
        while (microtime(true) < $deadline) {
            usleep(500000);
            $check = $this->health();
            if ($check['online']) {
                return true;
            }
        }

        return false;
    }

    public function startAsync(): array
    {
        $lock = Cache::lock('ml_service_start_lock', 15);
        if (!$lock->get()) {
            return [
                'online' => false,
                'state' => 'starting',
                'label' => 'Iniciando servicio',
                'data' => null,
                'error' => null,
                'retry_after_ms' => 2000,
            ];
        }

        try {
            $recheck = $this->health();
            if ($recheck['online']) {
                return $recheck;
            }

            $parts = parse_url($this->baseUrl);
            $host = $parts['host'] ?? '127.0.0.1';
            $port = (int) ($parts['port'] ?? 8001);

            if (!in_array($host, ['127.0.0.1', 'localhost', '::1'], true)) {
                return [
                    'online' => false,
                    'state' => 'disconnected',
                    'label' => 'Desconectado',
                    'data' => null,
                    'error' => "El servicio ML remoto ({$this->baseUrl}) no responde.",
                ];
            }

            if ($this->isPortOpen($host, $port)) {
                return [
                    'online' => false,
                    'state' => 'error',
                    'label' => 'Error de comunicación',
                    'data' => null,
                    'error' => "El puerto {$port} está ocupado pero /health no responde.",
                ];
            }

            $python = $this->resolvePythonBinary();
            if ($python === null) {
                return [
                    'online' => false,
                    'state' => 'error',
                    'label' => 'Error de comunicación',
                    'data' => null,
                    'error' => 'No se encontró un ejecutable de Python válido para iniciar el servicio ML.',
                ];
            }

            $depsCheck = $this->checkPythonDependencies($python);
            if ($depsCheck !== true) {
                return [
                    'online' => false,
                    'state' => 'error',
                    'label' => 'Error de comunicación',
                    'data' => null,
                    'error' => $depsCheck,
                ];
            }

            $mlDir = base_path('machine_learning');
            $logPath = storage_path('logs/ml_service.log');

            if (DIRECTORY_SEPARATOR === '\\') {
                $userSite = $this->resolveWindowsUserSitePackages($python);
                $envPrefix = $userSite !== null ? 'set "PYTHONPATH=' . $userSite . ';%PYTHONPATH%" && ' : '';
                $cmd = sprintf(
                    'start "MinaPorcoML" /B cmd /c "%scd /d %s && %s -m uvicorn api.main:app --host %s --port %d >> %s 2>&1"',
                    $envPrefix,
                    escapeshellarg($mlDir),
                    escapeshellarg($python),
                    $host,
                    $port,
                    $logPath ? escapeshellarg($logPath) : ''
                );
                $handle = @popen($cmd, 'r');
                if ($handle !== false) {
                    @pclose($handle);
                }
            } else {
                $cmd = sprintf(
                    'cd %s && nohup %s -m uvicorn api.main:app --host %s --port %d >> %s 2>&1 &',
                    escapeshellarg($mlDir),
                    escapeshellarg($python),
                    escapeshellarg($host),
                    $port,
                    escapeshellarg($logPath)
                );
                @exec($cmd);
            }

            Cache::put('ml_service_starting_at', now(), 30);
            Log::info('[ML] Inicio automático de Uvicorn disparado en segundo plano', [
                'url' => $this->baseUrl,
                'python' => $python,
            ]);

            return [
                'online' => false,
                'state' => 'starting',
                'label' => 'Iniciando servicio',
                'data' => null,
                'error' => null,
                'retry_after_ms' => 2000,
            ];
        } catch (Throwable $e) {
            Log::error('[ML] Error al iniciar automáticamente el servicio Python', ['error' => $e->getMessage()]);
            return [
                'online' => false,
                'state' => 'error',
                'label' => 'Error de comunicación',
                'data' => null,
                'error' => $e->getMessage(),
            ];
        } finally {
            optional($lock)->release();
        }
    }

    private function isPortOpen(string $host, int $port): bool
    {
        $conn = @fsockopen($host, $port, $errno, $errstr, 0.4);
        if (is_resource($conn)) {
            @fclose($conn);
            return true;
        }
        return false;
    }

    private function resolvePythonBinary(): ?string
    {
        $candidates = array_filter([
            $this->pythonBin,
            base_path('machine_learning/.venv/Scripts/python.exe'),
            base_path('machine_learning/venv/Scripts/python.exe'),
            base_path('machine_learning/.venv/bin/python'),
            base_path('machine_learning/venv/bin/python'),
            'C:\\Users\\MaiMi\\AppData\\Local\\Programs\\Python\\Python314\\python.exe',
        ]);

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        $whichCmd = DIRECTORY_SEPARATOR === '\\' ? 'where python 2>NUL' : 'command -v python3 || command -v python';
        $output = [];
        @exec($whichCmd, $output);
        if (!empty($output[0]) && is_file(trim($output[0]))) {
            return trim($output[0]);
        }

        return null;
    }

    /**
     * Resuelve el directorio user site-packages en Windows cuando Apache/Laragon
     * ejecuta PHP sin las variables de perfil del usuario (APPDATA/USERPROFILE).
     */
    private function resolveWindowsUserSitePackages(string $python): ?string
    {
        if (DIRECTORY_SEPARATOR !== '\\') {
            return null;
        }
        if (preg_match('#^([A-Za-z]:\\\\Users\\\\[^\\\\]+)\\\\AppData\\\\Local\\\\Programs\\\\Python\\\\(Python\d+)\\\\python\.exe$#i', $python, $m)) {
            $candidate = $m[1] . '\\AppData\\Roaming\\Python\\' . $m[2] . '\\site-packages';
            if (is_dir($candidate)) {
                return $candidate;
            }
        }
        return null;
    }

    private function checkPythonDependencies(string $python): true|string
    {
        $output = [];
        $code = 1;
        $userSite = $this->resolveWindowsUserSitePackages($python);
        $prefix = (DIRECTORY_SEPARATOR === '\\' && $userSite !== null)
            ? 'set "PYTHONPATH=' . $userSite . ';%PYTHONPATH%" && '
            : '';
        @exec($prefix . escapeshellarg($python) . ' -c "import fastapi, uvicorn, sklearn, pandas, numpy, joblib" 2>&1', $output, $code);
        if ($code === 0) {
            return true;
        }

        Log::warning('[ML] Falló verificación de dependencias Python', [
            'python' => $python,
            'user_site' => $userSite,
            'output' => implode("\n", $output),
        ]);

        return 'Faltan dependencias Python (fastapi/uvicorn/scikit-learn) en ' . $python . '. Ejecuta: pip install -r machine_learning/requirements.txt';
    }

    public function modelStatus(): array
    {
        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders($this->headers())
                ->get("{$this->baseUrl}/model/status");

            if ($response->successful()) {
                return ['success' => true, 'data' => $response->json()];
            }

            Log::error('[ML] Error al consultar /model/status', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            return ['success' => false, 'message' => "Error HTTP {$response->status()} del servicio ML."];
        } catch (Throwable $e) {
            Log::error('[ML] Excepción consultando /model/status', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => 'No se pudo conectar con el servicio Python de Machine Learning.'];
        }
    }

    public function analyzeKaggleSample(
        int $limit = 20,
        int $offset = 0,
        ?int $userId = null,
        string $sourceType = 'kaggle_landslide_catalog'
    ): array {
        $this->ensureRunning();
        $t0 = microtime(true);
        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders($this->headers())
                ->post("{$this->baseUrl}/analyze/kaggle-sample", [
                    'source_type' => $sourceType,
                    'limit' => $limit,
                    'offset' => $offset,
                ]);

            if (!$response->successful()) {
                Log::error('[ML] Falló /analyze/kaggle-sample', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return ['success' => false, 'message' => $response->json('detail') ?? "Error HTTP {$response->status()}."];
            }

            $payload = $response->json();
            $stored = $this->persistResults($payload['results'] ?? [], $userId);
            $totalAnalyzed = (int) ($payload['total_analyzed'] ?? 0);
            $anomalyCount = (int) ($payload['anomaly_count'] ?? 0);
            $normalCount = max(0, $totalAnalyzed - $anomalyCount);
            $durationMs = (int) round((microtime(true) - $t0) * 1000);

            $this->logExecutionRun([
                'run_type' => 'analysis',
                'algorithm' => 'IsolationForest',
                'source_type' => $sourceType,
                'origin_scope' => 'kaggle_experimental',
                'user_id' => $userId,
                'total_records' => $totalAnalyzed,
                'normal_count' => $normalCount,
                'anomaly_count' => $anomalyCount,
                'saved_count' => $stored['saved'],
                'duplicate_count' => $stored['duplicates'],
                'anomaly_rate' => $totalAnalyzed > 0 ? round($anomalyCount / $totalAnalyzed, 4) : 0,
                'execution_time_ms' => $durationMs,
                'parameters' => ['limit' => $limit, 'offset' => $offset, 'source_type' => $sourceType],
                'status' => 'COMPLETADO',
                'notes' => 'Ejecución batch sobre dataset experimental ' . (self::SOURCE_LABELS[$sourceType] ?? $sourceType),
            ]);

            return [
                'success' => true,
                'total_analyzed' => $totalAnalyzed,
                'anomaly_count' => $anomalyCount,
                'saved_count' => $stored['saved'],
                'skipped_duplicates' => $stored['duplicates'],
            ];
        } catch (Throwable $e) {
            Log::error('[ML] Excepción en analyzeKaggleSample', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => $this->formatConnectionError($e)];
        }
    }

    public function analyzePorcoGasSensorData(int $limit = 30, ?int $areaId = null, ?int $userId = null): array
    {
        $query = SensorData::query()
            ->where('tipo', 'gases_toxicos')
            ->orderByDesc('id')
            ->limit($limit);

        $rows = $query->get();
        if ($rows->isEmpty()) {
            return ['success' => false, 'message' => 'No existen lecturas de sensores de gases en sensor_data para analizar.'];
        }

        $sensorAreaMap = Sensor::query()
            ->with('area')
            ->whereNotNull('area_id')
            ->get()
            ->keyBy('device_id');

        $records = [];
        $metaByHashIndex = [];
        foreach ($rows as $row) {
            $payload = is_array($row->payload) ? $row->payload : [];
            if (!isset($payload['mq7_co']) && !isset($payload['mq135_aire'])) {
                continue;
            }
            $sensor = $sensorAreaMap->get($row->device_id);
            $resolvedAreaId = $areaId ?? $sensor?->area_id;
            $resolvedAreaName = $sensor?->area?->nombre;

            $mpuDisponible = $row->mpu6050_disponible ?? (array_key_exists('mpu6050_disponible', $payload) ? (bool) $payload['mpu6050_disponible'] : null);
            $mpuActivo = ($mpuDisponible === true);

            $ax = $mpuActivo ? $this->validatedNumeric($row->aceleracion_x_g ?? ($payload['aceleracion_x_g'] ?? null), -32.0, 32.0) : null;
            $ay = $mpuActivo ? $this->validatedNumeric($row->aceleracion_y_g ?? ($payload['aceleracion_y_g'] ?? null), -32.0, 32.0) : null;
            $az = $mpuActivo ? $this->validatedNumeric($row->aceleracion_z_g ?? ($payload['aceleracion_z_g'] ?? null), -32.0, 32.0) : null;
            $gx = $mpuActivo ? $this->validatedNumeric($row->giroscopio_x_dps ?? ($payload['giroscopio_x_dps'] ?? null), -4000.0, 4000.0) : null;
            $gy = $mpuActivo ? $this->validatedNumeric($row->giroscopio_y_dps ?? ($payload['giroscopio_y_dps'] ?? null), -4000.0, 4000.0) : null;
            $gz = $mpuActivo ? $this->validatedNumeric($row->giroscopio_z_dps ?? ($payload['giroscopio_z_dps'] ?? null), -4000.0, 4000.0) : null;
            $vibRaw = $row->vibracion_detectada ?? ($payload['vibracion_detectada'] ?? null);
            $vibNum = $vibRaw !== null ? ((bool) $vibRaw ? 1 : 0) : null;

            $rec = [
                'sensor_data_id' => $row->id,
                'device_id' => $row->device_id,
                'mq7_co' => $this->validatedNumeric($payload['mq7_co'] ?? null, 0.0, 4095.0),
                'mq135_aire' => $this->validatedNumeric($payload['mq135_aire'] ?? null, 0.0, 4095.0),
                'mpu6050_disponible' => $mpuDisponible,
                'aceleracion_x_g' => $ax,
                'aceleracion_y_g' => $ay,
                'aceleracion_z_g' => $az,
                'giroscopio_x_dps' => $gx,
                'giroscopio_y_dps' => $gy,
                'giroscopio_z_dps' => $gz,
                'vibracion_detectada' => $vibNum,
                'alerta_gases' => (bool) ($row->alerta_gases ?? ($payload['alerta_gases'] ?? false)),
                'alerta' => (bool) ($row->alerta_general ?? ($payload['alerta'] ?? false)),
                'recibido_en' => optional($row->recibido_en ?? $row->created_at)->toIso8601String(),
                'area_id' => $resolvedAreaId,
                'area_name' => $resolvedAreaName,
            ];
            $records[] = $rec;
            $metaByHashIndex[] = [
                'sensor_data_id' => $row->id,
                'area_id' => $resolvedAreaId,
            ];
        }

        if (empty($records)) {
            return ['success' => false, 'message' => 'Las lecturas disponibles no contienen mediciones numéricas compatibles (mq7_co, mq135_aire).'];
        }

        $this->ensureRunning();
        $t0 = microtime(true);
        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders($this->headers())
                ->post("{$this->baseUrl}/analyze", [
                    'source_type' => 'porco_sensors_gases',
                    'records' => $records,
                    'area_id' => $areaId,
                    'persist_history' => true,
                ]);

            if (!$response->successful()) {
                Log::error('[ML] Error al analizar lecturas de Porco Illapa', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return ['success' => false, 'message' => $response->json('detail') ?? "Error HTTP {$response->status()}."];
            }

            $payload = $response->json();
            $stored = $this->persistResults($payload['results'] ?? [], $userId, $metaByHashIndex);
            $totalAnalyzed = (int) ($payload['total_analyzed'] ?? 0);
            $anomalyCount = (int) ($payload['anomaly_count'] ?? 0);
            $normalCount = max(0, $totalAnalyzed - $anomalyCount);
            $durationMs = (int) round((microtime(true) - $t0) * 1000);

            $this->logExecutionRun([
                'run_type' => 'analysis',
                'algorithm' => 'IsolationForest',
                'source_type' => 'porco_sensors_gases',
                'origin_scope' => 'porco_sensors',
                'area_id' => $areaId,
                'user_id' => $userId,
                'total_records' => $totalAnalyzed,
                'normal_count' => $normalCount,
                'anomaly_count' => $anomalyCount,
                'saved_count' => $stored['saved'],
                'duplicate_count' => $stored['duplicates'],
                'anomaly_rate' => $totalAnalyzed > 0 ? round($anomalyCount / $totalAnalyzed, 4) : 0,
                'execution_time_ms' => $durationMs,
                'parameters' => ['limit' => $limit, 'area_id' => $areaId, 'source_type' => 'porco_sensors_gases'],
                'status' => 'COMPLETADO',
                'notes' => 'Análisis de telemetría real de sensores de gases (Porco Illapa)',
            ]);

            return [
                'success' => true,
                'total_analyzed' => $totalAnalyzed,
                'anomaly_count' => $anomalyCount,
                'saved_count' => $stored['saved'],
                'skipped_duplicates' => $stored['duplicates'],
            ];
        } catch (Throwable $e) {
            Log::error('[ML] Excepción al analizar sensores de Porco Illapa', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => $this->formatConnectionError($e)];
        }
    }

    /**
     * Valida que un valor numérico se encuentre dentro del rango físico esperado antes de enviarlo a Isolation Forest.
     */
    private function validatedNumeric(mixed $value, float $min, float $max): ?float
    {
        if ($value === null || $value === '' || is_bool($value) || !is_numeric($value)) {
            return null;
        }
        $num = (float) $value;
        if (!is_finite($num) || $num < $min || $num > $max) {
            return null;
        }
        return round($num, 4);
    }

    /**
     * Envía al servicio Python (Isolation Forest + Sistema Experto) las lecturas validadas
     * de movimiento (MPU-6050) y vibración (SW-1801P) de `esp32_gases_01`.
     */
    public function analyzePorcoStructuralSensorData(int $limit = 30, ?int $areaId = null, ?int $userId = null): array
    {
        $rows = SensorData::query()
            ->where('device_id', config('esp32.device_id', 'esp32_gases_01'))
            ->orderByDesc('id')
            ->limit($limit * 3)
            ->get();

        if ($rows->isEmpty()) {
            return ['success' => false, 'message' => 'No existen lecturas en sensor_data para analizar movimiento/vibración.'];
        }

        $sensorAreaMap = Sensor::query()
            ->with('area')
            ->whereNotNull('area_id')
            ->get()
            ->keyBy('device_id');

        $records = [];
        $metaByHashIndex = [];
        foreach ($rows as $row) {
            if (count($records) >= $limit) {
                break;
            }
            $payload = is_array($row->payload) ? $row->payload : [];
            $mpuDisponible = $row->mpu6050_disponible ?? (array_key_exists('mpu6050_disponible', $payload) ? (bool) $payload['mpu6050_disponible'] : null);
            $vibRaw = $row->vibracion_detectada ?? ($payload['vibracion_detectada'] ?? null);

            if ($mpuDisponible === null && $vibRaw === null) {
                continue;
            }

            $mpuActivo = ($mpuDisponible === true);
            $ax = $mpuActivo ? $this->validatedNumeric($row->aceleracion_x_g ?? ($payload['aceleracion_x_g'] ?? null), -32.0, 32.0) : null;
            $ay = $mpuActivo ? $this->validatedNumeric($row->aceleracion_y_g ?? ($payload['aceleracion_y_g'] ?? null), -32.0, 32.0) : null;
            $az = $mpuActivo ? $this->validatedNumeric($row->aceleracion_z_g ?? ($payload['aceleracion_z_g'] ?? null), -32.0, 32.0) : null;
            $gx = $mpuActivo ? $this->validatedNumeric($row->giroscopio_x_dps ?? ($payload['giroscopio_x_dps'] ?? null), -4000.0, 4000.0) : null;
            $gy = $mpuActivo ? $this->validatedNumeric($row->giroscopio_y_dps ?? ($payload['giroscopio_y_dps'] ?? null), -4000.0, 4000.0) : null;
            $gz = $mpuActivo ? $this->validatedNumeric($row->giroscopio_z_dps ?? ($payload['giroscopio_z_dps'] ?? null), -4000.0, 4000.0) : null;
            $vibNum = $vibRaw !== null ? ((bool) $vibRaw ? 1 : 0) : null;

            $sensor = $sensorAreaMap->get($row->device_id);
            $resolvedAreaId = $areaId ?? $sensor?->area_id;
            $resolvedAreaName = $sensor?->area?->nombre;

            $records[] = [
                'sensor_data_id' => $row->id,
                'device_id' => $row->device_id,
                'mpu6050_disponible' => $mpuDisponible,
                'aceleracion_x_g' => $ax,
                'aceleracion_y_g' => $ay,
                'aceleracion_z_g' => $az,
                'giroscopio_x_dps' => $gx,
                'giroscopio_y_dps' => $gy,
                'giroscopio_z_dps' => $gz,
                'vibracion_detectada' => $vibNum,
                'alerta' => (bool) ($row->alerta_general ?? ($payload['alerta'] ?? false)),
                'recibido_en' => optional($row->recibido_en ?? $row->created_at)->toIso8601String(),
                'area_id' => $resolvedAreaId,
                'area_name' => $resolvedAreaName,
            ];
            $metaByHashIndex[] = [
                'sensor_data_id' => $row->id,
                'area_id' => $resolvedAreaId,
            ];
        }

        if (empty($records)) {
            return ['success' => false, 'message' => 'No hay lecturas con campos válidos de MPU-6050 o SW-1801P para analizar.'];
        }

        $this->ensureRunning();
        $t0 = microtime(true);
        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders($this->headers())
                ->post("{$this->baseUrl}/analyze", [
                    'source_type' => 'porco_sensors_structural',
                    'records' => $records,
                    'area_id' => $areaId,
                    'persist_history' => true,
                ]);

            if (!$response->successful()) {
                return ['success' => false, 'message' => $response->json('detail') ?? "Error HTTP {$response->status()}."];
            }

            $respPayload = $response->json();
            $stored = $this->persistResults($respPayload['results'] ?? [], $userId, $metaByHashIndex);
            $totalAnalyzed = (int) ($respPayload['total_analyzed'] ?? 0);
            $anomalyCount = (int) ($respPayload['anomaly_count'] ?? 0);
            $normalCount = max(0, $totalAnalyzed - $anomalyCount);
            $durationMs = (int) round((microtime(true) - $t0) * 1000);

            $this->logExecutionRun([
                'run_type' => 'analysis',
                'algorithm' => 'IsolationForest',
                'source_type' => 'porco_sensors_structural',
                'origin_scope' => 'porco_sensors',
                'area_id' => $areaId,
                'user_id' => $userId,
                'total_records' => $totalAnalyzed,
                'normal_count' => $normalCount,
                'anomaly_count' => $anomalyCount,
                'saved_count' => $stored['saved'],
                'duplicate_count' => $stored['duplicates'],
                'anomaly_rate' => $totalAnalyzed > 0 ? round($anomalyCount / $totalAnalyzed, 4) : 0,
                'execution_time_ms' => $durationMs,
                'parameters' => ['limit' => $limit, 'area_id' => $areaId, 'source_type' => 'porco_sensors_structural'],
                'status' => 'COMPLETADO',
                'notes' => 'Análisis de telemetría MPU-6050 y SW-1801P (Porco Illapa)',
            ]);

            return [
                'success' => true,
                'total_analyzed' => $totalAnalyzed,
                'anomaly_count' => $anomalyCount,
                'saved_count' => $stored['saved'],
                'skipped_duplicates' => $stored['duplicates'],
            ];
        } catch (Throwable $e) {
            Log::error('[ML] Excepción al analizar MPU-6050/SW-1801P', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => $this->formatConnectionError($e)];
        }
    }

    /**
     * Envía al servicio Python (Isolation Forest + Sistema Experto) únicamente las lecturas
     * válidas (`senal_valida == true`) de signos vitales enviadas por `esp32_signos_01`.
     */
    public function analyzePorcoVitalSensorData(int $limit = 30, ?int $areaId = null, ?int $userId = null): array
    {
        $rows = SensorData::query()
            ->where('tipo', 'signos_vitales')
            ->orderByDesc('id')
            ->limit($limit * 3)
            ->get();

        if ($rows->isEmpty()) {
            return ['success' => false, 'message' => 'No existen lecturas de signos vitales en sensor_data para analizar.'];
        }

        $sensorAreaMap = Sensor::query()
            ->with('area')
            ->whereNotNull('area_id')
            ->get()
            ->keyBy('device_id');

        $records = [];
        $metaByHashIndex = [];
        foreach ($rows as $row) {
            if (count($records) >= $limit) {
                break;
            }
            $payload = is_array($row->payload) ? $row->payload : [];
            $valid = (bool) ($payload['senal_valida'] ?? false) && (($payload['estado'] ?? '') === 'activo');
            if (!$valid || !isset($payload['bpm'], $payload['spo2']) || $payload['bpm'] === null || $payload['spo2'] === null) {
                continue;
            }

            $sensor = $sensorAreaMap->get($row->device_id);
            $resolvedAreaId = $areaId ?? $sensor?->area_id;
            $resolvedAreaName = $sensor?->area?->nombre;

            $records[] = [
                'sensor_data_id' => $row->id,
                'device_id' => $row->device_id,
                'bpm' => (float) $payload['bpm'],
                'spo2' => (float) $payload['spo2'],
                'recibido_en' => optional($row->recibido_en ?? $row->created_at)->toIso8601String(),
                'area_id' => $resolvedAreaId,
                'area_name' => $resolvedAreaName,
            ];
            $metaByHashIndex[] = [
                'sensor_data_id' => $row->id,
                'area_id' => $resolvedAreaId,
            ];
        }

        if (empty($records)) {
            return ['success' => false, 'message' => 'No hay lecturas de signos vitales con señal válida (bpm y spo2) para analizar.'];
        }

        $this->ensureRunning();
        $t0 = microtime(true);
        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders($this->headers())
                ->post("{$this->baseUrl}/analyze", [
                    'source_type' => 'porco_sensors_vitals',
                    'records' => $records,
                    'area_id' => $areaId,
                    'persist_history' => true,
                ]);

            if (!$response->successful()) {
                Log::error('[ML] Error al analizar signos vitales de Porco Illapa', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return ['success' => false, 'message' => $response->json('detail') ?? "Error HTTP {$response->status()}."];
            }

            $payload = $response->json();
            $stored = $this->persistResults($payload['results'] ?? [], $userId, $metaByHashIndex);
            $totalAnalyzed = (int) ($payload['total_analyzed'] ?? 0);
            $anomalyCount = (int) ($payload['anomaly_count'] ?? 0);
            $normalCount = max(0, $totalAnalyzed - $anomalyCount);
            $durationMs = (int) round((microtime(true) - $t0) * 1000);

            $this->logExecutionRun([
                'run_type' => 'analysis',
                'algorithm' => 'IsolationForest',
                'source_type' => 'porco_sensors_vitals',
                'origin_scope' => 'porco_sensors',
                'area_id' => $areaId,
                'user_id' => $userId,
                'total_records' => $totalAnalyzed,
                'normal_count' => $normalCount,
                'anomaly_count' => $anomalyCount,
                'saved_count' => $stored['saved'],
                'duplicate_count' => $stored['duplicates'],
                'anomaly_rate' => $totalAnalyzed > 0 ? round($anomalyCount / $totalAnalyzed, 4) : 0,
                'execution_time_ms' => $durationMs,
                'parameters' => ['limit' => $limit, 'area_id' => $areaId, 'source_type' => 'porco_sensors_vitals'],
                'status' => 'COMPLETADO',
                'notes' => 'Análisis de telemetría real de signos vitales ESP32 (Porco Illapa)',
            ]);

            return [
                'success' => true,
                'total_analyzed' => $totalAnalyzed,
                'anomaly_count' => $anomalyCount,
                'saved_count' => $stored['saved'],
                'skipped_duplicates' => $stored['duplicates'],
            ];
        } catch (Throwable $e) {
            Log::error('[ML] Excepción al analizar signos vitales de Porco Illapa', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => $this->formatConnectionError($e)];
        }
    }

    public function trainKaggle(
        int $nEstimators = 200,
        float $contamination = 0.02,
        int $randomState = 42,
        string $userRole = 'administrador-principal',
        string $sourceType = 'kaggle_landslide_catalog',
        ?int $userId = null
    ): array {
        $this->ensureRunning();
        $this->ensureRunning();
        $t0 = microtime(true);
        try {
            $response = Http::timeout(max(60, $this->timeout))
                ->withHeaders($this->headers($userRole, true))
                ->post("{$this->baseUrl}/train", [
                    'source_type' => $sourceType,
                    'n_estimators' => $nEstimators,
                    'contamination' => $contamination,
                    'random_state' => $randomState,
                ]);

            if (!$response->successful()) {
                Log::error('[ML] Error en /train', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return ['success' => false, 'message' => $response->json('detail') ?? "Error HTTP {$response->status()}."];
            }

            $data = $response->json();
            $summary = $data['summary'] ?? [];
            $samples = (int) ($summary['samples_trained'] ?? 0);
            $anomalies = (int) ($summary['anomaly_count'] ?? 0);
            $normals = (int) ($summary['normal_count'] ?? max(0, $samples - $anomalies));
            $durationMs = (int) round((microtime(true) - $t0) * 1000);

            $this->logExecutionRun([
                'run_type' => 'training',
                'algorithm' => 'IsolationForest',
                'source_type' => $sourceType,
                'origin_scope' => 'kaggle_experimental',
                'user_id' => $userId,
                'total_records' => $samples,
                'normal_count' => $normals,
                'anomaly_count' => $anomalies,
                'saved_count' => 0,
                'duplicate_count' => 0,
                'anomaly_rate' => $samples > 0 ? round($anomalies / $samples, 4) : $contamination,
                'execution_time_ms' => $durationMs,
                'parameters' => [
                    'n_estimators' => $nEstimators,
                    'contamination' => $contamination,
                    'random_state' => $randomState,
                    'source_type' => $sourceType,
                ],
                'metrics_snapshot' => $summary,
                'status' => 'COMPLETADO',
                'notes' => 'Reentrenamiento administrativo de modelo Isolation Forest (' . (self::SOURCE_LABELS[$sourceType] ?? $sourceType) . ')',
            ]);

            return ['success' => true, 'data' => $data];
        } catch (Throwable $e) {
            Log::error('[ML] Excepción ejecutando /train', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => $this->formatConnectionError($e)];
        }
    }

    public function logExecutionRun(array $attributes): ?MlAnalysisRun
    {
        try {
            if (!Schema::hasTable('ml_analysis_runs')) {
                return null;
            }
            $prefix = ($attributes['run_type'] ?? 'analysis') === 'training' ? 'TRN' : 'RUN';
            $runCode = $attributes['run_code'] ?? ($prefix . '-' . now()->format('Ymd-His') . '-' . strtoupper(Str::random(4)));
            return MlAnalysisRun::create(array_merge([
                'run_code' => $runCode,
                'executed_at' => now(),
            ], $attributes));
        } catch (Throwable $e) {
            Log::warning('[ML] No se pudo registrar MlAnalysisRun', ['error' => $e->getMessage()]);
            return null;
        }
    }

    private function formatConnectionError(Throwable $e): string
    {
        $msg = $e->getMessage();
        if (str_contains($msg, 'cURL error 7') || str_contains($msg, 'Failed to connect') || str_contains($msg, 'Connection refused')) {
            return "El servicio Python de Machine Learning no está iniciado en {$this->baseUrl}. Ejecuta machine_learning\\iniciar_servicio_ml.bat para encenderlo.";
        }

        return 'Error de comunicación con el servicio Python de Machine Learning: ' . $msg;
    }

    public function persistResults(array $items, ?int $userId = null, array $metaByIndex = []): array
    {
        $saved = 0;
        $duplicates = 0;

        foreach ($items as $idx => $item) {
            if (!isset($item['ml_prediction'], $item['anomaly_score'], $item['source_type'])) {
                continue;
            }

            $recordHash = (string) ($item['record_hash'] ?? hash('sha256', json_encode($item)));
            if (MlAnalysis::where('record_hash', $recordHash)->exists()) {
                $duplicates++;
                continue;
            }

            $meta = $metaByIndex[$idx] ?? [];
            $expert = is_array($item['expert_system'] ?? null) ? $item['expert_system'] : [];

            $recordedAt = null;
            if (!empty($item['recorded_at'])) {
                try {
                    $recordedAt = Carbon::parse($item['recorded_at']);
                } catch (Throwable) {
                    $recordedAt = null;
                }
            }

            $analyzedAt = now();
            if (!empty($item['analyzed_at'])) {
                try {
                    $analyzedAt = Carbon::parse($item['analyzed_at']);
                } catch (Throwable) {
                    $analyzedAt = now();
                }
            }

            MlAnalysis::create([
                'analysis_uuid' => $item['analysis_uuid'] ?? substr($recordHash, 0, 16),
                'record_hash' => $recordHash,
                'source_type' => (string) $item['source_type'],
                'origin_scope' => (string) ($item['origin_scope'] ?? 'kaggle_experimental'),
                'algorithm' => (string) ($item['algorithm'] ?? 'IsolationForest'),
                'area_id' => $item['area_id'] ?? ($meta['area_id'] ?? null),
                'sensor_data_id' => $meta['sensor_data_id'] ?? null,
                'user_id' => $userId,
                'recorded_at' => $recordedAt,
                'analyzed_at' => $analyzedAt,
                'latitude' => is_numeric($item['latitude'] ?? null) ? (float) $item['latitude'] : null,
                'longitude' => is_numeric($item['longitude'] ?? null) ? (float) $item['longitude'] : null,
                'ml_prediction' => (int) $item['ml_prediction'] === -1 ? -1 : 1,
                'classification' => (string) ($item['classification'] ?? ((int) $item['ml_prediction'] === -1 ? 'anomala' : 'normal')),
                'anomaly_score' => (float) $item['anomaly_score'],
                'variables_analyzed' => (array) ($item['variables_analyzed'] ?? []),
                'raw_values' => (array) ($item['raw_values'] ?? []),
                'processed_values' => $item['processed_values'] ?? null,
                'contributing_variables' => (array) ($item['contributing_variables'] ?? []),
                'expert_status' => $expert['status'] ?? null,
                'attention_level' => (string) ($expert['attention_level'] ?? 'informativo'),
                'expert_evaluation' => $expert,
                'status' => (string) ($item['status'] ?? 'PENDIENTE_REVISION'),
                'description' => (string) ($item['description'] ?? 'Análisis completado'),
                'technical_notes' => $item['technical_notes'] ?? null,
            ]);

            $saved++;
        }

        return ['saved' => $saved, 'duplicates' => $duplicates];
    }
}
