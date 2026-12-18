<?php

namespace Tests\Feature;

use App\Models\Alerta;
use App\Models\Sensor;
use App\Models\SensorData;
use App\Services\Esp32TelemetryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Esp32IntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['esp32.sensor_secret' => 'test-secret-key']);
    }

    public function test_esp32_recibir_stores_telemetry_and_differentiated_adc_readings(): void
    {
        $response = $this->withHeaders([
            'X-SENSOR-KEY' => 'test-secret-key',
        ])->postJson('/api/sensor/esp32/recibir', [
            'device_id' => 'esp32_gases_01',
            'tipo' => 'gases_toxicos',
            'mediciones' => [
                'mq7_co' => 912,
                'mq135_aire' => 112,
                'alerta' => false,
            ],
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'estado_general' => 'normal',
            ]);

        $this->assertDatabaseHas('sensor_data', [
            'device_id' => 'esp32_gases_01',
            'tipo' => 'gases_toxicos',
        ]);

        $mq7Sensor = Sensor::where('device_id', 'esp32_gases_01_mq7')->first();
        $mq135Sensor = Sensor::where('device_id', 'esp32_gases_01_mq135')->first();

        $this->assertNotNull($mq7Sensor);
        $this->assertNotNull($mq135Sensor);

        $this->assertDatabaseHas('lectura_sensor', [
            'Id_Sensor' => $mq7Sensor->id,
            'Valor' => 912,
            'Unidad' => 'ADC',
        ]);
        $this->assertDatabaseHas('lectura_sensor', [
            'Id_Sensor' => $mq135Sensor->id,
            'Valor' => 112,
            'Unidad' => 'ADC',
        ]);
    }

    public function test_esp32_alerts_deduplicate_escalate_and_auto_resolve(): void
    {
        // 1. Primera lectura sobre umbral advertencia (MQ-7 > 2200) -> crea 1 alerta
        $this->withHeaders(['X-SENSOR-KEY' => 'test-secret-key'])
            ->postJson('/api/sensor/esp32/recibir', [
                'device_id' => 'esp32_gases_01',
                'tipo' => 'gases_toxicos',
                'mediciones' => ['mq7_co' => 2350, 'mq135_aire' => 500, 'alerta' => true],
            ])->assertStatus(200);

        $this->assertEquals(1, Alerta::where('origen', 'esp32_gases_01')->count());
        $alerta = Alerta::where('origen', 'esp32_gases_01')->first();
        $this->assertEquals('alto', $alerta->nivel);
        $this->assertEquals('activa', $alerta->estado);
        $this->assertStringContainsString('ADC', $alerta->mensaje);
        $this->assertStringNotContainsString('ppm', $alerta->mensaje);

        // 2. Segunda lectura continua en advertencia -> NO duplica, actualiza valor
        $this->withHeaders(['X-SENSOR-KEY' => 'test-secret-key'])
            ->postJson('/api/sensor/esp32/recibir', [
                'device_id' => 'esp32_gases_01',
                'tipo' => 'gases_toxicos',
                'mediciones' => ['mq7_co' => 2450, 'mq135_aire' => 500, 'alerta' => true],
            ])->assertStatus(200);

        $this->assertEquals(1, Alerta::where('origen', 'esp32_gases_01')->count());
        $alerta->refresh();
        $this->assertEquals(2450.0, $alerta->valor_registrado);

        // 3. Tercera lectura sube a peligro (> 2600) -> escala a critico sin duplicar
        $this->withHeaders(['X-SENSOR-KEY' => 'test-secret-key'])
            ->postJson('/api/sensor/esp32/recibir', [
                'device_id' => 'esp32_gases_01',
                'tipo' => 'gases_toxicos',
                'mediciones' => ['mq7_co' => 2750, 'mq135_aire' => 500, 'alerta' => true],
            ])->assertStatus(200);

        $this->assertEquals(1, Alerta::where('origen', 'esp32_gases_01')->count());
        $alerta->refresh();
        $this->assertEquals('critico', $alerta->nivel);

        // 4. Lectura normalizada -> resuelve automáticamente la alerta
        $this->withHeaders(['X-SENSOR-KEY' => 'test-secret-key'])
            ->postJson('/api/sensor/esp32/recibir', [
                'device_id' => 'esp32_gases_01',
                'tipo' => 'gases_toxicos',
                'mediciones' => ['mq7_co' => 900, 'mq135_aire' => 400, 'alerta' => false],
            ])->assertStatus(200);

        $alerta->refresh();
        $this->assertEquals('resuelta', $alerta->estado);
        $this->assertNotNull($alerta->resuelta_en);
    }

    public function test_esp32_disconnection_and_recovery_alerts(): void
    {
        // Crear lectura antigua (> 120s atrás)
        SensorData::create([
            'device_id' => 'esp32_gases_01',
            'tipo' => 'gases_toxicos',
            'payload' => ['mq7_co' => 900, 'mq135_aire' => 300, 'alerta' => false],
            'recibido_en' => now()->subSeconds(180),
        ]);

        $statusRes = $this->getJson('/api/sensor/esp32/status')->assertStatus(200);
        $statusRes->assertJson([
            'connected' => false,
            'connection_state' => 'desconectado',
        ]);

        $this->assertDatabaseHas('alertas', [
            'origen' => 'esp32_gases_01',
            'tipo' => 'desconexion_dispositivo',
            'estado' => 'activa',
        ]);

        // Reconexión al recibir nueva trama
        $this->withHeaders(['X-SENSOR-KEY' => 'test-secret-key'])
            ->postJson('/api/sensor/esp32/recibir', [
                'device_id' => 'esp32_gases_01',
                'tipo' => 'gases_toxicos',
                'mediciones' => ['mq7_co' => 912, 'mq135_aire' => 112, 'alerta' => false],
            ])->assertStatus(200);

        $this->assertDatabaseHas('alertas', [
            'origen' => 'esp32_gases_01',
            'tipo' => 'desconexion_dispositivo',
            'estado' => 'resuelta',
        ]);
    }

    public function test_esp32_live_endpoint_supports_incremental_since_id(): void
    {
        $first = SensorData::create([
            'device_id' => 'esp32_gases_01',
            'tipo' => 'gases_toxicos',
            'payload' => ['mq7_co' => 410, 'mq135_aire' => 100, 'alerta' => false],
            'recibido_en' => now()->subSeconds(10),
        ]);
        $second = SensorData::create([
            'device_id' => 'esp32_gases_01',
            'tipo' => 'gases_toxicos',
            'payload' => ['mq7_co' => 450, 'mq135_aire' => 115, 'alerta' => false],
            'recibido_en' => now(),
        ]);

        $user = \App\Models\User::factory()->create();
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'tecnico', 'guard_name' => 'web']);
        $user->assignRole('tecnico');

        $res = $this->actingAs($user)
            ->getJson('/api/sensor/esp32/live?since_id=' . $first->id)
            ->assertStatus(200)
            ->assertJson([
                'incremental' => true,
                'indicators' => [
                    'latest_id' => $second->id,
                    'total_lecturas' => 2,
                ],
            ]);

        $lecturas = $res->json('lecturas');
        $this->assertCount(1, $lecturas);
        $this->assertEquals($second->id, $lecturas[0]['id']);
    }

    public function test_global_alert_panel_and_sensor_dashboards_render_ok(): void
    {
        $user = \App\Models\User::factory()->create();
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'administrador-principal', 'guard_name' => 'web']);
        $user->assignRole('administrador-principal');

        $this->actingAs($user)->get('/sensors')
            ->assertStatus(200)
            ->assertSee('Monitoreo de monóxido de carbono (MQ-7)')
            ->assertSee('Monitoreo de calidad del aire (MQ-135)')
            ->assertSee('ACTIVACIÓN DEL SISTEMA DE ALARMAS')
            ->assertSee('INICIAR SISTEMA DE ALARMAS')
            ->assertSee('alarma-mina.mp3')
            ->assertDontSee('volume_up')
            ->assertDontSee('AUDIO ACTIVO')
            ->assertDontSee('SILENCIAR')
            ->assertDontSee('ALARMAS SILENCIADAS')
            ->assertDontSee('globalSoundStatusPill');
        $this->actingAs($user)->get('/trabajadores')
            ->assertStatus(200)
            ->assertSee('alarma-mina.mp3')
            ->assertDontSee('volume_up');
        $this->actingAs($user)->get('/areas')
            ->assertStatus(200)
            ->assertSee('alarma-mina.mp3')
            ->assertDontSee('volume_up');
        $this->actingAs($user)->getJson('/api/alertas/ultimas?desde_id=0')
            ->assertStatus(200)
            ->assertJsonStructure(['alertas', 'recientes', 'no_leidas_count', 'activas_count', 'ultimo_id']);
    }

    public function test_esp32_server_ip_can_be_updated_and_persists_without_changing_mac(): void
    {
        $user = \App\Models\User::factory()->create();
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'tecnico', 'guard_name' => 'web']);
        $user->assignRole('tecnico');

        // 1. Cambiar IP a 10.1.33.111
        $this->actingAs($user)
            ->postJson('/api/sensor/esp32/config', ['ip' => '10.1.33.111'])
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'ip' => '10.1.33.111',
                'mac' => '00:4B:12:35:3E:00',
            ]);

        // 2. Recargar módulo ESP32 y verificar persistencia
        $this->actingAs($user)->get('/sensors/esp32')
            ->assertStatus(200)
            ->assertSee('10.1.33.111')
            ->assertSee('00:4B:12:35:3E:00');

        // 3. Cambiar a otra IP válida y comprobar que no vuelve a la anterior ni duplica esp32_config
        $this->actingAs($user)
            ->postJson('/api/sensor/esp32/config', ['ip' => '10.1.33.200'])
            ->assertStatus(200)
            ->assertJson(['success' => true, 'ip' => '10.1.33.200']);

        $this->assertEquals(1, SensorData::where('device_id', 'esp32_config')->count());

        $this->actingAs($user)
            ->getJson('/api/sensor/esp32/config')
            ->assertStatus(200)
            ->assertJson(['ip' => '10.1.33.200', 'mac' => '00:4B:12:35:3E:00']);

        $this->actingAs($user)
            ->postJson('/api/sensor/esp32/connect')
            ->assertStatus(200)
            ->assertJson(['ip' => '10.1.33.200', 'mac' => '00:4B:12:35:3E:00']);
    }

    public function test_second_esp32_vital_signs_integrates_independently_and_clears_when_no_signal(): void
    {
        // 1. Enviar lectura de gases (ESP32 N.º 1)
        $this->withHeaders(['X-SENSOR-KEY' => 'test-secret-key'])
            ->postJson('/api/sensor/esp32/recibir', [
                'device_id' => 'esp32_gases_01',
                'tipo' => 'gases_toxicos',
                'mediciones' => ['mq7_co' => 850, 'mq135_aire' => 210, 'alerta' => false],
            ])->assertStatus(200);

        // 2. Enviar lectura válida de signos vitales (ESP32 N.º 2)
        $this->withHeaders(['X-SENSOR-KEY' => 'test-secret-key'])
            ->postJson('/api/sensor/esp32/recibir', [
                'device_id' => 'esp32_signos_01',
                'tipo' => 'signos_vitales',
                'mediciones' => [
                    'bpm' => 78.5,
                    'spo2' => 98.0,
                    'senal_valida' => true,
                    'estado' => 'activo',
                ],
            ])->assertStatus(200)
            ->assertJson([
                'success' => true,
                'estado_general' => 'normal',
            ]);

        $bpmSensor = Sensor::where('device_id', 'esp32_signos_01_bpm')->first();
        $spo2Sensor = Sensor::where('device_id', 'esp32_signos_01_spo2')->first();
        $this->assertNotNull($bpmSensor);
        $this->assertNotNull($spo2Sensor);

        $this->assertDatabaseHas('lectura_sensor', [
            'Id_Sensor' => $bpmSensor->id,
            'Valor' => 78.5,
            'Unidad' => 'bpm',
        ]);
        $this->assertDatabaseHas('lectura_sensor', [
            'Id_Sensor' => $spo2Sensor->id,
            'Valor' => 98.0,
            'Unidad' => '%',
        ]);

        // 3. Enviar pérdida de señal (MAX30102 sin dedo) -> no debe retener BPM/SpO2 previos y debe generar alerta de sin pulso
        $this->withHeaders(['X-SENSOR-KEY' => 'test-secret-key'])
            ->postJson('/api/sensor/esp32/recibir', [
                'device_id' => 'esp32_signos_01',
                'tipo' => 'signos_vitales',
                'mediciones' => [
                    'bpm' => null,
                    'spo2' => null,
                    'senal_valida' => false,
                    'estado' => 'sin_senal',
                ],
            ])->assertStatus(200)
            ->assertJsonPath('sensores.alert_action', 'sin_pulso_creada');

        $this->assertDatabaseHas('alertas', [
            'origen' => 'esp32_signos_01',
            'sensor_nombre' => 'MAX30102 Sin Pulso / Señal',
            'tipo' => 'signos_vitales',
            'estado' => 'activa',
        ]);

        $user = \App\Models\User::factory()->create();
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'tecnico', 'guard_name' => 'web']);
        $user->assignRole('tecnico');

        $live = $this->actingAs($user)->getJson('/api/sensor/esp32/live')->assertStatus(200);
        $live->assertJson([
            'indicators' => ['total_lecturas' => 1],
            'vital_signs' => [
                'device_id' => 'esp32_signos_01',
                'status' => [
                    'connected' => true,
                    'senal_valida' => false,
                    'estado_senal' => 'sin_senal',
                    'bpm' => null,
                    'spo2' => null,
                ],
                'indicators' => ['total_lecturas' => 2],
            ],
        ]);

        // Verificar que los historiales no se mezclan y la vista /sensors carga la tarjeta de signos vitales
        $this->assertCount(1, $live->json('lecturas'));
        $this->assertCount(2, $live->json('vital_signs.lecturas'));
        $this->actingAs($user)->get('/sensors')
            ->assertStatus(200)
            ->assertSee('ESP32 N.º 2 — Signos Vitales (MAX30102 + OLED)')
            ->assertSee('Movimiento (MPU-6050) y Vibración (SW-1801P)');
    }

    public function test_mpu6050_and_sw1801p_persist_decimal_precision_and_handle_unavailable_mpu(): void
    {
        $this->withHeaders(['X-SENSOR-KEY' => 'test-secret-key'])
            ->postJson('/api/sensor/esp32/recibir', [
                'device_id' => 'esp32_gases_01',
                'tipo' => 'gases_toxicos',
                'mediciones' => [
                    'mq7_co' => 910,
                    'mq135_aire' => 240,
                    'mpu6050_disponible' => true,
                    'aceleracion_x_g' => 0.1234,
                    'aceleracion_y_g' => -0.5678,
                    'aceleracion_z_g' => 0.9876,
                    'giroscopio_x_dps' => 12.3456,
                    'giroscopio_y_dps' => -4.3210,
                    'giroscopio_z_dps' => 0.0123,
                    'vibracion_detectada' => false,
                    'alerta_gases' => false,
                    'alerta' => false,
                    'estado' => 'normal',
                ],
            ])
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'tipo_alerta' => 'normal',
            ]);

        $row1 = SensorData::where('device_id', 'esp32_gases_01')->orderByDesc('id')->first();
        $this->assertTrue($row1->mpu6050_disponible);
        $this->assertEqualsWithDelta(0.1234, $row1->aceleracion_x_g, 0.0001);
        $this->assertEqualsWithDelta(-0.5678, $row1->aceleracion_y_g, 0.0001);
        $this->assertEqualsWithDelta(0.9876, $row1->aceleracion_z_g, 0.0001);
        $this->assertEqualsWithDelta(12.3456, $row1->giroscopio_x_dps, 0.0001);
        $this->assertEqualsWithDelta(-4.3210, $row1->giroscopio_y_dps, 0.0001);
        $this->assertEqualsWithDelta(0.0123, $row1->giroscopio_z_dps, 0.0001);
        $this->assertFalse($row1->vibracion_detectada);

        // Enviar paquete con MPU-6050 no disponible (ejes nulos)
        $this->withHeaders(['X-SENSOR-KEY' => 'test-secret-key'])
            ->postJson('/api/sensor/esp32/recibir', [
                'device_id' => 'esp32_gases_01',
                'tipo' => 'gases_toxicos',
                'mediciones' => [
                    'mq7_co' => 920,
                    'mq135_aire' => 245,
                    'mpu6050_disponible' => false,
                    'aceleracion_x_g' => 9.9999, // debe ignorarse si mpu6050_disponible es false
                    'aceleracion_y_g' => null,
                    'aceleracion_z_g' => null,
                    'giroscopio_x_dps' => null,
                    'giroscopio_y_dps' => null,
                    'giroscopio_z_dps' => null,
                    'vibracion_detectada' => false,
                    'alerta_gases' => false,
                    'alerta' => false,
                    'estado' => 'mpu_no_disponible',
                ],
            ])
            ->assertStatus(200);

        $row2 = SensorData::where('device_id', 'esp32_gases_01')->orderByDesc('id')->first();
        $this->assertFalse($row2->mpu6050_disponible);
        $this->assertNull($row2->aceleracion_x_g);
        $this->assertNull($row2->aceleracion_y_g);
        $this->assertNull($row2->aceleracion_z_g);
        $this->assertNull($row2->giroscopio_x_dps);
        $this->assertNull($row2->giroscopio_y_dps);
        $this->assertNull($row2->giroscopio_z_dps);
        $this->assertEquals('mpu_no_disponible', $row2->estado_dispositivo);
    }

    public function test_alert_differentiation_for_gases_vibration_and_combined(): void
    {
        // 1. Solo vibración -> alerta_vibracion
        $this->withHeaders(['X-SENSOR-KEY' => 'test-secret-key'])
            ->postJson('/api/sensor/esp32/recibir', [
                'device_id' => 'esp32_gases_01',
                'tipo' => 'gases_toxicos',
                'mediciones' => [
                    'mq7_co' => 800,
                    'mq135_aire' => 200,
                    'mpu6050_disponible' => true,
                    'aceleracion_x_g' => 0.4500,
                    'aceleracion_y_g' => 0.1200,
                    'aceleracion_z_g' => 1.2500,
                    'giroscopio_x_dps' => 3.5,
                    'giroscopio_y_dps' => 1.2,
                    'giroscopio_z_dps' => 0.8,
                    'vibracion_detectada' => true,
                    'alerta_gases' => false,
                    'alerta' => true,
                    'estado' => 'alerta_vibracion',
                ],
            ])
            ->assertStatus(200)
            ->assertJson(['tipo_alerta' => 'alerta_vibracion']);

        $this->assertDatabaseHas('alertas', [
            'origen' => 'esp32_gases_01',
            'sensor_nombre' => 'SW-1801P Vibración',
            'tipo' => 'movimiento_tierra',
            'estado' => 'activa',
        ]);

        // 2. Solo gases -> alerta_gases (resuelve vibración)
        $this->withHeaders(['X-SENSOR-KEY' => 'test-secret-key'])
            ->postJson('/api/sensor/esp32/recibir', [
                'device_id' => 'esp32_gases_01',
                'tipo' => 'gases_toxicos',
                'mediciones' => [
                    'mq7_co' => 2350,
                    'mq135_aire' => 300,
                    'mpu6050_disponible' => true,
                    'aceleracion_x_g' => 0.01,
                    'aceleracion_y_g' => 0.02,
                    'aceleracion_z_g' => 1.00,
                    'giroscopio_x_dps' => 0.1,
                    'giroscopio_y_dps' => 0.1,
                    'giroscopio_z_dps' => 0.1,
                    'vibracion_detectada' => false,
                    'alerta_gases' => true,
                    'alerta' => true,
                    'estado' => 'alerta_gases',
                ],
            ])
            ->assertStatus(200)
            ->assertJson(['tipo_alerta' => 'alerta_gases']);

        $this->assertDatabaseHas('alertas', [
            'origen' => 'esp32_gases_01',
            'sensor_nombre' => 'SW-1801P Vibración',
            'estado' => 'resuelta',
        ]);

        // 3. Combinada -> alerta_combinada
        $this->withHeaders(['X-SENSOR-KEY' => 'test-secret-key'])
            ->postJson('/api/sensor/esp32/recibir', [
                'device_id' => 'esp32_gases_01',
                'tipo' => 'gases_toxicos',
                'mediciones' => [
                    'mq7_co' => 2700,
                    'mq135_aire' => 3300,
                    'mpu6050_disponible' => true,
                    'aceleracion_x_g' => 0.85,
                    'aceleracion_y_g' => -0.65,
                    'aceleracion_z_g' => 1.40,
                    'giroscopio_x_dps' => 15.0,
                    'giroscopio_y_dps' => -12.0,
                    'giroscopio_z_dps' => 8.0,
                    'vibracion_detectada' => true,
                    'alerta_gases' => true,
                    'alerta' => true,
                    'estado' => 'alerta_combinada',
                ],
            ])
            ->assertStatus(200)
            ->assertJson(['tipo_alerta' => 'alerta_combinada']);

        $user = \App\Models\User::factory()->create();
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'tecnico', 'guard_name' => 'web']);
        $user->assignRole('tecnico');

        $this->actingAs($user)
            ->getJson('/api/sensor/esp32/live')
            ->assertStatus(200)
            ->assertJsonPath('status.mpu_sw.tipo_alerta', 'alerta_combinada')
            ->assertJsonPath('status.mpu_sw.vibracion_detectada', true)
            ->assertJsonPath('status.mpu_sw.alerta_gases', true);
    }

    public function test_unauthenticated_esp32_request_with_mpu_fields_is_rejected(): void
    {
        $this->postJson('/api/sensor/esp32/recibir', [
            'device_id' => 'esp32_gases_01',
            'tipo' => 'gases_toxicos',
            'mediciones' => [
                'mq7_co' => 900,
                'mq135_aire' => 200,
                'alerta' => false,
                'vibracion_detectada' => true,
            ],
        ])->assertStatus(401);
    }

    public function test_history_filtering_by_date_time_and_device(): void
    {
        $old = SensorData::create([
            'device_id' => 'esp32_gases_01',
            'tipo' => 'gases_toxicos',
            'payload' => ['mq7_co' => 1411, 'mq135_aire' => 111, 'alerta' => false],
            'recibido_en' => now()->subDays(3),
            'vibracion_detectada' => false,
            'alerta_gases' => false,
            'alerta_general' => false,
        ]);

        $recent = SensorData::create([
            'device_id' => 'esp32_gases_01',
            'tipo' => 'gases_toxicos',
            'payload' => ['mq7_co' => 1888, 'mq135_aire' => 222, 'alerta' => false],
            'recibido_en' => now()->subMinutes(5),
            'vibracion_detectada' => true,
            'alerta_gases' => false,
            'alerta_general' => true,
        ]);

        $user = \App\Models\User::factory()->create();
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'tecnico', 'guard_name' => 'web']);
        $user->assignRole('tecnico');

        $desde = now()->subHours(1)->format('Y-m-d\TH:i');
        $hasta = now()->addMinutes(10)->format('Y-m-d\TH:i');

        $this->actingAs($user)
            ->get('/sensors?esp32_device=esp32_gases_01&fecha_desde=' . urlencode($desde) . '&fecha_hasta=' . urlencode($hasta))
            ->assertStatus(200)
            ->assertSee('1888')
            ->assertDontSee('1411');

        $this->assertNotNull($old->id);
        $this->assertNotNull($recent->id);
    }
}
