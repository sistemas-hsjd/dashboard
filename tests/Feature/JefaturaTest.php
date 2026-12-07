<?php

namespace Tests\Feature;

use App\Models\UserPortal;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class JefaturaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (! in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('Requires pdo_sqlite for isolated databases.');
        }
        config(['database.connections.generales' => ['driver' => 'sqlite', 'database' => ':memory:']]);
        DB::purge('generales');
        foreach (['users', 'gen_servicio', 'gen_titulo_profesional'] as $name) {
            Schema::connection('generales')->create($name, function (Blueprint $table) use ($name) {
                $table->id();
                if ($name === 'users') {
                    $table->softDeletes();
                }
            });
            DB::connection('generales')->table($name)->insert(['id' => 1]);
        }
        Schema::connection('generales')->create('gen_jefaturas', function (Blueprint $table) {
            $table->id();
            foreach (['user_id', 'servicio_id', 'estamento_id', 'tipo_jefatura_id', 'bo_estado'] as $field) {
                $table->integer($field)->nullable();
            }
            $table->timestamps();
        });
        $this->actingAs(new UserPortal(['id' => 1, 'id_perfil' => 1]), 'generales');
    }

    private function assignment(): array
    {
        return ['user_id' => 1, 'servicio_id' => 1, 'estamento_id' => 1, 'tipo_jefatura_id' => 1];
    }

    public function test_admin_can_create_update_and_delete_assignments(): void
    {
        $this->post('/jefaturas', $this->assignment())->assertRedirect('/jefaturas');
        $this->assertDatabaseHas('gen_jefaturas', $this->assignment(), 'generales');
        $this->put('/jefaturas/1', array_replace($this->assignment(), ['tipo_jefatura_id' => 2]))->assertRedirect('/jefaturas');
        $this->assertDatabaseHas('gen_jefaturas', ['id' => 1, 'tipo_jefatura_id' => 2], 'generales');
        $this->delete('/jefaturas/1')->assertRedirect('/jefaturas');
        $this->assertDatabaseCount('gen_jefaturas', 0, 'generales');
    }

    public function test_duplicates_and_invalid_references_are_rejected(): void
    {
        $this->post('/jefaturas', $this->assignment())->assertSessionHasNoErrors();
        $this->post('/jefaturas', $this->assignment())->assertSessionHasErrors('user_id');
        $this->put('/jefaturas/1', $this->assignment())->assertSessionHasNoErrors();
        $this->post('/jefaturas', array_replace($this->assignment(), ['servicio_id' => 999, 'tipo_jefatura_id' => 3]))
            ->assertSessionHasErrors(['servicio_id', 'tipo_jefatura_id']);
        DB::connection('generales')->table('users')->where('id', 1)->update(['deleted_at' => now()]);
        $this->post('/jefaturas', $this->assignment())->assertSessionHasErrors('user_id');
        $this->assertDatabaseCount('gen_jefaturas', 1, 'generales');
    }

    public function test_non_admin_cannot_access_or_modify_assignments(): void
    {
        $this->post('/jefaturas', $this->assignment());
        $this->actingAs(new UserPortal(['id' => 2, 'id_perfil' => 2]), 'generales');
        $this->get('/jefaturas')->assertForbidden();
        $this->post('/jefaturas', $this->assignment())->assertForbidden();
        $this->put('/jefaturas/1', $this->assignment())->assertForbidden();
        $this->delete('/jefaturas/1')->assertForbidden();
        $this->assertDatabaseCount('gen_jefaturas', 1, 'generales');
    }
}
