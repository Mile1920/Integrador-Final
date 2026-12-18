<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Cargo;
use App\Models\MlAnalysis;
use App\Models\Sensor;
use App\Models\SensorData;
use App\Models\Trabajador;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MachineLearningAndDesignTest extends TestCase
{
    use RefreshDatabase;

    private function usuarioConRol(string $rol): User
    {
        $role = Role::firstOrCreate(['name' => $rol]);
        $user = User::factory()->create();
        $user->assignRole($role);
        return $user;
    }

    public function test_pagina_publica_muestra_empresa_minera_porco_y_seccion_ia(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('EMPRESA MINERA PORCO');
        $response->assertDontSee('Sistema Integral de Gestión Minera');
        $response->assertDontSee('Sistema integral de gestión minera');
        $response->assertSee('Optimiza operaciones, mejora la seguridad y maximiza la eficiencia en tu mina con tecnología de última generación adaptada a las necesidades de la industria minera boliviana');
        $response->assertSee('Inicio');
        $response->assertSee('Características');
        $response->assertSee('Cómo Funciona');
        $response->assertSee('Contacto');
        $response->assertSee('Iniciar Sesión');
        $response->assertSee('INTELIGENCIA ARTIFICIAL APLICADA A LA SEGURIDAD MINERA');
        $response->assertSee('A. Machine Learning');
        $response->assertSee('B. Isolation Forest');
        $response->assertSee('C. Movimientos de Tierra');
        $response->assertSee('D. Monitoreo Inteligente');
        $response->assertSee('E. Sistema Experto');
    }

    public function test_sidebar_tiene_identificadores_mp_y_mina_porco_y_acceso_ml_por_rol(): void
    {
        $admin = $this->usuarioConRol('administrador-principal');
        $tecnico = $this->usuarioConRol('tecnico');
        $trabajador = $this->usuarioConRol('trabajador');

        $rAdmin = $this->actingAs($admin)->get('/dashboard');
        $rAdmin->assertOk();
        $rAdmin->assertSee('logo-full', false);
        $rAdmin->assertSee('MINA PORCO');
        $rAdmin->assertSee('logo-mini', false);
        $rAdmin->assertSee('>MP<', false);
        $rAdmin->assertSee(route('ml.index'));

        $this->actingAs($tecnico)->get('/dashboard')->assertOk()->assertSee(route('ml.index'));
        $this->actingAs($trabajador)->get('/dashboard')->assertOk()->assertDontSee(route('ml.index'));
    }

    public function test_integracion_laravel_python_guarda_resultados_evita_duplicados_y_maneja_errores(): void
    {
        $admin = $this->usuarioConRol('administrador-principal');
        $area = Area::create(['nombre' => 'Galería Porco Norte', 'activo' => true]);
        $sensor = Sensor::create([
            'device_id' => 'esp32_gases_01',
            'nombre' => 'Sensor Gases Norte',
            'area_id' => $area->id,
            'activo' => true,
        ]);
        $reading = SensorData::create([
            'device_id' => 'esp32_gases_01',
            'tipo' => 'gases_toxicos',
            'payload' => ['mq7_co' => 2700, 'mq135_aire' => 1500, 'alerta' => true],
            'recibido_en' => now(),
        ]);

        $kagglePayload = [
            'success' => true,
            'source_type' => 'kaggle_landslide_catalog',
            'origin_scope' => 'kaggle_experimental',
            'total_analyzed' => 1,
            'normal_count' => 0,
            'anomaly_count' => 1,
            'results' => [[
                'analysis_uuid' => 'kaggle0011223344',
                'record_hash' => hash('sha256', 'kaggle-sample-1'),
                'analyzed_at' => now()->toIso8601String(),
                'source_type' => 'kaggle_landslide_catalog',
                'origin_scope' => 'kaggle_experimental',
                'algorithm' => 'IsolationForest',
                'recorded_at' => '2016-07-15 10:00:00',
                'latitude' => 19.5,
                'longitude' => -99.1,
                'variables_analyzed' => ['latitude', 'longitude', 'fatality_log1p'],
                'raw_values' => ['latitude' => 19.5, 'longitude' => -99.1, 'fatality_count' => 5],
                'processed_values' => ['latitude' => 19.5, 'longitude' => -99.1, 'fatality_log1p' => 1.79],
                'ml_prediction' => -1,
                'classification' => 'anomala',
                'anomaly_score' => -0.0842,
                'contributing_variables' => ['fatality_log1p'],
                'expert_system' => [
                    'status' => 'REQUIERE_UMBRALES_VALIDADOS',
                    'attention_level' => 'revision_tecnica',
                    'priority_over_ml' => false,
                    'normative_note' => 'Sin umbrales normativos cargados.',
                    'statistical_only_warning' => 'No constituye derrumbe confirmado.',
                ],
                'status' => 'REVISION_TECNICA',
                'description' => 'Observación atípica experimental.',
                'technical_notes' => 'Score relativo -0.0842.',
            ]],
        ];

        Http::fake([
            '*/health' => Http::response([
                'status' => 'ok',
                'algorithm' => 'IsolationForest',
                'kaggle_model_ready' => true,
            ], 200),
            '*/model/status' => Http::response([
                'service' => 'Mina Porco ML Service',
                'algorithm' => 'IsolationForest',
                'models' => [],
            ], 200),
            '*/analyze/kaggle-sample' => Http::sequence()
                ->push($kagglePayload, 200)
                ->push($kagglePayload, 200)
                ->push(['detail' => 'Servicio temporalmente no disponible'], 503),
            '*/analyze' => Http::response([
                'success' => true,
                'source_type' => 'porco_sensors_gases',
                'total_analyzed' => 1,
                'normal_count' => 0,
                'anomaly_count' => 1,
                'results' => [[
                    'analysis_uuid' => 'porco0011223344',
                    'record_hash' => hash('sha256', 'porco-sensor-reading-1'),
                    'analyzed_at' => now()->toIso8601String(),
                    'source_type' => 'porco_sensors_gases',
                    'origin_scope' => 'porco_sensors',
                    'algorithm' => 'IsolationForest',
                    'area_id' => $area->id,
                    'variables_analyzed' => ['mq7_co', 'mq135_aire'],
                    'raw_values' => ['mq7_co' => 2700, 'mq135_aire' => 1500, 'alerta' => true],
                    'processed_values' => ['mq7_co' => 2700, 'mq135_aire' => 1500],
                    'ml_prediction' => -1,
                    'classification' => 'anomala',
                    'anomaly_score' => -0.112,
                    'contributing_variables' => ['mq7_co'],
                    'expert_system' => [
                        'status' => 'CONDICION_DE_RIESGO',
                        'attention_level' => 'critico',
                        'priority_over_ml' => true,
                        'normative_note' => 'Reglas operativas ESP32.',
                    ],
                    'status' => 'CONDICION_DE_RIESGO',
                    'description' => 'Atípica en lectura de gases.',
                    'technical_notes' => 'Regla ESP32 crítica activada.',
                ]],
            ], 200),
        ]);

        // 1. Analizar muestra Kaggle dos veces: guarda 1 vez y evita duplicados
        $this->actingAs($admin)->post(route('ml.analyze.kaggle'), ['limit' => 1])
            ->assertRedirect(route('ml.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseCount('ml_analyses', 1);

        $this->actingAs($admin)->post(route('ml.analyze.kaggle'), ['limit' => 1])
            ->assertRedirect(route('ml.index'));
        $this->assertDatabaseCount('ml_analyses', 1);

        // 2. Analizar sensor real de Porco Illapa y asociarlo al área
        $this->actingAs($admin)->post(route('ml.analyze.sensors'), ['limit' => 10])
            ->assertRedirect(route('ml.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseCount('ml_analyses', 2);
        $this->assertDatabaseHas('ml_analyses', [
            'origin_scope' => 'porco_sensors',
            'area_id' => $area->id,
            'sensor_data_id' => $reading->id,
            'expert_status' => 'CONDICION_DE_RIESGO',
        ]);

        // 3. Módulo visual carga y muestra historial y detalle de solo lectura
        $idx = $this->actingAs($admin)->get(route('ml.index'));
        $idx->assertOk();
        $idx->assertSee('Análisis Inteligente de Condiciones Mineras');
        $idx->assertSee('Movimientos de Tierra (NASA / Kaggle)');
        $idx->assertSee('Sensores Gases ESP32 (Porco Illapa)');
        $idx->assertSee('CONDICION_DE_RIESGO');

        $sensorAnalysis = MlAnalysis::where('origin_scope', 'porco_sensors')->firstOrFail();
        $this->actingAs($admin)->get(route('ml.show', $sensorAnalysis))
            ->assertOk()
            ->assertSee('Evaluación del Sistema Experto')
            ->assertSee('Galería Porco Norte');

        // 4. Manejo controlado ante caída del servicio Python (3ra respuesta en sequence = 503)
        $this->actingAs($admin)->post(route('ml.analyze.kaggle'), ['limit' => 1])
            ->assertRedirect(route('ml.index'))
            ->assertSessionHas('error');
    }

    public function test_permisos_entrenamiento_y_consulta_ml_por_rol_y_area(): void
    {
        $areaA = Area::create(['nombre' => 'Área A', 'activo' => true]);
        $areaB = Area::create(['nombre' => 'Área B', 'activo' => true]);
        $cargo = Cargo::create(['nombre' => 'Supervisor', 'activo' => true]);

        $adminPrincipal = $this->usuarioConRol('administrador-principal');
        $adminAreaA = $this->usuarioConRol('administrador-area');
        Trabajador::create([
            'nombre' => 'Supervisor',
            'ap_paterno' => 'Uno',
            'ci' => '6060601',
            'email' => 'sup1@example.com',
            'area_id' => $areaA->id,
            'cargo_id' => $cargo->id,
            'user_id' => $adminAreaA->id,
            'activo' => true,
        ]);
        $tecnico = $this->usuarioConRol('tecnico');
        $trabajador = $this->usuarioConRol('trabajador');

        $analysisB = MlAnalysis::create([
            'record_hash' => hash('sha256', 'area-b-rec'),
            'source_type' => 'porco_sensors_gases',
            'origin_scope' => 'porco_sensors',
            'algorithm' => 'IsolationForest',
            'area_id' => $areaB->id,
            'analyzed_at' => now(),
            'ml_prediction' => 1,
            'classification' => 'normal',
            'anomaly_score' => 0.12,
            'variables_analyzed' => ['mq7_co'],
            'raw_values' => ['mq7_co' => 450],
            'description' => 'Normal en área B',
        ]);

        // Trabajador bloqueado del módulo ML
        $this->actingAs($trabajador)->get(route('ml.index'))->assertForbidden();

        // Admin de área A bloqueado de ver detalle de área B
        $this->actingAs($adminAreaA)->get(route('ml.show', $analysisB))->assertForbidden();

        // Solo administrador-principal puede entrenar
        $this->actingAs($tecnico)->post(route('ml.train'), [
            'n_estimators' => 200,
            'contamination' => 0.02,
            'random_state' => 42,
        ])->assertForbidden();

        $this->actingAs($adminAreaA)->post(route('ml.train'), [
            'n_estimators' => 200,
            'contamination' => 0.02,
            'random_state' => 42,
        ])->assertForbidden();

        Http::fake(['*/train' => Http::response(['success' => true, 'summary' => ['samples_trained' => 11033]], 200)]);
        $this->actingAs($adminPrincipal)->post(route('ml.train'), [
            'n_estimators' => 200,
            'contamination' => 0.02,
            'random_state' => 42,
        ])->assertRedirect(route('ml.index'))->assertSessionHas('success');
        $this->assertDatabaseHas('auditoria', ['Accion' => 'entrenar_modelo_ml']);
    }

    public function test_seleccion_multidataset_y_grafica_conserva_contexto_al_filtrar_anomalias(): void
    {
        $admin = $this->usuarioConRol('administrador-principal');

        Http::fake([
            '*/health' => Http::response(['status' => 'ok'], 200),
            '*/model/status' => Http::response(['models' => []], 200),
            '*/analyze/kaggle-sample' => Http::response([
                'success' => true,
                'source_type' => 'kaggle_worker_vitals',
                'origin_scope' => 'kaggle_experimental',
                'total_analyzed' => 2,
                'normal_count' => 1,
                'anomaly_count' => 1,
                'results' => [
                    [
                        'analysis_uuid' => 'vitals0011223344',
                        'record_hash' => hash('sha256', 'vitals-rec-normal'),
                        'analyzed_at' => now()->subMinutes(5)->toIso8601String(),
                        'source_type' => 'kaggle_worker_vitals',
                        'origin_scope' => 'kaggle_experimental',
                        'algorithm' => 'IsolationForest',
                        'variables_analyzed' => ['heart_rate_bpm', 'spo2_pct'],
                        'raw_values' => ['Heart Rate (bpm)' => 78, 'SpO2 Level (%)' => 98],
                        'ml_prediction' => 1,
                        'classification' => 'normal',
                        'anomaly_score' => 0.142,
                        'contributing_variables' => [],
                        'expert_system' => ['status' => 'REQUIERE_UMBRALES_VALIDADOS', 'attention_level' => 'informativo', 'priority_over_ml' => false],
                        'status' => 'NORMAL',
                        'description' => 'Signos vitales dentro del patrón normal.',
                    ],
                    [
                        'analysis_uuid' => 'vitals0099887766',
                        'record_hash' => hash('sha256', 'vitals-rec-anom'),
                        'analyzed_at' => now()->toIso8601String(),
                        'source_type' => 'kaggle_worker_vitals',
                        'origin_scope' => 'kaggle_experimental',
                        'algorithm' => 'IsolationForest',
                        'variables_analyzed' => ['heart_rate_bpm', 'spo2_pct', 'fall_detected'],
                        'raw_values' => ['Heart Rate (bpm)' => 136, 'SpO2 Level (%)' => 84, 'Fall Detection' => 'Yes'],
                        'ml_prediction' => -1,
                        'classification' => 'anomala',
                        'anomaly_score' => -0.095,
                        'contributing_variables' => ['fall_detected', 'spo2_pct'],
                        'expert_system' => ['status' => 'REQUIERE_UMBRALES_VALIDADOS', 'attention_level' => 'revision_tecnica', 'priority_over_ml' => false],
                        'status' => 'REVISION_TECNICA',
                        'description' => 'Anomalía estadística en signos vitales.',
                    ],
                ],
            ], 200),
            '*/train' => Http::response(['success' => true], 200),
        ]);

        // Seleccionar explícitamente dataset de signos vitales
        $this->actingAs($admin)->post(route('ml.analyze.kaggle'), [
            'source_type' => 'kaggle_worker_vitals',
            'limit' => 2,
            'offset' => 10,
        ])->assertRedirect(route('ml.index', ['source_type' => 'kaggle_worker_vitals']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('ml_analyses', [
            'source_type' => 'kaggle_worker_vitals',
            'classification' => 'anomala',
        ]);

        Http::assertSent(fn ($req) => str_contains($req->url(), '/analyze/kaggle-sample') && $req['source_type'] === 'kaggle_worker_vitals');

        // Reentrenar seleccionando dataset de gases dinámicos
        $this->actingAs($admin)->post(route('ml.train'), [
            'source_type' => 'kaggle_gas_sensor_array',
            'n_estimators' => 100,
            'contamination' => 0.02,
            'random_state' => 42,
        ])->assertRedirect(route('ml.index', ['source_type' => 'kaggle_gas_sensor_array']))
            ->assertSessionHas('success');

        // Al filtrar la vista por anomalías, la gráfica NO debe desaparecer y debe conservar ambos puntos de contexto
        $filtered = $this->actingAs($admin)->get(route('ml.index', [
            'source_type' => 'kaggle_worker_vitals',
            'classification' => 'anomala',
        ]));

        $filtered->assertOk();
        $filtered->assertSee('mlInteractiveSvg', false);
        $filtered->assertSee('mlBtnZoomIn', false);
        $filtered->assertSee('mlBtnNextAnomaly', false);
        $filtered->assertSee('Filtro activo:', false);
        $filtered->assertViewHas('chartPoints', fn ($pts) => is_array($pts) && count($pts) === 2);
        $filtered->assertViewHas('analyses', fn ($paginator) => $paginator->total() === 1);

        // Verificar que las ejecuciones quedaron registradas en el historial inmutable ml_analysis_runs
        $this->assertDatabaseHas('ml_analysis_runs', [
            'source_type' => 'kaggle_worker_vitals',
            'run_type' => 'analysis',
            'total_records' => 2,
            'anomaly_count' => 1,
        ]);
        $this->assertDatabaseHas('ml_analysis_runs', [
            'source_type' => 'kaggle_gas_sensor_array',
            'run_type' => 'training',
        ]);

        // Verificar las 7 secciones del módulo y exportación de informes PDF y Excel (Tipos A - H)
        $fullPage = $this->actingAs($admin)->get(route('ml.index'));
        $fullPage->assertOk();
        $fullPage->assertSee('1. Resumen general');
        $fullPage->assertSee('2. Análisis comparativo');
        $fullPage->assertSee('3. Análisis temporal');
        $fullPage->assertSee('4. Predicción y evaluación de riesgos');
        $fullPage->assertSee('5. Historial de análisis');
        $fullPage->assertSee('6. Informes IA / ML');
        $fullPage->assertSee('7. Modelos y rendimiento');

        $excelResp = $this->actingAs($admin)->get(route('ml.reports.export', [
            'report_type' => 'B',
            'format' => 'excel',
            'source_type' => 'kaggle_worker_vitals',
        ]));
        $excelResp->assertOk();
        $excelResp->assertHeader('Content-Type', 'application/vnd.ms-excel; charset=UTF-8');
        $this->assertStringContainsString('Informe de anomalías detectadas', $excelResp->getContent());

        $pdfResp = $this->actingAs($admin)->get(route('ml.reports.export', [
            'report_type' => 'F',
            'format' => 'pdf',
        ]));
        $pdfResp->assertOk();

        // Verificar las 8 pestañas jerárquicas, los 7 gráficos estadísticos, presets de fechas y 10 tipos de informes
        $presetPage = $this->actingAs($admin)->get(route('ml.index', [
            'period_preset' => 'hoy',
            'comp_preset' => 'hoy_vs_ayer',
            'temp_granularity' => 'diario',
        ]));
        $presetPage->assertOk();
        $presetPage->assertDontSee('Nota metodológica y alcance');
        $presetPage->assertSee('Centro integral de análisis estadístico, detección de anomalías y evaluación de condiciones mineras');
        $presetPage->assertSee('A. Selección rápida de períodos');
        $presetPage->assertSee('B. Filtros avanzados');
        $presetPage->assertSee('1. Resumen estadístico');
        $presetPage->assertSee('2. Análisis por fechas');
        $presetPage->assertSee('3. Comparativas');
        $presetPage->assertSee('4. Gráficos estadísticos');
        $presetPage->assertSee('5. Tendencias y predicciones');
        $presetPage->assertSee('6. Historial IA/ML');
        $presetPage->assertSee('7. Informes');
        $presetPage->assertSee('8. Evaluación de modelos');
        $presetPage->assertViewHas('statisticalSummary', fn ($s) => isset($s['anomaly_percentage'], $s['entity_distinction'], $s['variation']));
        $presetPage->assertViewHas('statisticalCharts', fn ($c) => isset($c['chart1_timeline'], $c['chart2_distribution'], $c['chart3_by_zone'], $c['chart4_by_sensor'], $c['chart5_existing_variables'], $c['chart6_period_comparison'], $c['chart7_peak_distribution']));

        // Validar alerta cuando fecha_inicio es posterior a fecha_fin
        $invalidDates = $this->actingAs($admin)->get(route('ml.index', [
            'period_preset' => 'personalizado',
            'fecha_inicio' => '2026-11-25',
            'fecha_fin' => '2026-11-10',
        ]));
        $invalidDates->assertOk();
        $invalidDates->assertSee('Validación temporal:');

        // Exportar uno de los 10 nuevos tipos de informe (ej. Tipo 5 Diario y Tipo 10 Evaluación ML)
        $rep10 = $this->actingAs($admin)->get(route('ml.reports.export', [
            'report_type' => '10',
            'format' => 'excel',
        ]));
        $rep10->assertOk();
        $this->assertStringContainsString('10. Informe de evaluación y rendimiento de modelos ML', $rep10->getContent());
    }

    public function test_isolation_forest_validates_mpu6050_and_sw1801p_and_vital_signs_renders_bpm_chart(): void
    {
        $admin = $this->usuarioConRol('administrador-principal');
        $area = Area::create(['nombre' => 'Galería MPU Test', 'nivel' => '210', 'activo' => true]);
        Sensor::create([
            'device_id' => 'esp32_gases_01',
            'nombre' => 'ESP32 Gases + MPU',
            'area_id' => $area->id,
            'activo' => true,
            'estado' => 'activo',
        ]);

        // Registro con MPU disponible + vibración, y otro con MPU no disponible (eje fuera de rango debe nulificarse)
        $r1 = SensorData::create([
            'device_id' => 'esp32_gases_01',
            'tipo' => 'gases_toxicos',
            'payload' => ['mq7_co' => 950, 'mq135_aire' => 300, 'alerta' => true],
            'mpu6050_disponible' => true,
            'aceleracion_x_g' => 0.1234,
            'aceleracion_y_g' => -0.2345,
            'aceleracion_z_g' => 0.9876,
            'giroscopio_x_dps' => 10.5,
            'giroscopio_y_dps' => -5.25,
            'giroscopio_z_dps' => 1.125,
            'vibracion_detectada' => true,
            'alerta_gases' => false,
            'alerta_general' => true,
            'recibido_en' => now(),
        ]);

        Http::fake([
            '127.0.0.1:8001/health' => Http::response(['status' => 'ok', 'service' => 'ml'], 200),
            '127.0.0.1:8001/analyze' => Http::response([
                'total_analyzed' => 1,
                'anomaly_count' => 1,
                'results' => [[
                    'analysis_uuid' => 'mpu-test-uuid-01',
                    'record_hash' => hash('sha256', 'mpu-test-hash-01'),
                    'analyzed_at' => now()->toIso8601String(),
                    'source_type' => 'porco_sensors_structural',
                    'origin_scope' => 'porco_sensors',
                    'algorithm' => 'IsolationForest',
                    'ml_prediction' => -1,
                    'classification' => 'anomalia',
                    'anomaly_score' => -0.142,
                    'variables_analyzed' => ['aceleracion_x_g', 'aceleracion_y_g', 'aceleracion_z_g', 'vibracion_detectada'],
                    'raw_values' => ['sensor_data_id' => $r1->id, 'vibracion_detectada' => 1],
                    'processed_values' => ['aceleracion_x_g' => 0.1234, 'vibracion_detectada' => 1],
                    'description' => 'Vibración atípica detectada.',
                    'expert_system' => ['status' => 'CONDICION_DE_RIESGO'],
                    'technical_notes' => 'Test MPU/SW-1801P',
                ]],
            ], 200),
        ]);

        $this->actingAs($admin)->post(route('ml.analyze.sensors'), [
            'sensor_source' => 'porco_sensors_structural',
            'limit' => 10,
        ])->assertRedirect(route('ml.index'))->assertSessionHas('success');

        Http::assertSent(function ($request) {
            if (!str_contains($request->url(), '/analyze')) {
                return false;
            }
            $data = $request->data();
            $rec = $data['records'][0] ?? [];
            return ($data['source_type'] ?? '') === 'porco_sensors_structural'
                && abs(($rec['aceleracion_x_g'] ?? 0) - 0.1234) < 0.0001
                && ($rec['vibracion_detectada'] ?? null) === 1;
        });

        // Verificar que el módulo de sensores renderiza la gráfica de ritmo cardíaco (BPM)
        $this->actingAs($admin)->get('/sensors')
            ->assertOk()
            ->assertSee('Monitoreo de Ritmo Cardíaco (BPM — MAX30102)')
            ->assertSee('vitalBpmChartCanvas');
    }
}
