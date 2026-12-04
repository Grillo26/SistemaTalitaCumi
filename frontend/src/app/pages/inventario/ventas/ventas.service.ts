import { HttpClient, HttpErrorResponse, HttpParams, HttpResponse } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable, catchError, map, throwError } from 'rxjs';
import { environment } from '../../../../environments/environment';
import {
  VentaAnulacionPayload,
  VentaAnulacionPreviewResponse,
  VentaAnulacionResultadoResponse,
  VentaApiError,
  VentaCreatePayload,
  VentaDescarga,
  VentaFormatoExport,
  VentaListParams,
  VentaListResponse,
  VentaOpcionesResponse,
  VentaSingleResponse,
  VentaTutorOpcion,
} from './ventas.models';

@Injectable({ providedIn: 'root' })
export class VentasService {
  private readonly http = inject(HttpClient);
  private readonly baseUrl = `${environment.apiUrl}/inventario/ventas`;

  listar(params: VentaListParams): Observable<VentaListResponse> {
    return this.http
      .get<VentaListResponse>(this.baseUrl, { params: this.buildParams(params) })
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  opciones(): Observable<VentaOpcionesResponse> {
    return this.http
      .get<VentaOpcionesResponse>(`${this.baseUrl}/opciones`)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  ver(id: number): Observable<VentaSingleResponse> {
    return this.http
      .get<VentaSingleResponse>(`${this.baseUrl}/${id}`)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  crear(payload: VentaCreatePayload): Observable<VentaSingleResponse> {
    return this.http
      .post<VentaSingleResponse>(this.baseUrl, payload)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  tutoresPaciente(pacienteId: number): Observable<{ data: VentaTutorOpcion[] }> {
    return this.http
      .get<{ data: VentaTutorOpcion[] }>(
        `${environment.apiUrl}/pacientes/pacientes/${pacienteId}/tutores`,
      )
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  previewAnulacion(ventaId: number): Observable<VentaAnulacionPreviewResponse> {
    return this.http
      .get<VentaAnulacionPreviewResponse>(`${this.baseUrl}/${ventaId}/anulacion`)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  anular(
    ventaId: number,
    payload: VentaAnulacionPayload,
  ): Observable<VentaAnulacionResultadoResponse> {
    return this.http
      .post<VentaAnulacionResultadoResponse>(`${this.baseUrl}/${ventaId}/anulacion`, payload)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  exportar(
    formato: VentaFormatoExport,
    params: VentaListParams,
  ): Observable<VentaDescarga> {
    return this.http
      .get(`${this.baseUrl}/exportar`, {
        params: this.buildParams({ ...params, formato } as VentaListParams & { formato: VentaFormatoExport }),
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

  private toDescarga(response: HttpResponse<Blob>, formato: VentaFormatoExport): VentaDescarga {
    const disposition = response.headers.get('Content-Disposition') ?? '';
    const match = /filename="?([^";]+)"?/i.exec(disposition);
    const filename = match?.[1] ?? `ventas_materiales.${formato === 'pdf' ? 'pdf' : 'csv'}`;

    return {
      blob: response.body ?? new Blob(),
      filename,
    };
  }

  private fail(error: unknown): Observable<never> {
    if (error instanceof HttpErrorResponse) {
      if (error.error instanceof Blob) {
        return new Observable<never>((subscriber) => {
          error.error
            .text()
            .then((text: string) => {
              let body: Partial<VentaApiError> = {};

              try {
                body = JSON.parse(text) as Partial<VentaApiError>;
              } catch {
                body = {};
              }

              subscriber.error(this.apiError(error.status, body));
            })
            .catch(() => subscriber.error(this.apiError(error.status, {})));
        });
      }

      const body = (error.error ?? {}) as Partial<VentaApiError>;

      return throwError(() => this.apiError(error.status, body));
    }

    return throwError(
      () =>
        ({
          status: 0,
          message: 'No se pudo conectar con el servidor.',
        }) satisfies VentaApiError,
    );
  }

  private apiError(status: number, body: Partial<VentaApiError>): VentaApiError {
    return {
      status,
      message: body.message ?? 'No se pudo completar la operación de ventas.',
      code: body.code,
      errors: body.errors,
    };
  }
}
