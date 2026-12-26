<?php

namespace Tests\Feature;

use App\Models\Administrador;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Usa SQLite en memoria (phpunit.xml): nunca toca la base real. */
class SeguridadTest extends TestCase
{
    private Administrador $admin;
    private Administrador $gestor;
    private Role $rolAdmin;
    private Role $rolGestor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(':memory:', config('database.connections.' . config('database.default') . '.database'));

        // Las tablas REF usan SQL propio de MySQL; aquí solo hacen falta las de usuarios y permisos.
        foreach (['2026_12_24_175508_create_permission_tables', '2026_12_24_180000_create_administrador_table',
            '2026_12_24_240000_add_description_to_permissions'] as $m) {
            Artisan::call('migrate', ['--path' => "database/migrations/$m.php", '--force' => true]);
        }

        foreach (['gestionar.usuarios', 'gestionar.roles', 'ver.nacimientos'] as $p) {
            Permission::create(['name' => $p, 'guard_name' => 'admin']);
        }
        $this->rolAdmin = Role::create(['name' => 'admin', 'guard_name' => 'admin']);
        $this->rolAdmin->syncPermissions(Permission::all());
        $this->rolGestor = Role::create(['name' => 'gestor', 'guard_name' => 'admin']);
        $this->rolGestor->givePermissionTo('gestionar.usuarios');

        $this->admin = $this->crear('jefe', $this->rolAdmin);
        $this->gestor = $this->crear('gestor', $this->rolGestor);
    }

    private function crear(string $usuario, Role $rol): Administrador
    {
        $u = Administrador::create(['nombre' => $usuario, 'usuario' => $usuario, 'password' => 'secreta1', 'activo' => 1]);
        $u->assignRole($rol);

        return $u;
    }

    private function actualizar(Administrador $u, array $cambios = [])
    {
        return $this->post('/usuarios/actualizar', $cambios + [
            'id' => $u->id, 'nombre' => $u->nombre, 'usuario' => $u->usuario, 'rol' => $u->roles->first()->id, 'activo' => 1,
        ]);
    }

    public function test_sin_sesion_se_redirige_al_formulario(): void
    {
        $this->get('/perfil')->assertRedirect(route('login.admin'));
        $this->get('/login')->assertRedirect(route('login.admin'));
    }

    public function test_login_correcto(): void
    {
        $this->post('/login', ['usuario' => 'jefe', 'password' => 'secreta1'])->assertRedirect(route('admin.panel'));
        $this->assertAuthenticatedAs($this->admin, 'admin');
    }

    public function test_login_se_bloquea_tras_cinco_fallos(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['usuario' => 'jefe', 'password' => 'mala']);
        }
        $this->post('/login', ['usuario' => 'jefe', 'password' => 'secreta1'])->assertSessionHasErrors('usuario');
        $this->assertGuest('admin');

        $this->travel(61)->seconds();
        $this->post('/login', ['usuario' => 'jefe', 'password' => 'secreta1']);
        $this->assertAuthenticatedAs($this->admin, 'admin');
    }

    public function test_usuario_desactivado_pierde_la_sesion(): void
    {
        $this->actingAs($this->gestor, 'admin')->get('/perfil')->assertOk();
        $this->gestor->update(['activo' => 0]);
        $this->get('/perfil')->assertRedirect(route('login.admin'));
        $this->assertGuest('admin');
    }

    public function test_gestor_no_puede_escalar_ni_tocar_al_admin(): void
    {
        $this->actingAs($this->gestor, 'admin');

        $this->actualizar($this->gestor, ['rol' => $this->rolAdmin->id])->assertJson(['success' => 7]);
        $this->actualizar($this->admin, ['activo' => 0])->assertJson(['success' => 7]);
        $this->actualizar($this->admin, ['password' => 'robada123'])->assertJson(['success' => 7]);
        $this->post('/usuarios/borrar', ['id' => $this->admin->id])->assertJson(['success' => 7]);
        $this->post('/usuarios', ['nombre' => 'x', 'usuario' => 'x', 'password' => 'secreta1', 'rol' => $this->rolAdmin->id])
            ->assertJson(['success' => 7]);

        $this->assertTrue($this->admin->fresh()->activo);
        $this->assertFalse($this->gestor->fresh()->hasRole('admin'));
    }

    public function test_gestor_si_puede_crear_y_editar_a_sus_iguales(): void
    {
        $this->actingAs($this->gestor, 'admin');
        $this->post('/usuarios', ['nombre' => 'x', 'usuario' => 'x', 'password' => 'secreta1', 'rol' => $this->rolGestor->id])
            ->assertJson(['success' => 2]);
        $this->actualizar(Administrador::where('usuario', 'x')->first(), ['nombre' => 'Nuevo', 'activo' => 0])->assertJson(['success' => 2]);
        $this->assertDatabaseHas('administrador', ['usuario' => 'x', 'nombre' => 'Nuevo', 'activo' => 0]);
    }

    public function test_admin_no_puede_desactivarse_ni_quitarse_el_rol(): void
    {
        $this->actingAs($this->admin, 'admin');
        $this->actualizar($this->admin, ['activo' => 0])->assertJson(['success' => 8]);
        $this->actualizar($this->admin, ['rol' => $this->rolGestor->id])->assertJson(['success' => 8]);
        $this->actualizar($this->admin, ['nombre' => 'Otro'])->assertJson(['success' => 2]);
    }

    public function test_editar_valida_los_datos(): void
    {
        $this->actingAs($this->admin, 'admin');
        $this->actualizar($this->gestor, ['nombre' => ''])->assertOk()->assertJson(['success' => 0]);
        $this->actualizar($this->gestor, ['password' => '1'])->assertOk()->assertJson(['success' => 0]);
    }
}
