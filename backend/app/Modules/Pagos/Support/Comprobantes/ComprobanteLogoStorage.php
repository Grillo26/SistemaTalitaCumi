<?php

namespace App\Modules\Pagos\Support\Comprobantes;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Congela el logo del centro al emitir (08.02/RF-013).
 *
 * Guarda una copia privada inmutable; el snapshot apunta a esa copia, no al
 * archivo público que puede cambiar.
 */
final class ComprobanteLogoStorage
{
    /**
     * @return array{path: string, hash: string}|null
     */
    public function copiar(?string $rutaPublica): ?array
    {
        $ruta = trim((string) $rutaPublica);

        if ($ruta === '') {
            return null;
        }

        $public = Storage::disk('public');

        if (! $public->exists($ruta)) {
            Log::warning('Logo del centro no encontrado para el comprobante.', ['ruta' => $ruta]);

            return null;
        }

        try {
            $bytes = $public->get($ruta);
            $extension = strtolower(pathinfo($ruta, PATHINFO_EXTENSION) ?: 'png');
            $destino = 'comprobantes/logos/'.Str::uuid().'.'.$extension;
            Storage::disk('local')->put($destino, $bytes);

            return ['path' => $destino, 'hash' => hash('sha256', $bytes)];
        } catch (\Throwable $exception) {
            Log::warning('No se pudo congelar el logo del comprobante.', [
                'ruta' => $ruta,
                'error' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    public function rutaAbsoluta(?string $ruta): ?string
    {
        if ($ruta === null || $ruta === '') {
            return null;
        }

        $path = Storage::disk('local')->path($ruta);

        return is_file($path) ? $path : null;
    }
}
