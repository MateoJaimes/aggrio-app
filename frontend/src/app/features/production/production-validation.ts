export interface ValidationField {
  key: string;
  type: string;
  constraints?: { min?: number; max?: number; step?: number | string };
}
export interface ValidationRow {
  id: number;
  finca_id?: number;
  lote_id?: number;
  cultivo_id?: number;
  ciclo_id?: number;
  cosecha_id?: number;
  venta_id?: number;
  costo_id?: number;
  tipo?: string;
  fecha?: string;
  estado?: string;
  total?: number | string;
  hectareas?: number | string;
  hectareas_totales?: number | string;
  datos?: Record<string, any>;
}
export interface ValidationContext {
  section: string;
  parameterType: string;
  model: Record<string, any>;
  fields: ValidationField[];
  farm?: ValidationRow;
  plot?: ValidationRow;
  records: ValidationRow[];
  plots: ValidationRow[];
  editing?: ValidationRow | null;
  today: string;
  quickTotal: number | null;
  detailedCosts: boolean;
  paymentMode: string;
}

export function fieldLimits(field: ValidationField) {
  const defaults: Record<string, { min?: number; max?: number; step?: number | string }> = {
    number: { min: 0, max: 999999999, step: 0.0001 },
    integer: { min: 0, max: 999999999, step: 1 },
    money: { min: 0, max: 999999999, step: 0.01 },
    temperature: { min: -50, max: 65, step: 'any' },
    latitude: { min: -90, max: 90, step: 'any' },
    longitude: { min: -180, max: 180, step: 'any' },
  };
  return field.constraints ?? defaults[field.type] ?? {};
}

/** Business limits use the same context and precision as the server. The server remains authoritative. */
export function productionValidation(c: ValidationContext): Record<string, string> {
  const errors: Record<string, string> = {};
  const m = c.model, section = c.section;
  const has = (key: string) => m[key] !== null && m[key] !== undefined && m[key] !== '';
  const n = (key: string) => Number(m[key] || 0);
  const format = (value: number) => new Intl.NumberFormat('es-CO', { maximumFractionDigits: 4 }).format(value);
  const error = (key: string, message: string) => { errors[key] ??= message; };
  const max = (key: string, limit: number, message?: string) => {
    if (has(key) && Math.round(n(key) * 10000) > Math.round(limit * 10000)) error(key, message ?? `El máximo permitido es ${format(Math.max(0, limit))}.`);
  };
  const positive = (key: string) => { if (has(key) && n(key) <= 0) error(key, 'El valor debe ser mayor que cero.'); };
  const dateRange = (key: string, minimum?: string, maximum?: string) => {
    if (!has(key)) return;
    if (minimum && m[key] < minimum) error(key, `La fecha no puede ser anterior a ${minimum}.`);
    if (maximum && m[key] > maximum) error(key, `La fecha no puede ser posterior a ${maximum}.`);
  };
  const find = (key: string) => c.records.find((r) => r.id === Number(m[key]));
  const others = (type: string) => c.records.filter((r) => r.tipo === type && r.id !== c.editing?.id && !(r as any).deleted_at);
  const crop = find('cultivo_id'), cycle = find('ciclo_id'), harvest = find('cosecha_id');

  for (const field of c.fields) {
    if (!has(field.key)) continue;
    const limits = fieldLimits(field), value = Number(m[field.key]);
    if (limits.min !== undefined && value < limits.min) error(field.key, `El mínimo permitido es ${format(limits.min)}.`);
    if (limits.max !== undefined) max(field.key, limits.max);
    if (field.type === 'integer' && !Number.isInteger(value)) error(field.key, 'Ingresa un número entero.');
    if (['money', 'number'].includes(field.type)) {
      const decimals = field.type === 'money' ? 2 : 4;
      const [mantissa, exponent = '0'] = String(value).toLowerCase().split('e');
      if (Math.max(0, (mantissa.split('.')[1]?.length ?? 0) - Number(exponent)) > decimals) error(field.key, `Usa máximo ${decimals} decimales.`);
    }
  }

  if (section === 'parametros') {
    if (c.parameterType === 'finca' && c.farm?.hectareas_totales != null) {
      const keys = ['area_productiva', 'area_conservacion', 'area_infraestructura', 'area_sin_uso'];
      const total = Number(c.farm.hectareas_totales), sum = keys.reduce((sum, key) => sum + n(key), 0);
      if (Math.round(sum * 10000) > Math.round(total * 10000)) {
        for (const key of keys) error(key, `Las áreas suman ${format(sum)} ha y no pueden superar las ${format(total)} ha de la finca.`);
      }
      const allocated = c.plots.filter((p) => p.finca_id === c.farm!.id).reduce((sum, p) => sum + Number(p.hectareas || 0), 0);
      const reserved = n('area_conservacion') + n('area_infraestructura') + n('area_sin_uso');
      if (Math.round((allocated + reserved) * 10000) > Math.round(total * 10000)) {
        for (const key of keys.slice(1)) error(key, `Los lotes ocupan ${format(allocated)} ha. Quedan ${format(Math.max(0, total - allocated))} ha para conservación, infraestructura y área sin uso.`);
      }
      if (has('pendiente_min') !== has('pendiente_max')) error(has('pendiente_min') ? 'pendiente_max' : 'pendiente_min', 'Indica ambos extremos del rango de pendiente.');
      dateRange('fecha_autorizacion', undefined, c.today);
      if (m['autoriza_datos'] && !has('fecha_autorizacion')) error('fecha_autorizacion', 'Indica la fecha de autorización.');
    } else if (c.parameterType === 'lote') {
      max('pendiente', 100);
      if (c.plot?.hectareas != null) max('area_cubierta', Number(c.plot.hectareas) * 10000, 'El área cubierta no puede superar la superficie del lote en m².');
      if (has('ano_construccion')) {
        if (n('ano_construccion') < 1900) error('ano_construccion', 'El año mínimo permitido es 1900.');
        max('ano_construccion', Number(c.today.slice(0, 4)));
      }
    }
    if (has('pendiente_min') && has('pendiente_max') && n('pendiente_min') > n('pendiente_max')) error('pendiente_max', 'La pendiente máxima debe ser igual o mayor que la mínima.');
    return errors;
  }

  if (['cultivos', 'ciclos', 'planes_siembra'].includes(section)) {
    positive('area');
    if (c.plot?.hectareas != null) max('area', Number(c.plot.hectareas), 'El área no puede superar la superficie del lote.');
    if (section === 'ciclos' && crop?.datos?.['area'] != null) max('area', Number(crop.datos['area']), 'El ciclo no puede superar el área del cultivo.');
    if (section === 'cultivos' && c.editing) {
      const largestCycle = Math.max(0, ...c.records.filter((r) => r.tipo === 'ciclos' && r.cultivo_id === c.editing!.id).map((r) => Number(r.datos?.['area'] || 0)));
      if (has('area') && n('area') < largestCycle) error('area', `El cultivo debe cubrir sus ciclos: mínimo ${format(largestCycle)} ha.`);
    }
    if (section !== 'planes_siembra') dateRange('fecha', section === 'ciclos' ? crop?.fecha : undefined, c.today);
    dateRange('fecha_cosecha_estimada', m['fecha']);
  }
  if (section === 'planes_siembra') {
    positive('distancia_surcos'); positive('distancia_plantas');
  }
  if (section === 'material_vegetal') positive('cantidad_material');
  if (section === 'plantillas_siembra') max('dias_desde_siembra', 3650);
  if (section === 'variedades') {
    for (const range of ['altitud', 'temperatura', 'lluvia', 'ph']) {
      if (has(range + '_min') && has(range + '_max') && n(range + '_min') > n(range + '_max')) error(range + '_max', 'El máximo debe ser igual o mayor que el mínimo.');
    }
    max('ph_max', 14); positive('dias_ciclo'); max('dias_ciclo', 3650); positive('rendimiento_kg_ha');
  }
  if (section === 'analisis' && (!c.editing || n('ph') !== Number(c.editing.datos?.['ph']))) {
    if (has('ph') && n('ph') < 3) error('ph', 'El pH del suelo debe estar entre 3 y 10.');
    max('ph', 10, 'El pH del suelo debe estar entre 3 y 10.');
  }
  if (section.startsWith('sanidad_')) {
    positive('muestra_total'); max('severidad', 100);
    if (has('muestra_total')) max('muestra_afectada', n('muestra_total'), 'Las unidades afectadas no pueden superar las revisadas.');
    if (crop?.datos?.['area'] != null) max('area_tratada', Number(crop.datos['area']), 'La superficie tratada no puede superar el área del cultivo.');
    if (section === 'sanidad_tratamientos' && m['estado'] === 'aplicado' && ['quimico', 'biologico'].includes(m['metodo'])) {
      positive('dosis'); positive('cantidad_aplicada');
    }
    const parent = find('tratamiento_id') ?? find('caso_id') ?? crop;
    dateRange('fecha', parent?.fecha, section === 'sanidad_tratamientos' && m['estado'] === 'planificado' ? undefined : c.today);
    dateRange('fecha_revision', m['fecha']);
  }
  if (['costos', 'ventas'].includes(section)) {
    if (section === 'costos' && !c.detailedCosts) {
      if (c.quickTotal !== null && (c.quickTotal < 0 || c.quickTotal > 999999999)) error('quick-total', 'El gasto debe estar entre 0 y 999.999.999 COP.');
      if (c.quickTotal !== null && Math.abs(c.quickTotal * 100 - Math.round(c.quickTotal * 100)) > 0.00001) error('quick-total', 'Usa máximo 2 decimales.');
    } else {
      positive('cantidad');
      if (Math.round(n('cantidad') * n('precio_unitario') * 100) / 100 > 9999999999999) {
        error('cantidad', 'El total supera el máximo permitido de 9.999.999.999.999 COP.');
        error('precio_unitario', 'El total supera el máximo permitido de 9.999.999.999.999 COP.');
      }
    }
  }
  if (section === 'ventas' && harvest) {
    const sold = others('ventas').filter((r) => r.cosecha_id === harvest.id).reduce((sum, r) => sum + Number(r.datos?.['cantidad'] || 0), 0);
    const available = Number(harvest.datos?.['cantidad'] || 0) - Number(harvest.datos?.['perdida'] || 0) - sold;
    max('cantidad', available, `Solo hay ${format(Math.max(0, available))} ${harvest.datos?.['unidad'] || ''} disponibles de esta cosecha.`);
    const total = Math.round(n('cantidad') * n('precio_unitario') * 100) / 100;
    const deposits = c.editing ? others('cobros').filter((r) => r.venta_id === c.editing!.id).reduce((sum, r) => sum + Number(r.total || 0), 0) : 0;
    if (c.paymentMode === 'parcial') max('cobrado', total - deposits, `El cobro inicial más los abonos no puede superar ${format(total)} COP de la venta.`);
    else if (c.paymentMode === 'completo' && deposits > 0) error('payment-mode', 'Esta venta ya tiene abonos. Selecciona el cobro parcial y conserva su historial.');
    dateRange('fecha_cobro', m['fecha'], c.today);
  }
  if (section === 'cobros') {
    positive('importe');
    const sale = find('venta_id');
    if (sale) {
      const paid = others('cobros').filter((r) => r.venta_id === sale.id).reduce((sum, r) => sum + Number(r.total || 0), 0);
      const balance = Number(sale.total || 0) - Number(sale.datos?.['cobrado'] || 0) - paid;
      max('importe', balance, `El abono no puede superar el saldo pendiente: ${format(Math.max(0, balance))} COP.`);
      dateRange('fecha', sale.fecha, c.today);
    }
  }
  if (section === 'cosechas') {
    positive('cantidad');
    if (has('cantidad')) max('perdida', n('cantidad'), 'La pérdida no puede superar la cantidad cosechada.');
    if (has('peso_bruto') && has('tara') && n('tara') >= n('peso_bruto')) error('tara', 'La tara debe ser inferior al peso bruto.');
    if (c.editing) {
      const sold = others('ventas').filter((r) => r.cosecha_id === c.editing!.id).reduce((sum, r) => sum + Number(r.datos?.['cantidad'] || 0), 0);
      const loaded = Math.max(0, ...others('transportes').filter((r) => r.cosecha_id === c.editing!.id).map((r) => Number(r.datos?.['cantidad'] || 0)));
      if (has('cantidad') && n('cantidad') - n('perdida') < Math.max(sold, loaded)) {
        error('cantidad', 'La cosecha neta debe cubrir lo ya vendido o transportado.');
        error('perdida', 'Las pérdidas no pueden reducir el producto ya vendido o transportado.');
      }
    }
    dateRange('fecha', cycle?.fecha ?? crop?.fecha, c.today);
  }
  if (section === 'transportes' && harvest) {
    positive('cantidad');
    max('cantidad', Number(harvest.datos?.['cantidad'] || 0) - Number(harvest.datos?.['perdida'] || 0), 'La carga no puede superar el producto disponible de la cosecha.');
    dateRange('fecha_entrega', m['fecha']);
  }
  if (['transportes', 'ventas', 'recepciones'].includes(section)) dateRange('fecha', harvest?.fecha);
  if (section === 'recepciones') {
    positive('peso_despachado_kg');
    if (harvest && harvest.fecha === m['fecha'] && has('hora') && harvest.datos?.['hora'] && m['hora'] < harvest.datos['hora']) error('hora', 'La recepción no puede preceder a la hora de cosecha.');
  }
  if (section === 'riegos') {
    for (const key of ['area_regada_ha', 'duracion_minutos', 'volumen_m3']) positive(key);
    if (c.plot?.hectareas != null) max('area_regada_ha', Number(c.plot.hectareas), 'El área regada no puede superar la superficie del lote.');
  }
  if (section === 'fenologia') max('porcentaje_etapa', 100);
  if (['fenologia', 'monitoreos_plantas'].includes(section)) dateRange('fecha', cycle?.fecha, c.today);
  if (section === 'certificaciones') dateRange('vencimiento', m['fecha']);
  if (section === 'repartos') {
    positive('porcentaje');
    const allocated = others('repartos').filter((r) => r.costo_id === Number(m['costo_id'])).reduce((sum, r) => sum + Number(r.datos?.['porcentaje'] || 0), 0);
    max('porcentaje', 100 - allocated, `Solo queda ${format(Math.max(0, 100 - allocated))}% del gasto por distribuir.`);
  }
  if (section === 'labores' && m['estado'] === 'terminado') {
    max('costo_real', 99999999.99, 'El costo por actividad no puede superar 99.999.999,99 COP.');
    dateRange('fecha', undefined, c.today);
  }
  if (['costos', 'ventas', 'riegos', 'recepciones', 'transportes'].includes(section)) dateRange('fecha', undefined, c.today);
  return errors;
}
