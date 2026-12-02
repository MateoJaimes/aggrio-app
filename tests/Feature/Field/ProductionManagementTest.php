<?php

namespace Tests\Feature\Field;

use App\Enums\UserRole;
use App\Models\AccessRequest;
use App\Models\Actividad;
use App\Models\Finca;
use App\Models\Lote;
use App\Models\ProductionRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductionManagementTest extends TestCase
{
    use RefreshDatabase;

    private Finca $farm;

    private Lote $plot;

    private array $crop;

    private array $cycle;

    protected function setUp(): void
    {
        parent::setUp();
        $user = User::factory()->create(['role' => UserRole::Productor]);
        AccessRequest::create(['firstname' => 'Ana', 'lastname' => 'Campo', 'id_type' => 'CC', 'id_number' => '123', 'landname' => 'Finca', 'country' => 'Colombia', 'department' => 'Santander', 'city' => 'Socorro', 'email' => $user->email, 'status' => 'approved']);
        Sanctum::actingAs($user, ['api:access']);
        $this->farm = Finca::create(['user_id' => $user->id, 'nombre' => 'Finca', 'estado' => 'aprobado', 'latitud' => 6, 'longitud' => -73, 'hectareas_totales' => 10]);
        $this->plot = Lote::create(['finca_id' => $this->farm->id, 'nombre' => 'Lote', 'hectareas' => 2, 'tipo_cultivo' => 'Maíz', 'estado' => 'en_uso']);
        $this->crop = $this->createRecord('cultivos', ['lote_id' => $this->plot->id, 'tipo' => 'transitorio', 'especie' => 'Maíz', 'area' => 2, 'sistema' => 'monocultivo', 'responsable' => 'Ana']);
        $this->cycle = $this->createRecord('ciclos', ['lote_id' => $this->plot->id, 'cultivo_id' => $this->crop['id'], 'fecha_cosecha_estimada' => '2026-12-01', 'area' => 2, 'unidad' => 'kg', 'rendimiento_esperado' => 100]);
    }

    private function base(array $data = []): array
    {
        return $data + ['finca_id' => $this->farm->id, 'nombre' => 'Registro', 'fecha' => '2026-10-01', 'estado' => 'activo'];
    }

    private function createRecord(string $type, array $data): array
    {
        if ($type === 'cultivos' && ! isset($data['material_id'])) {
            $data['material_id'] = $this->materialFor($data['especie'], $data['variedad'] ?? 'Local')['id'];
        }
        return $this->postJson('/api/produccion/registros/'.$type, $this->base($data))->assertCreated()->json('data');
    }

    private function materialFor(string $species, string $variety): array
    {
        $profile = ProductionRecord::where('tipo', 'variedades')->where('nombre', $variety)->where('datos->especie', $species)->first();
        $varietyId = $profile?->id ?? $this->createRecord('variedades', [
            'nombre' => $variety, 'especie' => $species, 'altitud_min' => 0, 'altitud_max' => 1000,
            'temperatura_min' => 15, 'temperatura_max' => 35, 'lluvia_min' => 500, 'lluvia_max' => 1800,
            'ph_min' => 5, 'ph_max' => 7, 'suelo' => 'Franco', 'dias_ciclo' => 90, 'rendimiento_kg_ha' => 1500,
        ])['id'];

        return $this->createRecord('material_vegetal', ['variedad_id' => $varietyId, 'tipo_material' => 'semilla',
            'proveedor' => 'Vivero', 'lote_proveedor' => 'ABC', 'cantidad_material' => 100, 'unidad_material' => 'kg', 'costo_material' => 20000]);
    }

    private function context(): array
    {
        return ['lote_id' => $this->plot->id, 'cultivo_id' => $this->crop['id'], 'ciclo_id' => $this->cycle['id']];
    }

    public function test_shared_expense_can_calculate_its_percentage_by_plot_area(): void
    {
        $this->plot->hectareas = 3;
        $this->plot->save();
        Lote::create(['finca_id' => $this->farm->id, 'nombre' => 'Lote de 7 ha', 'hectareas' => 7, 'tipo_cultivo' => 'Cacao']);
        $cost = $this->createRecord('costos', ['categoria' => 'agua', 'recurso' => 'Agua', 'cantidad' => 1,
            'unidad' => 'unidad', 'precio_unitario' => 1000000, 'naturaleza' => 'produccion']);
        $share = $this->createRecord('repartos', ['lote_id' => $this->plot->id, 'cultivo_id' => $this->crop['id'],
            'costo_id' => $cost['id'], 'criterio' => 'area']);
        $this->assertEquals(30, $share['datos']['porcentaje']);
        $this->assertEquals(300000, $share['total']);
    }

    private function harvest(float $quantity = 100): array
    {
        return $this->createRecord('cosechas', $this->context() + ['cantidad' => $quantity, 'peso_bruto' => $quantity, 'perdida' => 5, 'causa_perdida' => 'caida', 'unidad' => 'kg', 'calidad' => 'Primera'] + $this->harvestDetails());
    }

    private function harvestDetails(): array
    {
        return ['peso_bruto' => 100, 'tara' => 0, 'unidad_peso' => 'kg', 'hora' => '08:00',
            'metodo_recoleccion' => 'manual', 'madurez' => 'madura', 'responsable' => 'Ana', 'variedad' => 'Prueba'];
    }

    private function sale(array $harvest, float $quantity = 20): array
    {
        return $this->createRecord('ventas', ['cosecha_id' => $harvest['id'], 'cantidad' => $quantity, 'precio_unitario' => 1000, 'comprador' => 'Comprador', 'cobrado' => 1000, 'fecha_cobro' => '2026-10-01']);
    }

    public function test_full_production_flow_cost_breakdown_cash_and_profit(): void
    {
        $labor = $this->createRecord('labores', $this->context() + ['nombre' => 'Preparación', 'estado' => 'terminado', 'tipo_actividad' => 'preparacion', 'responsable' => 'Ana', 'fecha_real' => '2026-10-01', 'presupuesto' => 4000, 'costo_real' => 9000, 'preparacion_tipo' => 'labranza_minima', 'maquinaria_usada' => 'Tractor']);
        $this->assertSame('labranza_minima', $labor['datos']['preparacion_tipo']);
        $this->assertSame('Tractor', $labor['datos']['maquinaria_usada']);
        $this->assertSame('Ana', $labor['datos']['responsable']);
        $this->assertDatabaseHas('actividades', ['id' => $labor['actividad_id'], 'fecha' => '2026-10-01', 'ciclo_id' => $this->cycle['id']]);
        $this->createRecord('costos', $this->context() + ['actividad_id' => $labor['actividad_id'], 'naturaleza' => 'produccion', 'categoria' => 'mano_obra', 'recurso' => 'Jornal', 'cantidad' => 2, 'unidad' => 'jornal', 'precio_unitario' => 1500]);
        $this->createRecord('costos', $this->context() + ['naturaleza' => 'inversion', 'categoria' => 'equipos', 'recurso' => 'Bomba', 'cantidad' => 1, 'unidad' => 'unidad', 'precio_unitario' => 5000]);
        $sale = $this->sale($this->harvest());
        $this->createRecord('cobros', ['venta_id' => $sale['id'], 'importe' => 3000, 'medio_pago' => 'transferencia', 'fecha' => '2026-10-02']);
        $this->getJson('/api/produccion/reporte')->assertOk()->assertJsonPath('data.costos_produccion', 3000)->assertJsonPath('data.inversion', 5000)
            ->assertJsonPath('data.ventas', 20000)->assertJsonPath('data.cobrado', 4000)->assertJsonPath('data.resultado', 17000)->assertJsonPath('data.por_cobrar_ventas_periodo', 16000)
            ->assertJsonPath('data.establecimiento_por_lote.0.lote_id', $this->plot->id)
            ->assertJsonPath('data.establecimiento_por_lote.0.costo', 3000)
            ->assertJsonPath('data.establecimiento_por_lote.0.costo_ha', 1500)
            ->assertJsonPath('data.rendimientos.0.real', 95)
            ->assertJsonPath('data.rendimientos.0.esperado_kg_ha', 50)
            ->assertJsonPath('data.rendimientos.0.real_kg_ha', 47.5)
            ->assertJsonPath('data.rendimientos.0.desviacion_porcentaje', -5);
        $this->getJson('/api/produccion/reporte?desde=2026-10-02&hasta=2026-10-02')->assertOk()->assertJsonPath('data.ventas', 0)->assertJsonPath('data.cobrado', 3000);
        $otherPlot = Lote::create(['finca_id' => $this->farm->id, 'nombre' => 'Otro cultivo', 'hectareas' => 1, 'tipo_cultivo' => 'Café']);
        $otherCrop = $this->createRecord('cultivos', ['lote_id' => $otherPlot->id, 'tipo' => 'permanente', 'especie' => 'Café', 'area' => 1, 'sistema' => 'monocultivo', 'responsable' => 'Ana']);
        $this->createRecord('costos', ['lote_id' => $otherPlot->id, 'cultivo_id' => $otherCrop['id'], 'naturaleza' => 'produccion', 'categoria' => 'fertilizantes', 'recurso' => 'Abono de otro cultivo', 'cantidad' => 1, 'unidad' => 'unidad', 'precio_unitario' => 700]);
        $this->getJson('/api/produccion/reporte?finca_id='.$this->farm->id.'&cultivo_id='.$this->crop['id'])
            ->assertOk()->assertJsonPath('data.costos_produccion', 3000)->assertJsonPath('data.inversion', 5000)
            ->assertJsonPath('data.desembolso_total', 8000)->assertJsonPath('data.ventas', 20000)->assertJsonPath('data.resultado', 17000);
    }

    public function test_sales_cannot_exceed_net_harvest_and_payments_cannot_exceed_balance(): void
    {
        $harvest = $this->harvest(30);
        $sale = $this->sale($harvest);
        $this->postJson('/api/produccion/registros/ventas', $this->base(['cosecha_id' => $harvest['id'], 'cantidad' => 10, 'precio_unitario' => 1, 'comprador' => 'Otro', 'cobrado' => 0]))->assertUnprocessable()->assertJsonValidationErrors('cantidad');
        $this->postJson('/api/produccion/registros/cobros', $this->base(['venta_id' => $sale['id'], 'importe' => 20000, 'medio_pago' => 'efectivo']))->assertUnprocessable()->assertJsonValidationErrors('importe');
    }

    public function test_shared_expenses_are_allocated_without_double_counting(): void
    {
        $cost = $this->createRecord('costos', ['naturaleza' => 'produccion', 'categoria' => 'energia', 'recurso' => 'Luz', 'cantidad' => 1, 'unidad' => 'unidad', 'precio_unitario' => 100]);
        $this->createRecord('repartos', $this->context() + ['costo_id' => $cost['id'], 'porcentaje' => 60, 'criterio' => 'area']);
        $this->getJson('/api/produccion/reporte')->assertOk()->assertJsonPath('data.costos_produccion', 100);
        $this->getJson('/api/produccion/reporte?cultivo_id='.$this->crop['id'])->assertOk()->assertJsonPath('data.costos_produccion', 60);
        $this->postJson('/api/produccion/registros/repartos', $this->base($this->context() + ['costo_id' => $cost['id'], 'porcentaje' => 50, 'criterio' => 'manual']))->assertUnprocessable();
    }

    public function test_tiny_shared_cost_rounding_conserves_the_original_total(): void
    {
        $cost = $this->createRecord('costos', ['naturaleza' => 'produccion', 'categoria' => 'otros', 'recurso' => 'Pequeño', 'cantidad' => 1, 'unidad' => 'unidad', 'precio_unitario' => 0.01]);
        foreach ([50, 50] as $percent) {
            $this->createRecord('repartos', $this->context() + ['costo_id' => $cost['id'], 'porcentaje' => $percent, 'criterio' => 'manual']);
        }
        $this->getJson('/api/produccion/reporte')->assertOk()->assertJsonPath('data.costos_produccion', 0.01);
    }

    public function test_record_versions_and_lineage_are_preserved(): void
    {
        $harvest = $this->harvest();
        $sale = $this->sale($harvest);
        $payload = $this->base($sale['datos'] + ['cosecha_id' => $harvest['id'], 'version' => 1, 'nombre' => 'Venta corregida']);
        $this->putJson('/api/produccion/registros/ventas/'.$sale['id'], $payload)->assertOk()->assertJsonPath('data.version', 2);
        $this->putJson('/api/produccion/registros/ventas/'.$sale['id'], $payload)->assertConflict();
        $this->getJson('/api/produccion/historial/registro/'.$sale['id'])->assertOk()->assertJsonCount(2, 'data.history')->assertJsonStructure(['data' => ['qr', 'url']]);
        $this->assertDatabaseHas('audit_entries', ['resource_type' => ProductionRecord::class, 'resource_id' => $sale['id'], 'action' => 'updated']);
    }

    public function test_ownership_is_enforced_for_read_write_export_and_evidence(): void
    {
        $other = User::factory()->create(['role' => UserRole::Productor]);
        AccessRequest::create(['firstname' => 'Otro', 'lastname' => 'Productor', 'id_type' => '', 'id_number' => '', 'landname' => 'Otra', 'country' => '', 'department' => '', 'city' => '', 'email' => $other->email, 'status' => 'approved']);
        Sanctum::actingAs($other, ['api:access']);
        $this->getJson('/api/produccion/inicio')->assertOk()->assertJsonCount(0, 'data.records');
        $this->getJson('/api/produccion/historial/registro/'.$this->crop['id'])->assertNotFound();
        $this->putJson('/api/produccion/parametros/finca/'.$this->farm->id, ['tenencia' => 'propietario'])->assertNotFound();
        $this->postJson('/api/multimedia/subir', ['modelo_tipo' => 'registro', 'modelo_id' => $this->crop['id'], 'texto' => 'No autorizado'])->assertNotFound();
        $this->getJson('/api/produccion/reporte?finca_id='.$this->farm->id)->assertOk()->assertJsonPath('data.ventas', 0);
    }

    public function test_parameters_validate_areas_geojson_and_preserve_history(): void
    {
        $this->putJson('/api/produccion/parametros/finca/'.$this->farm->id, ['area_productiva' => 9, 'area_conservacion' => 3])->assertUnprocessable();
        $this->putJson('/api/produccion/parametros/finca/'.$this->farm->id, ['area_productiva' => 8, 'area_conservacion' => 2, 'tenencia' => 'propietario'])->assertOk();
        $this->putJson('/api/produccion/parametros/lote/'.$this->plot->id, ['ambiente' => 'invernadero', 'area_cubierta' => 30000])->assertUnprocessable();
        $this->putJson('/api/produccion/parametros/lote/'.$this->plot->id, ['poligono' => '{"type":"Point","coordinates":[0,0]}'])->assertUnprocessable();
        $this->putJson('/api/produccion/parametros/lote/'.$this->plot->id, ['ambiente' => 'invernadero', 'area_cubierta' => 5000, 'cubierta' => 'plastico',
            'tipo_suelo' => 'franco_limoso', 'drenaje' => 'natural', 'profundidad_efectiva_cm' => 65, 'pedregosidad' => 'baja', 'exposicion_solar' => 'sombra_parcial'])
            ->assertOk()->assertJsonPath('data.parametros.profundidad_efectiva_cm', 65)->assertJsonPath('data.parametros.pedregosidad', 'baja')
            ->assertJsonPath('data.parametros.exposicion_solar', 'sombra_parcial');
        $this->assertSame('invernadero', $this->plot->fresh()->parametros['ambiente']);
    }

    public function test_productive_area_cannot_exceed_the_farm_total_even_by_a_fraction(): void
    {
        $url = '/api/produccion/parametros/finca/'.$this->farm->id;
        $this->putJson($url, ['area_productiva' => 10.0001])
            ->assertUnprocessable()->assertJsonValidationErrors('area_productiva');
        $this->assertEmpty($this->farm->fresh()->parametros);
        $this->putJson($url, ['area_productiva' => 10])
            ->assertOk()->assertJsonPath('data.parametros.area_productiva', 10);
        $this->putJson($url, ['area_productiva' => 9.9999])
            ->assertOk()->assertJsonPath('data.parametros.area_productiva', 9.9999);
    }

    public function test_all_land_use_areas_report_an_excess_including_four_decimal_precision(): void
    {
        $farm = Finca::create(['user_id' => $this->farm->user_id, 'nombre' => 'Tres hectáreas', 'estado' => 'aprobado', 'latitud' => 6, 'longitud' => -73, 'hectareas_totales' => 3]);
        $url = '/api/produccion/parametros/finca/'.$farm->id;
        $areas = ['area_productiva' => 2, 'area_conservacion' => 9, 'area_infraestructura' => 0.5, 'area_sin_uso' => 0.3];
        $this->putJson($url, $areas)->assertUnprocessable()->assertJsonValidationErrors(array_keys($areas));
        $this->assertEmpty($farm->fresh()->parametros);
        $this->putJson($url, array_replace($areas, ['area_conservacion' => 0.2001]))
            ->assertUnprocessable()->assertJsonValidationErrors(array_keys($areas));
        $this->putJson($url, array_replace($areas, ['area_conservacion' => 0.2]))->assertOk();
        $this->getJson('/api/produccion/inicio')->assertOk()
            ->assertJsonPath('data.parameters.finca.13.constraints.step', 0.0001);
    }

    public function test_farm_total_cannot_be_reduced_below_its_recorded_land_use(): void
    {
        $this->farm->forceFill(['parametros' => ['area_productiva' => 8, 'area_conservacion' => 1]])->save();
        $this->putJson('/api/fincas/'.$this->farm->id.'/completar', ['latitud' => 6, 'longitud' => -73, 'hectareas_totales' => 8.99])
            ->assertUnprocessable()->assertJsonValidationErrors('hectareas_totales');
        $this->assertEquals(10, $this->farm->fresh()->hectareas_totales);
    }

    public function test_soil_analysis_stores_sampling_depth_and_lab_parameters_and_validates_ph(): void
    {
        $payload = $this->base(['lote_id' => $this->plot->id, 'laboratorio' => 'Laboratorio regional', 'ph' => 5.7,
            'profundidad_muestreo_cm' => 30, 'calcio' => 4, 'magnesio' => 2, 'azufre' => 11,
            'aluminio' => 0.3, 'cic' => 14, 'zinc' => 2.5, 'boro' => 1.2, 'textura' => 'franco_limoso']);
        $url = '/api/produccion/registros/analisis';
        $this->postJson($url, array_replace($payload, ['ph' => 2.9]))->assertUnprocessable()->assertJsonValidationErrors('ph');
        $this->postJson($url, array_replace($payload, ['ph' => 10.1]))->assertUnprocessable()->assertJsonValidationErrors('ph');
        $this->postJson($url, $payload)->assertCreated()->assertJsonPath('data.datos.profundidad_muestreo_cm', 30)
            ->assertJsonPath('data.datos.cic', 14)->assertJsonPath('data.datos.zinc', 2.5)
            ->assertJsonPath('data.datos.textura', 'franco_limoso');
    }

    public function test_guide_is_idempotent_and_creates_seven_planned_tasks(): void
    {
        $payload = ['cultivo_id' => $this->crop['id'], 'ciclo_id' => $this->cycle['id']];
        $this->postJson('/api/produccion/guia', $payload)->assertCreated()->assertJsonCount(7, 'data');
        $this->postJson('/api/produccion/guia', $payload)->assertCreated()->assertJsonCount(0, 'data');
        $this->assertSame(7, ProductionRecord::where('tipo', 'labores')->count());
        $this->assertSame(0, Actividad::count());
    }

    public function test_closed_cycles_reject_new_operations_and_history_cannot_be_archived(): void
    {
        $this->sale($this->harvest());
        $this->createRecord('costos', $this->context() + ['naturaleza' => 'produccion', 'categoria' => 'mano_obra',
            'recurso' => 'Jornal', 'cantidad' => 2, 'unidad' => 'jornal', 'precio_unitario' => 1500]);
        $url = '/api/produccion/registros/ciclos/'.$this->cycle['id'];
        $payload = $this->base($this->context() + $this->cycle['datos']);
        $this->putJson($url, array_replace($payload, ['estado' => 'cerrado', 'version' => 1]))->assertOk()
            ->assertJsonPath('data.datos.cierre.produccion.kg', 95)
            ->assertJsonPath('data.datos.cierre.rendimiento.real_kg_ha', 47.5)
            ->assertJsonPath('data.datos.cierre.costos', 3000)
            ->assertJsonPath('data.datos.cierre.ingresos', 20000);
        $this->postJson('/api/produccion/registros/cosechas', $this->base($this->context() + ['cantidad' => 1, 'unidad' => 'kg', 'calidad' => 'Primera', 'lote_producto' => 'Cerrado'] + $this->harvestDetails()))->assertUnprocessable()->assertJsonValidationErrors('ciclo_id');
        $this->deleteJson('/api/produccion/registros/'.$this->crop['id'], ['version' => 1, 'motivo' => 'Prueba'])->assertUnprocessable();
        $reopen = ['version' => 2, 'estado' => 'activo'];
        $this->putJson($url, $reopen + $payload + ['motivo' => 'Corrección de pesaje'])->assertForbidden();
        $admin = User::factory()->create(['role' => UserRole::Superadmin]);
        Sanctum::actingAs($admin, ['api:access']);
        $this->putJson($url, $reopen + $payload)->assertUnprocessable()->assertJsonValidationErrors('motivo');
        $this->putJson($url, $reopen + $payload + ['motivo' => 'Corrección de pesaje'])->assertOk()
            ->assertJsonPath('data.estado', 'activo');
        $this->assertDatabaseHas('audit_entries', ['resource_type' => ProductionRecord::class, 'resource_id' => $this->cycle['id'],
            'action' => 'updated', 'user_id' => $admin->id, 'reason' => 'Corrección de pesaje']);
    }

    public function test_work_report_counts_due_plans_and_measures_productivity(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-10-10 12:00', 'America/Bogota'));
        $work = $this->context() + ['tipo_actividad' => 'poda', 'responsable' => 'Ana', 'estado' => 'pendiente'];
        $this->createRecord('labores', $work);
        $onTime = $this->createRecord('labores', $work);
        $this->createRecord('labores', array_replace($work, ['fecha' => '2026-10-11']));
        $this->createRecord('labores', array_replace($work, ['estado' => 'cancelado']));
        $this->putJson('/api/produccion/registros/labores/'.$onTime['id'], $this->base(array_replace($work, [
            'version' => 1, 'estado' => 'terminado', 'fecha_real' => '2026-10-01', 'cantidad' => 20, 'unidad' => 'plantas', 'jornales' => 2,
        ])))->assertOk();
        $this->createRecord('labores', array_replace($work, ['estado' => 'terminado', 'fecha_real' => '2026-10-01']));
        $this->getJson('/api/produccion/reporte')->assertOk()
            ->assertJsonPath('data.cumplimiento_labores.vencidas_o_ejecutadas', 2)
            ->assertJsonPath('data.cumplimiento_labores.a_tiempo', 1)
            ->assertJsonPath('data.cumplimiento_labores.porcentaje', 50)
            ->assertJsonPath('data.cumplimiento_labores.productividad.0.unidades_por_jornal', 10);
    }

    public function test_evidence_can_be_attached_to_a_production_record(): void
    {
        $this->postJson('/api/multimedia/subir', ['modelo_tipo' => 'registro', 'modelo_id' => $this->crop['id'], 'texto' => 'Primera siembra', 'latitud' => 6, 'longitud' => -73])->assertCreated();
        $this->getJson('/api/campo/evidencia/registro/'.$this->crop['id'])->assertOk()->assertJsonPath('data.data.0.contenido_texto', 'Primera siembra');
    }

    public function test_unavailable_farms_and_foreign_lineage_are_rejected(): void
    {
        $otherPlot = Lote::create(['finca_id' => $this->farm->id, 'nombre' => 'Otro lote', 'hectareas' => 1, 'tipo_cultivo' => 'Frijol']);
        $this->postJson('/api/produccion/registros/cosechas', $this->base(array_merge($this->context(), ['lote_id' => $otherPlot->id, 'cantidad' => 1, 'unidad' => 'kg', 'calidad' => 'Primera', 'lote_producto' => 'X'] + $this->harvestDetails())))->assertUnprocessable()->assertJsonValidationErrors('lote_id');
        $this->farm->update(['estado' => 'pendiente']);
        $this->postJson('/api/produccion/guia', ['cultivo_id' => $this->crop['id']])->assertUnprocessable();
    }

    public function test_export_has_scoped_financial_movements(): void
    {
        $this->sale($this->harvest());
        $this->get('/api/produccion/exportar')->assertOk()->assertDownload('campus-agro-produccion.csv');
    }

    public function test_archiving_a_cost_updates_legacy_totals_and_preserves_accessible_history(): void
    {
        $labor = $this->createRecord('labores', $this->context() + ['estado' => 'terminado', 'tipo_actividad' => 'riego', 'responsable' => 'Ana', 'fecha_real' => '2026-10-01', 'costo_real' => 100]);
        $cost = $this->createRecord('costos', $this->context() + ['actividad_id' => $labor['actividad_id'], 'naturaleza' => 'produccion', 'categoria' => 'agua', 'recurso' => 'Agua', 'cantidad' => 2, 'unidad' => 'm3', 'precio_unitario' => 40]);
        $this->assertSame(80.0, (float) Actividad::findOrFail($labor['actividad_id'])->costo);
        $this->assertSame(80.0, (float) ProductionRecord::findOrFail($labor['id'])->datos['costo_real']);
        $this->deleteJson('/api/produccion/registros/'.$cost['id'], ['version' => $cost['version'], 'motivo' => 'Factura anulada'])->assertOk();
        $this->assertSame(0.0, (float) Actividad::findOrFail($labor['actividad_id'])->costo);
        $this->assertSame(0.0, (float) ProductionRecord::findOrFail($labor['id'])->datos['costo_real']);
        $this->getJson('/api/produccion/reporte')->assertOk()->assertJsonPath('data.costos_produccion', 0);
        $this->getJson('/api/produccion/historial/registro/'.$cost['id'])->assertOk()->assertJsonPath('data.entity.id', $cost['id']);
    }

    public function test_custom_dropdown_values_are_remembered_with_their_parent(): void
    {
        $this->createRecord('cultivos', ['lote_id' => $this->plot->id, 'tipo' => 'permanente', 'especie' => 'Fruta propia', 'variedad' => 'Selección local', 'area' => 1, 'sistema' => 'asociado', 'responsable' => 'Ana']);
        $option = ProductionRecord::where('tipo', 'catalogos')->where('nombre', 'Selección local')->firstOrFail();
        $this->assertSame('variedades', $option->datos['catalogo']);
        $this->assertSame('Fruta propia', $option->datos['padre']);
    }

    public function test_a_producer_can_create_a_lot_before_choosing_a_crop(): void
    {
        $this->postJson('/api/campo/fincas/'.$this->farm->id.'/lotes', ['nombre' => 'Lote nuevo', 'hectareas' => 1])->assertCreated()->assertJsonPath('data.tipo_cultivo', 'Sin cultivo');
    }

    public function test_guided_planting_creates_the_crop_and_first_cycle_in_one_operation(): void
    {
        $data = $this->base(['nombre' => 'Frijol nuevo', 'lote_id' => $this->plot->id, 'tipo' => 'transitorio', 'especie' => 'Frijol', 'area' => 1, 'sistema' => 'monocultivo', 'responsable' => 'Ana', 'fecha_cosecha_estimada' => '2026-12-01', 'unidad' => 'kg']);
        $this->postJson('/api/produccion/siembras', $data)->assertUnprocessable()->assertJsonValidationErrors('material_id');
        $data['material_id'] = $this->materialFor('Frijol', 'Local')['id'];
        $crop = $this->postJson('/api/produccion/siembras', $data, ['Idempotency-Key' => 'guided-planting'])->assertCreated()->assertJsonPath('data.ciclo_inicial.tipo', 'ciclos')->json('data');
        $this->assertSame($crop['id'], $crop['ciclo_inicial']['cultivo_id']);
        $this->postJson('/api/produccion/siembras', $data, ['Idempotency-Key' => 'guided-planting'])->assertCreated()->assertJsonPath('data.id', $crop['id']);
        $this->assertSame(1, ProductionRecord::where('tipo', 'cultivos')->where('nombre', 'Frijol nuevo')->count());
    }

    public function test_invalid_first_cycle_does_not_leave_a_half_created_crop(): void
    {
        $material = $this->materialFor('Frijol', 'Local');
        $before = ProductionRecord::count();
        $this->postJson('/api/produccion/siembras', $this->base(['nombre' => 'No debe quedar', 'lote_id' => $this->plot->id, 'tipo' => 'transitorio', 'especie' => 'Frijol', 'area' => 1, 'sistema' => 'monocultivo', 'responsable' => 'Ana', 'fecha_cosecha_estimada' => '2026-01-01', 'unidad' => 'kg', 'material_id' => $material['id']]))->assertUnprocessable()->assertJsonValidationErrors('fecha_cosecha_estimada');
        $this->assertSame($before, ProductionRecord::count());
    }

    public function test_planting_plan_recalculates_and_rejects_overlapping_area_except_association(): void
    {
        $material = $this->materialFor('Cacao', 'Variedad regional');
        $this->createRecord('plantillas_siembra', ['nombre' => 'Revisión de plántulas', 'variedad_id' => $material['datos']['variedad_id'],
            'tipo_actividad' => 'mantenimiento', 'dias_desde_siembra' => 10, 'responsable' => 'Ana']);
        $data = $this->base(['lote_id' => $this->plot->id, 'variedad_id' => $material['datos']['variedad_id'],
            'area' => 1, 'distancia_surcos' => 2, 'distancia_plantas' => 1, 'arreglo' => 'cuadro',
            'modalidad_plan' => 'rotacion', 'estado' => 'aprobado', 'fecha' => '2026-12-01']);
        $url = '/api/produccion/registros/planes_siembra';
        $plan = $this->postJson($url, $data)->assertCreated()->assertJsonPath('data.datos.plantas_previstas', 5000)
            ->assertJsonPath('data.datos.fecha_cosecha_proyectada', '2027-03-01')->json('data');
        $orders = ProductionRecord::where('tipo', 'labores')->where('datos->plan_siembra_id', $plan['id']);
        $this->assertSame('2026-12-11', $orders->firstOrFail()->fecha);
        $this->putJson($url.'/'.$plan['id'], array_replace($data, ['fecha' => '2026-12-11', 'version' => 1]))
            ->assertOk()->assertJsonPath('data.datos.fecha_cosecha_proyectada', '2027-03-11');
        $this->assertSame(1, $orders->count());
        $this->assertSame('2026-12-21', $orders->firstOrFail()->fecha);
        $this->postJson($url, array_replace($data, ['area' => 1.4]))->assertUnprocessable()->assertJsonValidationErrors('area');
        $this->postJson($url, array_replace($data, ['area' => 1.4, 'modalidad_plan' => 'asocio']))->assertCreated();
        $this->postJson($url, array_replace($data, ['estado' => 'borrador']))->assertCreated();
        $this->getJson('/api/produccion/reporte?desde=2027-03-01&hasta=2027-03-31')->assertOk()
            ->assertJsonPath('data.proyeccion_mensual.0.mes', '2027-03')
            ->assertJsonPath('data.proyeccion_mensual.0.planes', 2)
            ->assertJsonPath('data.proyeccion_mensual.0.kg', 3600)
            ->assertJsonPath('data.proyeccion_mensual.0.fincas.0.finca_id', $this->farm->id)
            ->assertJsonPath('data.proyeccion_mensual.0.fincas.0.kg', 3600);
        $this->getJson('/api/produccion/reporte?hasta=2027-02-28')->assertOk()->assertJsonCount(0, 'data.proyeccion_mensual');
    }

    public function test_plant_measurements_report_sample_statistics_and_reject_duplicates(): void
    {
        $data = $this->base($this->context() + ['altura_cm' => 10, 'diametro_mm' => 4, 'hojas' => 3, 'frutos' => 0,
            'estado_foliar' => 'Verde', 'estado_fitosanitario' => 'Sana']);
        $url = '/api/produccion/registros/monitoreos_plantas';
        for ($index = 1; $index <= 20; $index++) {
            $this->postJson($url, array_replace($data, ['codigo_planta' => 'P'.$index, 'altura_cm' => $index]))
                ->assertCreated();
        }
        $this->postJson($url, $data + ['codigo_planta' => 'P1'])->assertUnprocessable()->assertJsonValidationErrors('codigo_planta');
        $this->getJson('/api/produccion/reporte?lote_id='.$this->plot->id)->assertOk()
            ->assertJsonPath('data.monitoreos_plantas.0.plantas', 20)
            ->assertJsonPath('data.monitoreos_plantas.0.variables.altura_cm.media', 10.5)
            ->assertJsonPath('data.monitoreos_plantas.0.variables.altura_cm.desviacion', 5.9161);
    }

    private function sanitaryCase(): array
    {
        return $this->createRecord('sanidad_casos', $this->context() + ['estado' => 'abierto', 'clase_problema' => 'plaga', 'problema' => 'Problema de prueba', 'diagnostico' => 'sospecha', 'sintomas' => 'Hojas afectadas', 'responsable' => 'Ana', 'metodo_muestreo' => '20 plantas en zigzag', 'unidad_muestreo' => 'planta', 'muestra_total' => 20, 'muestra_afectada' => 8]);
    }

    public function test_sanitary_observations_keep_structured_measurements_and_related_history(): void
    {
        $case = $this->sanitaryCase();
        $this->assertSame(40, $case['datos']['incidencia_porcentaje']);
        $measure = $this->createRecord('sanidad_tratamientos', $this->context() + ['estado' => 'no_realizado', 'caso_id' => $case['id'], 'metodo' => 'monitoreo', 'accion' => 'Continuar observando', 'motivo_decision' => 'Pendiente de confirmación técnica', 'responsable' => 'Ana']);
        $follow = $this->createRecord('sanidad_seguimientos', $this->context() + ['estado' => 'registrado', 'caso_id' => $case['id'], 'tratamiento_id' => $measure['id'], 'resultado_observado' => 'mejoro', 'metodo_muestreo' => '20 plantas en zigzag', 'unidad_muestreo' => 'planta', 'muestra_total' => 20, 'muestra_afectada' => 2, 'responsable' => 'Ana', 'siguiente_accion' => 'Repetir visita']);
        $this->assertSame(10, $follow['datos']['incidencia_porcentaje']);
        $history = $this->getJson('/api/produccion/historial/registro/'.$case['id'])->assertOk()->json('data.related');
        $this->assertContains($follow['id'], array_column($history, 'id'));
        $orderUrl = '/api/produccion/recomendaciones/'.$follow['id'].'/orden';
        $order = $this->postJson($orderUrl)->assertCreated()->assertJsonPath('data.datos.recomendacion_id', $follow['id'])
            ->assertJsonPath('data.estado', 'pendiente')->assertJsonPath('data.ciclo_id', $this->cycle['id'])->json('data');
        $this->postJson($orderUrl)->assertOk()->assertJsonPath('data.id', $order['id']);
        $this->getJson('/api/produccion/historial/registro/'.$follow['id'])
            ->assertOk()->assertJsonPath('data.related.0.id', $order['id']);
        $this->assertSame(0, ProductionRecord::where('tipo', 'costos')->count());
    }

    public function test_sanitary_sample_and_application_validation_rejects_incomplete_or_impossible_data(): void
    {
        $case = $this->sanitaryCase();
        $this->postJson('/api/produccion/registros/sanidad_seguimientos', $this->base($this->context() + ['estado' => 'registrado', 'caso_id' => $case['id'], 'resultado_observado' => 'mejoro', 'metodo_muestreo' => 'Zigzag', 'unidad_muestreo' => 'planta', 'muestra_total' => 20, 'muestra_afectada' => 21, 'responsable' => 'Ana', 'siguiente_accion' => 'Revisar']))->assertUnprocessable()->assertJsonValidationErrors('muestra_afectada');
        $this->postJson('/api/produccion/registros/sanidad_tratamientos', $this->base($this->context() + ['estado' => 'aplicado', 'caso_id' => $case['id'], 'metodo' => 'quimico', 'accion' => 'Aplicación', 'motivo_decision' => 'Recomendación técnica', 'responsable' => 'Ana']))->assertUnprocessable()->assertJsonValidationErrors('producto');
        $this->postJson('/api/produccion/registros/sanidad_tratamientos', $this->base($this->context() + ['estado' => 'no_realizado', 'caso_id' => $case['id'], 'metodo' => 'monitoreo', 'accion' => 'Esperar', 'responsable' => 'Ana']))->assertUnprocessable()->assertJsonValidationErrors('motivo_decision');
    }

    public function test_harvest_interval_blocks_or_marks_nonconformity_and_keeps_harvest_codes(): void
    {
        $case = $this->sanitaryCase();
        $this->createRecord('sanidad_tratamientos', $this->context() + [
            'estado' => 'aplicado', 'caso_id' => $case['id'], 'metodo' => 'quimico',
            'accion' => 'Aplicación registrada', 'motivo_decision' => 'Prueba', 'responsable' => 'Ana',
            'producto' => 'Producto de prueba', 'ingrediente_activo' => 'Registro de prueba',
            'registro_producto' => 'PRUEBA', 'lote_insumo' => 'PRUEBA', 'dosis' => 1, 'unidad_dosis' => 'ml/L',
            'cantidad_aplicada' => 1, 'unidad_aplicada' => 'L', 'carencia_dias' => 3, 'reingreso_horas' => 0,
        ]);
        $payload = $this->base($this->context() + ['fecha' => '2026-10-04', 'cantidad' => 40, 'perdida' => 5,
            'causa_perdida' => 'plaga', 'unidad' => 'kg', 'calidad' => 'Primera'] + $this->harvestDetails());
        $route = '/api/produccion/registros/cosechas';
        $this->postJson($route, $payload)->assertUnprocessable()->assertJsonValidationErrors('fecha');

        $this->putJson('/api/produccion/parametros/finca/'.$this->farm->id, [
            'control_carencia' => 'advertencia', 'topografia' => 'ondulada', 'orientacion' => 'norte',
            'pendiente_min' => 0, 'pendiente_max' => 12.5,
        ])->assertOk()->assertJsonPath('data.parametros.topografia', 'ondulada');
        $this->postJson($route, $payload)->assertCreated()
            ->assertJsonPath('data.datos.carencia_hasta', '2026-10-05')
            ->assertJsonPath('data.datos.conforme_carencia', false)
            ->assertJsonPath('data.datos.perdida_porcentaje', 12.5)
            ->assertJsonPath('data.datos.codigo_cosecha', 'COS-2026-000001');
        $this->postJson($route, array_replace($payload, ['fecha' => '2026-10-05']))
            ->assertCreated()->assertJsonMissingPath('data.datos.carencia_hasta')
            ->assertJsonPath('data.datos.conforme_carencia', true)
            ->assertJsonPath('data.datos.codigo_cosecha', 'COS-2026-000002');
    }

    public function test_farm_timeline_orders_and_filters_operational_events(): void
    {
        $harvest = $this->harvest();
        $labor = $this->createRecord('labores', $this->context() + [
            'estado' => 'terminado', 'tipo_actividad' => 'preparacion', 'responsable' => 'Ana',
            'fecha_real' => '2026-10-02',
        ]);
        $this->assertDatabaseHas('actividades', ['id' => $labor['actividad_id'], 'origen' => 'no_planificada']);
        $route = '/api/produccion/cronologia/finca/'.$this->farm->id;
        $this->getJson($route)->assertOk()->assertJsonPath('data.data.0.id', $labor['id'])
            ->assertJsonPath('data.data.0.fecha', '2026-10-02')
            ->assertJsonPath('data.total', 4);
        $this->getJson($route.'?modulo=cosechas&lote_id='.$this->plot->id.'&desde=2026-10-01&hasta=2026-10-01')
            ->assertOk()->assertJsonPath('data.data.0.id', $harvest['id'])->assertJsonPath('data.total', 1);
    }

    public function test_water_harvest_and_receiving_flows_share_context_and_totals(): void
    {
        $source = $this->createRecord('fuentes_agua', ['tipo_fuente' => 'pozo', 'caudal' => 2, 'latitud' => 6, 'longitud' => -73,
            'concesion' => 'ABC', 'vencimiento' => now()->addDays(20)->toDateString()]);
        $irrigation = $this->createRecord('riegos', $this->context() + ['fuente_id' => $source['id'], 'metodo_riego' => 'goteo',
            'duracion_minutos' => 20, 'volumen_m3' => 10, 'area_regada_ha' => 2, 'costo_riego' => 5000]);
        $this->assertEquals(0.5, $irrigation['datos']['volumen_mm']);
        $harvest = $this->createRecord('cosechas', $this->context() + ['cantidad' => 100, 'unidad' => 'kg', 'calidad' => 'Primera',
            'peso_bruto' => 9, 'tara' => 1, 'unidad_peso' => '@', 'hora' => '08:00', 'costo_mano_obra' => 2000] + $this->harvestDetails());
        $this->assertEquals(100, $harvest['datos']['peso_neto_kg']);
        $delivery = $this->createRecord('recepciones', ['cosecha_id' => $harvest['id'], 'destino' => 'Acopio', 'hora' => '09:00',
            'temperatura_producto' => 20, 'peso_despachado_kg' => 100, 'peso_recepcion_kg' => 97]);
        $this->assertTrue($delivery['datos']['alerta_peso']);
        $this->assertEquals(-3, $delivery['datos']['diferencia_kg']);
        $report = $this->getJson('/api/produccion/reporte?finca_id='.$this->farm->id)->assertOk();
        $report->assertJsonPath('data.costos_produccion', 7000)
            ->assertJsonPath('data.concesiones_por_vencer.0.id', $source['id'])
            ->assertJsonPath('data.riego_por_contexto.0.riego_l_kg', 100);
        $this->assertEquals(2000, collect($report->json('data.costos_por_rubro'))->firstWhere('rubro', 'cosecha')['costo']);
    }

    public function test_cycle_detail_keeps_phenological_duration_and_plot_yield(): void
    {
        $this->assertSame('sembrado', $this->plot->fresh()->parametros['estado_agronomico']);
        $first = $this->createRecord('fenologia', $this->context() + ['etapa' => 'vegetativo', 'porcentaje_etapa' => 80, 'responsable' => 'Ana']);
        $this->createRecord('fenologia', $this->context() + ['fecha' => '2026-10-05', 'etapa' => 'floracion', 'porcentaje_etapa' => 50, 'responsable' => 'Ana']);
        $this->harvest();
        $this->getJson('/api/produccion/historial/registro/'.$this->cycle['id'])->assertOk()
            ->assertJsonPath('data.etapas.0.id', $first['id'])->assertJsonPath('data.etapas.0.duracion_dias', 4);
        $this->getJson('/api/produccion/historial/lote/'.$this->plot->id)->assertOk()
            ->assertJsonPath('data.rendimientos.0.real', 95);
    }

    public function test_cycle_budget_compares_planned_and_actual_by_category(): void
    {
        $this->createRecord('presupuestos', $this->context() + ['rubro_presupuesto' => 'insumos', 'monto_previsto' => 200000]);
        $this->createRecord('costos', $this->context() + [
            'categoria' => 'fertilizantes', 'recurso' => 'Compost', 'cantidad' => 10, 'unidad' => 'kg',
            'precio_unitario' => 25000, 'naturaleza' => 'produccion',
        ]);
        $this->getJson('/api/produccion/reporte?ciclo_id='.$this->cycle['id'])->assertOk()
            ->assertJsonPath('data.presupuesto_por_ciclo.0.rubros.0.presupuesto', 200000)
            ->assertJsonPath('data.presupuesto_por_ciclo.0.rubros.0.real', 250000)
            ->assertJsonPath('data.presupuesto_por_ciclo.0.rubros.0.desviacion_porcentaje', 25);
    }

    public function test_harvest_requires_a_complete_weighing(): void
    {
        $route = '/api/produccion/registros/cosechas';
        $payload = $this->base($this->context() + ['cantidad' => 100, 'unidad' => 'kg', 'calidad' => 'Primera']);
        $this->postJson($route, $payload)->assertUnprocessable()->assertJsonValidationErrors('peso_bruto');
        $this->postJson($route, $payload + ['peso_bruto' => 105, 'tara' => 5] + $this->harvestDetails())
            ->assertCreated()->assertJsonPath('data.datos.peso_neto_kg', 100);
    }

    public function test_sanitary_case_cannot_be_reused_in_another_crop(): void
    {
        $case = $this->sanitaryCase();
        $other = $this->createRecord('cultivos', ['lote_id' => $this->plot->id, 'tipo' => 'permanente', 'especie' => 'Café', 'area' => 1, 'sistema' => 'asociado', 'responsable' => 'Ana']);
        $this->postJson('/api/produccion/registros/sanidad_tratamientos', $this->base(['lote_id' => $this->plot->id, 'cultivo_id' => $other['id'], 'estado' => 'no_realizado', 'caso_id' => $case['id'], 'metodo' => 'monitoreo', 'accion' => 'Esperar', 'motivo_decision' => 'Observar', 'responsable' => 'Ana']))->assertUnprocessable()->assertJsonValidationErrors('cultivo_id');
    }
}
