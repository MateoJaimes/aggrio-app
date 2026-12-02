import { TestBed } from '@angular/core/testing';
import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { provideRouter } from '@angular/router';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { Production } from './production';
import { AuthService } from '../../core/auth/auth.service';

describe('Producción integrada', () => {
  let page: Production;
  let http: HttpTestingController;
  beforeEach(() => {
    TestBed.configureTestingModule({
      imports: [Production],
      providers: [
        provideRouter([]),
        provideHttpClient(),
        provideHttpClientTesting(),
        {
          provide: AuthService,
          useValue: { isSuperAdmin: () => false, currentUser: () => ({ name: 'Ana' }) },
        },
      ],
    });
    page = TestBed.createComponent(Production).componentInstance;
    http = TestBed.inject(HttpTestingController);
    page.data.set({
      schemas: { costos: { label: 'Costos', fields: [] } },
      parameters: {},
      defaults: { variedades: { Café: ['Castillo'], Cacao: ['CCN51'] } },
      fincas: [
        {
          id: 1,
          nombre: 'Finca',
          uuid: 'f',
          estado: 'aprobado',
          hectareas_totales: 10,
          latitud: 6,
          longitud: -73,
        },
      ],
      lotes: [{ id: 2, finca_id: 1, nombre: 'Lote', uuid: 'p', estado: 'en_uso' }],
      records: [
        {
          id: 3,
          finca_id: 1,
          lote_id: 2,
          tipo: 'cultivos',
          nombre: 'Café',
          uuid: 'c',
          estado: 'activo',
        },
        {
          id: 4,
          finca_id: 1,
          lote_id: 2,
          cultivo_id: 3,
          tipo: 'ciclos',
          nombre: 'Ciclo',
          uuid: 'cy',
          estado: 'activo',
        },
        {
          id: 5,
          finca_id: 9,
          lote_id: 8,
          tipo: 'ciclos',
          nombre: 'Otra finca',
          uuid: 'o',
          estado: 'activo',
        },
        {
          id: 6,
          finca_id: 1,
          tipo: 'catalogos',
          nombre: 'Colombia',
          uuid: 'v',
          estado: 'activo',
          datos: { catalogo: 'variedades', padre: 'Café' },
        },
      ],
      actividades: [],
    });
  });
  afterEach(() => http.verify());

  it('conserva el registro y sus destinos al usar las acciones de la nueva lista', () => {
    page.section.set('cultivos');
    page.farmId = 1;
    page.plotId = 2;
    const row = page.data()!.records[0];
    const detail = vi.spyOn(page, 'history').mockResolvedValue(undefined);
    const edit = vi.spyOn(page, 'open').mockImplementation(() => {});
    const health = vi.spyOn(page, 'openHealthCase').mockResolvedValue(undefined);
    const recommendation = vi.spyOn(page, 'createRecommendationOrder').mockResolvedValue(undefined);
    const guide = vi.spyOn(page, 'guide').mockResolvedValue(undefined);
    const cycle = vi.spyOn(page, 'newCycle').mockResolvedValue(undefined);
    page.recordAction({ id: row.id, action: 'detail' });
    expect(detail).toHaveBeenCalledWith('registro', row);
    page.recordAction({ id: row.id, action: 'edit' });
    expect(edit).toHaveBeenCalledWith(row);
    page.recordAction({ id: row.id, action: 'measure' });
    expect(health).toHaveBeenLastCalledWith(row, 'sanidad_tratamientos');
    page.recordAction({ id: row.id, action: 'review' });
    expect(health).toHaveBeenLastCalledWith(row, 'sanidad_seguimientos');
    page.recordAction({ id: row.id, action: 'recommendation' });
    expect(recommendation).toHaveBeenCalledWith(row);
    page.recordAction({ id: row.id, action: 'guide' });
    expect(guide).toHaveBeenCalledWith(row);
    page.recordAction({ id: row.id, action: 'cycle' });
    expect(cycle).toHaveBeenCalledWith(row);
  });

  it('conserva el bloqueo de ciclos cerrados y archivados y muestra los valores monetarios con sus decimales', () => {
    page.section.set('ciclos');
    const cycle = page.data()!.records[1];
    page.data.set({ ...page.data()!, records: [{ ...cycle, estado: 'cerrado' }, { ...cycle, id: 20, deleted_at: '2026-12-01' }] });
    page.showArchived = true;
    expect(page.recordViews().every((row) => !row.editable)).toBe(true);
    expect(page.recordViews().find((row) => row.id === 20)?.state).toBe('Archivado');
    page.section.set('costos');
    page.data.set({ ...page.data()!, records: [{ ...cycle, tipo: 'costos', total: '123456.78' }] });
    expect(page.recordViews()[0].value).toBe(page.currency('123456.78'));
  });

  const materialField = { key: 'material_id', label: 'Lote de material vegetal', type: 'relation', required: false, options: 'material_vegetal', show: null };
  const varietyField = { key: 'variedad_id', label: 'Variedad del catálogo', type: 'relation', required: true, options: 'variedades', show: null };
  function enableMaterialForms() {
    const data = page.data()!;
    page.data.set({ ...data, schemas: { ...data.schemas,
      cultivos: { label: 'Cultivos', fields: [materialField] },
      material_vegetal: { label: 'Material vegetal', fields: [varietyField] },
      variedades: { label: 'Variedades', fields: [] },
    } });
    page.farmId = 1; page.plotId = 2; page.section.set('cultivos'); page.open();
  }

  it('explica el selector vacío y permite registrar sus requisitos conservando el borrador del cultivo', () => {
    enableMaterialForms();
    page.model = { ...page.model, nombre: 'Café de abajo', tipo: 'permanente', area: 1.5 };
    page.formStep = 1; page.showOptional = true;
    expect(page.emptyRelationLabel(materialField)).toContain('No hay material vegetal');
    page.registerRelation(materialField);
    expect(page.section()).toBe('material_vegetal');
    expect(page.model['finca_id']).toBe(1);
    expect(page.model['lote_id']).toBeNull();
    page.model['nombre'] = 'Plántulas lote 001';
    page.registerRelation(varietyField);
    expect(page.section()).toBe('variedades');
    page.closeForm();
    expect(page.section()).toBe('material_vegetal');
    expect(page.model['nombre']).toBe('Plántulas lote 001');
    page.closeForm();
    expect(page.section()).toBe('cultivos');
    expect(page.model['nombre']).toBe('Café de abajo');
    expect(page.model['area']).toBe(1.5);
    expect(page.formStep).toBe(1);
    expect(page.showOptional).toBe(true);
    expect(page.relatedFormLabel()).toBe('');
    expect(page.modal()).toBe(true);
  });

  it('selecciona la variedad y el material recién guardados y vuelve al cultivo sin recargar ni perder datos', async () => {
    enableMaterialForms();
    page.model = { ...page.model, nombre: 'Café de abajo', tipo: 'permanente' };
    page.registerRelation(materialField);
    page.model = { ...page.model, nombre: 'Plántulas lote 001', proveedor: 'Vivero', cantidad_material: 100 };
    page.registerRelation(varietyField);
    page.model = { ...page.model, nombre: 'Castillo', especie: 'Café' };
    const variety = { id: 101, uuid: 'variety', tipo: 'variedades', finca_id: 1, nombre: 'Castillo', estado: 'activo', datos: { especie: 'Café' } };
    const savingVariety = page.save();
    const varietyRequest = http.expectOne('/api/produccion/registros/variedades');
    expect(varietyRequest.request.body.finca_id).toBe(1);
    varietyRequest.flush({ data: variety }); await savingVariety;
    expect(page.section()).toBe('material_vegetal');
    expect(page.model['variedad_id']).toBe(101);
    expect(page.model['nombre']).toBe('Plántulas lote 001');
    const material = { id: 102, uuid: 'material', tipo: 'material_vegetal', finca_id: 1, nombre: 'Plántulas lote 001', estado: 'activo', datos: { variedad_id: 101, proveedor: 'Vivero', cantidad_material: 100 } };
    const savingMaterial = page.save();
    const materialRequest = http.expectOne('/api/produccion/registros/material_vegetal');
    expect(materialRequest.request.body.variedad_id).toBe(101);
    materialRequest.flush({ data: material }); await savingMaterial;
    expect(page.section()).toBe('cultivos');
    expect(page.model['material_id']).toBe(102);
    expect(page.model['especie']).toBe('Café');
    expect(page.model['variedad']).toBe('Castillo');
    expect(page.model['nombre']).toBe('Café de abajo');
    expect(page.relations(materialField).map((row) => row.id)).toEqual([102]);
    expect(page.relatedFormLabel()).toBe('');
    expect(page.modal()).toBe(true);
    expect(page.busy()).toBe(false);
    http.expectNone('/api/produccion/inicio');
  });

  it('mantiene el registro de material abierto ante un error y no permite cambiar el origen de un cultivo existente', async () => {
    enableMaterialForms();
    page.registerRelation(materialField);
    const saving = page.save();
    http.expectOne('/api/produccion/registros/material_vegetal').flush(
      { errors: { variedad_id: ['Selecciona una variedad válida.'] } }, { status: 422, statusText: 'Unprocessable' },
    );
    await saving;
    expect(page.section()).toBe('material_vegetal');
    expect(page.relatedFormLabel()).toContain('cultivos');
    page.closeForm();
    page.editing = page.data()!.records[0];
    page.registerRelation(materialField);
    expect(page.section()).toBe('cultivos');
  });

  it('ofrece el material de toda la finca aunque haya filtros de lote, sin mezclar otras fincas ni archivados', () => {
    enableMaterialForms();
    const material = { id: 102, uuid: 'material', tipo: 'material_vegetal', finca_id: 1, lote_id: 99, nombre: 'Material', estado: 'activo' };
    page.data.set({ ...page.data()!, records: [material, { ...material, id: 103, finca_id: 9 }, { ...material, id: 104, deleted_at: '2026-01-01' }] });
    expect(page.relations(materialField).map((row) => row.id)).toEqual([102]);
    page.section.set('material_vegetal');
    page.cropId = 3; page.cycleId = 4;
    expect(page.rows().map((row) => row.id)).toEqual([102]);
  });

  it('bloquea el guardado si el área productiva supera la finca, incluso por una fracción pequeña', async () => {
    page.section.set('parametros');
    page.openParameters('finca', page.data()!.fincas[0]);
    page.model['area_productiva'] = 10.0001;
    expect(page.farmTotalArea()).toBe(10);
    expect(page.productiveAreaError()).toContain('10 ha');
    await page.save();
    http.expectNone((request) => request.method === 'PUT' || request.method === 'POST');
    expect(page.modal()).toBe(true);
    expect(page.busy()).toBe(false);
  });

  it('quita la alerta al corregir el área y acepta el límite exacto o el campo opcional vacío', () => {
    page.section.set('parametros');
    page.openParameters('finca', page.data()!.fincas[0]);
    page.model['area_productiva'] = 11;
    expect(page.productiveAreaError()).not.toBeNull();
    for (const value of [10, 9.9999, 0, null, '']) {
      page.model['area_productiva'] = value;
      expect(page.productiveAreaError()).toBeNull();
    }
    page.parameterType = 'lote';
    page.model['area_productiva'] = 20;
    expect(page.farmTotalArea()).toBeNull();
    expect(page.productiveAreaError()).toBeNull();
  });

  it('cierra el contorno del lote sin pedir al usuario escribir datos técnicos', () => {
    page.vertices = [
      { latitud: 6, longitud: -73 },
      { latitud: 6.1, longitud: -73 },
      { latitud: 6.1, longitud: -73.1 },
    ];
    page.updatePolygon();
    const polygon = JSON.parse(page.model['poligono']);
    expect(polygon.coordinates[0]).toEqual([
      [-73, 6],
      [-73, 6.1],
      [-73.1, 6.1],
      [-73, 6],
    ]);
    page.removeVertex(2);
    expect(page.model['poligono']).toBeNull();
  });

  it('permite consultar los archivados sin ofrecerlos como destino de operaciones', () => {
    const current = page.data()!;
    page.data.set({
      ...current,
      records: [
        ...current.records,
        {
          id: 7,
          finca_id: 1,
          nombre: 'Costo archivado',
          uuid: 'old',
          tipo: 'costos',
          estado: 'activo',
          deleted_at: '2026-10-01',
        },
      ],
    });
    page.section.set('costos');
    expect(page.rows()).toHaveLength(0);
    page.showArchived = true;
    expect(page.rows()).toHaveLength(1);
    page.model = { finca_id: 1 };
    expect(
      page.relations({
        key: 'costo_id',
        label: 'Costo',
        type: 'relation',
        required: true,
        options: 'costos',
        show: null,
      }),
    ).toHaveLength(0);
  });

  it('limita los desplegables al contexto de finca, lote y cultivo', () => {
    page.model = { finca_id: 1, lote_id: 2, cultivo_id: 3 };
    expect(
      page
        .relations({
          key: 'ciclo_id',
          label: 'Ciclo',
          type: 'relation',
          required: false,
          options: 'ciclos',
          show: null,
        })
        .map((r) => r.id),
    ).toEqual([4]);
    page.modelChanged('lote_id');
    expect(page.model['cultivo_id']).toBeNull();
    expect(page.model['ciclo_id']).toBeNull();
  });

  it('combina variedades del catálogo con opciones propias de la misma especie', () => {
    page.model = { finca_id: 1, especie: 'Café' };
    const field = {
      key: 'variedad',
      label: 'Variedad',
      type: 'catalog',
      required: false,
      options: 'variedades',
      show: null,
    };
    expect(page.catalog(field)).toEqual(['Castillo', 'Colombia']);
    page.model['especie'] = 'Cacao';
    expect(page.catalog(field)).toEqual(['CCN51']);
  });

  it('conserva el formulario y la clave de operación al reintentar un fallo de red', async () => {
    page.section.set('costos');
    page.modal.set(true);
    page.model = { finca_id: 1, nombre: 'Semillas', cantidad: 2, precio_unitario: 10 };
    page.detailedCosts = true;
    const first = page.save();
    const request = http.expectOne('/api/produccion/registros/costos');
    const key = request.request.headers.get('Idempotency-Key');
    request.error(new ProgressEvent('error'));
    await first;
    expect(page.modal()).toBe(true);
    expect(page.model['nombre']).toBe('Semillas');
    const second = page.save();
    const retry = http.expectOne('/api/produccion/registros/costos');
    expect(retry.request.headers.get('Idempotency-Key')).toBe(key);
    retry.flush(
      { message: 'Revisa la cantidad.', errors: { cantidad: ['Cantidad inválida'] } },
      { status: 422, statusText: 'Unprocessable' },
    );
    await second;
    expect(page.errors()['cantidad']).toEqual(['Cantidad inválida']);
  });

  it('guía a completar la finca antes de ofrecer operaciones que el servidor rechazaría', () => {
    page.farmId = 1;
    page.section.set('cultivos');
    expect(page.canCreate()).toBe(true);
    const data = page.data()!;
    page.data.set({ ...data, fincas: [{ ...data.fincas[0], latitud: null }] });
    expect(page.canCreate()).toBe(false);
    expect(page.preparationHint()).toContain('ubicación');
  });

  it('adapta el área sugerida al cambiar de lote y conserva los datos entre pasos', () => {
    const data = page.data()!;
    page.data.set({
      ...data,
      lotes: [
        ...data.lotes,
        { id: 8, uuid: 'new', finca_id: 1, nombre: 'Huerta', estado: 'disponible', hectareas: '1' },
      ],
    });
    page.section.set('cultivos');
    page.model = { lote_id: 8, area: 2, especie: 'Maíz', tipo: 'transitorio' };
    page.modelChanged('lote_id');
    expect(page.model['area']).toBe(1);
    page.submitStep();
    expect(page.formStep).toBe(1);
    expect(page.model['especie']).toBe('Maíz');
    expect(page.steps()).toHaveLength(3);
  });

  it('convierte un gasto sencillo en un solo importe sin exigir cálculos al productor', async () => {
    page.section.set('costos');
    page.model = { finca_id: 1, fecha: '2026-10-28', recurso: 'Abono' };
    page.quickTotal = 45000;
    page.detailedCosts = false;
    const save = page.save();
    const request = http.expectOne('/api/produccion/registros/costos');
    expect(request.request.body).toMatchObject({
      cantidad: 1,
      unidad: 'unidad',
      precio_unitario: 45000,
    });
    request.flush({ message: 'Revisa el gasto' }, { status: 422, statusText: 'Unprocessable' });
    await save;
  });

  it('ofrece todos los cultivos de la finca aunque esté seleccionado otro lote', () => {
    const data = page.data()!;
    page.data.set({
      ...data,
      records: [
        ...data.records,
        {
          id: 80,
          uuid: 'other-crop',
          tipo: 'cultivos',
          finca_id: 1,
          lote_id: 8,
          nombre: 'Maíz',
          estado: 'activo',
        },
      ],
    });
    page.farmId = 1;
    page.plotId = 2;
    expect(page.farmCrops().map((c) => c.id)).toEqual([3, 80]);
    expect(page.crops().map((c) => c.id)).toEqual([3]);
  });

  it('filtra inversión ventas y ganancia por el cultivo y cambia al lote correspondiente', async () => {
    page.farmId = 1;
    page.plotId = 8;
    page.cropId = 3;
    page.cycleId = 4;
    const changed = page.filterChanged('crop');
    const request = http.expectOne((r) => r.url === '/api/produccion/reporte');
    expect(request.request.params.get('cultivo_id')).toBe('3');
    expect(request.request.params.get('lote_id')).toBe('2');
    expect(request.request.params.has('ciclo_id')).toBe(false);
    request.flush({ data: { costos_produccion: 100, ventas: 300, resultado: 200 } });
    await changed;
    expect(page.report()?.['resultado']).toBe(200);
    expect(page.plotId).toBe(2);
  });

  it('compara la incidencia sanitaria solo con la misma unidad y método', () => {
    const original = {
      id: 90,
      uuid: 'health',
      tipo: 'sanidad_casos',
      nombre: 'Problema',
      estado: 'abierto',
      finca_id: 1,
      lote_id: 2,
      cultivo_id: 3,
      datos: { unidad_muestreo: 'planta', metodo_muestreo: 'Zigzag', incidencia_porcentaje: 40 },
    };
    const review = {
      id: 91,
      uuid: 'review',
      tipo: 'sanidad_seguimientos',
      nombre: 'Revisión',
      estado: 'registrado',
      finca_id: 1,
      lote_id: 2,
      cultivo_id: 3,
      fecha: '2026-10-20',
      datos: {
        caso_id: 90,
        unidad_muestreo: 'planta',
        metodo_muestreo: 'Zigzag',
        incidencia_porcentaje: 20,
      },
    };
    page.data.set({ ...page.data()!, records: [original, review] });
    expect(page.healthProgress(original).reduction).toBe(50);
    review.datos.unidad_muestreo = 'hoja';
    expect(page.healthProgress(original).reduction).toBeNull();
  });

  it('conserva los datos del usuario ante un conflicto de edición', async () => {
    page.section.set('costos');
    page.open({
      id: 20,
      uuid: 'cost',
      nombre: 'Factura',
      finca_id: 1,
      estado: 'activo',
      version: 2,
      fecha: '2026-10-01',
      datos: { cantidad: 1, precio_unitario: 300 },
    });
    const save = page.save();
    const request = http.expectOne('/api/produccion/registros/costos/20');
    expect(request.request.body.version).toBe(2);
    request.flush(
      { message: 'El registro cambió. Vuelve a cargarlo antes de guardar.' },
      { status: 409, statusText: 'Conflict' },
    );
    await save;
    expect(page.modal()).toBe(true);
    expect(page.error()).toContain('El registro cambió');
  });
});
