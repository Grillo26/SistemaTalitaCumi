import { HttpClient, HttpErrorResponse, HttpParams, HttpResponse } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable, catchError, map, throwError } from 'rxjs';
import { environment } from '../../../../environments/environment';
import {
  CajaAlerta,
  CajaApiError,
  CajaCierre,
  CajaCierreListParams,
  CajaCierreListResponse,
  CajaDiaResponse,
  CajaMotivo,
  CajaPreview,
  CajaRow,
  PdfDescarga,
} from './caja.models';

@Injectable({ providedIn: 'root' })
export class CajaService {
  private readonly http = inject(HttpClient);
  private readonly baseUrl = `${environment.apiUrl}/pagos/caja`;

  dia(sucursalId: number, fecha?: string): Observable<CajaDiaResponse> {
    let params = new HttpParams().set('sucursal_id', String(sucursalId));

    if (fecha) {
      params = params.set('fecha', fecha);
    }

    return this.http.get<CajaDiaResponse>(`${this.baseUrl}/dia`, { params })
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  abrir(payload: { sucursal_id: number; monto_inicial: string; fecha?: string }): Observable<{ data: { caja: CajaRow; reutilizada: boolean } }> {
    return this.http.post<{ data: { caja: CajaRow; reutilizada: boolean } }>(`${this.baseUrl}/abrir`, payload)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  previewCierre(sucursalId: number, fecha: string, montoContado?: string): Observable<{ data: CajaPreview }> {
    let params = new HttpParams().set('sucursal_id', String(sucursalId)).set('fecha', fecha);

    if (montoContado !== undefined && montoContado !== '') {
      params = params.set('monto_contado', montoContado);
    }

    return this.http.get<{ data: CajaPreview }>(`${this.baseUrl}/cierre/preview`, { params })
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  cerrar(payload: {
    sucursal_id: number;
    fecha: string;
    version: number;
    monto_contado: string;
    observaciones?: string;
    confirmar_diferencia?: boolean;
  }): Observable<{ data: CajaCierre }> {
    return this.http.post<{ data: CajaCierre }>(`${this.baseUrl}/cerrar`, payload)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  reabrir(payload: { sucursal_id: number; fecha: string; version: number; motivo: string }): Observable<{ data: CajaRow }> {
    return this.http.post<{ data: CajaRow }>(`${this.baseUrl}/reabrir`, payload)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  motivos(): Observable<{ data: CajaMotivo[] }> {
    return this.http.get<{ data: CajaMotivo[] }>(`${this.baseUrl}/gastos/motivos`)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  registrarGasto(payload: {
    sucursal_id: number;
    fecha: string;
    motivo_codigo: string;
    motivo: string;
    monto: string;
    comprobante?: string | null;
    clave_idempotencia: string;
  }): Observable<{ data: import('./caja.models').CajaGasto; replay: boolean }> {
    return this.http.post<{ data: import('./caja.models').CajaGasto; replay: boolean }>(`${this.baseUrl}/gastos`, payload)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  anularGasto(id: number, motivoAnulacion: string): Observable<{ data: import('./caja.models').CajaGasto }> {
    return this.http.post<{ data: import('./caja.models').CajaGasto }>(`${this.baseUrl}/gastos/${id}/anular`, {
      motivo_anulacion: motivoAnulacion,
    }).pipe(catchError((error: unknown) => this.fail(error)));
  }

  alertas(sucursalId?: number): Observable<{ data: CajaAlerta[] }> {
    let params = new HttpParams();

    if (sucursalId !== undefined) {
      params = params.set('sucursal_id', String(sucursalId));
    }

    return this.http.get<{ data: CajaAlerta[] }>(`${this.baseUrl}/alertas`, { params })
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  cierres(params: CajaCierreListParams = {}): Observable<CajaCierreListResponse> {
    return this.http.get<CajaCierreListResponse>(`${this.baseUrl}/cierres`, { params: this.buildParams(params) })
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  cierre(id: number): Observable<{ data: CajaCierre }> {
    return this.http.get<{ data: CajaCierre }>(`${this.baseUrl}/cierres/${id}`)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  acta(id: number): Observable<PdfDescarga> {
    return this.http.get(`${this.baseUrl}/cierres/${id}/acta`, {
      observe: 'response',
      responseType: 'blob',
    }).pipe(
      map((response) => this.toPdf(response)),
      catchError((error: unknown) => this.fail(error)),
    );
  }

  reimprimirActa(id: number): Observable<PdfDescarga> {
    return this.http.post(`${this.baseUrl}/cierres/${id}/acta/reimprimir`, null, {
      observe: 'response',
      responseType: 'blob',
    }).pipe(
      map((response) => this.toPdf(response)),
      catchError((error: unknown) => this.fail(error)),
    );
  }

  exportarCsv(id: number): Observable<PdfDescarga> {
    return this.http.get(`${this.baseUrl}/cierres/${id}/exportar`, {
      observe: 'response',
      responseType: 'blob',
    }).pipe(
      map((response) => this.toPdf(response)),
      catchError((error: unknown) => this.fail(error)),
    );
  }

  private toPdf(response: HttpResponse<Blob>): PdfDescarga {
    const disposition = response.headers.get('Content-Disposition') ?? '';
    const match = /filename="?([^";]+)"?/i.exec(disposition);

    return {
      blob: response.body ?? new Blob(),
      filename: match?.[1] ?? 'acta-caja.pdf',
    };
  }

  private buildParams(params: object): HttpParams {
    let httpParams = new HttpParams();

    Object.entries(params).forEach(([key, value]) => {
      if (value === null || value === undefined || value === '') {
        return;
      }

      httpParams = httpParams.set(key, String(value));
    });

    return httpParams;
  }

  private fail(error: unknown): Observable<never> {
    if (error instanceof HttpErrorResponse) {
      const body = (error.error ?? {}) as Partial<CajaApiError> & { message?: string };

      return throwError(() => ({
        status: error.status,
        message: body.message ?? 'No se pudo completar la operación de caja.',
        code: body.code,
        errors: body.errors,
        diferencia: body.diferencia,
        umbral: body.umbral,
        requiere_confirmacion: body.requiere_confirmacion,
      }) satisfies CajaApiError);
    }

    return throwError(() => ({
      status: 0,
      message: 'No se pudo conectar con el servidor.',
    }) satisfies CajaApiError);
  }
}
