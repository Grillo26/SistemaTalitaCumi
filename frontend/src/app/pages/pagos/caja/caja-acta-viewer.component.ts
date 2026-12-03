import {
  Component,
  ElementRef,
  EventEmitter,
  Input,
  OnChanges,
  OnDestroy,
  Output,
  SimpleChanges,
  ViewChild,
  inject,
  signal,
} from '@angular/core';
import { DomSanitizer, SafeResourceUrl } from '@angular/platform-browser';
import { ModalComponent } from '../../../shared/components/ui/modal/modal.component';
import { ButtonComponent } from '../../../shared/components/ui/button/button.component';
import { AlertComponent } from '../../../shared/components/ui/alert/alert.component';
import { BadgeComponent } from '../../../shared/components/ui/badge/badge.component';
import { CajaApiError, CajaCierre, PdfDescarga, formatBsCaja, formatFecha } from './caja.models';
import { CajaService } from './caja.service';

/**
 * Visor del acta de cierre (08.03/RF-009, RF-013).
 *
 * Descarga el PDF como Blob por HttpClient (el token viaja en la cabecera) y
 * revoca el object URL al cerrar. Nunca pone el token en la URL.
 */
@Component({
  selector: 'app-caja-acta-viewer',
  imports: [ModalComponent, ButtonComponent, AlertComponent, BadgeComponent],
  templateUrl: './caja-acta-viewer.component.html',
})
export class CajaActaViewerComponent implements OnChanges, OnDestroy {
  private readonly service = inject(CajaService);
  private readonly sanitizer = inject(DomSanitizer);

  @Input() open = false;
  @Input() cierre: CajaCierre | null = null;
  @Output() closed = new EventEmitter<void>();

  @ViewChild('pdfFrame') pdfFrame?: ElementRef<HTMLIFrameElement>;

  readonly loading = signal(false);
  readonly error = signal<string | null>(null);
  readonly safeUrl = signal<SafeResourceUrl | null>(null);
  readonly filename = signal('acta-caja.pdf');
  readonly reimpreso = signal(false);
  readonly formatBs = formatBsCaja;
  readonly formatFecha = formatFecha;

  private objectUrl: string | null = null;

  ngOnChanges(changes: SimpleChanges): void {
    if (changes['open'] && this.open) {
      this.cargar();
    }
  }

  ngOnDestroy(): void {
    this.revocar();
  }

  imprimir(): void {
    if (this.loading()) {
      return;
    }

    const frame = this.pdfFrame?.nativeElement;
    frame?.contentWindow?.focus();
    frame?.contentWindow?.print();
  }

  descargar(): void {
    if (this.objectUrl === null) {
      return;
    }

    const enlace = document.createElement('a');
    enlace.href = this.objectUrl;
    enlace.download = this.filename();
    enlace.click();
  }

  close(): void {
    this.revocar();
    this.closed.emit();
  }

  private cargar(): void {
    this.revocar();
    this.loading.set(true);
    this.error.set(null);
    this.reimpreso.set(false);

    const cierre = this.cierre;

    if (cierre === null) {
      this.loading.set(false);
      this.error.set('No se indicó el cierre del acta.');
      return;
    }

    const peticion = cierre.acta_original_entregada
      ? this.service.reimprimirActa(cierre.id)
      : this.service.acta(cierre.id);

    peticion.subscribe({
      next: (descarga) => this.mostrar(descarga),
      error: (error: CajaApiError) => {
        if (error.code === 'ACTA_YA_ENTREGADA') {
          this.service.reimprimirActa(cierre.id).subscribe({
            next: (descarga) => this.mostrar(descarga),
            error: (reintento: CajaApiError) => this.fallar(reintento),
          });

          return;
        }

        this.fallar(error);
      },
    });
  }

  private mostrar(descarga: PdfDescarga): void {
    this.objectUrl = URL.createObjectURL(descarga.blob);
    this.safeUrl.set(this.sanitizer.bypassSecurityTrustResourceUrl(this.objectUrl));
    this.filename.set(descarga.filename);
    this.reimpreso.set(true);
    this.loading.set(false);
  }

  private fallar(error: CajaApiError): void {
    this.loading.set(false);
    this.error.set(error.message);
  }

  private revocar(): void {
    if (this.objectUrl !== null) {
      URL.revokeObjectURL(this.objectUrl);
      this.objectUrl = null;
    }

    this.safeUrl.set(null);
  }
}
