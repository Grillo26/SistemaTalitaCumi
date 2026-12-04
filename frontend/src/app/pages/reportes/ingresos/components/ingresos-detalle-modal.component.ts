import {
  Component,
  DestroyRef,
  EventEmitter,
  Input,
  OnChanges,
  Output,
  SimpleChanges,
  inject,
  computed,
  signal,
} from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { AlertComponent } from '../../../../shared/components/ui/alert/alert.component';
import { BadgeComponent } from '../../../../shared/components/ui/badge/badge.component';
import { ModalComponent } from '../../../../shared/components/ui/modal/modal.component';
import { PaginationComponent } from '../../../../shared/components/ui/pagination/pagination.component';
import { SelectFieldComponent } from '../../../../shared/components/ui/select/select-field.component';
import { TABLE_IMPORTS } from '../../../../shared/components/ui/table';
import { IngresosService } from '../ingresos.service';
import {
  INGRESO_CONCEPTO_OPTIONS,
  INGRESO_ESTADO_OPTIONS,
  IngresoApiError,
  IngresoConcepto,
  IngresoDetalleParams,
  IngresoDetalleRow,
  IngresoEstado,
  IngresoMedio,
  formatBs,
  formatFecha,
} from '../ingresos.models';

@Component({
  selector: 'app-ingresos-detalle-modal',
  imports: [
    AlertComponent,
    BadgeComponent,
    ModalComponent,
    PaginationComponent,
    SelectFieldComponent,
    ...TABLE_IMPORTS,
  ],
  templateUrl: './ingresos-detalle-modal.component.html',
})
export class IngresosDetalleModalComponent implements OnChanges {
  private readonly service = inject(IngresosService);
  private readonly destroyRef = inject(DestroyRef);

  @Input() open = false;
  @Input() params: IngresoDetalleParams | null = null;
  @Input() medios: IngresoMedio[] = [];
  @Input() initialConcepto: IngresoConcepto | '' = '';
  @Output() closed = new EventEmitter<void>();

  readonly conceptoOptions = INGRESO_CONCEPTO_OPTIONS;
  readonly estadoOptions = INGRESO_ESTADO_OPTIONS;

  readonly rows = signal<IngresoDetalleRow[]>([]);
  readonly loading = signal(false);
  readonly error = signal<string | null>(null);
  readonly page = signal(1);
  readonly lastPage = signal(1);
  readonly total = signal(0);

  readonly concepto = signal<IngresoConcepto | ''>('');
  readonly medio = signal('');
  readonly estado = signal<IngresoEstado>('todos');

  readonly medioOptions = computed(() => [
    { value: '', label: 'Todos los medios' },
    ...this.medios.map((medio) => ({ value: medio.codigo, label: medio.nombre })),
  ]);

  ngOnChanges(changes: SimpleChanges): void {
    if (changes['open']?.currentValue === true) {
      this.rows.set([]);
      this.total.set(0);
      this.lastPage.set(1);
      this.concepto.set(this.initialConcepto);
      this.medio.set('');
      this.estado.set('todos');
      this.page.set(1);
      this.cargar();
      return;
    }

    if (changes['params'] && this.open && !changes['open']) {
      this.page.set(1);
      this.cargar();
    }
  }

  cargar(): void {
    const params = this.params;

    if (!params) {
      return;
    }

    this.loading.set(true);
    this.error.set(null);

    this.service
      .detalle({
        ...params,
        concepto: this.concepto(),
        medio_pago: this.medio(),
        estado: this.estado(),
        page: this.page(),
        per_page: 20,
      })
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => {
          this.loading.set(false);
          this.rows.set(response.data);
          this.lastPage.set(response.meta.last_page);
          this.total.set(response.meta.total);
        },
        error: (error: IngresoApiError) => {
          this.loading.set(false);
          this.rows.set([]);
          this.error.set(error.message);
        },
      });
  }

  cambiarConcepto(value: string): void {
    this.concepto.set(value as IngresoConcepto | '');
    this.page.set(1);
    this.cargar();
  }

  cambiarMedio(value: string): void {
    this.medio.set(value);
    this.page.set(1);
    this.cargar();
  }

  cambiarEstado(value: string): void {
    this.estado.set(value as IngresoEstado);
    this.page.set(1);
    this.cargar();
  }

  cambiarPagina(page: number): void {
    this.page.set(page);
    this.cargar();
  }

  cerrar(): void {
    this.closed.emit();
  }

  estadoColor(estado: string): 'success' | 'error' | 'gray' {
    return estado === 'vigente' ? 'success' : estado === 'anulado' ? 'error' : 'gray';
  }

  medioLabel(codigo: string): string {
    return this.medios.find((medio) => medio.codigo === codigo)?.nombre ?? codigo;
  }

  readonly formatBs = formatBs;
  readonly formatFecha = formatFecha;
}
