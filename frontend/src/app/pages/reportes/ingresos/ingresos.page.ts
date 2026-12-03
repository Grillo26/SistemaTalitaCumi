import { NgClass } from '@angular/common';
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
import { SelectFieldComponent } from '../../../shared/components/ui/select/select-field.component';
import { TABLE_IMPORTS } from '../../../shared/components/ui/table';
import { InscripcionDateInputComponent } from '../../inscripciones-atenciones/salas-grupales/inscripcion-date-input.component';
import { IngresosDetalleModalComponent } from './components/ingresos-detalle-modal.component';
import { IngresosService } from './ingresos.service';
import {
  IngresoAbilities,
  IngresoApiError,
  IngresoConcepto,
  IngresoDetalleParams,
  IngresoReporteData,
  IngresoReporteParams,
  IngresoTipo,
  diasEntre,
  esNegativo,
  formatBs,
  formatFecha,
  hoyLocal,
  inicioDeMes,
  sumarDias,
} from './ingresos.models';

const EMPTY_ABILITIES: IngresoAbilities = {
  ver: false,
  ver_semanal: false,
  ver_rango: false,
  ver_consolidado: false,
  exportar: false,
  pdf: false,
};

@Component({
  selector: 'app-ingresos-page',
  imports: [
    FormsModule,
    NgClass,
    PageBreadcrumbComponent,
    ComponentCardComponent,
    AlertComponent,
    BadgeComponent,
    ButtonComponent,
    SelectFieldComponent,
    InscripcionDateInputComponent,
    IngresosDetalleModalComponent,
    ...TABLE_IMPORTS,
  ],
  templateUrl: './ingresos.page.html',
})
export class IngresosPageComponent implements OnInit {
  private readonly service = inject(IngresosService);
  private readonly auth = inject(AuthService);
  private readonly toast = inject(ToastService);
  private readonly destroyRef = inject(DestroyRef);

  readonly formatBs = formatBs;
  readonly formatFecha = formatFecha;
  readonly esNegativo = esNegativo;
  readonly hoy = hoyLocal();
  readonly tabs: Array<{ tipo: IngresoTipo; label: string }> = [
    { tipo: 'diario', label: 'Diario' },
    { tipo: 'semanal', label: 'Semanal' },
    { tipo: 'rango', label: 'Personalizado' },
  ];

  readonly activeTab = signal<IngresoTipo>('diario');
  readonly abilities = signal<IngresoAbilities>(EMPTY_ABILITIES);
  readonly data = signal<IngresoReporteData | null>(null);
  readonly loading = signal(false);
  readonly error = signal<string | null>(null);
  readonly exporting = signal<'pdf' | 'excel' | null>(null);

  readonly detalleOpen = signal(false);
  readonly detalleParams = signal<IngresoDetalleParams | null>(null);
  readonly detalleConcepto = signal<IngresoConcepto | ''>('');

  filters = {
    sucursal_id: '',
    fecha: hoyLocal(),
    semana: hoyLocal(),
    desde: inicioDeMes(hoyLocal()),
    hasta: hoyLocal(),
  };

  readonly branches = computed(() => {
    const options = (this.auth.user()?.branches ?? []).map((branch) => ({
      value: String(branch.id),
      label: `${branch.codigo} · ${branch.nombre}`,
    }));

    if (this.canConsolidar()) {
      return [{ value: '', label: 'Todas mis sucursales' }, ...options];
    }

    return options;
  });

  readonly medios = computed(() => this.data()?.medios ?? []);
  readonly rangoMuyAmplio = computed(
    () => this.activeTab() === 'rango' && diasEntre(this.filters.desde, this.filters.hasta) > 31,
  );
  readonly sinDatos = computed(() => (this.data()?.resumen.pagos_cantidad ?? 0) === 0);

  resumenMedio(codigo: string): string {
    return this.data()?.resumen.por_medio.find((medio) => medio.codigo === codigo)?.neto ?? '0.00';
  }

  ngOnInit(): void {
    this.abilities.set({
      ver: this.auth.hasPermission('reporte.ver'),
      ver_semanal: this.auth.hasPermission('reporte.ver_semanal'),
      ver_rango: this.auth.hasPermission('reporte.ver_rango'),
      ver_consolidado: this.auth.hasPermission('reporte.ver_consolidado'),
      exportar: this.auth.hasPermission('reporte.exportar'),
      pdf: true,
    });

    const branches = this.auth.user()?.branches ?? [];

    if (branches.length === 0) {
      this.error.set('No tenés sucursales activas asignadas. Contactá a Administración.');
      return;
    }

    this.filters.sucursal_id = String(branches[0].id);
    this.cargar();
  }

  puedeVer(tipo: IngresoTipo): boolean {
    if (tipo === 'diario') {
      return this.abilities().ver || this.auth.hasPermission('reporte.ver');
    }

    if (tipo === 'semanal') {
      return this.abilities().ver_semanal || this.auth.hasPermission('reporte.ver_semanal');
    }

    return this.abilities().ver_rango || this.auth.hasPermission('reporte.ver_rango');
  }

  canConsolidar(): boolean {
    return this.abilities().ver_consolidado || this.auth.hasPermission('reporte.ver_consolidado');
  }

  setTab(tipo: IngresoTipo): void {
    if (!this.puedeVer(tipo)) {
      return;
    }

    this.activeTab.set(tipo);

    if (tipo === 'semanal' && !this.filters.semana) {
      this.filters.semana = hoyLocal();
    }

    if (tipo === 'rango' && (!this.filters.desde || !this.filters.hasta)) {
      this.filters.desde = inicioDeMes(hoyLocal());
      this.filters.hasta = hoyLocal();
    }

    this.cargar();
  }

  cambiarSemana(delta: number): void {
    const nueva = sumarDias(this.filters.semana || hoyLocal(), delta * 7);

    if (nueva > hoyLocal()) {
      this.toast.warning('Semana futura', 'No se puede consultar una semana futura.');
      return;
    }

    this.filters.semana = nueva;
    this.cargar();
  }

  aplicar(): void {
    this.cargar();
  }

  limpiar(): void {
    const branches = this.auth.user()?.branches ?? [];

    this.filters = {
      sucursal_id: branches.length > 0 ? String(branches[0].id) : '',
      fecha: hoyLocal(),
      semana: hoyLocal(),
      desde: inicioDeMes(hoyLocal()),
      hasta: hoyLocal(),
    };

    this.cargar();
  }

  cargar(): void {
    const params = this.params();

    if (params === null) {
      return;
    }

    this.loading.set(true);
    this.error.set(null);

    this.service
      .obtener(params)
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => {
          this.loading.set(false);
          this.data.set(response.data);
          this.abilities.set(response.can);
        },
        error: (error: IngresoApiError) => {
          this.loading.set(false);
          this.data.set(null);
          this.error.set(error.message);
        },
      });
  }

  exportar(formato: 'pdf' | 'excel'): void {
    if (this.exporting() !== null) {
      return;
    }

    const params = this.params();

    if (params === null) {
      return;
    }

    this.exporting.set(formato);

    this.service
      .exportar(formato, params)
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (descarga) => {
          this.exporting.set(null);
          this.descargar(descarga.blob, descarga.filename);
        },
        error: (error: IngresoApiError) => {
          this.exporting.set(null);
          this.toast.error('No se pudo exportar', error.message);
        },
      });
  }

  abrirDetalle(concepto: IngresoConcepto | '' = ''): void {
    const params = this.params();

    if (params === null) {
      return;
    }

    this.detalleParams.set(params);
    this.detalleConcepto.set(concepto);
    this.detalleOpen.set(true);
  }

  cerrarDetalle(): void {
    this.detalleOpen.set(false);
  }

  private params(): IngresoReporteParams | null {
    const sucursal = this.filters.sucursal_id === '' ? undefined : Number(this.filters.sucursal_id);

    if (this.activeTab() === 'diario') {
      return {
        tipo: 'diario',
        fecha: this.filters.fecha || hoyLocal(),
        sucursal_id: sucursal,
      };
    }

    if (this.activeTab() === 'semanal') {
      return {
        tipo: 'semanal',
        semana: this.filters.semana || hoyLocal(),
        sucursal_id: sucursal,
      };
    }

    if (!this.filters.desde || !this.filters.hasta) {
      this.error.set('Indicá la fecha “desde” y “hasta” del reporte.');
      return null;
    }

    return {
      tipo: 'rango',
      desde: this.filters.desde,
      hasta: this.filters.hasta,
      sucursal_id: sucursal,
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
