<?php

namespace App\Modules\Pagos\Http\Controllers\Comprobantes;

use App\Models\User;
use App\Modules\Pagos\Actions\Comprobantes\EntregarComprobanteOriginalAction;
use App\Modules\Pagos\Actions\Comprobantes\ReimprimirComprobanteAction;
use App\Modules\Pagos\Enums\PapelComprobante;
use App\Modules\Pagos\Http\Requests\Comprobantes\DescargarComprobanteRequest;
use App\Modules\Pagos\Queries\Comprobantes\GetComprobanteQuery;
use Illuminate\Http\Response;

/**
 * [08.02] PDF original y reimpresión (RF-004, RF-005, RF-006).
 *
 * El PDF se genera bajo demanda y viaja con no-store; nunca se guarda en disco.
 */
final class ComprobantePdfController
{
    public function original(
        int $id,
        DescargarComprobanteRequest $request,
        GetComprobanteQuery $query,
        EntregarComprobanteOriginalAction $action,
    ): Response {
        /** @var User $actor */
        $actor = $request->user();
        $comprobante = $query($id, $actor);

        $resultado = $action($comprobante, $actor, $this->papel($request), $request->ip());

        return $this->pdf($resultado);
    }

    public function reimprimir(
        int $id,
        DescargarComprobanteRequest $request,
        GetComprobanteQuery $query,
        ReimprimirComprobanteAction $action,
    ): Response {
        /** @var User $actor */
        $actor = $request->user();
        $comprobante = $query($id, $actor);

        $resultado = $action($comprobante, $actor, $this->papel($request), $request->ip());

        return $this->pdf($resultado);
    }

    private function papel(DescargarComprobanteRequest $request): PapelComprobante
    {
        $valor = $request->validated('papel') ?? config('pagos.comprobante.papel_default', 'a5');

        return PapelComprobante::tryFrom((string) $valor) ?? PapelComprobante::A5;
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
