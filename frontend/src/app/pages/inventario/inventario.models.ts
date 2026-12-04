export type EstadoArticulo = 'bueno' | 'regular' | 'danado' | 'de_baja';
export type EstadoConteo = 'bueno' | 'regular' | 'danado';
export type FormMode = 'create' | 'edit';
export type InventarioTab = 'inventario' | 'categorias';
export type FormatoExport = 'pdf' | 'excel';
export type CategoriaEstado = 'activo' | 'inactivo';

export interface InventarioSucursal {
  id: number;
  codigo: string;
  nombre: string;
  activo?: boolean;
}

export interface InventarioCategoriaRef {
  id: number;
  nombre: string;
  activo: boolean;
}

export interface InventarioArticuloCan {
  update: boolean;
  register_count: boolean;
  deactivate: boolean;
}

export interface InventarioArticulo {
  id: number;
  nombre: string;
  descripcion: string | null;
  unidad: string;
  cantidad: number;
  estado: EstadoArticulo;
  estado_label: string;
  sucursal: InventarioSucursal | null;
  categoria: InventarioCategoriaRef | null;
  ultimo_conteo: string | null;
  version: number;
  created_at: string | null;
  updated_at: string | null;
  can: InventarioArticuloCan;
}

export interface InventarioResumen {
  total: number;
  faltantes: number;
  sin_stock: number;
  danados: number;
  de_baja: number;
}

export interface InventarioPageAbilities {
  view: boolean;
  create: boolean;
  update: boolean;
  register_count: boolean;
  deactivate: boolean;
  export: boolean;
  pdf: boolean;
  manage_categories: boolean;
}

export interface InventarioMeta {
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  from: number | null;
  to: number | null;
}

export interface InventarioListResponse {
  data: InventarioArticulo[];
  resumen: InventarioResumen;
  links: unknown;
  meta: InventarioMeta;
  can: InventarioPageAbilities;
}

export interface InventarioSingleResponse {
  data: InventarioArticulo;
  can: InventarioPageAbilities;
}

export interface InventarioCategoriaOption {
  id: number;
  nombre: string;
  activo: boolean;
}

export interface InventarioOpciones {
  categorias: InventarioCategoriaOption[];
  sucursales: InventarioSucursal[];
}

export interface InventarioOpcionesResponse {
  data: InventarioOpciones;
  can: InventarioPageAbilities;
}

export interface ConteoInventario {
  id: number;
  cantidad: number;
  estado: EstadoArticulo;
  estado_label: string;
  es_baja: boolean;
  tipo: 'conteo' | 'baja';
  tipo_label: string;
  fecha: string;
  observaciones: string | null;
  motivo: string | null;
  usuario: { id: number; nombre: string } | null;
  created_at: string | null;
}

export interface HistorialResponse {
  data: ConteoInventario[];
  links: unknown;
  meta: InventarioMeta;
  can: InventarioPageAbilities;
}

export interface CategoriaInventario {
  id: number;
  nombre: string;
  descripcion: string | null;
  activo: boolean;
  estado: CategoriaEstado;
  articulos_total_count: number | null;
  articulos_activos_count: number | null;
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

export interface CategoriaListResponse {
  data: CategoriaInventario[];
  can: InventarioPageAbilities;
}

export interface CategoriaSingleResponse {
  data: CategoriaInventario;
  can: InventarioPageAbilities;
}

export interface InventarioApiError {
  status: number;
  message: string;
  code?: string;
  errors?: Record<string, string[]>;
  active_articles_count?: number;
}

export interface InventarioDescarga {
  blob: Blob;
  filename: string;
}

export interface InventarioListParams {
  search?: string;
  sucursal_id?: number | '';
  categoria_id?: number | '';
  estado?: EstadoArticulo | '';
  faltantes?: boolean;
  page?: number;
  per_page?: number;
  sort?: string;
  direction?: 'asc' | 'desc';
}

export interface ConteoListParams {
  page?: number;
  per_page?: number;
}

export interface CategoriaListParams {
  search?: string;
  estado?: CategoriaEstado | '';
  sort?: string;
  direction?: 'asc' | 'desc';
}

export interface ArticuloCreatePayload {
  sucursal_id: number;
  categoria_id: number;
  nombre: string;
  descripcion: string | null;
  unidad: string;
  cantidad_inicial: number;
  estado_inicial: EstadoConteo;
}

export interface ArticuloUpdatePayload {
  nombre: string;
  categoria_id: number;
  descripcion: string | null;
  unidad: string;
  version: number;
}

export interface ConteoCreatePayload {
  cantidad: number;
  estado: EstadoConteo;
  fecha: string;
  observaciones: string | null;
  version: number;
}

export interface BajaPayload {
  motivo: string;
  version: number;
}

export interface CategoriaCreatePayload {
  nombre: string;
  descripcion: string | null;
}

export interface CategoriaUpdatePayload {
  nombre: string;
  descripcion: string | null;
  version: number;
}

export interface CategoriaStatusPayload {
  motivo?: string;
  version: number;
}

export const EMPTY_INVENTARIO_ABILITIES: InventarioPageAbilities = {
  view: false,
  create: false,
  update: false,
  register_count: false,
  deactivate: false,
  export: false,
  pdf: false,
  manage_categories: false,
};

export const EMPTY_INVENTARIO_RESUMEN: InventarioResumen = {
  total: 0,
  faltantes: 0,
  sin_stock: 0,
  danados: 0,
  de_baja: 0,
};

export const ESTADO_OPTIONS: Array<{ value: EstadoArticulo | ''; label: string }> = [
  { value: '', label: 'Todos los estados' },
  { value: 'bueno', label: 'Bueno' },
  { value: 'regular', label: 'Regular' },
  { value: 'danado', label: 'Dañado' },
  { value: 'de_baja', label: 'De baja' },
];

export const ESTADO_CONTEO_OPTIONS: Array<{ value: EstadoConteo; label: string }> = [
  { value: 'bueno', label: 'Bueno' },
  { value: 'regular', label: 'Regular' },
  { value: 'danado', label: 'Dañado' },
];

export const CATEGORIA_ESTADO_OPTIONS: Array<{ value: CategoriaEstado | ''; label: string }> = [
  { value: '', label: 'Todos los estados' },
  { value: 'activo', label: 'Activas' },
  { value: 'inactivo', label: 'Inactivas' },
];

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

export function estadoColor(estado: EstadoArticulo): 'success' | 'info' | 'warning' | 'gray' {
  switch (estado) {
    case 'bueno':
      return 'success';
    case 'regular':
      return 'info';
    case 'danado':
      return 'warning';
    default:
      return 'gray';
  }
}

export function categoriaEstadoColor(estado: CategoriaEstado): 'success' | 'gray' {
  return estado === 'activo' ? 'success' : 'gray';
}

export function cantidadTexto(articulo: InventarioArticulo): string {
  const unidad = articulo.unidad || 'unidad';

  return `${articulo.cantidad} ${unidad}`;
}
