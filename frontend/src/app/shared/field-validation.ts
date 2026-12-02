import { ChangeDetectorRef, Directive, DoCheck, ElementRef, forwardRef, inject, Injector, Input, OnDestroy, OnInit, Renderer2 } from '@angular/core';
import { AbstractControl, ControlContainer, NG_VALIDATORS, NgControl, ValidationErrors, Validator } from '@angular/forms';

let feedbackSequence = 0;

/** Shared numeric/date constraints and accessible feedback for Angular form controls. */
@Directive({
  selector: 'input[ngModel],input[formControlName],textarea[ngModel],textarea[formControlName],select[ngModel],select[formControlName]',
  standalone: true,
  providers: [{ provide: NG_VALIDATORS, useExisting: forwardRef(() => FieldValidation), multi: true }],
  host: { '[attr.min]': 'min', '[attr.max]': 'max', '[attr.step]': 'step' },
})
export class FieldValidation implements Validator, OnInit, DoCheck, OnDestroy {
  private readonly element = inject<ElementRef<HTMLInputElement>>(ElementRef);
  private readonly renderer = inject(Renderer2);
  private readonly injector = inject(Injector);
  private readonly changeDetector = inject(ChangeDetectorRef);
  private control?: NgControl;
  private feedback?: HTMLElement;
  private readonly feedbackId = `field-feedback-${++feedbackSequence}`;
  private previousConstraints = '';
  private changed = () => {};
  private destroyed = false;
  @Input() appFieldError: string | null = null;
  @Input() min: number | string | null = null;
  @Input() max: number | string | null = null;
  @Input() step: number | string | null = null;

  ngOnInit() { this.control = this.injector.get(NgControl); }
  registerOnValidatorChange(fn: () => void) { this.changed = fn; }

  validate(control: AbstractControl): ValidationErrors | null {
    const input = this.element.nativeElement;
    if (this.appFieldError) return { fieldLimit: this.appFieldError };
    if (control.value === null || control.value === undefined || control.value === '') {
      return input.validity?.badInput ? { fieldLimit: 'Ingresa un número válido.' } : null;
    }
    if (input.type === 'number') {
      const value = Number(control.value);
      if (!Number.isFinite(value)) return { fieldLimit: 'Ingresa un número válido.' };
      if (this.min !== null && value < Number(this.min)) return { fieldLimit: `El mínimo permitido es ${this.format(this.min)}.` };
      if (this.max !== null && value > Number(this.max)) return { fieldLimit: `El máximo permitido es ${this.format(this.max)}.` };
      if (this.step && this.step !== 'any') {
        const step = Number(this.step), base = Number(this.min || 0);
        const quotient = (value - base) / step;
        if (step > 0 && Math.abs(quotient - Math.round(quotient)) > Math.max(0.000001, Math.abs(quotient) * Number.EPSILON * 8)) {
          return { fieldLimit: step === 1 ? 'Ingresa un número entero.' : `Usa incrementos de ${this.format(this.step)}.` };
        }
      }
    }
    if (['date', 'datetime-local'].includes(input.type)) {
      if (this.min && String(control.value) < String(this.min)) return { fieldLimit: `La fecha mínima es ${this.min}.` };
      if (this.max && String(control.value) > String(this.max)) return { fieldLimit: `La fecha máxima es ${this.max}.` };
    }
    if (input.type === 'time' && !/^\d{2}:\d{2}$/.test(String(control.value))) return { fieldLimit: 'Usa horas y minutos (HH:MM).' };
    return null;
  }

  ngDoCheck() {
    const input = this.element.nativeElement;
    const signature = JSON.stringify([this.min, this.max, this.step, input.type, this.appFieldError]);
    if (signature !== this.previousConstraints) {
      this.previousConstraints = signature;
      const serverError = this.control?.errors?.['server'];
      this.changed();
      if (serverError) this.control?.control?.setErrors({ ...this.control.errors, server: serverError });
      queueMicrotask(() => { if (!this.destroyed) this.changeDetector.markForCheck(); });
    }
    const control = this.control;
    const errors = control?.errors;
    const show = !!control && !control.disabled && !!errors && (control.dirty || control.touched || !!errors['fieldLimit']);
    const message = show ? this.message(errors!) : '';
    if (message) {
      this.renderer.addClass(input, 'field-invalid');
      this.renderer.setAttribute(input, 'aria-invalid', 'true');
      if (!this.feedback) {
        this.feedback = this.renderer.createElement('small');
        this.renderer.setAttribute(this.feedback, 'id', this.feedbackId);
        this.renderer.addClass(this.feedback, 'field-validation-feedback');
        this.renderer.setAttribute(this.feedback, 'role', 'alert');
        this.renderer.insertBefore(input.parentNode, this.feedback, input.nextSibling);
      }
      this.renderer.setProperty(this.feedback, 'textContent', message);
      const ids = new Set((input.getAttribute('aria-describedby') || '').split(' ').filter(Boolean));
      ids.add(this.feedbackId);
      this.renderer.setAttribute(input, 'aria-describedby', [...ids].join(' '));
    } else if (this.feedback) {
      this.renderer.removeClass(input, 'field-invalid');
      this.renderer.removeAttribute(input, 'aria-invalid');
      this.removeFeedback();
    }
  }

  private message(errors: ValidationErrors): string {
    if (errors['fieldLimit']) return errors['fieldLimit'];
    if (errors['server']) return errors['server'];
    if (errors['required']) return 'Completa este campo.';
    if (errors['min']) return `El mínimo permitido es ${this.format(errors['min'].min)}.`;
    if (errors['max']) return `El máximo permitido es ${this.format(errors['max'].max)}.`;
    if (errors['email']) return 'Ingresa un correo válido.';
    if (errors['minlength']) return `Usa al menos ${errors['minlength'].requiredLength} caracteres.`;
    if (errors['maxlength']) return `Usa máximo ${errors['maxlength'].requiredLength} caracteres.`;
    if (errors['pattern']) return 'Revisa el formato de este campo.';
    return 'Revisa el valor de este campo.';
  }
  private format(value: string | number) { return new Intl.NumberFormat('es-CO', { maximumFractionDigits: 8 }).format(Number(value)); }
  private removeFeedback() {
    const input = this.element.nativeElement;
    if (this.feedback?.parentNode) this.renderer.removeChild(this.feedback.parentNode, this.feedback);
    this.feedback = undefined;
    const ids = (input.getAttribute('aria-describedby') || '').split(' ').filter((id) => id && id !== this.feedbackId);
    if (ids.length) this.renderer.setAttribute(input, 'aria-describedby', ids.join(' '));
    else this.renderer.removeAttribute(input, 'aria-describedby');
  }
  ngOnDestroy() { this.destroyed = true; this.removeFeedback(); }
}

/** Guard submissions even in forms whose button stays enabled until the first attempt. */
@Directive({ selector: 'form', standalone: true })
export class FormValidation implements OnInit, OnDestroy {
  private readonly element = inject<ElementRef<HTMLFormElement>>(ElementRef);
  private readonly container = inject(ControlContainer, { optional: true, self: true });
  private readonly guard = (event: Event) => {
    if (this.container?.control?.invalid) {
      this.container.control.markAllAsTouched();
      event.preventDefault();
      event.stopImmediatePropagation();
      this.element.nativeElement.querySelector<HTMLElement>('.field-invalid')?.focus();
    }
  };
  ngOnInit() { this.element.nativeElement.addEventListener('submit', this.guard, true); }
  ngOnDestroy() { this.element.nativeElement.removeEventListener('submit', this.guard, true); }
}

export const FIELD_VALIDATION = [FieldValidation, FormValidation] as const;

export function setServerFieldErrors(form: AbstractControl, response: unknown) {
  const errors = (response as { error?: { errors?: Record<string, string[]> } })?.error?.errors;
  for (const [key, messages] of Object.entries(errors ?? {})) {
    const control = form.get(key);
    if (control) {
      control.setErrors({ ...control.errors, server: messages.join(' ') });
      control.markAsTouched();
    }
  }
}
