import {
  Component,
  EventEmitter,
  Input,
  OnChanges,
  Output,
  SimpleChanges,
  computed,
  inject,
  signal,
} from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ModalComponent } from '../../../shared/components/ui/modal/modal.component';
import { ButtonComponent } from '../../../shared/components/ui/button/button.component';
import { AlertComponent } from '../../../shared/components/ui/alert/alert.component';
import { InputDirective } from '../../../shared/components/ui/input/input.directive';
import { SelectFieldComponent } from '../../../shared/components/ui/select/select-field.component';
import { TABLE_IMPORTS } from '../../../shared/components/ui/table';
import { InscripcionDateInputComponent } from '../../inscripciones-atenciones/salas-grupales/inscripcion-date-input.component';
import { ToastService } from '../../../core/services/toast.service';
import {
  MONTO_PATTERN,
  PLAN_CUOTAS_MEDIO_OPTIONS,
  PlanCuotaDetalle,
  PlanCuotasApiError,
  PlanCuotasPagoResultado,
  formatBs,
  formatFecha,
  redondearMonto,
} from './planes-cuotas.models';
import { PlanCuotasService } from './planes-cuotas.service';

interface ImputacionDraft {
  cuotaId: number;
  numero: number;
  fecha: string;
  saldo: string;
  monto: string;
  seleccionada: boolean;
}

/**
 * Registro de un pago imputado a una o varias cuotas (08.05/RF-006, CU-02,
 * CA-003, CA-004). El pago se crea con 08.01 en la misma transacción; si la
 * imputación falla, no queda el pago.
 */
@Component({
  selector: 'app-plan-cuotas-pago-modal',
  imports: [
    FormsModule,
    ModalComponent,
    ButtonComponent,
    AlertComponent,
    InputDirective,
    SelectFieldComponent,
    InscripcionDateInputComponent,
    ...TABLE_IMPORTS,
  ],
  templateUrl: './plan-cuotas-pago-modal.component.html',
})
export class PlanCuotasPagoModalComponent implements OnChanges {
  private readonly service = inject(PlanCuotasService);
  private readonly toast = inject(ToastService);

  @Input() open = false;
  @Input({ required: true }) plan!: PlanCuotaDetalle;
  @Input() cuotaInicialId: number | null = null;
  @Input() hoy = '';
  @Output() closed = new EventEmitter<void>();
  @Output() paid = new EventEmitter<PlanCuotasPagoResultado>();

  readonly imputaciones = signal<ImputacionDraft[]>([]);
  readonly medioPago = signal('efectivo');
  readonly referencia = signal('');
  readonly fechaPago = signal('');
  readonly motivoFechaFutura = signal('');
  readonly submitting = signal(false);
  readonly formError = signal<string | null>(null);
  readonly clave = signal('');

  readonly medios = PLAN_CUOTAS_MEDIO_OPTIONS;
  readonly formatBs = formatBs;
  readonly formatFecha = formatFecha;

  readonly total = computed(
    () =>
      Math.round(
        this.imputaciones()
          .filter((imputacion) => imputacion.seleccionada)
          .reduce((suma, imputacion) => suma + Number(imputacion.monto || 0), 0) * 100,
      ) / 100,
  );

  readonly seleccionadas = computed(() =>
    this.imputaciones().filter((imputacion) => imputacion.seleccionada),
  );

  readonly fechaFutura = computed(
    () => this.fechaPago() !== '' && this.hoy !== '' && this.fechaPago() > this.hoy,
  );

  readonly puedeConfirmar = computed(() => {
    const seleccionadas = this.seleccionadas();

    if (this.submitting() || seleccionadas.length === 0 || this.total() <= 0) {
      return false;
    }

    if (this.medioPago() === 'qr' && this.referencia().trim() === '') {
      return false;
    }

    if (this.fechaFutura() && this.motivoFechaFutura().trim() === '') {
      return false;
    }

    return seleccionadas.every(
      (imputacion) =>
        MONTO_PATTERN.test(imputacion.monto.trim()) &&
        Number(imputacion.monto) > 0 &&
        Number(imputacion.monto) <= Number(imputacion.saldo),
    );
  });

  ngOnChanges(changes: SimpleChanges): void {
    if (changes['open'] && this.open) {
      this.iniciar();
    }
  }

  iniciar(): void {
    this.formError.set(null);
    this.submitting.set(false);
    this.medioPago.set('efectivo');
    this.referencia.set('');
    this.fechaPago.set(this.hoy);
    this.motivoFechaFutura.set('');
    this.clave.set(
      typeof crypto.randomUUID === 'function' ? crypto.randomUUID() : this.claveFallback(),
    );

    const pendientes = this.plan.cuotas.filter((cuota) => cuota.puede_pagar);
    const inicial = this.cuotaInicialId ?? pendientes[0]?.id ?? null;

    this.imputaciones.set(
      pendientes.map((cuota) => ({
        cuotaId: cuota.id,
        numero: cuota.numero,
        fecha: cuota.fecha_vencimiento,
        saldo: cuota.saldo,
        monto: cuota.saldo,
        seleccionada: cuota.id === inicial,
      })),
    );
  }

  toggle(cuotaId: number, seleccionada: boolean): void {
    this.imputaciones.set(
      this.imputaciones().map((imputacion) =>
        imputacion.cuotaId === cuotaId ? { ...imputacion, seleccionada } : imputacion,
      ),
    );
  }

  actualizarMonto(cuotaId: number, monto: string): void {
    this.imputaciones.set(
      this.imputaciones().map((imputacion) =>
        imputacion.cuotaId === cuotaId ? { ...imputacion, monto } : imputacion,
      ),
    );
  }

  confirmar(): void {
    this.formError.set(null);

    if (!this.puedeConfirmar()) {
      this.formError.set('Revisá las cuotas seleccionadas, los montos y el medio de pago.');
      return;
    }

    const imputaciones = this.seleccionadas().map((imputacion) => ({
      cuota_id: imputacion.cuotaId,
      monto: redondearMonto(Number(imputacion.monto)),
    }));

    this.submitting.set(true);

    this.service
      .pagar(this.plan.id, {
        clave_idempotencia: this.clave(),
        medio_pago: this.medioPago(),
        monto: redondearMonto(this.total()),
        referencia: this.medioPago() === 'qr' ? this.referencia().trim() : null,
        fecha_pago: this.fechaPago() || null,
        motivo_fecha_futura: this.fechaFutura() ? this.motivoFechaFutura().trim() : null,
        tutor_id: this.plan.tutor_id,
        imputaciones,
      })
      .subscribe({
        next: (response) => {
          this.submitting.set(false);
          this.toast.success(
            response.data.replay ? 'Pago ya registrado' : 'Pago registrado',
            response.data.replay
              ? 'La clave de idempotencia ya existía; no se duplicó el pago.'
              : 'Las cuotas y el saldo del plan se actualizaron.',
          );
          this.paid.emit(response.data);
        },
        error: (error: PlanCuotasApiError) => {
          this.submitting.set(false);
          this.manejarError(error);
        },
      });
  }

  close(): void {
    this.closed.emit();
  }

  private manejarError(error: PlanCuotasApiError): void {
    if (error.code === 'CUOTA_MONTO_EXCEDIDO') {
      this.formError.set(
        `${error.message} Saldo disponible: ${formatBs(error.disponible ?? '0')}.`,
      );
      return;
    }

    if (error.code === 'CUOTA_PAGO_SUMA_INVALIDA') {
      this.formError.set(
        `${error.message} Suma imputada: ${formatBs(error.suma ?? '0')}; monto del pago: ${formatBs(error.monto ?? '0')}.`,
      );
      return;
    }

    if (error.code === 'CASH_CLOSED') {
      this.formError.set('La caja está cerrada. Abrí la caja del día antes de registrar el pago.');
      return;
    }

    if (error.code === 'CUOTA_YA_ANULADA') {
      this.formError.set(
        'Una de las cuotas seleccionadas fue anulada. Cerrá el modal y recargá el plan.',
      );
      return;
    }

    if (error.code === 'CUOTA_PAGO_IDEMPOTENCIA_CONFLICTO') {
      this.formError.set(
        'La clave de idempotencia se usó con otras imputaciones. Cerrá el modal y volvé a intentar.',
      );
      return;
    }

    if (error.errors) {
      const mensajes = Object.values(error.errors).flat();

      if (mensajes.length > 0) {
        this.formError.set(`${error.message} ${mensajes[0]}`);
        return;
      }
    }

    this.formError.set(error.message);
  }

  private claveFallback(): string {
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (caracter) => {
      const aleatorio = (Math.random() * 16) | 0;
      const valor = caracter === 'x' ? aleatorio : (aleatorio & 0x3) | 0x8;

      return valor.toString(16);
    });
  }
}
