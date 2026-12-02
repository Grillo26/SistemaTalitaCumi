import { HttpClient, HttpErrorResponse, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable, catchError, throwError } from 'rxjs';
import { environment } from '../../../../environments/environment';
import {
  AnulacionAbilities,
  AnulacionApiError,
  AnulacionListParams,
  AnulacionListResponse,
  AnulacionOpciones,
  AnulacionPagoPayload,
  AnulacionPreview,
  AnulacionResultado,
} from './anulaciones.models';

@Injectable({ providedIn: 'root' })
export class AnulacionesService {
  private readonly http = inject(HttpClient);
  private readonly baseUrl = `${environment.apiUrl}/pagos`;

  preview(pagoId: number): Observable<{ data: AnulacionPreview; can: AnulacionAbilities }> {
    return this.http
      .get<{ data: AnulacionPreview; can: AnulacionAbilities }>(`${this.baseUrl}/${pagoId}/anulacion`)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  anular(
    pagoId: number,
    payload: AnulacionPagoPayload,
  ): Observable<{ data: AnulacionResultado; can: AnulacionAbilities }> {
    return this.http
      .post<{ data: AnulacionResultado; can: AnulacionAbilities }>(
        `${this.baseUrl}/${pagoId}/anulacion`,
        payload,
      )
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  list(params: AnulacionListParams = {}): Observable<AnulacionListResponse> {
    return this.http
      .get<AnulacionListResponse>(`${this.baseUrl}/anulaciones`, { params: this.buildParams(params) })
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  opciones(): Observable<{ data: AnulacionOpciones; can: AnulacionAbilities }> {
    return this.http
      .get<{ data: AnulacionOpciones; can: AnulacionAbilities }>(`${this.baseUrl}/anulaciones/opciones`)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  exportarCsv(params: AnulacionListParams = {}): Observable<Blob> {
    return this.http
      .get(`${this.baseUrl}/anulaciones/exportar`, {
        params: this.buildParams(params),
        responseType: 'blob',
      })
      .pipe(catchError((error: unknown) => this.fail(error)));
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
      const body = (error.error ?? {}) as Partial<AnulacionApiError> & { message?: string };

      return throwError(
        () =>
          ({
            status: error.status,
            message: body.message ?? 'No se pudo completar la operación.',
            code: body.code,
            errors: body.errors,
            efecto: body.efecto,
            efecto_hash: body.efecto_hash,
            anulacion: body.anulacion,
          }) satisfies AnulacionApiError,
      );
    }

    return throwError(
      () => ({ status: 0, message: 'No se pudo conectar con el servidor.' }) satisfies AnulacionApiError,
    );
  }
}
