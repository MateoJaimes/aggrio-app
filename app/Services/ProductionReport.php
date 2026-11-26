<?php

namespace App\Services;

use App\Models\Actividad;
use App\Models\Finca;
use App\Models\Lote;
use Illuminate\Http\Request;

class ProductionReport
{
    public function __construct(private ProductionService $production) {}

    public function build(Request $r): array
    {
        $r->validate(['finca_id' => 'nullable|integer', 'lote_id' => 'nullable|integer', 'cultivo_id' => 'nullable|integer', 'ciclo_id' => 'nullable|integer',
            'desde' => 'nullable|date', 'hasta' => 'nullable|date|after_or_equal:desde']);
        $base = $this->production->scope($r)->when($r->filled('finca_id'), fn ($q) => $q->where('finca_id', $r->integer('finca_id')));
        $all = (clone $base)->get();
        $approvedPlans = $all->where('tipo', 'planes_siembra')->where('estado', 'aprobado')
            ->filter(function ($plan) use ($r) {
                $harvestDate = $plan->datos['fecha_cosecha_proyectada'] ?? null;

                return $harvestDate && isset($plan->datos['produccion_proyectada_kg'])
                    && (! $r->filled('lote_id') || (int) $plan->lote_id === $r->integer('lote_id'))
                    && (! $r->filled('desde') || $harvestDate >= $r->desde)
                    && (! $r->filled('hasta') || $harvestDate <= $r->hasta);
            });
        $farms = Finca::whereKey($approvedPlans->pluck('finca_id')->unique()->all())->get(['id', 'nombre'])->keyBy('id');
        $projection = $approvedPlans->groupBy(fn ($plan) => substr($plan->datos['fecha_cosecha_proyectada'], 0, 7))
            ->sortKeys()->map(function ($plans, $month) use ($farms) {
                return ['mes' => $month, 'planes' => $plans->count(), 'kg' => round($plans->sum('datos.produccion_proyectada_kg'), 2),
                    'fincas' => $plans->groupBy('finca_id')->sortKeys()->map(fn ($entries, $id) => [
                        'finca_id' => $id, 'finca' => $farms->get($id)?->nombre, 'planes' => $entries->count(),
                        'kg' => round($entries->sum('datos.produccion_proyectada_kg'), 2),
                    ])->values()];
            })->values();
        $matches = function ($row, bool $dates = true) use ($r) {
            foreach (['lote_id', 'cultivo_id', 'ciclo_id'] as $key) {
                if ($r->filled($key) && (int) $row->$key !== $r->integer($key)) {
                    return false;
                }
            }

            return ! $dates || ((! $r->filled('desde') || $row->fecha >= $r->desde) && (! $r->filled('hasta') || $row->fecha <= $r->hasta));
        };
        $ledger = [];
        $add = function ($row, string $kind, float $amount, string $source, array $extra = []) use (&$ledger) {
            $ledger[] = array_merge(['id' => $row->id, 'fecha' => $row->fecha, 'nombre' => $row->nombre ?? $row->tipo_actividad,
                'finca_id' => $row->finca_id ?? $row->lote?->finca_id, 'lote_id' => $row->lote_id, 'cultivo_id' => $row->cultivo_id,
                'ciclo_id' => $row->ciclo_id, 'tipo' => $kind, 'valor' => round($amount, 2), 'fuente' => $source], $extra);
        };
        $establishmentTypes = ['analisis_suelo', 'preparacion', 'compra_material', 'instalacion_riego', 'siembra'];
        $activityTypes = $all->where('tipo', 'labores')->whereNotNull('actividad_id')->keyBy('actividad_id');
        foreach ($all->where('tipo', 'costos') as $cost) {
            $activityType = $activityTypes->get($cost->actividad_id)?->datos['tipo_actividad'] ?? null;
            $rubric = $cost->datos['rubro'] ?? (in_array($activityType, $establishmentTypes, true) ? 'establecimiento' : null);
            $budgetCategory = CycleBudget::category($cost->datos['categoria'] ?? null, $activityType);
            $shares = $all->where('tipo', 'repartos')->where('costo_id', $cost->id)->sortBy('id');
            $allocated = 0;
            $percent = 0;
            foreach ($shares as $share) {
                $next = $percent + (float) $share->datos['porcentaje'];
                // Cumulative rounding keeps allocations plus remainder equal to
                // the original expense, even for a one-cent shared cost.
                $amount = round((float) $cost->total * $next / 100, 2) - round((float) $cost->total * $percent / 100, 2);
                $percent = $next;
                $allocated += $amount;
                $share->fecha = $cost->fecha;
                if ($matches($share)) {
                    $add($share, $cost->datos['naturaleza'], $amount, 'reparto', ['nombre' => $cost->nombre, 'rubro' => $rubric, 'rubro_presupuesto' => $budgetCategory]);
                }
            }
            if ($matches($cost)) {
                $add($cost, $cost->datos['naturaleza'], (float) $cost->total - $allocated, 'costo', ['rubro' => $rubric, 'rubro_presupuesto' => $budgetCategory]);
            }
        }
        $itemized = $all->where('tipo', 'costos')->pluck('actividad_id')->filter()->all();
        $activities = Actividad::with('lote')->whereHas('lote', fn ($q) => $q->withTrashed()->whereIn('finca_id', $this->production->farms($r)->select('id')))
            ->when($r->filled('finca_id'), fn ($q) => $q->whereHas('lote', fn ($l) => $l->withTrashed()->where('finca_id', $r->integer('finca_id'))))->get();
        foreach ($activities as $activity) {
            if (! in_array($activity->id, $itemized) && $matches($activity)) {
                $rubric = in_array($activity->tipo_actividad, $establishmentTypes, true) ? 'establecimiento' : null;
                $add($activity, 'produccion', (float) $activity->costo, 'actividad', ['rubro' => $rubric, 'rubro_presupuesto' => CycleBudget::category(null, $activity->tipo_actividad)]);
            }
        }
        $selected = $all->filter(fn ($row) => $matches($row));
        $monitoring = $selected->where('tipo', 'monitoreos_plantas')
            ->groupBy(fn ($reading) => implode(':', [$reading->lote_id, $reading->ciclo_id, $reading->fecha]))
            ->map(function ($readings) {
                $first = $readings->first();
                $fields = ['altura_cm', 'diametro_mm', 'hojas', 'frutos'];

                return ['lote_id' => $first->lote_id, 'ciclo_id' => $first->ciclo_id, 'fecha' => $first->fecha,
                    'plantas' => $readings->count(), 'variables' => array_combine($fields, array_map(
                        fn ($field) => ['variable' => $field] + ProductionMeasurements::sampleStatistics($readings->pluck('datos.'.$field)->all()),
                        $fields
                    ))];
            })->values();
        foreach ($selected->where('tipo', 'cosechas') as $harvest) {
            foreach (['costo_mano_obra' => 'mano_obra', 'costo_transporte_interno' => 'transporte_interno', 'costo_empaques' => 'empaques'] as $field => $component) {
                $value = (float) ($harvest->datos[$field] ?? 0);
                if ($value > 0) {
                    $add($harvest, 'produccion', $value, 'cosecha', ['rubro' => 'cosecha', 'componente' => $component, 'rubro_presupuesto' => CycleBudget::category($component)]);
                }
            }
        }
        foreach ($selected->where('tipo', 'riegos') as $irrigation) {
            $add($irrigation, 'produccion', (float) $irrigation->total, 'riego', ['rubro' => 'riego', 'rubro_presupuesto' => 'servicios']);
        }
        foreach ($selected->where('tipo', 'ventas') as $sale) {
            $paid = (float) $sale->datos['cobrado'] + $all->where('tipo', 'cobros')->where('venta_id', $sale->id)->sum('total');
            $add($sale, 'venta', (float) $sale->total, 'venta', ['cobrado' => $paid, 'unidad' => $sale->datos['unidad']]);
        }
        $entries = collect($ledger);
        $costs = round($entries->where('tipo', 'produccion')->sum('valor'), 2);
        $establishment = $entries->where('tipo', 'produccion')->where('rubro', 'establecimiento')->whereNotNull('lote_id')->groupBy('lote_id');
        $plots = Lote::withTrashed()->whereIn('id', $establishment->keys())->get()->keyBy('id');
        $work = $selected->where('tipo', 'labores');
        $planned = $work->where('estado', '!=', 'cancelado')->filter(fn ($order) =>
            ($order->datos['origen_ejecucion'] ?? null) !== 'no_planificada'
            && ($order->estado === 'terminado' || $order->fecha <= now('America/Bogota')->toDateString()));
        $onTime = $planned->where('estado', 'terminado')->filter(fn ($order) =>
            ! empty($order->datos['fecha_real']) && $order->datos['fecha_real'] <= $order->fecha)->count();
        $productivity = $work->where('estado', 'terminado')->filter(fn ($order) =>
            ! empty($order->datos['unidad']) && ($order->datos['jornales'] ?? 0) > 0 && isset($order->datos['cantidad']))
            ->groupBy(['datos.tipo_actividad', 'datos.unidad'])->flatMap(fn ($units, $task) => $units->map(function ($orders, $unit) use ($task) {
                $days = $orders->sum('datos.jornales');

                return ['actividad' => $task, 'unidad' => $unit, 'jornales' => $days,
                    'unidades_por_jornal' => round($orders->sum('datos.cantidad') / $days, 4)];
            })->values())->values();
        $investment = round($entries->where('tipo', 'inversion')->sum('valor'), 2);
        $sales = round($entries->where('tipo', 'venta')->sum('valor'), 2);
        // Cash collections use each payment date, independently of sale date.
        $collections = $all->where('tipo', 'ventas')->filter(fn ($row) => $matches($row, false))->filter(fn ($row) => (! $r->filled('desde') || ($row->datos['fecha_cobro'] ?? '') >= $r->desde) && (! $r->filled('hasta') || ($row->datos['fecha_cobro'] ?? '') <= $r->hasta))->sum(fn ($s) => (float) $s->datos['cobrado']);
        $collections += $selected->where('tipo', 'cobros')->sum('total');
        $units = [];
        foreach ($selected->where('tipo', 'cosechas') as $h) {
            $unit = $h->datos['unidad'];
            $units[$unit] = ($units[$unit] ?? 0) + (float) $h->datos['cantidad'] - (float) ($h->datos['perdida'] ?? 0);
        }
        $pending = $all->where('tipo', 'labores')->filter(fn ($row) => $matches($row, false) && in_array($row->estado, ['pendiente', 'en_proceso']))->values();
        $certifications = $all->where('tipo', 'certificaciones')->filter(fn ($row) => $matches($row, false) && $row->datos['vencimiento'] <= now('America/Bogota')->addDays(30)->toDateString())->values();
        $concessions = $all->where('tipo', 'fuentes_agua')->filter(fn ($row) => ! empty($row->datos['vencimiento'])
            && $row->datos['vencimiento'] <= now('America/Bogota')->addDays(30)->toDateString())->values();
        $water = $selected->whereIn('tipo', ['riegos', 'cosechas'])->groupBy(fn ($event) => implode(':', [$event->lote_id, $event->cultivo_id, $event->ciclo_id]))
            ->filter(fn ($group) => $group->contains('tipo', 'riegos'))->map(function ($group) {
                $context = $group->first();
                $volume = $group->where('tipo', 'riegos')->sum('datos.volumen_m3');
                $harvests = $group->where('tipo', 'cosechas');
                $mass = $harvests->map(fn ($h) => ProductionMeasurements::kilograms((float) $h->datos['cantidad'] - (float) ($h->datos['perdida'] ?? 0), $h->datos['unidad']));
                $kg = $mass->containsStrict(null) ? null : $mass->sum();

                return ['lote_id' => $context->lote_id, 'cultivo_id' => $context->cultivo_id, 'ciclo_id' => $context->ciclo_id,
                    'volumen_m3' => round($volume, 4), 'produccion_kg' => $kg, 'riego_l_kg' => ProductionMeasurements::irrigationFootprint((float) $volume, $kg)];
            })->values();
        $budget = $selected->where('tipo', 'labores')->where('estado', '!=', 'cancelado')->sum(fn ($p) => (float) ($p->datos['presupuesto'] ?? 0));
        $cycles = $all->where('tipo', 'ciclos')->filter(fn ($row) => (! $r->filled('ciclo_id') || $row->id === $r->integer('ciclo_id')) && (! $r->filled('cultivo_id') || $row->cultivo_id === $r->integer('cultivo_id')) && (! $r->filled('lote_id') || $row->lote_id === $r->integer('lote_id')))->map(function ($cycle) use ($all) {
            $real = $all->where('tipo', 'cosechas')->where('ciclo_id', $cycle->id)->sum(fn ($h) => (float) $h->datos['cantidad'] - (float) ($h->datos['perdida'] ?? 0));
            $expected = isset($cycle->datos['rendimiento_esperado']) ? (float) $cycle->datos['rendimiento_esperado'] : null;
            $unit = $cycle->datos['unidad'];
            $area = (float) ($cycle->datos['area'] ?? 0);
            $kilograms = match ($unit) {
                'kg' => 1,
                't' => 1000,
                default => null,
            };

            return [
                'id' => $cycle->id, 'nombre' => $cycle->nombre, 'lote_id' => $cycle->lote_id,
                'esperado' => $expected ?? 0, 'real' => round($real, 4), 'unidad' => $unit,
                'esperado_kg' => $kilograms !== null && $expected !== null ? round($expected * $kilograms, 4) : null,
                'real_kg' => $kilograms !== null ? round($real * $kilograms, 4) : null,
                'esperado_kg_ha' => $kilograms !== null && $expected !== null && $area > 0 ? round($expected * $kilograms / $area, 4) : null,
                'real_kg_ha' => $kilograms !== null && $area > 0 ? round($real * $kilograms / $area, 4) : null,
                'desviacion_porcentaje' => ProductionMeasurements::percentageChange($expected, $real),
            ];
        })->values();
        $budgetByCycle = $all->where('tipo', 'presupuestos')->filter(fn ($row) => $matches($row, false))->groupBy('ciclo_id');
        $costByCycle = $entries->where('tipo', 'produccion')->whereNotNull('ciclo_id')->groupBy('ciclo_id');
        $comparison = $cycles->filter(fn ($cycle) => $budgetByCycle->has($cycle['id']) || $costByCycle->has($cycle['id']))
            ->map(function ($cycle) use ($budgetByCycle, $costByCycle) {
                $plannedByCategory = $budgetByCycle->get($cycle['id'], collect())->keyBy('datos.rubro_presupuesto');
                $actualByCategory = $costByCycle->get($cycle['id'], collect())->groupBy('rubro_presupuesto');

                return ['id' => $cycle['id'], 'nombre' => $cycle['nombre'], 'rubros' => array_map(
                    fn ($category) => ['rubro' => $category] + CycleBudget::compare(
                        (float) ($plannedByCategory->get($category)?->total ?? 0),
                        (float) $actualByCategory->get($category, collect())->sum('valor')
                    ),
                    CycleBudget::CATEGORIES
                )];
            })->values();

        return ['moneda' => 'COP', 'costos_produccion' => $costs, 'inversion' => $investment, 'desembolso_total' => round($costs + $investment, 2),
            'ventas' => $sales, 'cobrado' => round($collections, 2),
            'por_cobrar_ventas_periodo' => round($sales - $entries->where('tipo', 'venta')->sum('cobrado'), 2),
            'resultado' => round($sales - $costs, 2), 'margen_porcentaje' => $sales > 0 ? round(($sales - $costs) / $sales * 100, 2) : null,
            'presupuesto' => round($budget, 2), 'desviacion_presupuesto' => round($costs - $budget, 2),
            'presupuesto_por_ciclo' => $comparison,
            'monitoreos_plantas' => $monitoring,
            'proyeccion_mensual' => $r->filled('cultivo_id') || $r->filled('ciclo_id') ? [] : $projection,
            'produccion_por_unidad' => $units, 'costo_por_unidad' => count($units) === 1 && array_sum($units) > 0 ? round($costs / array_sum($units), 2) : null,
            'pendientes' => $pending, 'certificaciones_por_vencer' => $certifications, 'rendimientos' => $cycles,
            'concesiones_por_vencer' => $concessions, 'riego_por_contexto' => $water,
            'establecimiento_por_lote' => $establishment->map(function ($rows, $id) use ($plots) {
                $amount = round($rows->sum('valor'), 2);
                $area = (float) ($plots->get($id)?->hectareas ?? 0);

                return ['lote_id' => $id, 'costo' => $amount, 'costo_ha' => $area > 0 ? round($amount / $area, 2) : null];
            })->values(),
            'cumplimiento_labores' => ['vencidas_o_ejecutadas' => $planned->count(), 'a_tiempo' => $onTime,
                'porcentaje' => $planned->isEmpty() ? null : round(100 * $onTime / $planned->count(), 2), 'productividad' => $productivity],
            'costos_por_rubro' => $entries->where('tipo', 'produccion')->groupBy(fn ($entry) => $entry['rubro'] ?? 'sin_rubro')
                ->map(fn ($group, $name) => ['rubro' => $name, 'costo' => round($group->sum('valor'), 2)])->values(),
            'movimientos' => $ledger, 'por_cultivo' => $entries->groupBy(fn ($e) => $e['cultivo_id'] ?? 'sin_asignar')->map(function ($group, $key) use ($all) {
                return ['cultivo_id' => $key, 'nombre' => $all->firstWhere('id', $key)?->nombre ?? 'Gastos sin asignar a cultivo',
                    'costos' => round($group->where('tipo', 'produccion')->sum('valor'), 2), 'inversion' => round($group->where('tipo', 'inversion')->sum('valor'), 2), 'ventas' => round($group->where('tipo', 'venta')->sum('valor'), 2)];
            })->values(),
            'nota' => 'Resultado = ventas menos costos de producción. Inversión separada, sin depreciación. Cobros por fecha de cada abono. El costo unitario solo se muestra para una unidad de producción.'];
    }
}
