import { DatePipe } from '@angular/common';
import { Component, computed, input, output } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { FIELD_VALIDATION } from '../../shared/field-validation';
import { ProducerProfile } from './campo-api';

@Component({
  selector: 'app-producer-account',
  standalone: true,
  imports: [DatePipe, FormsModule, RouterLink, ...FIELD_VALIDATION],
  templateUrl: './producer-account.html',
  styleUrl: './producer-account.scss',
})
export class ProducerAccount {
  readonly profile = input<ProducerProfile | null>(null);
  readonly name = input('');
  readonly phone = input('');
  readonly email = input('');
  readonly busy = input(false);
  readonly nameChanged = output<string>();
  readonly phoneChanged = output<string>();
  readonly saveRequested = output<void>();
  readonly displayName = computed(() => this.profile()?.name || this.name() || 'Tu perfil');
  readonly initials = computed(() =>
    this.displayName()
      .trim()
      .split(/\s+/)
      .slice(0, 2)
      .map((part) => part[0])
      .join('')
      .toLocaleUpperCase('es-CO'),
  );
  readonly registration = computed(() => this.profile()?.registration);
  readonly location = computed(() =>
    [this.registration()?.city, this.registration()?.department, this.registration()?.country]
      .filter(Boolean)
      .join(', '),
  );
  readonly document = computed(() =>
    [this.registration()?.id_type, this.registration()?.id_number].filter(Boolean).join(' '),
  );
  readonly namePattern = /\S/;
  readonly phonePattern = /^[0-9+() .-]{5,30}$/;
  readonly accessLabel = computed(() => {
    const status = this.registration()?.status;
    return (
      (
        {
          approved: 'Acceso aprobado',
          pending: 'Solicitud pendiente',
          waitlisted: 'Solicitud en espera',
          denied: 'Solicitud rechazada',
        } as Record<string, string>
      )[status ?? ''] ?? 'Estado no disponible'
    );
  });
}
