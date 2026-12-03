import { Component, DestroyRef, OnInit, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { RouterModule } from '@angular/router';
import { AuthService } from '../../../../core/services/auth.service';
import { AlertComponent } from '../../../../shared/components/ui/alert/alert.component';
import { BadgeComponent, BadgeColor } from '../../../../shared/components/ui/badge/badge.component';
import { ComponentCardComponent } from '../../../../shared/components/common/component-card/component-card.component';
import { AlertaPanelResponse, AlertaRow, formatBs, formatFecha } from '../../../reportes/alertas/alertas.models';
import { AlertasService } from '../../../reportes/alertas/alertas.service';

/**
 * Resumen de alertas de próximo pago en Inicio (09.2/CA-001).
 *
 * Solo aparece con `reporte.alertas_ver`. No fuerza ninguna redirección.
 */
@Component({
  selector: 'app-alertas-widget',
  imports: [RouterModule, ComponentCardComponent, AlertComponent, BadgeComponent],
  host: { class: 'block' },
  template: `
    @if (visible()) {
      <app-component-card
        title="Alertas de próximo pago"
        desc="Vencimientos, cuotas y saldos que requieren contacto con la familia."
      >
        @if (error(); as message) {
          <app-alert variant="warning" title="No se pudieron cargar las alertas" [message]="message" />
        } @else if (loading()) {
          <p class="py-4 text-sm text-gray-500 dark:text-gray-400">Cargando alertas…</p>
        } @else if (data(); as panel) {
          <div class="grid gap-3 sm:grid-cols-3">
            <div class="rounded-xl border border-gray-200 p-3 dark:border-gray-800">
              <p class="text-xs text-gray-500 dark:text-gray-400">Vencidas</p>
              <p class="mt-1 text-xl font-semibold text-red-600 dark:text-red-400">
                {{ panel.resumen.vencidas }}
              </p>
            </div>
            <div class="rounded-xl border border-gray-200 p-3 dark:border-gray-800">
              <p class="text-xs text-gray-500 dark:text-gray-400">Por vencer</p>
              <p class="mt-1 text-xl font-semibold text-amber-600 dark:text-amber-400">
                {{ panel.resumen.por_vencer }}
              </p>
            </div>
            <div class="rounded-xl border border-gray-200 p-3 dark:border-gray-800">
              <p class="text-xs text-gray-500 dark:text-gray-400">Saldo pendiente</p>
              <p class="mt-1 text-xl font-semibold text-gray-800 dark:text-white/90">
                {{ formatBs(panel.resumen.saldo_total) }}
              </p>
            </div>
          </div>

          @if (panel.data.length === 0) {
            <p class="mt-4 text-sm text-emerald-600 dark:text-emerald-400">
              Sin alertas activas. Todo al día.
            </p>
          } @else {
            <ul class="mt-4 divide-y divide-gray-100 dark:divide-gray-800">
              @for (row of panel.data; track row.clave) {
                <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                  <div class="min-w-0">
                    <p class="truncate text-sm font-medium text-gray-800 dark:text-white/90">
                      {{ row.paciente.nombre_completo }}
                    </p>
                    <p class="truncate text-xs text-gray-500 dark:text-gray-400">
                      {{ row.concepto }} · {{ row.referencia }} · vence
                      {{ formatFecha(row.fecha_referencia) }}
                    </p>
                  </div>
                  <div class="flex items-center gap-2">
                    <app-badge [color]="color(row.estado)" variant="light" size="sm">
                      {{ row.estado_label }}
                    </app-badge>
                    <span class="text-sm font-semibold text-gray-800 dark:text-white/90">
                      {{ row.tipo_alerta === 'entidad' && row.tiene_plan ? 'Cuotas del plan' : formatBs(row.saldo) }}
                    </span>
                  </div>
                </li>
              }
            </ul>
          }

          <div class="mt-4 flex flex-wrap items-center justify-between gap-2">
            <span class="text-xs text-gray-500 dark:text-gray-400">
              {{ panel.meta.total }} alertas activas · ventana de {{ panel.ventana_dias }} días
            </span>
            <a
              routerLink="/reportes/alertas"
              class="text-sm font-medium text-brand-500 hover:text-brand-600 dark:text-brand-400"
            >
              Ver panel de alertas
            </a>
          </div>
        }
      </app-component-card>
    }
  `,
})
export class AlertasWidgetComponent implements OnInit {
  private readonly service = inject(AlertasService);
  private readonly auth = inject(AuthService);
  private readonly destroyRef = inject(DestroyRef);

  readonly visible = signal(false);
  readonly loading = signal(false);
  readonly error = signal<string | null>(null);
  readonly data = signal<AlertaPanelResponse | null>(null);

  readonly formatBs = formatBs;
  readonly formatFecha = formatFecha;

  ngOnInit(): void {
    if (!this.auth.hasPermission('reporte.alertas_ver')) {
      return;
    }

    this.visible.set(true);
    this.cargar();
  }

  color(estado: AlertaRow['estado']): BadgeColor {
    return estado === 'vencida' ? 'error' : estado === 'por_vencer' ? 'warning' : 'info';
  }

  private cargar(): void {
    this.loading.set(true);

    this.service
      .listar({ per_page: 3, page: 1 })
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (response) => {
          this.loading.set(false);
          this.data.set(response);
        },
        error: () => {
          this.loading.set(false);
          this.error.set('No se pudo consultar el panel de alertas.');
        },
      });
  }
}
