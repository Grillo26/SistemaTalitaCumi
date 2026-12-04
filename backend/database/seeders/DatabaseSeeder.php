<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    /**
     * Roles base del sistema.
     *
     * Los permisos concretos se definen por módulo. Este seeder es
     * idempotente y no depende de Faker ni de paquetes de desarrollo.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (['superadmin', 'administracion', 'recepcion'] as $roleName) {
            $role = Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);

            // 02 / RF-R01, RN-16: el rol protegido se identifica por dato,
            // no por nombre, para que el código no dependa de la etiqueta.
            $role->forceFill([
                'es_superadmin' => $roleName === 'superadmin',
            ])->save();
        }

        $this->call(OrganizacionSucursalesPermissionSeeder::class);
        $this->call(OrganizacionSalasAmbientesPermissionSeeder::class);
        $this->call(AreaSeeder::class);
        $this->call(TipoServicioSeeder::class);
        $this->call(OrganizacionSalasAmbientesCatalogSeeder::class);
        $this->call(OrganizacionConfiguracionPermissionSeeder::class);
        $this->call(OrganizacionConfiguracionCatalogSeeder::class);
        $this->call(SeguridadPermissionSeeder::class);
        $this->call(SeguridadMatrixBaselineSeeder::class);
        $this->call(AccionAuditadaSeeder::class);
        $this->call(ProfesionalesPermissionSeeder::class);
        $this->call(EspecialidadCatalogoSeeder::class);
        $this->call(ProfesionalesAccionAuditadaSeeder::class);
        $this->call(PacientesPermissionSeeder::class);
        $this->call(PacientesAccionAuditadaSeeder::class);
        $this->call(ParentescoCatalogoSeeder::class);
        $this->call(TutoresPermissionSeeder::class);
        $this->call(TutoresAccionAuditadaSeeder::class);
        $this->call(ContactosEmergenciaPermissionSeeder::class);
        $this->call(ContactosEmergenciaAccionAuditadaSeeder::class);
        $this->call(FichaIngresoPermissionSeeder::class);
        $this->call(FichaIngresoAccionAuditadaSeeder::class);
        $this->call(ConsentimientoPermissionSeeder::class);
        $this->call(ConsentimientoTipoSeeder::class);
        $this->call(ConsentimientoAccionAuditadaSeeder::class);
        $this->call(ObservacionPermissionSeeder::class);
        $this->call(ObservacionAccionAuditadaSeeder::class);
        $this->call(PacienteResumenPermissionSeeder::class);
        $this->call(CatalogoServiciosPermissionSeeder::class);
        $this->call(CatalogoServiciosAccionAuditadaSeeder::class);
        $this->call(CatalogoTarifasPermissionSeeder::class);
        $this->call(CatalogoTarifasAccionAuditadaSeeder::class);
        $this->call(CategoriaTarifaSeeder::class);
        $this->call(CatalogoDiagnosticosPermissionSeeder::class);
        $this->call(CatalogoDiagnosticosAccionAuditadaSeeder::class);
        $this->call(InscripcionesAtencionesPermissionSeeder::class);
        $this->call(InscripcionesAtencionesAccionAuditadaSeeder::class);
        $this->call(PaquetesSesionesPermissionSeeder::class);
        $this->call(PaquetesSesionesAccionAuditadaSeeder::class);
        $this->call(PaquetesSesionesConfiguracionSeeder::class);
        $this->call(EntrevistaDiagnosticoPermissionSeeder::class);
        $this->call(EntrevistaDiagnosticoAccionAuditadaSeeder::class);
        $this->call(VigenciasPermissionSeeder::class);
        $this->call(VigenciasConfiguracionSeeder::class);
        $this->call(VigenciasAccionAuditadaSeeder::class);
        $this->call(EstadosPermissionSeeder::class);
        $this->call(EstadosAccionAuditadaSeeder::class);
        $this->call(AgendaTurnosPermissionSeeder::class);
        $this->call(AgendaTurnosProgramacionPermissionSeeder::class);
        $this->call(AgendaTurnosAccionAuditadaSeeder::class);
        $this->call(MotivosTurnoSeeder::class);
        $this->call(DiagnosticoMotivoTurnoSeeder::class);
        $this->call(CambiosTurnosPermissionSeeder::class);
        $this->call(CambiosTurnosAccionAuditadaSeeder::class);
        $this->call(CambiosTurnosConfiguracionSeeder::class);
        $this->call(AsistenciaTurnosPermissionSeeder::class);
        $this->call(AsistenciaTurnosAccionAuditadaSeeder::class);
        $this->call(DiagnosticosPermissionSeeder::class);
        $this->call(DiagnosticosAccionAuditadaSeeder::class);
        $this->call(MedioPagoSeeder::class);
        $this->call(PagosPermissionSeeder::class);
        $this->call(PagosAccionAuditadaSeeder::class);
        $this->call(ComprobantesPermissionSeeder::class);
        $this->call(ComprobantesAccionAuditadaSeeder::class);
        $this->call(CajaGastoMotivoSeeder::class);
        $this->call(CajasPermissionSeeder::class);
        $this->call(CajasAccionAuditadaSeeder::class);
        $this->call(MotivoAnulacionSeeder::class);
        $this->call(AnulacionesPermissionSeeder::class);
        $this->call(AnulacionesAccionAuditadaSeeder::class);
        $this->call(PlanCuotasPermissionSeeder::class);
        $this->call(PlanCuotasAccionAuditadaSeeder::class);
        $this->call(ReportesPermissionSeeder::class);
        $this->call(ReportesAccionAuditadaSeeder::class);
        $this->call(ReportesAlertasPermissionSeeder::class);
        $this->call(ReportesAlertasAccionAuditadaSeeder::class);
        $this->call(ReportesVencimientosPermissionSeeder::class);
        $this->call(ReportesVencimientosAccionAuditadaSeeder::class);
        $this->call(ReportesAnaliticaPermissionSeeder::class);
        $this->call(ReportesAnaliticaAccionAuditadaSeeder::class);
        $this->call(InventarioPermissionSeeder::class);
        $this->call(InventarioAccionAuditadaSeeder::class);
        $this->call(InventarioCategoriaSeeder::class);
        $this->call(MaterialesPermissionSeeder::class);
        $this->call(MaterialesAccionAuditadaSeeder::class);
        $this->call(MaterialesCategoriaSeeder::class);
        $this->call(VentasPermissionSeeder::class);
        $this->call(VentasAccionAuditadaSeeder::class);
        $this->call(VentasMotivoAnulacionSeeder::class);
    }
}
