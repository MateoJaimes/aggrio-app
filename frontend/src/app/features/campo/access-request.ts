import { FIELD_VALIDATION } from '../../shared/field-validation';
import { BrandLogo } from '../../shared/brand-logo';
import { CommonModule } from '@angular/common';
import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { HttpClient } from '@angular/common/http';
import { Title } from '@angular/platform-browser';
import { environment } from '../../../environments/environment';
import {
  COLOMBIA,
  COLOMBIA_DEPARTMENTS,
  colombiaMunicipalities,
} from '../../shared/colombia-locations';

@Component({
  standalone: true,
  imports: [...FIELD_VALIDATION, BrandLogo, CommonModule, FormsModule, RouterLink],
  templateUrl: './access-request.html',
  styleUrl: './access-request.scss',
})
export class AccessRequestPage {
  constructor() {
    inject(Title).setTitle('CAMPUS AGRO · IA LAB | Solicitar acceso');
  }
  private http = inject(HttpClient);
  readonly busy = signal(false);
  readonly error = signal('');
  readonly notice = signal('');
  readonly departments = COLOMBIA_DEPARTMENTS;
  data = {
    firstname: '',
    lastname: '',
    id_type: '',
    id_number: '',
    email: '',
    landname: '',
    country: COLOMBIA,
    department: '',
    city: '',
    consent: false,
  };
  municipalities(): string[] {
    return colombiaMunicipalities(this.data.department);
  }
  departmentChanged(department: string): void {
    this.data.department = department;
    this.data.city = '';
  }
  submit() {
    if (this.busy()) return;
    this.busy.set(true);
    this.error.set('');
    this.http
      .post<{ message: string }>(`${environment.apiUrl}/access-requests`, {
        ...this.data,
        country: COLOMBIA,
      })
      .subscribe({
        next: (r) => {
          this.notice.set(r.message);
          this.busy.set(false);
        },
        error: (e) => {
          this.busy.set(false);
          this.error.set(
            e.error?.errors
              ? Object.values(e.error.errors).flat().join(' ')
              : (e.error?.message ?? 'No se pudo enviar. Revisa tu conexión e intenta de nuevo.'),
          );
        },
      });
  }
}
