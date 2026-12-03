export type EstadoCaja = 'abierta' | 'cerrada';
export type EstadoCajaDia = 'sin_caja' | 'abierta' | 'cerrada';
export type EstadoGastoCaja = 'vigente' | 'anulado';
export type EstadoCierre = 'vigente' | 'reemplazado';

export interface CajaRow {
  id: number;
  sucursal_id: number;
  fecha: string;
  monto_inicial: string;
  monto_contado: string | null;
  diferencia: string | null;
  estado: EstadoCaja;
  estado_label: string;
  version: number;
  abierta_por: number;
  cerrada_por: number | null;
  abierta_en: string | null;
  cerrada_en: string | null;
  reabierta_por: number | null;
  reabierta_en: string | null;
  reapertura_motivo: string | null;
  observaciones: string | null;
}

export interface CajaPorMedio {
  cantidad: number;
  bruto: string;
  anulado: string;
  neto: string;
}

export interface CajaTotales {
  efectivo_bruto: string;
  efectivo_anulado: string;
  efectivo_neto: string;
  qr_bruto: string;
  qr_anulado: string;
  qr_neto: string;
  gastos_total: string;
  esperado_efectivo: string;
  pagos_cantidad: number;
  pagos_anulados: number;
  por_medio: Record<string, CajaPorMedio>;
  efectivo_ajustes: string;
  qr_ajustes: string;
  anulaciones_total: string;
  ajustes_total: string;
  anulaciones_cantidad: number;
  ajustes_cantidad: number;
}

export interface CajaPago {
  id: number;
  numero_correlativo: string;
  numero_comprobante: string;
  fecha_pago: string;
  monto: string;
  medio_pago: string;
  referencia_pago: string | null;
  estado: 'vigente' | 'anulado';
  estado_label: string;
  anulado_en: string | null;
  motivo_anulacion: string | null;
  anulacion_id: number | null;
  fecha_imputacion: string | null;
  es_ajuste: boolean;
}

export interface CajaAjusteAnulacion {
  id: number;
  pago_id: number;
  numero_comprobante: string | null;
  fecha_pago: string | null;
  monto: string | null;
  medio_pago: string | null;
  motivo_codigo: string;
  motivo: string;
  usuario: string;
  anulado_en: string | null;
  fecha_imputacion: string;
  es_ajuste: boolean;
}

export interface CajaGasto {
  id: number;
  caja_id: number;
  motivo_codigo: string | null;
  motivo: string;
  monto: string;
  comprobante: string | null;
  sin_respaldo: boolean;
  estado: EstadoGastoCaja;
  estado_label: string;
  usuario_id: number;
  anulado_en: string | null;
  anulado_por: number | null;
  motivo_anulacion: string | null;
  created_at: string | null;
}

export interface CajaCierre {
  id: number;
  caja_id: number;
  version: number;
  reemplaza_a_id: number | null;
  sucursal_id: number;
  sucursal_codigo?: string;
  sucursal_nombre?: string;
  fecha: string;
  monto_inicial: string;
  efectivo_bruto: string;
  efectivo_anulado: string;
  qr_bruto: string;
  qr_anulado: string;
  gastos_total: string;
  esperado_efectivo: string;
  monto_contado: string;
  diferencia: string;
  observaciones: string | null;
  efectivo_ajustes: string;
  qr_ajustes: string;
  anulaciones_total: string;
  ajustes_total: string;
  anulaciones_cantidad: number;
  ajustes_cantidad: number;
  ajustes_anulacion: CajaAjusteAnulacion[];
  estado: EstadoCierre;
  estado_label: string;
  reemplazado: boolean;
  reemplazado_por_id: number | null;
  cerrado_por: number;
  cerrado_en: string | null;
  acta_original_entregada: boolean;
  reimpresiones: number;
  created_at: string | null;
  contenido?: CajaActaContenido;
  reemplaza_a?: { id: number; version: number } | null;
  reemplazado_por?: { id: number; version: number } | null;
}

export interface CajaActaContenido {
  centro: { nombre: string; direccion: string; telefono: string };
  sucursal: { codigo: string; nombre: string; direccion: string | null; telefono: string | null };
  fecha: string;
  fecha_iso: string;
  version: number;
  monto_inicial: string;
  monto_contado: string;
  diferencia: string;
  pagos: Array<{ numero: string; fecha: string; medio: string; monto: string; estado: string; referencia: string | null; anulacion_id?: number | null; fecha_imputacion?: string | null; es_ajuste?: boolean }>;
  ajustes_anulacion?: CajaAjusteAnulacion[];
  gastos: Array<{ motivo_codigo: string | null; motivo: string; monto: string; comprobante: string | null; sin_respaldo: boolean; estado: string; usuario: string; anulado_en: string | null; motivo_anulacion: string | null }>;
  totales: CajaTotales;
  apertura: { usuario: string; fecha: string | null };
  reapertura: { usuario: string; fecha: string | null; motivo: string | null } | null;
  cierre: { usuario: string; fecha: string; observaciones: string | null };
  leyenda_no_factura: string;
  moneda: { codigo: string; simbolo: string };
}

export interface CajaDia {
  sucursal_id: number;
  fecha: string;
  fecha_es_hoy: boolean;
  estado_dia: EstadoCajaDia;
  estado_dia_label: string;
  caja: CajaRow | null;
  totales: CajaTotales;
  pagos: CajaPago[];
  ajustes_anulacion: CajaAjusteAnulacion[];
  pagos_pendientes_caja: number;
  gastos: CajaGasto[];
  ultimo_cierre: CajaCierre | null;
  alerta_cierre: boolean;
  alerta_motivo: string | null;
  umbral_diferencia: string;
  hora_cierre: string;
  puede_abrir: boolean;
  puede_operar: boolean;
}

export interface CajaAbilities {
  view: boolean;
  open: boolean;
  close: boolean;
  reopen: boolean;
  gasto_registrar: boolean;
  gasto_anular: boolean;
  acta_reimprimir: boolean;
  export: boolean;
  pdf: boolean;
  delete: boolean;
}

export interface CajaDiaResponse {
  data: CajaDia;
  can: CajaAbilities;
}

export interface CajaPreviewCalculo {
  monto_contado: string;
  diferencia: string;
  requiere_observaciones: boolean;
  requiere_confirmacion: boolean;
}

export interface CajaPreview {
  caja: CajaRow;
  totales: CajaTotales;
  pagos: CajaPago[];
  gastos: CajaGasto[];
  umbral_diferencia: string;
  calculo: CajaPreviewCalculo | null;
}

export interface CajaMotivo {
  codigo: string;
  nombre: string;
  orden: number;
}

export interface CajaAlerta {
  caja_id: number;
  sucursal_id: number;
  sucursal_codigo: string | null;
  sucursal_nombre: string | null;
  fecha: string;
  monto_inicial: string;
  abierta_en: string | null;
  dias_abierta: number;
  motivo: string;
}

export interface CajaCierreListParams {
  sucursal_id?: string | number;
  periodo_desde?: string;
  periodo_hasta?: string;
  estado?: string;
  page?: number;
  per_page?: number;
  sort?: string;
  direction?: 'asc' | 'desc';
}

export interface CajaCierreListResponse {
  data: CajaCierre[];
  links: Record<string, string | null>;
  meta: { current_page: number; last_page: number; per_page: number; total: number };
  can: CajaAbilities;
}

export interface CajaApiError {
  status: number;
  message: string;
  code?: string;
  errors?: Record<string, string[]>;
  diferencia?: string;
  umbral?: string;
  requiere_confirmacion?: boolean;
}

export interface PdfDescarga {
  blob: Blob;
  filename: string;
}

export const ESTADO_CIERRE_OPTIONS = [
  { value: '', label: 'Todos los estados' },
  { value: 'vigente', label: 'Vigentes' },
  { value: 'reemplazado', label: 'Reemplazados' },
];

export function formatBsCaja(value: string | number | null | undefined): string {
  if (value === null || value === undefined || value === '') {
    return '—';
  }

  const texto = String(value);
  const negativo = texto.startsWith('-');
  const [entero, decimales = '00'] = texto.replace('-', '').split('.');
  const grupos = entero.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

  return `${negativo ? '-' : ''}Bs. ${grupos},${decimales.padEnd(2, '0').slice(0, 2)}`;
}

export function hoyLocal(): string {
  const ahora = new Date();
  const mes = String(ahora.getMonth() + 1).padStart(2, '0');
  const dia = String(ahora.getDate()).padStart(2, '0');

  return `${ahora.getFullYear()}-${mes}-${dia}`;
}

export const MONTO_CAJA_PATTERN = /^\d{1,10}(\.\d{1,2})?$/;

export function formatFecha(value: string | null | undefined): string {
  if (!value) {
    return '—';
  }

  const [anio, mes, dia] = value.slice(0, 10).split('-');

  return `${dia}/${mes}/${anio}`;
}
