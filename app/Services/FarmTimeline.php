<?php

namespace App\Services;

use App\Models\Actividad;
use App\Models\Finca;
use App\Models\Lote;
use App\Models\ProductionRecord;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class FarmTimeline
{
    public function events(int $farmId, array $filters): LengthAwarePaginator
    {
        $records = DB::table('production_records')->where('finca_id', $farmId)
            ->whereNotIn('tipo', ['catalogos', 'variedades', 'material_vegetal', 'plantillas_siembra'])
            ->selectRaw("id, lote_id, tipo AS modulo, nombre AS titulo, 'registro' AS recurso, COALESCE(CASE WHEN tipo = 'labores' AND estado = 'terminado' THEN datos->>'fecha_real' END, CAST(fecha AS text), SUBSTR(CAST(created_at AS text), 1, 10)) AS fecha, deleted_at");

        // Executed plans already appear as production records.
        $activities = DB::table('actividades as a')->join('lotes as l', 'l.id', '=', 'a.lote_id')
            ->where('l.finca_id', $farmId)
            ->whereNotExists(fn ($query) => $query->from('production_records as p')
                ->where('p.tipo', 'labores')->whereColumn('p.actividad_id', 'a.id'))
            ->selectRaw("a.id, a.lote_id, 'labores' AS modulo, a.tipo_actividad AS titulo, 'actividad' AS recurso, CAST(a.fecha AS text) AS fecha, a.deleted_at");

        $readings = DB::table('lecturas_iot as r')->join('lotes as l', 'l.id', '=', 'r.lote_id')
            ->where('l.finca_id', $farmId)
            ->selectRaw("r.id, r.lote_id, 'mediciones' AS modulo, r.tipo_medicion AS titulo, 'lectura' AS recurso, SUBSTR(CAST(r.fecha_medicion AS text), 1, 10) AS fecha, r.deleted_at");

        $evidence = DB::table('archivos_multimedia as a')
            ->leftJoin('fincas as f', fn ($join) => $join->on('f.id', '=', 'a.fileable_id')->where('a.fileable_type', (new Finca)->getMorphClass()))
            ->leftJoin('lotes as l', fn ($join) => $join->on('l.id', '=', 'a.fileable_id')->where('a.fileable_type', (new Lote)->getMorphClass()))
            ->leftJoin('actividades as act', fn ($join) => $join->on('act.id', '=', 'a.fileable_id')->where('a.fileable_type', (new Actividad)->getMorphClass()))
            ->leftJoin('lotes as al', 'al.id', '=', 'act.lote_id')
            ->leftJoin('production_records as p', fn ($join) => $join->on('p.id', '=', 'a.fileable_id')->where('a.fileable_type', (new ProductionRecord)->getMorphClass()))
            ->whereRaw('COALESCE(f.id, l.finca_id, al.finca_id, p.finca_id) = ?', [$farmId])
            ->selectRaw("a.id, COALESCE(l.id, al.id, p.lote_id) AS lote_id, 'evidencias' AS modulo, a.tipo_archivo AS titulo, 'evidencia' AS recurso, SUBSTR(CAST(COALESCE(a.captured_at, a.created_at) AS text), 1, 10) AS fecha, a.deleted_at");

        return DB::query()->fromSub($records->unionAll($activities)->unionAll($readings)->unionAll($evidence), 'eventos')
            ->when(isset($filters['lote_id']), fn ($query) => $query->where('lote_id', (int) $filters['lote_id']))
            ->when(isset($filters['modulo']), fn ($query) => $query->where('modulo', $filters['modulo']))
            ->when(isset($filters['desde']), fn ($query) => $query->where('fecha', '>=', $filters['desde']))
            ->when(isset($filters['hasta']), fn ($query) => $query->where('fecha', '<=', $filters['hasta']))
            ->orderByDesc('fecha')->orderBy('recurso')->orderByDesc('id')
            ->paginate(20);
    }
}
