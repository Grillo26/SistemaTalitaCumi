export type PlanCuotasEstado = 'activo' | 'completado' | 'anulado';

export type CuotaEstado = 'pendiente' | 'parcial' | 'pagada' | 'anulada' | 'vencida';

export interface PlanCuotasAbilities {
  view: boolean;
  create: boolean;
  edit: boolean;
  annul: boolean;
  annul_quota: boolean;
  export: boolean;
  register_payment: boolean;
  view_contact: boolean;
  pdf: boolean;
}

export interface PlanCuotaRowCan extends PlanCuotasAbilities {
  editar: boolean;
  anular: boolean;
  registrar_pago: boolean;
}

export interface PlanCuotaPagoRef {
  id: number;
  numero_comprobante: string;
  fecha_pago: string;
  monto: string;
  medio_pago: string;
  estado: string;
}

export interface PlanCuotaImputacion {
  id: number;
  pago_id: number;
  monto: string;
  estado: 'vigente' | 'anulado';
  estado_label: string;
  pago: PlanCuotaPagoRef | null;
}

export interface PlanCuotaCuota {
  id: number;
  numero: number;
  monto: string;
  monto_pagado: string;
  saldo: string;
  fecha_vencimiento: string;
  estado: Exclude<CuotaEstado, 'vencida'>;
  estado_efectivo: CuotaEstado;
  estado_label: string;
  dias_para_vencer: number;
  motivo_anulacion: string | null;
  anulada_en: string | null;
  puede_pagar: boolean;
  puede_anular: boolean;
  cuota_pagos: PlanCuotaImputacion[];
}

export interface PlanCuotaRow {
  id: number;
  tipo_entidad: string;
  entidad_id: number;
  entidad_referencia: string;
  sucursal_id: number;
  sucursal_codigo: string;
  sucursal_nombre: string;
  paciente_id: number;
  paciente_codigo: string | null;
  paciente_nombre: string;
  tutor_id: number;
  tutor_nombre: string;
  monto_total: string;
  monto_pagado: string;
  monto_anulado: string;
  saldo_pendiente: string;
  estado: PlanCuotasEstado;
  estado_label: string;
  version: number;
  cuotas_cantidad: number;
  cuotas_pendientes: number;
  cuotas_vencidas: number;
  imputaciones_historicas: boolean;
  proximo_vencimiento: string | null;
  creado_por: number;
  created_at: string | null;
  anulado_en: string | null;
  motivo_anulacion: string | null;
  can: PlanCuotaRowCan;
}

export interface PlanCuotaDetalle extends PlanCuotaRow {
  cuotas: PlanCuotaCuota[];
}

export interface PlanCuotasResumen {
  cantidad: number;
  monto_total: string;
  monto_pagado: string;
  saldo_pendiente: string;
  planes_activos: number;
}

export interface PlanCuotasPaginationMeta {
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  from: number | null;
  to: number | null;
}

export interface PlanCuotasListadoResponse {
  data: PlanCuotaRow[];
  links: Record<string, string | null>;
  meta: PlanCuotasPaginationMeta;
  resumen: PlanCuotasResumen;
  can: PlanCuotasAbilities;
}

export interface PlanCuotasDetalleResponse {
  data: PlanCuotaDetalle;
  can: PlanCuotasAbilities;
}

export interface PlanCuotaAlerta {
  cuota_id: number;
  plan_id: number;
  numero: number;
  sucursal_id: number;
  sucursal_nombre: string;
  paciente_id: number;
  paciente_codigo: string | null;
  paciente_nombre: string;
  tutor_id: number;
  tutor_nombre: string;
  telefono: string | null;
  entidad_referencia: string;
  monto: string;
  monto_pagado: string;
  saldo: string;
  fecha_vencimiento: string;
  dias_para_vencer: number;
  estado: 'por_vencer' | 'vencida';
  estado_label: string;
  puede_pagar: boolean;
}

export interface PlanCuotasAlertasResponse {
  data: PlanCuotaAlerta[];
  links: Record<string, string | null>;
  meta: PlanCuotasPaginationMeta;
  dias_alerta: number;
  hoy: string;
  can: PlanCuotasAbilities;
}

export interface PlanCuotasSucursal {
  id: number;
  codigo: string;
  nombre: string;
}

export interface PlanCuotasOpciones {
  sucursales: PlanCuotasSucursal[];
  estados: { value: string; label: string }[];
  max_cuotas: number;
  dias_alerta: number;
  hoy: string;
  payable_entities: boolean;
}

export interface PlanCuotasListParams {
  sucursal_id?: number | string;
  paciente?: string;
  paciente_id?: number | string;
  estado?: string;
  tipo_entidad?: string;
  entidad_id?: number | string;
  page?: number;
  per_page?: number;
  sort?: string;
  direction?: 'asc' | 'desc';
}

export interface PlanCuotasAlertasParams {
  sucursal_id?: number | string;
  estado?: 'todas' | 'por_vencer' | 'vencida';
  page?: number;
  per_page?: number;
}

export interface PlanCuotaPayloadCuota {
  monto: string;
  fecha_vencimiento: string;
}

export interface PlanCuotasCrearPayload {
  tipo_entidad: string;
  entidad_id: number;
  cuotas: PlanCuotaPayloadCuota[];
}

export interface PlanCuotasActualizarPayload {
  version: number;
  cuotas: PlanCuotaPayloadCuota[];
}

export interface PlanCuotasAnularPayload {
  motivo: string;
  version: number;
}

export interface PlanCuotasPagoImputacion {
  cuota_id: number;
  monto: string;
}

export interface PlanCuotasPagoPayload {
  clave_idempotencia: string;
  medio_pago: string;
  monto: string;
  referencia?: string | null;
  fecha_pago?: string | null;
  motivo_fecha_futura?: string | null;
  tutor_id?: number | null;
  imputaciones: PlanCuotasPagoImputacion[];
}

export interface PlanCuotasPagoResultado {
  plan: PlanCuotaDetalle;
  pago: PlanCuotaPagoRef & {
    numero_correlativo: string;
    referencia_pago: string | null;
    estado_label: string;
  };
  replay: boolean;
}

export interface EntidadPagable {
  tipo: string;
  tipo_label: string;
  id: number;
  sucursal_id: number;
  sucursal_codigo: string;
  sucursal_nombre: string;
  paciente_id: number;
  paciente_nombre: string;
  referencia: string;
  estado: string;
  monto_esperado: string;
  tutor_sugerido_id: number | null;
  tutor_sugerido_nombre: string | null;
  periodo: string | null;
}

export interface HistorialEntidad {
  monto_esperado: string;
  total_pagado: string;
  saldo: string;
}

export interface PlanCuotasApiError {
  status: number;
  message: string;
  code?: string;
  errors?: Record<string, string[]>;
  suma?: string;
  saldo?: string;
  diferencia?: string;
  disponible?: string;
  monto?: string;
  version_actual?: number;
  plan_cuotas_id?: number | null;
  maximo?: number;
}

export interface PlanCuotasCuotaDraft {
  monto: string;
  fecha_vencimiento: string;
}

export const PLAN_CUOTAS_ESTADO_OPTIONS = [
  { value: '', label: 'Todos los estados' },
  { value: 'activo', label: 'Activos' },
  { value: 'completado', label: 'Completados' },
  { value: 'anulado', label: 'Anulados' },
];

export const PLAN_CUOTAS_ALERTA_OPTIONS = [
  { value: 'todas', label: 'Todas las alertas' },
  { value: 'por_vencer', label: 'Por vencer' },
  { value: 'vencida', label: 'Vencidas' },
];

export const PLAN_CUOTAS_MEDIO_OPTIONS = [
  { value: 'efectivo', label: 'Efectivo' },
  { value: 'qr', label: 'QR' },
];

export const PLAN_CUOTAS_TIPO_ENTIDAD_LABEL: Record<string, string> = {
  inscripcion_sala: 'Inscripción a sala',
  paquete_sesiones: 'Paquete de sesiones',
};

export { MONTO_PATTERN, formatBs, formatFecha } from '../pagos.models';

export function redondearMonto(valor: number): string {
  return (Math.round(valor * 100) / 100).toFixed(2);
}

export function sumarMontos(montos: string[]): number {
  return montos.reduce((total, monto) => {
    const numero = Number(monto);
    return Number.isFinite(numero) ? total + numero : total;
  }, 0);
}

export function distribuirMonto(total: number, cantidad: number): string[] {
  if (cantidad < 1) {
    return [];
  }

  const centavos = Math.round(total * 100);
  const base = Math.floor(centavos / cantidad);
  const resto = centavos - base * cantidad;

  return Array.from({ length: cantidad }, (_, indice) => {
    const valor = base + (indice === cantidad - 1 ? resto : 0);
    return redondearMonto(valor / 100);
  });
}

export function sumarDias(fecha: string, dias: number): string {
  const [anio, mes, dia] = fecha.slice(0, 10).split('-').map(Number);

  if (!anio || !mes || !dia) {
    return fecha;
  }

  const fechaBase = new Date(Date.UTC(anio, mes - 1, dia));
  fechaBase.setUTCDate(fechaBase.getUTCDate() + dias);

  return fechaBase.toISOString().slice(0, 10);
}

export function sumarMeses(fecha: string, meses: number): string {
  const [anio, mes, dia] = fecha.slice(0, 10).split('-').map(Number);

  if (!anio || !mes || !dia) {
    return fecha;
  }

  const fechaBase = new Date(Date.UTC(anio, mes - 1, dia));
  fechaBase.setUTCMonth(fechaBase.getUTCMonth() + meses);

  return fechaBase.toISOString().slice(0, 10);
}
