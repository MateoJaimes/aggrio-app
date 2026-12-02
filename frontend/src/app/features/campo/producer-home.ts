import { CurrencyPipe, DecimalPipe } from '@angular/common';
import { Component, input, output } from '@angular/core';
import { RouterLink } from '@angular/router';
import { Farm, Summary } from './campo-api';

interface OperationChart {
  title: string;
  unit: string;
  rows: { label: string; value: number }[];
}

@Component({
  selector: 'app-producer-home',
  standalone: true,
  imports: [CurrencyPipe, DecimalPipe, RouterLink],
  templateUrl: './producer-home.html',
  styleUrl: './producer-home.scss',
})
export class ProducerHome {
  readonly farm = input<Farm>();
  readonly hasFarms = input(false);
  readonly loading = input(false);
  readonly busy = input(false);
  readonly operational = input(false);
  readonly plotCount = input(0);
  readonly summary = input<Summary | null>(null);
  readonly charts = input<OperationChart[]>([]);
  readonly iotEnabled = input(false);
  readonly farmRegistration = output<void>();
  readonly farmPreparation = output<void>();
  readonly firstPlot = output<void>();
  readonly viewFarm = output<void>();
  readonly refresh = output<void>();
  readonly record = output<{ section: string; create: boolean }>();

  readonly taskGroups = [
    {
      title: 'En el campo',
      description: 'Cultivos, trabajo y cosecha',
      tasks: [
        {
          section: 'cultivos',
          label: 'Registrar un cultivo',
          description: 'Qué sembraste y en qué lote.',
          needsPlot: true,
          create: true,
          icon: 'M12 21V11M12 15C5 15 3 11 3 6c5 0 9 2 9 7M12 11c0-5 3-8 9-8 0 6-3 9-9 9',
        },
        {
          section: 'labores',
          label: 'Anotar el trabajo de hoy',
          description: 'Riego, siembra, poda u otra labor.',
          needsPlot: true,
          create: true,
          icon: 'M8 4H5v17h14V4h-3M8 3h8v4H8zM8 12h8M8 16h5',
        },
        {
          section: 'cosechas',
          label: 'Registrar una cosecha',
          description: 'Cuánto recogiste y su calidad.',
          needsPlot: true,
          create: true,
          icon: 'M3 10h18l-2 11H5L3 10ZM7 10l5-8 5 8M9 14v3M15 14v3',
        },
      ],
    },
    {
      title: 'Mis cuentas',
      description: 'Gastos, ventas y pagos',
      tasks: [
        {
          section: 'costos',
          label: 'Anotar un gasto',
          description: 'Insumos, jornales o compras.',
          needsPlot: false,
          create: true,
          icon: 'M5 3h14v18l-3-2-4 2-4-2-3 2V3ZM8 7h8M8 11h8M8 15h4',
        },
        {
          section: 'ventas',
          label: 'Anotar una venta',
          description: 'Qué vendiste y cuánto te pagaron.',
          needsPlot: true,
          create: true,
          icon: 'M3 9h18M5 9v12h14V9M3 9l3-6h12l3 6M9 21v-7h6v7',
        },
        {
          section: 'resumen',
          label: 'Ver mis cuentas',
          description: 'Resultados y dinero por recibir.',
          needsPlot: false,
          create: false,
          icon: 'M4 3v18h17M8 16v-5M13 16V6M18 16V9',
        },
      ],
    },
  ];
  disabled(task: { section: string; needsPlot: boolean }) {
    if (this.loading() || this.busy()) return true;
    return (
      task.section !== 'resumen' &&
      (!this.operational() || (task.needsPlot && this.plotCount() === 0))
    );
  }
  chartMaximum(chart: OperationChart) {
    return Math.max(1, ...chart.rows.map((row) => row.value));
  }
}
