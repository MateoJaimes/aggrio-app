<?php

namespace App\Services;

final class ProductionMeasurements
{
    private const MASS_TO_KG = ['g' => 0.001, 'kg' => 1, '@' => 12.5, 't' => 1000];

    public static function kilograms(float $value, string $unit): ?float
    {
        return isset(self::MASS_TO_KG[$unit]) ? $value * self::MASS_TO_KG[$unit] : null;
    }

    public static function irrigationDepth(float $cubicMeters, float $hectares): float
    {
        return round($cubicMeters / ($hectares * 10), 4);
    }

    public static function harvestLoss(float $potential, float $loss): float
    {
        return round(100 * $loss / $potential, 2);
    }

    public static function irrigationFootprint(float $cubicMeters, ?float $harvestKg): ?float
    {
        return $harvestKg > 0 ? round(1000 * $cubicMeters / $harvestKg, 4) : null;
    }

    public static function percentageChange(?float $expected, float $actual): ?float
    {
        return $expected > 0 ? round(100 * ($actual - $expected) / $expected, 2) : null;
    }

    public static function weightDifference(float $shipped, float $received): array
    {
        $difference = round($received - $shipped, 4);
        $percent = 100 * $difference / $shipped;

        return ['diferencia_kg' => $difference, 'diferencia_porcentaje' => round($percent, 4), 'alerta_peso' => abs($percent) > 2.00000001];
    }

    public static function sampleStatistics(array $measurements): array
    {
        $count = count($measurements);
        $average = array_sum($measurements) / $count;
        $variance = array_sum(array_map(fn ($value) => ($value - $average) ** 2, $measurements));
        $deviation = $count > 1 ? sqrt($variance / ($count - 1)) : null;

        return ['media' => round($average, 4), 'desviacion' => $deviation === null ? null : round($deviation, 4),
            'cv' => $deviation !== null && $average > 0 ? round(100 * $deviation / $average, 4) : null];
    }
}
