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
import { BadgeComponent } from '../../../shared/components/ui/badge/badge.component';
import { InputDirective } from '../../../shared/components/ui/input/input.directive';
import { TABLE_IMPORTS } from '../../../shared/components/ui/table';
import { InscripcionDateInputComponent } from '../../inscripciones-atenciones/salas-grupales/inscripcion-date-input.component';
import { ToastService } from '../../../core/services/toast.service';
import {
  EntidadPagable,
  MONTO_PATTERN,
  PLAN_CUOTAS_TIPO_ENTIDAD_LABEL,
  PlanCuotaDetalle,
  PlanCuotasApiError,
  PlanCuotasCuotaDraft,
  distribuirMonto,
  formatBs,
  formatFecha,
  redondearMonto,
  sumarMeses,
  sumarMontos,
} from './planes-cuotas.models';
import { PlanCuotasService } from './planes-cuotas.service';

/**
 * Alta y edición de un plan de cuotas (08.05/RF-001, RF-002, RF-003, RF-012,
 * RN-002, RN-006, CA-001, CA-002, CA-007).
 *
 * En alta se busca la entidad pagable y se toma su saldo vigente. En edición
 * la entidad es fija y solo se reemplazan las cuotas. La suma se valida
 * contra el saldo antes de enviar; el backend vuelve a validar.
 */
@Component({
  selector: 'app-plan-cuotas-form-modal',
  imports: [
    FormsModule,
    ModalComponent,
    ButtonComponent,
    AlertComponent,
    BadgeComponent,
    InputDirective,
    InscripcionDateInputComponent,
    ...TABLE_IMPORTS,
  ],
  templateUrl: './plan-cuotas-form-modal.component.html',
})
export class PlanCuotasFormModalComponent implements OnChanges {
  private readonly service = inject(PlanCuotasService);
  private readonly toast = inject(ToastService);

  @Input() open = false;
  @Input() plan: PlanCuotaDetalle | null = null;
  @Input() maxCuotas = 12;
  @Input() payableEntities = true;
  @Input() hoy = '';
  @Output() closed = new EventEmitter<void>();
  @Output() saved = new EventEmitter<PlanCuotaDetalle>();

  readonly buscando = signal(false);
  readonly resultados = signal<EntidadPagable[]>([]);
  readonly searchError = signal<string | null>(null);
  readonly entidad = signal<EntidadPagable | null>(null);
  readonly saldoEntidad = signal<string | null>(null);
  readonly cargandoSaldo = signal(false);
  readonly cuotas = signal<PlanCuotasCuotaDraft[]>([]);
  readonly cantidad = signal(2);
  readonly primeraFecha = signal('');
  readonly submitting = signal(false);
  readonly formError = signal<string | null>(null);
  readonly saldoAviso = signal<string | null>(null);

  readonly formatBs = formatBs;
  readonly formatFecha = formatFecha;
  readonly tipoEntidadLabel = PLAN_CUOTAS_TIPO_ENTIDAD_LABEL;

  busqueda = '';

  get esEdicion(): boolean {
    return this.plan !== null;
  }

  readonly suma = computed(() => sumarMontos(this.cuotas().map((cuota) => cuota.monto)));
  readonly saldoNumero = computed(() => Number(this.saldoEntidad() ?? '0'));
  readonly diferencia = computed(() => redondearMonto(this.saldoNumero() - this.suma()));
  readonly sumasCoinciden = computed(
    () => Math.round(this.suma() * 100) === Math.round(this.saldoNumero() * 100),
  );
  readonly puedeGuardar = computed(
    () =>
      !this.submitting() &&
      this.entidad() !== null &&
      this.saldoEntidad() !== null &&
      Number(this.saldoEntidad()) > 0 &&
      this.cuotas().length >= 1 &&
      this.cuotas().length <= this.maxCuotas &&
      this.sumasCoinciden() &&
      !this.cargandoSaldo(),
  );

  ngOnChanges(changes: SimpleChanges): void {
    if (changes['open'] && this.open) {
      this.iniciar();
    }
  }

  iniciar(): void {
    this.formError.set(null);
    this.searchError.set(null);
    this.saldoAviso.set(null);
    this.busqueda = '';
    this.resultados.set([]);
    this.saldoEntidad.set(null);
    this.cargandoSaldo.set(false);

    const fechaBase = sumarMeses(this.hoy || new Date().toISOString().slice(0, 10), 1);
    this.primeraFecha.set(fechaBase);

    if (this.plan !== null) {
      this.entidad.set(this.entidadDesdePlan(this.plan));
      this.cargarSaldo(this.plan.tipo_entidad, this.plan.entidad_id);
      const vigentes = this.plan.cuotas.filter((cuota) => cuota.estado !== 'anulada');

      if (vigentes.length > 0) {
        this.cuotas.set(
          vigentes.map((cuota) => ({
            monto: cuota.monto,
            fecha_vencimiento: cuota.fecha_vencimiento,
          })),
        );
        this.cantidad.set(vigentes.length);
        this.primeraFecha.set(vigentes[0].fecha_vencimiento);
      } else {
        this.cantidad.set(1);
        this.cuotas.set([{ monto: '', fecha_vencimiento: fechaBase }]);
      }

      return;
    }

    this.entidad.set(null);
    this.cantidad.set(2);
    this.cuotas.set([]);
  }

  buscar(): void {
    const termino = this.busqueda.trim();

    if (termino.length < 2) {
      this.searchError.set('Ingresá al menos dos caracteres del nombre del paciente.');
      return;
    }

    this.buscando.set(true);
    this.searchError.set(null);

    this.service.buscarEntidades(termino).subscribe({
      next: (response) => {
        this.buscando.set(false);
        this.resultados.set(
          response.data.filter(
            (entidad) => entidad.tipo === 'inscripcion_sala' || entidad.tipo === 'paquete_sesiones',
          ),
        );

        if (this.resultados().length === 0) {
          this.searchError.set('No se encontraron inscripciones o paquetes para ese paciente.');
        }
      },
      error: (error: PlanCuotasApiError) => {
        this.buscando.set(false);
        this.resultados.set([]);
        this.searchError.set(error.message);
      },
    });
  }

  seleccionarEntidad(entidad: EntidadPagable): void {
    this.entidad.set(entidad);
    this.resultados.set([]);
    this.formError.set(null);
    this.saldoAviso.set(null);
    this.saldoEntidad.set(null);
    this.cargarSaldo(entidad.tipo, entidad.id);
  }

  generar(): void {
    const saldo = Number(this.saldoEntidad() ?? '0');
    const cantidad = Math.min(Math.max(Math.trunc(this.cantidad()), 1), this.maxCuotas);

    if (saldo <= 0) {
      this.formError.set('No hay saldo pendiente para distribuir en cuotas.');
      return;
    }

    this.formError.set(null);
    const montos = distribuirMonto(saldo, cantidad);
    const primera = this.primeraFecha() || sumarMeses(this.hoy, 1);

    this.cantidad.set(cantidad);
    this.primeraFecha.set(primera);
    this.cuotas.set(
      montos.map((monto, indice) => ({
        monto,
        fecha_vencimiento: sumarMeses(primera, indice),
      })),
    );
  }

  agregarCuota(): void {
    if (this.cuotas().length >= this.maxCuotas) {
      return;
    }

    const fecha = sumarMeses(
      this.primeraFecha() || this.hoy || new Date().toISOString().slice(0, 10),
      this.cuotas().length,
    );
    this.cuotas.set([...this.cuotas(), { monto: '0.00', fecha_vencimiento: fecha }]);
    this.cantidad.set(this.cuotas().length);
  }

  quitarCuota(indice: number): void {
    this.cuotas.set(this.cuotas().filter((_cuota, posicion) => posicion !== indice));
    this.cantidad.set(this.cuotas().length);
  }

  actualizarMonto(indice: number, monto: string): void {
    this.cuotas.set(
      this.cuotas().map((cuota, posicion) => (posicion === indice ? { ...cuota, monto } : cuota)),
    );
  }

  actualizarFecha(indice: number, fecha: string): void {
    this.cuotas.set(
      this.cuotas().map((cuota, posicion) =>
        posicion === indice ? { ...cuota, fecha_vencimiento: fecha } : cuota,
      ),
    );
  }

  guardar(): void {
    this.formError.set(null);

    const entidad = this.entidad();

    if (entidad === null) {
      this.formError.set('Seleccioná la inscripción o paquete al que pertenece el plan.');
      return;
    }

    if (this.saldoEntidad() === null) {
      this.formError.set('No se pudo obtener el saldo pendiente de la entidad.');
      return;
    }

    if (!this.sumasCoinciden()) {
      this.formError.set(
        `La suma de las cuotas (${formatBs(this.suma())}) debe coincidir con el saldo pendiente (${formatBs(this.saldoEntidad() ?? '0')}).`,
      );
      return;
    }

    const invalida = this.cuotas().find(
      (cuota) => MONTO_PATTERN.test(cuota.monto.trim()) === false || Number(cuota.monto) <= 0,
    );

    if (invalida !== undefined) {
      this.formError.set('Cada cuota debe tener un monto mayor a cero con máximo dos decimales.');
      return;
    }

    if (this.cuotas().some((cuota) => !cuota.fecha_vencimiento)) {
      this.formError.set('Cada cuota debe tener una fecha de vencimiento.');
      return;
    }

    this.submitting.set(true);
    const cuotas = this.cuotas().map((cuota) => ({
      monto: redondearMonto(Number(cuota.monto)),
      fecha_vencimiento: cuota.fecha_vencimiento,
    }));

    const peticion =
      this.plan === null
        ? this.service.crear({
            tipo_entidad: entidad.tipo,
            entidad_id: entidad.id,
            cuotas,
          })
        : this.service.actualizar(this.plan.id, {
            version: this.plan.version,
            cuotas,
          });

    peticion.subscribe({
      next: (response) => {
        this.submitting.set(false);
        this.toast.success(
          this.plan === null ? 'Plan creado' : 'Plan actualizado',
          'Las cuotas y el saldo quedaron registrados.',
        );
        this.saved.emit(response.data);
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
    if (error.code === 'PLAN_CUOTAS_SUMA_INVALIDA') {
      if (error.saldo !== undefined) {
        this.saldoEntidad.set(error.saldo);
      }
      this.formError.set(
        `${error.message} La suma enviada fue ${formatBs(error.suma ?? '0')} y el saldo vigente es ${formatBs(error.saldo ?? '0')} (diferencia ${formatBs(error.diferencia ?? '0')}). Actualizá los montos.`,
      );
      return;
    }

    if (error.code === 'PLAN_CUOTAS_YA_EXISTE') {
      this.formError.set(
        `${error.message}${error.plan_cuotas_id ? ` Plan activo: #${error.plan_cuotas_id}.` : ''}`,
      );
      return;
    }

    if (error.code === 'PLAN_CUOTAS_VERSION_CONFLICTO') {
      this.formError.set(
        `${error.message} Versión actual: ${error.version_actual ?? 'desconocida'}. Cerrá y volvé a abrir el plan.`,
      );
      return;
    }

    if (error.code === 'PLAN_CUOTAS_CON_PAGOS') {
      this.formError.set(`${error.message} Anulá el plan y creá uno nuevo para refinanciar.`);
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

  private cargarSaldo(tipo: string, entidadId: number): void {
    this.cargandoSaldo.set(true);
    this.saldoAviso.set(null);

    this.service.historial(tipo, entidadId).subscribe({
      next: (response) => {
        this.cargandoSaldo.set(false);
        this.saldoEntidad.set(response.data.saldo);

        if (Number(response.data.saldo) <= 0) {
          this.saldoAviso.set('La entidad no tiene saldo pendiente; no se puede crear un plan.');
        }
      },
      error: (error: PlanCuotasApiError) => {
        this.cargandoSaldo.set(false);
        this.saldoEntidad.set(null);
        this.formError.set(`No se pudo obtener el saldo de la entidad. ${error.message}`);
      },
    });
  }

  private entidadDesdePlan(plan: PlanCuotaDetalle): EntidadPagable {
    return {
      tipo: plan.tipo_entidad,
      tipo_label: this.tipoEntidadLabel[plan.tipo_entidad] ?? plan.tipo_entidad,
      id: plan.entidad_id,
      sucursal_id: plan.sucursal_id,
      sucursal_codigo: plan.sucursal_codigo,
      sucursal_nombre: plan.sucursal_nombre,
      paciente_id: plan.paciente_id,
      paciente_nombre: plan.paciente_nombre,
      referencia: plan.entidad_referencia,
      estado: 'activo',
      monto_esperado: plan.monto_total,
      tutor_sugerido_id: plan.tutor_id,
      tutor_sugerido_nombre: plan.tutor_nombre,
      periodo: null,
    };
  }
}
