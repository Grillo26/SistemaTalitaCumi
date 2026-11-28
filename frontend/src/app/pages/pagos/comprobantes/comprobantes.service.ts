import { HttpClient, HttpErrorResponse, HttpParams, HttpResponse } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable, catchError, map, throwError } from 'rxjs';
import { environment } from '../../../../environments/environment';
import {
  ComprobanteApiError,
  ComprobanteListParams,
  ComprobanteListResponse,
  ComprobanteRow,
  PapelComprobante,
} from './comprobantes.models';

export interface PdfDescarga {
  blob: Blob;
  filename: string;
}

@Injectable({ providedIn: 'root' })
export class ComprobantesService {
  private readonly http = inject(HttpClient);
  private readonly baseUrl = `${environment.apiUrl}/pagos/comprobantes`;

  list(params: ComprobanteListParams = {}): Observable<ComprobanteListResponse> {
    return this.http
      .get<ComprobanteListResponse>(this.baseUrl, { params: this.buildParams(params) })
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  buscar(numero: string): Observable<{ data: ComprobanteRow[] }> {
    return this.http
      .get<{ data: ComprobanteRow[] }>(`${this.baseUrl}/buscar`, {
        params: new HttpParams().set('numero', numero),
      })
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  porPago(pagoId: number): Observable<{ data: ComprobanteRow[] }> {
    return this.http
      .get<{ data: ComprobanteRow[] }>(`${this.baseUrl}/por-pago/${pagoId}`)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  show(id: number): Observable<{ data: ComprobanteRow }> {
    return this.http
      .get<{ data: ComprobanteRow }>(`${this.baseUrl}/${id}`)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  original(id: number, papel: PapelComprobante): Observable<PdfDescarga> {
    return this.http
      .get(`${this.baseUrl}/${id}/pdf`, {
        params: new HttpParams().set('papel', papel),
        observe: 'response',
        responseType: 'blob',
      })
      .pipe(
        map((response) => this.toPdf(response)),
        catchError((error: unknown) => this.fail(error)),
      );
  }

  reimprimir(id: number, papel: PapelComprobante): Observable<PdfDescarga> {
    return this.http
      .post(`${this.baseUrl}/${id}/reimprimir`, null, {
        params: new HttpParams().set('papel', papel),
        observe: 'response',
        responseType: 'blob',
      })
      .pipe(
        map((response) => this.toPdf(response)),
        catchError((error: unknown) => this.fail(error)),
      );
  }

  private toPdf(response: HttpResponse<Blob>): PdfDescarga {
    const disposition = response.headers.get('Content-Disposition') ?? '';
    const match = /filename="?([^";]+)"?/i.exec(disposition);

    return {
      blob: response.body ?? new Blob(),
      filename: match?.[1] ?? 'comprobante.pdf',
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
      const body = (error.error ?? {}) as Partial<ComprobanteApiError> & { message?: string };

      return throwError(
        () =>
          ({
            status: error.status,
            message: body.message ?? 'No se pudo completar la operación.',
            code: body.code,
            errors: body.errors,
          }) satisfies ComprobanteApiError,
      );
    }

    return throwError(
      () => ({ status: 0, message: 'No se pudo conectar con el servidor.' }) satisfies ComprobanteApiError,
    );
  }
}
