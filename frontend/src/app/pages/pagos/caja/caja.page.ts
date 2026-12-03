import { Component, DestroyRef, OnInit, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router, RouterModule } from '@angular/router';
import { PageBreadcrumbComponent } from '../../../shared/components/common/page-breadcrumb/page-breadcrumb.component';
import { ComponentCardComponent } from '../../../shared/components/common/component-card/component-card.component';
import { AlertComponent } from '../../../shared/components/ui/alert/alert.component';
import { BadgeComponent } from '../../../shared/components/ui/badge/badge.component';
import { ButtonComponent } from '../../../shared/components/ui/button/button.component';
import { InputDirective } from '../../../shared/components/ui/input/input.directive';
import { ModalComponent } from '../../../shared/components/ui/modal/modal.component';
import { SelectFieldComponent } from '../../../shared/components/ui/select/select-field.component';
import { TABLE_IMPORTS } from '../../../shared/components/ui/table';
import { TextareaDirective } from '../../../shared/components/ui/textarea/textarea.directive';
import { InscripcionDateInputComponent } from '../../inscripciones-atenciones/salas-grupales/inscripcion-date-input.component';
import { AuthService } from '../../../core/services/auth.service';
import { ToastService } from '../../../core/services/toast.service';
import { CajaActaViewerComponent } from './caja-acta-viewer.component';
import {
  CajaAbilities,
  CajaAlerta,
  CajaApiError,
  CajaCierre,
  CajaDia,
  CajaGasto,
  CajaMotivo,
  CajaPreview,
  MONTO_CAJA_PATTERN,
  formatBsCaja,
  formatFecha,
  hoyLocal,
} from './caja.models';
import { CajaService } from './caja.service';

/**
 * Caja del día (08.03/RF-001, RF-003..RF-011, RF-014, RF-017).
 *
 * Una caja por sucursal y fecha. Sin caja: pagos permitidos y pendientes de
 * caja. Abierta: pagos y gastos. Cerrada: bloqueada hasta reapertura.
 */
@Component({
  selector: 'app-caja-page',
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
    SelectFieldComponent,
    TextareaDirective,
    InscripcionDateInputComponent,
    CajaActaViewerComponent,
    ...TABLE_IMPORTS,
  ],
  templateUrl: './caja.page.html',
})
export class CajaPageComponent implements OnInit {
  private readonly service = inject(CajaService);
  private readonly auth = inject(AuthService);
  private readonly toast = inject(ToastService);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);
  private readonly destroyRef = inject(DestroyRef);

  readonly formatBs = formatBsCaja;
  readonly formatFecha = formatFecha;
  readonly hoy = hoyLocal();

  readonly branches = computed(() =>
    (this.auth.user()?.branches ?? []).map((branch) => ({
      value: String(branch.id),
      label: `${branch.codigo} · ${branch.nombre}`,
    })),
  );

  readonly sucursalId = signal<number>(0);
  readonly sucursalValue = computed(() => String(this.sucursalId()));
  readonly fecha = signal<string>(this.hoy);
  readonly data = signal<CajaDia | null>(null);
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
  readonly alertas = signal<CajaAlerta[]>([]);
  readonly motivos = signal<CajaMotivo[]>([]);
  readonly motivoOptions = computed(() =>
    this.motivos().map((motivo) => ({ value: motivo.codigo, label: motivo.nombre })),
  );

  readonly aperturaOpen = signal(false);
  readonly gastoOpen = signal(false);
  readonly cierreOpen = signal(false);
  readonly reaperturaOpen = signal(false);
  readonly actaOpen = signal(false);
  readonly actaCierre = signal<CajaCierre | null>(null);
  readonly anularOpen = signal(false);
  readonly gastoAnular = signal<CajaGasto | null>(null);

  readonly submitting = signal(false);
  readonly formError = signal<string | null>(null);
  readonly montoError = signal<string | null>(null);

  readonly preview = signal<CajaPreview | null>(null);
  readonly previewLoading = signal(false);
  readonly previewError = signal<string | null>(null);

  aperturaMonto = '';
  gasto = { motivo_codigo: '', motivo: '', monto: '', comprobante: '' };
  gastoClave = crypto.randomUUID();
  cierre = { monto_contado: '', observaciones: '', confirmar_diferencia: false };
  reaperturaMotivo = '';
  anulacionMotivo = '';

  private previewTimer: ReturnType<typeof setTimeout> | null = null;

  readonly puedeVerTotales = computed(() => this.data() !== null);

  ngOnInit(): void {
    const query = this.route.snapshot.queryParamMap;
    const querySucursal = Number(query.get('sucursal_id') ?? 0);
    const disponibles = this.auth.user()?.branches ?? [];
    const inicial = disponibles.some((branch) => branch.id === querySucursal)
      ? querySucursal
      : (disponibles[0]?.id ?? 0);

    this.sucursalId.set(inicial);
    this.fecha.set(query.get('fecha') ?? this.hoy);

    this.cargar();
    this.cargarAlertas();
    this.cargarMotivos();

    this.destroyRef.onDestroy(() => {
      if (this.previewTimer !== null) {
        clearTimeout(this.previewTimer);
      }
    });
  }

  cambiarSucursal(value: string): void {
    this.sucursalId.set(Number(value));
    this.cargar();
    this.cargarAlertas();
  }

  cambiarFecha(value: string): void {
    this.fecha.set(value);
    this.cargar();
  }

  cargar(): void {
    if (this.sucursalId() === 0) {
      this.error.set('No tenés sucursales asignadas para operar caja.');
      return;
    }

    this.loading.set(true);
    this.error.set(null);

    this.service
      .dia(this.sucursalId(), this.fecha())
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => {
          this.loading.set(false);
          this.data.set(response.data);
          this.abilities.set(response.can);
          this.fecha.set(response.data.fecha);
        },
        error: (error: CajaApiError) => {
          this.loading.set(false);
          this.data.set(null);
          this.error.set(error.message);
        },
      });
  }

  cargarAlertas(): void {
    this.service
      .alertas(this.sucursalId() || undefined)
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => this.alertas.set(response.data),
        error: () => this.alertas.set([]),
      });
  }

  cargarMotivos(): void {
    this.service
      .motivos()
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => this.motivos.set(response.data),
        error: () => this.motivos.set([]),
      });
  }

  irAAlerta(alerta: CajaAlerta): void {
    this.sucursalId.set(alerta.sucursal_id);
    this.fecha.set(alerta.fecha);
    this.cargar();
  }

  abrirModalApertura(): void {
    this.aperturaMonto = '';
    this.formError.set(null);
    this.montoError.set(null);
    this.aperturaOpen.set(true);
  }

  abrirModalGasto(): void {
    this.gasto = { motivo_codigo: this.motivos()[0]?.codigo ?? '', motivo: '', monto: '', comprobante: '' };
    this.gastoClave = crypto.randomUUID();
    this.formError.set(null);
    this.gastoOpen.set(true);
  }

  abrirModalCierre(): void {
    this.cierre = { monto_contado: '', observaciones: '', confirmar_diferencia: false };
    this.formError.set(null);
    this.montoError.set(null);
    this.preview.set(null);
    this.previewError.set(null);
    this.cierreOpen.set(true);
    this.cargarPreview();
  }

  abrirModalReapertura(): void {
    this.reaperturaMotivo = '';
    this.formError.set(null);
    this.reaperturaOpen.set(true);
  }

  abrirAnulacion(gasto: CajaGasto): void {
    this.gastoAnular.set(gasto);
    this.anulacionMotivo = '';
    this.formError.set(null);
    this.anularOpen.set(true);
  }

  verActa(cierre: CajaCierre | null | undefined): void {
    if (!cierre) {
      return;
    }

    this.actaCierre.set(cierre);
    this.actaOpen.set(true);
  }

  verActaDelDia(): void {
    this.verActa(this.data()?.ultimo_cierre);
  }

  confirmarApertura(): void {
    if (this.submitting()) {
      return;
    }

    const monto = this.aperturaMonto.trim();

    if (!this.validarMonto(monto, true)) {
      return;
    }

    this.submitting.set(true);
    this.formError.set(null);

    this.service
      .abrir({ sucursal_id: this.sucursalId(), monto_inicial: monto, fecha: this.fecha() })
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: () => {
          this.submitting.set(false);
          this.aperturaOpen.set(false);
          this.toast.success('Caja abierta', 'La caja del día quedó habilitada.');
          this.cargar();
          this.cargarAlertas();
        },
        error: (error: CajaApiError) => {
          this.submitting.set(false);
          this.formError.set(error.message);
        },
      });
  }

  confirmarGasto(): void {
    if (this.submitting()) {
      return;
    }

    if (!this.validarMonto(this.gasto.monto.trim(), false)) {
      return;
    }

    if (this.gasto.motivo.trim() === '') {
      this.formError.set('Describí el motivo del gasto.');
      return;
    }

    this.submitting.set(true);
    this.formError.set(null);

    this.service
      .registrarGasto({
        sucursal_id: this.sucursalId(),
        fecha: this.fecha(),
        motivo_codigo: this.gasto.motivo_codigo,
        motivo: this.gasto.motivo.trim(),
        monto: this.gasto.monto.trim(),
        comprobante: this.gasto.comprobante.trim() === '' ? null : this.gasto.comprobante.trim(),
        clave_idempotencia: this.gastoClave,
      })
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: () => {
          this.submitting.set(false);
          this.gastoOpen.set(false);
          this.toast.success('Gasto registrado', 'El saldo esperado se actualizó.');
          this.cargar();
        },
        error: (error: CajaApiError) => {
          this.submitting.set(false);

          if (error.code === 'CAJA_GASTO_IDEMPOTENCIA_CONFLICTO') {
            this.gastoClave = crypto.randomUUID();
          }

          this.formError.set(error.message);
        },
      });
  }

  confirmarCierre(): void {
    const caja = this.data()?.caja;
    const contado = this.cierre.monto_contado.trim();

    if (caja === null || caja === undefined || this.submitting()) {
      return;
    }

    if (!this.validarMonto(contado, true)) {
      return;
    }

    const calculo = this.preview()?.calculo;

    if (calculo?.requiere_observaciones && this.cierre.observaciones.trim() === '') {
      this.formError.set('La diferencia es distinta de cero: las observaciones son obligatorias.');
      return;
    }

    if (calculo?.requiere_confirmacion && !this.cierre.confirmar_diferencia) {
      this.formError.set('La diferencia supera el umbral: confirmá explícitamente el cierre.');
      return;
    }

    this.submitting.set(true);
    this.formError.set(null);

    this.service
      .cerrar({
        sucursal_id: this.sucursalId(),
        fecha: this.fecha(),
        version: caja.version,
        monto_contado: contado,
        observaciones: this.cierre.observaciones.trim() || undefined,
        confirmar_diferencia: this.cierre.confirmar_diferencia,
      })
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => {
          this.submitting.set(false);
          this.cierreOpen.set(false);
          this.toast.success('Caja cerrada', 'El cierre quedó registrado y el acta está disponible.');
          this.actaCierre.set(response.data);
          this.actaOpen.set(true);
          this.cargar();
          this.cargarAlertas();
        },
        error: (error: CajaApiError) => {
          this.submitting.set(false);

          if (error.code === 'CAJA_DIFERENCIA_CONFIRMACION') {
            this.cierre.confirmar_diferencia = false;
            this.cargarPreview();
            this.formError.set(error.message);
            return;
          }

          if (error.code === 'CAJA_OBSERVACIONES_REQUERIDAS') {
            this.cargarPreview();
          }

          if (error.code === 'CAJA_VERSION_CONFLICTO') {
            this.cargar();
          }

          this.formError.set(error.message);
        },
      });
  }

  confirmarReapertura(): void {
    const caja = this.data()?.caja;

    if (caja === null || caja === undefined || this.submitting()) {
      return;
    }

    if (this.reaperturaMotivo.trim() === '') {
      this.formError.set('El motivo de la reapertura es obligatorio.');
      return;
    }

    this.submitting.set(true);
    this.formError.set(null);

    this.service
      .reabrir({
        sucursal_id: this.sucursalId(),
        fecha: this.fecha(),
        version: caja.version,
        motivo: this.reaperturaMotivo.trim(),
      })
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: () => {
          this.submitting.set(false);
          this.reaperturaOpen.set(false);
          this.toast.success('Caja reabierta', 'El cierre anterior se conserva para auditoría.');
          this.cargar();
          this.cargarAlertas();
        },
        error: (error: CajaApiError) => {
          this.submitting.set(false);
          this.formError.set(error.message);
        },
      });
  }

  confirmarAnulacion(): void {
    const gasto = this.gastoAnular();

    if (gasto === null || this.submitting()) {
      return;
    }

    if (this.anulacionMotivo.trim() === '') {
      this.formError.set('El motivo de la anulación es obligatorio.');
      return;
    }

    this.submitting.set(true);
    this.formError.set(null);

    this.service
      .anularGasto(gasto.id, this.anulacionMotivo.trim())
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: () => {
          this.submitting.set(false);
          this.anularOpen.set(false);
          this.toast.success('Gasto anulado', 'El saldo esperado se recalculó.');
          this.cargar();
        },
        error: (error: CajaApiError) => {
          this.submitting.set(false);
          this.formError.set(error.message);
        },
      });
  }

  onMontoContadoChange(value: string): void {
    this.cierre.monto_contado = value;
    this.cargarPreviewConDebounce();
  }

  cerrarModales(): void {
    this.formError.set(null);
    this.montoError.set(null);
  }

  private cargarPreviewConDebounce(): void {
    if (this.previewTimer !== null) {
      clearTimeout(this.previewTimer);
    }

    this.previewTimer = setTimeout(() => {
      this.previewTimer = null;
      this.cargarPreview();
    }, 350);
  }

  private cargarPreview(): void {
    const contado = this.cierre.monto_contado.trim();

    if (contado !== '' && !MONTO_CAJA_PATTERN.test(contado)) {
      this.preview.set(null);
      return;
    }

    this.previewLoading.set(true);
    this.previewError.set(null);

    this.service
      .previewCierre(this.sucursalId(), this.fecha(), contado === '' ? undefined : contado)
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => {
          this.previewLoading.set(false);
          this.preview.set(response.data);
        },
        error: (error: CajaApiError) => {
          this.previewLoading.set(false);
          this.previewError.set(error.message);
        },
      });
  }

  private validarMonto(monto: string, permiteCero: boolean): boolean {
    this.montoError.set(null);

    if (!MONTO_CAJA_PATTERN.test(monto)) {
      this.montoError.set('Ingresá un monto con hasta dos decimales.');
      return false;
    }

    if (!permiteCero && /^0+(\.0{1,2})?$/.test(monto)) {
      this.montoError.set('El monto debe ser mayor a cero.');
      return false;
    }

    return true;
  }
}
