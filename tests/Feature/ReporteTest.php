<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Fase E: módulo de reportes (rutas, filtros y PDF).
 */
class ReporteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Evita llamadas reales a Firebase durante las pruebas.
        Http::fake(['*' => Http::response([], 200)]);
    }

    private function admin(): User
    {
        $role = Role::firstOrCreate(['name' => 'administrador-principal']);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_el_centro_de_reportes_carga_sin_error(): void
    {
        $this->actingAs($this->admin())->get('/reportes')->assertOk();
    }

    public function test_el_reporte_de_trabajadores_carga_y_muestra_estadisticas(): void
    {
        $response = $this->actingAs($this->admin())->get('/reportes/trabajadores');

        $response->assertOk();
        $response->assertSee('Reporte de Trabajadores');
        $response->assertSee('Total Registrados');
        $response->assertSee('Con Acceso');
    }

    public function test_el_reporte_de_trabajadores_exporta_pdf(): void
    {
        $response = $this->actingAs($this->admin())->get('/reportes/trabajadores/pdf');

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_el_reporte_de_incidentes_exporta_pdf(): void
    {
        $response = $this->actingAs($this->admin())->get('/reportes/incidentes/pdf');

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_el_reporte_completo_exporta_pdf(): void
    {
        $response = $this->actingAs($this->admin())->get('/reportes/completo/pdf');

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }
}
