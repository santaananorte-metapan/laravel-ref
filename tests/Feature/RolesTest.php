<?php

namespace Tests\Feature;

use App\Models\Administrador;
use Database\Seeders\PermisosSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Usa SQLite en memoria (phpunit.xml): nunca toca la base real. */
class RolesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(':memory:', config('database.connections.' . config('database.default') . '.database'));
        foreach (['2026_12_24_175508_create_permission_tables', '2026_12_24_180000_create_administrador_table',
            '2026_12_24_240000_add_description_to_permissions'] as $m) {
            Artisan::call('migrate', ['--path' => "database/migrations/$m.php", '--force' => true]);
        }
        $this->seed(PermisosSeeder::class);
    }

    private function entrarComo(string $rol): void
    {
        $u = Administrador::create(['nombre' => $rol, 'usuario' => $rol, 'password' => 'secreta1', 'activo' => 1]);
        $u->assignRole($rol);
        $this->actingAs($u, 'admin');
    }

    public function test_solo_existen_admin_y_asistente(): void
    {
        $this->assertSame(['admin', 'asistente'], Role::orderBy('name')->pluck('name')->all());
    }

    public function test_admin_solo_administra(): void
    {
        $this->entrarComo('admin');
        $this->get('/panel')->assertRedirect(route('rol.index'));
        $this->get('/roles')->assertOk()->assertSee('Usuarios')->assertDontSee('Nacimientos')->assertDontSee('Dashboard');
        $this->get('/usuarios')->assertOk();
        $this->get('/buscador')->assertForbidden();
        foreach (['nacimiento', 'matrimonio', 'defuncion', 'divorcio', 'otras/juicio'] as $m) {
            $this->get("/partidas/$m")->assertForbidden();
        }
    }

    public function test_asistente_no_administra(): void
    {
        $this->entrarComo('asistente');
        $this->get('/perfil')->assertOk()->assertSee('Nacimientos')->assertSee('Otras partidas')->assertDontSee('Roles y permisos');

        foreach (Route::getRoutes() as $r) {
            if (preg_match('#^(usuarios|roles|permisos)#', $r->uri())) {
                $this->call($r->methods()[0], str_replace('{id}', '1', $r->uri()))->assertForbidden();
            }
        }
    }

    public function test_los_roles_base_no_se_borran_ni_admin_gana_permisos(): void
    {
        $this->entrarComo('admin');
        $rol = Role::findByName('asistente', 'admin');
        $this->post('/roles/borrar', ['id' => $rol->id])->assertJson(['success' => 3]);

        $admin = Role::findByName('admin', 'admin');
        $this->post("/roles/{$admin->id}/permisos", ['permisos' => [1, 2, 3]])->assertJson(['success' => 1]);
        $this->assertCount(2, $admin->fresh()->permissions);
    }

    public function test_perfil_y_cerrar_sesion_estan_en_el_menu_izquierdo(): void
    {
        foreach (['admin', 'asistente'] as $rol) {
            $this->entrarComo($rol);
            $html = $this->get('/perfil')->assertOk()->getContent();
            [$arriba, $menu] = explode('<aside class="main-sidebar', $html, 2);
            $this->assertStringNotContainsString('Cerrar sesión', $arriba);
            $this->assertStringNotContainsString('data-widget="fullscreen"', $html);
            $this->assertStringContainsString('Mi perfil', $menu);
            $this->assertSame(1, substr_count($html, 'id="logout-form"'));
            $this->post('/logout')->assertRedirect(route('login.admin'));
            $this->assertGuest('admin');
        }
    }

    public function test_buscador_solo_consulta_los_tipos_permitidos(): void
    {
        // Solo existe la tabla de nacimientos: si consultara otra, daría error.
        \Illuminate\Support\Facades\Schema::create('PARTIDA DE NACIMIENTO', function ($t) {
            $t->id();
            foreach (['IdMunicipio', 'IdLibro', 'Tomo', 'IdPartida', 'Item', 'Folio', 'Nombre', 'PrimerApellido', 'SegundoApellido', 'FechaNacimiento',
                'Madre', 'PrimerApellidodelaMadre', 'SegundoApellidodelaMadre', 'Padre', 'PrimerApellidodelPadre', 'SegundoApellidodelPadre', 'DUI', 'DUI_Madre', 'DUI_Padre'] as $c) {
                $t->string($c)->nullable();
            }
        });
        \Illuminate\Support\Facades\Schema::create('LIBRO DE NACIMIENTOS', function ($t) {
            foreach (['IdMunicipio', 'IdLibro', 'Tomo', 'Año'] as $c) $t->string($c)->nullable();
        });
        \Illuminate\Support\Facades\DB::table('LIBRO DE NACIMIENTOS')->insert([
            ['IdMunicipio' => '0203', 'IdLibro' => '160', 'Tomo' => '1', 'Año' => '2000'],
            ['IdMunicipio' => '0203', 'IdLibro' => '161', 'Tomo' => '1', 'Año' => '2001'],
        ]);
        \Illuminate\Support\Facades\DB::table('PARTIDA DE NACIMIENTO')->insert([
            // nació en 1999, pero está en el libro del 2000
            ['IdMunicipio' => '0203', 'IdLibro' => '160', 'Tomo' => '1', 'Nombre' => 'ANA SOFIA', 'PrimerApellido' => 'PRUEBA', 'IdPartida' => 7,
                'FechaNacimiento' => '1999-12-30', 'Madre' => 'ROSA', 'DUI_Madre' => '00066531 3'],
            ['IdMunicipio' => '0203', 'IdLibro' => '161', 'Tomo' => '1', 'Nombre' => 'LUIS', 'PrimerApellido' => 'PRUEBA', 'IdPartida' => 8,
                'FechaNacimiento' => '2001-05-05', 'Madre' => 'CARMEN', 'DUI_Madre' => null],
        ]);
        Role::create(['name' => 'parcial', 'guard_name' => 'admin'])->givePermissionTo('ver.nacimientos');
        $this->entrarComo('parcial');

        $this->get('/buscador')->assertOk();
        $this->get('/buscador?q=prueba+ana')->assertOk()->assertSee('ANA SOFIA PRUEBA')->assertDontSee('LUIS PRUEBA');
        $this->get('/buscador?partida=8')->assertOk()->assertSee('LUIS PRUEBA')->assertDontSee('ANA SOFIA');
        foreach (['anio=2000', 'libro=160&tomo=1', 'por=madre&q=rosa', 'por=dui&q=00066531-3', 'letra=A'] as $criterio) {
            $this->get("/buscador?$criterio")->assertOk()->assertSee('ANA SOFIA PRUEBA')->assertSee('00066531-3')->assertDontSee('LUIS PRUEBA');
        }
        // Buscar dentro de los resultados: cualquier columna de la tabla, sin perder el criterio principal.
        foreach (['rosa', 'ana+prueba', '2000', '1999', '30/12/1999', '160+7', '00066531-3'] as $dentro) {
            $this->get("/buscador?q=prueba&dentro=$dentro")->assertOk()->assertSee('ANA SOFIA PRUEBA')->assertDontSee('LUIS PRUEBA');
        }
        $this->get('/buscador?q=luis&dentro=rosa')->assertOk()->assertSee('No se encontró nada');
        $this->get('/buscador?dentro=rosa')->assertOk()->assertDontSee('ANA SOFIA');
        $this->get('/buscador?anio=1999')->assertOk()->assertSee('No se encontró nada');
        $this->get('/buscador?q=noexiste')->assertOk()->assertSee('No se encontró nada');
        $this->get('/buscador?q=a')->assertOk()->assertSee('al menos 2 letras');
    }
}
