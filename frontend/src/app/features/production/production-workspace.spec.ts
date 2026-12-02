import { TestBed } from '@angular/core/testing';
import { describe, expect, it } from 'vitest';
import { ProductionWorkspace } from './production-workspace';

describe('Navegación por tareas de producción', () => {
  async function setup(area: string, section: string) {
    const fixture = TestBed.createComponent(ProductionWorkspace);
    fixture.componentRef.setInput('area', area);
    fixture.componentRef.setInput('section', section);
    fixture.detectChanges();
    await fixture.whenStable();
    return fixture;
  }
  it('abre el grupo del enlace actual y recuerda la última sección al volver a un grupo', async () => {
    const fixture = await setup('cultivos', 'material_vegetal');
    const page = fixture.componentInstance,
      selected: string[] = [];
    page.sectionSelected.subscribe((section) => selected.push(section));
    expect(page.activeGroup().id).toBe('preparacion');
    expect(fixture.nativeElement.querySelector('[aria-current="page"]').textContent).toContain(
      'Material de siembra',
    );
    expect(selected).toEqual([]);
    page.chooseGroup('cultivos');
    expect(selected).toEqual(['cultivos']);
    fixture.componentRef.setInput('section', 'cultivos');
    fixture.detectChanges();
    expect(fixture.nativeElement.querySelectorAll('.section-navigation button')).toHaveLength(2);
    page.chooseGroup('preparacion');
    expect(selected.at(-1)).toBe('material_vegetal');
    fixture.destroy();
  });
  it('mantiene la selección de finca, lote y cultivo y emite cambios sin alterarlos al navegar', async () => {
    const fixture = await setup('dinero', 'repartos');
    fixture.componentRef.setInput('farms', [{ id: 1, nombre: 'Villa Rio de Oro' }]);
    fixture.componentRef.setInput('plots', [{ id: 2, nombre: 'LT-01' }]);
    fixture.componentRef.setInput('crops', [{ id: 3, nombre: 'Café', lote_id: 2 }]);
    fixture.componentRef.setInput('farmId', 1);
    fixture.componentRef.setInput('plotId', 2);
    fixture.componentRef.setInput('cropId', 3);
    fixture.detectChanges();
    await fixture.whenStable();
    const page = fixture.componentInstance,
      farms: number[] = [],
      archived: boolean[] = [];
    page.farmSelected.subscribe((id) => farms.push(id));
    page.archivedChanged.subscribe((value) => archived.push(value));
    expect(page.activeGroup().id).toBe('gastos');
    expect(page.context()).toBe('Villa Rio de Oro · LT-01 · Café');
    const details = fixture.nativeElement.querySelector('details') as HTMLDetailsElement;
    expect(details.open).toBe(false);
    details.open = true;
    const select = fixture.nativeElement.querySelector('select') as HTMLSelectElement;
    select.value = '0: 0';
    select.dispatchEvent(new Event('change'));
    fixture.detectChanges();
    expect(farms).toEqual([0]);
    const checkbox = fixture.nativeElement.querySelector(
      'input[type="checkbox"]',
    ) as HTMLInputElement;
    checkbox.click();
    fixture.detectChanges();
    expect(archived).toEqual([true]);
    page.chooseGroup('ventas');
    expect(page.farmId()).toBe(1);
    expect(page.plotId()).toBe(2);
    expect(page.cropId()).toBe(3);
    fixture.destroy();
  });
  it('conserva el acceso a todas las secciones y evita una segunda fila redundante en grupos de una opción', async () => {
    const fixture = await setup('sanidad', 'sanidad_tratamientos');
    const expected = {
      cultivos: [
        'cultivos',
        'ciclos',
        'fenologia',
        'monitoreos_plantas',
        'variedades',
        'material_vegetal',
        'plantillas_siembra',
        'planes_siembra',
      ],
      trabajo: ['labores', 'riegos', 'cosechas', 'transportes', 'recepciones'],
      dinero: ['resumen', 'presupuestos', 'costos', 'repartos', 'ventas', 'cobros'],
      detalles: ['parametros', 'analisis', 'fuentes_agua', 'certificaciones', 'catalogos'],
      sanidad: ['sanidad_casos', 'sanidad_tratamientos', 'sanidad_seguimientos'],
    };
    expect(fixture.componentInstance.activeGroup().id).toBe('actuar');
    expect(fixture.nativeElement.querySelector('.section-navigation')).toBeNull();
    for (const [area, sections] of Object.entries(expected)) {
      fixture.componentRef.setInput('area', area);
      fixture.detectChanges();
      expect(
        fixture.componentInstance
          .groups()
          .flatMap((group) => group.sections.map((section) => section.id))
          .sort(),
      ).toEqual(sections.sort());
    }
    fixture.destroy();
  });
});
