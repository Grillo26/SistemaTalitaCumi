import { Component, DestroyRef, OnInit, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { FormsModule } from '@angular/forms';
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
import { ToastService } from '../../../core/services/toast.service';
import {
  PLAN_CUOTAS_ALERTA_OPTIONS,
  PLAN_CUOTAS_ESTADO_OPTIONS,
  PlanCuotaAlerta,
  PlanCuotaCuota,
  PlanCuotaDetalle,
  PlanCuotaRow,
  PlanCuotasAbilities,
  PlanCuotasApiError,
  PlanCuotasListParams,
  PlanCuotasOpciones,
  PlanCuotasPagoResultado,
  PlanCuotasResumen,
  formatBs,
  formatFecha,
} from './planes-cuotas.models';
import { PlanCuotasService } from './planes-cuotas.service';
import { PlanCuotasFormModalComponent } from './plan-cuotas-form-modal.component';
import { PlanCuotasPagoModalComponent } from './plan-cuotas-pago-modal.component';
import { PlanCuotasAnularModalComponent } from './plan-cuotas-anular-modal.component';

const OPCIONES_INICIALES: PlanCuotasOpciones = {
  sucursales: [],
  estados: PLAN_CUOTAS_ESTADO_OPTIONS.filter((opcion) => opcion.value !== '').map((opcion) => ({
    value: opcion.value,
    label: opcion.label,
  })),
  max_cuotas: 12,
  dias_alerta: 7,
  hoy: '',
  payable_entities: false,
};

const ABILITIES_INICIALES: PlanCuotasAbilities = {
  view: false,
  create: false,
  edit: false,
  annul: false,
  annul_quota: false,
  export: false,
  register_payment: false,
  view_contact: false,
  pdf: false,
};

const RESUMEN_INICIAL: PlanCuotasResumen = {
  cantidad: 0,
  monto_total: '0.00',
  monto_pagado: '0.00',
  saldo_pendiente: '0.00',
  planes_activos: 0,
};

/**
 * Listado, detalle y alertas de planes de cuotas (08.05/RF-007, RF-008,
 * RF-009, RF-013, RF-015, RF-016).
 *
 * El PDF queda pendiente y no se muestra como acción. El enlace de WhatsApp
 * solo aparece si el usuario puede ver el contacto del tutor; nunca envía
 * mensajes automáticamente.
 */
@Component({
  selector: 'app-planes-cuotas-page',
  imports: [
    FormsModule,
    PageBreadcrumbComponent,
    ComponentCardComponent,
    AlertComponent,
    BadgeComponent,
    ButtonComponent,
    InputDirective,
    ModalComponent,
    PaginationComponent,
    SelectFieldComponent,
    PlanCuotasFormModalComponent,
    PlanCuotasPagoModalComponent,
    PlanCuotasAnularModalComponent,
    ...TABLE_IMPORTS,
  ],
  templateUrl: './planes-cuotas.page.html',
})
export class PlanesCuotasPageComponent implements OnInit {
  private readonly service = inject(PlanCuotasService);
  private readonly toast = inject(ToastService);
  private readonly destroyRef = inject(DestroyRef);

  readonly formatBs = formatBs;
  readonly formatFecha = formatFecha;
  readonly alertaOptions = PLAN_CUOTAS_ALERTA_OPTIONS;

  readonly tab = signal<'planes' | 'alertas'>('planes');
  readonly opciones = signal<PlanCuotasOpciones>(OPCIONES_INICIALES);
  readonly abilities = signal<PlanCuotasAbilities>(ABILITIES_INICIALES);

  readonly rows = signal<PlanCuotaRow[]>([]);
  readonly resumen = signal<PlanCuotasResumen>(RESUMEN_INICIAL);
  readonly loading = signal(false);
  readonly listError = signal<string | null>(null);
  readonly page = signal(1);
  readonly lastPage = signal(1);
  readonly total = signal(0);
  readonly exporting = signal(false);

  filters: { sucursal_id: string; paciente: string; estado: string } = {
    sucursal_id: '',
    paciente: '',
    estado: '',
  };

  readonly alertas = signal<PlanCuotaAlerta[]>([]);
  readonly alertasLoading = signal(false);
  readonly alertasError = signal<string | null>(null);
  readonly alertasPage = signal(1);
  readonly alertasLastPage = signal(1);
  readonly alertasTotal = signal(0);
  readonly alertasCargadas = signal(false);
  readonly diasAlerta = signal(7);

  alertasFilters: { sucursal_id: string; estado: 'todas' | 'por_vencer' | 'vencida' } = {
    sucursal_id: '',
    estado: 'todas',
  };

  readonly selected = signal<PlanCuotaDetalle | null>(null);
  readonly detailOpen = signal(false);
  readonly detailLoading = signal(false);

  readonly formOpen = signal(false);
  readonly editingPlan = signal<PlanCuotaDetalle | null>(null);

  readonly pagoOpen = signal(false);
  readonly pagoPlan = signal<PlanCuotaDetalle | null>(null);
  readonly pagoCuotaId = signal<number | null>(null);

  readonly anularOpen = signal(false);
  readonly anularMode = signal<'plan' | 'cuota'>('plan');
  readonly anularPlan = signal<PlanCuotaDetalle | null>(null);
  readonly anularCuota = signal<PlanCuotaCuota | null>(null);

  readonly sucursalOptions = computed(() => [
    { value: '', label: 'Todas las sucursales' },
    ...this.opciones().sucursales.map((sucursal) => ({
      value: String(sucursal.id),
      label: `${sucursal.codigo} · ${sucursal.nombre}`,
    })),
  ]);

  readonly estadoOptions = computed(() => [
    { value: '', label: 'Todos los estados' },
    ...this.opciones().estados.map((estado) => ({ value: estado.value, label: estado.label })),
  ]);

  ngOnInit(): void {
    this.cargarOpciones();
    this.load();
  }

  cambiarTab(tab: 'planes' | 'alertas'): void {
    this.tab.set(tab);

    if (tab === 'alertas') {
      this.loadAlertas();
    }
  }

  applyFilters(): void {
    this.page.set(1);
    this.load();
  }

  clearFilters(): void {
    this.filters = { sucursal_id: '', paciente: '', estado: '' };
    this.applyFilters();
  }

  goToPage(page: number): void {
    this.page.set(page);
    this.load();
  }

  load(): void {
    this.loading.set(true);
    this.listError.set(null);

    const params: PlanCuotasListParams = {
      ...this.filters,
      page: this.page(),
      per_page: 20,
      sort: 'created_at',
      direction: 'desc',
    };

    this.service
      .list(params)
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => {
          this.loading.set(false);
          this.rows.set(response.data);
          this.resumen.set(response.resumen);
          this.abilities.set(response.can);
          this.lastPage.set(response.meta.last_page);
          this.total.set(response.meta.total);
        },
        error: (error: PlanCuotasApiError) => {
          this.loading.set(false);
          this.listError.set(error.message);
        },
      });
  }

  loadAlertas(): void {
    this.alertasLoading.set(true);
    this.alertasError.set(null);

    this.service
      .alertas({
        ...this.alertasFilters,
        page: this.alertasPage(),
        per_page: 20,
      })
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => {
          this.alertasLoading.set(false);
          this.alertasCargadas.set(true);
          this.alertas.set(response.data);
          this.alertasLastPage.set(response.meta.last_page);
          this.alertasTotal.set(response.meta.total);
          this.diasAlerta.set(response.dias_alerta);
          this.abilities.set(response.can);
        },
        error: (error: PlanCuotasApiError) => {
          this.alertasLoading.set(false);
          this.alertasError.set(error.message);
        },
      });
  }

  applyAlertasFilters(): void {
    this.alertasPage.set(1);
    this.loadAlertas();
  }

  clearAlertasFilters(): void {
    this.alertasFilters = { sucursal_id: '', estado: 'todas' };
    this.applyAlertasFilters();
  }

  setAlertaEstado(value: string): void {
    if (value === 'todas' || value === 'por_vencer' || value === 'vencida') {
      this.alertasFilters.estado = value;
    }
  }

  goToAlertasPage(page: number): void {
    this.alertasPage.set(page);
    this.loadAlertas();
  }

  openPlan(planId: number): void {
    this.detailOpen.set(true);
    this.detailLoading.set(true);
    this.selected.set(null);

    this.service
      .show(planId)
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => {
          this.detailLoading.set(false);
          this.selected.set(response.data);
          this.abilities.set(response.can);
        },
        error: (error: PlanCuotasApiError) => {
          this.detailLoading.set(false);
          this.detailOpen.set(false);
          this.toast.error('No se pudo cargar el plan', error.message);
        },
      });
  }

  closeDetail(): void {
    this.detailOpen.set(false);
    this.selected.set(null);
  }

  abrirCrear(): void {
    this.editingPlan.set(null);
    this.formOpen.set(true);
  }

  abrirEditar(): void {
    const plan = this.selected();

    if (plan === null) {
      return;
    }

    this.detailOpen.set(false);
    this.editingPlan.set(plan);
    this.formOpen.set(true);
  }

  abrirPago(cuotaId: number | null = null): void {
    const plan = this.selected();

    if (plan === null) {
      return;
    }

    this.pagoCuotaId.set(cuotaId);
    this.pagoPlan.set(plan);
    this.pagoOpen.set(true);
  }

  abrirAnularPlan(): void {
    const plan = this.selected();

    if (plan === null) {
      return;
    }

    this.anularMode.set('plan');
    this.anularCuota.set(null);
    this.anularPlan.set(plan);
    this.anularOpen.set(true);
  }

  abrirAnularCuota(cuota: PlanCuotaCuota): void {
    const plan = this.selected();

    if (plan === null) {
      return;
    }

    this.anularMode.set('cuota');
    this.anularCuota.set(cuota);
    this.anularPlan.set(plan);
    this.anularOpen.set(true);
  }

  onPlanSaved(plan: PlanCuotaDetalle): void {
    this.formOpen.set(false);
    this.editingPlan.set(null);
    this.selected.set(plan);
    this.detailOpen.set(true);
    this.load();
    this.recargarAlertasSiCorresponde();
  }

  onPlanAnulado(plan: PlanCuotaDetalle): void {
    this.anularOpen.set(false);
    this.anularPlan.set(null);
    this.anularCuota.set(null);
    this.selected.set(plan);
    this.detailOpen.set(true);
    this.load();
    this.recargarAlertasSiCorresponde();
  }

  onPagoRegistrado(resultado: PlanCuotasPagoResultado): void {
    this.pagoOpen.set(false);
    this.pagoPlan.set(null);
    this.pagoCuotaId.set(null);
    this.selected.set(resultado.plan);
    this.detailOpen.set(true);
    this.load();
    this.recargarAlertasSiCorresponde();
  }

  cerrarForm(): void {
    this.formOpen.set(false);
    this.editingPlan.set(null);
  }

  cerrarPago(): void {
    this.pagoOpen.set(false);
    this.pagoPlan.set(null);
    this.pagoCuotaId.set(null);
  }

  cerrarAnular(): void {
    this.anularOpen.set(false);
    this.anularPlan.set(null);
    this.anularCuota.set(null);
  }

  verPlanDesdeAlerta(alerta: PlanCuotaAlerta): void {
    this.openPlan(alerta.plan_id);
  }

  exportar(): void {
    this.exporting.set(true);

    this.service
      .exportarCsv({ ...this.filters })
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (blob) => {
          this.exporting.set(false);
          const url = URL.createObjectURL(blob);
          const enlace = document.createElement('a');
          enlace.href = url;
          enlace.download = `planes_cuotas_${new Date().toISOString().slice(0, 10)}.csv`;
          enlace.click();
          URL.revokeObjectURL(url);
        },
        error: (error: PlanCuotasApiError) => {
          this.exporting.set(false);
          this.toast.error('No se pudo exportar', error.message);
        },
      });
  }

  whatsappLink(alerta: PlanCuotaAlerta): string | null {
    if (
      alerta.telefono === null ||
      alerta.telefono.trim() === '' ||
      !this.abilities().view_contact
    ) {
      return null;
    }

    let digitos = alerta.telefono.replace(/\D/g, '');

    if (digitos.length === 0) {
      return null;
    }

    if (digitos.length <= 9) {
      digitos = '591' + digitos.replace(/^0+/, '');
    }

    const mensaje = `Hola ${alerta.tutor_nombre}, le recordamos que la cuota N° ${alerta.numero} de ${alerta.paciente_nombre} (${alerta.entidad_referencia}) ${alerta.estado === 'vencida' ? 'venció' : 'vence'} el ${formatFecha(alerta.fecha_vencimiento)}. Saldo pendiente: ${formatBs(alerta.saldo)}.`;

    return `https://wa.me/${digitos}?text=${encodeURIComponent(mensaje)}`;
  }

  estadoPlanColor(estado: string): BadgeColor {
    return estado === 'activo' ? 'success' : estado === 'completado' ? 'info' : 'gray';
  }

  estadoCuotaColor(estado: string): BadgeColor {
    switch (estado) {
      case 'pagada':
        return 'success';
      case 'parcial':
      case 'por_vencer':
        return 'warning';
      case 'vencida':
        return 'error';
      case 'anulada':
        return 'gray';
      default:
        return 'info';
    }
  }

  private cargarOpciones(): void {
    this.service
      .opciones()
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => {
          this.opciones.set(response.data);
          this.abilities.set(response.can);

          if (response.data.hoy !== '') {
            this.diasAlerta.set(response.data.dias_alerta);
          }
        },
        error: () => {
          this.toast.error(
            'Configuración no disponible',
            'No se pudieron cargar las sucursales y el máximo de cuotas.',
          );
        },
      });
  }

  private recargarAlertasSiCorresponde(): void {
    if (this.alertasCargadas()) {
      this.loadAlertas();
    }
  }
}
