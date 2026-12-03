import { HttpClient, HttpErrorResponse, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable, catchError, throwError } from 'rxjs';
import { environment } from '../../../../environments/environment';
import {
  EntidadPagable,
  HistorialEntidad,
  PlanCuotasAlertasParams,
  PlanCuotasAlertasResponse,
  PlanCuotasAbilities,
  PlanCuotasAnularPayload,
  PlanCuotasApiError,
  PlanCuotasActualizarPayload,
  PlanCuotasCrearPayload,
  PlanCuotasDetalleResponse,
  PlanCuotasListParams,
  PlanCuotasListadoResponse,
  PlanCuotasOpciones,
  PlanCuotasPagoPayload,
  PlanCuotasPagoResultado,
} from './planes-cuotas.models';

@Injectable({ providedIn: 'root' })
export class PlanCuotasService {
  private readonly http = inject(HttpClient);
  private readonly baseUrl = `${environment.apiUrl}/pagos`;

  list(params: PlanCuotasListParams = {}): Observable<PlanCuotasListadoResponse> {
    return this.http
      .get<PlanCuotasListadoResponse>(`${this.baseUrl}/planes-cuotas`, {
        params: this.buildParams(params),
      })
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  show(id: number): Observable<PlanCuotasDetalleResponse> {
    return this.http
      .get<PlanCuotasDetalleResponse>(`${this.baseUrl}/planes-cuotas/${id}`)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  opciones(): Observable<{ data: PlanCuotasOpciones; can: PlanCuotasAbilities }> {
    return this.http
      .get<{ data: PlanCuotasOpciones; can: PlanCuotasAbilities }>(
        `${this.baseUrl}/planes-cuotas/opciones`,
      )
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  alertas(params: PlanCuotasAlertasParams = {}): Observable<PlanCuotasAlertasResponse> {
    return this.http
      .get<PlanCuotasAlertasResponse>(`${this.baseUrl}/planes-cuotas/alertas`, {
        params: this.buildParams(params),
      })
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  crear(payload: PlanCuotasCrearPayload): Observable<PlanCuotasDetalleResponse> {
    return this.http
      .post<PlanCuotasDetalleResponse>(`${this.baseUrl}/planes-cuotas`, payload)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  actualizar(
    id: number,
    payload: PlanCuotasActualizarPayload,
  ): Observable<PlanCuotasDetalleResponse> {
    return this.http
      .patch<PlanCuotasDetalleResponse>(`${this.baseUrl}/planes-cuotas/${id}`, payload)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  anular(id: number, payload: PlanCuotasAnularPayload): Observable<PlanCuotasDetalleResponse> {
    return this.http
      .post<PlanCuotasDetalleResponse>(`${this.baseUrl}/planes-cuotas/${id}/anular`, payload)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  anularCuota(
    planId: number,
    cuotaId: number,
    payload: PlanCuotasAnularPayload,
  ): Observable<PlanCuotasDetalleResponse> {
    return this.http
      .post<PlanCuotasDetalleResponse>(
        `${this.baseUrl}/planes-cuotas/${planId}/cuotas/${cuotaId}/anular`,
        payload,
      )
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  pagar(
    planId: number,
    payload: PlanCuotasPagoPayload,
  ): Observable<{ data: PlanCuotasPagoResultado }> {
    return this.http
      .post<{ data: PlanCuotasPagoResultado }>(
        `${this.baseUrl}/planes-cuotas/${planId}/pagos`,
        payload,
      )
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  exportarCsv(params: PlanCuotasListParams = {}): Observable<Blob> {
    return this.http
      .get(`${this.baseUrl}/planes-cuotas/exportar`, {
        params: this.buildParams(params),
        responseType: 'blob',
      })
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  buscarEntidades(q: string): Observable<{ data: EntidadPagable[] }> {
    return this.http
      .get<{ data: EntidadPagable[] }>(`${this.baseUrl}/buscar-entidades`, {
        params: new HttpParams().set('q', q),
      })
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  historial(tipo: string, id: number): Observable<{ data: HistorialEntidad }> {
    return this.http
      .get<{ data: HistorialEntidad }>(`${this.baseUrl}/entidades/${tipo}/${id}/historial`)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  medios(): Observable<{ data: { medios: { codigo: string; nombre: string }[] } }> {
    return this.http
      .get<{ data: { medios: { codigo: string; nombre: string }[] } }>(`${this.baseUrl}/opciones`)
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
      const body = (error.error ?? {}) as Partial<PlanCuotasApiError> & { message?: string };

      return throwError(
        () =>
          ({
            status: error.status,
            message: body.message ?? 'No se pudo completar la operación.',
            code: body.code,
            errors: body.errors,
            suma: body.suma,
            saldo: body.saldo,
            diferencia: body.diferencia,
            disponible: body.disponible,
            version_actual: body.version_actual,
            plan_cuotas_id: body.plan_cuotas_id,
            maximo: body.maximo,
          }) satisfies PlanCuotasApiError,
      );
    }

    return throwError(
      () =>
        ({
          status: 0,
          message: 'No se pudo conectar con el servidor.',
        }) satisfies PlanCuotasApiError,
    );
  }
}
