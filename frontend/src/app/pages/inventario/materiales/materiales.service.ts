import { HttpClient, HttpErrorResponse, HttpParams, HttpResponse } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable, catchError, from, map, switchMap, throwError } from 'rxjs';
import { environment } from '../../../../environments/environment';
import {
  CategoriaMaterialCreatePayload,
  CategoriaMaterialListParams,
  CategoriaMaterialListResponse,
  CategoriaMaterialSingleResponse,
  CategoriaMaterialStatusPayload,
  CategoriaMaterialUpdatePayload,
  FormatoExport,
  MaterialApiError,
  MaterialCreatePayload,
  MaterialDescarga,
  MaterialListParams,
  MaterialListResponse,
  MaterialOpcionesResponse,
  MaterialSingleResponse,
  MaterialStatusPayload,
  MaterialUpdatePayload,
  MovimientoListResponse,
  PrecioListResponse,
  PrecioMaterialResponse,
  PrecioPayload,
  StockMaterialResponse,
  StockPayload,
} from './materiales.models';

@Injectable({ providedIn: 'root' })
export class MaterialesService {
  private readonly http = inject(HttpClient);
  private readonly baseUrl = `${environment.apiUrl}/inventario/materiales`;

  listar(params: MaterialListParams): Observable<MaterialListResponse> {
    return this.http
      .get<MaterialListResponse>(this.baseUrl, { params: this.buildParams(params) })
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  opciones(): Observable<MaterialOpcionesResponse> {
    return this.http
      .get<MaterialOpcionesResponse>(`${this.baseUrl}/opciones`)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  ver(id: number): Observable<MaterialSingleResponse> {
    return this.http
      .get<MaterialSingleResponse>(`${this.baseUrl}/${id}`)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  precios(id: number, params: { page?: number; per_page?: number } = {}): Observable<PrecioListResponse> {
    return this.http
      .get<PrecioListResponse>(`${this.baseUrl}/${id}/precios`, {
        params: this.buildParams(params),
      })
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  movimientos(
    id: number,
    params: { sucursal_id?: number | ''; page?: number; per_page?: number } = {},
  ): Observable<MovimientoListResponse> {
    return this.http
      .get<MovimientoListResponse>(`${this.baseUrl}/${id}/stock/movimientos`, {
        params: this.buildParams(params),
      })
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  crear(payload: MaterialCreatePayload): Observable<MaterialSingleResponse> {
    return this.http
      .post<MaterialSingleResponse>(this.baseUrl, payload)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  actualizar(id: number, payload: MaterialUpdatePayload): Observable<MaterialSingleResponse> {
    return this.http
      .patch<MaterialSingleResponse>(`${this.baseUrl}/${id}`, payload)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  actualizarPrecio(id: number, payload: PrecioPayload): Observable<PrecioMaterialResponse> {
    return this.http
      .post<PrecioMaterialResponse>(`${this.baseUrl}/${id}/precio`, payload)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  ajustarStock(id: number, payload: StockPayload): Observable<StockMaterialResponse> {
    return this.http
      .post<StockMaterialResponse>(`${this.baseUrl}/${id}/stock`, payload)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  activar(id: number, payload: MaterialStatusPayload): Observable<MaterialSingleResponse> {
    return this.http
      .post<MaterialSingleResponse>(`${this.baseUrl}/${id}/activar`, payload)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  desactivar(id: number, payload: MaterialStatusPayload): Observable<MaterialSingleResponse> {
    return this.http
      .post<MaterialSingleResponse>(`${this.baseUrl}/${id}/desactivar`, payload)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  eliminar(id: number): Observable<void> {
    return this.http
      .delete<void>(`${this.baseUrl}/${id}`)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  categorias(params: CategoriaMaterialListParams = {}): Observable<CategoriaMaterialListResponse> {
    return this.http
      .get<CategoriaMaterialListResponse>(`${this.baseUrl}/categorias`, {
        params: this.buildParams(params),
      })
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  verCategoria(id: number): Observable<CategoriaMaterialSingleResponse> {
    return this.http
      .get<CategoriaMaterialSingleResponse>(`${this.baseUrl}/categorias/${id}`)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  crearCategoria(payload: CategoriaMaterialCreatePayload): Observable<CategoriaMaterialSingleResponse> {
    return this.http
      .post<CategoriaMaterialSingleResponse>(`${this.baseUrl}/categorias`, payload)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  actualizarCategoria(
    id: number,
    payload: CategoriaMaterialUpdatePayload,
  ): Observable<CategoriaMaterialSingleResponse> {
    return this.http
      .patch<CategoriaMaterialSingleResponse>(`${this.baseUrl}/categorias/${id}`, payload)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  activarCategoria(
    id: number,
    payload: CategoriaMaterialStatusPayload,
  ): Observable<CategoriaMaterialSingleResponse> {
    return this.http
      .post<CategoriaMaterialSingleResponse>(`${this.baseUrl}/categorias/${id}/activar`, payload)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  desactivarCategoria(
    id: number,
    payload: CategoriaMaterialStatusPayload,
  ): Observable<CategoriaMaterialSingleResponse> {
    return this.http
      .post<CategoriaMaterialSingleResponse>(`${this.baseUrl}/categorias/${id}/desactivar`, payload)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  eliminarCategoria(id: number): Observable<void> {
    return this.http
      .delete<void>(`${this.baseUrl}/categorias/${id}`)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  exportar(formato: FormatoExport, params: MaterialListParams): Observable<MaterialDescarga> {
    return this.http
      .get(`${this.baseUrl}/exportar`, {
        params: this.buildParams({ ...params, formato } as MaterialListParams & { formato: string }),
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

  private toDescarga(response: HttpResponse<Blob>, formato: FormatoExport): MaterialDescarga {
    const disposition = response.headers.get('Content-Disposition') ?? '';
    const match = /filename="?([^";]+)"?/i.exec(disposition);
    const filename = match?.[1] ?? `catalogo_materiales.${formato === 'pdf' ? 'pdf' : 'csv'}`;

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
            let body: Partial<MaterialApiError> & { message?: string } = {};

            try {
              body = JSON.parse(text) as Partial<MaterialApiError> & { message?: string };
            } catch {
              body = {};
            }

            return throwError(() => this.apiError(error.status, body));
          }),
        );
      }

      const body = (error.error ?? {}) as Partial<MaterialApiError> & { message?: string };

      return throwError(() => this.apiError(error.status, body));
    }

    return throwError(
      () =>
        ({
          status: 0,
          message: 'No se pudo conectar con el servidor.',
        }) satisfies MaterialApiError,
    );
  }

  private apiError(
    status: number,
    body: Partial<MaterialApiError> & { message?: string },
  ): MaterialApiError {
    return {
      status,
      message: body.message ?? 'No se pudo completar la operación del catálogo.',
      code: body.code,
      errors: body.errors,
      campos: body.campos,
      active_materials_count: body.active_materials_count,
    };
  }
}
