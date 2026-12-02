<?php

namespace App\Services;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Illuminate\Validation\ValidationException;

class TelemetryRules
{
    private static function measurements(): array
    {
        static $limits;

        return $limits ??= json_decode(file_get_contents(resource_path('data/measurement-limits.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    public static function typeRule(): In
    {
        return Rule::in(array_keys(self::measurements()));
    }

    public static function validate(array $data): void
    {
        [$unit, $min, $max] = self::measurements()[$data['tipo_medicion']]
            ?? throw ValidationException::withMessages(['tipo_medicion' => 'Variable no admitida.']);
        if (! is_finite((float) $data['valor']) || $data['valor'] < $min || $data['valor'] > $max) {
            throw ValidationException::withMessages(['valor' => "Valor fuera del rango técnico {$min}–{$max}."]);
        }
        if ($data['unidad'] !== $unit) {
            throw ValidationException::withMessages(['unidad' => "Utiliza la unidad {$unit}."]);
        }
    }
}
