import { HttpClient, HttpErrorResponse, HttpParams, HttpResponse } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable, catchError, from, map, switchMap, throwError } from 'rxjs';
import { environment } from '../../../../environments/environment';
import {
  IngresoApiError,
  IngresoDetalleParams,
  IngresoDetalleResponse,
  IngresoReporteParams,
  IngresoReporteResponse,
  PdfDescarga,
} from './ingresos.models';

@Injectable({ providedIn: 'root' })
export class IngresosService {
  private readonly http = inject(HttpClient);
  private readonly baseUrl = `${environment.apiUrl}/reportes/ingresos`;

  obtener(params: IngresoReporteParams): Observable<IngresoReporteResponse> {
    return this.http
      .get<IngresoReporteResponse>(this.baseUrl, { params: this.buildParams(params) })
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  detalle(params: IngresoDetalleParams): Observable<IngresoDetalleResponse> {
    return this.http
      .get<IngresoDetalleResponse>(`${this.baseUrl}/detalle`, {
        params: this.buildParams(params),
      })
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  exportar(formato: 'pdf' | 'excel', params: IngresoReporteParams): Observable<PdfDescarga> {
    return this.http
      .get(`${this.baseUrl}/exportar`, {
        params: this.buildParams({ ...params, formato }),
        observe: 'response',
        responseType: 'blob',
      })
      .pipe(
        map((response: HttpResponse<Blob>) => this.toDescarga(response, formato)),
        catchError((error: unknown) => this.fail(error)),
      );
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

  private toDescarga(response: HttpResponse<Blob>, formato: 'pdf' | 'excel'): PdfDescarga {
    const disposition = response.headers.get('Content-Disposition') ?? '';
    const match = /filename="?([^";]+)"?/i.exec(disposition);
    const filename = match?.[1] ?? `reporte_ingresos.${formato === 'pdf' ? 'pdf' : 'csv'}`;

    return {
      blob: response.body ?? new Blob(),
      filename,
    };
  }

  private fail(error: unknown): Observable<never> {
    if (error instanceof HttpErrorResponse) {
      if (error.error instanceof Blob) {
        return from(error.error.text()).pipe(
          switchMap((text) => {
            let body: Partial<IngresoApiError> & { message?: string } = {};

            try {
              body = JSON.parse(text) as Partial<IngresoApiError> & { message?: string };
            } catch {
              body = {};
            }

            return throwError(() => this.apiError(error.status, body));
          }),
        );
      }

      const body = (error.error ?? {}) as Partial<IngresoApiError> & { message?: string };

      return throwError(() => this.apiError(error.status, body));
    }

    return throwError(
      () =>
        ({
          status: 0,
          message: 'No se pudo conectar con el servidor.',
        }) satisfies IngresoApiError,
    );
  }

  private apiError(
    status: number,
    body: Partial<IngresoApiError> & { message?: string },
  ): IngresoApiError {
    return {
      status,
      message: body.message ?? 'No se pudo consultar el reporte.',
      code: body.code,
      errors: body.errors,
    };
  }
}
