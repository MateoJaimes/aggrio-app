<?php

namespace App\Services;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Illuminate\Validation\ValidationException;

class TelemetryRules
{
    private const MEASUREMENTS = [
        'temperatura' => ['°C', -100, 100],
        'temperatura_maxima' => ['°C', -100, 100],
        'temperatura_minima' => ['°C', -100, 100],
        'temperatura_suelo' => ['°C', -100, 100],
        'humedad_suelo' => ['%', 0, 100],
        'humedad_ambiente' => ['%', 0, 100],
        'radiacion_solar' => ['W/m2', 0, 2500],
        'precipitacion' => ['mm', 0, 999999.99],
        'velocidad_viento' => ['m/s', 0, 999999.99],
        'direccion_viento' => ['°', 0, 360],
        'ph_agua' => ['pH', 0, 14],
        'conductividad_agua' => ['mS/cm', 0, 999999.99],
    ];

    public static function typeRule(): In
    {
        return Rule::in(array_keys(self::MEASUREMENTS));
    }

    public static function validate(array $data): void
    {
        [$unit, $min, $max] = self::MEASUREMENTS[$data['tipo_medicion']]
            ?? throw ValidationException::withMessages(['tipo_medicion' => 'Variable no admitida.']);
        if (! is_finite((float) $data['valor']) || $data['valor'] < $min || $data['valor'] > $max) {
            throw ValidationException::withMessages(['valor' => "Valor fuera del rango técnico {$min}–{$max}."]);
        }
        if ($data['unidad'] !== $unit) {
            throw ValidationException::withMessages(['unidad' => "Utiliza la unidad {$unit}."]);
        }
    }
}
