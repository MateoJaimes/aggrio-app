<?php

namespace App\Models;

use App\Models\Concerns\PreservesHistory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Actividad extends Model
{
    use PreservesHistory, SoftDeletes {
        PreservesHistory::save as private saveWithHistory;
        PreservesHistory::delete as private deleteWithHistory;
    }

    public function save(array $options = [])
    {
        return DB::transaction(function () use ($options) {
            $this->assertCycleOpen();

            return $this->saveWithHistory($options);
        }, 3);
    }

    public function delete()
    {
        return DB::transaction(function () {
            $this->assertCycleOpen();

            return $this->deleteWithHistory();
        }, 3);
    }

    private function assertCycleOpen(): void
    {
        foreach (array_unique(array_filter([$this->ciclo_id, $this->getRawOriginal('ciclo_id')])) as $id) {
            $cycle = ProductionRecord::whereKey($id)->where('tipo', 'ciclos')->lockForUpdate()->first();
            if ($cycle?->estado === 'cerrado') {
                throw ValidationException::withMessages(['ciclo_id' => 'Reabre el ciclo antes de cambiar la actividad.']);
            }
        }
    }

    protected static function booted(): void
    {
        static::creating(function (self $activity) {
            $activity->origen ??= 'no_planificada';
        });

        static::saving(function ($activity) {
            if (! $activity->exists) {
                return;
            }
            $items = ProductionRecord::where('tipo', 'costos')->where('actividad_id', $activity->id);
            if ((clone $items)->exists()) {
                $total = (float) $items->sum('total');
                if ($total > 99999999.99) {
                    throw ValidationException::withMessages(['actividad_id' => 'El desglose supera el límite monetario de una actividad. Divide las actividades.']);
                }
                $activity->costo = $total;
            }
        });
    }

    // Opcional pero recomendado: especificar la tabla explícitamente en español
    protected $table = 'actividades';

    protected $fillable = [
        'lote_id',
        'tipo_actividad',
        'fecha',
        'costo',
        'observaciones',
    ];

    // Relación Inversa: Una actividad se realiza en un lote
    public function lote()
    {
        return $this->belongsTo(Lote::class)->withTrashed();
    }

    // ¡La Magia del Data Lake! Esta actividad puede tener muchas fotos (ej: foto de la plaga)
    public function archivos()
    {
        return $this->morphMany(ArchivoMultimedia::class, 'fileable');
    }
}
