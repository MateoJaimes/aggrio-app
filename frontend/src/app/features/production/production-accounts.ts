import { Component, input, output } from '@angular/core';

@Component({
  selector: 'app-production-accounts',
  standalone: true,
  templateUrl: './production-accounts.html',
  styleUrl: './production-accounts.scss',
})
export class ProductionAccounts {
  readonly report = input.required<Record<string, unknown>>();
  readonly scope = input('Cuentas de todos los cultivos');
  readonly cropSelected = input(false);
  readonly payments = output<void>();
  private readonly formatter = new Intl.NumberFormat('es-CO', {
    style: 'currency',
    currency: 'COP',
    maximumFractionDigits: 2,
  });
  currency(key: string) {
    return this.formatter.format(Number(this.report()[key] ?? 0));
  }
  loss() {
    return Number(this.report()['resultado']) < 0;
  }
}
