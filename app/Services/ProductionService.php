<?php

namespace App\Services;

use App\Models\Actividad;
use App\Models\Finca;
use App\Models\ProductionRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductionService
{
    public function __construct(private FieldAccess $access) {}

    public function scope(Request $r)
    {
        return ProductionRecord::query()->whereIn('finca_id', $this->farms($r)->select('id'));
    }

    public function farms(Request $r)
    {
        return Finca::query()->when(! $r->user()->isSuperAdmin(), fn ($q) => $q->where('user_id', $r->user()->id));
    }

    public function find(Request $r, int $id): ProductionRecord
    {
        return $this->scope($r)->findOrFail($id);
    }

    public function save(Request $r, string $type, ?int $id = null): ProductionRecord
    {
        $definition = ProductionSchema::definitions()[$type] ?? abort(404);

        return DB::transaction(function () use ($r, $type, $id, $definition) {
            $record = $id ? $this->scope($r)->where('tipo', $type)->lockForUpdate()->findOrFail($id) : new ProductionRecord(['tipo' => $type]);
            $rules = ProductionSchema::rules($definition['fields']) + [
                'finca_id' => 'required|integer', 'nombre' => 'required|string|max:255', 'fecha' => 'required|date',
                'estado' => ['required', Rule::in($definition['states'] ?? ($type === 'ciclos' ? ['activo', 'cerrado'] : ['activo']))],
                'observaciones' => 'nullable|string|max:5000', 'version' => $id ? 'required|integer|min:1' : 'nullable|integer',
            ];
            if ($type === 'cosechas' && (! $id || ! empty($record->datos['cosecha_completa']))) {
                foreach (['cultivo_id', 'ciclo_id', 'peso_bruto', 'tara', 'unidad_peso', 'hora', 'metodo_recoleccion', 'madurez', 'responsable'] as $field) {
                    $rules[$field][0] = 'required';
                }
            }
            $data = $r->validate($rules);
            if ($type === 'labores') {
                $recommendation = $record->datos['recomendacion_id'] ?? $r->attributes->get('recomendacion_id');
                if ($recommendation !== null) {
                    $review = $this->scope($r)->withTrashed()->where('tipo', 'sanidad_seguimientos')->whereKey($recommendation)->firstOrFail();
                    foreach (['finca_id', 'lote_id', 'cultivo_id', 'ciclo_id'] as $context) {
                        if ((int) ($data[$context] ?? 0) !== (int) $review->$context) {
                            $this->invalid($context, 'El contexto debe coincidir con el de la recomendación.');
                        }
                    }
                    $data['recomendacion_id'] = $review->id;
                }
            }
            $farm = $this->access->entity($r, 'finca', $data['finca_id']);
            $farm = Finca::whereKey($farm->id)->lockForUpdate()->firstOrFail();
            if ($type !== 'catalogos') {
                $this->access->operational($farm);
            }
            if ($id && (int) $data['version'] !== $record->version) {
                abort(409, 'El registro cambió. Vuelve a cargarlo antes de guardar.');
            }
            $relations = ['lote_id', 'cultivo_id', 'ciclo_id', 'cosecha_id', 'costo_id', 'venta_id', 'actividad_id'];
            if ($id) {
                foreach (['finca_id', ...array_intersect($relations, array_keys($rules))] as $key) {
                    if ((int) ($data[$key] ?? 0) !== (int) $record->$key) {
                        $this->invalid($key, 'No se puede cambiar el contexto de un registro con historial.');
                    }
                }
            }
            $linked = [];
            foreach (['cultivo_id' => 'cultivos', 'ciclo_id' => 'ciclos', 'cosecha_id' => 'cosechas', 'costo_id' => 'costos', 'venta_id' => 'ventas'] as $key => $expected) {
                if (empty($data[$key])) {
                    continue;
                }
                $parent = $this->scope($r)->where('tipo', $expected)->lockForUpdate()->findOrFail($data[$key]);
                if ($parent->finca_id !== $farm->id) {
                    $this->invalid($key, 'El registro pertenece a otra finca.');
                }
                $linked[$key] = $parent;
            }
            // Harvest lineage is authoritative for sales/transport; cycle lineage
            // must agree with the selected crop and plot, including on updates.
            foreach (['venta_id', 'cosecha_id', 'ciclo_id', 'cultivo_id'] as $key) {
                if (! isset($linked[$key])) {
                    continue;
                }
                $parent = $linked[$key];
                foreach (['lote_id', 'cultivo_id', 'ciclo_id', 'cosecha_id'] as $context) {
                    if ($context === $key || ! $parent->$context) {
                        continue;
                    }
                    if (! empty($data[$context]) && (int) $data[$context] !== $parent->$context) {
                        $this->invalid($context, 'El contexto no coincide con el registro seleccionado.');
                    }
                    $data[$context] = $parent->$context;
                }
            }
            if (! empty($data['lote_id'])) {
                $plot = $this->access->entity($r, 'lote', $data['lote_id'], true);
                if ($plot->finca_id !== $farm->id) {
                    $this->invalid('lote_id', 'El lote pertenece a otra finca.');
                }
            }
            if (! empty($data['actividad_id'])) {
                $activity = $this->access->entity($r, 'actividad', $data['actividad_id'], true);
                if (empty($data['lote_id']) || $activity->lote_id !== (int) $data['lote_id']) {
                    $this->invalid('actividad_id', 'La actividad debe pertenecer al mismo lote.');
                }
                foreach (['cultivo_id', 'ciclo_id'] as $context) {
                    if ($activity->$context && (int) ($data[$context] ?? 0) !== $activity->$context) {
                        $this->invalid($context, 'Selecciona el contexto de la actividad.');
                    }
                }
            }
            if (isset($linked['ciclo_id']) && $linked['ciclo_id']->estado === 'cerrado') {
                $this->invalid('ciclo_id', 'El ciclo está cerrado. Reábrelo antes de registrar operaciones.');
            }
            $total = 0;
            if ($type === 'variedades') {
                app(PlantingPlans::class)->profile($data, $farm->id, $id);
            }
            if (in_array($type, ['planes_siembra', 'material_vegetal', 'plantillas_siembra'], true)) {
                $variety = $this->scope($r)->where('finca_id', $farm->id)->where('tipo', 'variedades')->findOrFail($data['variedad_id']);
                if ($id && (int) ($record->datos['variedad_id'] ?? 0) !== $variety->id) {
                    $this->invalid('variedad_id', 'La variedad pertenece al historial del registro.');
                }
                if ($type === 'planes_siembra') {
                    if (($record->estado === 'aprobado' && $data['estado'] === 'borrador')
                        || ($record->estado === 'cancelado' && $data['estado'] !== 'cancelado')) {
                        $this->invalid('estado', 'Un plan aprobado se puede ajustar o cancelar. Un plan cancelado se conserva como historial.');
                    }
                    $data += app(PlantingPlans::class)->calculate($data, $variety, $plot, $id);
                }
                if ($type === 'material_vegetal' && $data['cantidad_material'] <= 0) {
                    $this->invalid('cantidad_material', 'Registra una cantidad positiva.');
                }
                if ($type === 'plantillas_siembra' && $data['dias_desde_siembra'] > 3650) {
                    $this->invalid('dias_desde_siembra', 'Usa un desplazamiento de hasta 3650 días.');
                }
            }
            if ($type === 'cultivos' && (! $id || isset($data['material_id']) || ! empty($record->datos['material_id']))) {
                if (empty($data['material_id'])) {
                    $this->invalid('material_id', 'Selecciona el lote de material vegetal utilizado.');
                }
                $material = $this->scope($r)->where('finca_id', $farm->id)->where('tipo', 'material_vegetal')->findOrFail($data['material_id']);
                if ($id && ! empty($record->datos['material_id']) && (int) $record->datos['material_id'] !== $material->id) {
                    $this->invalid('material_id', 'El material de una siembra registrada es parte de su trazabilidad.');
                }
                $variety = $this->scope($r)->where('finca_id', $farm->id)->where('tipo', 'variedades')->findOrFail($material->datos['variedad_id']);
                $data['especie'] = $variety->datos['especie'];
                $data['variedad'] = $variety->nombre;
                $data['proveedor'] = $material->datos['proveedor'];
                $data['lote_semilla'] = $material->datos['lote_proveedor'];
            }
            if ($type === 'presupuestos') {
                if (ProductionRecord::where('tipo', 'presupuestos')->where('ciclo_id', $linked['ciclo_id']->id)
                    ->where('datos->rubro_presupuesto', $data['rubro_presupuesto'])
                    ->where('id', '!=', $id ?? 0)->exists()) {
                    $this->invalid('rubro_presupuesto', 'Ya hay un presupuesto para este rubro del ciclo. Edita el registro existente.');
                }
                $total = $data['monto_previsto'];
            }
            if (str_starts_with($type, 'sanidad_')) {
                app(PlantHealthRecords::class)->validate($r, $type, $data, $record, $this);
            }
            if ($type === 'monitoreos_plantas') {
                if ($data['fecha'] < $linked['ciclo_id']->fecha || $data['fecha'] > now('America/Bogota')->toDateString()) {
                    $this->invalid('fecha', 'La fecha debe estar entre la siembra del ciclo y hoy.');
                }
                if (ProductionRecord::where('tipo', $type)->where('ciclo_id', $linked['ciclo_id']->id)->where('fecha', $data['fecha'])
                    ->where('datos->codigo_planta', $data['codigo_planta'])->where('id', '!=', $id ?? 0)->exists()) {
                    $this->invalid('codigo_planta', 'Esa planta ya tiene una medición en la fecha indicada.');
                }
            }
            if (in_array($type, ['costos', 'ventas', 'cobros', 'cosechas', 'transportes', 'analisis', 'certificaciones', 'riegos', 'fenologia', 'recepciones']) && $data['fecha'] > now('America/Bogota')->toDateString()) {
                $this->invalid('fecha', 'Registra una fecha de ejecución hasta hoy. Las operaciones futuras se programan en el plan de trabajo.');
            }
            if ($type === 'cultivos' || $type === 'ciclos') {
                if ($data['fecha'] > now('America/Bogota')->toDateString()) {
                    $this->invalid('fecha', 'La fecha de siembra no puede ser futura. Usa la guía de actividades para planearla.');
                }
                if (($data['area'] ?? 0) <= 0 || (float) $data['area'] > (float) $plot->hectareas) {
                    $this->invalid('area', 'El área debe ser positiva y no superar la del lote.');
                }
                if ($type === 'ciclos') {
                    if ($record->exists && $record->estado === 'cerrado') {
                        abort_unless($r->user()->isSuperAdmin(), 403, 'Solo el superadministrador puede reabrir un ciclo.');
                        $reopening = $r->validate(['motivo' => 'required|string|max:1000']);
                        if ($data['estado'] !== 'activo') {
                            $this->invalid('estado', 'Reabre el ciclo antes de modificar sus datos.');
                        }
                        $data = array_replace($data, $record->datos, ['fecha' => $record->fecha, 'nombre' => $record->nombre,
                            'observaciones' => $record->datos['observaciones'] ?? null, 'motivo_reapertura' => $reopening['motivo']]);
                    }
                    if ($record->exists && $data['estado'] === 'cerrado') {
                        $data = array_replace($data, $record->datos, ['fecha' => $record->fecha, 'nombre' => $record->nombre,
                            'observaciones' => $record->datos['observaciones'] ?? null]);
                    }
                    if ($linked['cultivo_id']->fecha && $data['fecha'] < $linked['cultivo_id']->fecha) {
                        $this->invalid('fecha', 'El ciclo no puede comenzar antes del establecimiento del cultivo.');
                    }
                    if ($data['fecha_cosecha_estimada'] < $data['fecha']) {
                        $this->invalid('fecha_cosecha_estimada', 'La cosecha no puede preceder a la siembra.');
                    }
                    if ((float) $data['area'] > (float) ($linked['cultivo_id']->datos['area'] ?? 0)) {
                        $this->invalid('area', 'El ciclo supera el área del cultivo.');
                    }
                    if ($data['estado'] === 'cerrado') {
                        if (! $id) {
                            $this->invalid('estado', 'Registra el ciclo antes de cerrarlo.');
                        }
                        $closingRequest = Request::create('/api/produccion/reporte', 'GET', ['ciclo_id' => $id, 'finca_id' => $farm->id]);
                        $closingRequest->setUserResolver(fn () => $r->user());
                        $report = app(ProductionReport::class)->build($closingRequest);
                        $data['cierre'] = [
                            'fecha' => now('America/Bogota')->toIso8601String(), 'usuario_id' => $r->user()->id,
                            'produccion' => $report['produccion_por_unidad'], 'rendimiento' => $report['rendimientos']->first(),
                            'costos' => $report['costos_produccion'], 'ingresos' => $report['ventas'],
                        ];
                    }
                }
                if ($type === 'cultivos' && $id && ProductionRecord::where('tipo', 'ciclos')->where('cultivo_id', $id)->get()->contains(fn ($c) => (float) ($c->datos['area'] ?? 0) > (float) $data['area'])) {
                    $this->invalid('area', 'El área no puede ser menor que la de sus ciclos registrados.');
                }
            }
            if (in_array($type, ['labores', 'costos', 'cosechas']) && ! empty($data['cultivo_id']) && empty($data['ciclo_id'])) {
                $crop = $linked['cultivo_id'] ?? ProductionRecord::findOrFail($data['cultivo_id']);
                if (($crop->datos['tipo'] ?? '') === 'transitorio') {
                    $this->invalid('ciclo_id', 'Selecciona el ciclo del cultivo transitorio.');
                }
            }
            if (in_array($type, ['costos', 'ventas'])) {
                if ($data['cantidad'] <= 0) {
                    $this->invalid('cantidad', 'La cantidad debe ser mayor que cero.');
                }
                $total = round((float) $data['cantidad'] * (float) $data['precio_unitario'], 2);
                if ($total > 9999999999999) {
                    $this->invalid('precio_unitario', 'El total excede el límite permitido.');
                }
            }
            if ($type === 'ventas') {
                $harvest = $linked['cosecha_id'];
                $sold = $this->sold($harvest->id, $id);
                $available = (float) $harvest->datos['cantidad'] - (float) ($harvest->datos['perdida'] ?? 0);
                if (round($sold + $data['cantidad'], 4) > round($available, 4)) {
                    $this->invalid('cantidad', 'La venta supera el producto disponible de esta cosecha.');
                }
                $abonos = $id ? ProductionRecord::where('tipo', 'cobros')->where('venta_id', $id)->sum('total') : 0;
                if ((float) $data['cobrado'] + $abonos > $total) {
                    $this->invalid('cobrado', 'El cobro inicial más los abonos no puede superar la venta.');
                }
                if (($data['cobrado'] ?? 0) > 0 && empty($data['fecha_cobro'])) {
                    $this->invalid('fecha_cobro', 'Registra la fecha del cobro.');
                }
                if (! empty($data['fecha_cobro']) && ($data['fecha_cobro'] < $data['fecha'] || $data['fecha_cobro'] > now('America/Bogota')->toDateString())) {
                    $this->invalid('fecha_cobro', 'El cobro debe estar entre la venta y hoy.');
                }
                $data['unidad'] = $harvest->datos['unidad'];
            }
            if ($type === 'cobros') {
                $sale = $linked['venta_id'];
                $paid = ProductionRecord::where('tipo', 'cobros')->where('venta_id', $sale->id)->where('id', '!=', $id ?? 0)->sum('total');
                if ($data['importe'] <= 0 || round($paid + (float) ($sale->datos['cobrado'] ?? 0) + $data['importe'], 2) > (float) $sale->total) {
                    $this->invalid('importe', 'El abono supera el saldo de la venta.');
                }
                if ($data['fecha'] < $sale->fecha || $data['fecha'] > now('America/Bogota')->toDateString()) {
                    $this->invalid('fecha', 'El cobro debe estar entre la venta y hoy.');
                }
                $total = round($data['importe'], 2);
            }
            if ($type === 'cosechas') {
                if ($data['fecha'] > now('America/Bogota')->toDateString()) {
                    $this->invalid('fecha', 'La cosecha no puede tener una fecha futura.');
                }
                $available = (float) $data['cantidad'] - (float) ($data['perdida'] ?? 0);
                if ($data['cantidad'] <= 0 || $available < 0 || ($id && $available < $this->sold($id))) {
                    $this->invalid('cantidad', 'Revisa las pérdidas y el producto ya vendido.');
                }
                $loss = (float) ($data['perdida'] ?? 0);
                $unchangedLegacyLoss = $id && $loss === (float) ($record->datos['perdida'] ?? 0)
                    && empty($record->datos['causa_perdida']);
                if ($loss > 0 && empty($data['causa_perdida']) && ! $unchangedLegacyLoss) {
                    $this->invalid('causa_perdida', 'Selecciona el motivo de la pérdida.');
                }
                $data['causa_perdida'] = $loss > 0 ? ($data['causa_perdida'] ?? null) : null;
                $data['perdida_porcentaje'] = ProductionMeasurements::harvestLoss((float) $data['cantidad'], $loss);
                $data['variedad'] = $data['variedad'] ?? $record->datos['variedad'] ?? $linked['cultivo_id']?->datos['variedad'] ?? null;
                if ((! $id || ! empty($record->datos['cosecha_completa'])) && empty($data['variedad'])) {
                    $this->invalid('variedad', 'Indica la variedad cosechada.');
                }
                if (! $id || ! empty($record->datos['cosecha_completa'])) {
                    $data['cosecha_completa'] = true;
                }
                if (isset($data['peso_bruto']) || isset($data['tara']) || isset($data['unidad_peso'])) {
                    if (! isset($data['peso_bruto'], $data['tara'], $data['unidad_peso'])) {
                        $this->invalid('peso_bruto', 'Completa el peso bruto, la tara y la unidad de la báscula.');
                    }
                    if ($data['peso_bruto'] <= $data['tara']) {
                        $this->invalid('tara', 'La tara debe ser inferior al peso bruto.');
                    }
                    $data['peso_neto_kg'] = round(ProductionMeasurements::kilograms((float) $data['peso_bruto'] - (float) $data['tara'], $data['unidad_peso']), 4);
                }
                if ($id && $record->datos['unidad'] !== $data['unidad'] && ProductionRecord::where('cosecha_id', $id)->exists()) {
                    $this->invalid('unidad', 'No cambies la unidad de una cosecha con movimientos.');
                }
                if ($id && ProductionRecord::where('tipo', 'transportes')->where('cosecha_id', $id)->get()->contains(fn ($t) => (float) $t->datos['cantidad'] > $available)) {
                    $this->invalid('cantidad', 'La cosecha no puede ser menor que una carga registrada.');
                }
                if (! empty($data['ciclo_id'])) {
                    $cycle = $linked['ciclo_id'];
                    if ($cycle->datos['unidad'] !== $data['unidad']) {
                        $this->invalid('unidad', 'Usa la unidad definida en el ciclo.');
                    }
                    if ($data['fecha'] < $cycle->fecha) {
                        $this->invalid('fecha', 'La cosecha no puede preceder a la siembra del ciclo.');
                    }
                }
                if (isset($linked['cultivo_id']) && $linked['cultivo_id']->fecha && $data['fecha'] < $linked['cultivo_id']->fecha) {
                    $this->invalid('fecha', 'La cosecha no puede preceder al cultivo.');
                }
                $this->validateHarvestInterval($farm, $data);
                $data['codigo_cosecha'] = $record->datos['codigo_cosecha'] ?? $this->nextHarvestCode($data['fecha']);
                $data['lote_producto'] ??= $record->datos['lote_producto'] ?? $data['codigo_cosecha'];
                if (ProductionRecord::withTrashed()->where('tipo', 'cosechas')->where('finca_id', $farm->id)->where('id', '!=', $id ?? 0)->where('datos->lote_producto', $data['lote_producto'])->exists()) {
                    $this->invalid('lote_producto', 'Este código de producto ya existe en la finca.');
                }
            }
            if ($type === 'fuentes_agua' && (isset($data['concesion']) !== isset($data['vencimiento']))) {
                $this->invalid('vencimiento', 'Registra juntos el número y el vencimiento de la concesión.');
            }
            if ($type === 'riegos') {
                $source = $this->scope($r)->where('tipo', 'fuentes_agua')->where('finca_id', $farm->id)->findOrFail($data['fuente_id']);
                if ($id && (int) ($record->datos['fuente_id'] ?? 0) !== $source->id) {
                    $this->invalid('fuente_id', 'La fuente de un riego registrado es parte de su historial.');
                }
                if ($data['area_regada_ha'] <= 0 || $data['area_regada_ha'] > (float) $plot->hectareas) {
                    $this->invalid('area_regada_ha', 'El área regada debe ser positiva y no superar el área del lote.');
                }
                if ($data['duracion_minutos'] <= 0 || $data['volumen_m3'] <= 0) {
                    $this->invalid('volumen_m3', 'El volumen y la duración del riego deben ser positivos.');
                }
                $data['volumen_mm'] = ProductionMeasurements::irrigationDepth((float) $data['volumen_m3'], (float) $data['area_regada_ha']);
                $total = $data['costo_riego'];
            }
            if ($type === 'fenologia') {
                if ($data['porcentaje_etapa'] > 100 || $data['fecha'] < $linked['ciclo_id']->fecha) {
                    $this->invalid('porcentaje_etapa', 'La medición debe estar dentro del ciclo y el porcentaje entre 0 y 100.');
                }
                if (ProductionRecord::where('tipo', 'fenologia')->where('ciclo_id', $data['ciclo_id'])
                    ->where('fecha', $data['fecha'])->where('id', '!=', $id ?? 0)->exists()) {
                    $this->invalid('fecha', 'Ya se registró una etapa para este ciclo en esa fecha.');
                }
            }
            if ($type === 'recepciones') {
                $harvest = $linked['cosecha_id'];
                if ($data['fecha'] < $harvest->fecha || ($data['fecha'] === $harvest->fecha && ! empty($harvest->datos['hora']) && $data['hora'] < $harvest->datos['hora'])) {
                    $this->invalid('fecha', 'La recepción no puede preceder a la cosecha.');
                }
                if ($data['peso_despachado_kg'] <= 0) {
                    $this->invalid('peso_despachado_kg', 'Registra un peso despachado mayor que cero.');
                }
                $data += ProductionMeasurements::weightDifference((float) $data['peso_despachado_kg'], (float) $data['peso_recepcion_kg']);
            }
            if ($type === 'transportes') {
                $h = $linked['cosecha_id'];
                if ($data['cantidad'] <= 0 || $data['cantidad'] > (float) $h->datos['cantidad'] - (float) ($h->datos['perdida'] ?? 0)) {
                    $this->invalid('cantidad', 'La carga supera el producto disponible.');
                }
                $data['unidad'] = $h->datos['unidad'];
                if (! empty($data['fecha_entrega']) && $data['fecha_entrega'] < $data['fecha']) {
                    $this->invalid('fecha_entrega', 'La entrega debe ser posterior a la salida.');
                }
            }
            if (in_array($type, ['ventas', 'transportes']) && $data['fecha'] < $linked['cosecha_id']->fecha) {
                $this->invalid('fecha', 'La operación no puede preceder a la cosecha.');
            }
            if ($type === 'analisis' && ($data['ph'] < 3 || $data['ph'] > 10)
                && (! $record->exists || (float) $data['ph'] !== (float) ($record->datos['ph'] ?? -1))) {
                $this->invalid('ph', 'El pH del análisis de suelo debe estar entre 3 y 10.');
            }
            if ($type === 'certificaciones' && $data['vencimiento'] < $data['fecha']) {
                $this->invalid('vencimiento', 'El vencimiento no puede preceder a la expedición.');
            }
            if ($type === 'repartos') {
                $cost = $linked['costo_id'];
                if ($cost->cultivo_id || $cost->ciclo_id || $cost->actividad_id) {
                    $this->invalid('costo_id', 'Solo se distribuyen gastos generales sin cultivo, ciclo o actividad.');
                }
                if (! isset($data['porcentaje'])) {
                    if (! in_array($data['criterio'], ['area', 'produccion', 'jornales'], true)) {
                        $this->invalid('porcentaje', 'Indica un porcentaje o elige área, producción o jornales para calcularlo.');
                    }
                    $data['porcentaje'] = app(IndirectCostShares::class)->percentage($cost, $data);
                    $data['calculado'] = true;
                }
                $allocations = ProductionRecord::where('tipo', 'repartos')->where('costo_id', $cost->id)->where('id', '!=', $id ?? 0)->get();
                $percent = $allocations->sum(fn ($a) => (float) $a->datos['porcentaje']);
                if ($data['porcentaje'] <= 0 || round($percent + $data['porcentaje'], 4) > 100) {
                    $this->invalid('porcentaje', 'La suma de asignaciones no puede superar el 100%.');
                }
                if ($cost->lote_id && (int) $data['lote_id'] !== $cost->lote_id) {
                    $this->invalid('lote_id', 'El gasto está limitado a otro lote.');
                }
                $total = round((float) $cost->total * $data['porcentaje'] / 100, 2);
            }
            if ($type === 'catalogos') {
                $duplicate = ProductionRecord::where('tipo', 'catalogos')->where('finca_id', $farm->id)->where('nombre', $data['nombre'])
                    ->where('datos->catalogo', $data['catalogo'])->where('id', '!=', $id ?? 0)->exists();
                if ($duplicate) {
                    $this->invalid('nombre', 'Esta opción ya existe en el catálogo.');
                }
            }
            if ($type === 'labores') {
                foreach (['plan_siembra_id', 'plantilla_siembra_id'] as $source) {
                    if (isset($record->datos[$source])) {
                        $data[$source] = $record->datos[$source];
                        $data['dias_desde_siembra'] = $record->datos['dias_desde_siembra'];
                    }
                }
                if ($id && $record->estado === 'terminado' && $data['estado'] !== 'terminado') {
                    $this->invalid('estado', 'La actividad ya fue ejecutada. Conserva su historial.');
                }
                if ($data['estado'] === 'terminado') {
                    if (($data['costo_real'] ?? 0) > 99999999.99) {
                        $this->invalid('costo_real', 'El costo por actividad no puede superar 99.999.999,99 COP. Usa partidas de costo para el desglose.');
                    }
                    if (empty($data['fecha_real']) || $data['fecha_real'] > now('America/Bogota')->toDateString()) {
                        $this->invalid('fecha_real', 'Registra una fecha de ejecución válida.');
                    }
                    $activity = $record->actividad_id ? Actividad::findOrFail($record->actividad_id) : new Actividad;
                    if (! $activity->exists) {
                        $activity->origen = $record->exists ? 'planificada' : 'no_planificada';
                    }
                    $activity->fill(['lote_id' => $data['lote_id'], 'tipo_actividad' => $data['tipo_actividad'], 'fecha' => $data['fecha_real'],
                        'costo' => $data['costo_real'] ?? 0, 'observaciones' => $data['observaciones'] ?? null]);
                    $activity->cultivo_id = $data['cultivo_id'] ?? null;
                    $activity->ciclo_id = $data['ciclo_id'] ?? null;
                    $activity->save();
                    $data['actividad_id'] = $activity->id;
                    $data['costo_real'] = (float) $activity->costo;
                    $data['origen_ejecucion'] = $activity->origen;
                }
            }
            $record->fill(array_intersect_key($data, array_flip(['finca_id', 'nombre', 'fecha', 'estado', ...$relations])));
            $record->datos = array_diff_key($data, array_flip(['finca_id', 'nombre', 'fecha', 'estado', 'version', ...$relations]));
            $record->total = $total;
            $record->version = $id ? $record->version + 1 : 1;
            $record->dispositivo = mb_substr((string) $r->userAgent(), 0, 255);
            $record->save();
            if ($type === 'planes_siembra') {
                app(PlantingPlans::class)->schedule($record);
            }
            if ($type === 'cultivos' && ! $id) {
                $plot->parametros = array_replace($plot->parametros ?? [], ['estado_agronomico' => 'sembrado']);
                $plot->save();
            }
            $this->rememberCatalogs($r, $farm->id, $definition['fields'], $data);
            if ($type === 'costos' && $record->actividad_id) {
                $this->syncActivityCosts($record->actividad_id);
            }
            if (in_array($type, ['costos', 'repartos'])) {
                $cost = $type === 'costos' ? $record : $linked['costo_id'];
                $this->recalculateShares($cost);
            }

            return $record->fresh();
        }, 3);
    }

    public function sold(int $harvest, ?int $except = null): float
    {
        return ProductionRecord::where('tipo', 'ventas')->where('cosecha_id', $harvest)->where('id', '!=', $except ?? 0)->get()->sum(fn ($r) => (float) $r->datos['cantidad']);
    }

    private function rememberCatalogs(Request $request, int $farm, array $fields, array $data): void
    {
        foreach ($fields as $field) {
            if ($field['type'] !== 'catalog' || empty($data[$field['key']])) {
                continue;
            }
            $value = $data[$field['key']];
            $catalog = $field['options'];
            if (in_array($catalog, ['departamentos', 'municipios'], true)) {
                continue;
            }
            $parent = match ($catalog) {
                'variedades' => $data['especie'] ?? null, 'municipios' => $data['departamento'] ?? null, 'veredas' => $data['municipio'] ?? null, default => null
            };
            $defaults = ProductionSchema::catalogDefaults()[$catalog] ?? [];
            if (in_array($catalog, ['variedades'])) {
                $defaults = $defaults[$parent ?? ''] ?? [];
            }
            if (in_array($value, $defaults, true)) {
                continue;
            }
            $exists = ProductionRecord::where('tipo', 'catalogos')->where('finca_id', $farm)->where('nombre', $value)->where('datos->catalogo', $catalog)
                ->when($parent, fn ($q) => $q->where('datos->padre', $parent))->exists();
            if (! $exists) {
                ProductionRecord::create(['tipo' => 'catalogos', 'finca_id' => $farm, 'nombre' => $value, 'fecha' => now('America/Bogota')->toDateString(), 'estado' => 'activo',
                    'datos' => ['catalogo' => $catalog, 'padre' => $parent], 'dispositivo' => mb_substr((string) $request->userAgent(), 0, 255)]);
            }
        }
    }

    public function recalculateShares(ProductionRecord $cost): void
    {
        $percent = 0;
        foreach (ProductionRecord::where('tipo', 'repartos')->where('costo_id', $cost->id)->orderBy('id')->get() as $share) {
            $next = $percent + (float) $share->datos['porcentaje'];
            $amount = round((float) $cost->total * $next / 100, 2) - round((float) $cost->total * $percent / 100, 2);
            $percent = $next;
            if (round((float) $share->total, 2) !== round($amount, 2)) {
                $share->total = $amount;
                $share->version++;
                $share->save();
            }
        }
    }

    public function syncActivityCosts(int $id): void
    {
        $activity = Actividad::withTrashed()->whereKey($id)->lockForUpdate()->firstOrFail();
        $activity->costo = ProductionRecord::where('tipo', 'costos')->where('actividad_id', $id)->sum('total');
        $activity->save();
        foreach (ProductionRecord::where('tipo', 'labores')->where('actividad_id', $id)->get() as $labor) {
            $data = $labor->datos;
            if ((float) ($data['costo_real'] ?? 0) !== (float) $activity->costo) {
                $data['costo_real'] = (float) $activity->costo;
                $labor->datos = $data;
                $labor->version++;
                $labor->save();
            }
        }
    }

    public function parameters(Request $r, string $type, int $id)
    {
        return DB::transaction(function () use ($r, $type, $id) {
            $entity = $this->access->entity($r, $type, $id);
            $entity = $entity->newQuery()->whereKey($id)->lockForUpdate()->firstOrFail();
            if ($type === 'lote' && $entity->trashed()) {
                abort(422, 'El lote está archivado.');
            }
            $data = Validator::make($r->all(), ProductionSchema::rules(ProductionSchema::parameters($type)))->validate();
            if ($type === 'finca') {
                $location = Validator::make($r->all(), ColombiaLocations::rules($r->input('departamento'), 'departamento', 'municipio'))->validate();
                $data = array_replace($data, $location);
                if (isset($data['area_productiva']) && (float) $data['area_productiva'] > (float) $entity->hectareas_totales) {
                    $this->invalid('area_productiva', 'El área productiva no puede superar el área total de la finca ('.$entity->hectareas_totales.' ha).');
                }
                if (isset($data['pendiente_min']) !== isset($data['pendiente_max'])) {
                    $this->invalid('pendiente_max', 'Indica los dos extremos del rango de pendiente.');
                }
                if (isset($data['pendiente_min'], $data['pendiente_max']) && $data['pendiente_min'] > $data['pendiente_max']) {
                    $this->invalid('pendiente_max', 'La pendiente máxima debe ser igual o mayor que la mínima.');
                }
                $area = array_sum(array_map(fn ($key) => (float) ($data[$key] ?? 0), ['area_productiva', 'area_conservacion', 'area_infraestructura', 'area_sin_uso']));
                if (round($area, 4) > (float) $entity->hectareas_totales) {
                    $message = 'La suma de área productiva, conservación, infraestructura y área sin uso no puede superar el área total de la finca ('.$entity->hectareas_totales.' ha).';
                    throw ValidationException::withMessages(array_fill_keys(['area_productiva', 'area_conservacion', 'area_infraestructura', 'area_sin_uso'], $message));
                }
                $protected = (float) ($data['area_conservacion'] ?? 0) + (float) ($data['area_infraestructura'] ?? 0) + (float) ($data['area_sin_uso'] ?? 0);
                if (round($protected + (float) $entity->lotes()->withTrashed()->sum('hectareas'), 4) > (float) $entity->hectareas_totales) {
                    $this->invalid('area_conservacion', 'Los lotes y las áreas reservadas superan la finca.');
                }
                if (! empty($data['autoriza_datos']) && empty($data['fecha_autorizacion'])) {
                    $this->invalid('fecha_autorizacion', 'Indica la fecha de la autorización.');
                }
                if (! empty($data['fecha_autorizacion']) && $data['fecha_autorizacion'] > now('America/Bogota')->toDateString()) {
                    $this->invalid('fecha_autorizacion', 'La autorización no puede tener fecha futura.');
                }
                if (isset($data['tipo_suelo'])) {
                    $entity->tipo_suelo = $data['tipo_suelo'];
                }
            } else {
                if (($data['pendiente'] ?? 0) > 100) {
                    $this->invalid('pendiente', 'La pendiente no puede superar el 100%.');
                }
                if (($data['area_cubierta'] ?? 0) > (float) $entity->hectareas * 10000) {
                    $this->invalid('area_cubierta', 'El área cubierta supera el lote.');
                }
                if (! empty($data['ano_construccion']) && ($data['ano_construccion'] < 1900 || $data['ano_construccion'] > now('America/Bogota')->year)) {
                    $this->invalid('ano_construccion', 'Revisa el año de construcción.');
                }
                if (! empty($data['poligono'])) {
                    $this->validatePolygon($data['poligono']);
                }
            }
            $entity->parametros = $data;
            $entity->save();
            $this->rememberCatalogs($r, $type === 'finca' ? $entity->id : $entity->finca_id, ProductionSchema::parameters($type), $data);

            return $entity->fresh();
        }, 3);
    }

    private function nextHarvestCode(string $date): string
    {
        $year = Carbon::parse($date)->year;
        $sequence = DB::table('harvest_sequences')->where('year', $year);
        DB::table('harvest_sequences')->insertOrIgnore(['year' => $year, 'last_number' => 0]);
        $next = (int) $sequence->lockForUpdate()->first()->last_number;
        do {
            $code = sprintf('COS-%04d-%06d', $year, ++$next);
        } while (ProductionRecord::withTrashed()->where('tipo', 'cosechas')
            ->where(fn ($query) => $query->where('datos->codigo_cosecha', $code)->orWhere('datos->lote_producto', $code))->exists());
        $sequence->update(['last_number' => $next]);

        return $code;
    }

    private function validateHarvestInterval(Finca $farm, array &$data): void
    {
        $harvestDate = Carbon::parse($data['fecha'], 'America/Bogota')->startOfDay();
        $releaseDate = ProductionRecord::where('tipo', 'sanidad_tratamientos')
            ->where('finca_id', $farm->id)
            ->where('lote_id', $data['lote_id'])
            ->where('estado', 'aplicado')
            ->where('fecha', '<=', $harvestDate->toDateString())
            ->when(! empty($data['cultivo_id']), fn ($query) => $query->where('cultivo_id', $data['cultivo_id']))
            ->when(! empty($data['ciclo_id']), fn ($query) => $query->where(
                fn ($scope) => $scope->where('ciclo_id', $data['ciclo_id'])->orWhereNull('ciclo_id')
            ))
            ->get(['fecha', 'datos'])
            ->filter(fn ($treatment) => ($treatment->datos['carencia_dias'] ?? 0) > 0)
            ->max(fn ($treatment) => Carbon::parse($treatment->fecha, 'America/Bogota')
                ->addDays((int) $treatment->datos['carencia_dias'] + 1)->toDateString());

        $data['conforme_carencia'] = true;
        if ($releaseDate === null || $harvestDate->toDateString() >= $releaseDate) {
            return;
        }

        if (($farm->parametros['control_carencia'] ?? 'bloqueo') !== 'advertencia') {
            $this->invalid('fecha', "La cosecha sigue en periodo de carencia. Primera fecha habilitada: {$releaseDate}.");
        }

        $data['conforme_carencia'] = false;
        $data['carencia_hasta'] = $releaseDate;
    }

    private function validatePolygon(string $json): void
    {
        $p = json_decode($json, true);
        if (($p['type'] ?? '') !== 'Polygon' || empty($p['coordinates']) || ! is_array($p['coordinates'])) {
            $this->invalid('poligono', 'Usa un Polygon GeoJSON válido.');
        }
        foreach ($p['coordinates'] as $ring) {
            if (! is_array($ring) || count($ring) < 4 || $ring[0] !== $ring[count($ring) - 1]) {
                $this->invalid('poligono', 'Cada anillo debe tener al menos cuatro puntos y estar cerrado.');
            }
            foreach ($ring as $point) {
                if (! is_array($point) || count($point) < 2 || ! is_numeric($point[0]) || ! is_numeric($point[1]) || abs($point[0]) > 180 || abs($point[1]) > 90) {
                    $this->invalid('poligono', 'Coordenadas fuera de rango.');
                }
            }
        }
    }

    public function invalid(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
