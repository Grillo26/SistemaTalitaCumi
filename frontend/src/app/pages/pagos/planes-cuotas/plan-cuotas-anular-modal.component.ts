import {
  Component,
  EventEmitter,
  Input,
  OnChanges,
  Output,
  SimpleChanges,
  inject,
  signal,
} from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ModalComponent } from '../../../shared/components/ui/modal/modal.component';
import { ButtonComponent } from '../../../shared/components/ui/button/button.component';
import { AlertComponent } from '../../../shared/components/ui/alert/alert.component';
import { TextareaDirective } from '../../../shared/components/ui/textarea/textarea.directive';
import { ToastService } from '../../../core/services/toast.service';
import {
  PlanCuotaCuota,
  PlanCuotaDetalle,
  PlanCuotasApiError,
  formatBs,
  formatFecha,
} from './planes-cuotas.models';
import { PlanCuotasService } from './planes-cuotas.service';

/**
 * Anulación de un plan o de una cuota (08.05/RF-010, RF-011, RN-006, RN-007,
 * CA-008). Siempre exige motivo y versión vigente del plan.
 */
@Component({
  selector: 'app-plan-cuotas-anular-modal',
  imports: [FormsModule, ModalComponent, ButtonComponent, AlertComponent, TextareaDirective],
  templateUrl: './plan-cuotas-anular-modal.component.html',
})
export class PlanCuotasAnularModalComponent implements OnChanges {
  private readonly service = inject(PlanCuotasService);
  private readonly toast = inject(ToastService);

  @Input() open = false;
  @Input() mode: 'plan' | 'cuota' = 'plan';
  @Input({ required: true }) plan!: PlanCuotaDetalle;
  @Input() cuota: PlanCuotaCuota | null = null;
  @Output() closed = new EventEmitter<void>();
  @Output() annulled = new EventEmitter<PlanCuotaDetalle>();

  readonly motivo = signal('');
  readonly submitting = signal(false);
  readonly formError = signal<string | null>(null);

  readonly formatBs = formatBs;
  readonly formatFecha = formatFecha;

  ngOnChanges(changes: SimpleChanges): void {
    if (changes['open'] && this.open) {
      this.motivo.set('');
      this.formError.set(null);
      this.submitting.set(false);
    }
  }

  get titulo(): string {
    return this.mode === 'plan' ? 'Anular plan de cuotas' : 'Anular cuota';
  }

  get subtitulo(): string {
    return this.mode === 'plan'
      ? 'El plan quedará anulado. Las cuotas pagadas se conservan y las impagas se anulan.'
      : 'La cuota quedará anulada y el saldo del plan se recalculará.';
  }

  get cuotaSeleccionada(): PlanCuotaCuota | null {
    return this.mode === 'cuota' ? this.cuota : null;
  }

  confirmar(): void {
    this.formError.set(null);

    if (this.motivo().trim() === '') {
      this.formError.set('El motivo de la anulación es obligatorio.');
      return;
    }

    this.submitting.set(true);
    const payload = { motivo: this.motivo().trim(), version: this.plan.version };

    const peticion =
      this.mode === 'plan' || this.cuota === null
        ? this.service.anular(this.plan.id, payload)
        : this.service.anularCuota(this.plan.id, this.cuota.id, payload);

    peticion.subscribe({
      next: (response) => {
        this.submitting.set(false);
        this.toast.success(
          this.mode === 'plan' ? 'Plan anulado' : 'Cuota anulada',
          'La operación quedó registrada en la bitácora.',
        );
        this.annulled.emit(response.data);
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
    if (error.code === 'PLAN_CUOTAS_VERSION_CONFLICTO') {
      this.formError.set(
        `${error.message} Versión actual: ${error.version_actual ?? 'desconocida'}. Cerrá el modal y recargá el plan.`,
      );
      return;
    }

    if (error.code === 'PLAN_CUOTAS_CON_PAGOS' || error.code === 'CUOTA_CON_PAGOS') {
      this.formError.set(`${error.message} Para refinanciar, anulá el plan y creá uno nuevo.`);
      return;
    }

    if (error.code === 'CUOTA_YA_ANULADA') {
      this.formError.set('La cuota ya estaba anulada. Cerrá el modal y recargá el plan.');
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
}
