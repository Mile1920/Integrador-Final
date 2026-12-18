<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Fase F: verificación de las restricciones de acceso por rol.
 *
 * Comprueba que cada rol puede ver su dashboard y que las rutas sensibles
 * (áreas, trabajadores, reportes) respetan el middleware "role:".
 */
class PermisosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Evita llamadas reales a Firebase durante las pruebas.
        Http::fake(['*' => Http::response([], 200)]);
    }

    private function usuarioConRol(string $rol): User
    {
        $role = Role::firstOrCreate(['name' => $rol]);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public static function rolesProvider(): array
    {
        return [
            'administrador-principal' => ['administrador-principal'],
            'administrador-area'      => ['administrador-area'],
            'tecnico'                 => ['tecnico'],
            'trabajador'              => ['trabajador'],
        ];
    }

    /**
     * Cada rol debe poder renderizar su propio dashboard.
     */
    #[DataProvider('rolesProvider')]
    public function test_cada_rol_renderiza_su_dashboard(string $rol): void
    {
        $response = $this->actingAs($this->usuarioConRol($rol))->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Rol:');
    }

    public function test_el_administrador_principal_accede_a_reportes_areas_y_trabajadores(): void
    {
        $admin = $this->usuarioConRol('administrador-principal');

        $this->actingAs($admin)->get('/reportes')->assertOk();
        $this->actingAs($admin)->get('/areas')->assertOk();
        $this->actingAs($admin)->get('/trabajadores')->assertOk();
    }

    public function test_el_administrador_de_area_accede_a_areas_y_trabajadores(): void
    {
        $admin = $this->usuarioConRol('administrador-area');

        $this->actingAs($admin)->get('/areas')->assertOk();
        $this->actingAs($admin)->get('/trabajadores')->assertOk();
    }

    public function test_el_tecnico_no_accede_a_areas_ni_trabajadores(): void
    {
        $tecnico = $this->usuarioConRol('tecnico');

        $this->actingAs($tecnico)->get('/areas')->assertForbidden();
        $this->actingAs($tecnico)->get('/trabajadores')->assertForbidden();
    }

    public function test_el_trabajador_no_accede_a_areas_ni_trabajadores(): void
    {
        $trabajador = $this->usuarioConRol('trabajador');

        $this->actingAs($trabajador)->get('/areas')->assertForbidden();
        $this->actingAs($trabajador)->get('/trabajadores')->assertForbidden();
    }

    public function test_el_tecnico_accede_al_centro_de_reportes(): void
    {
        // El middleware de la ruta admite tecnico (aunque el menú lateral solo lo
        // muestre al administrador principal: discrepancia preexistente, no modificada).
        $this->actingAs($this->usuarioConRol('tecnico'))->get('/reportes')->assertOk();
    }

    public function test_el_trabajador_no_accede_al_centro_de_reportes(): void
    {
        $this->actingAs($this->usuarioConRol('trabajador'))->get('/reportes')->assertForbidden();
    }

    public function test_solo_el_administrador_principal_accede_a_auditoria_y_backups(): void
    {
        $principal = $this->usuarioConRol('administrador-principal');
        $tecnico = $this->usuarioConRol('tecnico');

        $this->actingAs($principal)->get('/auditoria')->assertOk();
        $this->actingAs($principal)->get('/backups')->assertOk();

        $this->actingAs($tecnico)->get('/auditoria')->assertForbidden();
        $this->actingAs($tecnico)->get('/backups')->assertForbidden();
    }

    public function test_el_menu_lateral_muestra_reportes_solo_al_administrador_principal(): void
    {
        $principal = $this->usuarioConRol('administrador-principal');
        $adminArea = $this->usuarioConRol('administrador-area');

        $this->actingAs($principal)->get('/dashboard')
            ->assertOk()
            ->assertSee(route('reportes.index'));

        $this->actingAs($adminArea)->get('/dashboard')
            ->assertOk()
            ->assertDontSee(route('reportes.index'));
    }
}
