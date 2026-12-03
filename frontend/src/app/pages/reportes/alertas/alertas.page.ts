import { Component, DestroyRef, OnInit, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { FormsModule } from '@angular/forms';
import { RouterModule } from '@angular/router';
import { AuthService } from '../../../core/services/auth.service';
import { ToastService } from '../../../core/services/toast.service';
import { PageBreadcrumbComponent } from '../../../shared/components/common/page-breadcrumb/page-breadcrumb.component';
import { ComponentCardComponent } from '../../../shared/components/common/component-card/component-card.component';
import { AlertComponent } from '../../../shared/components/ui/alert/alert.component';
import { BadgeComponent, BadgeColor } from '../../../shared/components/ui/badge/badge.component';
import { ButtonComponent } from '../../../shared/components/ui/button/button.component';
import { InputDirective } from '../../../shared/components/ui/input/input.directive';
import { ModalComponent } from '../../../shared/components/ui/modal/modal.component';
import { PaginationComponent } from '../../../shared/components/ui/pagination/pagination.component';
import { SelectFieldComponent } from '../../../shared/components/ui/select/select-field.component';
import { TABLE_IMPORTS } from '../../../shared/components/ui/table';
import { TextareaDirective } from '../../../shared/components/ui/textarea/textarea.directive';
import { InscripcionDateInputComponent } from '../../inscripciones-atenciones/salas-grupales/inscripcion-date-input.component';
import {
  ALERTA_ESTADO_OPTIONS,
  ALERTA_TIPO_OPTIONS,
  AlertaAbilities,
  AlertaApiError,
  AlertaConfiguracion,
  AlertaPanelParams,
  AlertaRow,
  AlertaResumen,
  FormatoAlerta,
  diasTexto,
  formatBs,
  formatFecha,
  formatFechaHora,
  hoyLocal,
  motivoLabel,
} from './alertas.models';
import { AlertasService } from './alertas.service';

const ABILITIES_INICIALES: AlertaAbilities = {
  ver: false,
  atender: false,
  revertir: false,
  exportar: false,
  configurar: false,
  view_contact: false,
  pdf: false,
};

const RESUMEN_INICIAL: AlertaResumen = {
  total: 0,
  vencidas: 0,
  por_vencer: 0,
  saldo_pendiente: 0,
  cuotas: 0,
  atendidas: 0,
  saldo_total: '0.00',
};

/**
 * Panel unificado de alertas de próximo pago (09.2).
 *
 * Convive con el panel de vigencias (6.4) y el de planes de cuotas (8.5).
 * El WhatsApp es manual: solo abre `wa.me`; no hay envío automático.
 */
@Component({
  selector: 'app-alertas-page',
  imports: [
    FormsModule,
    RouterModule,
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
    InscripcionDateInputComponent,
    ...TABLE_IMPORTS,
  ],
  templateUrl: './alertas.page.html',
})
export class AlertasPageComponent implements OnInit {
  private readonly service = inject(AlertasService);
  private readonly auth = inject(AuthService);
  private readonly toast = inject(ToastService);
  private readonly destroyRef = inject(DestroyRef);

  readonly formatBs = formatBs;
  readonly formatFecha = formatFecha;
  readonly formatFechaHora = formatFechaHora;
  readonly diasTexto = diasTexto;
  readonly motivoLabel = motivoLabel;
  readonly tipoOptions = ALERTA_TIPO_OPTIONS;
  readonly estadoOptions = ALERTA_ESTADO_OPTIONS;
  readonly hoy = hoyLocal();

  readonly tab = signal<'panel' | 'configuracion'>('panel');
  readonly abilities = signal<AlertaAbilities>(ABILITIES_INICIALES);
  readonly rows = signal<AlertaRow[]>([]);
  readonly resumen = signal<AlertaResumen>(RESUMEN_INICIAL);
  readonly page = signal(1);
  readonly lastPage = signal(1);
  readonly total = signal(0);
  readonly ventanaDias = signal(7);
  readonly loading = signal(false);
  readonly error = signal<string | null>(null);
  readonly exporting = signal<FormatoAlerta | null>(null);

  readonly atenderOpen = signal(false);
  readonly atenderRow = signal<AlertaRow | null>(null);
  readonly observacion = signal('');
  readonly atendiendo = signal(false);

  readonly revertirOpen = signal(false);
  readonly revertirRow = signal<AlertaRow | null>(null);
  readonly motivoReversion = signal('');
  readonly revirtiendo = signal(false);

  readonly config = signal<AlertaConfiguracion | null>(null);
  readonly configLoading = signal(false);
  readonly configError = signal<string | null>(null);
  readonly guardandoConfig = signal(false);

  configDias = 7;
  configMensaje = '';

  filters = {
    sucursal_id: '',
    tipo: 'todas',
    estado: 'todas',
    incluir_atendidas: false,
    fecha_desde: '',
    fecha_hasta: '',
    search: '',
  };

  readonly branches = computed(() => {
    const options = (this.auth.user()?.branches ?? []).map((branch) => ({
      value: String(branch.id),
      label: `${branch.codigo} · ${branch.nombre}`,
    }));

    return [{ value: '', label: 'Todas mis sucursales' }, ...options];
  });

  readonly rangoInvalido = computed(
    () =>
      this.filters.fecha_desde !== '' &&
      this.filters.fecha_hasta !== '' &&
      this.filters.fecha_hasta < this.filters.fecha_desde,
  );

  ngOnInit(): void {
    this.abilities.set({
      ver: this.auth.hasPermission('reporte.alertas_ver'),
      atender: this.auth.hasPermission('reporte.alertas_atender'),
      revertir: this.auth.hasPermission('reporte.alertas_revertir'),
      exportar: this.auth.hasPermission('reporte.alertas_exportar'),
      configurar: this.auth.hasPermission('reporte.alertas_configurar'),
      view_contact: this.auth.hasPermission('tutor.ver_contacto'),
      pdf: true,
    });

    const branches = this.auth.user()?.branches ?? [];

    if (branches.length === 0) {
      this.error.set('No tenés sucursales activas asignadas. Contactá a Administración.');
      return;
    }

    this.filters.sucursal_id = String(branches[0].id);
    this.cargarPanel();
  }

  cambiarTab(tab: 'panel' | 'configuracion'): void {
    if (tab === 'configuracion' && !this.abilities().configurar) {
      return;
    }

    this.tab.set(tab);

    if (tab === 'configuracion' && this.config() === null) {
      this.cargarConfiguracion();
    }
  }

  cargarPanel(): void {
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
        next: (response) => {
          this.loading.set(false);
          this.rows.set(response.data);
          this.resumen.set(response.resumen);
          this.page.set(response.meta.current_page);
          this.lastPage.set(response.meta.last_page);
          this.total.set(response.meta.total);
          this.ventanaDias.set(response.ventana_dias);
          this.abilities.set(response.can);
        },
        error: (error: AlertaApiError) => {
          this.loading.set(false);
          this.rows.set([]);
          this.error.set(error.message);
        },
      });
  }

  aplicarFiltros(): void {
    this.page.set(1);
    this.cargarPanel();
  }

  limpiarFiltros(): void {
    const branches = this.auth.user()?.branches ?? [];

    this.filters = {
      sucursal_id: branches.length > 0 ? String(branches[0].id) : '',
      tipo: 'todas',
      estado: 'todas',
      incluir_atendidas: false,
      fecha_desde: '',
      fecha_hasta: '',
      search: '',
    };

    this.page.set(1);
    this.cargarPanel();
  }

  cambiarPagina(page: number): void {
    this.page.set(page);
    this.cargarPanel();
  }

  exportar(formato: FormatoAlerta): void {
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
        error: (error: AlertaApiError) => {
          this.exporting.set(null);
          this.toast.error('No se pudo exportar', error.message);
        },
      });
  }

  abrirAtender(row: AlertaRow): void {
    this.atenderRow.set(row);
    this.observacion.set('');
    this.atenderOpen.set(true);
  }

  cerrarAtender(): void {
    if (this.atendiendo()) {
      return;
    }

    this.atenderOpen.set(false);
    this.atenderRow.set(null);
    this.observacion.set('');
  }

  confirmarAtender(): void {
    const row = this.atenderRow();

    if (row === null || this.atendiendo()) {
      return;
    }

    this.atendiendo.set(true);

    this.service
      .atender({
        clave: row.clave,
        tipo_alerta: row.tipo_alerta,
        referencia_tipo: row.referencia_tipo,
        referencia_id: row.referencia_id,
        sucursal_id: row.sucursal.id,
        fecha_referencia: row.fecha_referencia,
        estado: row.estado,
        saldo: row.saldo,
        observacion: this.observacion().trim() || null,
      })
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: () => {
          this.atendiendo.set(false);
          this.cerrarAtender();
          this.toast.success('Alerta atendida', 'La alerta se ocultó del panel hasta el próximo cambio de condición.');
          this.cargarPanel();
        },
        error: (error: AlertaApiError) => {
          this.atendiendo.set(false);
          this.toast.error('No se pudo marcar como atendida', error.message);
        },
      });
  }

  abrirRevertir(row: AlertaRow): void {
    this.revertirRow.set(row);
    this.motivoReversion.set('');
    this.revertirOpen.set(true);
  }

  cerrarRevertir(): void {
    if (this.revirtiendo()) {
      return;
    }

    this.revertirOpen.set(false);
    this.revertirRow.set(null);
    this.motivoReversion.set('');
  }

  confirmarRevertir(): void {
    const row = this.revertirRow();
    const motivo = this.motivoReversion().trim();

    if (row === null || row.atencion === null || motivo.length < 5 || this.revirtiendo()) {
      return;
    }

    this.revirtiendo.set(true);

    this.service
      .revertir(row.atencion.id, motivo)
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: () => {
          this.revirtiendo.set(false);
          this.cerrarRevertir();
          this.toast.success('Atención revertida', 'La alerta vuelve a aparecer en el panel.');
          this.cargarPanel();
        },
        error: (error: AlertaApiError) => {
          this.revirtiendo.set(false);
          this.toast.error('No se pudo revertir', error.message);
        },
      });
  }

  cargarConfiguracion(): void {
    this.configLoading.set(true);
    this.configError.set(null);

    this.service
      .configuracion()
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => {
          this.configLoading.set(false);
          this.config.set(response.data);
          this.abilities.set(response.can);
          this.configDias = Number(response.data.dias_alerta_vencimiento.valor);
          this.configMensaje = String(response.data.mensaje_whatsapp.valor);
        },
        error: (error: AlertaApiError) => {
          this.configLoading.set(false);
          this.configError.set(error.message);
        },
      });
  }

  guardarConfiguracion(): void {
    const config = this.config();

    if (config === null || this.guardandoConfig()) {
      return;
    }

    if (this.configDias < 1 || this.configDias > 30) {
      this.toast.warning('Ventana inválida', 'La anticipación debe estar entre 1 y 30 días.');
      return;
    }

    if (this.configMensaje.trim() === '') {
      this.toast.warning('Plantilla vacía', 'Escribí el mensaje de WhatsApp.');
      return;
    }

    this.guardandoConfig.set(true);

    this.service
      .actualizarConfiguracion({
        dias_alerta_vencimiento: {
          valor: this.configDias,
          version: config.dias_alerta_vencimiento.version,
        },
        mensaje_whatsapp: {
          valor: this.configMensaje.trim(),
          version: config.mensaje_whatsapp.version,
        },
      })
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => {
          this.guardandoConfig.set(false);
          this.config.set(response.data);
          this.configDias = Number(response.data.dias_alerta_vencimiento.valor);
          this.configMensaje = String(response.data.mensaje_whatsapp.valor);
          this.abilities.set(response.can);
          this.toast.success('Configuración guardada', 'El panel usará la nueva ventana y plantilla.');
          this.cargarPanel();
        },
        error: (error: AlertaApiError) => {
          this.guardandoConfig.set(false);

          if (error.status === 409) {
            this.toast.warning('Configuración desactualizada', error.message);
            this.cargarConfiguracion();
            return;
          }

          this.toast.error('No se pudo guardar', error.message);
        },
      });
  }

  agregarPlaceholder(placeholder: string): void {
    this.configMensaje = `${this.configMensaje}${this.configMensaje.endsWith(' ') ? '' : ' '}${placeholder}`;
  }

  estadoColor(estado: string): BadgeColor {
    return estado === 'vencida' ? 'error' : estado === 'por_vencer' ? 'warning' : 'info';
  }

  telefono(row: AlertaRow): string {
    return row.tutor.telefono || row.tutor.telefono_enmascarado || 'Sin teléfono';
  }

  enlaceOrigen(row: AlertaRow): string {
    if (row.tipo_alerta === 'cuota') {
      return '/pagos/planes-cuotas';
    }

    return row.referencia_tipo === 'paquete_sesiones'
      ? '/inscripciones-atenciones/paquetes-sesiones'
      : '/inscripciones-atenciones/salas-grupales';
  }

  private params(): AlertaPanelParams {
    return {
      sucursal_id: this.filters.sucursal_id === '' ? undefined : Number(this.filters.sucursal_id),
      tipo: this.filters.tipo as AlertaPanelParams['tipo'],
      estado: this.filters.estado as AlertaPanelParams['estado'],
      incluir_atendidas: this.filters.incluir_atendidas,
      fecha_desde: this.filters.fecha_desde || undefined,
      fecha_hasta: this.filters.fecha_hasta || undefined,
      search: this.filters.search.trim() || undefined,
      page: this.page(),
      per_page: 20,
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
