import { Component, DestroyRef, OnInit, inject, signal } from '@angular/core';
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
import { AuthService } from '../../../core/services/auth.service';
import { Branch } from '../../organizacion/sucursales/sucursales.models';
import { SucursalesService } from '../../organizacion/sucursales/sucursales.service';
import { Paciente } from '../../pacientes/pacientes.models';
import { InscripcionPacienteSearchComponent } from '../../inscripciones-atenciones/salas-grupales/inscripcion-paciente-search.component';
import { InscripcionDateInputComponent } from '../../inscripciones-atenciones/salas-grupales/inscripcion-date-input.component';
import { formatFecha } from '../pagos.models';
import { ComprobanteViewerComponent } from './comprobante-viewer.component';
import {
  ComprobanteApiError,
  ComprobanteListParams,
  ComprobanteRow,
  ESTADO_COMPROBANTE_OPTIONS,
  TIPO_COMPROBANTE_OPTIONS,
} from './comprobantes.models';
import { ComprobantesService } from './comprobantes.service';

/**
 * Listado y búsqueda de comprobantes (08.02/RF-008, RF-009, RF-012).
 *
 * Recepción solo ve el buscador; el listado por período requiere
 * `comprobante.listar` (Administración/Superadmin).
 */
@Component({
  selector: 'app-comprobantes-page',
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
    InscripcionPacienteSearchComponent,
    InscripcionDateInputComponent,
    ComprobanteViewerComponent,
    ...TABLE_IMPORTS,
  ],
  templateUrl: './comprobantes.page.html',
})
export class ComprobantesPageComponent implements OnInit {
  private readonly service = inject(ComprobantesService);
  private readonly sucursales = inject(SucursalesService);
  private readonly auth = inject(AuthService);
  private readonly destroyRef = inject(DestroyRef);

  readonly canList = this.auth.hasPermission('comprobante.listar');
  readonly tipoOptions = TIPO_COMPROBANTE_OPTIONS;
  readonly estadoOptions = ESTADO_COMPROBANTE_OPTIONS;
  readonly formatFecha = formatFecha;

  readonly rows = signal<ComprobanteRow[]>([]);
  readonly branches = signal<{ value: string; label: string }[]>([]);
  readonly loading = signal(false);
  readonly listError = signal<string | null>(null);
  readonly page = signal(1);
  readonly lastPage = signal(1);
  readonly total = signal(0);

  readonly numero = signal('');
  readonly buscando = signal(false);
  readonly searchError = signal<string | null>(null);
  readonly searchRows = signal<ComprobanteRow[]>([]);
  readonly buscado = signal(false);

  readonly viewerOpen = signal(false);
  readonly viewerId = signal<number | null>(null);

  paciente: Paciente | null = null;

  filters: ComprobanteListParams & { tipo: string; estado: string } = {
    sucursal_id: '',
    periodo_desde: '',
    periodo_hasta: '',
    paciente_id: '',
    tipo: '',
    estado: '',
  };

  ngOnInit(): void {
    if (this.canList) {
      this.cargarSucursales();
      this.load();
    }
  }

  buscar(): void {
    const numero = this.numero().trim();

    if (numero === '') {
      this.searchError.set('Ingresá un número de comprobante.');
      return;
    }

    this.buscando.set(true);
    this.searchError.set(null);
    this.buscado.set(false);

    this.service
      .buscar(numero)
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => {
          this.buscando.set(false);
          this.searchRows.set(response.data);
          this.buscado.set(true);
        },
        error: (error: ComprobanteApiError) => {
          this.buscando.set(false);
          this.searchRows.set([]);
          this.searchError.set(error.message);
          this.buscado.set(true);
        },
      });
  }

  applyFilters(): void {
    this.page.set(1);
    this.load();
  }

  clearFilters(): void {
    this.filters = {
      sucursal_id: '',
      periodo_desde: '',
      periodo_hasta: '',
      paciente_id: '',
      tipo: '',
      estado: '',
    };
    this.paciente = null;
    this.applyFilters();
  }

  onPaciente(paciente: Paciente | null): void {
    this.paciente = paciente;
    this.filters.paciente_id = paciente ? String(paciente.id) : '';
  }

  goToPage(page: number): void {
    this.page.set(page);
    this.load();
  }

  openViewer(id: number): void {
    this.viewerId.set(id);
    this.viewerOpen.set(true);
  }

  closeViewer(): void {
    this.viewerOpen.set(false);
    this.viewerId.set(null);
  }

  private load(): void {
    if (!this.canList) {
      return;
    }

    this.loading.set(true);
    this.listError.set(null);

    this.service
      .list({ ...this.filters, page: this.page(), per_page: 20 })
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => {
          this.loading.set(false);
          this.rows.set(response.data);
          this.lastPage.set(response.meta.last_page);
          this.total.set(response.meta.total);
        },
        error: (error: ComprobanteApiError) => {
          this.loading.set(false);
          this.listError.set(error.message);
        },
      });
  }

  private cargarSucursales(): void {
    this.sucursales
      .list({ per_page: 50, estado: 'activa' })
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) =>
          this.branches.set(
            response.data.map((branch: Branch) => ({ value: String(branch.id), label: branch.nombre })),
          ),
        error: () => this.branches.set([]),
      });
  }
}
