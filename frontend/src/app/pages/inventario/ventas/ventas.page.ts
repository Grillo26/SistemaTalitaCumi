import { Component, DestroyRef, OnInit, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { FormsModule } from '@angular/forms';
import { AuthService } from '../../../core/services/auth.service';
import { ToastService } from '../../../core/services/toast.service';
import { PageBreadcrumbComponent } from '../../../shared/components/common/page-breadcrumb/page-breadcrumb.component';
import { ComponentCardComponent } from '../../../shared/components/common/component-card/component-card.component';
import { AlertComponent } from '../../../shared/components/ui/alert/alert.component';
import { BadgeComponent } from '../../../shared/components/ui/badge/badge.component';
import { ButtonComponent } from '../../../shared/components/ui/button/button.component';
import { InputDirective } from '../../../shared/components/ui/input/input.directive';
import { ModalComponent } from '../../../shared/components/ui/modal/modal.component';
import { PaginationComponent } from '../../../shared/components/ui/pagination/pagination.component';
import { SelectFieldComponent } from '../../../shared/components/ui/select/select-field.component';
import { TextareaDirective } from '../../../shared/components/ui/textarea/textarea.directive';
import { TABLE_IMPORTS } from '../../../shared/components/ui/table';
import { Paciente } from '../../pacientes/pacientes.models';
import { PacientesService } from '../../pacientes/pacientes.service';
import { ComprobanteViewerComponent } from '../../pagos/comprobantes/comprobante-viewer.component';
import { InventarioDateInputComponent } from '../inventario-date-input.component';
import { Material, formatBs, formatFecha, formatFechaHora } from '../materiales/materiales.models';
import { MaterialesService } from '../materiales/materiales.service';
import {
  EMPTY_VENTA_ABILITIES,
  EMPTY_VENTA_OPCIONES,
  EMPTY_VENTA_RESUMEN,
  VENTA_ESTADO_OPTIONS,
  Venta,
  VentaAbilities,
  VentaAnulacionPreview,
  VentaApiError,
  VentaEstado,
  VentaFormatoExport,
  VentaListParams,
  VentaOpciones,
  VentaResumen,
  VentaTutorOpcion,
  medioPagoLabel,
  ventaEstadoColor,
} from './ventas.models';
import { VentasService } from './ventas.service';

interface ItemVentaDraft {
  material_id: number;
  nombre: string;
  precio: string;
  stock: number;
  cantidad: number;
}

interface FormularioVenta {
  sucursal_id: string;
  paciente_id: string;
  tutor_id: string;
  comprador_nombre: string;
  medio_pago: 'efectivo' | 'qr';
  referencia_pago: string;
}

const FILTROS_INICIALES = {
  search: '',
  sucursal_id: '',
  paciente_id: '',
  material_id: '',
  estado: '' as VentaEstado | '',
  periodo_desde: '',
  periodo_hasta: '',
};

const FORMULARIO_INICIAL: FormularioVenta = {
  sucursal_id: '',
  paciente_id: '',
  tutor_id: '',
  comprador_nombre: '',
  medio_pago: 'efectivo',
  referencia_pago: '',
};

/**
 * Venta de materiales y control de stock (10.3).
 *
 * Registro atómico con pago, comprobante y caja; listado filtrable; anulación
 * con reposición de stock reutilizando la vista previa de 8.4.
 */
@Component({
  selector: 'app-ventas-page',
  imports: [
    FormsModule,
    PageBreadcrumbComponent,
    ComponentCardComponent,
    AlertComponent,
    BadgeComponent,
    ButtonComponent,
    InputDirective,
    ModalComponent,
    PaginationComponent,
    SelectFieldComponent,
    TextareaDirective,
    InventarioDateInputComponent,
    ComprobanteViewerComponent,
    ...TABLE_IMPORTS,
  ],
  templateUrl: './ventas.page.html',
})
export class VentasPageComponent implements OnInit {
  private readonly service = inject(VentasService);
  private readonly materialesService = inject(MaterialesService);
  private readonly pacientesService = inject(PacientesService);
  private readonly auth = inject(AuthService);
  private readonly toast = inject(ToastService);
  private readonly destroyRef = inject(DestroyRef);

  readonly formatBs = formatBs;
  readonly formatFecha = formatFecha;
  readonly formatFechaHora = formatFechaHora;
  readonly medioPagoLabel = medioPagoLabel;
  readonly ventaEstadoColor = ventaEstadoColor;
  readonly estadoOptions = VENTA_ESTADO_OPTIONS;

  readonly abilities = signal<VentaAbilities>(EMPTY_VENTA_ABILITIES);
  readonly opciones = signal<VentaOpciones>(EMPTY_VENTA_OPCIONES);
  readonly resumen = signal<VentaResumen>(EMPTY_VENTA_RESUMEN);

  readonly rows = signal<Venta[]>([]);
  readonly page = signal(1);
  readonly lastPage = signal(1);
  readonly total = signal(0);
  readonly loading = signal(false);
  readonly error = signal<string | null>(null);
  readonly exporting = signal<VentaFormatoExport | null>(null);

  filters = { ...FILTROS_INICIALES };

  readonly registroOpen = signal(false);
  readonly saving = signal(false);
  readonly formError = signal<string | null>(null);
  readonly sale = signal<FormularioVenta>({ ...FORMULARIO_INICIAL });
  readonly pacienteBusqueda = signal('');
  readonly pacientesResultados = signal<Paciente[]>([]);
  readonly buscandoPacientes = signal(false);
  readonly pacienteSeleccionado = signal<Paciente | null>(null);
  readonly tutores = signal<VentaTutorOpcion[]>([]);
  readonly tutorError = signal<string | null>(null);

  readonly materialBusqueda = signal('');
  readonly materialesResultados = signal<Material[]>([]);
  readonly buscandoMateriales = signal(false);
  readonly materialError = signal<string | null>(null);
  readonly itemsVenta = signal<ItemVentaDraft[]>([]);
  readonly claveIdempotencia = signal(crypto.randomUUID());

  readonly detalleOpen = signal(false);
  readonly selected = signal<Venta | null>(null);
  readonly detalleLoading = signal(false);

  readonly anulacionOpen = signal(false);
  readonly anulacionLoading = signal(false);
  readonly anulacionSaving = signal(false);
  readonly anulacionPreview = signal<VentaAnulacionPreview | null>(null);
  readonly anulacionError = signal<string | null>(null);
  readonly anulacionMotivoId = signal('');
  readonly anulacionObservaciones = signal('');

  readonly viewerOpen = signal(false);
  readonly viewerPagoIds = signal<number[]>([]);

  readonly branchOptions = computed(() =>
    this.opciones().sucursales.map((branch) => ({
      value: String(branch.id),
      label: `${branch.codigo} · ${branch.nombre}`,
    })),
  );

  readonly pacienteFilterOptions = computed(() => [
    { value: '', label: 'Todos los pacientes' },
    ...this.opciones().pacientes.map((paciente) => ({
      value: String(paciente.id),
      label: `${paciente.codigo} · ${paciente.nombre}`,
    })),
  ]);

  readonly materialFilterOptions = computed(() => [
    { value: '', label: 'Todos los materiales' },
    ...this.opciones().materiales.map((material) => ({
      value: String(material.id),
      label: material.nombre,
    })),
  ]);

  readonly tutorOptions = computed(() =>
    this.tutores()
      .filter((tutor) => tutor.activo)
      .map((tutor) => ({
        value: String(tutor.tutor_id),
        label: `${tutor.nombre_completo}${tutor.es_principal ? ' · principal' : ''}`,
      })),
  );

  readonly motivoOptions = computed(() =>
    (this.anulacionPreview()?.motivos ?? this.opciones().motivos_anulacion).map((motivo) => ({
      value: String(motivo.id),
      label: motivo.nombre,
    })),
  );

  readonly medioOptions = computed(() =>
    this.opciones().medios_pago.map((medio) => ({
      value: medio.codigo,
      label: medio.nombre,
    })),
  );

  readonly motivoSeleccionado = computed(() => {
    const id = Number(this.anulacionMotivoId());
    const motivos = this.anulacionPreview()?.motivos ?? this.opciones().motivos_anulacion;

    return motivos.find((motivo) => motivo.id === id) ?? null;
  });

  readonly totalVenta = computed(() =>
    this.itemsVenta().reduce(
      (total, item) => total + Number(item.precio) * Number(item.cantidad || 0),
      0,
    ),
  );

  readonly puedeRegistrar = computed(
    () => this.abilities().create && this.opciones().sucursales.length > 0,
  );

  ngOnInit(): void {
    this.abilities.set(this.abilitiesFromAuth());
    this.cargarOpciones();
    this.cargar();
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
        error: () => undefined,
      });
  }

  cargar(): void {
    this.loading.set(true);
    this.error.set(null);

    this.service
      .listar({ ...this.params(), page: this.page(), per_page: 20 })
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => {
          this.loading.set(false);
          this.rows.set(response.data);
          this.resumen.set(response.resumen);
          this.abilities.set(response.can);
          this.lastPage.set(response.meta.last_page);
          this.total.set(response.meta.total);
        },
        error: (error: VentaApiError) => {
          this.loading.set(false);
          this.error.set(error.message);
        },
      });
  }

  aplicarFiltros(): void {
    this.page.set(1);
    this.cargar();
  }

  cambiarEstadoFiltro(value: string): void {
    this.filters.estado = value as VentaEstado | '';
    this.aplicarFiltros();
  }

  limpiarFiltros(): void {
    this.filters = { ...FILTROS_INICIALES };
    this.aplicarFiltros();
  }

  goToPage(page: number): void {
    this.page.set(page);
    this.cargar();
  }

  abrirRegistro(): void {
    const primeraSucursal = this.opciones().sucursales[0]?.id;

    this.sale.set({
      ...FORMULARIO_INICIAL,
      sucursal_id: primeraSucursal === undefined ? '' : String(primeraSucursal),
    });
    this.pacienteBusqueda.set('');
    this.pacientesResultados.set([]);
    this.pacienteSeleccionado.set(null);
    this.tutores.set([]);
    this.tutorError.set(null);
    this.materialBusqueda.set('');
    this.materialesResultados.set([]);
    this.itemsVenta.set([]);
    this.materialError.set(null);
    this.formError.set(null);
    this.claveIdempotencia.set(crypto.randomUUID());
    this.registroOpen.set(true);
  }

  cerrarRegistro(): void {
    if (!this.saving()) {
      this.registroOpen.set(false);
    }
  }

  actualizarSucursal(value: string): void {
    this.sale.update((sale) => ({ ...sale, sucursal_id: value }));
    this.itemsVenta.set([]);
    this.materialesResultados.set([]);
  }

  actualizarSale(campo: 'comprador_nombre' | 'referencia_pago' | 'tutor_id', value: string): void {
    this.sale.update((sale) => ({ ...sale, [campo]: value }));
  }

  actualizarMedio(value: string): void {
    this.sale.update((sale) => ({
      ...sale,
      medio_pago: value === 'qr' ? 'qr' : 'efectivo',
      referencia_pago: value === 'qr' ? sale.referencia_pago : '',
    }));
  }

  buscarPacientes(): void {
    const query = this.pacienteBusqueda().trim();

    if (query.length < 2) {
      this.tutorError.set('Ingresá al menos dos caracteres del paciente.');
      return;
    }

    this.buscandoPacientes.set(true);
    this.tutorError.set(null);

    this.pacientesService
      .listPacientes({ search: query, estado: 'activo', per_page: 8 })
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => {
          this.buscandoPacientes.set(false);
          this.pacientesResultados.set(response.data);
          if (response.data.length === 0) {
            this.tutorError.set('No se encontraron pacientes activos con ese criterio.');
          }
        },
        error: (error: { message?: string }) => {
          this.buscandoPacientes.set(false);
          this.pacientesResultados.set([]);
          this.tutorError.set(error.message ?? 'No se pudo buscar pacientes.');
        },
      });
  }

  seleccionarPaciente(paciente: Paciente): void {
    this.sale.update((sale) => ({ ...sale, paciente_id: String(paciente.id), tutor_id: '' }));
    this.pacienteSeleccionado.set(paciente);
    this.pacientesResultados.set([]);
    this.tutores.set([]);
    this.tutorError.set(null);

    this.service
      .tutoresPaciente(paciente.id)
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => {
          const activos = response.data.filter((tutor) => tutor.activo);
          this.tutores.set(activos);

          const principal = activos.find((tutor) => tutor.es_principal) ?? activos[0];
          if (principal !== undefined) {
            this.sale.update((sale) => ({ ...sale, tutor_id: String(principal.tutor_id) }));
          }

          if (activos.length === 0) {
            this.tutorError.set('El paciente no tiene tutores activos. Asociá uno antes de vender.');
          }
        },
        error: (error: VentaApiError) => {
          this.tutorError.set(error.message);
        },
      });
  }

  buscarMateriales(): void {
    const sucursalId = Number(this.sale().sucursal_id);

    if (!sucursalId) {
      this.materialError.set('Seleccioná primero la sucursal.');
      return;
    }

    this.buscandoMateriales.set(true);
    this.materialError.set(null);

    this.materialesService
      .listar({
        search: this.materialBusqueda().trim() || undefined,
        sucursal_id: sucursalId,
        estado: 'activo',
        stock: 'todos',
        page: 1,
        per_page: 20,
        sort: 'nombre',
        direction: 'asc',
      })
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => {
          this.buscandoMateriales.set(false);
          this.materialesResultados.set(response.data);
          if (response.data.length === 0) {
            this.materialError.set('No se encontraron materiales activos.');
          }
        },
        error: (error: VentaApiError) => {
          this.buscandoMateriales.set(false);
          this.materialesResultados.set([]);
          this.materialError.set(error.message);
        },
      });
  }

  agregarMaterial(material: Material): void {
    const stock = material.stock_actual ?? 0;

    if (stock <= 0) {
      this.materialError.set('El material no tiene stock disponible en esta sucursal.');
      return;
    }

    const items = this.itemsVenta();
    const existente = items.find((item) => item.material_id === material.id);

    if (existente !== undefined) {
      if (existente.cantidad >= existente.stock) {
        this.materialError.set('La cantidad alcanzó el stock disponible.');
        return;
      }

      this.itemsVenta.set(
        items.map((item) =>
          item.material_id === material.id ? { ...item, cantidad: item.cantidad + 1 } : item,
        ),
      );
      return;
    }

    if (items.length >= 5) {
      this.materialError.set('Una venta puede incluir como máximo 5 materiales distintos.');
      return;
    }

    this.itemsVenta.set([
      ...items,
      {
        material_id: material.id,
        nombre: material.nombre,
        precio: material.precio,
        stock,
        cantidad: 1,
      },
    ]);
    this.materialError.set(null);
  }

  cambiarCantidad(index: number, value: string | number): void {
    const cantidad = Number(value);

    this.itemsVenta.set(
      this.itemsVenta().map((item, i) =>
        i === index
          ? { ...item, cantidad: Number.isFinite(cantidad) ? cantidad : 0 }
          : item,
      ),
    );
  }

  subtotalItem(item: ItemVentaDraft): string {
    return (Number(item.precio) * Number(item.cantidad || 0)).toFixed(2);
  }

  quitarItem(index: number): void {
    this.itemsVenta.set(this.itemsVenta().filter((_item, i) => i !== index));
  }

  confirmarVenta(): void {
    if (this.saving()) {
      return;
    }

    const sale = this.sale();
    const items = this.itemsVenta();
    this.formError.set(null);

    if (sale.sucursal_id === '' || sale.paciente_id === '' || sale.tutor_id === '') {
      this.formError.set('Seleccioná la sucursal, el paciente y el tutor responsable.');
      return;
    }

    if (items.length === 0) {
      this.formError.set('Agregá al menos un material a la venta.');
      return;
    }

    for (const item of items) {
      if (!Number.isInteger(item.cantidad) || item.cantidad <= 0) {
        this.formError.set('Las cantidades deben ser números enteros mayores que cero.');
        return;
      }

      if (item.cantidad > item.stock) {
        this.formError.set(
          `La cantidad de "${item.nombre}" supera el stock disponible (${item.stock}).`,
        );
        return;
      }
    }

    if (sale.medio_pago === 'qr' && sale.referencia_pago.trim() === '') {
      this.formError.set('El pago por QR requiere la referencia del comprobante bancario.');
      return;
    }

    this.saving.set(true);

    this.service
      .crear({
        sucursal_id: Number(sale.sucursal_id),
        paciente_id: Number(sale.paciente_id),
        tutor_id: Number(sale.tutor_id),
        comprador_nombre: sale.comprador_nombre.trim() || null,
        medio_pago: sale.medio_pago,
        referencia_pago: sale.medio_pago === 'qr' ? sale.referencia_pago.trim() : null,
        clave_idempotencia: this.claveIdempotencia(),
        items: items.map((item) => ({ material_id: item.material_id, cantidad: item.cantidad })),
      })
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => {
          this.saving.set(false);
          this.registroOpen.set(false);
          this.toast.success('Venta registrada', 'El stock, el pago y el comprobante quedaron registrados.');
          this.cargar();
          this.abrirDetalle(response.data);
        },
        error: (error: VentaApiError) => {
          this.saving.set(false);

          if (error.code === 'VENTA_IDEMPOTENCIA_CONFLICTO') {
            this.claveIdempotencia.set(crypto.randomUUID());
          }

          this.formError.set(this.mensajeError(error));
        },
      });
  }

  abrirDetalle(venta: Venta): void {
    this.selected.set(venta);
    this.detalleOpen.set(true);
    this.detalleLoading.set(true);

    this.service
      .ver(venta.id)
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => {
          this.detalleLoading.set(false);
          this.selected.set(response.data);
        },
        error: () => this.detalleLoading.set(false),
      });
  }

  cerrarDetalle(): void {
    this.detalleOpen.set(false);
    this.selected.set(null);
  }

  verComprobante(): void {
    const pago = this.selected()?.pago;

    if (pago === null || pago === undefined) {
      this.toast.error('Comprobante no disponible', 'La venta no tiene un pago asociado.');
      return;
    }

    this.viewerPagoIds.set([pago.id]);
    this.viewerOpen.set(true);
  }

  abrirAnulacion(): void {
    const venta = this.selected();

    if (venta === null) {
      return;
    }

    this.detalleOpen.set(false);
    this.anulacionOpen.set(true);
    this.anulacionLoading.set(true);
    this.anulacionError.set(null);
    this.anulacionPreview.set(null);
    this.anulacionMotivoId.set('');
    this.anulacionObservaciones.set('');

    this.service
      .previewAnulacion(venta.id)
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => {
          this.anulacionLoading.set(false);
          this.anulacionPreview.set(response.data);

          if (!response.data.puede_anular) {
            this.anulacionError.set(
              response.data.ya_anulada
                ? 'La venta ya está anulada.'
                : response.data.sin_pago
                  ? 'La venta no tiene un pago vigente para anular.'
                  : 'No tenés permiso para anular esta venta.',
            );
            return;
          }

          const primero = response.data.motivos[0];
          if (primero !== undefined) {
            this.anulacionMotivoId.set(String(primero.id));
          }
        },
        error: (error: VentaApiError) => {
          this.anulacionLoading.set(false);
          this.anulacionError.set(error.message);
        },
      });
  }

  cerrarAnulacion(): void {
    if (this.anulacionSaving()) {
      return;
    }

    this.anulacionOpen.set(false);
    this.anulacionPreview.set(null);
    this.anulacionError.set(null);
  }

  confirmarAnulacion(): void {
    const preview = this.anulacionPreview();
    const venta = this.selected();

    if (preview === null || venta === null || this.anulacionSaving()) {
      return;
    }

    if (preview.efecto_hash === null) {
      this.anulacionError.set('No se pudo calcular el efecto de la anulación. Volvé a abrir la vista previa.');
      return;
    }

    if (this.anulacionMotivoId() === '') {
      this.anulacionError.set('Seleccioná el motivo de la anulación.');
      return;
    }

    if (this.motivoSeleccionado()?.requiere_observacion && this.anulacionObservaciones().trim() === '') {
      this.anulacionError.set('El motivo seleccionado exige que detalles la causa en observaciones.');
      return;
    }

    this.anulacionSaving.set(true);
    this.anulacionError.set(null);

    this.service
      .anular(venta.id, {
        motivo_id: Number(this.anulacionMotivoId()),
        observaciones: this.anulacionObservaciones().trim() || null,
        efecto_hash: preview.efecto_hash,
      })
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => {
          this.anulacionSaving.set(false);
          this.anulacionOpen.set(false);
          this.anulacionPreview.set(null);
          this.toast.success('Venta anulada', 'El stock fue repuesto y la caja quedó ajustada.');
          this.cargar();
          this.abrirDetalle(response.data.venta);
        },
        error: (error: VentaApiError) => {
          this.anulacionSaving.set(false);
          this.anulacionError.set(error.message);
        },
      });
  }

  exportar(formato: VentaFormatoExport): void {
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
          this.descargar(descarga.blob, descarga.filename);
        },
        error: (error: VentaApiError) => {
          this.exporting.set(null);
          this.toast.error('No se pudo exportar', error.message);
        },
      });
  }

  private params(): VentaListParams {
    return {
      search: this.filters.search.trim() || undefined,
      sucursal_id: this.filters.sucursal_id === '' ? undefined : Number(this.filters.sucursal_id),
      paciente_id: this.filters.paciente_id === '' ? undefined : Number(this.filters.paciente_id),
      material_id: this.filters.material_id === '' ? undefined : Number(this.filters.material_id),
      estado: this.filters.estado || undefined,
      periodo_desde: this.filters.periodo_desde || undefined,
      periodo_hasta: this.filters.periodo_hasta || undefined,
      sort: 'fecha_venta',
      direction: 'desc',
    };
  }

  private mensajeError(error: VentaApiError): string {
    const primero = Object.values(error.errors ?? {})[0]?.[0];

    return primero ?? error.message;
  }

  private descargar(blob: Blob, filename: string): void {
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');

    link.href = url;
    link.download = filename;
    link.click();

    URL.revokeObjectURL(url);
  }

  private abilitiesFromAuth(): VentaAbilities {
    return {
      view: this.auth.hasPermission('venta.ver'),
      create: this.auth.hasPermission('venta.crear'),
      annul: this.auth.hasPermission('venta.anular'),
      export: this.auth.hasPermission('venta.exportar'),
      pdf: true,
    };
  }
}
