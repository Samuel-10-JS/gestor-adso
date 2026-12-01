<?php

namespace Tests\Feature;

use App\Models\Aprendiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_puede_listar_usuarios(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Usuarios');
    }

    public function test_instructor_no_puede_acceder_a_la_zona_administrativa(): void
    {
        $instructor = User::factory()->instructor()->create();

        $this->actingAs($instructor)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_aprendiz_no_puede_acceder_a_la_zona_administrativa(): void
    {
        $aprendiz = User::factory()->aprendiz()->create();

        $this->actingAs($aprendiz)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_invitado_es_redirigido_al_login(): void
    {
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));
    }

    public function test_admin_crea_un_usuario_con_rol(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Instructor Nuevo',
                'email' => 'nuevo@sena.edu.co',
                'role' => 'instructor',
                'password' => 'Secreta#2025',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'nuevo@sena.edu.co',
            'role' => 'instructor',
        ]);
    }

    public function test_admin_no_puede_eliminarse_a_si_mismo(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertRedirect()
            ->assertSessionHas('error', 'No puedes eliminar tu propio usuario.');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_puede_eliminar_a_otro_usuario(): void
    {
        $admin = User::factory()->admin()->create();
        $aprendiz = User::factory()->aprendiz()->create();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $aprendiz))
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseMissing('users', ['id' => $aprendiz->id]);
    }

    public function test_instructor_puede_crear_aprendices_pero_no_eliminarlos(): void
    {
        $instructor = User::factory()->instructor()->create();
        $aprendiz = Aprendiz::create([
            'nombre' => 'Aprendiz de prueba',
            'documento' => '1234567890',
            'correo' => 'aprendiz.prueba@sena.edu.co',
        ]);

        $this->actingAs($instructor)
            ->get(route('aprendices.create'))
            ->assertOk();

        $this->actingAs($instructor)
            ->delete(route('aprendices.destroy', $aprendiz))
            ->assertForbidden();

        $this->assertDatabaseHas('aprendices', ['id' => $aprendiz->id]);
    }

    public function test_aprendiz_solo_puede_ver_el_listado(): void
    {
        $aprendiz = User::factory()->aprendiz()->create();

        $this->actingAs($aprendiz)
            ->get(route('aprendices.index'))
            ->assertOk();

        $this->actingAs($aprendiz)
            ->get(route('aprendices.create'))
            ->assertForbidden();
    }
}
