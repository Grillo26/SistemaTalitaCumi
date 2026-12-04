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
import { AuthService } from '../../../core/services/auth.service';
import { ToastService } from '../../../core/services/toast.service';
import { PageBreadcrumbComponent } from '../../../shared/components/common/page-breadcrumb/page-breadcrumb.component';
import { ComponentCardComponent } from '../../../shared/components/common/component-card/component-card.component';
import { AlertComponent } from '../../../shared/components/ui/alert/alert.component';
import { BadgeComponent } from '../../../shared/components/ui/badge/badge.component';
import { ButtonComponent } from '../../../shared/components/ui/button/button.component';
import { ModalComponent } from '../../../shared/components/ui/modal/modal.component';
import { InputDirective } from '../../../shared/components/ui/input/input.directive';
import { PaginationComponent } from '../../../shared/components/ui/pagination/pagination.component';
import { SelectFieldComponent } from '../../../shared/components/ui/select/select-field.component';
import { TextareaDirective } from '../../../shared/components/ui/textarea/textarea.directive';
import { TABLE_IMPORTS } from '../../../shared/components/ui/table';
import { InventarioDateInputComponent } from '../inventario-date-input.component';
import {
  CategoriaMaterial,
  CategoriaMaterialCreatePayload,
  CategoriaMaterialListParams,
  CategoriaMaterialStatusPayload,
  CategoriaMaterialUpdatePayload,
  EMPTY_MATERIAL_ABILITIES,
  EMPTY_MATERIAL_RESUMEN,
  FormMode,
  FormatoExport,
  MATERIAL_ESTADO_OPTIONS,
  Material,
  MaterialAbilities,
  MaterialApiError,
  MaterialCreatePayload,
  MaterialDescarga,
  MaterialEstado,
  MaterialListParams,
  MaterialListResponse,
  MaterialOpciones,
  MaterialResumen,
  MaterialSucursal,
  MaterialTab,
  MaterialUpdatePayload,
  MaterialStatusPayload,
  MovimientoListResponse,
  MovimientoStock,
  PrecioListResponse,
  PrecioMaterial,
  PrecioPayload,
  STOCK_FILTER_OPTIONS,
  StockFiltro,
  StockPayload,
  formatBs,
  formatFecha,
  formatFechaHora,
  materialEstadoColor,
  movimientoColor,
  stockColor,
} from './materiales.models';
import { MaterialesService } from './materiales.service';

const OPCIONES_INICIALES: MaterialOpciones = {
  categorias: [],
  sucursales: [],
};

const FILTROS_INICIALES = {
  search: '',
  sucursal_id: '',
  categoria_id: '',
  estado: '' as MaterialEstado | '',
  stock: 'todos' as StockFiltro,
};

const FILTROS_CATEGORIA_INICIALES = {
  search: '',
  estado: '' as MaterialEstado | '',
};

@Component({
  selector: 'app-materiales-page',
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
  templateUrl: './materiales.page.html',
})
export class MaterialesPageComponent implements OnInit {
  private readonly service = inject(MaterialesService);
  private readonly auth = inject(AuthService);
  private readonly toast = inject(ToastService);
  private readonly fb = inject(FormBuilder);
  private readonly destroyRef = inject(DestroyRef);

  readonly formatBs = formatBs;
  readonly formatFecha = formatFecha;
  readonly formatFechaHora = formatFechaHora;
  readonly materialEstadoColor = materialEstadoColor;
  readonly movimientoColor = movimientoColor;
  readonly stockColor = stockColor;
  readonly estadoOptions = MATERIAL_ESTADO_OPTIONS;
  readonly stockOptions = STOCK_FILTER_OPTIONS;

  readonly activeTab = signal<MaterialTab>('catalogo');
  readonly abilities = signal<MaterialAbilities>(EMPTY_MATERIAL_ABILITIES);
  readonly opciones = signal<MaterialOpciones>(OPCIONES_INICIALES);
  readonly resumen = signal<MaterialResumen>(EMPTY_MATERIAL_RESUMEN);

  readonly materiales = signal<Material[]>([]);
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

  readonly categorias = signal<CategoriaMaterial[]>([]);
  readonly categoriasLoading = signal(false);
  readonly categoriasError = signal<string | null>(null);

  readonly searchControl = new FormControl('', { nonNullable: true });
  readonly categoriaSearchControl = new FormControl('', { nonNullable: true });

  filters = { ...FILTROS_INICIALES };
  categoriaFilters = { ...FILTROS_CATEGORIA_INICIALES };

  readonly materialModalOpen = signal(false);
  readonly materialModalMode = signal<FormMode>('create');
  readonly editingMaterial = signal<Material | null>(null);
  stockInputs: Array<{ sucursal_id: number; nombre: string; stock: number }> = [];

  readonly detailOpen = signal(false);
  readonly selectedMaterial = signal<Material | null>(null);
  readonly precios = signal<PrecioMaterial[]>([]);
  readonly preciosPage = signal(1);
  readonly preciosLastPage = signal(1);
  readonly preciosTotal = signal(0);
  readonly preciosLoading = signal(false);
  readonly preciosError = signal<string | null>(null);
  readonly movimientos = signal<MovimientoStock[]>([]);
  readonly movimientosPage = signal(1);
  readonly movimientosLastPage = signal(1);
  readonly movimientosTotal = signal(0);
  readonly movimientosLoading = signal(false);
  readonly movimientosError = signal<string | null>(null);

  readonly precioModalOpen = signal(false);
  readonly stockModalOpen = signal(false);
  readonly statusModalOpen = signal(false);
  readonly statusMode = signal<'activate' | 'deactivate'>('deactivate');

  readonly categoriaModalOpen = signal(false);
  readonly categoriaModalMode = signal<FormMode>('create');
  readonly editingCategoria = signal<CategoriaMaterial | null>(null);
  readonly categoriaStatusOpen = signal(false);
  readonly categoriaStatusTarget = signal<CategoriaMaterial | null>(null);
  readonly categoriaStatusMode = signal<'activate' | 'deactivate'>('deactivate');

  readonly saving = signal(false);
  readonly modalError = signal<MaterialApiError | null>(null);

  readonly materialForm = this.fb.nonNullable.group({
    categoria_id: ['', [Validators.required]],
    nombre: ['', [Validators.required, Validators.maxLength(200)]],
    descripcion: [''],
    precio: ['', [Validators.required, Validators.pattern(/^\d{1,10}(\.\d{1,2})?$/)]],
    stock_minimo: [0, [Validators.required, Validators.min(0), Validators.max(1000000)]],
  });

  readonly precioForm = this.fb.nonNullable.group({
    precio: ['', [Validators.required, Validators.pattern(/^\d{1,10}(\.\d{1,2})?$/)]],
    vigente_desde: [today(), [Validators.required]],
    motivo: [''],
  });

  readonly stockForm = this.fb.nonNullable.group({
    sucursal_id: ['', [Validators.required]],
    stock_nuevo: [0, [Validators.required, Validators.min(0), Validators.max(1000000)]],
    motivo: ['', [Validators.required, Validators.minLength(3), Validators.maxLength(1000)]],
  });

  readonly statusForm = this.fb.nonNullable.group({
    motivo: ['', [Validators.maxLength(1000)]],
  });

  readonly categoriaForm = this.fb.nonNullable.group({
    nombre: ['', [Validators.required, Validators.maxLength(100)]],
    descripcion: [''],
  });

  readonly categoriaStatusForm = this.fb.nonNullable.group({
    motivo: ['', [Validators.maxLength(1000)]],
  });

  readonly branchOptions = computed(() =>
    this.opciones().sucursales.map((branch) => ({
      value: String(branch.id),
      label: `${branch.codigo} · ${branch.nombre}`,
    })),
  );

  readonly sucursalFormOptions = computed(() =>
    this.opciones().sucursales.map((branch) => ({
      value: String(branch.id),
      label: `${branch.codigo} · ${branch.nombre}`,
    })),
  );

  readonly categoriaFilterOptions = computed(() => [
    { value: '', label: 'Todas las categorías' },
    ...this.opciones().categorias.map((categoria) => ({
      value: String(categoria.id),
      label: categoria.activo ? categoria.nombre : `${categoria.nombre} (inactiva)`,
    })),
  ]);

  readonly categoriaFormOptions = computed(() => {
    const currentId = this.editingMaterial()?.categoria?.id ?? null;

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

  readonly isEditMaterial = computed(() => this.materialModalMode() === 'edit');
  readonly isEditCategoria = computed(() => this.categoriaModalMode() === 'edit');

  readonly stocksDetalle = computed(() => {
    const material = this.selectedMaterial();

    if (material === null) {
      return [];
    }

    return this.opciones().sucursales.map((branch) => {
      const stock = material.stocks.find((item) => item.sucursal?.id === branch.id);

      return {
        ...branch,
        stock: stock?.stock ?? 0,
        version: stock?.version ?? 1,
      };
    });
  });

  readonly detalleStockBajo = computed(() => {
    const material = this.selectedMaterial();

    if (material === null) {
      return false;
    }

    return this.stocksDetalle().some((item) => item.stock < material.stock_minimo);
  });

  readonly stockEnFormulario = (): number => {
    const branchId = Number(this.stockForm.controls.sucursal_id.value || 0);

    return materialStockFor(this.selectedMaterial(), branchId);
  };
  ngOnInit(): void {
    this.abilities.set(this.abilitiesFromAuth());

    this.searchControl.valueChanges
      .pipe(debounceTime(300), distinctUntilChanged(), takeUntilDestroyed(this.destroyRef))
      .subscribe((value) => {
        this.filters.search = value;
        this.page.set(1);
        this.cargarMateriales();
      });

    this.categoriaSearchControl.valueChanges
      .pipe(debounceTime(300), distinctUntilChanged(), takeUntilDestroyed(this.destroyRef))
      .subscribe((value) => {
        this.categoriaFilters.search = value;
        this.cargarCategorias();
      });

    this.cargarOpciones();
  }

  setTab(tab: MaterialTab): void {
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

          if (
            this.filters.sucursal_id === '' ||
            !response.data.sucursales.some(
              (branch) => String(branch.id) === this.filters.sucursal_id,
            )
          ) {
            this.filters.sucursal_id =
              response.data.sucursales.length === 0
                ? ''
                : String(response.data.sucursales[0].id);
          }

          this.cargarMateriales();
        },
        error: (error: MaterialApiError) => {
          this.toast.warning('No se pudieron cargar las opciones', error.message);
        },
      });
  }

  cargarMateriales(): void {
    if (this.filters.sucursal_id === '') {
      this.loading.set(false);
      this.materiales.set([]);
      this.error.set('No tenés sucursales activas asignadas.');
      return;
    }

    this.loading.set(true);
    this.error.set(null);

    this.service
      .listar(this.params())
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response: MaterialListResponse) => {
          this.loading.set(false);
          this.materiales.set(response.data);
          this.resumen.set(response.resumen);
          this.filters.sucursal_id = String(response.sucursal_id);
          this.page.set(response.meta.current_page);
          this.lastPage.set(response.meta.last_page);
          this.total.set(response.meta.total);
          this.from.set(response.meta.from);
          this.to.set(response.meta.to);
          this.abilities.set(response.can);
        },
        error: (error: MaterialApiError) => {
          this.loading.set(false);
          this.materiales.set([]);
          this.resumen.set(EMPTY_MATERIAL_RESUMEN);
          this.error.set(error.message);
        },
      });
  }

  aplicarFiltros(): void {
    this.page.set(1);
    this.cargarMateriales();
  }

  limpiarFiltros(): void {
    this.filters = {
      ...FILTROS_INICIALES,
      sucursal_id:
        this.opciones().sucursales.length === 0
          ? ''
          : String(this.opciones().sucursales[0].id),
    };
    this.searchControl.setValue('', { emitEvent: false });
    this.page.set(1);
    this.cargarMateriales();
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
    this.filters.estado = value as MaterialEstado | '';
    this.aplicarFiltros();
  }

  cambiarStock(value: string): void {
    this.filters.stock = value as StockFiltro;
    this.aplicarFiltros();
  }

  cambiarPagina(page: number): void {
    this.page.set(page);
    this.cargarMateriales();
  }

  ordenarPor(campo: string): void {
    if (this.sort() === campo) {
      this.direction.set(this.direction() === 'asc' ? 'desc' : 'asc');
    } else {
      this.sort.set(campo);
      this.direction.set('asc');
    }

    this.page.set(1);
    this.cargarMateriales();
  }

  abrirCrearMaterial(): void {
    this.editingMaterial.set(null);
    this.materialModalMode.set('create');
    this.modalError.set(null);

    const category = this.activeCategorias()[0] ?? null;

    this.materialForm.reset({
      categoria_id: category === null ? '' : String(category.id),
      nombre: '',
      descripcion: '',
      precio: '',
      stock_minimo: 0,
    });

    this.stockInputs = this.opciones().sucursales.map((branch) => ({
      sucursal_id: branch.id,
      nombre: branch.nombre,
      stock: 0,
    }));

    this.materialModalOpen.set(true);
  }

  abrirEditarMaterial(material: Material): void {
    this.detailOpen.set(false);
    this.editingMaterial.set(material);
    this.materialModalMode.set('edit');
    this.modalError.set(null);

    this.materialForm.reset({
      categoria_id: material.categoria === null ? '' : String(material.categoria.id),
      nombre: material.nombre,
      descripcion: material.descripcion ?? '',
      precio: material.precio,
      stock_minimo: material.stock_minimo,
    });

    this.materialModalOpen.set(true);
  }

  guardarMaterial(): void {
    if (this.materialForm.invalid) {
      this.materialForm.markAllAsTouched();
      return;
    }

    const raw = this.materialForm.getRawValue();
    const precio = raw.precio.trim();

    if (this.materialModalMode() === 'create' && (!/^\d{1,10}(\.\d{1,2})?$/.test(precio) || Number(precio) <= 0)) {
      this.modalError.set({
        status: 422,
        message: 'El precio debe ser un número mayor que cero con hasta dos decimales.',
        errors: { precio: ['El precio debe ser un número mayor que cero con hasta dos decimales.'] },
      });
      return;
    }

    const descripcion = raw.descripcion.trim() === '' ? null : raw.descripcion.trim();
    this.saving.set(true);
    this.modalError.set(null);

    const request$ =
      this.materialModalMode() === 'create'
        ? this.service.crear({
            categoria_id: Number(raw.categoria_id),
            nombre: raw.nombre.trim(),
            descripcion,
            precio,
            stock_minimo: Number(raw.stock_minimo),
            activo: true,
            stocks: this.stockInputs.map((item) => ({
              sucursal_id: item.sucursal_id,
              stock: Number(item.stock),
            })),
          } satisfies MaterialCreatePayload)
        : this.service.actualizar(this.editingMaterial()?.id ?? 0, {
            categoria_id: Number(raw.categoria_id),
            nombre: raw.nombre.trim(),
            descripcion,
            stock_minimo: Number(raw.stock_minimo),
            version: this.editingMaterial()?.version ?? 1,
          } satisfies MaterialUpdatePayload);

    request$.pipe(takeUntilDestroyed(this.destroyRef)).subscribe({
      next: () => {
        this.saving.set(false);
        this.materialModalOpen.set(false);
        this.toast.success(
          this.materialModalMode() === 'create' ? 'Material creado' : 'Material actualizado',
          'Los datos se guardaron correctamente.',
        );
        this.cargarOpciones();
      },
      error: (error: MaterialApiError) => {
        this.saving.set(false);
        this.modalError.set(error);
        this.marcarErroresServidor(error, this.materialForm);
      },
    });
  }

  cerrarMaterialModal(): void {
    this.materialModalOpen.set(false);
    this.modalError.set(null);
  }

  abrirDetalle(material: Material): void {
    this.selectedMaterial.set(material);
    this.detailOpen.set(true);

    this.service
      .ver(material.id)
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => this.selectedMaterial.set(response.data),
        error: () => undefined,
      });

    this.cargarPrecios(1);
    this.cargarMovimientos(1);
  }

  cerrarDetalle(): void {
    this.detailOpen.set(false);
    this.selectedMaterial.set(null);
    this.precios.set([]);
    this.movimientos.set([]);
  }

  cargarPrecios(page: number): void {
    const material = this.selectedMaterial();

    if (material === null) {
      return;
    }

    this.preciosLoading.set(true);
    this.preciosError.set(null);

    this.service
      .precios(material.id, { page, per_page: 10 })
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response: PrecioListResponse) => {
          this.preciosLoading.set(false);
          this.precios.set(response.data);
          this.preciosPage.set(response.meta.current_page);
          this.preciosLastPage.set(response.meta.last_page);
          this.preciosTotal.set(response.meta.total);
        },
        error: (error: MaterialApiError) => {
          this.preciosLoading.set(false);
          this.preciosError.set(error.message);
        },
      });
  }

  cargarMovimientos(page: number): void {
    const material = this.selectedMaterial();

    if (material === null) {
      return;
    }

    this.movimientosLoading.set(true);
    this.movimientosError.set(null);

    this.service
      .movimientos(material.id, { page, per_page: 10 })
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response: MovimientoListResponse) => {
          this.movimientosLoading.set(false);
          this.movimientos.set(response.data);
          this.movimientosPage.set(response.meta.current_page);
          this.movimientosLastPage.set(response.meta.last_page);
          this.movimientosTotal.set(response.meta.total);
        },
        error: (error: MaterialApiError) => {
          this.movimientosLoading.set(false);
          this.movimientosError.set(error.message);
        },
      });
  }

  abrirPrecio(material: Material): void {
    this.detailOpen.set(false);
    this.selectedMaterial.set(material);
    this.modalError.set(null);
    this.precioForm.reset({
      precio: material.precio,
      vigente_desde: today(),
      motivo: '',
    });
    this.precioModalOpen.set(true);
  }

  guardarPrecio(): void {
    if (this.precioForm.invalid) {
      this.precioForm.markAllAsTouched();
      return;
    }

    const material = this.selectedMaterial();

    if (material === null) {
      return;
    }

    const raw = this.precioForm.getRawValue();
    const precio = raw.precio.trim();

    if (!/^\d{1,10}(\.\d{1,2})?$/.test(precio) || Number(precio) <= 0) {
      this.modalError.set({
        status: 422,
        message: 'El precio debe ser un número mayor que cero con hasta dos decimales.',
        errors: { precio: ['El precio debe ser un número mayor que cero con hasta dos decimales.'] },
      });
      return;
    }

    const payload: PrecioPayload = {
      precio,
      vigente_desde: raw.vigente_desde,
      motivo: raw.motivo.trim() === '' ? null : raw.motivo.trim(),
      version: material.version,
    };

    this.saving.set(true);
    this.modalError.set(null);

    this.service
      .actualizarPrecio(material.id, payload)
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: () => {
          this.saving.set(false);
          this.precioModalOpen.set(false);
          this.toast.success('Precio actualizado', 'El precio anterior se conservó en el historial.');
          this.cargarMateriales();
          this.abrirDetallePorId(material.id);
        },
        error: (error: MaterialApiError) => {
          this.saving.set(false);
          this.modalError.set(error);
          this.marcarErroresServidor(error, this.precioForm);
        },
      });
  }

  cerrarPrecioModal(): void {
    this.precioModalOpen.set(false);
    this.modalError.set(null);
  }

  abrirStock(material: Material): void {
    this.detailOpen.set(false);
    this.selectedMaterial.set(material);
    this.modalError.set(null);

    this.service
      .ver(material.id)
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => {
          this.selectedMaterial.set(response.data);
          this.prepararStockModal(response.data);
        },
        error: (error: MaterialApiError) => {
          this.toast.error('No se pudo cargar el stock', error.message);
        },
      });
  }

  private prepararStockModal(material: Material): void {
    const branch =
      this.opciones().sucursales.find(
        (item) => String(item.id) === this.filters.sucursal_id,
      ) ?? this.opciones().sucursales[0] ?? null;
    const stock = branch === null ? 0 : materialStockFor(material, branch.id);

    this.stockForm.reset({
      sucursal_id: branch === null ? '' : String(branch.id),
      stock_nuevo: stock,
      motivo: '',
    });
    this.stockModalOpen.set(true);
  }

  cambiarSucursalStock(value: string): void {
    this.stockForm.controls.sucursal_id.setValue(value);

    const material = this.selectedMaterial();
    const stock = material === null ? 0 : materialStockFor(material, Number(value));
    this.stockForm.controls.stock_nuevo.setValue(stock);
  }

  guardarStock(): void {
    if (this.stockForm.invalid) {
      this.stockForm.markAllAsTouched();
      return;
    }

    const material = this.selectedMaterial();

    if (material === null) {
      return;
    }

    const raw = this.stockForm.getRawValue();
    const sucursalId = Number(raw.sucursal_id);
    const payload: StockPayload = {
      sucursal_id: sucursalId,
      stock_nuevo: Number(raw.stock_nuevo),
      motivo: raw.motivo.trim(),
      version: materialStockVersionFor(material, sucursalId),
    };

    this.saving.set(true);
    this.modalError.set(null);

    this.service
      .ajustarStock(material.id, payload)
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: () => {
          this.saving.set(false);
          this.stockModalOpen.set(false);
          this.toast.success('Stock ajustado', 'El movimiento quedó registrado en el historial.');
          this.cargarMateriales();
          this.abrirDetallePorId(material.id);
        },
        error: (error: MaterialApiError) => {
          this.saving.set(false);
          this.modalError.set(error);
          this.marcarErroresServidor(error, this.stockForm);
        },
      });
  }

  cerrarStockModal(): void {
    this.stockModalOpen.set(false);
    this.modalError.set(null);
  }

  abrirEstado(material: Material, mode: 'activate' | 'deactivate'): void {
    this.detailOpen.set(false);
    this.selectedMaterial.set(material);
    this.statusMode.set(mode);
    this.modalError.set(null);
    this.statusForm.reset({ motivo: '' });
    this.statusModalOpen.set(true);
  }

  guardarEstado(): void {
    const material = this.selectedMaterial();

    if (material === null) {
      return;
    }

    const motivo = this.statusForm.getRawValue().motivo.trim();

    if (this.statusMode() === 'deactivate' && motivo === '') {
      this.modalError.set({
        status: 422,
        message: 'El motivo de la inactivación es obligatorio.',
        errors: { motivo: ['El motivo de la inactivación es obligatorio.'] },
      });
      return;
    }

    const payload: MaterialStatusPayload = {
      version: material.version,
    };

    if (this.statusMode() === 'deactivate') {
      payload.motivo = motivo;
    }

    this.saving.set(true);
    this.modalError.set(null);

    const request$ =
      this.statusMode() === 'deactivate'
        ? this.service.desactivar(material.id, payload)
        : this.service.activar(material.id, payload);

    request$.pipe(takeUntilDestroyed(this.destroyRef)).subscribe({
      next: () => {
        this.saving.set(false);
        this.statusModalOpen.set(false);
        this.toast.success(
          this.statusMode() === 'deactivate' ? 'Material inactivado' : 'Material activado',
          'El estado se actualizó correctamente.',
        );
        this.cargarMateriales();
        this.abrirDetallePorId(material.id);
      },
      error: (error: MaterialApiError) => {
        this.saving.set(false);
        this.modalError.set(error);
        this.marcarErroresServidor(error, this.statusForm);
      },
    });
  }

  cerrarStatusModal(): void {
    this.statusModalOpen.set(false);
    this.modalError.set(null);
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

    const params: CategoriaMaterialListParams = {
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
        error: (error: MaterialApiError) => {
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

  abrirEditarCategoria(categoria: CategoriaMaterial): void {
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
          } satisfies CategoriaMaterialCreatePayload)
        : this.service.actualizarCategoria(this.editingCategoria()?.id ?? 0, {
            nombre: raw.nombre.trim(),
            descripcion,
            version: this.editingCategoria()?.version ?? 1,
          } satisfies CategoriaMaterialUpdatePayload);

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
      error: (error: MaterialApiError) => {
        this.saving.set(false);
        this.modalError.set(error);
        this.marcarErroresServidor(error, this.categoriaForm);
      },
    });
  }

  cerrarCategoriaModal(): void {
    this.categoriaModalOpen.set(false);
    this.modalError.set(null);
  }

  abrirEstadoCategoria(categoria: CategoriaMaterial, mode: 'activate' | 'deactivate'): void {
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

    const payload: CategoriaMaterialStatusPayload = {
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
      error: (error: MaterialApiError) => {
        this.saving.set(false);
        this.modalError.set(error);
        this.marcarErroresServidor(error, this.categoriaStatusForm);
      },
    });
  }

  cerrarCategoriaStatusModal(): void {
    this.categoriaStatusOpen.set(false);
    this.modalError.set(null);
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
        error: (error: MaterialApiError) => {
          this.exporting.set(null);
          this.toast.error('No se pudo exportar', error.message);
        },
      });
  }

  fieldError(field: string): string | null {
    return this.modalError()?.errors?.[field]?.[0] ?? null;
  }

  puedeCrearMaterial(): boolean {
    return (
      this.abilities().create &&
      this.opciones().sucursales.length > 0 &&
      this.activeCategorias().length > 0
    );
  }

  cambiarEstadoCategoriaFilter(value: string): void {
    this.categoriaFilters.estado = value as MaterialEstado | '';
    this.aplicarFiltrosCategorias();
  }

  stockFor(sucursalId: number): number {
    return materialStockFor(this.selectedMaterial(), sucursalId);
  }

  stockVersionFor(sucursalId: number): number {
    return materialStockVersionFor(this.selectedMaterial(), sucursalId);
  }

  private params(): MaterialListParams {
    return {
      search: this.filters.search.trim() || undefined,
      sucursal_id: this.filters.sucursal_id === '' ? undefined : Number(this.filters.sucursal_id),
      categoria_id:
        this.filters.categoria_id === '' ? undefined : Number(this.filters.categoria_id),
      estado: this.filters.estado || undefined,
      stock: this.filters.stock,
      page: this.page(),
      per_page: 15,
      sort: this.sort(),
      direction: this.direction(),
    };
  }

  private descargar(descarga: MaterialDescarga): void {
    const url = URL.createObjectURL(descarga.blob);
    const link = document.createElement('a');

    link.href = url;
    link.download = descarga.filename;
    link.click();

    URL.revokeObjectURL(url);
  }

  private abilitiesFromAuth(): MaterialAbilities {
    return {
      view: this.auth.hasPermission('material.ver'),
      create: this.auth.hasPermission('material.crear'),
      update: this.auth.hasPermission('material.editar'),
      change_price: this.auth.hasPermission('material.cambiar_precio'),
      adjust_stock: this.auth.hasPermission('material.ajustar_stock'),
      change_status: this.auth.hasPermission('material.cambiar_estado'),
      export: this.auth.hasPermission('material.exportar'),
      pdf: true,
      manage_categories: this.auth.hasPermission('material_categoria.administrar'),
    };
  }

  private marcarErroresServidor(error: MaterialApiError, form: FormGroup): void {
    Object.keys(error.errors ?? {}).forEach((field) => {
      form.get(field)?.markAsTouched();
    });
  }
}

function materialStockFor(material: Material | null, sucursalId: number): number {
  if (material === null) {
    return 0;
  }

  return material.stocks.find((stock) => stock.sucursal?.id === sucursalId)?.stock ?? 0;
}

function materialStockVersionFor(material: Material | null, sucursalId: number): number {
  if (material === null) {
    return 1;
  }

  return material.stocks.find((stock) => stock.sucursal?.id === sucursalId)?.version ?? 1;
}

function today(): string {
  const now = new Date();
  const year = now.getFullYear();
  const month = String(now.getMonth() + 1).padStart(2, '0');
  const day = String(now.getDate()).padStart(2, '0');

  return `${year}-${month}-${day}`;
}
