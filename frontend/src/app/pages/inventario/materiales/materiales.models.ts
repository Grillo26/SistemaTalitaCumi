export type MaterialEstado = 'activo' | 'inactivo';
export type StockFiltro = 'todos' | 'bajo' | 'sin_stock';
export type FormMode = 'create' | 'edit';
export type MaterialTab = 'catalogo' | 'categorias';
export type FormatoExport = 'pdf' | 'excel';

export interface MaterialSucursal {
  id: number;
  codigo: string;
  nombre: string;
  activo?: boolean;
}

export interface MaterialCategoriaRef {
  id: number;
  nombre: string;
  activo: boolean;
}

export interface MaterialStock {
  id: number;
  sucursal: MaterialSucursal | null;
  stock: number;
  version: number;
}

export interface MaterialCan {
  update: boolean;
  change_price: boolean;
  adjust_stock: boolean;
  change_status: boolean;
  delete: boolean;
}

export interface Material {
  id: number;
  nombre: string;
  descripcion: string | null;
  categoria: MaterialCategoriaRef | null;
  precio: string;
  stock_minimo: number;
  activo: boolean;
  estado: MaterialEstado;
  stock_actual: number | null;
  stock_version: number | null;
  stock_bajo: boolean;
  stocks: MaterialStock[];
  tiene_ventas: boolean;
  ventas_count: number;
  version: number;
  created_at: string | null;
  updated_at: string | null;
  can: MaterialCan;
}

export interface MaterialResumen {
  total: number;
  activos: number;
  inactivos: number;
  stock_bajo: number;
  sin_stock: number;
}

export interface MaterialAbilities {
  view: boolean;
  create: boolean;
  update: boolean;
  change_price: boolean;
  adjust_stock: boolean;
  change_status: boolean;
  export: boolean;
  pdf: boolean;
  manage_categories: boolean;
}

export interface MaterialMeta {
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  from: number | null;
  to: number | null;
}

export interface MaterialListResponse {
  data: Material[];
  resumen: MaterialResumen;
  sucursal_id: number;
  links: unknown;
  meta: MaterialMeta;
  can: MaterialAbilities;
}

export interface MaterialSingleResponse {
  data: Material;
  can: MaterialAbilities;
}

export interface PrecioMaterialResponse {
  data: {
    material: Material;
    historial: PrecioMaterial;
  };
  can: MaterialAbilities;
}

export interface StockMaterialResponse {
  data: {
    material: Material;
    stock: {
      sucursal_id: number;
      stock_anterior: number;
      stock_nuevo: number;
      version: number;
      movimiento_id: number;
    };
  };
  can: MaterialAbilities;
}

export interface MaterialOpciones {
  categorias: Array<{ id: number; nombre: string; activo: boolean }>;
  sucursales: MaterialSucursal[];
}

export interface MaterialOpcionesResponse {
  data: MaterialOpciones;
  can: MaterialAbilities;
}

export interface PrecioMaterial {
  id: number;
  precio_anterior: string | null;
  precio_nuevo: string;
  vigente_desde: string;
  motivo: string | null;
  usuario: { id: number; nombre: string } | null;
  created_at: string | null;
}

export interface PrecioListResponse {
  data: PrecioMaterial[];
  links: unknown;
  meta: MaterialMeta;
  can: MaterialAbilities;
}

export interface MovimientoStock {
  id: number;
  sucursal: MaterialSucursal | null;
  tipo: 'inicial' | 'ajuste' | 'venta' | 'anulacion';
  tipo_label: string;
  cantidad: number;
  es_entrada: boolean;
  stock_anterior: number;
  stock_nuevo: number;
  motivo: string | null;
  referencia_tipo: string | null;
  referencia_id: number | null;
  usuario: { id: number; nombre: string } | null;
  created_at: string | null;
}

export interface MovimientoListResponse {
  data: MovimientoStock[];
  links: unknown;
  meta: MaterialMeta;
  can: MaterialAbilities;
}

export interface CategoriaMaterial {
  id: number;
  nombre: string;
  descripcion: string | null;
  activo: boolean;
  estado: MaterialEstado;
  materiales_total_count: number | null;
  materiales_activos_count: number | null;
  version: number;
  created_at: string | null;
  updated_at: string | null;
  can: {
    view: boolean;
    create: boolean;
    update: boolean;
    change_status: boolean;
    delete: boolean;
  };
}

export interface CategoriaMaterialListResponse {
  data: CategoriaMaterial[];
  can: MaterialAbilities;
}

export interface CategoriaMaterialSingleResponse {
  data: CategoriaMaterial;
  can: MaterialAbilities;
}

export interface MaterialApiError {
  status: number;
  message: string;
  code?: string;
  errors?: Record<string, string[]>;
  campos?: string[];
  active_materials_count?: number;
}

export interface MaterialDescarga {
  blob: Blob;
  filename: string;
}

export interface MaterialListParams {
  search?: string;
  sucursal_id?: number | '';
  categoria_id?: number | '';
  estado?: MaterialEstado | '';
  stock?: StockFiltro;
  page?: number;
  per_page?: number;
  sort?: string;
  direction?: 'asc' | 'desc';
}

export interface CategoriaMaterialListParams {
  search?: string;
  estado?: MaterialEstado | '';
  sort?: string;
  direction?: 'asc' | 'desc';
}

export interface MaterialCreatePayload {
  categoria_id: number;
  nombre: string;
  descripcion: string | null;
  precio: string;
  stock_minimo: number;
  activo: boolean;
  stocks: Array<{ sucursal_id: number; stock: number }>;
}

export interface MaterialUpdatePayload {
  categoria_id: number;
  nombre: string;
  descripcion: string | null;
  stock_minimo: number;
  version: number;
}

export interface PrecioPayload {
  precio: string;
  vigente_desde: string;
  motivo: string | null;
  version: number;
}

export interface StockPayload {
  sucursal_id: number;
  stock_nuevo: number;
  motivo: string;
  version: number;
}

export interface MaterialStatusPayload {
  motivo?: string;
  version: number;
}

export interface CategoriaMaterialCreatePayload {
  nombre: string;
  descripcion: string | null;
}

export interface CategoriaMaterialUpdatePayload {
  nombre: string;
  descripcion: string | null;
  version: number;
}

export interface CategoriaMaterialStatusPayload {
  motivo?: string;
  version: number;
}

export const EMPTY_MATERIAL_ABILITIES: MaterialAbilities = {
  view: false,
  create: false,
  update: false,
  change_price: false,
  adjust_stock: false,
  change_status: false,
  export: false,
  pdf: false,
  manage_categories: false,
};

export const EMPTY_MATERIAL_RESUMEN: MaterialResumen = {
  total: 0,
  activos: 0,
  inactivos: 0,
  stock_bajo: 0,
  sin_stock: 0,
};

export const MATERIAL_ESTADO_OPTIONS: Array<{ value: MaterialEstado | ''; label: string }> = [
  { value: '', label: 'Todos los estados' },
  { value: 'activo', label: 'Activos' },
  { value: 'inactivo', label: 'Inactivos' },
];

export const STOCK_FILTER_OPTIONS: Array<{ value: StockFiltro; label: string }> = [
  { value: 'todos', label: 'Todo el stock' },
  { value: 'bajo', label: 'Stock bajo' },
  { value: 'sin_stock', label: 'Sin stock' },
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
    dateStyle: 'short',
    timeStyle: 'short',
  }).format(fecha);
}

export function materialEstadoColor(estado: MaterialEstado): 'success' | 'gray' {
  return estado === 'activo' ? 'success' : 'gray';
}

export function stockColor(material: Material): 'success' | 'warning' | 'error' {
  if ((material.stock_actual ?? 0) === 0) {
    return 'error';
  }

  return material.stock_bajo ? 'warning' : 'success';
}

export function movimientoColor(tipo: MovimientoStock['tipo']): 'success' | 'error' | 'info' | 'gray' {
  switch (tipo) {
    case 'venta':
      return 'error';
    case 'anulacion':
      return 'success';
    case 'inicial':
      return 'info';
    default:
      return 'gray';
  }
}
