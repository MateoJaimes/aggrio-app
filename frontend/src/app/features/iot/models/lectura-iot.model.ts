import { Lote } from '../../lots/models/lote.model';
import measurementRanges from '../../../../../../resources/data/measurement-limits.json';

export function measurementLimits(type: TipoMedicion) {
  const [, min, max] = measurementRanges[type];
  return { min: Number(min), max: Number(max) };
}

export type TipoMedicion = (typeof TIPOS_MEDICION)[number]['value'];

export interface LecturaIot {
  id: number;
  lote_id: number;
  lote?: Lote;
  mac_dispositivo?: string | null;
  tipo_medicion: TipoMedicion;
  valor: number | string;
  unidad: string;
  fecha_medicion: string;
  created_at?: string;
  updated_at?: string;
}

export interface LecturaIotPayload {
  lote_id: number;
  mac_dispositivo?: string | null;
  tipo_medicion: TipoMedicion;
  valor: number;
  unidad: string;
  fecha_medicion: string;
}

export const TIPOS_MEDICION = [
  { value: 'temperatura', label: 'Temperatura', unit: '°C' },
  { value: 'temperatura_maxima', label: 'Temperatura máxima', unit: '°C' },
  { value: 'temperatura_minima', label: 'Temperatura mínima', unit: '°C' },
  { value: 'temperatura_suelo', label: 'Temperatura del suelo', unit: '°C' },
  { value: 'humedad_suelo', label: 'Humedad del suelo', unit: '%' },
  { value: 'radiacion_solar', label: 'Radiación solar', unit: 'W/m2' },
  { value: 'humedad_ambiente', label: 'Humedad ambiente', unit: '%' },
  { value: 'precipitacion', label: 'Precipitación', unit: 'mm' },
  { value: 'velocidad_viento', label: 'Velocidad del viento', unit: 'm/s' },
  { value: 'direccion_viento', label: 'Dirección del viento', unit: '°' },
  { value: 'ph_agua', label: 'pH del agua', unit: 'pH' },
  { value: 'conductividad_agua', label: 'Conductividad eléctrica del agua', unit: 'mS/cm' },
] as const;
