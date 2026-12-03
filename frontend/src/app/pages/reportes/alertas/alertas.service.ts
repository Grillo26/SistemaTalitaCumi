import { HttpClient, HttpErrorResponse, HttpParams, HttpResponse } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable, catchError, from, map, switchMap, throwError } from 'rxjs';
import { environment } from '../../../../environments/environment';
import {
  AlertaApiError,
  AlertaAtencionResponse,
  AlertaConfiguracionResponse,
  AlertaDescarga,
  AlertaPanelParams,
  AlertaPanelResponse,
  AlertaReversionResponse,
  FormatoAlerta,
} from './alertas.models';

@Injectable({ providedIn: 'root' })
export class AlertasService {
  private readonly http = inject(HttpClient);
  private readonly baseUrl = `${environment.apiUrl}/reportes/alertas`;

  listar(params: AlertaPanelParams): Observable<AlertaPanelResponse> {
    return this.http
      .get<AlertaPanelResponse>(this.baseUrl, { params: this.buildParams(params) })
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  exportar(formato: FormatoAlerta, params: AlertaPanelParams): Observable<AlertaDescarga> {
    return this.http
      .get(`${this.baseUrl}/exportar`, {
        params: this.buildParams({ ...params, formato } as AlertaPanelParams & { formato: string }),
        observe: 'response',
        responseType: 'blob',
      })
      .pipe(
        map((response: HttpResponse<Blob>) => this.toDescarga(response, formato)),
        catchError((error: unknown) => this.fail(error)),
      );
  }

  atender(payload: {
    clave: string;
    tipo_alerta: string;
    referencia_tipo: string;
    referencia_id: number;
    sucursal_id: number;
    fecha_referencia: string;
    estado: string;
    saldo: string;
    observacion?: string | null;
  }): Observable<AlertaAtencionResponse> {
    return this.http
      .post<AlertaAtencionResponse>(`${this.baseUrl}/atender`, payload)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  revertir(id: number, motivo: string): Observable<AlertaReversionResponse> {
    return this.http
      .post<AlertaReversionResponse>(`${this.baseUrl}/${id}/revertir`, {
        motivo_reversion: motivo,
      })
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  configuracion(): Observable<AlertaConfiguracionResponse> {
    return this.http
      .get<AlertaConfiguracionResponse>(`${this.baseUrl}/configuracion`)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  actualizarConfiguracion(payload: {
    dias_alerta_vencimiento: { valor: number; version: number };
    mensaje_whatsapp: { valor: string; version: number };
  }): Observable<AlertaConfiguracionResponse> {
    return this.http
      .patch<AlertaConfiguracionResponse>(`${this.baseUrl}/configuracion`, payload)
      .pipe(catchError((error: unknown) => this.fail(error)));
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

  private toDescarga(response: HttpResponse<Blob>, formato: FormatoAlerta): AlertaDescarga {
    const disposition = response.headers.get('Content-Disposition') ?? '';
    const match = /filename="?([^";]+)"?/i.exec(disposition);
    const filename = match?.[1] ?? `alertas_proximo_pago.${formato === 'pdf' ? 'pdf' : 'csv'}`;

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
            let body: Partial<AlertaApiError> & { message?: string } = {};

            try {
              body = JSON.parse(text) as Partial<AlertaApiError> & { message?: string };
            } catch {
              body = {};
            }

            return throwError(() => this.apiError(error.status, body));
          }),
        );
      }

      const body = (error.error ?? {}) as Partial<AlertaApiError> & { message?: string };

      return throwError(() => this.apiError(error.status, body));
    }

    return throwError(
      () =>
        ({
          status: 0,
          message: 'No se pudo conectar con el servidor.',
        }) satisfies AlertaApiError,
    );
  }

  private apiError(
    status: number,
    body: Partial<AlertaApiError> & { message?: string },
  ): AlertaApiError {
    return {
      status,
      message: body.message ?? 'No se pudo consultar las alertas.',
      code: body.code,
      errors: body.errors,
    };
  }
}
