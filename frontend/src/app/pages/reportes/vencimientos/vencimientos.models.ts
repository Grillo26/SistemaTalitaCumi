export type TipoEntidadVencimiento = 'inscripcion_sala' | 'paquete_sesiones';
export type EstadoVencimiento = 'vencida' | 'por_vencer';
export type TipoFiltroEstado = 'todos' | 'vencidos' | 'por_vencer';
export type TipoFiltroRenovacion = 'todas' | 'renovadas' | 'no_renovadas';
export type FormatoVencimiento = 'pdf' | 'excel';

export interface VencimientoAbilities {
  ver: boolean;
  exportar: boolean;
  pdf: boolean;
  view_types: Record<TipoEntidadVencimiento, boolean>;
  renew_types: Record<TipoEntidadVencimiento, boolean>;
}

export interface VencimientoSucursal {
  id: number;
  codigo: string;
  nombre: string;
}

export interface VencimientoPaciente {
  id: number;
  codigo: string | null;
  nombre_completo: string;
  estado: string;
}

export interface VencimientoTutor {
  id: number;
  nombre_completo: string;
}

export interface VencimientoReferencia {
  id: number;
  nombre: string;
}

export interface VencimientoProfesional {
  id: number;
  nombre_completo: string;
}

export interface VencimientoRow {
  tipo_entidad: TipoEntidadVencimiento;
  tipo_entidad_label: string;
  entidad_id: number;
  sucursal: VencimientoSucursal;
  paciente: VencimientoPaciente;
  tutor: VencimientoTutor;
  area: {
    id: number | null;
    nombre: string | null;
  };
  servicio: VencimientoReferencia;
  sala: VencimientoReferencia | null;
  profesional: VencimientoProfesional | null;
  cantidad_sesiones: number | null;
  fecha_inicio: string;
  fecha_fin: string;
  dias: number;
  monto_esperado: string;
  estado: EstadoVencimiento;
  estado_label: string;
  renovada: boolean;
  retirada: boolean;
  en_pausa: boolean;
  can: {
    view: boolean;
    renew: boolean;
  };
}

export interface VencimientoResumen {
  total: number;
  vencidas: number;
  vencidas_renovadas: number;
  vencidas_no_renovadas: number;
  por_vencer: number;
}

export interface VencimientoMeta {
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  from: number;
  to: number;
}

export interface VencimientoPanelResponse {
  data: VencimientoRow[];
  resumen: VencimientoResumen;
  meta: VencimientoMeta;
  links: unknown;
  ventana_dias: number;
  hoy: string;
  moneda: string;
  moneda_simbolo: string;
  sucursal_id: number | null;
  consolidado: boolean;
  tipos: TipoEntidadVencimiento[];
  can: VencimientoAbilities;
}

export interface VencimientoParams {
  sucursal_id?: number | '';
  tipo_entidad?: TipoEntidadVencimiento | '';
  estado?: TipoFiltroEstado;
  renovacion?: TipoFiltroRenovacion;
  area_id?: number | '';
  servicio_id?: number | '';
  profesional_id?: number | '';
  periodo_desde?: string;
  periodo_hasta?: string;
  search?: string;
  incluir_retiradas?: boolean;
  page?: number;
  per_page?: number;
}

export interface VencimientoTipoOption {
  value: TipoEntidadVencimiento;
  label: string;
}

export interface VencimientoOpciones {
  tipos: VencimientoTipoOption[];
  areas: Array<{ id: number; nombre: string }>;
  servicios: Array<{ id: number; area_id: number; nombre: string }>;
  profesionales: Array<{ id: number; nombre_completo: string }>;
  ventana_dias: number;
  hoy: string;
}

export interface VencimientoOpcionesResponse {
  data: VencimientoOpciones;
  can: VencimientoAbilities;
}

export interface VencimientoApiError {
  status: number;
  message: string;
  code?: string;
  errors?: Record<string, string[]>;
}

export interface VencimientoDescarga {
  blob: Blob;
  filename: string;
}

export const TIPO_ENTIDAD_OPTIONS: Array<{ value: string; label: string }> = [
  { value: '', label: 'Todas las entidades' },
  { value: 'inscripcion_sala', label: 'Inscripciones a sala' },
  { value: 'paquete_sesiones', label: 'Paquetes de sesiones' },
];

export const ESTADO_OPTIONS: Array<{ value: TipoFiltroEstado; label: string }> = [
  { value: 'todos', label: 'Vencidas y por vencer' },
  { value: 'vencidos', label: 'Solo vencidas' },
  { value: 'por_vencer', label: 'Solo por vencer' },
];

export const RENOVACION_OPTIONS: Array<{ value: TipoFiltroRenovacion; label: string }> = [
  { value: 'todas', label: 'Todas' },
  { value: 'renovadas', label: 'Renovadas' },
  { value: 'no_renovadas', label: 'No renovadas' },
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

export function diasTexto(dias: number): string {
  if (dias < 0) {
    return `hace ${Math.abs(dias)} día${Math.abs(dias) === 1 ? '' : 's'}`;
  }

  if (dias === 0) {
    return 'hoy';
  }

  return `en ${dias} día${dias === 1 ? '' : 's'}`;
}
