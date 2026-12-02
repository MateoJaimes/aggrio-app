import { TestBed } from '@angular/core/testing';
import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { provideRouter } from '@angular/router';
import { afterEach, beforeEach, describe, expect, it } from 'vitest';
import { AccessRequestPage } from './access-request';

describe('Ubicación colombiana de la solicitud de acceso', () => {
  let http: HttpTestingController;
  beforeEach(() => {
    TestBed.configureTestingModule({
      imports: [AccessRequestPage],
      providers: [provideRouter([]), provideHttpClient(), provideHttpClientTesting()],
    });
    http = TestBed.inject(HttpTestingController);
  });
  afterEach(() => http.verify());

  it('ofrece los departamentos y bloquea municipio hasta seleccionar uno, sin campo de país', async () => {
    const fixture = TestBed.createComponent(AccessRequestPage);
    fixture.detectChanges();
    await fixture.whenStable();
    fixture.detectChanges();
    expect(fixture.nativeElement.querySelector('[name="country"]')).toBeNull();
    expect(fixture.nativeElement.querySelector('[name="department"]').options.length).toBe(34);
    expect(fixture.nativeElement.querySelector('[name="city"]').disabled).toBe(true);
    fixture.destroy();
  });

  it('filtra los municipios y descarta el municipio anterior al cambiar de departamento', () => {
    const fixture = TestBed.createComponent(AccessRequestPage);
    const page = fixture.componentInstance;
    page.departmentChanged('Norte de Santander');
    expect(page.municipalities()).toContain('Ocaña');
    expect(page.municipalities()).not.toContain('Bucaramanga');
    page.data.city = 'Ocaña';
    page.departmentChanged('Santander');
    expect(page.data.city).toBe('');
    expect(page.municipalities()).toContain('Bucaramanga');
    expect(page.municipalities()).not.toContain('Ocaña');
    fixture.destroy();
  });

  it('envía siempre Colombia y permite dejar departamento y municipio vacíos', () => {
    const fixture = TestBed.createComponent(AccessRequestPage);
    const page = fixture.componentInstance;
    page.data.country = 'Otro país';
    page.submit();
    const request = http.expectOne('/api/access-requests');
    expect(request.request.body).toMatchObject({ country: 'Colombia', department: '', city: '' });
    request.flush({ message: 'Recibimos tu solicitud.' });
    expect(page.notice()).toBe('Recibimos tu solicitud.');
    fixture.destroy();
  });
});
