import { Component, DestroyRef, OnInit, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { FormsModule } from '@angular/forms';
import { Router } from '@angular/router';
import { AuthService } from '../../../core/services/auth.service';
import { ToastService } from '../../../core/services/toast.service';
import { PageBreadcrumbComponent } from '../../../shared/components/common/page-breadcrumb/page-breadcrumb.component';
import { ComponentCardComponent } from '../../../shared/components/common/component-card/component-card.component';
import { AlertComponent } from '../../../shared/components/ui/alert/alert.component';
import { BadgeComponent, BadgeColor } from '../../../shared/components/ui/badge/badge.component';
import { ButtonComponent } from '../../../shared/components/ui/button/button.component';
import { InputDirective } from '../../../shared/components/ui/input/input.directive';
import { PaginationComponent } from '../../../shared/components/ui/pagination/pagination.component';
import { SelectFieldComponent } from '../../../shared/components/ui/select/select-field.component';
import { TABLE_IMPORTS } from '../../../shared/components/ui/table';
import { InscripcionDateInputComponent } from '../../inscripciones-atenciones/salas-grupales/inscripcion-date-input.component';
import {
  ESTADO_OPTIONS,
  RENOVACION_OPTIONS,
  TIPO_ENTIDAD_OPTIONS,
  VencimientoAbilities,
  VencimientoApiError,
  VencimientoOpciones,
  VencimientoPanelResponse,
  VencimientoParams,
  VencimientoResumen,
  VencimientoRow,
  diasTexto,
  formatBs,
  formatFecha,
} from './vencimientos.models';
import { VencimientosService } from './vencimientos.service';

const ABILITIES_INICIALES: VencimientoAbilities = {
  ver: false,
  exportar: false,
  pdf: false,
  view_types: {
    inscripcion_sala: false,
    paquete_sesiones: false,
  },
  renew_types: {
    inscripcion_sala: false,
    paquete_sesiones: false,
  },
};

const RESUMEN_INICIAL: VencimientoResumen = {
  total: 0,
  vencidas: 0,
  vencidas_renovadas: 0,
  vencidas_no_renovadas: 0,
  por_vencer: 0,
};

const OPCIONES_INICIALES: VencimientoOpciones = {
  tipos: [],
  areas: [],
  servicios: [],
  profesionales: [],
  ventana_dias: 7,
  hoy: '',
};

/**
 * Reporte de inscripciones vencidas y por vencer (09.3).
 *
 * No modifica entidades: muestra el panorama por sucursal, área, servicio y
 * profesional, y permite abrir la ficha de origen.
 */
@Component({
  selector: 'app-vencimientos-page',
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
    InscripcionDateInputComponent,
    ...TABLE_IMPORTS,
  ],
  templateUrl: './vencimientos.page.html',
})
export class VencimientosPageComponent implements OnInit {
  private readonly service = inject(VencimientosService);
  private readonly auth = inject(AuthService);
  private readonly toast = inject(ToastService);
  private readonly router = inject(Router);
  private readonly destroyRef = inject(DestroyRef);

  readonly formatBs = formatBs;
  readonly formatFecha = formatFecha;
  readonly diasTexto = diasTexto;
  readonly tipoOptions = TIPO_ENTIDAD_OPTIONS;
  readonly estadoOptions = ESTADO_OPTIONS;
  readonly renovacionOptions = RENOVACION_OPTIONS;

  readonly abilities = signal<VencimientoAbilities>(ABILITIES_INICIALES);
  readonly options = signal<VencimientoOpciones>(OPCIONES_INICIALES);
  readonly rows = signal<VencimientoRow[]>([]);
  readonly resumen = signal<VencimientoResumen>(RESUMEN_INICIAL);
  readonly page = signal(1);
  readonly lastPage = signal(1);
  readonly total = signal(0);
  readonly loading = signal(false);
  readonly error = signal<string | null>(null);
  readonly exporting = signal<'pdf' | 'excel' | null>(null);

  filters = {
    sucursal_id: '',
    tipo_entidad: '',
    estado: 'todos',
    renovacion: 'todas',
    area_id: '',
    servicio_id: '',
    profesional_id: '',
    periodo_desde: '',
    periodo_hasta: '',
    search: '',
    incluir_retiradas: false,
  };

  readonly branches = computed(() => {
    const options = (this.auth.user()?.branches ?? []).map((branch) => ({
      value: String(branch.id),
      label: `${branch.codigo} · ${branch.nombre}`,
    }));

    return [{ value: '', label: 'Todas mis sucursales' }, ...options];
  });

  readonly areaOptions = computed(() => [
    { value: '', label: 'Todas las áreas' },
    ...this.options().areas.map((area) => ({
      value: String(area.id),
      label: area.nombre,
    })),
  ]);

  readonly serviceOptions = computed(() => {
    const areaId = this.filters.area_id === '' ? null : Number(this.filters.area_id);

    return [
      { value: '', label: 'Todos los servicios' },
      ...this.options()
        .servicios.filter((servicio) => areaId === null || servicio.area_id === areaId)
        .map((servicio) => ({
          value: String(servicio.id),
          label: servicio.nombre,
        })),
    ];
  });

  readonly professionalOptions = computed(() => [
    { value: '', label: 'Todos los profesionales' },
    ...this.options().profesionales.map((profesional) => ({
      value: String(profesional.id),
      label: profesional.nombre_completo,
    })),
  ]);

  readonly disponibleTipoOptions = computed(() => {
    const permitidos = this.options().tipos.map((tipo) => tipo.value);

    return this.tipoOptions.filter(
      (opcion) => opcion.value === '' || (permitidos as string[]).includes(opcion.value),
    );
  });

  readonly rangoInvalido = computed(
    () =>
      this.filters.periodo_desde !== '' &&
      this.filters.periodo_hasta !== '' &&
      this.filters.periodo_hasta < this.filters.periodo_desde,
  );

  ngOnInit(): void {
    this.abilities.set(this.abilitiesFromAuth());
    const branches = this.auth.user()?.branches ?? [];

    if (branches.length === 0) {
      this.error.set('No tenés sucursales activas asignadas. Contactá a Administración.');
      return;
    }

    this.filters.sucursal_id = String(branches[0].id);
    this.cargarOpciones();
    this.cargarReporte();
  }

  onSucursalChange(value: string): void {
    this.filters.sucursal_id = value;
    this.filters.profesional_id = '';
    this.cargarOpciones();
  }

  onAreaChange(value: string): void {
    this.filters.area_id = value;

    if (
      this.filters.servicio_id !== '' &&
      !this.serviceOptions().some((servicio) => servicio.value === this.filters.servicio_id)
    ) {
      this.filters.servicio_id = '';
    }
  }

  cargarOpciones(): void {
    this.service
      .opciones({
        sucursal_id: this.filters.sucursal_id === '' ? undefined : Number(this.filters.sucursal_id),
      })
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => {
          this.options.set(response.data);
          this.abilities.set(response.can);

          if (
            this.filters.tipo_entidad !== '' &&
            !response.data.tipos.some((tipo) => tipo.value === this.filters.tipo_entidad)
          ) {
            this.filters.tipo_entidad = '';
          }

          if (
            this.filters.area_id !== '' &&
            !response.data.areas.some((area) => String(area.id) === this.filters.area_id)
          ) {
            this.filters.area_id = '';
            this.filters.servicio_id = '';
          }

          if (
            this.filters.servicio_id !== '' &&
            !response.data.servicios.some(
              (servicio) =>
                String(servicio.id) === this.filters.servicio_id &&
                (this.filters.area_id === '' || String(servicio.area_id) === this.filters.area_id),
            )
          ) {
            this.filters.servicio_id = '';
          }

          if (
            this.filters.profesional_id !== '' &&
            !response.data.profesionales.some(
              (profesional) => String(profesional.id) === this.filters.profesional_id,
            )
          ) {
            this.filters.profesional_id = '';
          }
        },
        error: (error: VencimientoApiError) => {
          this.toast.warning('No se pudieron cargar los filtros', error.message);
        },
      });
  }

  cargarReporte(): void {
    if (this.rangoInvalido()) {
      this.error.set('La fecha “hasta” no puede ser anterior a “desde”.');
      return;
    }

    this.loading.set(true);
    this.error.set(null);

    this.service
      .listar(this.params())
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response: VencimientoPanelResponse) => {
          this.loading.set(false);
          this.rows.set(response.data);
          this.resumen.set(response.resumen);
          this.page.set(response.meta.current_page);
          this.lastPage.set(response.meta.last_page);
          this.total.set(response.meta.total);
          this.abilities.set(response.can);
        },
        error: (error: VencimientoApiError) => {
          this.loading.set(false);
          this.rows.set([]);
          this.error.set(error.message);
        },
      });
  }

  aplicarFiltros(): void {
    this.page.set(1);
    this.cargarReporte();
  }

  limpiarFiltros(): void {
    const branches = this.auth.user()?.branches ?? [];

    this.filters = {
      sucursal_id: branches.length > 0 ? String(branches[0].id) : '',
      tipo_entidad: '',
      estado: 'todos',
      renovacion: 'todas',
      area_id: '',
      servicio_id: '',
      profesional_id: '',
      periodo_desde: '',
      periodo_hasta: '',
      search: '',
      incluir_retiradas: false,
    };

    this.cargarOpciones();
    this.page.set(1);
    this.cargarReporte();
  }

  cambiarPagina(page: number): void {
    this.page.set(page);
    this.cargarReporte();
  }

  exportar(formato: 'pdf' | 'excel'): void {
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
        error: (error: VencimientoApiError) => {
          this.exporting.set(null);
          this.toast.error('No se pudo exportar', error.message);
        },
      });
  }

  abrirFicha(row: VencimientoRow): void {
    if (!row.can.view) {
      return;
    }

    const path = row.tipo_entidad === 'paquete_sesiones'
      ? '/inscripciones-atenciones/paquetes-sesiones'
      : '/inscripciones-atenciones/salas-grupales';

    void this.router.navigate([path], {
      queryParams: { entidad: row.entidad_id },
    });
  }

  estadoColor(row: VencimientoRow): BadgeColor {
    if (row.retirada) {
      return 'gray';
    }

    if (row.estado === 'vencida') {
      return row.renovada ? 'success' : 'error';
    }

    return row.en_pausa ? 'info' : 'warning';
  }

  referencia(row: VencimientoRow): string {
    return row.sala?.nombre ?? row.profesional?.nombre_completo ?? '—';
  }

  private params(): VencimientoParams {
    return {
      sucursal_id: this.filters.sucursal_id === '' ? undefined : Number(this.filters.sucursal_id),
      tipo_entidad: this.filters.tipo_entidad
        ? (this.filters.tipo_entidad as VencimientoParams['tipo_entidad'])
        : undefined,
      estado: this.filters.estado as VencimientoParams['estado'],
      renovacion: this.filters.renovacion as VencimientoParams['renovacion'],
      area_id: this.filters.area_id === '' ? undefined : Number(this.filters.area_id),
      servicio_id: this.filters.servicio_id === '' ? undefined : Number(this.filters.servicio_id),
      profesional_id: this.filters.profesional_id === ''
        ? undefined
        : Number(this.filters.profesional_id),
      periodo_desde: this.filters.periodo_desde || undefined,
      periodo_hasta: this.filters.periodo_hasta || undefined,
      search: this.filters.search.trim() || undefined,
      incluir_retiradas: this.filters.incluir_retiradas,
      page: this.page(),
      per_page: 25,
    };
  }

  private abilitiesFromAuth(): VencimientoAbilities {
    return {
      ver: this.auth.hasPermission('reporte.vencimientos_ver'),
      exportar: this.auth.hasPermission('reporte.vencimientos_exportar'),
      pdf: true,
      view_types: {
        inscripcion_sala: this.auth.hasPermission('inscripcion.ver'),
        paquete_sesiones: this.auth.hasPermission('paquete.ver'),
      },
      renew_types: {
        inscripcion_sala: this.auth.hasPermission('inscripcion.renovar'),
        paquete_sesiones: this.auth.hasPermission('paquete.renovar'),
      },
    };
  }

  private descargar(blob: Blob, filename: string): void {
    const url = URL.createObjectURL(blob);
    const enlace = document.createElement('a');
    enlace.href = url;
    enlace.download = filename;
    enlace.click();
    URL.revokeObjectURL(url);
  }
}
