import { Component, computed, input, output } from '@angular/core';
import { FormsModule } from '@angular/forms';

interface ContextOption {
  id: number;
  nombre: string;
  lote_id?: number;
}

@Component({
  selector: 'app-production-workspace',
  standalone: true,
  imports: [FormsModule],
  templateUrl: './production-workspace.html',
  styleUrl: './production-workspace.scss',
})
export class ProductionWorkspace {
  readonly area = input('cultivos');
  readonly section = input.required<string>();
  readonly farms = input<ContextOption[]>([]);
  readonly plots = input<ContextOption[]>([]);
  readonly crops = input<ContextOption[]>([]);
  readonly farmId = input(0);
  readonly plotId = input(0);
  readonly cropId = input(0);
  readonly includeArchived = input(false);
  readonly sectionSelected = output<string>();
  readonly farmSelected = output<number>();
  readonly plotSelected = output<number>();
  readonly cropSelected = output<number>();
  readonly archivedChanged = output<boolean>();

  private readonly navigation = {
    cultivos: [
      {
        id: 'cultivos',
        label: 'Cultivos y siembras',
        description: 'Lo que sembraste y sus ciclos',
        sections: [
          { id: 'cultivos', label: 'Cultivos', description: 'Consulta y registra tus cultivos.' },
          {
            id: 'ciclos',
            label: 'Siembras y cortes',
            description: 'Fechas, superficie y producción esperada.',
          },
        ],
      },
      {
        id: 'seguimiento',
        label: 'Seguimiento',
        description: 'Cómo va creciendo tu cultivo',
        sections: [
          {
            id: 'fenologia',
            label: 'Etapas del cultivo',
            description: 'Registra floración, frutos y maduración.',
          },
          {
            id: 'monitoreos_plantas',
            label: 'Mediciones por planta',
            description: 'Anota altura, hojas y estado de cada planta.',
          },
        ],
      },
      {
        id: 'preparacion',
        label: 'Preparar la siembra',
        description: 'Variedades, materiales y planes',
        sections: [
          {
            id: 'variedades',
            label: 'Variedades',
            description: 'Características y condiciones de cada variedad.',
          },
          {
            id: 'material_vegetal',
            label: 'Material de siembra',
            description: 'Semillas, plántulas y su origen.',
          },
          {
            id: 'plantillas_siembra',
            label: 'Tareas de siembra',
            description: 'Labores que puedes repetir en tus planes.',
          },
          {
            id: 'planes_siembra',
            label: 'Planes de siembra',
            description: 'Organiza dónde y cuándo vas a sembrar.',
          },
        ],
      },
    ],
    trabajo: [
      {
        id: 'campo',
        label: 'Trabajo en campo',
        description: 'Actividades y cuidado del cultivo',
        sections: [
          {
            id: 'labores',
            label: 'Actividades',
            description: 'Anota lo que hiciste o programa el trabajo.',
          },
          {
            id: 'riegos',
            label: 'Riegos',
            description: 'Agua aplicada, duración y superficie regada.',
          },
        ],
      },
      {
        id: 'cosecha',
        label: 'Cosecha y entrega',
        description: 'Del campo al destino del producto',
        sections: [
          {
            id: 'cosechas',
            label: 'Cosechas',
            description: 'Registra lo recogido, su calidad y pérdidas.',
          },
          {
            id: 'transportes',
            label: 'Transportes',
            description: 'Controla las cargas y sus entregas.',
          },
          {
            id: 'recepciones',
            label: 'Recepción del producto',
            description: 'Comprueba peso y condiciones al recibirlo.',
          },
        ],
      },
    ],
    dinero: [
      {
        id: 'cuentas',
        label: 'Resumen y presupuesto',
        description: 'Revisa y planea tus cuentas',
        sections: [
          {
            id: 'resumen',
            label: 'Resumen de cuentas',
            description: 'Ingresos, gastos y resultados de tu finca.',
          },
          {
            id: 'presupuestos',
            label: 'Presupuestos',
            description: 'Planea cuánto invertir en cada ciclo.',
          },
        ],
      },
      {
        id: 'gastos',
        label: 'Gastos',
        description: 'Costos e inversiones del cultivo',
        sections: [
          {
            id: 'costos',
            label: 'Gastos registrados',
            description: 'Anota pagos por insumos, trabajo y equipos.',
          },
          {
            id: 'repartos',
            label: 'Distribuir un gasto',
            description: 'Asigna un gasto compartido a varios cultivos.',
          },
        ],
      },
      {
        id: 'ventas',
        label: 'Ventas y pagos',
        description: 'Lo vendido y el dinero recibido',
        sections: [
          {
            id: 'ventas',
            label: 'Ventas',
            description: 'Comprador, cantidad y valor de cada venta.',
          },
          {
            id: 'cobros',
            label: 'Pagos recibidos',
            description: 'Registra abonos y consulta lo pendiente.',
          },
        ],
      },
    ],
    detalles: [
      {
        id: 'finca',
        label: 'Mi finca',
        description: 'Ubicación, superficie e infraestructura',
        sections: [
          {
            id: 'parametros',
            label: 'Datos de la finca',
            description: 'Completa los datos de tu finca y sus lotes.',
          },
        ],
      },
      {
        id: 'recursos',
        label: 'Suelo y agua',
        description: 'Conoce los recursos de tu finca',
        sections: [
          {
            id: 'analisis',
            label: 'Análisis de suelo',
            description: 'Resultados del laboratorio y del muestreo.',
          },
          {
            id: 'fuentes_agua',
            label: 'Fuentes de agua',
            description: 'Origen del agua, caudal y concesiones.',
          },
        ],
      },
      {
        id: 'documentos',
        label: 'Documentos y opciones',
        description: 'Certificados y listas de uso frecuente',
        sections: [
          {
            id: 'certificaciones',
            label: 'Certificados',
            description: 'Certificaciones de la finca y su vigencia.',
          },
          {
            id: 'catalogos',
            label: 'Mis opciones',
            description: 'Organiza nombres que usas en los formularios.',
          },
        ],
      },
    ],
    sanidad: [
      {
        id: 'detectar',
        label: 'Problemas detectados',
        description: 'Qué observaste y qué parte está afectada',
        sections: [
          {
            id: 'sanidad_casos',
            label: 'Problemas detectados',
            description: 'Registra el problema y la primera revisión.',
          },
        ],
      },
      {
        id: 'actuar',
        label: 'Medidas y tratamientos',
        description: 'Qué decidiste hacer y qué aplicaste',
        sections: [
          {
            id: 'sanidad_tratamientos',
            label: 'Medidas y tratamientos',
            description: 'Registra la decisión y la aplicación realizada.',
          },
        ],
      },
      {
        id: 'revisar',
        label: 'Revisiones y resultados',
        description: 'Cómo evolucionó el problema',
        sections: [
          {
            id: 'sanidad_seguimientos',
            label: 'Revisiones y resultados',
            description: 'Compara las observaciones y define qué sigue.',
          },
        ],
      },
    ],
  };
  readonly groups = computed(
    () => this.navigation[this.area() as keyof typeof this.navigation] ?? this.navigation.cultivos,
  );
  readonly activeGroup = computed(
    () =>
      this.groups().find((group) => group.sections.some((item) => item.id === this.section())) ??
      this.groups()[0],
  );
  readonly context = computed(() =>
    [
      this.farms().find((farm) => farm.id === this.farmId())?.nombre ?? 'Todas las fincas',
      this.plots().find((plot) => plot.id === this.plotId())?.nombre,
      this.crops().find((crop) => crop.id === this.cropId())?.nombre,
    ]
      .filter(Boolean)
      .join(' · '),
  );
  private lastSection = new Map<string, string>();

  chooseGroup(id: string) {
    this.lastSection.set(this.area() + '/' + this.activeGroup().id, this.section());
    const group = this.groups().find((group) => group.id === id);
    if (group && group.id !== this.activeGroup().id)
      this.sectionSelected.emit(
        this.lastSection.get(this.area() + '/' + id) ?? group.sections[0].id,
      );
  }
  cropLabel(crop: ContextOption) {
    const plot = this.plots().find((plot) => plot.id === crop.lote_id);
    return crop.nombre + (plot ? ' · ' + plot.nombre : '');
  }
}
