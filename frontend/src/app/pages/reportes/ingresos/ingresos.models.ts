import { environment } from '../../../../environments/environment';

export type IngresoTipo = 'diario' | 'semanal' | 'rango';
export type IngresoEstado = 'vigente' | 'anulado' | 'todos';
export type IngresoConcepto =
  | 'inscripcion_sala'
  | 'paquete_sesiones'
  | 'atencion_entrevista'
  | 'atencion_diagnostico'
  | 'venta_material'
  | 'otro';

export interface IngresoPeriodo {
  tipo: IngresoTipo;
  desde: string;
  hasta: string;
  etiqueta: string;
  semana_iso: string | null;
  dias: string[];
}

export interface IngresoMedio {
  codigo: string;
  nombre: string;
  orden: number;
}

export interface IngresoFilaMedio {
  cantidad: number;
  bruto: string;
  anulado: string;
  neto: string;
}

export interface IngresoResumenMedio extends IngresoFilaMedio {
  codigo: string;
  nombre: string;
  cantidad_anulaciones: number;
}

export interface IngresoResumen {
  pagos_cantidad: number;
  pagos_anulados_cantidad: number;
  bruto: string;
  anulado: string;
  neto: string;
  por_medio: IngresoResumenMedio[];
  ventas_materiales: {
    monto: string;
    cantidad: number;
    disponible: boolean;
  };
  saldos_pendientes: {
    monto: string;
    cantidad: number;
  };
}

export interface IngresoConceptoRow {
  concepto: IngresoConcepto;
  label: string;
  cantidad: number;
  cantidad_anulaciones: number;
  bruto: string;
  anulado: string;
  neto: string;
  por_medio: Record<string, IngresoFilaMedio>;
  disponible: boolean;
}

export interface IngresoDiaRow {
  fecha: string;
  cantidad: number;
  cantidad_anulaciones: number;
  bruto: string;
  anulado: string;
  neto: string;
  por_medio: Record<string, IngresoFilaMedio>;
}

export interface IngresoSucursalRow {
  sucursal_id: number;
  codigo: string;
  nombre: string;
  resumen: {
    cantidad: number;
    cantidad_anulaciones: number;
    bruto: string;
    anulado: string;
    neto: string;
    por_medio: Record<string, IngresoFilaMedio>;
  };
  por_concepto: IngresoConceptoRow[];
}

export interface IngresoAnulacionMotivo {
  motivo_codigo: string;
  motivo_nombre: string;
  cantidad: number;
  monto: string;
}

export interface IngresoAnulacionConcepto {
  concepto: IngresoConcepto;
  label: string;
  cantidad: number;
  monto: string;
}

export interface IngresoAnulaciones {
  cantidad: number;
  monto: string;
  por_medio: Array<{ codigo: string; nombre: string; cantidad: number; monto: string }>;
  por_motivo: IngresoAnulacionMotivo[];
  por_concepto: IngresoAnulacionConcepto[];
}

export interface IngresoSaldoItem {
  tipo_entidad: IngresoConcepto;
  tipo_label: string;
  entidad_id: number;
  sucursal_id: number;
  sucursal_codigo: string;
  sucursal_nombre: string;
  paciente_id: number;
  paciente_nombre: string;
  fecha_inicio: string;
  monto_esperado: string;
  pagado: string;
  saldo: string;
  estado: string;
}

export interface IngresoSaldoConcepto {
  concepto: IngresoConcepto;
  label: string;
  cantidad: number;
  monto: string;
}

export interface IngresoSaldoPendiente {
  monto: string;
  cantidad: number;
  por_concepto: IngresoSaldoConcepto[];
  items: IngresoSaldoItem[];
}

export interface IngresoReporteData {
  periodo: IngresoPeriodo;
  sucursales: Array<{ id: number; codigo: string; nombre: string }>;
  consolidado: boolean;
  medios: IngresoMedio[];
  centro: { nombre: string; direccion: string; telefono: string };
  moneda: string;
  moneda_simbolo: string;
  generado_en: string;
  resumen: IngresoResumen;
  por_concepto: IngresoConceptoRow[];
  por_dia: IngresoDiaRow[];
  por_sucursal: IngresoSucursalRow[];
  anulaciones: IngresoAnulaciones;
  saldos_pendientes: IngresoSaldoPendiente;
}

export interface IngresoAbilities {
  ver: boolean;
  ver_semanal: boolean;
  ver_rango: boolean;
  ver_consolidado: boolean;
  exportar: boolean;
  pdf: boolean;
}

export interface IngresoReporteResponse {
  data: IngresoReporteData;
  can: IngresoAbilities;
}

export interface IngresoReporteParams {
  tipo: IngresoTipo;
  fecha?: string;
  semana?: string;
  desde?: string;
  hasta?: string;
  sucursal_id?: number | '';
}

export interface IngresoDetalleParams extends IngresoReporteParams {
  concepto?: IngresoConcepto | '';
  medio_pago?: string;
  estado?: IngresoEstado;
  page?: number;
  per_page?: number;
}

export interface IngresoDetalleRow {
  id: number;
  numero_correlativo: string;
  numero_comprobante: string;
  sucursal_id: number;
  sucursal_codigo: string;
  sucursal_nombre: string;
  paciente_id: number;
  paciente_nombre: string;
  tutor_id: number;
  tutor_nombre: string;
  entidad: { tipo: string | null; id: number | null };
  entidad_referencia: string;
  concepto: IngresoConcepto;
  concepto_label: string;
  monto_esperado: string;
  monto: string;
  saldo_resultante: string;
  medio_pago: string;
  referencia_pago: string | null;
  fecha_pago: string;
  estado: string;
  estado_label: string;
  created_at: string | null;
}

export interface IngresoDetalleResponse {
  data: IngresoDetalleRow[];
  links: Record<string, string | null>;
  meta: {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
  };
  can: IngresoAbilities;
}

export interface IngresoApiError {
  status: number;
  message: string;
  code?: string;
  errors?: Record<string, string[]>;
}

export interface PdfDescarga {
  blob: Blob;
  filename: string;
}

export const INGRESO_TIPO_LABELS: Record<IngresoTipo, string> = {
  diario: 'Diario',
  semanal: 'Semanal',
  rango: 'Personalizado',
};

export const INGRESO_CONCEPTO_OPTIONS = [
  { value: '', label: 'Todos los conceptos' },
  { value: 'inscripcion_sala', label: 'Inscripciones a salas' },
  { value: 'paquete_sesiones', label: 'Paquetes de sesiones' },
  { value: 'atencion_entrevista', label: 'Entrevistas' },
  { value: 'atencion_diagnostico', label: 'Diagnósticos' },
  { value: 'venta_material', label: 'Ventas de materiales' },
  { value: 'otro', label: 'Otros' },
];

export const INGRESO_ESTADO_OPTIONS = [
  { value: 'todos', label: 'Todos los estados' },
  { value: 'vigente', label: 'Vigentes' },
  { value: 'anulado', label: 'Anulados' },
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

export function esNegativo(value: string | number | null | undefined): boolean {
  return Number(value ?? 0) < 0;
}

export function hoyLocal(): string {
  return new Intl.DateTimeFormat('en-CA', { timeZone: environment.timezone }).format(new Date());
}

export function sumarDias(fecha: string, dias: number): string {
  const [anio, mes, dia] = fecha.split('-').map(Number);
  const base = new Date(Date.UTC(anio, mes - 1, dia));
  base.setUTCDate(base.getUTCDate() + dias);

  return base.toISOString().slice(0, 10);
}

export function inicioDeMes(fecha: string): string {
  return `${fecha.slice(0, 7)}-01`;
}

export function diasEntre(desde: string, hasta: string): number {
  const [anioDesde, mesDesde, diaDesde] = desde.split('-').map(Number);
  const [anioHasta, mesHasta, diaHasta] = hasta.split('-').map(Number);

  if ([anioDesde, mesDesde, diaDesde, anioHasta, mesHasta, diaHasta].some(Number.isNaN)) {
    return 0;
  }

  const inicio = Date.UTC(anioDesde, mesDesde - 1, diaDesde);
  const fin = Date.UTC(anioHasta, mesHasta - 1, diaHasta);

  return Math.max(0, Math.round((fin - inicio) / 86_400_000) + 1);
}
