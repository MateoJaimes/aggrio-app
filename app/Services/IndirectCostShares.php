<?php

namespace App\Services;

use App\Models\Lote;
use App\Models\ProductionRecord;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

final class IndirectCostShares
{
    public function percentage(ProductionRecord $cost, array $target): float
    {
        $basis = match ($target['criterio']) {
            'area' => ! empty($target['ciclo_id'])
                ? $this->events($cost, 'ciclos')->filter(fn ($cycle) => $cycle->estado === 'activo')->mapWithKeys(fn ($cycle) => [$cycle->id => (float) $cycle->datos['area']])
                : Lote::where('finca_id', $cost->finca_id)->when($cost->lote_id, fn ($q) => $q->whereKey($cost->lote_id))->pluck('hectareas', 'id'),
            'produccion' => $this->group($this->events($cost, 'cosechas'), $target, function ($harvest) {
                $mass = ProductionMeasurements::kilograms((float) $harvest->datos['cantidad'] - (float) ($harvest->datos['perdida'] ?? 0), $harvest->datos['unidad']);
                if ($mass === null) {
                    throw ValidationException::withMessages(['criterio' => 'Para repartir por producción, todas las cosechas del periodo deben poder convertirse a kilogramos.']);
                }

                return $mass;
            }),
            'jornales' => $this->group($this->events($cost, 'labores')->where('estado', 'terminado'), $target, fn ($order) => (float) ($order->datos['jornales'] ?? 0)),
        };
        $id = $target['ciclo_id'] ?? $target['lote_id'];
        $total = $basis->sum();
        if ($total <= 0 || (float) $basis->get($id, 0) <= 0) {
            throw ValidationException::withMessages(['criterio' => 'El destino no tiene datos comparables para ese criterio.']);
        }

        return round(100 * (float) $basis->get($id) / $total, 4);
    }

    private function events(ProductionRecord $cost, string $type): Collection
    {
        return ProductionRecord::where('tipo', $type)->where('finca_id', $cost->finca_id)
            ->when($cost->lote_id, fn ($query) => $query->where('lote_id', $cost->lote_id))
            ->where('fecha', '<=', $cost->fecha)->get();
    }

    private function group(Collection $events, array $target, callable $measure): Collection
    {
        $key = empty($target['ciclo_id']) ? 'lote_id' : 'ciclo_id';

        return $events->filter(fn ($event) => $event->$key !== null)
            ->groupBy($key)->map(fn ($records) => $records->sum($measure));
    }
}
