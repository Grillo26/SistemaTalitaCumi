import { Component, DestroyRef, OnInit, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { FormsModule } from '@angular/forms';
import { RouterModule } from '@angular/router';
import { PageBreadcrumbComponent } from '../../../../shared/components/common/page-breadcrumb/page-breadcrumb.component';
import { ComponentCardComponent } from '../../../../shared/components/common/component-card/component-card.component';
import { AlertComponent } from '../../../../shared/components/ui/alert/alert.component';
import { BadgeComponent } from '../../../../shared/components/ui/badge/badge.component';
import { ButtonComponent } from '../../../../shared/components/ui/button/button.component';
import { ModalComponent } from '../../../../shared/components/ui/modal/modal.component';
import { PaginationComponent } from '../../../../shared/components/ui/pagination/pagination.component';
import { SelectFieldComponent } from '../../../../shared/components/ui/select/select-field.component';
import { TABLE_IMPORTS } from '../../../../shared/components/ui/table';
import { InscripcionDateInputComponent } from '../../../inscripciones-atenciones/salas-grupales/inscripcion-date-input.component';
import { AuthService } from '../../../../core/services/auth.service';
import { ToastService } from '../../../../core/services/toast.service';
import { CajaActaViewerComponent } from '../caja-acta-viewer.component';
import {
  CajaAbilities,
  CajaApiError,
  CajaCierre,
  CajaCierreListParams,
  ESTADO_CIERRE_OPTIONS,
  formatBsCaja,
  formatFecha,
} from '../caja.models';
import { CajaService } from '../caja.service';

/**
 * Consulta de cierres y actas (08.03/RF-012, RF-013, FP-04, CA-009).
 */
@Component({
  selector: 'app-caja-cierres-page',
  imports: [
    FormsModule,
    RouterModule,
    PageBreadcrumbComponent,
    ComponentCardComponent,
    AlertComponent,
    BadgeComponent,
    ButtonComponent,
    ModalComponent,
    PaginationComponent,
    SelectFieldComponent,
    InscripcionDateInputComponent,
    CajaActaViewerComponent,
    ...TABLE_IMPORTS,
  ],
  templateUrl: './cierres.page.html',
})
export class CajaCierresPageComponent implements OnInit {
  private readonly service = inject(CajaService);
  private readonly auth = inject(AuthService);
  private readonly toast = inject(ToastService);
  private readonly destroyRef = inject(DestroyRef);

  readonly formatBs = formatBsCaja;
  readonly formatFecha = formatFecha;
  readonly estadoOptions = ESTADO_CIERRE_OPTIONS;

  readonly branches = computed(() => [
    { value: '', label: 'Todas mis sucursales' },
    ...(this.auth.user()?.branches ?? []).map((branch) => ({
      value: String(branch.id),
      label: `${branch.codigo} · ${branch.nombre}`,
    })),
  ]);

  readonly rows = signal<CajaCierre[]>([]);
  readonly abilities = signal<CajaAbilities>({
    view: false,
    open: false,
    close: false,
    reopen: false,
    gasto_registrar: false,
    gasto_anular: false,
    acta_reimprimir: false,
    export: false,
    pdf: false,
    delete: false,
  });
  readonly loading = signal(false);
  readonly error = signal<string | null>(null);
  readonly page = signal(1);
  readonly lastPage = signal(1);
  readonly total = signal(0);

  readonly detail = signal<CajaCierre | null>(null);
  readonly detailOpen = signal(false);
  readonly detailLoading = signal(false);
  readonly detailError = signal<string | null>(null);
  readonly actaOpen = signal(false);
  readonly actaCierre = signal<CajaCierre | null>(null);
  readonly exporting = signal(false);

  sucursalFiltro(): string {
    return this.filters.sucursal_id === undefined ? '' : String(this.filters.sucursal_id);
  }

  filters: CajaCierreListParams = {
    sucursal_id: '',
    periodo_desde: '',
    periodo_hasta: '',
    estado: '',
  };

  ngOnInit(): void {
    this.load();
  }

  applyFilters(): void {
    this.page.set(1);
    this.load();
  }

  clearFilters(): void {
    this.filters = { sucursal_id: '', periodo_desde: '', periodo_hasta: '', estado: '' };
    this.applyFilters();
  }

  goToPage(page: number): void {
    this.page.set(page);
    this.load();
  }

  load(): void {
    this.loading.set(true);
    this.error.set(null);

    this.service
      .cierres({ ...this.filters, page: this.page(), per_page: 20 })
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => {
          this.loading.set(false);
          this.rows.set(response.data);
          this.abilities.set(response.can);
          this.lastPage.set(response.meta.last_page);
          this.total.set(response.meta.total);
        },
        error: (error: CajaApiError) => {
          this.loading.set(false);
          this.error.set(error.message);
        },
      });
  }

  openDetail(row: CajaCierre): void {
    this.detail.set(row);
    this.detailError.set(null);
    this.detailOpen.set(true);
    this.detailLoading.set(true);

    this.service
      .cierre(row.id)
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => {
          this.detailLoading.set(false);
          this.detail.set(response.data);
        },
        error: (error: CajaApiError) => {
          this.detailLoading.set(false);
          this.detailError.set(error.message);
        },
      });
  }

  verActa(cierre: CajaCierre | null | undefined): void {
    if (!cierre) {
      return;
    }

    this.actaCierre.set(cierre);
    this.actaOpen.set(true);
  }

  exportar(cierre: CajaCierre): void {
    this.exporting.set(true);

    this.service
      .exportarCsv(cierre.id)
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (descarga) => {
          this.exporting.set(false);
          const url = URL.createObjectURL(descarga.blob);
          const enlace = document.createElement('a');
          enlace.href = url;
          enlace.download = descarga.filename;
          enlace.click();
          URL.revokeObjectURL(url);
        },
        error: (error: CajaApiError) => {
          this.exporting.set(false);
          this.toast.error('No se pudo exportar', error.message);
        },
      });
  }
}
