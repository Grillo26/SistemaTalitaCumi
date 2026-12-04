export type VentaEstado = 'pagada' | 'anulada';
export type VentaFormatoExport = 'pdf' | 'excel';

export interface VentaSucursal {
  id: number;
  codigo: string;
  nombre: string;
}

export interface VentaPaciente {
  id: number;
  codigo: string;
  nombre: string;
}

export interface VentaTutor {
  id: number;
  nombre: string;
}

export interface VentaTutorOpcion {
  tutor_id: number;
  nombre_completo: string;
  es_principal: boolean;
  activo: boolean;
}

export interface VentaUsuario {
  id: number;
  nombre: string;
}

export interface VentaPago {
  id: number;
  numero_correlativo: string;
  numero_comprobante: string;
  fecha_pago: string;
  monto: string;
  medio_pago: string;
  referencia_pago: string | null;
  estado: 'vigente' | 'anulado';
  estado_label: string;
  grupo_pago_id: string;
}

export interface VentaDetalle {
  id: number;
  material_id: number;
  nombre: string;
  material: { id: number; nombre: string; activo: boolean } | null;
  precio_unitario: string;
  cantidad: number;
  subtotal: string;
}

export interface VentaAnulacionInfo {
  anulada_en: string;
  anulada_por: number | null;
  usuario: string | null;
  motivo: string | null;
  observaciones: string | null;
}

export interface VentaCan {
  view: boolean;
  annul: boolean;
}

export interface Venta {
  id: number;
  fecha_venta: string;
  estado: VentaEstado;
  estado_label: string;
  total: string;
  comprador_nombre: string | null;
  sucursal: VentaSucursal | null;
  paciente: VentaPaciente | null;
  tutor: VentaTutor | null;
  usuario: VentaUsuario | null;
  pago: VentaPago | null;
  detalles: VentaDetalle[];
  items_count: number;
  unidades: number;
  anulacion: VentaAnulacionInfo | null;
  can: VentaCan;
}

export interface VentaResumen {
  total: number;
  pagadas: number;
  anuladas: number;
  monto_pagado: string;
  monto_anulado: string;
}

export interface VentaAbilities {
  view: boolean;
  create: boolean;
  annul: boolean;
  export: boolean;
  pdf: boolean;
}

export interface VentaMeta {
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  from: number | null;
  to: number | null;
}

export interface VentaListResponse {
  data: Venta[];
  resumen: VentaResumen;
  sucursal_id: number | null;
  links: Record<string, string | null>;
  meta: VentaMeta;
  can: VentaAbilities;
}

export interface VentaSingleResponse {
  data: Venta;
  can: VentaAbilities;
  replay?: boolean;
}

export interface VentaMotivo {
  id: number;
  codigo: string;
  nombre: string;
  requiere_observacion: boolean;
  orden: number;
}

export interface VentaOpciones {
  sucursales: VentaSucursal[];
  pacientes: VentaPaciente[];
  materiales: Array<{ id: number; nombre: string }>;
  medios_pago: Array<{ codigo: string; nombre: string }>;
  estados: Array<{ value: VentaEstado; label: string }>;
  motivos_anulacion: VentaMotivo[];
}

export interface VentaOpcionesResponse {
  data: VentaOpciones;
  can: VentaAbilities;
}

export interface VentaEfecto {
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
  caja_estado: string;
  caja_estado_label: string;
  bloqueo: { codigo: string; mensaje: string; accion_sugerida: string | null } | null;
  efecto_hash: string | null;
}

export interface VentaAnulacionPreview {
  venta: Venta;
  pago: VentaPago | null;
  efecto: VentaEfecto | null;
  efecto_hash: string | null;
  motivos: VentaMotivo[];
  puede_anular: boolean;
  ya_anulada: boolean;
  sin_pago: boolean;
}

export interface VentaAnulacionPreviewResponse {
  data: VentaAnulacionPreview;
  can: VentaAbilities;
}

export interface VentaAnulacionPayload {
  motivo_id: number;
  observaciones: string | null;
  efecto_hash: string;
}

export interface VentaAnulacionResultado {
  venta: Venta;
  pago: VentaPago;
  anulacion: {
    id: number;
    motivo_codigo: string;
    motivo_nombre: string;
    observaciones: string | null;
    saldo_antes: string;
    saldo_despues: string;
    fecha_imputacion: string;
    caja_estado: string;
    caja_estado_label: string;
    comprobante_anulacion_id: number | null;
  };
  comprobante_anulacion: {
    id: number;
    tipo: string;
    numero_visible: string;
    fecha_emision: string;
  };
  efecto: VentaEfecto;
}

export interface VentaAnulacionResultadoResponse {
  data: VentaAnulacionResultado;
  can: VentaAbilities;
}

export interface VentaListParams {
  search?: string;
  sucursal_id?: number | '';
  paciente_id?: number | '';
  material_id?: number | '';
  estado?: VentaEstado | '';
  periodo_desde?: string;
  periodo_hasta?: string;
  page?: number;
  per_page?: number;
  sort?: string;
  direction?: 'asc' | 'desc';
}

export interface VentaItemPayload {
  material_id: number;
  cantidad: number;
}

export interface VentaCreatePayload {
  sucursal_id: number;
  paciente_id: number;
  tutor_id: number;
  comprador_nombre: string | null;
  medio_pago: 'efectivo' | 'qr';
  referencia_pago?: string | null;
  clave_idempotencia: string;
  items: VentaItemPayload[];
}

export interface VentaDescarga {
  blob: Blob;
  filename: string;
}

export interface VentaApiError {
  status: number;
  message: string;
  code?: string;
  errors?: Record<string, string[]>;
}

export const EMPTY_VENTA_ABILITIES: VentaAbilities = {
  view: false,
  create: false,
  annul: false,
  export: false,
  pdf: false,
};

export const EMPTY_VENTA_RESUMEN: VentaResumen = {
  total: 0,
  pagadas: 0,
  anuladas: 0,
  monto_pagado: '0.00',
  monto_anulado: '0.00',
};

export const EMPTY_VENTA_OPCIONES: VentaOpciones = {
  sucursales: [],
  pacientes: [],
  materiales: [],
  medios_pago: [
    { codigo: 'efectivo', nombre: 'Efectivo' },
    { codigo: 'qr', nombre: 'QR' },
  ],
  estados: [
    { value: 'pagada', label: 'Pagada' },
    { value: 'anulada', label: 'Anulada' },
  ],
  motivos_anulacion: [],
};

export const VENTA_ESTADO_OPTIONS: Array<{ value: VentaEstado | ''; label: string }> = [
  { value: '', label: 'Todos los estados' },
  { value: 'pagada', label: 'Pagadas' },
  { value: 'anulada', label: 'Anuladas' },
];

export function ventaEstadoColor(estado: VentaEstado): 'success' | 'error' {
  return estado === 'pagada' ? 'success' : 'error';
}

export function medioPagoLabel(codigo: string): string {
  return codigo === 'qr' ? 'QR' : codigo === 'efectivo' ? 'Efectivo' : codigo;
}
