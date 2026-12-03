export type AgrupacionAnalitica = 'servicio' | 'profesional' | 'sucursal';
export type MetricaGrafico = 'ingresos_netos' | 'sesiones_atendidas';
export type FormatoAnalitica = 'pdf' | 'excel';

export interface AnaliticaAbilities {
  ver: boolean;
  exportar: boolean;
  pdf: boolean;
}

export interface AnaliticaSucursal {
  id: number;
  codigo: string;
  nombre: string;
}

export interface AnaliticaMetricas {
  ingresos_brutos: string;
  anulaciones: string;
  ingresos_netos: string;
  inscripciones: number;
  sesiones_programadas: number;
  sesiones_atendidas: number;
  sesiones_faltadas: number;
  sesiones_canceladas: number;
  sesiones_pendientes: number;
  sesiones_reprogramadas: number;
  porcentaje_asistencia: number;
}

export interface AnaliticaVariacion {
  absoluta: string | number;
  porcentaje: number | null;
}

export interface AnaliticaFila extends AnaliticaMetricas {
  clave: number;
  etiqueta: string;
  comparacion: {
    anterior: AnaliticaMetricas;
    variacion: Record<string, AnaliticaVariacion>;
  } | null;
}

export interface AnaliticaComparacion {
  desde: string;
  hasta: string;
}

export interface AnaliticaResumenComparado {
  anterior: AnaliticaMetricas;
  variacion: Record<string, AnaliticaVariacion>;
}

export interface AnaliticaResponse {
  agrupacion: AgrupacionAnalitica;
  agrupacion_label: string;
  periodo: { desde: string; hasta: string };
  comparacion: AnaliticaComparacion | null;
  filas: AnaliticaFila[];
  resumen: AnaliticaMetricas;
  resumen_anterior?: AnaliticaMetricas;
  comparacion_resumen?: AnaliticaResumenComparado;
  moneda: string;
  moneda_simbolo: string;
  hoy: string;
  can: AnaliticaAbilities;
}

export interface AnaliticaParams {
  agrupacion: AgrupacionAnalitica;
  sucursal_id?: number | '';
  servicio_id?: number | '';
  profesional_id?: number | '';
  periodo_desde: string;
  periodo_hasta: string;
  comparar?: boolean;
  comparar_desde?: string;
  comparar_hasta?: string;
}

export interface AnaliticaOpciones {
  sucursales: AnaliticaSucursal[];
  servicios: Array<{ id: number; nombre: string }>;
  profesionales: Array<{ id: number; nombre_completo: string }>;
  agrupaciones: Array<{ value: AgrupacionAnalitica; label: string }>;
  metricas: Array<{ value: MetricaGrafico; label: string }>;
  max_rango_dias: number;
  hoy: string;
}

export interface AnaliticaOpcionesResponse {
  data: AnaliticaOpciones;
  can: AnaliticaAbilities;
}

export interface AnaliticaApiError {
  status: number;
  message: string;
  code?: string;
  errors?: Record<string, string[]>;
}

export interface AnaliticaDescarga {
  blob: Blob;
  filename: string;
}

export const AGRUPACION_OPTIONS: Array<{ value: AgrupacionAnalitica; label: string }> = [
  { value: 'servicio', label: 'Por servicio' },
  { value: 'profesional', label: 'Por profesional' },
  { value: 'sucursal', label: 'Por sucursal' },
];

export const METRICA_OPTIONS: Array<{ value: MetricaGrafico; label: string }> = [
  { value: 'ingresos_netos', label: 'Ingresos netos' },
  { value: 'sesiones_atendidas', label: 'Sesiones atendidas' },
];

export function formatBs(value: string | number | null | undefined): string {
  if (value === null || value === undefined || value === '') {
    return '—';
  }

  const [entero, decimales = '00'] = String(value).split('.');
  const grupos = entero.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

  return `Bs. ${grupos},${decimales.padEnd(2, '0').slice(0, 2)}`;
}

export function formatFecha(value: string | null | undefined): string {
  if (!value) {
    return '—';
  }

  const [anio, mes, dia] = value.slice(0, 10).split('-');

  return `${dia}/${mes}/${anio}`;
}

export function formatPorcentaje(value: number | null | undefined): string {
  if (value === null || value === undefined) {
    return '—';
  }

  return `${value.toFixed(2)}%`;
}

export function formatEntero(value: number | null | undefined): string {
  return new Intl.NumberFormat('es-BO').format(value ?? 0);
}

export function hoyLocal(): string {
  return new Intl.DateTimeFormat('en-CA', { timeZone: 'America/La_Paz' }).format(new Date());
}

export function inicioMes(fecha: string): string {
  return `${fecha.slice(0, 7)}-01`;
}

export function finMes(fecha: string): string {
  const [anio, mes] = fecha.split('-').map(Number);
  const ultimo = new Date(Date.UTC(anio, mes, 0)).getUTCDate();

  return `${fecha.slice(0, 7)}-${String(ultimo).padStart(2, '0')}`;
}

export function mesAnterior(fecha: string, meses = 1): string {
  const [anio, mes] = fecha.split('-').map(Number);
  const base = new Date(Date.UTC(anio, mes - 1 - meses, 1));

  return base.toISOString().slice(0, 7);
}
