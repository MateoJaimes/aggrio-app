import { TestBed } from '@angular/core/testing';
import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { AccessRequestList } from './access-request-list';

describe('Seguimiento del envío de accesos', () => {
  let page: AccessRequestList;
  let http: HttpTestingController;
  const endpoint = '/api/admin/access-requests';
  const queued = { id: 1, status: 'approved', invitation_status: 'queued' };
  beforeEach(() => {
    vi.useFakeTimers();
    TestBed.configureTestingModule({
      providers: [provideHttpClient(), provideHttpClientTesting()],
    });
    http = TestBed.inject(HttpTestingController);
    page = TestBed.runInInjectionContext(() => new AccessRequestList());
  });
  afterEach(() => {
    page.ngOnDestroy();
    http.verify();
    vi.useRealTimers();
  });

  it('actualiza automáticamente una invitación en cola y deja de consultar al enviarse', () => {
    page.loadRequests();
    http.expectOne(endpoint).flush({ data: [queued] });
    vi.advanceTimersByTime(5000);
    http.expectOne(endpoint).flush({ data: [{ ...queued, invitation_status: 'sent' }] });
    expect(page.requests()[0].invitation_status).toBe('sent');
    vi.advanceTimersByTime(10000);
    http.expectNone(endpoint);
  });

  it('detiene las consultas al abandonar la pantalla', () => {
    page.loadRequests();
    http.expectOne(endpoint).flush({ data: [queued] });
    page.ngOnDestroy();
    vi.advanceTimersByTime(10000);
    http.expectNone(endpoint);
  });
});
