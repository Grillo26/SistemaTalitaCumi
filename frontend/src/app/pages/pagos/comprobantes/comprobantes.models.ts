export type TipoComprobante = 'pago' | 'venta' | 'anulacion';
export type PapelComprobante = 'a5' | 'a4' | 'termico';

export interface ComprobanteContenido {
  centro: { nombre: string; direccion: string; telefono: string };
  sucursal: { codigo: string; nombre: string; direccion: string | null; telefono: string | null };
  numero: { correlativo: string; visible: string };
  fecha_pago: string;
  fecha_emision: string;
  paciente: { nombre: string };
  tutor: { nombre: string };
  concepto: string;
  periodo: string | null;
  monto: { valor: string; texto: string };
  medio: { codigo: string; nombre: string; referencia: string | null };
  usuario_registro: { nombre: string };
  saldo: { valor: string; texto: string } | null;
  leyenda_no_factura: string;
  moneda: { codigo: string; simbolo: string };
  logo: { path: string; hash: string } | null;
  items: Array<{
    nombre: string;
    cantidad: number;
    precio_unitario: string;
    precio_texto: string;
    subtotal: string;
    subtotal_texto: string;
  }>;
  comprador: string | null;
  anulacion: { motivo: string; fecha: string; usuario: string } | null;
  original: { numero_visible: string; fecha: string } | null;
}

export interface ComprobanteRow {
  id: number;
  tipo: TipoComprobante;
  tipo_label: string;
  pago_id: number;
  comprobante_origen_id: number | null;
  sucursal_id: number;
  sucursal_codigo: string;
  sucursal_nombre: string;
  paciente_nombre: string;
  numero_correlativo: string;
  numero_visible: string;
  fecha_emision: string;
  monto: string;
  monto_texto: string;
  medio_pago: string;
  estado_pago: 'vigente' | 'anulado' | null;
  anulado: boolean;
  original_entregado: boolean;
  reimpresiones: number;
  contenido?: ComprobanteContenido;
  usuario_emision_id?: number;
  created_at?: string;
}

export interface ComprobanteAbilities {
  view: boolean;
  reprint: boolean;
  list: boolean;
  export_lote: boolean;
  pdf: boolean;
  delete: boolean;
}

export interface ComprobanteListResponse {
  data: ComprobanteRow[];
  links: Record<string, string | null>;
  meta: { current_page: number; last_page: number; per_page: number; total: number };
  can: ComprobanteAbilities;
}

export interface ComprobanteListParams {
  sucursal_id?: string;
  periodo_desde?: string;
  periodo_hasta?: string;
  paciente_id?: string;
  tipo?: string;
  estado?: string;
  page?: number;
  per_page?: number;
  sort?: string;
  direction?: 'asc' | 'desc';
}

export interface ComprobanteApiError {
  status: number;
  message: string;
  code?: string;
  errors?: Record<string, string[]>;
}

export const PAPEL_OPTIONS = [
  { value: 'a5', label: 'A5' },
  { value: 'a4', label: 'A4' },
  { value: 'termico', label: 'Térmico 80 mm' },
];

export const TIPO_COMPROBANTE_OPTIONS = [
  { value: '', label: 'Todos los tipos' },
  { value: 'pago', label: 'Comprobantes de pago' },
  { value: 'venta', label: 'Comprobantes de venta' },
  { value: 'anulacion', label: 'Comprobantes de anulación' },
];

export const ESTADO_COMPROBANTE_OPTIONS = [
  { value: '', label: 'Todos los estados' },
  { value: 'vigente', label: 'Vigentes' },
  { value: 'anulado', label: 'Anulados' },
];
