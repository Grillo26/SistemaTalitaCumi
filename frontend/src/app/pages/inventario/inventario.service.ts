import { HttpClient, HttpErrorResponse, HttpParams, HttpResponse } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable, catchError, from, map, switchMap, throwError } from 'rxjs';
import { environment } from '../../../environments/environment';
import {
  ArticuloCreatePayload,
  ArticuloUpdatePayload,
  BajaPayload,
  CategoriaCreatePayload,
  CategoriaListParams,
  CategoriaListResponse,
  CategoriaSingleResponse,
  CategoriaStatusPayload,
  CategoriaUpdatePayload,
  ConteoCreatePayload,
  ConteoListParams,
  FormatoExport,
  HistorialResponse,
  InventarioApiError,
  InventarioDescarga,
  InventarioListParams,
  InventarioListResponse,
  InventarioOpcionesResponse,
  InventarioSingleResponse,
} from './inventario.models';

@Injectable({ providedIn: 'root' })
export class InventarioService {
  private readonly http = inject(HttpClient);
  private readonly baseUrl = `${environment.apiUrl}/inventario/general`;

  listar(params: InventarioListParams): Observable<InventarioListResponse> {
    return this.http
      .get<InventarioListResponse>(`${this.baseUrl}/articulos`, {
        params: this.buildParams(params),
      })
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  opciones(): Observable<InventarioOpcionesResponse> {
    return this.http
      .get<InventarioOpcionesResponse>(`${this.baseUrl}/opciones`)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  ver(id: number): Observable<InventarioSingleResponse> {
    return this.http
      .get<InventarioSingleResponse>(`${this.baseUrl}/articulos/${id}`)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  historial(id: number, params: ConteoListParams = {}): Observable<HistorialResponse> {
    return this.http
      .get<HistorialResponse>(`${this.baseUrl}/articulos/${id}/historial`, {
        params: this.buildParams(params),
      })
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  crear(payload: ArticuloCreatePayload): Observable<InventarioSingleResponse> {
    return this.http
      .post<InventarioSingleResponse>(`${this.baseUrl}/articulos`, payload)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  actualizar(id: number, payload: ArticuloUpdatePayload): Observable<InventarioSingleResponse> {
    return this.http
      .patch<InventarioSingleResponse>(`${this.baseUrl}/articulos/${id}`, payload)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  registrarConteo(id: number, payload: ConteoCreatePayload): Observable<InventarioSingleResponse> {
    return this.http
      .post<InventarioSingleResponse>(`${this.baseUrl}/articulos/${id}/conteos`, payload)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  darDeBaja(id: number, payload: BajaPayload): Observable<InventarioSingleResponse> {
    return this.http
      .post<InventarioSingleResponse>(`${this.baseUrl}/articulos/${id}/baja`, payload)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  eliminar(id: number): Observable<void> {
    return this.http
      .delete<void>(`${this.baseUrl}/articulos/${id}`)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  categorias(params: CategoriaListParams = {}): Observable<CategoriaListResponse> {
    return this.http
      .get<CategoriaListResponse>(`${this.baseUrl}/categorias`, {
        params: this.buildParams(params),
      })
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  verCategoria(id: number): Observable<CategoriaSingleResponse> {
    return this.http
      .get<CategoriaSingleResponse>(`${this.baseUrl}/categorias/${id}`)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  crearCategoria(payload: CategoriaCreatePayload): Observable<CategoriaSingleResponse> {
    return this.http
      .post<CategoriaSingleResponse>(`${this.baseUrl}/categorias`, payload)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  actualizarCategoria(
    id: number,
    payload: CategoriaUpdatePayload,
  ): Observable<CategoriaSingleResponse> {
    return this.http
      .patch<CategoriaSingleResponse>(`${this.baseUrl}/categorias/${id}`, payload)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  activarCategoria(id: number, payload: CategoriaStatusPayload): Observable<CategoriaSingleResponse> {
    return this.http
      .post<CategoriaSingleResponse>(`${this.baseUrl}/categorias/${id}/activar`, payload)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  desactivarCategoria(id: number, payload: CategoriaStatusPayload): Observable<CategoriaSingleResponse> {
    return this.http
      .post<CategoriaSingleResponse>(`${this.baseUrl}/categorias/${id}/desactivar`, payload)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  eliminarCategoria(id: number): Observable<void> {
    return this.http
      .delete<void>(`${this.baseUrl}/categorias/${id}`)
      .pipe(catchError((error: unknown) => this.fail(error)));
  }

  exportar(formato: FormatoExport, params: InventarioListParams): Observable<InventarioDescarga> {
    return this.http
      .get(`${this.baseUrl}/articulos/exportar`, {
        params: this.buildParams({ ...params, formato } as InventarioListParams & { formato: string }),
        observe: 'response',
        responseType: 'blob',
      })
      .pipe(
        map((response: HttpResponse<Blob>) => this.toDescarga(response, formato)),
        catchError((error: unknown) => this.fail(error)),
      );
  }

  exportarHistorial(id: number, formato: FormatoExport): Observable<InventarioDescarga> {
    return this.http
      .get(`${this.baseUrl}/articulos/${id}/historial/exportar`, {
        params: this.buildParams({ formato }),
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

  private toDescarga(response: HttpResponse<Blob>, formato: FormatoExport): InventarioDescarga {
    const disposition = response.headers.get('Content-Disposition') ?? '';
    const match = /filename="?([^";]+)"?/i.exec(disposition);
    const filename = match?.[1] ?? `inventario.${formato === 'pdf' ? 'pdf' : 'csv'}`;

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
            let body: Partial<InventarioApiError> & { message?: string } = {};

            try {
              body = JSON.parse(text) as Partial<InventarioApiError> & { message?: string };
            } catch {
              body = {};
            }

            return throwError(() => this.apiError(error.status, body));
          }),
        );
      }

      const body = (error.error ?? {}) as Partial<InventarioApiError> & { message?: string };

      return throwError(() => this.apiError(error.status, body));
    }

    return throwError(
      () =>
        ({
          status: 0,
          message: 'No se pudo conectar con el servidor.',
        }) satisfies InventarioApiError,
    );
  }

  private apiError(
    status: number,
    body: Partial<InventarioApiError> & { message?: string },
  ): InventarioApiError {
    return {
      status,
      message: body.message ?? 'No se pudo completar la operación de inventario.',
      code: body.code,
      errors: body.errors,
      active_articles_count: body.active_articles_count,
    };
  }
}
