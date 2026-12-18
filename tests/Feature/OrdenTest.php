<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Cargo;
use App\Models\Trabajador;
use App\Models\User;
use App\Support\Orden;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Fase D: búsqueda y ordenamiento con lista blanca.
 */
class OrdenTest extends TestCase
{
    use RefreshDatabase;

    private const MAPA = [
        'nombre_asc'  => [['nombre', 'asc']],
        'nombre_desc' => [['nombre', 'desc']],
        'ci_asc'      => [['ci', 'asc']],
    ];

    public function test_es_valido_solo_acepta_claves_de_la_lista_blanca(): void
    {
        $this->assertTrue(Orden::esValido('nombre_asc', self::MAPA));
        $this->assertFalse(Orden::esValido('nombre; DROP TABLE users--', self::MAPA));
        $this->assertFalse(Orden::esValido(null, self::MAPA));
    }

    public function test_aplicar_usa_el_orden_por_defecto_ante_un_valor_desconocido(): void
    {
        $sql = Orden::aplicar(Trabajador::query(), 'inventado', self::MAPA, 'nombre_asc')->toSql();

        $this->assertStringContainsString('order by "nombre" asc', strtolower($sql));
    }

    public function test_aplicar_no_permite_inyeccion_sql(): void
    {
        $sql = Orden::aplicar(Trabajador::query(), 'nombre; DROP TABLE users--', self::MAPA, 'nombre_asc')->toSql();

        $this->assertStringNotContainsString('drop table', strtolower($sql));
        $this->assertStringContainsString('order by "nombre" asc', strtolower($sql));
    }

    public function test_el_listado_ordena_por_ci_ascendente(): void
    {
        $role = Role::create(['name' => 'administrador-principal']);
        $admin = User::factory()->create();
        $admin->assignRole($role);

        $area = Area::create(['nombre' => 'Pruebas', 'activo' => true]);
        $cargo = Cargo::create(['nombre' => 'Pruebas', 'activo' => true]);

        foreach ([['Alto', '9000000'], ['Bajo', '1000000'], ['Medio', '5000000']] as $i => [$nombre, $ci]) {
            Trabajador::create([
                'nombre' => $nombre,
                'ap_paterno' => 'Apellido',
                'ci' => $ci,
                'email' => "trabajador{$i}@example.com",
                'area_id' => $area->id,
                'cargo_id' => $cargo->id,
                'activo' => true,
            ]);
        }

        $response = $this->actingAs($admin)->get('/trabajadores?orden=ci_asc');

        $response->assertOk();
        $response->assertSeeInOrder(['1000000', '5000000', '9000000']);
    }

    public function test_el_listado_ignora_un_orden_invalido_sin_error(): void
    {
        $role = Role::create(['name' => 'administrador-principal']);
        $admin = User::factory()->create();
        $admin->assignRole($role);

        $response = $this->actingAs($admin)->get('/trabajadores?orden=nombre;DROP TABLE users--');

        $response->assertOk();
    }
}
