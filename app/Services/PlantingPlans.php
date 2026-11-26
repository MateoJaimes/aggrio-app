<?php

namespace App\Services;

use App\Models\Lote;
use App\Models\ProductionRecord;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

final class PlantingPlans
{
    public function schedule(ProductionRecord $plan): void
    {
        if ($plan->estado === 'borrador') {
            return;
        }
        $orders = ProductionRecord::where('tipo', 'labores')->where('finca_id', $plan->finca_id)
            ->where('datos->plan_siembra_id', $plan->id)->lockForUpdate()->get();
        $planting = Carbon::parse($plan->fecha, 'America/Bogota');
        if ($orders->isNotEmpty() || $plan->estado === 'cancelado') {
            foreach ($orders->where('estado', 'pendiente') as $order) {
                if ($plan->estado === 'cancelado') {
                    $order->estado = 'cancelado';
                } else {
                    $order->fecha = $planting->copy()->addDays((int) $order->datos['dias_desde_siembra'])->toDateString();
                }
                if ($order->isDirty()) {
                    $order->version++;
                    $order->save();
                }
            }

            return;
        }
        $templates = ProductionRecord::where('tipo', 'plantillas_siembra')->where('finca_id', $plan->finca_id)
            ->where('datos->variedad_id', $plan->datos['variedad_id'])->orderBy('id')->get();
        if ($templates->isEmpty()) {
            throw ValidationException::withMessages(['variedad_id' => 'Crea una plantilla de labores para la variedad antes de aprobar el plan.']);
        }
        foreach ($templates as $template) {
            ProductionRecord::create([
                'tipo' => 'labores', 'finca_id' => $plan->finca_id, 'lote_id' => $plan->lote_id,
                'nombre' => $template->nombre, 'fecha' => $planting->copy()->addDays((int) $template->datos['dias_desde_siembra'])->toDateString(),
                'estado' => 'pendiente', 'dispositivo' => $plan->dispositivo,
                'datos' => $template->datos + ['plan_siembra_id' => $plan->id, 'plantilla_siembra_id' => $template->id],
            ]);
        }
    }

    public function profile(array $data, int $farmId, ?int $id): void
    {
        foreach (['altitud', 'temperatura', 'lluvia', 'ph'] as $range) {
            if ($data[$range.'_min'] > $data[$range.'_max']) {
                throw ValidationException::withMessages([$range.'_max' => 'El máximo debe ser mayor o igual al mínimo.']);
            }
        }
        if ($data['ph_max'] > 14 || $data['dias_ciclo'] < 1 || $data['dias_ciclo'] > 3650 || $data['rendimiento_kg_ha'] <= 0) {
            throw ValidationException::withMessages(['dias_ciclo' => 'Revisa el pH, la duración y el rendimiento de referencia.']);
        }
        if (ProductionRecord::where('tipo', 'variedades')->where('finca_id', $farmId)->where('nombre', $data['nombre'])
            ->where('datos->especie', $data['especie'])->where('id', '!=', $id ?? 0)->exists()) {
            throw ValidationException::withMessages(['nombre' => 'La especie ya tiene una variedad con ese nombre.']);
        }
    }

    public function calculate(array $data, ProductionRecord $variety, Lote $plot, ?int $id): array
    {
        if ($data['area'] <= 0 || $data['area'] > (float) $plot->hectareas || $data['distancia_surcos'] <= 0 || $data['distancia_plantas'] <= 0) {
            throw ValidationException::withMessages(['area' => 'Indica un área válida dentro del lote y distancias positivas.']);
        }
        $spacing = $data['distancia_surcos'] * $data['distancia_plantas'];
        if ($data['arreglo'] === 'tresbolillo') {
            $spacing *= sqrt(3) / 2;
        }
        $perHectare = 10000 / $spacing;
        $dates = Carbon::parse($data['fecha'], 'America/Bogota');
        $end = $dates->copy()->addDays((int) $variety->datos['dias_ciclo'])->toDateString();
        if ($data['estado'] === 'aprobado' && $data['modalidad_plan'] !== 'asocio') {
            $spans = [];
            $start = $dates->toDateString();
            $plans = ProductionRecord::where('tipo', 'planes_siembra')->where('lote_id', $plot->id)->where('id', '!=', $id ?? 0)
                ->where('estado', 'aprobado')->where('fecha', '<=', $end)->get();
            foreach ($plans as $plan) {
                $plannedEnd = $plan->datos['fecha_cosecha_proyectada'];
                if ($plan->datos['modalidad_plan'] === 'asocio' || $plannedEnd < $start) {
                    continue;
                }
                $from = max($start, $plan->fecha);
                $to = Carbon::parse(min($end, $plannedEnd))->addDay()->toDateString();
                $spans[$from] = ($spans[$from] ?? 0) + (float) $plan->datos['area'];
                $spans[$to] = ($spans[$to] ?? 0) - (float) $plan->datos['area'];
            }
            ksort($spans);
            $area = (float) $data['area'];
            foreach ($spans as $delta) {
                $area += $delta;
                if (round($area, 4) > (float) $plot->hectareas) {
                    throw ValidationException::withMessages(['area' => 'Los planes simultáneos superan la superficie del lote.']);
                }
            }
        }
        $historical = ProductionRecord::where('tipo', 'cosechas')->where('lote_id', $plot->id)
            ->where('datos->variedad', $variety->nombre)->where('fecha', '<', $dates->toDateString())
            ->whereNotNull('ciclo_id')->get()->groupBy('ciclo_id');
        $cycleAreas = ProductionRecord::where('tipo', 'ciclos')->where('estado', 'cerrado')
            ->whereKey($historical->keys()->all())->get()->keyBy('id');
        $yields = [];
        foreach ($historical as $cycleId => $harvests) {
            $area = (float) ($cycleAreas->get($cycleId)?->datos['area'] ?? 0);
            $masses = $harvests->map(fn ($event) => ProductionMeasurements::kilograms(
                (float) $event->datos['cantidad'] - (float) ($event->datos['perdida'] ?? 0),
                $event->datos['unidad']
            ));
            if ($area > 0 && ! $masses->containsStrict(null)) {
                $yields[] = $masses->sum() / $area;
            }
        }
        $rate = $yields ? array_sum($yields) / count($yields) : (float) $variety->datos['rendimiento_kg_ha'];

        return ['densidad_prevista' => round($perHectare, 2), 'plantas_previstas' => (int) floor($perHectare * $data['area']),
            'fecha_cosecha_proyectada' => $end, 'produccion_proyectada_kg' => round($rate * $data['area'], 2),
            'fuente_rendimiento' => $yields ? 'historial_lote' : 'catalogo_variedad'];
    }
}
