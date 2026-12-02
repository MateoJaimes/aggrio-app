export function productiveAreaLimit(
  farm?: { parametros?: { area_productiva?: number | string | null } | null },
): number | null {
  const value = farm?.parametros?.area_productiva;
  if (value === null || value === undefined || value === '') return null;
  const area = Number(value);
  return Number.isFinite(area) ? area : null;
}

export function plotAreaError(value: number | null, limit: number | null, available: number | null = null): string | null {
  if (value === null) return null;
  const format = (area: number) => new Intl.NumberFormat('es-CO', { maximumFractionDigits: 4 }).format(area);
  if (limit !== null && Number(value) > limit) return `El lote no puede superar el área productiva de la finca (${format(limit)} ha).`;
  if (available !== null && Number(value) > available) return `Solo quedan ${format(Math.max(0, available))} ha disponibles para este lote.`;
  return null;
}

export function minimumFarmArea(farm?: { hectareas_totales?: number | null; hectareas_disponibles?: number; parametros?: Record<string, any> | null }): number {
  const areas = ['area_productiva', 'area_conservacion', 'area_infraestructura', 'area_sin_uso'];
  const breakdown = areas.reduce((sum, key) => sum + Number(farm?.parametros?.[key] || 0), 0);
  const allocated = farm?.hectareas_disponibles == null ? 0 : Number(farm.hectareas_totales || 0) - farm.hectareas_disponibles;
  return Math.max(0.01, Math.ceil(Math.max(breakdown, allocated) * 100 - 0.000001) / 100);
}
