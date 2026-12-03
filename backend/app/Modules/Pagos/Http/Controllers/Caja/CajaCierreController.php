<?php

namespace App\Modules\Pagos\Http\Controllers\Caja;

use App\Models\User;
use App\Modules\Pagos\Actions\Caja\EntregarActaCajaAction;
use App\Modules\Pagos\Actions\Caja\ReimprimirActaCajaAction;
use App\Modules\Pagos\Actions\Caja\RejectCierreDeletionAction;
use App\Modules\Pagos\Exceptions\Caja\CajaExportacionMuyGrandeException;
use App\Modules\Pagos\Http\Requests\Caja\DescargarActaCajaRequest;
use App\Modules\Pagos\Http\Requests\Caja\IndexCajaAlertaRequest;
use App\Modules\Pagos\Http\Requests\Caja\IndexCajaCierreRequest;
use App\Modules\Pagos\Http\Requests\Caja\PreviewCierreRequest;
use App\Modules\Pagos\Queries\Caja\ExportCajaCierreCsvQuery;
use App\Modules\Pagos\Queries\Caja\GetCajaCierrePreviewQuery;
use App\Modules\Pagos\Queries\Caja\GetCajaCierreQuery;
use App\Modules\Pagos\Queries\Caja\ListCajaCierresQuery;
use App\Modules\Pagos\Support\Caja\CajaAbilities;
use App\Modules\Pagos\Support\Caja\CajaActaFilename;
use App\Modules\Seguridad\Contracts\AuditRecorderContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * [08.03] Cierres de caja: listado, detalle, vista previa, acta y CSV.
 *
 * El acta se genera bajo demanda desde el snapshot; nunca se guarda en disco
 * ni se expone en una URL con token.
 */
final class CajaCierreController
{
    public function index(IndexCajaCierreRequest $request, ListCajaCierresQuery $query): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        $paginador = $query(
            $data,
            $actor,
            (int) ($data['page'] ?? 1),
            (int) ($data['per_page'] ?? 20),
            (string) ($data['sort'] ?? 'fecha'),
            (string) ($data['direction'] ?? 'desc'),
        );

        return response()->json([
            'data' => ListCajaCierresQuery::presentar($paginador->items()),
            'links' => [
                'first' => $paginador->url(1),
                'last' => $paginador->url($paginador->lastPage()),
                'prev' => $paginador->previousPageUrl(),
                'next' => $paginador->nextPageUrl(),
            ],
            'meta' => [
                'current_page' => $paginador->currentPage(),
                'last_page' => $paginador->lastPage(),
                'per_page' => $paginador->perPage(),
                'total' => $paginador->total(),
                'from' => $paginador->firstItem(),
                'to' => $paginador->lastItem(),
            ],
            'can' => CajaAbilities::for($actor),
        ]);
    }

    public function show(int $id, IndexCajaAlertaRequest $request, GetCajaCierreQuery $query): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        return response()->json($query($id, $actor));
    }

    public function preview(PreviewCierreRequest $request, GetCajaCierrePreviewQuery $query): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        $payload = $query(
            $actor,
            (int) $data['sucursal_id'],
            $data['fecha'] ?? null,
            $data['monto_contado'] ?? null,
        );

        $can = $payload['can'];
        unset($payload['can']);

        return response()->json(['data' => $payload, 'can' => $can]);
    }

    public function acta(
        int $id,
        DescargarActaCajaRequest $request,
        GetCajaCierreQuery $query,
        EntregarActaCajaAction $action,
    ): Response {
        /** @var User $actor */
        $actor = $request->user();
        $cierre = $query->modelo($id, $actor);

        return $this->pdf($action($cierre, $actor, $request->ip()));
    }

    public function reimprimir(
        int $id,
        DescargarActaCajaRequest $request,
        GetCajaCierreQuery $query,
        ReimprimirActaCajaAction $action,
    ): Response {
        /** @var User $actor */
        $actor = $request->user();
        $cierre = $query->modelo($id, $actor);

        return $this->pdf($action($cierre, $actor, $request->ip()));
    }

    public function exportar(
        int $id,
        IndexCajaAlertaRequest $request,
        GetCajaCierreQuery $query,
        ExportCajaCierreCsvQuery $exporter,
        AuditRecorderContract $audit,
    ): StreamedResponse {
        /** @var User $actor */
        $actor = $request->user();
        $cierre = $query->modelo($id, $actor);

        $cantidad = $exporter->count($cierre);
        $maximo = (int) config('pagos.export_max_rows', 10000);

        if ($cantidad > $maximo) {
            throw new CajaExportacionMuyGrandeException;
        }

        $audit->registrarExportacion(
            recurso: 'caja_cierres',
            filtros: ['cierre_id' => (int) $cierre->id, 'formato' => 'csv'],
            cantidad: $cantidad,
            sucursalId: (int) $cierre->sucursal_id,
            usuarioId: (int) $actor->id,
            ip: $request->ip(),
        );

        return response()->streamDownload(function () use ($cierre, $exporter): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            $exporter->write($cierre, $handle);
            fclose($handle);
        }, CajaActaFilename::csv($cierre), [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function destroy(int $id, RejectCierreDeletionAction $action): never
    {
        $action($id);
    }

    /**
     * @param  array{pdf: string, filename: string}  $resultado
     */
    private function pdf(array $resultado): Response
    {
        return response($resultado['pdf'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$resultado['filename'].'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
