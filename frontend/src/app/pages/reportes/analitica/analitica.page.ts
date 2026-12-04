import { Component, DestroyRef, OnInit, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { FormsModule } from '@angular/forms';
import { AuthService } from '../../../core/services/auth.service';
import { ToastService } from '../../../core/services/toast.service';
import { PageBreadcrumbComponent } from '../../../shared/components/common/page-breadcrumb/page-breadcrumb.component';
import { ComponentCardComponent } from '../../../shared/components/common/component-card/component-card.component';
import { AlertComponent } from '../../../shared/components/ui/alert/alert.component';
import { ButtonComponent } from '../../../shared/components/ui/button/button.component';
import { ModalComponent } from '../../../shared/components/ui/modal/modal.component';
import { SelectFieldComponent } from '../../../shared/components/ui/select/select-field.component';
import { TABLE_IMPORTS } from '../../../shared/components/ui/table';
import { InscripcionDateInputComponent } from '../../inscripciones-atenciones/salas-grupales/inscripcion-date-input.component';
import { AnaliticaBarChartComponent } from './components/analitica-bar-chart.component';
import {
  AGRUPACION_OPTIONS,
  AgrupacionAnalitica,
  AnaliticaAbilities,
  AnaliticaApiError,
  AnaliticaFila,
  AnaliticaMetricas,
  AnaliticaOpciones,
  AnaliticaParams,
  AnaliticaResponse,
  METRICA_OPTIONS,
  MetricaGrafico,
  finMes,
  formatBs,
  formatEntero,
  formatFecha,
  formatPorcentaje,
  hoyLocal,
  inicioMes,
  mesAnterior,
} from './analitica.models';
import { AnaliticaService } from './analitica.service';

const HOY = hoyLocal();
const MES_ANTERIOR = mesAnterior(HOY);

const ABILITIES_INICIALES: AnaliticaAbilities = {
  ver: false,
  exportar: false,
  pdf: false,
};

const METRICAS_INICIALES: AnaliticaMetricas = {
  ingresos_brutos: '0.00',
  anulaciones: '0.00',
  ingresos_netos: '0.00',
  inscripciones: 0,
  sesiones_programadas: 0,
  sesiones_atendidas: 0,
  sesiones_faltadas: 0,
  sesiones_canceladas: 0,
  sesiones_pendientes: 0,
  sesiones_reprogramadas: 0,
  porcentaje_asistencia: 0,
};

const OPCIONES_INICIALES: AnaliticaOpciones = {
  sucursales: [],
  servicios: [],
  profesionales: [],
  agrupaciones: AGRUPACION_OPTIONS,
  metricas: METRICA_OPTIONS,
  max_rango_dias: 366,
  hoy: HOY,
};

/**
 * Reporte analítico por servicio, profesional y sucursal (09.4).
 *
 * Incluye ingresos, inscripciones y actividad de turnos, comparación de
 * períodos y desglose por la dimensión complementaria.
 */
@Component({
  selector: 'app-analitica-page',
  imports: [
    FormsModule,
    PageBreadcrumbComponent,
    ComponentCardComponent,
    AlertComponent,
    ButtonComponent,
    ModalComponent,
    SelectFieldComponent,
    InscripcionDateInputComponent,
    AnaliticaBarChartComponent,
    ...TABLE_IMPORTS,
  ],
  templateUrl: './analitica.page.html',
})
export class AnaliticaPageComponent implements OnInit {
  private readonly service = inject(AnaliticaService);
  private readonly auth = inject(AuthService);
  private readonly toast = inject(ToastService);
  private readonly destroyRef = inject(DestroyRef);

  readonly formatBs = formatBs;
  readonly formatFecha = formatFecha;
  readonly formatPorcentaje = formatPorcentaje;
  readonly formatEntero = formatEntero;
  readonly agrupacionOptions = AGRUPACION_OPTIONS;
  readonly metricaOptions = METRICA_OPTIONS;

  readonly tab = signal<AgrupacionAnalitica>('servicio');
  readonly abilities = signal<AnaliticaAbilities>(ABILITIES_INICIALES);
  readonly options = signal<AnaliticaOpciones>(OPCIONES_INICIALES);
  readonly rows = signal<AnaliticaFila[]>([]);
  readonly resumen = signal<AnaliticaMetricas>(METRICAS_INICIALES);
  readonly resumenAnterior = signal<AnaliticaMetricas | null>(null);
  readonly comparacionResumen = signal<AnaliticaResponse['comparacion_resumen'] | null>(null);
  readonly loading = signal(false);
  readonly error = signal<string | null>(null);
  readonly exporting = signal<'pdf' | 'excel' | null>(null);

  readonly chartMetric = signal<MetricaGrafico>('ingresos_netos');

  readonly detalleOpen = signal(false);
  readonly detalleLoading = signal(false);
  readonly detalleError = signal<string | null>(null);
  readonly detalleRows = signal<AnaliticaFila[]>([]);
  readonly detalleTitle = signal('');
  readonly detalleAgrupacion = signal<AgrupacionAnalitica>('sucursal');

  filters = {
    sucursal_id: '',
    servicio_id: '',
    profesional_id: '',
    periodo_desde: inicioMes(HOY),
    periodo_hasta: HOY,
    comparar: false,
    comparar_desde: inicioMes(MES_ANTERIOR),
    comparar_hasta: finMes(MES_ANTERIOR),
  };

  readonly branches = computed(() => {
    const options = (this.auth.user()?.branches ?? []).map((branch) => ({
      value: String(branch.id),
      label: `${branch.codigo} · ${branch.nombre}`,
    }));

    return [{ value: '', label: 'Todas mis sucursales' }, ...options];
  });

  readonly serviceOptions = computed(() => [
    { value: '', label: 'Todos los servicios' },
    ...this.options().servicios.map((servicio) => ({
      value: String(servicio.id),
      label: servicio.nombre,
    })),
  ]);

  readonly professionalOptions = computed(() => [
    { value: '', label: 'Todos los profesionales' },
    ...this.options().profesionales.map((profesional) => ({
      value: String(profesional.id),
      label: profesional.nombre_completo,
    })),
  ]);

  readonly esProfesional = computed(() => this.tab() === 'profesional');
  readonly tituloDimension = computed(() => {
    return this.tab() === 'servicio'
      ? 'Servicio'
      : this.tab() === 'profesional'
        ? 'Profesional'
        : 'Sucursal';
  });
  readonly metricaLabel = computed(() =>
    this.chartMetric() === 'ingresos_netos' ? 'Ingresos netos' : 'Sesiones atendidas',
  );
  readonly chartCurrency = computed(() => this.chartMetric() === 'ingresos_netos');
  readonly chartLabels = computed(() =>
    this.rows().slice(0, 12).map((row) => row.etiqueta),
  );
  readonly chartValues = computed(() =>
    this.rows().slice(0, 12).map((row) =>
      this.chartMetric() === 'ingresos_netos'
        ? Number(row.ingresos_netos)
        : row.sesiones_atendidas,
    ),
  );

  readonly rangoInvalido = computed(() => {
    if (this.filters.periodo_hasta < this.filters.periodo_desde) {
      return true;
    }

    return (
      this.filters.comparar &&
      this.filters.comparar_hasta < this.filters.comparar_desde
    );
  });

  ngOnInit(): void {
    this.abilities.set(this.abilitiesFromAuth());
    const branches = this.auth.user()?.branches ?? [];

    if (branches.length === 0) {
      this.error.set('No tenés sucursales activas asignadas. Contactá a Administración.');
      return;
    }

    this.cargarOpciones();
    this.cargarReporte();
  }

  setTab(tab: AgrupacionAnalitica): void {
    if (this.tab() === tab) {
      return;
    }

    this.tab.set(tab);
    this.cargarReporte();
  }

  onMetricaChange(value: string): void {
    this.chartMetric.set(value as MetricaGrafico);
  }

  onSucursalChange(value: string): void {
    this.filters.sucursal_id = value;
    this.filters.profesional_id = '';
    this.cargarOpciones();
    this.cargarReporte();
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
            this.filters.profesional_id !== '' &&
            !response.data.profesionales.some(
              (profesional) => String(profesional.id) === this.filters.profesional_id,
            )
          ) {
            this.filters.profesional_id = '';
          }
        },
        error: (error: AnaliticaApiError) => {
          this.toast.warning('No se pudieron cargar los filtros', error.message);
        },
      });
  }

  cargarReporte(): void {
    if (this.rangoInvalido()) {
      this.error.set('El período ingresado no es válido.');
      return;
    }

    this.loading.set(true);
    this.error.set(null);

    this.service
      .listar(this.params())
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => {
          this.loading.set(false);
          this.rows.set(response.filas);
          this.resumen.set(response.resumen);
          this.resumenAnterior.set(response.resumen_anterior ?? null);
          this.comparacionResumen.set(response.comparacion_resumen ?? null);
          this.abilities.set(response.can);
        },
        error: (error: AnaliticaApiError) => {
          this.loading.set(false);
          this.rows.set([]);
          this.resumen.set(METRICAS_INICIALES);
          this.resumenAnterior.set(null);
          this.comparacionResumen.set(null);
          this.error.set(error.message);
        },
      });
  }

  aplicarFiltros(): void {
    this.cargarReporte();
  }

  limpiarFiltros(): void {
    this.filters = {
      sucursal_id: '',
      servicio_id: '',
      profesional_id: '',
      periodo_desde: inicioMes(HOY),
      periodo_hasta: HOY,
      comparar: false,
      comparar_desde: inicioMes(MES_ANTERIOR),
      comparar_hasta: finMes(MES_ANTERIOR),
    };

    this.cargarOpciones();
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
        error: (error: AnaliticaApiError) => {
          this.exporting.set(null);
          this.toast.error('No se pudo exportar', error.message);
        },
      });
  }

  abrirDesglose(row: AnaliticaFila): void {
    const agrupacion: AgrupacionAnalitica = this.tab() === 'sucursal' ? 'servicio' : 'sucursal';
    const params: AnaliticaParams = {
      ...this.params(false),
      agrupacion,
      comparar: false,
    };

    if (this.tab() === 'servicio') {
      params.servicio_id = row.clave;
    } else if (this.tab() === 'profesional') {
      params.profesional_id = row.clave;
    } else {
      params.sucursal_id = row.clave;
    }

    delete params.comparar_desde;
    delete params.comparar_hasta;

    this.detalleTitle.set(
      `${agrupacion === 'sucursal' ? 'Desglose por sucursal' : 'Desglose por servicio'} · ${row.etiqueta}`,
    );
    this.detalleAgrupacion.set(agrupacion);
    this.detalleOpen.set(true);
    this.detalleLoading.set(true);
    this.detalleError.set(null);
    this.detalleRows.set([]);

    this.service
      .listar(params)
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => {
          this.detalleLoading.set(false);
          this.detalleRows.set(response.filas);
        },
        error: (error: AnaliticaApiError) => {
          this.detalleLoading.set(false);
          this.detalleError.set(error.message);
        },
      });
  }

  cerrarDesglose(): void {
    this.detalleOpen.set(false);
    this.detalleRows.set([]);
    this.detalleError.set(null);
  }

  valorVariacion(row: AnaliticaFila, metrica = 'ingresos_netos'): string {
    const variacion = row.comparacion?.variacion?.[metrica];

    if (variacion === undefined) {
      return '—';
    }

    return metrica === 'ingresos_netos'
      ? formatBs(variacion.absoluta)
      : formatEntero(Number(variacion.absoluta));
  }

  porcentajeVariacion(row: AnaliticaFila, metrica = 'ingresos_netos'): string {
    const porcentaje = row.comparacion?.variacion?.[metrica]?.porcentaje;

    return porcentaje === null || porcentaje === undefined ? '—' : formatPorcentaje(porcentaje);
  }

  claseVariacion(row: AnaliticaFila, metrica = 'ingresos_netos'): string {
    const valor = Number(row.comparacion?.variacion?.[metrica]?.absoluta ?? 0);

    return valor > 0 ? 'text-emerald-600' : valor < 0 ? 'text-red-600' : 'text-gray-500';
  }

  valorVariacionResumen(metrica = 'ingresos_netos'): string {
    const variacion = this.comparacionResumen()?.variacion?.[metrica];

    if (variacion === undefined) {
      return '—';
    }

    return metrica === 'ingresos_netos'
      ? formatBs(variacion.absoluta)
      : formatEntero(Number(variacion.absoluta));
  }

  claseVariacionResumen(metrica = 'ingresos_netos'): string {
    const valor = Number(this.comparacionResumen()?.variacion?.[metrica]?.absoluta ?? 0);

    return valor > 0 ? 'text-emerald-600' : valor < 0 ? 'text-red-600' : 'text-gray-500';
  }

  private params(comparar = this.filters.comparar): AnaliticaParams {
    const params: AnaliticaParams = {
      agrupacion: this.tab(),
      sucursal_id: this.filters.sucursal_id === '' ? undefined : Number(this.filters.sucursal_id),
      servicio_id: this.filters.servicio_id === '' ? undefined : Number(this.filters.servicio_id),
      profesional_id: this.filters.profesional_id === ''
        ? undefined
        : Number(this.filters.profesional_id),
      periodo_desde: this.filters.periodo_desde,
      periodo_hasta: this.filters.periodo_hasta,
    };

    if (comparar) {
      params.comparar = true;
      params.comparar_desde = this.filters.comparar_desde;
      params.comparar_hasta = this.filters.comparar_hasta;
    }

    return params;
  }

  private abilitiesFromAuth(): AnaliticaAbilities {
    return {
      ver: this.auth.hasPermission('reporte.analitica_ver'),
      exportar: this.auth.hasPermission('reporte.analitica_exportar'),
      pdf: true,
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
