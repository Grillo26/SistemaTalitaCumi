import { Component, EventEmitter, Input, OnChanges, Output, SimpleChanges, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ModalComponent } from '../../../shared/components/ui/modal/modal.component';
import { ButtonComponent } from '../../../shared/components/ui/button/button.component';
import { AlertComponent } from '../../../shared/components/ui/alert/alert.component';
import { BadgeComponent } from '../../../shared/components/ui/badge/badge.component';
import { SelectFieldComponent } from '../../../shared/components/ui/select/select-field.component';
import { TextareaDirective } from '../../../shared/components/ui/textarea/textarea.directive';
import { ToastService } from '../../../core/services/toast.service';
import { formatBs, formatFecha } from '../pagos.models';
import {
  AnulacionApiError,
  AnulacionEfecto,
  AnulacionMotivo,
  AnulacionPreview,
  AnulacionResultado,
} from './anulaciones.models';
import { AnulacionesService } from './anulaciones.service';

/**
 * Modal de anulación (08.04/RF-001, RF-010, RF-016, RNF-008).
 *
 * Carga la vista previa al abrir, muestra saldo/caja y el aviso de que no
 * devuelve dinero. Si el efecto cambia, actualiza el nuevo efecto y exige
 * confirmar de nuevo. Conserva lo digitado ante errores.
 */
@Component({
  selector: 'app-anulacion-pago-modal',
  imports: [
    FormsModule,
    ModalComponent,
    ButtonComponent,
    AlertComponent,
    BadgeComponent,
    SelectFieldComponent,
    TextareaDirective,
  ],
  templateUrl: './anulacion-pago-modal.component.html',
})
export class AnulacionPagoModalComponent implements OnChanges {
  private readonly service = inject(AnulacionesService);
  private readonly toast = inject(ToastService);

  @Input() open = false;
  @Input({ required: true }) pagoId!: number;
  @Output() closed = new EventEmitter<void>();
  @Output() annulled = new EventEmitter<AnulacionResultado>();

  readonly preview = signal<AnulacionPreview | null>(null);
  readonly loading = signal(false);
  readonly submitting = signal(false);
  readonly formError = signal<string | null>(null);
  readonly fieldErrors = signal<Record<string, string>>({});
  readonly motivoId = signal('');
  readonly observaciones = signal('');

  readonly formatBs = formatBs;
  readonly formatFecha = formatFecha;

  readonly motivosOptions = computed(() =>
    (this.preview()?.motivos ?? []).map((motivo: AnulacionMotivo) => ({
      value: String(motivo.id),
      label: motivo.nombre,
    })),
  );

  readonly motivoSeleccionado = computed<AnulacionMotivo | null>(() => {
    const id = Number(this.motivoId());
    return (this.preview()?.motivos ?? []).find((motivo) => motivo.id === id) ?? null;
  });

  readonly requiereObservaciones = computed(() => this.motivoSeleccionado()?.requiere_observacion ?? false);
  readonly efecto = computed<AnulacionEfecto | null>(() => this.preview()?.efecto ?? null);
  readonly puedeConfirmar = computed(
    () =>
      !this.submitting() &&
      !!this.preview()?.puede_anular &&
      !!this.efecto()?.efecto_hash &&
      !this.efecto()?.bloqueo,
  );

  ngOnChanges(changes: SimpleChanges): void {
    if (changes['open'] && this.open) {
      this.cargar();
    }
  }

  cargar(): void {
    this.loading.set(true);
    this.formError.set(null);
    this.fieldErrors.set({});
    this.motivoId.set('');
    this.observaciones.set('');

    this.service.preview(this.pagoId).subscribe({
      next: (response) => {
        this.preview.set(response.data);
        this.loading.set(false);
      },
      error: (error: AnulacionApiError) => {
        this.preview.set(null);
        this.loading.set(false);
        this.formError.set(error.message);
      },
    });
  }

  confirmar(): void {
    const preview = this.preview();
    const efecto = preview?.efecto;

    if (!preview?.puede_anular || !efecto?.efecto_hash || efecto.bloqueo) {
      return;
    }

    const errores: Record<string, string> = {};

    if (!this.motivoId()) {
      errores['motivo_id'] = 'Seleccioná el motivo de la anulación.';
    }

    if (this.requiereObservaciones() && this.observaciones().trim() === '') {
      errores['observaciones'] = 'Este motivo exige que detalles la causa.';
    }

    if (Object.keys(errores).length > 0) {
      this.fieldErrors.set(errores);
      return;
    }

    this.submitting.set(true);
    this.formError.set(null);
    this.fieldErrors.set({});

    this.service
      .anular(this.pagoId, {
        motivo_id: Number(this.motivoId()),
        observaciones: this.observaciones().trim() === '' ? null : this.observaciones().trim(),
        efecto_hash: efecto.efecto_hash,
      })
      .subscribe({
        next: (response) => {
          this.submitting.set(false);
          this.toast.success('Pago anulado', 'El saldo y la caja se actualizaron.');
          this.annulled.emit(response.data);
        },
        error: (error: AnulacionApiError) => {
          this.submitting.set(false);
          this.handleError(error);
        },
      });
  }

  close(): void {
    this.closed.emit();
  }

  private handleError(error: AnulacionApiError): void {
    if (error.code === 'ANULACION_EFECTO_CAMBIADO' && error.efecto) {
      this.aplicarEfecto(error.efecto, error.efecto_hash ?? error.efecto.efecto_hash ?? null);
      this.formError.set(`${error.message} Revisá el nuevo efecto y volvé a confirmar.`);
      return;
    }

    if (error.code === 'CASH_CLOSED') {
      if (error.efecto) {
        this.aplicarEfecto(error.efecto, error.efecto_hash ?? error.efecto.efecto_hash ?? null);
      }
      this.formError.set('La caja de imputación está cerrada. Reabrí la caja con autorización y volvé a intentar.');
      return;
    }

    if (error.code === 'PAGO_YA_ANULADO') {
      this.formError.set('El pago ya fue anulado por otra operación. Cerrá este modal y recargá el pago.');
      const current = this.preview();
      if (current) {
        this.preview.set({ ...current, puede_anular: false });
      }
      return;
    }

    if (error.errors) {
      const errores: Record<string, string> = {};
      Object.entries(error.errors).forEach(([campo, mensajes]) => {
        if (mensajes.length > 0) {
          errores[campo] = mensajes[0];
        }
      });
      this.fieldErrors.set(errores);
      this.formError.set(error.message);
      return;
    }

    this.formError.set(error.message);
  }

  private aplicarEfecto(efecto: AnulacionEfecto, hash: string | null): void {
    const current = this.preview();
    if (current === null) {
      return;
    }

    this.preview.set({
      ...current,
      efecto,
      efecto_hash: hash,
      puede_anular: current.puede_anular && efecto.bloqueo === null,
    });
  }
}
