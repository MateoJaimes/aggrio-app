<?php

namespace App\Services;

final class CycleBudget
{
    public const CATEGORIES = ['insumos', 'mano_obra', 'maquinaria', 'servicios', 'otros'];

    public static function category(?string $cost, ?string $activity = null): string
    {
        return match (true) {
            in_array($cost, ['semillas_plantulas', 'fertilizantes', 'control_sanitario', 'empaques'], true) => 'insumos',
            $cost === 'mano_obra' || $activity === 'contratacion' => 'mano_obra',
            in_array($cost, ['maquinaria', 'combustible', 'equipos'], true) || $activity === 'maquinaria' => 'maquinaria',
            in_array($cost, ['agua', 'energia', 'transporte', 'transporte_interno'], true) || in_array($activity, ['analisis_suelo', 'riego', 'transporte'], true) => 'servicios',
            default => 'otros',
        };
    }

    public static function compare(float $planned, float $actual): array
    {
        $delta = round($actual - $planned, 2);

        return [
            'presupuesto' => round($planned, 2), 'real' => round($actual, 2), 'desviacion' => $delta,
            'desviacion_porcentaje' => $planned > 0 ? round(100 * $delta / $planned, 2) : null,
        ];
    }
}
