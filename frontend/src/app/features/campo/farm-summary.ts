import { DecimalPipe } from '@angular/common';
import { Component, input, output } from '@angular/core';
import { Farm } from './campo-api';

@Component({
  selector: 'app-farm-summary',
  standalone: true,
  imports: [DecimalPipe],
  templateUrl: './farm-summary.html',
  styleUrl: './farm-summary.scss',
})
export class FarmSummary {
  readonly farm = input.required<Farm>();
  readonly statusLabel = input.required<string>();
  readonly editing = input(false);
  readonly busy = input(false);
  readonly editRequested = output<void>();
  readonly detailsRequested = output<void>();
}
