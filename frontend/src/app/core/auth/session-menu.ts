import { Component, inject, input, output, signal } from '@angular/core';
import { Router } from '@angular/router';
import { Observable } from 'rxjs';

import { AuthService } from './auth.service';

/**
 * Identidad del usuario y cierre de sesión, para el pie de la barra lateral.
 *
 * Distingue las dos formas de terminar una sesión (RF004):
 *  - «Cerrar sesión» revoca el par de tokens de ESTE dispositivo.
 *  - «Cerrar en todos los dispositivos» revoca todos los tokens del usuario.
 */
@Component({
  selector: 'app-session-menu',
  standalone: true,
  template: `
    @if (user(); as currentUser) {
      <div class="session">
        <div class="identity">
          <span class="avatar" aria-hidden="true">{{ initials(currentUser.name) }}</span>
          <span class="who">
            <strong [title]="currentUser.name">{{ currentUser.name }}</strong>
            <small [title]="currentUser.email">{{ currentUser.email }}</small>
          </span>
        </div>

        @if (currentUser.is_superadmin) {
          <span class="role">Superadmin</span>
        }

        @if (showAccount()) {
          <button
            type="button"
            class="account"
            [class.active]="accountActive()"
            [attr.aria-current]="accountActive() ? 'page' : null"
            [disabled]="accountDisabled()"
            (click)="accountSelected.emit()"
          >
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 21v-2a4 4 0 0 1 4-4h8a4 4 0 0 1 4 4v2 M12 3a4 4 0 1 0 0 8 4 4 0 0 0 0-8" /></svg>
            <span>Mi cuenta</span>
            <svg class="chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7" /></svg>
          </button>
        }

        @if (error()) {
          <p class="session-error" role="alert">{{ error() }}</p>
        }

        <button type="button" class="logout" (click)="logout()" [disabled]="isBusy()">
          {{ isBusy() ? 'Cerrando…' : 'Cerrar sesión' }}
        </button>

      </div>
    }
  `,
  styles: [
    `
      :host { display: block; flex: 0 0 auto; min-width: 0; margin-top: auto; }
      .session { display: grid; gap: .55rem; padding: .9rem; border: 1px solid #ffffff1f; border-radius: 1rem; background: #ffffff0d; }
      .identity { display: flex; gap: .6rem; align-items: center; min-width: 0; }
      .avatar { display: grid; flex: none; width: 2rem; height: 2rem; place-items: center; border-radius: 50%; background: var(--aggrio-action); color: #fff; font-size: .78rem; font-weight: 700; }
      .who { display: grid; min-width: 0; }
      .who strong { overflow: hidden; color: #fff; font-size: .86rem; text-overflow: ellipsis; white-space: nowrap; }
      .who small { overflow: hidden; color: #ffffff9e; font-size: .72rem; text-overflow: ellipsis; white-space: nowrap; }
      .role { justify-self: start; padding: .15rem .5rem; border-radius: 999px; background: #ec1c2133; color: #fff; font-size: .66rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }
      .session-error { margin: 0; color: #fecaca; font-size: .74rem; }
      button { width: 100%; border: 0; border-radius: var(--aggrio-control-radius); font: inherit; cursor: pointer; }
      button:disabled { cursor: wait; opacity: .55; }
      .account { display: flex; align-items: center; gap: .6rem; min-height: 2.75rem; padding: .6rem .7rem; color: #fff; background: transparent; font-size: .82rem; font-weight: 700; text-align: left; }
      .account svg { flex: none; width: 1rem; height: 1rem; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
      .account .chevron { width: .85rem; margin-left: auto; }
      .account:hover:not(:disabled) { background: #ffffff14; }
      .account.active { background: var(--aggrio-button-background); }
      .account:disabled { cursor: not-allowed; }
      .logout { padding: .6rem .7rem; background: #ffffff17; color: #fff; font-size: .82rem; font-weight: 700; }
      .logout:hover:not(:disabled) { background: #ffffff2b; }
      button:focus-visible { outline: 2px solid #fff; outline-offset: 2px; }
    `,
  ],
})
export class SessionMenu {
  readonly showAccount = input(false);
  readonly accountActive = input(false);
  readonly accountDisabled = input(false);
  readonly accountSelected = output<void>();
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);

  readonly user = this.auth.currentUser;
  readonly isBusy = signal(false);
  readonly error = signal('');

  logout(): void {
    this.end(() => this.auth.logout());
  }

  logoutAll(): void {
    const confirmed = window.confirm(
      'Se cerrarán todas tus sesiones, incluida la de la aplicación móvil. ¿Continuar?',
    );

    if (confirmed) {
      this.end(() => this.auth.logoutAll());
    }
  }

  initials(name: string): string {
    return name
      .split(' ')
      .filter(Boolean)
      .slice(0, 2)
      .map((part) => part[0]?.toLocaleUpperCase() ?? '')
      .join('');
  }

  private end(revoke: () => Observable<void>): void {
    if (this.isBusy()) {
      return;
    }

    this.isBusy.set(true);
    this.error.set('');

    revoke().subscribe({
      next: () => {
        this.isBusy.set(false);
        void this.router.navigate(['/auth/login']);
      },
      error: () => {
        // revokeThen() ya limpió la sesión local; sólo queda salir.
        this.isBusy.set(false);
        void this.router.navigate(['/auth/login']);
      },
    });
  }
}
