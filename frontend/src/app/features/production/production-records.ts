import { DatePipe } from '@angular/common';
import { Component, input, output } from '@angular/core';
import { FormsModule } from '@angular/forms';

export interface ProductionRecordView {
  id: number;
  name: string;
  context: string;
  date?: string;
  state: string;
  value?: string;
  archived: boolean;
  editable: boolean;
  origin: string;
  warnings: string[];
  recommendation: boolean;
}
export type RecordAction =
  'detail' | 'edit' | 'measure' | 'review' | 'recommendation' | 'guide' | 'cycle';

@Component({
  selector: 'app-production-records',
  standalone: true,
  imports: [DatePipe, FormsModule],
  templateUrl: './production-records.html',
  styleUrl: './production-records.scss',
})
export class ProductionRecords {
  readonly section = input.required<string>();
  readonly area = input('cultivos');
  readonly title = input('');
  readonly hint = input('');
  readonly emptyTitle = input('Todavía no hay registros');
  readonly actionLabel = input('Añadir');
  readonly records = input<ProductionRecordView[]>([]);
  readonly total = input(0);
  readonly search = input('');
  readonly page = input(1);
  readonly pages = input(1);
  readonly busy = input(false);
  readonly canCreate = input(false);
  readonly create = output<void>();
  readonly download = output<void>();
  readonly searchChanged = output<string>();
  readonly pageChanged = output<number>();
  readonly action = output<{ id: number; action: RecordAction }>();

  readonly icons: Partial<Record<string, string>> = {
    cultivos: 'M12 21V11M12 15C5 15 3 11 3 6c5 0 9 2 9 7M12 11c0-5 3-8 9-8 0 6-3 9-9 9',
    trabajo: 'M8 4H5v17h14V4h-3M8 3h8v4H8zM8 12h8M8 16h5',
    sanidad: 'M12 3 3 7v6c0 4 9 8 9 8s9-4 9-8V7zM8 12h8M12 8v8',
    dinero: 'M5 3h14v18l-3-2-4 2-4-2-3 2V3ZM8 7h8M8 11h8M8 15h4',
  };
}
