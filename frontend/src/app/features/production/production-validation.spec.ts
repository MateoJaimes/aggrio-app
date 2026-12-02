import { describe, expect, it } from 'vitest';
import { productionValidation, ValidationContext } from './production-validation';

function context(section: string, model: Record<string, any>): ValidationContext {
  return { section, model, parameterType: 'finca', fields: [], farm: { id: 1, hectareas_totales: 3 }, plot: { id: 2, hectareas: 2 },
    plots: [], records: [], today: '2026-12-02', quickTotal: null, detailedCosts: true, paymentMode: 'parcial' };
}

describe('Límites relacionados de producción y dinero', () => {
  it('rechaza el ejemplo de bosque y marca las cuatro áreas; acepta la suma exacta', () => {
    const c = context('parametros', { area_productiva: 2, area_conservacion: 9, area_infraestructura: 0.5, area_sin_uso: 0.3 });
    expect(Object.keys(productionValidation(c))).toEqual(['area_productiva', 'area_conservacion', 'area_infraestructura', 'area_sin_uso']);
    c.model['area_conservacion'] = 0.2;
    expect(productionValidation(c)).toEqual({});
    c.model['area_conservacion'] = 0.2001;
    expect(productionValidation(c)['area_conservacion']).toContain('3,0001');
  });
  it('respeta las áreas ya asignadas a lotes, incluidos los archivados', () => {
    const c = context('parametros', { area_productiva: 1, area_conservacion: 1.5 });
    c.plots = [{ id: 2, finca_id: 1, hectareas: 2 }];
    expect(productionValidation(c)['area_conservacion']).toContain('Quedan 1 ha');
    c.model['area_conservacion'] = 1;
    expect(productionValidation(c)).toEqual({});
  });
  it('limita áreas de cultivos, ciclos, riego y cubierta con las unidades correctas', () => {
    for (const [section, key] of [['cultivos', 'area'], ['ciclos', 'area'], ['riegos', 'area_regada_ha']]) {
      const c = context(section, { [key]: 2.0001 });
      expect(productionValidation(c)[key]).toBeDefined();
      c.model[key] = 2;
      expect(productionValidation(c)[key]).toBeUndefined();
    }
    const c = context('parametros', { area_cubierta: 20001 }); c.parameterType = 'lote';
    expect(productionValidation(c)['area_cubierta']).toBeDefined();
  });
  it('calcula producto disponible descontando otras ventas y excluyendo la venta editada', () => {
    const c = context('ventas', { cosecha_id: 5, cantidad: 61, precio_unitario: 100, cobrado: 0 });
    c.records = [{ id: 5, tipo: 'cosechas', datos: { cantidad: 100, perdida: 10, unidad: 'kg' } }, { id: 6, tipo: 'ventas', cosecha_id: 5, datos: { cantidad: 30 } }];
    expect(productionValidation(c)['cantidad']).toContain('60 kg');
    c.editing = c.records[1]; c.model['cantidad'] = 90;
    expect(productionValidation(c)['cantidad']).toBeUndefined();
    c.model['cobrado'] = 9001;
    expect(productionValidation(c)['cobrado']).toBeDefined();
    c.model['cobrado'] = 9000;
    expect(productionValidation(c)['cobrado']).toBeUndefined();
  });
  it('limita abonos al saldo y recupera el importe del abono que se está editando', () => {
    const c = context('cobros', { venta_id: 5, importe: 51 });
    c.records = [{ id: 5, tipo: 'ventas', total: 100, datos: { cobrado: 20 } }, { id: 6, tipo: 'cobros', venta_id: 5, total: 30 }];
    expect(productionValidation(c)['importe']).toContain('50 COP');
    c.model['importe'] = 50;
    expect(productionValidation(c)['importe']).toBeUndefined();
    c.editing = c.records[1]; c.model['importe'] = 80;
    expect(productionValidation(c)['importe']).toBeUndefined();
  });
  it('comprueba porcentajes, muestras, pérdidas, tara y repartos acumulados', () => {
    expect(productionValidation(context('sanidad_casos', { muestra_total: 10, muestra_afectada: 11, severidad: 101 }))).toHaveProperty('muestra_afectada');
    expect(productionValidation(context('cosechas', { cantidad: 10, perdida: 11, peso_bruto: 5, tara: 5 }))).toHaveProperty('tara');
    expect(productionValidation(context('fenologia', { porcentaje_etapa: 101 }))).toHaveProperty('porcentaje_etapa');
    const c = context('repartos', { costo_id: 1, porcentaje: 21 });
    c.records = [{ id: 2, tipo: 'repartos', costo_id: 1, datos: { porcentaje: 80 } }];
    expect(productionValidation(c)['porcentaje']).toContain('20%');
    c.model['porcentaje'] = 20;
    expect(productionValidation(c)).toEqual({});
  });
  it('comprueba mínimos, máximos, enteros, decimales y desbordamiento del total', () => {
    const c = context('costos', { cantidad: 100000, precio_unitario: 999999999 });
    expect(productionValidation(c)['precio_unitario']).toContain('total');
    c.fields = [{ key: 'cantidad', type: 'number' }, { key: 'precio_unitario', type: 'money' }];
    c.model = { cantidad: 1, precio_unitario: 2.001 };
    expect(productionValidation(c)['precio_unitario']).toContain('2 decimales');
    c.model['precio_unitario'] = 999999998.99;
    expect(productionValidation(c)).toEqual({});
    c.model['precio_unitario'] = -1;
    expect(productionValidation(c)['precio_unitario']).toBeDefined();
  });
  it('reconoce rangos invertidos y fechas anteriores al origen o posteriores a hoy', () => {
    expect(productionValidation(context('variedades', { ph_min: 7, ph_max: 6 }))).toHaveProperty('ph_max');
    expect(productionValidation(context('cultivos', { fecha: '2026-12-03', fecha_cosecha_estimada: '2026-12-01' }))).toHaveProperty('fecha_cosecha_estimada');
    expect(productionValidation(context('certificaciones', { fecha: '2026-12-02', vencimiento: '2026-11-01' }))).toHaveProperty('vencimiento');
  });
});
