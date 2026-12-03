import { Component, EventEmitter, Input, Output } from '@angular/core';
import { ModalComponent } from '../../../shared/components/ui/modal/modal.component';
import { ButtonComponent } from '../../../shared/components/ui/button/button.component';
import { BadgeComponent } from '../../../shared/components/ui/badge/badge.component';
import { AlertComponent } from '../../../shared/components/ui/alert/alert.component';
import { formatBs, formatFecha } from '../pagos.models';
import { AnulacionRow, formatFechaHora } from './anulaciones.models';

/**
 * Detalle de solo lectura de una anulación (08.04/RF-012, CU-03).
 */
@Component({
  selector: 'app-anulacion-detalle-modal',
  imports: [ModalComponent, ButtonComponent, BadgeComponent, AlertComponent],
  templateUrl: './anulacion-detalle-modal.component.html',
})
export class AnulacionDetalleModalComponent {
  @Input() open = false;
  @Input() anulacion: AnulacionRow | null = null;
  @Input() canViewReceipt = false;
  @Output() closed = new EventEmitter<void>();
  @Output() verComprobante = new EventEmitter<number>();

  readonly formatBs = formatBs;
  readonly formatFecha = formatFecha;
  readonly formatFechaHora = formatFechaHora;
}
