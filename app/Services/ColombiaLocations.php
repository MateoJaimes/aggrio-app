<?php

namespace App\Services;

use Illuminate\Validation\Rule;

/** Shared, local DANE DIVIPOLA snapshot. No external requests at runtime. */
class ColombiaLocations
{
    private static ?array $catalog = null;

    public static function catalog(): array
    {
        return self::$catalog ??= json_decode(file_get_contents(resource_path('data/colombia.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    public static function departments(): array
    {
        return array_column(self::catalog()['departments'], 'name');
    }

    public static function municipalitiesByDepartment(): array
    {
        $result = [];
        foreach (self::catalog()['departments'] as $department) {
            $result[$department['name']] = array_column($department['municipalities'], 'name');
        }

        return $result;
    }

    public static function rules(mixed $department, string $departmentKey = 'department', string $municipalityKey = 'city'): array
    {
        return [
            $departmentKey => ['nullable', 'string', Rule::in(self::departments())],
            $municipalityKey => ['nullable', 'string', function (string $attribute, mixed $value, \Closure $fail) use ($department) {
                $municipalities = is_string($department) ? (self::municipalitiesByDepartment()[$department] ?? []) : [];
                if (! in_array($value, $municipalities, true)) {
                    $fail('Selecciona un municipio que pertenezca al departamento elegido.');
                }
            }],
        ];
    }
}
