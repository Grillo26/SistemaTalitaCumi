import {
  Component,
  DestroyRef,
  OnInit,
  computed,
  inject,
  signal,
} from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import {
  FormBuilder,
  FormControl,
  FormGroup,
  FormsModule,
  ReactiveFormsModule,
  Validators,
} from '@angular/forms';
import { debounceTime, distinctUntilChanged } from 'rxjs';
import { AuthService } from '../../core/services/auth.service';
import { ToastService } from '../../core/services/toast.service';
import { PageBreadcrumbComponent } from '../../shared/components/common/page-breadcrumb/page-breadcrumb.component';
import { ComponentCardComponent } from '../../shared/components/common/component-card/component-card.component';
import { AlertComponent } from '../../shared/components/ui/alert/alert.component';
import { BadgeComponent } from '../../shared/components/ui/badge/badge.component';
import { ButtonComponent } from '../../shared/components/ui/button/button.component';
import { ModalComponent } from '../../shared/components/ui/modal/modal.component';
import { InputDirective } from '../../shared/components/ui/input/input.directive';
import { PaginationComponent } from '../../shared/components/ui/pagination/pagination.component';
import { SelectFieldComponent } from '../../shared/components/ui/select/select-field.component';
import { TextareaDirective } from '../../shared/components/ui/textarea/textarea.directive';
import { TABLE_IMPORTS } from '../../shared/components/ui/table';
import { InventarioDateInputComponent } from './inventario-date-input.component';
import {
  ArticuloCreatePayload,
  ArticuloUpdatePayload,
  BajaPayload,
  CATEGORIA_ESTADO_OPTIONS,
  CategoriaCreatePayload,
  CategoriaEstado,
  CategoriaInventario,
  CategoriaListParams,
  CategoriaStatusPayload,
  CategoriaUpdatePayload,
  ConteoCreatePayload,
  ConteoInventario,
  EMPTY_INVENTARIO_ABILITIES,
  EMPTY_INVENTARIO_RESUMEN,
  ESTADO_CONTEO_OPTIONS,
  ESTADO_OPTIONS,
  EstadoArticulo,
  EstadoConteo,
  FormatoExport,
  FormMode,
  HistorialResponse,
  InventarioApiError,
  InventarioArticulo,
  InventarioDescarga,
  InventarioListParams,
  InventarioListResponse,
  InventarioOpciones,
  InventarioPageAbilities,
  InventarioResumen,
  InventarioTab,
  cantidadTexto,
  categoriaEstadoColor,
  estadoColor,
  formatFecha,
  formatFechaHora,
} from './inventario.models';
import { InventarioService } from './inventario.service';

const OPCIONES_INICIALES: InventarioOpciones = {
  categorias: [],
  sucursales: [],
};

const FILTROS_INICIALES = {
  search: '',
  sucursal_id: '',
  categoria_id: '',
  estado: '' as EstadoArticulo | '',
  faltantes: false,
};

const FILTROS_CATEGORIA_INICIALES = {
  search: '',
  estado: '' as CategoriaEstado | '',
};

/**
 * Inventario general (10.1).
 *
 * Artículos por sucursal, categorías configurables y conteos inmutables.
 */
@Component({
  selector: 'app-inventario-page',
  imports: [
    FormsModule,
    ReactiveFormsModule,
    PageBreadcrumbComponent,
    ComponentCardComponent,
    AlertComponent,
    BadgeComponent,
    ButtonComponent,
    ModalComponent,
    InputDirective,
    PaginationComponent,
    SelectFieldComponent,
    TextareaDirective,
    InventarioDateInputComponent,
    ...TABLE_IMPORTS,
  ],
  templateUrl: './inventario.page.html',
})
export class InventarioPageComponent implements OnInit {
  private readonly service = inject(InventarioService);
  private readonly auth = inject(AuthService);
  private readonly toast = inject(ToastService);
  private readonly fb = inject(FormBuilder);
  private readonly destroyRef = inject(DestroyRef);

  readonly formatFecha = formatFecha;
  readonly formatFechaHora = formatFechaHora;
  readonly cantidadTexto = cantidadTexto;
  readonly estadoColor = estadoColor;
  readonly categoriaEstadoColor = categoriaEstadoColor;
  readonly estadoOptions = ESTADO_OPTIONS;
  readonly estadoConteoOptions = ESTADO_CONTEO_OPTIONS;
  readonly categoriaEstadoOptions = CATEGORIA_ESTADO_OPTIONS;

  readonly activeTab = signal<InventarioTab>('inventario');
  readonly abilities = signal<InventarioPageAbilities>(EMPTY_INVENTARIO_ABILITIES);
  readonly opciones = signal<InventarioOpciones>(OPCIONES_INICIALES);
  readonly resumen = signal<InventarioResumen>(EMPTY_INVENTARIO_RESUMEN);

  readonly articulos = signal<InventarioArticulo[]>([]);
  readonly page = signal(1);
  readonly lastPage = signal(1);
  readonly total = signal(0);
  readonly from = signal<number | null>(null);
  readonly to = signal<number | null>(null);
  readonly sort = signal('nombre');
  readonly direction = signal<'asc' | 'desc'>('asc');
  readonly loading = signal(false);
  readonly error = signal<string | null>(null);
  readonly exporting = signal<FormatoExport | null>(null);

  readonly categorias = signal<CategoriaInventario[]>([]);
  readonly categoriasLoading = signal(false);
  readonly categoriasError = signal<string | null>(null);

  readonly searchControl = new FormControl('', { nonNullable: true });
  readonly categoriaSearchControl = new FormControl('', { nonNullable: true });

  filters = { ...FILTROS_INICIALES };
  categoriaFilters = { ...FILTROS_CATEGORIA_INICIALES };

  readonly articuloModalOpen = signal(false);
  readonly articuloModalMode = signal<FormMode>('create');
  readonly editingArticulo = signal<InventarioArticulo | null>(null);

  readonly detailOpen = signal(false);
  readonly selectedArticulo = signal<InventarioArticulo | null>(null);
  readonly historial = signal<ConteoInventario[]>([]);
  readonly historialPage = signal(1);
  readonly historialLastPage = signal(1);
  readonly historialTotal = signal(0);
  readonly historialLoading = signal(false);
  readonly historialError = signal<string | null>(null);

  readonly conteoModalOpen = signal(false);
  readonly bajaModalOpen = signal(false);

  readonly categoriaModalOpen = signal(false);
  readonly categoriaModalMode = signal<FormMode>('create');
  readonly editingCategoria = signal<CategoriaInventario | null>(null);

  readonly categoriaStatusOpen = signal(false);
  readonly categoriaStatusTarget = signal<CategoriaInventario | null>(null);
  readonly categoriaStatusMode = signal<'activate' | 'deactivate'>('deactivate');

  readonly saving = signal(false);
  readonly modalError = signal<InventarioApiError | null>(null);

  readonly articuloForm = this.fb.nonNullable.group({
    sucursal_id: ['', [Validators.required]],
    categoria_id: ['', [Validators.required]],
    nombre: ['', [Validators.required, Validators.maxLength(200)]],
    descripcion: [''],
    unidad: ['unidad', [Validators.maxLength(20)]],
    cantidad_inicial: [0, [Validators.required, Validators.min(0), Validators.max(1000000)]],
    estado_inicial: ['bueno' as EstadoConteo, [Validators.required]],
  });

  readonly conteoForm = this.fb.nonNullable.group({
    fecha: [today(), [Validators.required]],
    cantidad: [0, [Validators.required, Validators.min(0), Validators.max(1000000)]],
    estado: ['bueno' as EstadoConteo, [Validators.required]],
    observaciones: [''],
  });

  readonly bajaForm = this.fb.nonNullable.group({
    motivo: ['', [Validators.required, Validators.minLength(3), Validators.maxLength(1000)]],
  });

  readonly categoriaForm = this.fb.nonNullable.group({
    nombre: ['', [Validators.required, Validators.maxLength(100)]],
    descripcion: [''],
  });

  readonly categoriaStatusForm = this.fb.nonNullable.group({
    motivo: [''],
  });

  readonly branchOptions = computed(() => [
    { value: '', label: 'Todas mis sucursales' },
    ...this.opciones().sucursales.map((branch) => ({
      value: String(branch.id),
      label: `${branch.codigo} · ${branch.nombre}`,
    })),
  ]);

  readonly sucursalFormOptions = computed(() =>
    this.branchOptions().filter((option) => option.value !== ''),
  );

  readonly bajaMotivo = computed(
    () => this.historial().find((conteo) => conteo.es_baja)?.motivo ?? '—',
  );

  readonly categoriaFilterOptions = computed(() => [
    { value: '', label: 'Todas las categorías' },
    ...this.opciones().categorias.map((categoria) => ({
      value: String(categoria.id),
      label: categoria.activo ? categoria.nombre : `${categoria.nombre} (inactiva)`,
    })),
  ]);

  readonly categoriaFormOptions = computed(() => {
    const currentId = this.editingArticulo()?.categoria?.id ?? null;

    return this.opciones()
      .categorias.filter((categoria) => categoria.activo || categoria.id === currentId)
      .map((categoria) => ({
        value: String(categoria.id),
        label: categoria.activo ? categoria.nombre : `${categoria.nombre} (inactiva)`,
      }));
  });

  readonly activeCategorias = computed(() =>
    this.opciones().categorias.filter((categoria) => categoria.activo),
  );

  readonly isEditArticulo = computed(() => this.articuloModalMode() === 'edit');
  readonly isEditCategoria = computed(() => this.categoriaModalMode() === 'edit');

  ngOnInit(): void {
    this.abilities.set(this.abilitiesFromAuth());

    this.searchControl.valueChanges
      .pipe(debounceTime(300), distinctUntilChanged(), takeUntilDestroyed(this.destroyRef))
      .subscribe((value) => {
        this.filters.search = value;
        this.page.set(1);
        this.cargarArticulos();
      });

    this.categoriaSearchControl.valueChanges
      .pipe(debounceTime(300), distinctUntilChanged(), takeUntilDestroyed(this.destroyRef))
      .subscribe((value) => {
        this.categoriaFilters.search = value;
        this.cargarCategorias();
      });

    this.cargarOpciones();
    this.cargarArticulos();
  }

  setTab(tab: InventarioTab): void {
    if (tab === 'categorias' && !this.abilities().manage_categories) {
      return;
    }

    this.activeTab.set(tab);

    if (tab === 'categorias' && this.categorias().length === 0) {
      this.cargarCategorias();
    }
  }

  cargarOpciones(): void {
    this.service
      .opciones()
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => {
          this.opciones.set(response.data);
          this.abilities.set(response.can);
        },
        error: (error: InventarioApiError) => {
          this.toast.warning('No se pudieron cargar las opciones', error.message);
        },
      });
  }

  cargarArticulos(): void {
    this.loading.set(true);
    this.error.set(null);

    this.service
      .listar(this.params())
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response: InventarioListResponse) => {
          this.loading.set(false);
          this.articulos.set(response.data);
          this.resumen.set(response.resumen);
          this.page.set(response.meta.current_page);
          this.lastPage.set(response.meta.last_page);
          this.total.set(response.meta.total);
          this.from.set(response.meta.from);
          this.to.set(response.meta.to);
          this.abilities.set(response.can);
        },
        error: (error: InventarioApiError) => {
          this.loading.set(false);
          this.articulos.set([]);
          this.resumen.set(EMPTY_INVENTARIO_RESUMEN);
          this.error.set(error.message);
        },
      });
  }

  aplicarFiltros(): void {
    this.page.set(1);
    this.cargarArticulos();
  }

  limpiarFiltros(): void {
    this.filters = { ...FILTROS_INICIALES };
    this.searchControl.setValue('', { emitEvent: false });
    this.page.set(1);
    this.cargarArticulos();
  }

  cambiarPagina(page: number): void {
    this.page.set(page);
    this.cargarArticulos();
  }

  ordenarPor(campo: string): void {
    if (this.sort() === campo) {
      this.direction.set(this.direction() === 'asc' ? 'desc' : 'asc');
    } else {
      this.sort.set(campo);
      this.direction.set('asc');
    }

    this.page.set(1);
    this.cargarArticulos();
  }

  abrirCrearArticulo(): void {
    this.categoriaModalOpen.set(false);
    this.editingArticulo.set(null);
    this.articuloModalMode.set('create');
    this.modalError.set(null);

    const branch = this.opciones().sucursales[0] ?? null;
    const category = this.activeCategorias()[0] ?? null;

    this.articuloForm.reset({
      sucursal_id: branch === null ? '' : String(branch.id),
      categoria_id: category === null ? '' : String(category.id),
      nombre: '',
      descripcion: '',
      unidad: 'unidad',
      cantidad_inicial: 0,
      estado_inicial: 'bueno',
    });
    this.articuloModalOpen.set(true);
  }

  abrirEditarArticulo(articulo: InventarioArticulo): void {
    this.detailOpen.set(false);
    this.editingArticulo.set(articulo);
    this.articuloModalMode.set('edit');
    this.modalError.set(null);

    this.articuloForm.reset({
      sucursal_id: articulo.sucursal === null ? '' : String(articulo.sucursal.id),
      categoria_id: articulo.categoria === null ? '' : String(articulo.categoria.id),
      nombre: articulo.nombre,
      descripcion: articulo.descripcion ?? '',
      unidad: articulo.unidad || 'unidad',
      cantidad_inicial: articulo.cantidad,
      estado_inicial:
        articulo.estado === 'de_baja' ? 'bueno' : (articulo.estado as EstadoConteo),
    });
    this.articuloModalOpen.set(true);
  }

  guardarArticulo(): void {
    if (this.articuloForm.invalid) {
      this.articuloForm.markAllAsTouched();
      return;
    }

    const raw = this.articuloForm.getRawValue();
    const descripcion = raw.descripcion.trim() === '' ? null : raw.descripcion.trim();
    const unidad = raw.unidad.trim() === '' ? 'unidad' : raw.unidad.trim();

    this.saving.set(true);
    this.modalError.set(null);

    const request$ =
      this.articuloModalMode() === 'create'
        ? this.service.crear({
            sucursal_id: Number(raw.sucursal_id),
            categoria_id: Number(raw.categoria_id),
            nombre: raw.nombre.trim(),
            descripcion,
            unidad,
            cantidad_inicial: Number(raw.cantidad_inicial),
            estado_inicial: raw.estado_inicial,
          } satisfies ArticuloCreatePayload)
        : this.service.actualizar(this.editingArticulo()?.id ?? 0, {
            nombre: raw.nombre.trim(),
            categoria_id: Number(raw.categoria_id),
            descripcion,
            unidad,
            version: this.editingArticulo()?.version ?? 1,
          } satisfies ArticuloUpdatePayload);

    request$.pipe(takeUntilDestroyed(this.destroyRef)).subscribe({
      next: () => {
        this.saving.set(false);
        this.articuloModalOpen.set(false);
        this.toast.success(
          this.articuloModalMode() === 'create' ? 'Artículo creado' : 'Artículo actualizado',
          'Los datos se guardaron correctamente.',
        );
        this.cargarArticulos();
        this.cargarOpciones();
      },
      error: (error: InventarioApiError) => {
        this.saving.set(false);
        this.modalError.set(error);
        this.marcarErroresServidor(error, this.articuloForm);
      },
    });
  }

  abrirDetalle(articulo: InventarioArticulo): void {
    this.selectedArticulo.set(articulo);
    this.detailOpen.set(true);
    this.historial.set([]);
    this.historialPage.set(1);
    this.cargarHistorial(1);
  }

  cerrarDetalle(): void {
    this.detailOpen.set(false);
    this.selectedArticulo.set(null);
    this.historial.set([]);
  }

  cargarHistorial(page: number): void {
    const articulo = this.selectedArticulo();

    if (articulo === null) {
      return;
    }

    this.historialLoading.set(true);
    this.historialError.set(null);

    this.service
      .historial(articulo.id, { page, per_page: 10 })
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response: HistorialResponse) => {
          this.historialLoading.set(false);
          this.historial.set(response.data);
          this.historialPage.set(response.meta.current_page);
          this.historialLastPage.set(response.meta.last_page);
          this.historialTotal.set(response.meta.total);
        },
        error: (error: InventarioApiError) => {
          this.historialLoading.set(false);
          this.historialError.set(error.message);
        },
      });
  }

  cambiarPaginaHistorial(page: number): void {
    this.cargarHistorial(page);
  }

  abrirConteo(articulo: InventarioArticulo): void {
    this.detailOpen.set(false);
    this.selectedArticulo.set(articulo);
    this.modalError.set(null);
    this.conteoForm.reset({
      fecha: today(),
      cantidad: articulo.cantidad,
      estado: articulo.estado === 'de_baja' ? 'bueno' : (articulo.estado as EstadoConteo),
      observaciones: '',
    });
    this.conteoModalOpen.set(true);
  }

  guardarConteo(): void {
    if (this.conteoForm.invalid) {
      this.conteoForm.markAllAsTouched();
      return;
    }

    const articulo = this.selectedArticulo();

    if (articulo === null) {
      return;
    }

    const raw = this.conteoForm.getRawValue();
    const payload: ConteoCreatePayload = {
      cantidad: Number(raw.cantidad),
      estado: raw.estado,
      fecha: raw.fecha,
      observaciones: raw.observaciones.trim() === '' ? null : raw.observaciones.trim(),
      version: articulo.version,
    };

    this.saving.set(true);
    this.modalError.set(null);

    this.service
      .registrarConteo(articulo.id, payload)
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: () => {
          this.saving.set(false);
          this.conteoModalOpen.set(false);
          this.toast.success('Conteo registrado', 'La cantidad y el estado se actualizaron.');
          this.cargarArticulos();
          this.abrirDetallePorId(articulo.id);
        },
        error: (error: InventarioApiError) => {
          this.saving.set(false);
          this.modalError.set(error);
          this.marcarErroresServidor(error, this.conteoForm);
        },
      });
  }

  abrirBaja(articulo: InventarioArticulo): void {
    this.detailOpen.set(false);
    this.selectedArticulo.set(articulo);
    this.modalError.set(null);
    this.bajaForm.reset({ motivo: '' });
    this.bajaModalOpen.set(true);
  }

  guardarBaja(): void {
    if (this.bajaForm.invalid) {
      this.bajaForm.markAllAsTouched();
      return;
    }

    const articulo = this.selectedArticulo();

    if (articulo === null) {
      return;
    }

    const payload: BajaPayload = {
      motivo: this.bajaForm.getRawValue().motivo.trim(),
      version: articulo.version,
    };

    this.saving.set(true);
    this.modalError.set(null);

    this.service
      .darDeBaja(articulo.id, payload)
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: () => {
          this.saving.set(false);
          this.bajaModalOpen.set(false);
          this.toast.success('Artículo dado de baja', 'El histórico se conserva.');
          this.cargarArticulos();
          this.abrirDetallePorId(articulo.id);
        },
        error: (error: InventarioApiError) => {
          this.saving.set(false);
          this.modalError.set(error);
          this.marcarErroresServidor(error, this.bajaForm);
        },
      });
  }

  abrirDetallePorId(id: number): void {
    this.service
      .ver(id)
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => this.abrirDetalle(response.data),
        error: () => undefined,
      });
  }

  cargarCategorias(): void {
    this.categoriasLoading.set(true);
    this.categoriasError.set(null);

    const params: CategoriaListParams = {
      search: this.categoriaFilters.search.trim() || undefined,
      estado: this.categoriaFilters.estado || undefined,
      sort: 'nombre',
      direction: 'asc',
    };

    this.service
      .categorias(params)
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => {
          this.categoriasLoading.set(false);
          this.categorias.set(response.data);
          this.abilities.set(response.can);
        },
        error: (error: InventarioApiError) => {
          this.categoriasLoading.set(false);
          this.categorias.set([]);
          this.categoriasError.set(error.message);
        },
      });
  }

  aplicarFiltrosCategorias(): void {
    this.cargarCategorias();
  }

  limpiarFiltrosCategorias(): void {
    this.categoriaFilters = { ...FILTROS_CATEGORIA_INICIALES };
    this.categoriaSearchControl.setValue('', { emitEvent: false });
    this.cargarCategorias();
  }

  abrirCrearCategoria(): void {
    this.modalError.set(null);
    this.editingCategoria.set(null);
    this.categoriaModalMode.set('create');
    this.categoriaForm.reset({ nombre: '', descripcion: '' });
    this.categoriaModalOpen.set(true);
  }

  abrirEditarCategoria(categoria: CategoriaInventario): void {
    this.modalError.set(null);
    this.editingCategoria.set(categoria);
    this.categoriaModalMode.set('edit');
    this.categoriaForm.reset({
      nombre: categoria.nombre,
      descripcion: categoria.descripcion ?? '',
    });
    this.categoriaModalOpen.set(true);
  }

  guardarCategoria(): void {
    if (this.categoriaForm.invalid) {
      this.categoriaForm.markAllAsTouched();
      return;
    }

    const raw = this.categoriaForm.getRawValue();
    const descripcion = raw.descripcion.trim() === '' ? null : raw.descripcion.trim();

    this.saving.set(true);
    this.modalError.set(null);

    const request$ =
      this.categoriaModalMode() === 'create'
        ? this.service.crearCategoria({
            nombre: raw.nombre.trim(),
            descripcion,
          } satisfies CategoriaCreatePayload)
        : this.service.actualizarCategoria(this.editingCategoria()?.id ?? 0, {
            nombre: raw.nombre.trim(),
            descripcion,
            version: this.editingCategoria()?.version ?? 1,
          } satisfies CategoriaUpdatePayload);

    request$.pipe(takeUntilDestroyed(this.destroyRef)).subscribe({
      next: () => {
        this.saving.set(false);
        this.categoriaModalOpen.set(false);
        this.toast.success(
          this.categoriaModalMode() === 'create' ? 'Categoría creada' : 'Categoría actualizada',
          'Los datos se guardaron correctamente.',
        );
        this.cargarCategorias();
        this.cargarOpciones();
      },
      error: (error: InventarioApiError) => {
        this.saving.set(false);
        this.modalError.set(error);
        this.marcarErroresServidor(error, this.categoriaForm);
      },
    });
  }

  abrirEstadoCategoria(categoria: CategoriaInventario, mode: 'activate' | 'deactivate'): void {
    this.modalError.set(null);
    this.categoriaStatusTarget.set(categoria);
    this.categoriaStatusMode.set(mode);
    this.categoriaStatusForm.reset({ motivo: '' });
    this.categoriaStatusOpen.set(true);
  }

  guardarEstadoCategoria(): void {
    const categoria = this.categoriaStatusTarget();

    if (categoria === null) {
      return;
    }

    const motivo = this.categoriaStatusForm.getRawValue().motivo.trim();

    if (this.categoriaStatusMode() === 'deactivate' && motivo === '') {
      this.modalError.set({
        status: 422,
        message: 'El motivo de la desactivación es obligatorio.',
        errors: { motivo: ['El motivo de la desactivación es obligatorio.'] },
      });
      return;
    }

    const payload: CategoriaStatusPayload = {
      version: categoria.version,
    };

    if (this.categoriaStatusMode() === 'deactivate') {
      payload.motivo = motivo;
    }

    this.saving.set(true);
    this.modalError.set(null);

    const request$ =
      this.categoriaStatusMode() === 'deactivate'
        ? this.service.desactivarCategoria(categoria.id, payload)
        : this.service.activarCategoria(categoria.id, payload);

    request$.pipe(takeUntilDestroyed(this.destroyRef)).subscribe({
      next: () => {
        this.saving.set(false);
        this.categoriaStatusOpen.set(false);
        this.toast.success(
          this.categoriaStatusMode() === 'deactivate'
            ? 'Categoría desactivada'
            : 'Categoría activada',
          'El estado se actualizó correctamente.',
        );
        this.cargarCategorias();
        this.cargarOpciones();
      },
      error: (error: InventarioApiError) => {
        this.saving.set(false);
        this.modalError.set(error);
        if (error.errors) {
          this.marcarErroresServidor(error, this.categoriaStatusForm);
        }
      },
    });
  }

  exportar(formato: FormatoExport): void {
    if (this.exporting() !== null) {
      return;
    }

    this.exporting.set(formato);

    this.service
      .exportar(formato, this.params())
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (descarga) => {
          this.exporting.set(null);
          this.descargar(descarga);
        },
        error: (error: InventarioApiError) => {
          this.exporting.set(null);
          this.toast.error('No se pudo exportar', error.message);
        },
      });
  }

  exportarHistorial(formato: FormatoExport): void {
    const articulo = this.selectedArticulo();

    if (articulo === null || this.exporting() !== null) {
      return;
    }

    this.exporting.set(formato);

    this.service
      .exportarHistorial(articulo.id, formato)
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (descarga) => {
          this.exporting.set(null);
          this.descargar(descarga);
        },
        error: (error: InventarioApiError) => {
          this.exporting.set(null);
          this.toast.error('No se pudo exportar el historial', error.message);
        },
      });
  }

  fieldError(field: string): string | null {
    return this.modalError()?.errors?.[field]?.[0] ?? null;
  }

  cerrarArticuloModal(): void {
    this.articuloModalOpen.set(false);
    this.modalError.set(null);
  }

  cerrarConteoModal(): void {
    this.conteoModalOpen.set(false);
    this.modalError.set(null);
  }

  cerrarBajaModal(): void {
    this.bajaModalOpen.set(false);
    this.modalError.set(null);
  }

  cerrarCategoriaModal(): void {
    this.categoriaModalOpen.set(false);
    this.modalError.set(null);
  }

  cerrarCategoriaStatusModal(): void {
    this.categoriaStatusOpen.set(false);
    this.modalError.set(null);
  }

  cambiarFaltantes(event: Event): void {
    this.filters.faltantes = (event.target as HTMLInputElement).checked;
    this.aplicarFiltros();
  }

  cambiarSucursal(value: string): void {
    this.filters.sucursal_id = value;
    this.aplicarFiltros();
  }

  cambiarCategoria(value: string): void {
    this.filters.categoria_id = value;
    this.aplicarFiltros();
  }

  cambiarEstado(value: string): void {
    this.filters.estado = value as EstadoArticulo | '';
    this.aplicarFiltros();
  }

  cambiarEstadoCategoriaFilter(value: string): void {
    this.categoriaFilters.estado = value as CategoriaEstado | '';
    this.aplicarFiltrosCategorias();
  }

  setEstadoInicial(value: string): void {
    this.articuloForm.controls.estado_inicial.setValue(value as EstadoConteo);
  }

  setEstadoConteo(value: string): void {
    this.conteoForm.controls.estado.setValue(value as EstadoConteo);
  }

  haySucursales(): boolean {
    return this.opciones().sucursales.length > 0;
  }

  puedeCrearArticulo(): boolean {
    return this.abilities().create && this.haySucursales() && this.activeCategorias().length > 0;
  }

  private params(): InventarioListParams {
    return {
      search: this.filters.search.trim() || undefined,
      sucursal_id: this.filters.sucursal_id === '' ? undefined : Number(this.filters.sucursal_id),
      categoria_id:
        this.filters.categoria_id === '' ? undefined : Number(this.filters.categoria_id),
      estado: this.filters.estado || undefined,
      faltantes: this.filters.faltantes || undefined,
      page: this.page(),
      per_page: 15,
      sort: this.sort(),
      direction: this.direction(),
    };
  }

  private descargar(descarga: InventarioDescarga): void {
    const url = URL.createObjectURL(descarga.blob);
    const link = document.createElement('a');

    link.href = url;
    link.download = descarga.filename;
    link.click();

    URL.revokeObjectURL(url);
  }

  private abilitiesFromAuth(): InventarioPageAbilities {
    return {
      view: this.auth.hasPermission('inventario.ver'),
      create: this.auth.hasPermission('inventario.crear'),
      update: this.auth.hasPermission('inventario.editar'),
      register_count: this.auth.hasPermission('inventario.registrar_conteo'),
      deactivate: this.auth.hasPermission('inventario.dar_baja'),
      export: this.auth.hasPermission('inventario.exportar'),
      pdf: true,
      manage_categories: this.auth.hasPermission('inventario_categoria.administrar'),
    };
  }

  private marcarErroresServidor(error: InventarioApiError, form: FormGroup): void {
    Object.keys(error.errors ?? {}).forEach((field) => {
      form.get(field)?.markAsTouched();
    });
  }
}

function today(): string {
  const now = new Date();
  const year = now.getFullYear();
  const month = String(now.getMonth() + 1).padStart(2, '0');
  const day = String(now.getDate()).padStart(2, '0');

  return `${year}-${month}-${day}`;
}
