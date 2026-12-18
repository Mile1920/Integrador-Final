<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Sensor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Mine2DMapTest extends TestCase
{
    use RefreshDatabase;

    private function usuarioConRol(string $rol): User
    {
        $role = Role::firstOrCreate(['name' => $rol]);
        $user = User::factory()->create();
        $user->assignRole($role);
        return $user;
    }

    public function test_todos_los_roles_autorizados_pueden_ver_mapa_2d(): void
    {
        $area = Area::create(['nombre' => 'Hundimiento 2', 'nivel' => '-105', 'activo' => true]);
        $sensor = Sensor::create([
            'device_id' => 'sensor_gases_toxicos_test',
            'nombre' => 'Sensor Gases Galería Norte',
            'area_id' => $area->id,
            'separacion_m' => 15.5,
            'activo' => true,
            'estado' => 'activo',
        ]);

        foreach (['administrador-principal', 'administrador-area', 'tecnico', 'trabajador'] as $rol) {
            $user = $this->usuarioConRol($rol);
            $response = $this->actingAs($user)->get(route('business.flow.mine2d'));

            $response->assertOk();
            $response->assertSee('Mapa 2D — Mina Subterránea');
            $response->assertSee('Nivel -105');
            $response->assertSee('Hundimiento 2');
            $response->assertSee('sensor_gases_toxicos_test');
            $response->assertSee('sensorDetailPanel');
            $response->assertSee('filterTipo');
            $response->assertSee('filterRiesgo');
        }
    }

    public function test_endpoint_telemetria_retorna_json_completo_del_sensor(): void
    {
        $user = $this->usuarioConRol('administrador-principal');
        $area = Area::create(['nombre' => 'Cuadro San Caetano 3', 'nivel' => '-150', 'activo' => true]);
        $sensor = Sensor::create([
            'device_id' => 'sensor_movimiento_tierra_test',
            'nombre' => 'Acelerómetro Sismo Lab 3',
            'area_id' => $area->id,
            'separacion_m' => 45.0,
            'activo' => true,
            'estado' => 'activo',
        ]);

        $response = $this->actingAs($user)->get(route('business.flow.mine2d.sensor', $sensor->id));

        $response->assertOk();
        $response->assertJsonStructure([
            'success',
            'sensor' => [
                'id',
                'device_id',
                'nombre',
                'tipo_key',
                'tipo_nombre',
                'galeria_nombre',
                'nivel',
                'ubicacion_texto',
                'valor_actual',
                'unidad',
                'umbral_min',
                'umbral_max',
                'riesgo_nivel',
                'riesgo_etiqueta',
                'color_hex',
                'historial',
            ],
        ]);
        $response->assertJson([
            'success' => true,
            'sensor' => [
                'device_id' => 'sensor_movimiento_tierra_test',
                'galeria_nombre' => 'Cuadro San Caetano 3',
                'nivel' => '-150',
            ],
        ]);
    }
}
