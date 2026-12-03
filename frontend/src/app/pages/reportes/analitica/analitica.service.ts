import { HttpClient, HttpErrorResponse, HttpParams, HttpResponse } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable, catchError, from, map, switchMap, throwError } from 'rxjs';
import { environment } from '../../../../environments/environment';
import {
  AnaliticaApiError,
  AnaliticaDescarga,
  AnaliticaOpcionesResponse,
  AnaliticaParams,
  AnaliticaResponse,
  FormatoAnalitica,
} from './analitica.models';

@Injectable({ providedIn: 'root' })
export class AnaliticaService {
  private readonly http = inject(HttpClient);
  private readonly baseUrl = `${environment.apiUrl}/reportes/analitica`;

  listar(params: AnaliticaParams): Observable<AnaliticaResponse> {
    return this.http
      .get<AnaliticaResponse>(this.baseUrl, { params: this.buildParams(params) })
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  opciones(params: { sucursal_id?: number | '' } = {}): Observable<AnaliticaOpcionesResponse> {
    return this.http
      .get<AnaliticaOpcionesResponse>(`${this.baseUrl}/opciones`, {
        params: this.buildParams(params),
      })
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  exportar(formato: FormatoAnalitica, params: AnaliticaParams): Observable<AnaliticaDescarga> {
    return this.http
      .get(`${this.baseUrl}/exportar`, {
        params: this.buildParams({ ...params, formato } as AnaliticaParams & { formato: string }),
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

      if (typeof value === 'boolean') {
        httpParams = httpParams.set(key, value ? '1' : '0');
        return;
      }

      httpParams = httpParams.set(key, String(value));
    });

    return httpParams;
  }

  private toDescarga(response: HttpResponse<Blob>, formato: FormatoAnalitica): AnaliticaDescarga {
    const disposition = response.headers.get('Content-Disposition') ?? '';
    const match = /filename="?([^";]+)"?/i.exec(disposition);
    const filename = match?.[1] ?? `reporte_analitica.${formato === 'pdf' ? 'pdf' : 'csv'}`;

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
            let body: Partial<AnaliticaApiError> & { message?: string } = {};

            try {
              body = JSON.parse(text) as Partial<AnaliticaApiError> & { message?: string };
            } catch {
              body = {};
            }

            return throwError(() => this.apiError(error.status, body));
          }),
        );
      }

      const body = (error.error ?? {}) as Partial<AnaliticaApiError> & { message?: string };

      return throwError(() => this.apiError(error.status, body));
    }

    return throwError(
      () =>
        ({
          status: 0,
          message: 'No se pudo conectar con el servidor.',
        }) satisfies AnaliticaApiError,
    );
  }

  private apiError(
    status: number,
    body: Partial<AnaliticaApiError> & { message?: string },
  ): AnaliticaApiError {
    return {
      status,
      message: body.message ?? 'No se pudo consultar el reporte analítico.',
      code: body.code,
      errors: body.errors,
    };
  }
}
