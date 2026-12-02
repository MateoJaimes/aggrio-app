<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AccessRequest;
use App\Models\Finca;
use App\Models\User;
use App\Services\ColombiaLocations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ColombiaLocationsTest extends TestCase
{
    use RefreshDatabase;

    private function payload(): array
    {
        return ['firstname' => 'Ana', 'lastname' => 'Campo', 'id_type' => 'CC', 'id_number' => '0012345',
            'email' => 'ubicacion@example.test', 'landname' => 'La Esperanza', 'consent' => true];
    }

    public function test_catalog_contains_all_source_records_with_unique_codes_and_department_membership(): void
    {
        $catalog = ColombiaLocations::catalog();
        $this->assertCount(33, $catalog['departments']);
        $codes = [];
        foreach ($catalog['departments'] as $department) {
            $this->assertNotEmpty($department['municipalities']);
            foreach ($department['municipalities'] as $municipality) {
                $this->assertStringStartsWith($department['code'], $municipality['code']);
                $codes[] = $municipality['code'];
            }
        }
        $this->assertCount($catalog['source']['recordCount'], array_unique($codes));
        $this->assertContains('Bogotá D.C.', ColombiaLocations::departments());
        $this->assertContains('Ocaña', ColombiaLocations::municipalitiesByDepartment()['Norte de Santander']);
        $this->assertContains('Nuevo Belén de Bajirá', ColombiaLocations::municipalitiesByDepartment()['Chocó']);
    }

    public function test_public_registration_fixes_country_as_colombia_and_keeps_location_optional(): void
    {
        $this->postJson('/api/access-requests', $this->payload())->assertAccepted();
        $this->assertDatabaseHas('access_requests', ['email' => 'ubicacion@example.test', 'country' => 'Colombia', 'department' => '', 'city' => '']);
        $this->assertDatabaseMissing('users', ['email' => 'ubicacion@example.test']);
    }

    public function test_public_registration_stores_a_valid_colombian_location(): void
    {
        $this->postJson('/api/access-requests', $this->payload() + ['department' => 'Norte de Santander', 'city' => 'Ocaña'])
            ->assertAccepted();
        $this->assertDatabaseHas('access_requests', ['country' => 'Colombia', 'department' => 'Norte de Santander', 'city' => 'Ocaña']);
    }

    public function test_public_registration_rejects_foreign_countries_and_inconsistent_locations(): void
    {
        $this->postJson('/api/access-requests', $this->payload() + ['country' => 'Ecuador'])->assertUnprocessable()->assertJsonValidationErrors('country');
        $this->postJson('/api/access-requests', $this->payload() + ['department' => 'Inventado'])->assertUnprocessable()->assertJsonValidationErrors('department');
        $this->postJson('/api/access-requests', $this->payload() + ['department' => 'Santander', 'city' => 'Ocaña'])->assertUnprocessable()->assertJsonValidationErrors('city');
        $this->postJson('/api/access-requests', $this->payload() + ['city' => 'Ocaña'])->assertUnprocessable()->assertJsonValidationErrors('city');
        $this->assertDatabaseMissing('access_requests', ['email' => 'ubicacion@example.test']);
    }

    public function test_farm_parameters_validate_municipality_membership_and_do_not_create_custom_geography(): void
    {
        $user = User::factory()->create(['role' => UserRole::Productor]);
        AccessRequest::create(array_diff_key($this->payload(), ['consent' => true]) + ['country' => 'Colombia', 'department' => '', 'city' => '', 'status' => 'approved']);
        // The approved access request belongs to the authenticated producer.
        AccessRequest::where('email', 'ubicacion@example.test')->update(['email' => $user->email]);
        $farm = Finca::create(['user_id' => $user->id, 'nombre' => 'La Esperanza', 'estado' => 'aprobado']);
        Sanctum::actingAs($user, ['api:access']);
        $url = '/api/produccion/parametros/finca/'.$farm->id;
        $this->putJson($url, ['departamento' => 'Santander', 'municipio' => 'Ocaña'])
            ->assertUnprocessable()->assertJsonValidationErrors('municipio');
        $this->putJson($url, ['departamento' => 'Norte de Santander', 'municipio' => 'Ocaña'])
            ->assertOk()->assertJsonPath('data.parametros.municipio', 'Ocaña');
        $this->assertDatabaseMissing('production_records', ['tipo' => 'catalogos', 'nombre' => 'Ocaña']);
    }
}
