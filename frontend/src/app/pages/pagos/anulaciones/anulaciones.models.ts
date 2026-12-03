import { PagoRow } from '../pagos.models';

export type EstadoCajaAnulacion = 'sin_caja' | 'abierta' | 'cerrada';

export interface AnulacionMotivo {
  id: number;
  codigo: string;
  nombre: string;
  requiere_observacion: boolean;
  orden: number;
}

export interface AnulacionEfectoBloqueo {
  codigo: string;
  mensaje: string;
  accion_sugerida: string | null;
}

export interface AnulacionEfecto {
  saldo_antes: string;
  saldo_despues: string;
  monto_esperado: string;
  pagado_vigente: string;
  monto: string;
  medio_pago: string;
  fecha_pago: string;
  fecha_imputacion: string;
  es_ajuste: boolean;
  caja_id: number | null;
  caja_estado: EstadoCajaAnulacion;
  caja_estado_label: string;
  bloqueo: AnulacionEfectoBloqueo | null;
  efecto_hash: string | null;
}

export interface AnulacionPagoResumen {
  id: number;
  numero_correlativo: string;
  numero_comprobante: string;
  sucursal_id: number;
  sucursal_codigo: string;
  sucursal_nombre: string;
  paciente_id: number;
  paciente_nombre: string;
  fecha_pago: string;
  monto: string;
  medio_pago: string;
  referencia_pago: string | null;
  grupo_pago_id: string;
  estado: string;
  estado_label: string;
}

export interface AnulacionRow {
  id: number;
  pago_id: number;
  sucursal_id: number;
  pago: AnulacionPagoResumen | null;
  paciente_id: number;
  paciente_codigo: string | null;
  paciente_nombre: string | null;
  motivo_id: number;
  motivo_codigo: string;
  motivo_nombre: string;
  observaciones: string | null;
  usuario_id: number;
  usuario_nombre: string;
  anulado_en: string;
  saldo_antes: string;
  saldo_despues: string;
  fecha_imputacion: string;
  es_ajuste: boolean;
  caja_id: number | null;
  caja_estado: EstadoCajaAnulacion;
  caja_estado_label: string;
  comprobante_anulacion_id: number | null;
  comprobante_anulacion_numero: string | null;
  grupo_pago_id: string | null;
}

export interface AnulacionGrupoLinea {
  id: number;
  numero_comprobante: string;
  monto: string;
  medio_pago: string;
  estado: string;
  estado_label: string;
}

export interface AnulacionPreview {
  pago: PagoRow;
  anulacion: AnulacionRow | null;
  grupo: AnulacionGrupoLinea[];
  efecto: AnulacionEfecto | null;
  efecto_hash: string | null;
  motivos: AnulacionMotivo[];
  puede_anular: boolean;
  advertencia_grupo: string | null;
}

export interface AnulacionComprobante {
  id: number;
  tipo: string;
  numero_visible: string;
  fecha_emision: string | null;
}

export interface AnulacionResultado {
  pago: AnulacionPagoResumen;
  anulacion: AnulacionRow;
  comprobante_anulacion: AnulacionComprobante;
  efecto: AnulacionEfecto;
  grupo: AnulacionGrupoLinea[];
}

export interface AnulacionAbilities {
  annul: boolean;
  view: boolean;
  export: boolean;
  view_receipt: boolean;
  pdf: boolean;
}

export interface AnulacionPagoPayload {
  motivo_id: number;
  observaciones: string | null;
  efecto_hash: string;
}

export interface AnulacionListParams {
  sucursal_id?: string | number;
  periodo_desde?: string;
  periodo_hasta?: string;
  paciente?: string;
  paciente_id?: string | number;
  motivo_id?: string | number;
  page?: number;
  per_page?: number;
  sort?: string;
  direction?: 'asc' | 'desc';
}

export interface AnulacionResumen {
  cantidad: number;
  monto_total: string;
  ajustes_cantidad: number;
  ajustes_total: string;
  por_motivo: Array<{
    motivo_id: number;
    motivo_codigo: string;
    motivo_nombre: string;
    cantidad: number;
    monto: string;
  }>;
}

export interface AnulacionListResponse {
  data: AnulacionRow[];
  links: Record<string, string | null>;
  meta: { current_page: number; last_page: number; per_page: number; total: number; from: number | null; to: number | null };
  resumen: AnulacionResumen;
  can: AnulacionAbilities;
}

export interface AnulacionOpciones {
  sucursales: Array<{ id: number; codigo: string; nombre: string }>;
  motivos: AnulacionMotivo[];
}

export interface AnulacionApiError {
  status: number;
  message: string;
  code?: string;
  errors?: Record<string, string[]>;
  efecto?: AnulacionEfecto;
  efecto_hash?: string | null;
  anulacion?: AnulacionRow;
}

export function formatCajaEstado(estado: EstadoCajaAnulacion | null | undefined): string {
  if (estado === 'abierta') {
    return 'Caja abierta';
  }
  if (estado === 'cerrada') {
    return 'Caja cerrada';
  }
  return 'Sin caja';
}

export function formatFechaHora(value: string | null | undefined): string {
  if (!value) {
    return '—';
  }

  return new Date(value).toLocaleString('es-BO', {
    dateStyle: 'short',
    timeStyle: 'short',
  });
}

export function hoyLocal(): string {
  const ahora = new Date();
  const mes = String(ahora.getMonth() + 1).padStart(2, '0');
  const dia = String(ahora.getDate()).padStart(2, '0');

  return `${ahora.getFullYear()}-${mes}-${dia}`;
}

export function primerDiaMes(): string {
  const ahora = new Date();
  const mes = String(ahora.getMonth() + 1).padStart(2, '0');

  return `${ahora.getFullYear()}-${mes}-01`;
}
