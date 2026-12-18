<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Auditoria;
use App\Models\Cargo;
use App\Models\Incidente;
use App\Models\Ingreso;
use App\Models\Sensor;
use App\Models\SensorData;
use App\Models\ToolRequest;
use App\Models\Trabajador;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TablasYDetalleTrabajadorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake(['*' => Http::response([], 200)]);
    }

    private function crearUsuarioConRol(string $rol, array $attrs = []): User
    {
        $role = Role::firstOrCreate(['name' => $rol]);
        $user = User::factory()->create($attrs);
        $user->assignRole($role);
        return $user;
    }

    public function test_sidebar_contiene_controles_dinamicos_tooltips_y_cierre_movil(): void
    {
        $admin = $this->crearUsuarioConRol('administrador-principal');

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('id="sidebarToggle"', false);
        $response->assertSee('id="sidebarCloseMobile"', false);
        $response->assertSee('data-tooltip="Trabajadores"', false);
        $response->assertSee('sidebar-text', false);
    }

    public function test_trabajadores_paginacion_por_defecto_10_y_selectores_12_25_50(): void
    {
        $admin = $this->crearUsuarioConRol('administrador-principal');
        $area = Area::create(['nombre' => 'Interior Mina', 'activo' => true]);
        $cargo = Cargo::create(['nombre' => 'Perforista', 'activo' => true]);

        for ($i = 1; $i <= 15; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            Trabajador::create([
                'nombre' => "Trabajador{$num}",
                'ap_paterno' => "Paterno{$num}",
                'ap_materno' => "Materno{$num}",
                'ci' => "70000{$num}",
                'email' => "t{$num}@example.com",
                'area_id' => $area->id,
                'cargo_id' => $cargo->id,
                'activo' => true,
            ]);
        }

        // Por defecto muestra 10 registros y mensaje Mostrando 1-10 de 15
        $r10 = $this->actingAs($admin)->get('/trabajadores?orden=nombre_asc');
        $r10->assertOk();
        $r10->assertSee('7000001');
        $r10->assertSee('7000010');
        $r10->assertDontSee('7000011');
        $r10->assertSee('Mostrar registros:');
        $r10->assertSee('1-10', false);
        $r10->assertSee('15', false);

        // Con per_page=12 muestra 12
        $r12 = $this->actingAs($admin)->get('/trabajadores?orden=nombre_asc&per_page=12');
        $r12->assertOk();
        $r12->assertSee('7000012');
        $r12->assertDontSee('7000013');

        // Con per_page=25 muestra los 15
        $r25 = $this->actingAs($admin)->get('/trabajadores?orden=nombre_asc&per_page=25');
        $r25->assertOk();
        $r25->assertSee('7000015');

        // Página 2 conserva orden y filtros
        $rPage2 = $this->actingAs($admin)->get('/trabajadores?orden=nombre_asc&per_page=10&page=2');
        $rPage2->assertOk();
        $rPage2->assertSee('7000011');
        $rPage2->assertDontSee('7000001');
    }

    public function test_trabajadores_busqueda_insensible_espacios_y_columnas_separadas(): void
    {
        $admin = $this->crearUsuarioConRol('administrador-principal');
        $area = Area::create(['nombre' => 'Socavón Central', 'activo' => true]);
        $cargo = Cargo::create(['nombre' => 'Operador', 'activo' => true]);

        Trabajador::create([
            'nombre' => 'Carlos',
            'ap_paterno' => 'Quispe',
            'ap_materno' => 'Mamani',
            'ci' => '8392014',
            'n_ficha' => 'F-901',
            'pin' => 'PIN-441',
            'email' => 'carlos@example.com',
            'area_id' => $area->id,
            'cargo_id' => $cargo->id,
            'activo' => true,
        ]);

        Trabajador::create([
            'nombre' => 'Lucia',
            'ap_paterno' => 'Flores',
            'ap_materno' => 'Condori',
            'ci' => '9911223',
            'email' => 'lucia@example.com',
            'area_id' => $area->id,
            'cargo_id' => $cargo->id,
            'activo' => true,
        ]);

        $res = $this->actingAs($admin)->get('/trabajadores?q=%20%20cArLoS%20%20qUiSpE%20');
        $res->assertOk();
        $res->assertSeeInOrder(['<thead', 'Nombre', 'Apellido Paterno', 'Apellido Materno', 'CI'], false);
        $res->assertSee('Carlos');
        $res->assertSee('Quispe');
        $res->assertSee('Mamani');
        $res->assertSee('8392014');
        $res->assertDontSee('9911223');

        // Búsqueda por CI parcial y ficha/PIN
        $this->actingAs($admin)->get('/trabajadores?q=8392')->assertOk()->assertSee('8392014')->assertDontSee('9911223');
        $this->actingAs($admin)->get('/trabajadores?q=F-901')->assertOk()->assertSee('8392014')->assertDontSee('9911223');
        $this->actingAs($admin)->get('/trabajadores?q=PIN-441')->assertOk()->assertSee('8392014')->assertDontSee('9911223');
    }

    public function test_trabajadores_ordenamiento_por_multiples_criterios_e_inyeccion_sql_segura(): void
    {
        $admin = $this->crearUsuarioConRol('administrador-principal');
        $area = Area::create(['nombre' => 'Nivel 100', 'activo' => true]);
        $cargo = Cargo::create(['nombre' => 'Ayudante', 'activo' => true]);

        Trabajador::create([
            'nombre' => 'Zulema',
            'ap_paterno' => 'Alvarez',
            'ap_materno' => 'Zeballos',
            'ci' => '3000001',
            'email' => 'z@example.com',
            'area_id' => $area->id,
            'cargo_id' => $cargo->id,
            'activo' => false,
        ]);

        Trabajador::create([
            'nombre' => 'Andres',
            'ap_paterno' => 'Zapata',
            'ap_materno' => 'Arce',
            'ci' => '1000002',
            'email' => 'a@example.com',
            'area_id' => $area->id,
            'cargo_id' => $cargo->id,
            'activo' => true,
        ]);

        $this->actingAs($admin)->get('/trabajadores?orden=ap_paterno_asc')->assertOk()->assertSeeInOrder(['Alvarez', 'Zapata']);
        $this->actingAs($admin)->get('/trabajadores?orden=ap_paterno_desc')->assertOk()->assertSeeInOrder(['Zapata', 'Alvarez']);
        $this->actingAs($admin)->get('/trabajadores?orden=ap_materno_asc')->assertOk()->assertSeeInOrder(['Arce', 'Zeballos']);
        $this->actingAs($admin)->get('/trabajadores?orden=nombre_asc')->assertOk()->assertSeeInOrder(['Andres', 'Zulema']);
        $this->actingAs($admin)->get('/trabajadores?orden=estado_desc')->assertOk()->assertSeeInOrder(['Andres', 'Zulema']);
        $this->actingAs($admin)->get('/trabajadores?orden=nombre_asc;DROP%20TABLE%20users')->assertOk();
    }

    public function test_ver_detalles_trabajador_solo_lectura_y_control_de_permisos(): void
    {
        $areaA = Area::create(['nombre' => 'Sector Norte', 'nivel' => 'Nivel 1', 'activo' => true]);
        $areaB = Area::create(['nombre' => 'Sector Sur', 'nivel' => 'Nivel 2', 'activo' => true]);
        $cargo = Cargo::create(['nombre' => 'Capataz', 'activo' => true]);

        $userTrab = $this->crearUsuarioConRol('trabajador', [
            'nombre' => 'Mario',
            'ap_paterno' => 'Choque',
            'ap_materno' => 'Nina',
            'ci' => '5544332',
        ]);

        $trabajadorA = Trabajador::create([
            'nombre' => 'Mario',
            'ap_paterno' => 'Choque',
            'ap_materno' => 'Nina',
            'ci' => '5544332',
            'email' => 'mario@example.com',
            'celular' => '71234567',
            'fecha_nacimiento' => '1992-05-15',
            'pin' => '1234',
            'n_ficha' => 'FIC-12',
            'area_id' => $areaA->id,
            'cargo_id' => $cargo->id,
            'user_id' => $userTrab->id,
            'activo' => true,
        ]);

        $trabajadorB = Trabajador::create([
            'nombre' => 'Pedro',
            'ap_paterno' => 'Rojas',
            'ap_materno' => 'Vega',
            'ci' => '6677889',
            'email' => 'pedro@example.com',
            'area_id' => $areaB->id,
            'cargo_id' => $cargo->id,
            'activo' => true,
        ]);

        $adminPrincipal = $this->crearUsuarioConRol('administrador-principal');
        $adminAreaA = $this->crearUsuarioConRol('administrador-area');
        Trabajador::create([
            'nombre' => 'Jefe',
            'ap_paterno' => 'AreaA',
            'ap_materno' => 'Mina',
            'ci' => '9090901',
            'email' => 'jefea@example.com',
            'area_id' => $areaA->id,
            'cargo_id' => $cargo->id,
            'user_id' => $adminAreaA->id,
            'activo' => true,
        ]);
        $tecnico = $this->crearUsuarioConRol('tecnico');

        // El listado optimizado muestra 9 columnas esenciales, botón compacto Ver con tooltip y menú desplegable
        $indexResp = $this->actingAs($adminPrincipal)->get('/trabajadores');
        $indexResp->assertOk();
        $indexResp->assertSeeInOrder(['<thead', 'ID', 'Nombre', 'Apellido Paterno', 'Apellido Materno', 'CI', 'Área', 'Cargo', 'Estado', 'Acciones'], false);
        $indexResp->assertDontSee('<th>Email</th>', false);
        $indexResp->assertDontSee('<th>Celular</th>', false);
        $indexResp->assertDontSee('<th>Edad</th>', false);
        $indexResp->assertDontSee('<th>Foto</th>', false);
        $indexResp->assertDontSee('Ver detalles');
        $indexResp->assertSee('btn-worker-action', false);
        $indexResp->assertSee('fa-eye', false);
        $indexResp->assertSee('Visualizar información completa');
        $indexResp->assertDontSee('<span>Ver</span>', false);
        $indexResp->assertSee(route('trabajadores.show', $trabajadorA));
        $indexResp->assertSee('data-worker-action="ingreso"', false);
        $indexResp->assertSee('data-worker-action="salida"', false);
        $indexResp->assertSee('Enviar alerta SOS');

        // La información secundaria no saturada en la tabla sí está completa en la ficha Ver
        $showResp = $this->actingAs($adminPrincipal)->get(route('trabajadores.show', $trabajadorA));
        $showResp->assertOk();
        $showResp->assertSee('Información Personal');
        $showResp->assertSee('Información Laboral');
        $showResp->assertSee('Información de Contacto');
        $showResp->assertSee('Información del Sistema');
        $showResp->assertSee('Mario');
        $showResp->assertSee('Choque');
        $showResp->assertSee('Nina');
        $showResp->assertSee('5544332');
        $showResp->assertSee('mario@example.com');
        $showResp->assertSee('71234567');
        $showResp->assertSee('15/05/1992');
        $showResp->assertSee('Volver a trabajadores');
        $showResp->assertDontSee('name="_method" value="PUT"', false);
        $showResp->assertDontSee('name="_method" value="DELETE"', false);

        // Admin de área accede a trabajador de su área y es bloqueado (403) en otra área
        $this->actingAs($adminAreaA)->get(route('trabajadores.show', $trabajadorA))->assertOk();
        $this->actingAs($adminAreaA)->get(route('trabajadores.show', $trabajadorB))->assertForbidden();

        // Técnico y trabajador no pueden acceder a detalles administrativos de trabajador
        $this->actingAs($tecnico)->get(route('trabajadores.show', $trabajadorA))->assertForbidden();
        $this->actingAs($userTrab)->get(route('trabajadores.show', $trabajadorA))->assertForbidden();
    }

    public function test_otras_tablas_paginadas_ordenables_y_con_columnas_separadas(): void
    {
        $admin = $this->crearUsuarioConRol('administrador-principal', [
            'nombre' => 'Root',
            'ap_paterno' => 'Admin',
            'ap_materno' => 'Porco',
            'ci' => '1000000',
        ]);
        $area = Area::create(['nombre' => 'Galería Principal', 'nivel' => 'Nivel 0', 'activo' => true]);
        $cargo = Cargo::create(['nombre' => 'Seguridad', 'activo' => true]);

        $trab = Trabajador::create([
            'nombre' => 'Elena',
            'ap_paterno' => 'Ticona',
            'ap_materno' => 'Pinto',
            'ci' => '4455667',
            'email' => 'elena@example.com',
            'area_id' => $area->id,
            'cargo_id' => $cargo->id,
            'activo' => true,
        ]);

        // Incidentes con fecha_reporte distinta a created_at
        Incidente::create([
            'trabajador_id' => $trab->id,
            'area_id' => $area->id,
            'descripcion' => 'Incidente antiguo reporte',
            'gravedad' => 'media',
            'estado' => 'abierto',
            'fecha_reporte' => now()->subDays(5),
        ]);
        Incidente::create([
            'trabajador_id' => $trab->id,
            'area_id' => $area->id,
            'descripcion' => 'Incidente reciente reporte',
            'gravedad' => 'alta',
            'estado' => 'abierto',
            'fecha_reporte' => now(),
        ]);

        ToolRequest::create([
            'user_id' => $admin->id,
            'trabajador_id' => $trab->id,
            'area_id' => $area->id,
            'herramienta' => 'Casco LED',
            'cantidad' => 2,
            'estado' => 'pendiente',
        ]);

        Auditoria::create([
            'Id_Usuario' => $admin->id,
            'Accion' => 'LOGIN',
            'Tabla_Afectada' => 'users',
            'Id_Registro' => $admin->id,
            'Detalle' => 'Prueba auditoria',
            'IP_Origen' => '127.0.0.1',
            'Fecha' => now(),
        ]);

        Ingreso::create([
            'trabajador_id' => $trab->id,
            'area_id' => $area->id,
            'tipo' => 'ingreso',
            'observacion' => 'Nivel 0',
            'registrado_en' => now()->subHours(10),
        ]);

        $sensor = Sensor::create([
            'device_id' => 'ESP-TEST-01',
            'nombre' => 'Gas Sensor Test',
            'area_id' => $area->id,
            'activo' => true,
        ]);

        SensorData::create([
            'device_id' => $sensor->device_id,
            'tipo' => 'gases_toxicos',
            'payload' => ['mq7_co' => 12.5],
            'recibido_en' => now(),
        ]);

        // Verificamos áreas y cargos
        $this->actingAs($admin)->get('/areas?sort=nombre&dir=asc&per_page=12')->assertOk()->assertSee('Mostrar registros:');
        $this->actingAs($admin)->get('/cargos?sort=nombre&dir=asc&per_page=12')->assertOk()->assertSee('Mostrar registros:');

        // Incidentes: orden real y columnas separadas
        $incResp = $this->actingAs($admin)->get('/incidentes?sort=fecha&dir=desc&per_page=10');
        $incResp->assertOk();
        $incResp->assertSeeInOrder(['Incidente reciente reporte', 'Incidente antiguo reporte']);
        $incResp->assertSee('Apellido Paterno');
        $incResp->assertSee('Elena');
        $incResp->assertSee('Ticona');

        // Solicitudes de herramientas
        $trResp = $this->actingAs($admin)->get('/tool-requests?sort=fecha&dir=desc&per_page=10');
        $trResp->assertOk();
        $trResp->assertSee('Casco LED');
        $trResp->assertSee('Apellido Paterno');

        // Auditoría (solo admin principal)
        $audResp = $this->actingAs($admin)->get('/auditoria?sort=fecha&dir=desc&per_page=10');
        $audResp->assertOk();
        $audResp->assertSee('Apellido Paterno');
        $audResp->assertSee('Root');

        // Clasificación, control grupal, alertas, sensores, dispositivos, estadísticas, reportes y backups JSON
        $this->actingAs($admin)->get('/trabajadores/clasificacion')->assertOk()->assertSee('Apellido Paterno');
        $this->actingAs($admin)->get('/control-grupal')->assertOk()->assertSee('Apellido Paterno');
        $this->actingAs($admin)->get('/alerts')->assertOk()->assertSee('Mostrar registros:');
        $this->actingAs($admin)->get('/sensors')->assertOk()->assertSee('Mostrar registros:');
        $this->actingAs($admin)->get('/sensors/devices')->assertOk()->assertSee('Mostrar registros:');
        $this->actingAs($admin)->get('/estadisticas')->assertOk()->assertSee('Apellido Paterno');
        $this->actingAs($admin)->get('/reportes/trabajadores')->assertOk()->assertSee('Apellido Paterno');
        $this->actingAs($admin)->get('/reportes/ingresos')->assertOk()->assertSee('Apellido Paterno');
        $this->actingAs($admin)->get('/reportes/incidentes')->assertOk()->assertSee('Apellido Paterno');
        $this->actingAs($admin)->get('/reportes/sensores')->assertOk()->assertSee('Mostrar registros:');
        $this->actingAs($admin)->get('/reportes/completo')->assertOk()->assertSee('Apellido Paterno');

        $backupsJson = $this->actingAs($admin)->getJson('/api/backups/list?per_page=12&page=1');
        $backupsJson->assertOk();
        $backupsJson->assertJsonStructure(['success', 'backups', 'pagination' => ['total', 'per_page', 'current_page', 'last_page']]);

        // Mis reportes (rol trabajador)
        $userTrab = $this->crearUsuarioConRol('trabajador');
        Trabajador::create([
            'nombre' => 'Mario',
            'ap_paterno' => 'Vargas',
            'ap_materno' => 'Soliz',
            'ci' => '3344556',
            'email' => 'mariov@example.com',
            'area_id' => $area->id,
            'cargo_id' => $cargo->id,
            'user_id' => $userTrab->id,
            'activo' => true,
        ]);
        $this->actingAs($userTrab)->get('/mi/reportes')->assertOk()->assertSee('Mostrar registros:');
    }
}
