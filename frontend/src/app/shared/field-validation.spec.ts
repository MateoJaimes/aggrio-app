import { Component, signal } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { FormControl, FormGroup, FormsModule, ReactiveFormsModule, Validators } from '@angular/forms';
import { describe, expect, it } from 'vitest';
import { FIELD_VALIDATION, setServerFieldErrors } from './field-validation';

@Component({
  imports: [FormsModule, ReactiveFormsModule, ...FIELD_VALIDATION],
  template: `<form [formGroup]="form" (ngSubmit)="saved = true">
    <input id="amount" type="number" formControlName="amount" min="0" [max]="maximum()" step="0.01" [appFieldError]="businessError()" aria-describedby="amount-hint">
    <small id="amount-hint">Importe</small>
    <input id="date" type="date" formControlName="date" min="2026-01-01" max="2026-12-31">
    <input id="required" formControlName="required">
    <button>Guardar</button>
  </form>`,
})
class ValidationExample {
  maximum = signal(100);
  businessError = signal<string | null>(null);
  saved = false;
  form = new FormGroup({ amount: new FormControl<number | null>(null), date: new FormControl(''), required: new FormControl('', Validators.required) });
}

@Component({
  imports: [FormsModule, ...FIELD_VALIDATION],
  template: `<form #entryForm="ngForm"><input name="area" type="number" [(ngModel)]="area" [appFieldError]="area > 3 ? 'Supera la finca.' : null"><button [disabled]="entryForm.invalid">Guardar</button></form>`,
})
class TemplateValidationExample { area = 0; }

describe('Validación compartida de formularios', () => {
  async function setup() {
    const fixture = TestBed.createComponent(ValidationExample);
    fixture.detectChanges(); await fixture.whenStable();
    return fixture;
  }
  it('marca el exceso en rojo, conserva la ayuda y limpia el error al corregirlo', async () => {
    const fixture = await setup();
    const c = fixture.componentInstance, input = fixture.nativeElement.querySelector('#amount') as HTMLInputElement;
    c.form.controls.amount.setValue(100.01); fixture.detectChanges(); await fixture.whenStable();
    expect(input.classList.contains('field-invalid')).toBe(true);
    expect(input.getAttribute('aria-invalid')).toBe('true');
    expect(input.getAttribute('aria-describedby')).toContain('amount-hint');
    expect(fixture.nativeElement.textContent).toContain('El máximo permitido es 100');
    c.form.controls.amount.setValue(100); fixture.detectChanges(); await fixture.whenStable();
    expect(input.hasAttribute('aria-invalid')).toBe(false);
    expect(input.getAttribute('aria-describedby')).toBe('amount-hint');
    expect(c.form.controls.amount.valid).toBe(true);
    fixture.destroy();
  });
  it('valida negativos, decimales, cambios de límite y errores entre campos', async () => {
    const fixture = await setup(), c = fixture.componentInstance;
    for (const invalid of [-1, 1.001]) {
      c.form.controls.amount.setValue(invalid); fixture.detectChanges();
      expect(c.form.controls.amount.invalid).toBe(true);
    }
    c.form.controls.amount.setValue(50); fixture.detectChanges();
    c.maximum.set(40); fixture.detectChanges(); await fixture.whenStable(); fixture.detectChanges();
    expect(c.form.controls.amount.invalid).toBe(true);
    c.maximum.set(100); fixture.detectChanges(); await fixture.whenStable(); fixture.detectChanges();
    expect(c.form.controls.amount.valid).toBe(true);
    c.businessError.set('El abono supera el saldo.'); fixture.detectChanges();
    expect(c.form.controls.amount.invalid).toBe(true);
    expect(fixture.nativeElement.textContent).toContain('El abono supera el saldo.');
    c.businessError.set(null); fixture.detectChanges();
    expect(c.form.controls.amount.valid).toBe(true);
    fixture.destroy();
  });
  it('valida fechas, bloquea el envío inválido y muestra los campos obligatorios después del intento', async () => {
    const fixture = await setup(), c = fixture.componentInstance;
    c.form.controls.date.setValue('2027-01-01'); fixture.detectChanges();
    expect(c.form.controls.date.invalid).toBe(true);
    fixture.nativeElement.querySelector('form').dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
    fixture.detectChanges();
    expect(c.saved).toBe(false);
    expect(fixture.nativeElement.querySelector('#required').getAttribute('aria-invalid')).toBe('true');
    c.form.controls.required.setValue('Completo'); c.form.controls.date.setValue('2026-12-31'); fixture.detectChanges();
    fixture.nativeElement.querySelector('form').dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
    expect(c.saved).toBe(true);
    fixture.destroy();
  });
  it('señala errores del servidor y permite corregirlos para volver a guardar', async () => {
    const fixture = await setup(), c = fixture.componentInstance;
    setServerFieldErrors(c.form, { error: { errors: { amount: ['El saldo cambió.'], desconocido: ['Sin control'] } } });
    fixture.detectChanges();
    expect(fixture.nativeElement.textContent).toContain('El saldo cambió.');
    c.form.controls.amount.setValue(10); fixture.detectChanges();
    expect(c.form.controls.amount.valid).toBe(true);
    fixture.destroy();
  });
  it('actualiza Guardar al corregir un límite entre campos en formularios con ngModel', async () => {
    const fixture = TestBed.createComponent(TemplateValidationExample);
    fixture.detectChanges(); await fixture.whenStable();
    const input = fixture.nativeElement.querySelector('input') as HTMLInputElement;
    const button = fixture.nativeElement.querySelector('button') as HTMLButtonElement;
    for (const [value, disabled] of [['9', true], ['3', false]] as const) {
      input.value = value; input.dispatchEvent(new Event('input'));
      fixture.detectChanges(); await fixture.whenStable();
      expect(button.disabled).toBe(disabled);
    }
    fixture.destroy();
  });
});
