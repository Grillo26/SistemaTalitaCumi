import { environment } from '../../../../environments/environment';

export type TipoAlerta = 'entidad' | 'cuota';
export type EstadoAlerta = 'por_vencer' | 'vencida' | 'saldo_pendiente';
export type TipoFiltroAlerta = 'todas' | 'vencimiento' | 'saldo_pendiente' | 'cuota' | 'entidad';
export type FormatoAlerta = 'pdf' | 'excel';

export interface AlertaAbilities {
  ver: boolean;
  atender: boolean;
  revertir: boolean;
  exportar: boolean;
  configurar: boolean;
  view_contact: boolean;
  pdf: boolean;
}

export interface AlertaSucursal {
  id: number;
  codigo: string;
  nombre: string;
}

export interface AlertaPaciente {
  id: number;
  codigo: string | null;
  nombre_completo: string;
}

export interface AlertaTutor {
  id: number;
  nombre_completo: string;
  telefono?: string | null;
  telefono_enmascarado?: string | null;
  whatsapp_disponible?: boolean;
  activo?: boolean;
}

export interface AlertaAtencion {
  id: number;
  clave?: string;
  atendida_en: string | null;
  usuario_id: number;
  observacion: string | null;
  revertida_en: string | null;
  revertida_por: number | null;
  motivo_reversion: string | null;
}

export interface AlertaRow {
  clave: string;
  tipo_alerta: TipoAlerta;
  tipo_alerta_label: string;
  referencia_tipo: string;
  referencia_tipo_label: string;
  referencia_id: number;
  sucursal: AlertaSucursal;
  paciente: AlertaPaciente;
  tutor: AlertaTutor;
  concepto: string;
  referencia: string;
  fecha_referencia: string;
  dias: number;
  estado: EstadoAlerta;
  estado_label: string;
  motivos: Array<'vencimiento' | 'saldo_pendiente' | string>;
  monto: string;
  pagado: string;
  saldo: string;
  tiene_plan: boolean;
  plan_id?: number;
  mensaje: string;
  whatsapp_url: string | null;
  atendida: boolean;
  atencion: AlertaAtencion | null;
  can: {
    atender: boolean;
    revertir: boolean;
    ver_contacto: boolean;
  };
}

export interface AlertaResumen {
  total: number;
  vencidas: number;
  por_vencer: number;
  saldo_pendiente: number;
  cuotas: number;
  atendidas: number;
  saldo_total: string;
}

export interface AlertaMeta {
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  from: number;
  to: number;
}

export interface AlertaPanelResponse {
  data: AlertaRow[];
  resumen: AlertaResumen;
  meta: AlertaMeta;
  links: unknown;
  ventana_dias: number;
  hoy: string;
  moneda: string;
  moneda_simbolo: string;
  sucursal_id: number | null;
  consolidado: boolean;
  can: AlertaAbilities;
}

export interface AlertaPanelParams {
  sucursal_id?: number | '';
  tipo?: TipoFiltroAlerta;
  estado?: EstadoAlerta | 'todas';
  incluir_atendidas?: boolean;
  fecha_desde?: string;
  fecha_hasta?: string;
  search?: string;
  page?: number;
  per_page?: number;
}

export interface AlertaConfiguracionParametro {
  id: number;
  clave: string;
  valor: string | number;
  valor_defecto: string | number;
  tipo: string;
  unidad: string | null;
  minimo: string | null;
  maximo: string | null;
  version: number;
  editable: boolean;
  actualizado_en: string | null;
}

export interface AlertaConfiguracion {
  dias_alerta_vencimiento: AlertaConfiguracionParametro;
  mensaje_whatsapp: AlertaConfiguracionParametro;
  placeholders: string[];
  ventana: {
    minimo: number;
    maximo: number;
  };
}

export interface AlertaConfiguracionResponse {
  data: AlertaConfiguracion;
  can: AlertaAbilities;
}

export interface AlertaAtencionResponse {
  data: {
    clave: string;
    atencion: AlertaAtencion;
    ya_atendida: boolean;
  };
  can: AlertaAbilities;
}

export interface AlertaReversionResponse {
  data: {
    atencion: AlertaAtencion;
  };
  can: AlertaAbilities;
}

export interface AlertaApiError {
  status: number;
  message: string;
  code?: string;
  errors?: Record<string, string[]>;
}

export interface AlertaDescarga {
  blob: Blob;
  filename: string;
}

export const ALERTA_TIPO_OPTIONS = [
  { value: 'todas', label: 'Todos los tipos' },
  { value: 'vencimiento', label: 'Vencimiento' },
  { value: 'saldo_pendiente', label: 'Saldo pendiente' },
  { value: 'cuota', label: 'Cuotas' },
  { value: 'entidad', label: 'Inscripciones y paquetes' },
];

export const ALERTA_ESTADO_OPTIONS = [
  { value: 'todas', label: 'Todos los estados' },
  { value: 'vencida', label: 'Vencidas' },
  { value: 'por_vencer', label: 'Por vencer' },
  { value: 'saldo_pendiente', label: 'Saldo pendiente' },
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

export function formatFechaHora(value: string | null | undefined): string {
  if (!value) {
    return '—';
  }

  const fecha = new Date(value);

  if (Number.isNaN(fecha.getTime())) {
    return value;
  }

  return new Intl.DateTimeFormat('es-BO', {
    timeZone: environment.timezone,
    dateStyle: 'short',
    timeStyle: 'short',
  }).format(fecha);
}

export function hoyLocal(): string {
  return new Intl.DateTimeFormat('en-CA', { timeZone: environment.timezone }).format(new Date());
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

export function motivoLabel(motivo: string): string {
  return motivo === 'saldo_pendiente' ? 'Saldo pendiente' : 'Vencimiento';
}
