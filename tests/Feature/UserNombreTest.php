<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fase C: separación de nombre y apellidos en la tabla de usuarios.
 */
class UserNombreTest extends TestCase
{
    use RefreshDatabase;

    public function test_nombre_completo_combina_los_campos_separados(): void
    {
        $user = User::factory()->create([
            'name' => 'respaldo',
            'nombre' => 'Juan Carlos',
            'ap_paterno' => 'Pérez',
            'ap_materno' => 'Mamani',
        ]);

        $this->assertSame('Juan Carlos Pérez Mamani', $user->nombre_completo);
        $this->assertSame('Pérez Mamani', $user->apellidos);
    }

    public function test_nombre_completo_usa_el_respaldo_si_no_hay_campos_separados(): void
    {
        $user = User::factory()->create([
            'name' => 'Nombre de Respaldo',
            'nombre' => null,
            'ap_paterno' => null,
            'ap_materno' => null,
        ]);

        $this->assertSame('Nombre de Respaldo', $user->nombre_completo);
        $this->assertSame('', $user->apellidos);
    }

    public function test_el_perfil_actualiza_los_campos_separados_y_el_nombre_completo(): void
    {
        $user = User::factory()->create(['name' => 'Viejo Nombre']);

        $this->actingAs($user)
            ->patch('/profile', [
                'nombre' => 'Ana',
                'ap_paterno' => 'Quispe',
                'ap_materno' => 'Rojas',
                'ci' => '8360821-1A',
                'email' => $user->email,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Ana', $user->nombre);
        $this->assertSame('Quispe', $user->ap_paterno);
        $this->assertSame('Rojas', $user->ap_materno);
        $this->assertSame('8360821-1A', $user->ci);
        $this->assertSame('Ana Quispe Rojas', $user->name);
        $this->assertSame('Ana Quispe Rojas', $user->nombre_completo);
    }
}
