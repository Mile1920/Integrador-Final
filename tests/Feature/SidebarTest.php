<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SidebarTest extends TestCase
{
    use RefreshDatabase;

    public function test_sidebar_renders_the_collapsible_controls(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        // Botón hamburguesa propio (reemplaza al navbar-toggler de Material Dashboard)
        $response->assertSee('id="sidebarToggle"', false);
        $response->assertSee('sidebar-toggle-btn', false);
        $response->assertSee('sidebar-toggle-bar', false);
        // Contenedor del menú y textos etiquetados para poder contraer a solo iconos
        $response->assertSee('id="sidebarMenu"', false);
        $response->assertSee('class="sidebar-text"', false);
        // Script del comportamiento del sidebar
        $response->assertSee('js/sidebar.js', false);
        // Ya no se usa el toggler original de Material Dashboard
        $response->assertDontSee('class="navbar-toggler"', false);
    }

    public function test_sidebar_shows_module_labels_for_an_administrator(): void
    {
        Role::create(['name' => 'administrador-principal']);
        $user = User::factory()->create();
        $user->assignRole('administrador-principal');

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        foreach (['Dashboard', 'Alertas', 'Áreas', 'Cargos', 'Trabajadores', 'Incidentes', 'Reportes'] as $label) {
            $response->assertSee($label, false);
        }
    }
}
