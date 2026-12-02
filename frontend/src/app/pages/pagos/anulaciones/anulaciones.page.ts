import { Component, DestroyRef, OnInit, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { FormsModule } from '@angular/forms';
import { PageBreadcrumbComponent } from '../../../shared/components/common/page-breadcrumb/page-breadcrumb.component';
import { ComponentCardComponent } from '../../../shared/components/common/component-card/component-card.component';
import { AlertComponent } from '../../../shared/components/ui/alert/alert.component';
import { BadgeComponent } from '../../../shared/components/ui/badge/badge.component';
import { ButtonComponent } from '../../../shared/components/ui/button/button.component';
import { InputDirective } from '../../../shared/components/ui/input/input.directive';
import { PaginationComponent } from '../../../shared/components/ui/pagination/pagination.component';
import { SelectFieldComponent } from '../../../shared/components/ui/select/select-field.component';
import { TABLE_IMPORTS } from '../../../shared/components/ui/table';
import { ToastService } from '../../../core/services/toast.service';
import { formatBs, formatFecha } from '../pagos.models';
import { ComprobanteViewerComponent } from '../comprobantes/comprobante-viewer.component';
import {
  AnulacionAbilities,
  AnulacionApiError,
  AnulacionListParams,
  AnulacionOpciones,
  AnulacionResumen,
  AnulacionRow,
  formatFechaHora,
  hoyLocal,
  primerDiaMes,
} from './anulaciones.models';
import { AnulacionesService } from './anulaciones.service';
import { AnulacionDateInputComponent } from './anulaciones-date-input.component';
import { AnulacionDetalleModalComponent } from './anulacion-detalle-modal.component';

/**
 * Listado y reporte de anulaciones (08.04/RF-012, RF-013, CU-03).
 *
 * Filtros por sucursal, período, paciente y motivo; resumen, paginación y
 * exportación CSV. Sin PDF: el backend expone `can.pdf=false`.
 */
@Component({
  selector: 'app-anulaciones-page',
  imports: [
    FormsModule,
    PageBreadcrumbComponent,
    ComponentCardComponent,
    AlertComponent,
    BadgeComponent,
    ButtonComponent,
    InputDirective,
    PaginationComponent,
    SelectFieldComponent,
    AnulacionDateInputComponent,
    AnulacionDetalleModalComponent,
    ComprobanteViewerComponent,
    ...TABLE_IMPORTS,
  ],
  templateUrl: './anulaciones.page.html',
})
export class AnulacionesPageComponent implements OnInit {
  private readonly service = inject(AnulacionesService);
  private readonly toast = inject(ToastService);
  private readonly destroyRef = inject(DestroyRef);

  readonly formatBs = formatBs;
  readonly formatFecha = formatFecha;
  readonly formatFechaHora = formatFechaHora;

  readonly rows = signal<AnulacionRow[]>([]);
  readonly loading = signal(false);
  readonly listError = signal<string | null>(null);
  readonly page = signal(1);
  readonly lastPage = signal(1);
  readonly total = signal(0);
  readonly exporting = signal(false);
  readonly resumen = signal<AnulacionResumen>({
    cantidad: 0,
    monto_total: '0.00',
    ajustes_cantidad: 0,
    ajustes_total: '0.00',
    por_motivo: [],
  });
  readonly opciones = signal<AnulacionOpciones>({ sucursales: [], motivos: [] });
  readonly abilities = signal<AnulacionAbilities>({
    annul: false,
    view: false,
    export: false,
    view_receipt: false,
    pdf: false,
  });
  readonly selected = signal<AnulacionRow | null>(null);
  readonly detailOpen = signal(false);
  readonly viewerOpen = signal(false);
  readonly viewerComprobanteId = signal<number | null>(null);

  readonly sucursalOptions = computed(() => [
    { value: '', label: 'Todas las sucursales' },
    ...this.opciones().sucursales.map((sucursal) => ({
      value: String(sucursal.id),
      label: `${sucursal.codigo} · ${sucursal.nombre}`,
    })),
  ]);

  readonly motivoOptions = computed(() => [
    { value: '', label: 'Todos los motivos' },
    ...this.opciones().motivos.map((motivo) => ({
      value: String(motivo.id),
      label: motivo.nombre,
    })),
  ]);

  filters: AnulacionListParams & { sucursal_id: string; motivo_id: string; paciente: string } = {
    sucursal_id: '',
    periodo_desde: primerDiaMes(),
    periodo_hasta: hoyLocal(),
    paciente: '',
    motivo_id: '',
  };

  ngOnInit(): void {
    this.service
      .opciones()
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => {
          this.opciones.set(response.data);
          this.abilities.set(response.can);
        },
        error: () => this.toast.error('No se pudieron cargar las opciones', 'Intentá nuevamente.'),
      });

    this.load();
  }

  applyFilters(): void {
    this.page.set(1);
    this.load();
  }

  clearFilters(): void {
    this.filters = {
      sucursal_id: '',
      periodo_desde: primerDiaMes(),
      periodo_hasta: hoyLocal(),
      paciente: '',
      motivo_id: '',
    };
    this.applyFilters();
  }

  goToPage(page: number): void {
    this.page.set(page);
    this.load();
  }

  open(row: AnulacionRow): void {
    this.selected.set(row);
    this.detailOpen.set(true);
  }

  closeDetail(): void {
    this.detailOpen.set(false);
    this.selected.set(null);
  }

  verComprobante(id: number): void {
    this.viewerComprobanteId.set(id);
    this.viewerOpen.set(true);
    this.detailOpen.set(false);
  }

  closeViewer(): void {
    this.viewerOpen.set(false);
    this.viewerComprobanteId.set(null);
  }

  exportar(): void {
    this.exporting.set(true);

    this.service
      .exportarCsv({ ...this.filters })
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (blob) => {
          this.exporting.set(false);
          const url = URL.createObjectURL(blob);
          const enlace = document.createElement('a');
          enlace.href = url;
          enlace.download = `anulaciones_${hoyLocal()}.csv`;
          enlace.click();
          URL.revokeObjectURL(url);
        },
        error: (error: AnulacionApiError) => {
          this.exporting.set(false);
          this.toast.error('No se pudo exportar', error.message);
        },
      });
  }

  private load(): void {
    this.loading.set(true);
    this.listError.set(null);

    this.service
      .list({ ...this.filters, page: this.page(), per_page: 20, sort: 'anulado_en', direction: 'desc' })
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => {
          this.loading.set(false);
          this.rows.set(response.data);
          this.abilities.set(response.can);
          this.resumen.set(response.resumen);
          this.lastPage.set(response.meta.last_page);
          this.total.set(response.meta.total);
        },
        error: (error: AnulacionApiError) => {
          this.loading.set(false);
          this.listError.set(error.message);
        },
      });
  }
}
