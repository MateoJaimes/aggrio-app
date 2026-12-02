import { TestBed, ComponentFixture } from '@angular/core/testing';
import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting, HttpTestingController } from '@angular/common/http/testing';
import { provideRouter, Router } from '@angular/router';
import { beforeEach, afterEach, describe, expect, it, vi } from 'vitest';
import { Campo } from './campo';
import { AuthService } from '../../core/auth/auth.service';
import { environment } from '../../../environments/environment';

describe('Operación del productor', () => {
  let fixture: ComponentFixture<Campo>;
  let http: HttpTestingController;
  const base = environment.apiUrl;
  beforeEach(() => {
    sessionStorage.clear();
    TestBed.configureTestingModule({
      imports: [Campo],
      providers: [
        provideRouter([]),
        provideHttpClient(),
        provideHttpClientTesting(),
        {
          provide: AuthService,
          useValue: {
            currentUser: () => ({
              id: 7,
              name: 'Productor',
              email: 'producer@example.test',
              is_superadmin: false,
            }),
            isSuperAdmin: () => false,
            updateContact: vi.fn(),
          },
        },
      ],
    });
    fixture = TestBed.createComponent(Campo);
    http = TestBed.inject(HttpTestingController);
    fixture.detectChanges();
    http.expectOne(`${base}/campo/perfil`).flush({
      data: {
        name: 'Productor',
        email: 'producer@example.test',
        phone: null,
        registration: null,
      },
    });
    http.expectOne(`${base}/campo/fincas`).flush({
      data: [
        {
          id: 1,
          nombre: 'Mi finca',
          estado: 'aprobado',
          hectareas_totales: 10,
          latitud: 8,
          longitud: -73,
          perfil_completo: true,
          hectareas_disponibles: 8,
        },
      ],
    });
    http.expectOne(`${base}/campo/dashboard`).flush({
      data: {
        kpis: { fincas: 1, lotes_activos: 1, hectareas_cultivadas: 2, actividades: 3, inversion_total: 0, registros_iot: 4 },
        estado_fincas: [{ estado: 'aprobado', total: 1 }],
        cultivos_hectareas: [{ tipo_cultivo: 'Cacao', hectareas: 2 }],
        inversion_actividad: [{ tipo_actividad: 'riego', total: 0 }],
        inversion_mensual: [],
        sensores_siete_dias: [],
        estado_sensores: [],
      },
    });
    http.expectOne(`${base}/campo/fincas/1/lotes?archivados=0`).flush({
      data: [
        {
          id: 2,
          nombre: 'Lote',
          estado: 'en_uso',
          hectareas: 2,
          tipo_cultivo: 'Cacao',
          finca_id: 1,
          deleted_at: null,
        },
      ],
    });
    http
      .expectOne(`${base}/campo/lotes/2/actividades?page=1`)
      .flush({ data: { data: [], current_page: 1, last_page: 1, total: 0 } });
    http
      .expectOne(`${base}/campo/lotes/2/lecturas?page=1`)
      .flush({ data: { data: [], current_page: 1, last_page: 1, total: 0 } });
    http
      .expectOne(`${base}/campo/evidencia/lote/2?page=1`)
      .flush({ data: { data: [], current_page: 1, last_page: 1, total: 0 } });
    fixture.detectChanges();
  });
  afterEach(() => {
    http.verify();
    fixture.destroy();
    sessionStorage.clear();
  });
  it('marca las hectáreas del lote y bloquea el envío por encima del área productiva', async () => {
    const c = fixture.componentInstance;
    c.farms.update((farms) => farms.map((farm) => ({ ...farm, parametros: { area_productiva: 6 } })));
    c.tab.set('fincas');
    c.startPlot();
    c.plotForm.nombre = 'Nuevo lote';
    fixture.detectChanges();
    await fixture.whenStable();
    const input = fixture.nativeElement.querySelector('input[name="plot-area"]') as HTMLInputElement;
    const save = fixture.nativeElement.querySelector('form button:not([type="button"])') as HTMLButtonElement;
    input.value = '6.01';
    input.dispatchEvent(new Event('input'));
    fixture.detectChanges();
    await fixture.whenStable();
    fixture.detectChanges();
    expect(input.max).toBe('6');
    expect(input.getAttribute('aria-invalid')).toBe('true');
    expect(input.classList.contains('field-invalid')).toBe(true);
    expect(fixture.nativeElement.querySelector('#plot-area-feedback').textContent).toContain('6 ha');
    expect(save.disabled).toBe(true);
    c.savePlot();
    http.expectNone((request) => request.method === 'POST' || request.method === 'PUT');
    input.value = '6';
    input.dispatchEvent(new Event('input'));
    fixture.detectChanges();
    await fixture.whenStable();
    fixture.detectChanges();
    expect(c.plotAreaError()).toBeNull();
    expect(input.getAttribute('aria-invalid')).toBeNull();
    expect(save.disabled).toBe(false);
    input.value = '5.99';
    input.dispatchEvent(new Event('input'));
    fixture.detectChanges();
    expect(c.plotAreaError()).toBeNull();
  });

  it('recalcula el límite al editar o cambiar de finca y respeta un área productiva de cero', () => {
    const c = fixture.componentInstance;
    const farm = c.farm()!;
    c.farms.set([
      { ...farm, parametros: { area_productiva: '1.99' } },
      { ...farm, id: 3, parametros: { area_productiva: 0 } },
      { ...farm, id: 4, parametros: { area_productiva: 2 } },
    ]);
    c.editPlot(c.plots()[0]);
    expect(c.plotAreaError()).toContain('1,99 ha');
    c.farmId = 3;
    expect(c.productiveAreaLimit()).toBe(0);
    expect(c.plotAreaError()).toContain('0 ha');
    c.farmId = 4;
    expect(c.plotAreaError()).toBeNull();
  });
  it('muestra el contexto y las pantallas propias sin menú de administración', () => {
    expect(fixture.nativeElement.textContent).toContain('Mi finca');
    expect(fixture.nativeElement.textContent).toContain('¿Qué necesitas hacer?');
    expect(fixture.nativeElement.textContent).not.toContain('Dashboard ejecutivo');
    const navigation = vi.spyOn(TestBed.inject(Router), 'navigate').mockResolvedValue(true);
    fixture.componentInstance.selectTab('actividades');
    expect(navigation).toHaveBeenCalledWith(['/produccion'], expect.objectContaining({ queryParams: expect.objectContaining({ seccion: 'labores', area: 'trabajo' }) }));
  });
  it('abre Mi cuenta desde el mismo menú visual que utiliza la administración', () => {
    const button = Array.from(
      fixture.nativeElement.querySelectorAll('app-sidebar app-session-menu button'),
    ).find((element: any) => element.textContent.includes('Mi cuenta')) as HTMLButtonElement;
    button.click();
    fixture.detectChanges();
    expect(fixture.componentInstance.tab()).toBe('perfil');
    expect(fixture.nativeElement.textContent).toContain('Guardar cambios');
  });
  it('guarda los datos de contacto desde la nueva vista sin modificar correo ni permisos', async () => {
    const c = fixture.componentInstance;
    c.tab.set('perfil');
    fixture.detectChanges();
    await fixture.whenStable();
    const view = fixture.nativeElement as HTMLElement;
    const name = view.querySelector<HTMLInputElement>('input[name="profile-name"]')!;
    const phone = view.querySelector<HTMLInputElement>('input[name="phone"]')!;
    name.value = 'Ana del campo'; name.dispatchEvent(new Event('input'));
    phone.value = '+57 300 123 4567'; phone.dispatchEvent(new Event('input'));
    fixture.detectChanges();
    await fixture.whenStable();
    expect(view.querySelector<HTMLInputElement>('#account-email')?.readOnly).toBe(true);
    view.querySelector<HTMLButtonElement>('app-producer-account button[type="submit"]')!.click();
    const request = http.expectOne(`${base}/campo/perfil`);
    expect(request.request.method).toBe('PUT');
    expect(request.request.body).toEqual({ name: 'Ana del campo', phone: '+57 300 123 4567' });
    request.flush({ data: { name: 'Ana del campo', phone: '+57 300 123 4567', email: 'producer@example.test' } });
    http.expectOne(`${base}/campo/dashboard`).flush({ data: c.summary() });
    fixture.detectChanges();
    expect(TestBed.inject(AuthService).updateContact).toHaveBeenCalledWith('Ana del campo', '+57 300 123 4567');
    expect(c.profile()?.name).toBe('Ana del campo');
    expect(view.querySelector('.profile-heading h2')?.textContent).toContain('Ana del campo');
    expect(view.querySelector<HTMLAnchorElement>('.password-link')?.getAttribute('href')).toBe('/auth/change-password');
  });
  it('marca en rojo un teléfono inválido y permite dejar vacío el campo opcional', async () => {
    fixture.componentInstance.tab.set('perfil');
    fixture.detectChanges();
    await fixture.whenStable();
    const view = fixture.nativeElement as HTMLElement;
    const phone = view.querySelector<HTMLInputElement>('input[name="phone"]')!;
    const save = view.querySelector<HTMLButtonElement>('app-producer-account button[type="submit"]')!;
    phone.value = 'teléfono inválido'; phone.dispatchEvent(new Event('input'));
    fixture.detectChanges();
    await fixture.whenStable();
    expect(save.disabled).toBe(true);
    expect(phone.getAttribute('aria-invalid')).toBe('true');
    phone.value = ''; phone.dispatchEvent(new Event('input'));
    fixture.detectChanges();
    await fixture.whenStable();
    expect(save.disabled).toBe(false);
    expect(phone.getAttribute('aria-invalid')).toBeNull();
    http.expectNone(request => request.method === 'PUT');
  });
  it('muestra seis indicadores, las gráficas operativas y los estados sin datos', () => {
    const view = fixture.nativeElement as HTMLElement;
    expect(view.querySelectorAll('.operation-summary .summary-strip article')).toHaveLength(6);
    expect(view.querySelector('.operation-summary')?.textContent).toContain('Mediciones manuales');
    expect(view.querySelectorAll('.operation-charts h3')).toHaveLength(4);
    expect(view.querySelector('.operation-charts')?.textContent).toContain('Cacao');
    expect(view.querySelector('.operation-charts')?.textContent).toContain('Sin registros');
  });
  it('mantiene los seis accesos del Inicio, sus formularios y el contexto de finca y lote', async () => {
    const navigation = vi.spyOn(TestBed.inject(Router), 'navigate').mockResolvedValue(true);
    const destinations = [
      ['Registrar un cultivo', 'cultivos', true], ['Anotar el trabajo de hoy', 'labores', true],
      ['Registrar una cosecha', 'cosechas', true], ['Anotar un gasto', 'costos', true],
      ['Anotar una venta', 'ventas', true], ['Ver mis cuentas', 'resumen', false],
    ] as const;
    for (const [label, section, create] of destinations) {
      const button = [...fixture.nativeElement.querySelectorAll('app-producer-home .task-link')]
        .find((button: any) => button.textContent.includes(label)) as HTMLButtonElement;
      expect(button.disabled).toBe(false);
      button.click(); await fixture.whenStable();
      expect(navigation).toHaveBeenLastCalledWith(['/produccion'], expect.objectContaining({
        queryParams: expect.objectContaining({ seccion: section, finca: 1, lote: 2, nuevo: create ? 1 : null }),
      }));
    }
    fixture.componentInstance.farms.update((farms) => farms.map((farm) => ({ ...farm, estado: 'pendiente' })));
    fixture.detectChanges();
    const buttons = [...fixture.nativeElement.querySelectorAll('app-producer-home .task-link')] as HTMLButtonElement[];
    expect(buttons.filter((button) => button.disabled)).toHaveLength(5);
    expect(buttons.find((button) => button.textContent?.includes('Ver mis cuentas'))?.disabled).toBe(false);
  });
  it('conserva los pasos de vincular, completar la finca y crear el primer lote desde Inicio', () => {
    vi.spyOn(TestBed.inject(Router), 'navigate').mockResolvedValue(true);
    const c = fixture.componentInstance, farm = c.farm()!;
    const click = (text: string) => {
      const button = [...fixture.nativeElement.querySelectorAll('app-producer-home button')]
        .find((button: any) => button.textContent.includes(text)) as HTMLButtonElement;
      button.click(); fixture.detectChanges();
    };
    c.farms.set([]); c.plots.set([]); fixture.detectChanges();
    click('Registrar mi finca');
    expect(c.tab()).toBe('fincas'); expect(c.requestFarmOpen).toBe(true);
    c.tab.set('resumen'); c.farms.set([{ ...farm, perfil_completo: false }]); fixture.detectChanges();
    click('Preparar mi finca');
    expect(c.tab()).toBe('fincas'); expect(c.farmEditorOpen).toBe(true); expect(c.farmSetupStep).toBe(0);
    c.tab.set('resumen'); c.farms.set([farm]); fixture.detectChanges();
    click('Crear mi primer lote');
    expect(c.tab()).toBe('fincas'); expect(c.plotEditorOpen).toBe(true);
    http.expectNone((request) => request.method === 'POST' || request.method === 'PUT');
  });
  it('presenta la transcripción del audio por separado de la nota original', () => {
    const campo = fixture.componentInstance;
    campo.evidence.set({
      data: [{
        id: 18, tipo_archivo: 'audio', contenido_texto: 'Nota original', ruta_archivo: 'audio.m4a',
        categoria: 'seguimiento', peso_bytes: 500, created_at: '2026-10-24T12:00:00Z',
        transcription_status: 'completed', transcription_text: 'Texto transcrito',
      }],
      current_page: 1, last_page: 1, total: 1,
    });
    campo.selectTab('evidencia');
    fixture.detectChanges();
    const record = fixture.nativeElement.querySelector('.record') as HTMLElement;
    expect(record.textContent).toContain('Nota original');
    expect(record.querySelector('details')?.textContent).toContain('Texto transcrito');
  });
  it('permite recorrer las pantallas del productor y consultar sus datos registrados', () => {
    const c = fixture.componentInstance;
    c.profile.set({
      name: 'Productor',
      email: 'producer@example.test',
      phone: null,
      registration: {
        firstname: 'Productor',
        lastname: 'Prueba',
        id_type: 'CC',
        id_number: '0012345678',
        country: 'Colombia',
        department: 'Santander',
        city: 'San Vicente',
        status: 'approved',
        created_at: '2026-10-24',
      },
    });
    for (const [tab] of c.tabs) {
      c.selectTab(tab);
      fixture.detectChanges();
      expect(fixture.nativeElement.querySelector('h1').textContent).toBe(c.title());
    }
    expect(fixture.nativeElement.textContent).toContain('0012345678');
    expect(fixture.nativeElement.textContent).toContain('Cambiar mi contraseña');
    c.selectTab('fincas');
    fixture.detectChanges();
    expect(fixture.nativeElement.textContent).toContain('Superficie disponible');
    expect(fixture.nativeElement.textContent).toContain('Mi finca');
  });
  it('conserva los datos y el identificador de escritura tras un corte de red', () => {
    const c = fixture.componentInstance;
    c.activityForm.observaciones = 'Observación de campo';
    c.saveActivity();
    const first = http.expectOne(`${base}/campo/lotes/2/actividades`);
    const key = first.request.headers.get('Idempotency-Key');
    first.error(new ProgressEvent('network'));
    expect(c.busy()).toBe(false);
    expect(c.activityForm.observaciones).toBe('Observación de campo');
    c.saveActivity();
    const retry = http.expectOne(`${base}/campo/lotes/2/actividades`);
    expect(retry.request.headers.get('Idempotency-Key')).toBe(key);
    retry.error(new ProgressEvent('network'));
    expect(sessionStorage.getItem('aggrio:draft:7:campo')).toContain('Observación de campo');
  });
  it('cambiar finca limpia el historial del contexto anterior', () => {
    fixture.componentInstance.farmId = 0;
    fixture.componentInstance.changeFarm();
    expect(fixture.componentInstance.activities()).toBe(null);
    expect(fixture.componentInstance.readings()).toBe(null);
    expect(fixture.componentInstance.plotId).toBe(0);
  });
  it('ignora una respuesta tardía de lotes si se dejó de seleccionar la finca', () => {
    const c = fixture.componentInstance;
    c.changeFarm();
    const pending = http.expectOne(`${base}/campo/fincas/1/lotes?archivados=0`);
    c.farmId = 0;
    c.changeFarm();
    pending.flush({ data: [{ id: 99, nombre: 'Respuesta anterior', estado: 'en_uso' }] });
    expect(c.plotId).toBe(0);
    expect(c.plots()).toEqual([]);
  });
});
