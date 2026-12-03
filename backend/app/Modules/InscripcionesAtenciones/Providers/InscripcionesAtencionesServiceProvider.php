<?php

namespace App\Modules\InscripcionesAtenciones\Providers;

use App\Modules\AgendaTurnos\Contracts\EloquentAsistenciaInscripcion;
use App\Modules\AgendaTurnos\Contracts\EloquentConsumoPaquete;
use App\Modules\AgendaTurnos\Contracts\EloquentConsumoPaqueteBatch;
use App\Modules\AgendaTurnos\Contracts\EloquentTurnosFuturosInscripcion;
use App\Modules\AgendaTurnos\Contracts\EloquentTurnosFuturosPaquete;
use App\Modules\InscripcionesAtenciones\Contracts\AsistenciaInscripcionContract;
use App\Modules\InscripcionesAtenciones\Contracts\AtencionExporterContract;
use App\Modules\InscripcionesAtenciones\Contracts\ComprobanteAtencionPdfExporterContract;
use App\Modules\InscripcionesAtenciones\Contracts\ComprobantePaquetePdfExporterContract;
use App\Modules\InscripcionesAtenciones\Contracts\ComprobantePdfExporterContract;
use App\Modules\InscripcionesAtenciones\Contracts\ConsumoPaqueteBatchContract;
use App\Modules\InscripcionesAtenciones\Contracts\ConsumoPaqueteContract;
use App\Modules\InscripcionesAtenciones\Contracts\DiagnosticoAtencionContract;
use App\Modules\InscripcionesAtenciones\Contracts\EloquentDiagnosticoAtencion;
use App\Modules\InscripcionesAtenciones\Contracts\EloquentEntidadesAlertaPago;
use App\Modules\InscripcionesAtenciones\Contracts\EloquentEntidadesPendientesReporte;
use App\Modules\InscripcionesAtenciones\Contracts\EloquentEntidadesVencidasReporte;
use App\Modules\InscripcionesAtenciones\Contracts\EloquentOrigenTurnos;
use App\Modules\InscripcionesAtenciones\Contracts\EloquentVigenciaEntidad;
use App\Modules\InscripcionesAtenciones\Contracts\EntidadesAlertaPagoContract;
use App\Modules\InscripcionesAtenciones\Contracts\EntidadesPendientesReporteContract;
use App\Modules\InscripcionesAtenciones\Contracts\EntidadesVencidasReporteContract;
use App\Modules\InscripcionesAtenciones\Contracts\EstadoExporterContract;
use App\Modules\InscripcionesAtenciones\Contracts\InscripcionExporterContract;
use App\Modules\InscripcionesAtenciones\Contracts\OrigenTurnosContract;
use App\Modules\InscripcionesAtenciones\Contracts\PacienteEstadoContract;
use App\Modules\InscripcionesAtenciones\Contracts\PagoAtencionContract;
use App\Modules\InscripcionesAtenciones\Contracts\PagoInscripcionContract;
use App\Modules\InscripcionesAtenciones\Contracts\PagoPaqueteContract;
use App\Modules\InscripcionesAtenciones\Contracts\StubPagoAtencionContract;
use App\Modules\InscripcionesAtenciones\Contracts\StubPagoInscripcionContract;
use App\Modules\InscripcionesAtenciones\Contracts\StubPagoPaqueteContract;
use App\Modules\InscripcionesAtenciones\Contracts\TurnosFuturosInscripcionContract;
use App\Modules\InscripcionesAtenciones\Contracts\TurnosFuturosPaqueteContract;
use App\Modules\InscripcionesAtenciones\Contracts\UnavailableAtencionExporter;
use App\Modules\InscripcionesAtenciones\Contracts\UnavailableComprobanteAtencionPdfExporter;
use App\Modules\InscripcionesAtenciones\Contracts\UnavailableComprobantePaquetePdfExporter;
use App\Modules\InscripcionesAtenciones\Contracts\UnavailableComprobantePdfExporter;
use App\Modules\InscripcionesAtenciones\Contracts\UnavailableEstadoExporter;
use App\Modules\InscripcionesAtenciones\Contracts\UnavailableInscripcionExporter;
use App\Modules\InscripcionesAtenciones\Contracts\UnavailableVigenciaExporter;
use App\Modules\InscripcionesAtenciones\Contracts\VigenciaEntidadContract;
use App\Modules\InscripcionesAtenciones\Contracts\VigenciaExporterContract;
use App\Modules\InscripcionesAtenciones\Events\AtencionRetirada;
use App\Modules\InscripcionesAtenciones\Events\AtencionUpdated;
use App\Modules\InscripcionesAtenciones\Events\DiagnosticoCreated;
use App\Modules\InscripcionesAtenciones\Events\EntrevistaCreated;
use App\Modules\InscripcionesAtenciones\Events\EntrevistaVinculada;
use App\Modules\InscripcionesAtenciones\Events\InscripcionCreated;
use App\Modules\InscripcionesAtenciones\Events\InscripcionPausada;
use App\Modules\InscripcionesAtenciones\Events\InscripcionReactivada;
use App\Modules\InscripcionesAtenciones\Events\InscripcionRenewed;
use App\Modules\InscripcionesAtenciones\Events\InscripcionRetirada;
use App\Modules\InscripcionesAtenciones\Events\InscripcionUpdated;
use App\Modules\InscripcionesAtenciones\Events\PaqueteCreated;
use App\Modules\InscripcionesAtenciones\Events\PaqueteRenewed;
use App\Modules\InscripcionesAtenciones\Events\PaqueteRetirado;
use App\Modules\InscripcionesAtenciones\Events\PaqueteUpdated;
use App\Modules\InscripcionesAtenciones\Events\RenovacionMultipleEjecutada;
use App\Modules\InscripcionesAtenciones\Listeners\RecordAtencionAudit;
use App\Modules\InscripcionesAtenciones\Listeners\RecordInscripcionAudit;
use App\Modules\InscripcionesAtenciones\Listeners\RecordInscripcionEstadoAudit;
use App\Modules\InscripcionesAtenciones\Listeners\RecordPaqueteAudit;
use App\Modules\InscripcionesAtenciones\Listeners\RecordRenovacionMultipleAudit;
use App\Modules\InscripcionesAtenciones\Support\InscripcionesAtencionesModule;
use App\Modules\Pacientes\Contracts\EloquentPacienteEstado;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Módulo 06 — Inscripciones y atenciones.
 *
 * Submódulos 01 (salas grupales), 02 (paquetes de sesiones individuales),
 * 03 (entrevistas y diagnósticos), 04 (vigencias y renovaciones) y 05
 * (estados de paciente e inscripción). Los futuros submódulos reutilizan el
 * prefijo, el provider y el catálogo de auditoría.
 */
final class InscripcionesAtencionesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PagoInscripcionContract::class, StubPagoInscripcionContract::class);
        $this->app->bind(EntidadesPendientesReporteContract::class, EloquentEntidadesPendientesReporte::class);
        $this->app->bind(EntidadesAlertaPagoContract::class, EloquentEntidadesAlertaPago::class);
        $this->app->bind(EntidadesVencidasReporteContract::class, EloquentEntidadesVencidasReporte::class);
        $this->app->bind(AsistenciaInscripcionContract::class, EloquentAsistenciaInscripcion::class);
        $this->app->bind(TurnosFuturosInscripcionContract::class, EloquentTurnosFuturosInscripcion::class);
        $this->app->bind(ComprobantePdfExporterContract::class, UnavailableComprobantePdfExporter::class);
        $this->app->bind(InscripcionExporterContract::class, UnavailableInscripcionExporter::class);
        $this->app->bind(ConsumoPaqueteContract::class, EloquentConsumoPaquete::class);
        $this->app->bind(ConsumoPaqueteBatchContract::class, EloquentConsumoPaqueteBatch::class);
        $this->app->bind(PagoPaqueteContract::class, StubPagoPaqueteContract::class);
        $this->app->bind(TurnosFuturosPaqueteContract::class, EloquentTurnosFuturosPaquete::class);
        $this->app->bind(
            ComprobantePaquetePdfExporterContract::class,
            UnavailableComprobantePaquetePdfExporter::class,
        );
        $this->app->bind(PagoAtencionContract::class, StubPagoAtencionContract::class);
        $this->app->bind(
            ComprobanteAtencionPdfExporterContract::class,
            UnavailableComprobanteAtencionPdfExporter::class,
        );
        $this->app->bind(AtencionExporterContract::class, UnavailableAtencionExporter::class);
        $this->app->bind(VigenciaExporterContract::class, UnavailableVigenciaExporter::class);
        $this->app->bind(VigenciaEntidadContract::class, EloquentVigenciaEntidad::class);
        $this->app->bind(EstadoExporterContract::class, UnavailableEstadoExporter::class);
        $this->app->bind(PacienteEstadoContract::class, EloquentPacienteEstado::class);
        $this->app->bind(OrigenTurnosContract::class, EloquentOrigenTurnos::class);
        $this->app->bind(DiagnosticoAtencionContract::class, EloquentDiagnosticoAtencion::class);
    }

    public function boot(): void
    {
        foreach ([
            PaqueteCreated::class,
            PaqueteUpdated::class,
            PaqueteRenewed::class,
            PaqueteRetirado::class,
        ] as $event) {
            Event::listen($event, RecordPaqueteAudit::class);
        }

        foreach ([
            InscripcionCreated::class,
            InscripcionUpdated::class,
            InscripcionRenewed::class,
            InscripcionRetirada::class,
        ] as $event) {
            Event::listen($event, RecordInscripcionAudit::class);
        }

        foreach ([
            EntrevistaCreated::class,
            DiagnosticoCreated::class,
            AtencionUpdated::class,
            AtencionRetirada::class,
            EntrevistaVinculada::class,
        ] as $event) {
            Event::listen($event, RecordAtencionAudit::class);
        }

        Event::listen(RenovacionMultipleEjecutada::class, RecordRenovacionMultipleAudit::class);
        Event::listen(InscripcionPausada::class, RecordInscripcionEstadoAudit::class);
        Event::listen(InscripcionReactivada::class, RecordInscripcionEstadoAudit::class);

        Route::middleware('api')
            ->prefix('api'.InscripcionesAtencionesModule::MODULE_URL)
            ->name('api.inscripciones-atenciones.')
            ->group(__DIR__.'/../routes.php');
    }
}
