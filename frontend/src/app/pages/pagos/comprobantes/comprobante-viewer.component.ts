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
  computed,
  inject,
  signal,
} from '@angular/core';
import { DomSanitizer, SafeResourceUrl } from '@angular/platform-browser';
import { forkJoin } from 'rxjs';
import { ModalComponent } from '../../../shared/components/ui/modal/modal.component';
import { ButtonComponent } from '../../../shared/components/ui/button/button.component';
import { AlertComponent } from '../../../shared/components/ui/alert/alert.component';
import { BadgeComponent } from '../../../shared/components/ui/badge/badge.component';
import { SelectFieldComponent } from '../../../shared/components/ui/select/select-field.component';
import { ToastService } from '../../../core/services/toast.service';
import {
  ComprobanteApiError,
  ComprobanteRow,
  PAPEL_OPTIONS,
  PapelComprobante,
} from './comprobantes.models';
import { ComprobantesService, PdfDescarga } from './comprobantes.service';

type ModoVisor = 'auto' | 'original' | 'reimpresion';

/**
 * Visor reutilizable de comprobantes (08.02/RF-005, RF-006).
 *
 * Descarga el PDF como Blob con el token del interceptor; nunca pone el token
 * en la URL. Mantiene el blob para reintentos locales y revoca el object URL
 * al cerrar.
 */
@Component({
  selector: 'app-comprobante-viewer',
  imports: [ModalComponent, ButtonComponent, AlertComponent, BadgeComponent, SelectFieldComponent],
  templateUrl: './comprobante-viewer.component.html',
})
export class ComprobanteViewerComponent implements OnChanges, OnDestroy {
  private readonly service = inject(ComprobantesService);
  private readonly sanitizer = inject(DomSanitizer);
  private readonly toast = inject(ToastService);

  @Input() open = false;
  @Input() comprobanteId: number | null = null;
  @Input() pagoIds: number[] = [];
  @Input() modo: ModoVisor = 'auto';
  @Output() closed = new EventEmitter<void>();

  @ViewChild('pdfFrame') pdfFrame?: ElementRef<HTMLIFrameElement>;

  readonly items = signal<ComprobanteRow[]>([]);
  readonly index = signal(0);
  readonly current = computed(() => this.items()[this.index()] ?? null);
  readonly loading = signal(false);
  readonly pdfLoading = signal(false);
  readonly error = signal<string | null>(null);
  readonly pdfError = signal<string | null>(null);
  readonly safeUrl = signal<SafeResourceUrl | null>(null);
  readonly filename = signal('comprobante.pdf');
  readonly papel = signal<PapelComprobante>('a5');
  readonly papelOptions = PAPEL_OPTIONS;

  private readonly cache = new Map<string, { url: string; filename: string }>();
  private readonly objectUrls = new Set<string>();

  ngOnChanges(changes: SimpleChanges): void {
    if (changes['open'] && this.open) {
      this.cargar();
    }
  }

  ngOnDestroy(): void {
    this.revocarTodo();
  }

  seleccionar(index: number): void {
    this.index.set(index);
    this.cargarPdf();
  }

  cambiarPapel(papel: string): void {
    this.papel.set(papel as PapelComprobante);
    this.cargarPdf();
  }

  imprimir(): void {
    if (this.pdfLoading()) {
      return;
    }

    const frame = this.pdfFrame?.nativeElement;
    frame?.contentWindow?.focus();
    frame?.contentWindow?.print();
  }

  descargar(): void {
    const current = this.current();
    const url = this.safeUrl();

    if (current === null || url === null) {
      return;
    }

    const enlace = document.createElement('a');
    enlace.href = this.cache.get(this.cacheKey(current.id))?.url ?? '';
    enlace.download = this.filename();
    enlace.click();
  }

  close(): void {
    this.revocarTodo();
    this.closed.emit();
  }

  private cargar(): void {
    this.loading.set(true);
    this.error.set(null);
    this.pdfError.set(null);
    this.safeUrl.set(null);
    this.items.set([]);
    this.index.set(0);
    this.revocarTodo();

    if (this.pagoIds.length > 0) {
      forkJoin(this.pagoIds.map((id) => this.service.porPago(id))).subscribe({
        next: (responses) => {
          const items = responses.flatMap((response) => response.data);
          this.finalizarCarga(items);
        },
        error: (error: ComprobanteApiError) => this.fallar(error),
      });

      return;
    }

    if (this.comprobanteId !== null) {
      this.service.show(this.comprobanteId).subscribe({
        next: (response) => this.finalizarCarga([response.data]),
        error: (error: ComprobanteApiError) => this.fallar(error),
      });

      return;
    }

    this.loading.set(false);
    this.error.set('No se indicó qué comprobante abrir.');
  }

  private finalizarCarga(items: ComprobanteRow[]): void {
    this.loading.set(false);

    if (items.length === 0) {
      this.error.set('No se encontró un comprobante para este pago.');
      return;
    }

    this.items.set(items);
    this.index.set(0);
    this.cargarPdf();
  }

  private cargarPdf(): void {
    const current = this.current();

    if (current === null) {
      return;
    }

    const cacheKey = this.cacheKey(current.id);
    const cached = this.cache.get(cacheKey);

    if (cached !== undefined) {
      this.safeUrl.set(this.sanitizer.bypassSecurityTrustResourceUrl(cached.url));
      this.filename.set(cached.filename);
      return;
    }

    this.pdfLoading.set(true);
    this.pdfError.set(null);
    this.safeUrl.set(null);

    const debeReimprimir = current.original_entregado || this.modo === 'reimpresion';
    const peticion = debeReimprimir
      ? this.service.reimprimir(current.id, this.papel())
      : this.service.original(current.id, this.papel());

    peticion.subscribe({
      next: (descarga) => this.mostrarPdf(current.id, descarga),
      error: (error: ComprobanteApiError) => {
        if (error.code === 'COMPROBANTE_YA_ENTREGADO') {
          this.service.reimprimir(current.id, this.papel()).subscribe({
            next: (descarga) => this.mostrarPdf(current.id, descarga),
            error: (reintento: ComprobanteApiError) => this.fallarPdf(reintento),
          });

          return;
        }

        this.fallarPdf(error);
      },
    });
  }

  private mostrarPdf(id: number, descarga: PdfDescarga): void {
    const url = URL.createObjectURL(descarga.blob);
    this.objectUrls.add(url);
    this.cache.set(this.cacheKey(id), { url, filename: descarga.filename });
    this.safeUrl.set(this.sanitizer.bypassSecurityTrustResourceUrl(url));
    this.filename.set(descarga.filename);
    this.pdfLoading.set(false);
  }

  private fallar(error: ComprobanteApiError): void {
    this.loading.set(false);
    this.error.set(error.message);
  }

  private fallarPdf(error: ComprobanteApiError): void {
    this.pdfLoading.set(false);
    this.pdfError.set(error.message);
  }

  private cacheKey(id: number): string {
    return `${id}-${this.papel()}`;
  }

  private revocarTodo(): void {
    this.objectUrls.forEach((url) => URL.revokeObjectURL(url));
    this.objectUrls.clear();
    this.cache.clear();
    this.safeUrl.set(null);
  }
}
