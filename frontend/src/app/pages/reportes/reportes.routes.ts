import { Routes } from '@angular/router';
import { permissionGuard } from '../../core/guards/permission.guard';
import { AlertasPageComponent } from './alertas/alertas.page';
import { AnaliticaPageComponent } from './analitica/analitica.page';
import { IngresosPageComponent } from './ingresos/ingresos.page';
import { VencimientosPageComponent } from './vencimientos/vencimientos.page';

export const REPORTES_ROUTES: Routes = [
  {
    path: '',
    redirectTo: 'ingresos',
    pathMatch: 'full',
  },
  {
    path: 'ingresos',
    component: IngresosPageComponent,
    canActivate: [permissionGuard],
    data: { permission: 'reporte.ver' },
    title: 'Ingresos diarios y semanales | TalitaCumi',
  },
  {
    path: 'alertas',
    component: AlertasPageComponent,
    canActivate: [permissionGuard],
    data: { permission: 'reporte.alertas_ver' },
    title: 'Alertas de próximo pago | TalitaCumi',
  },
  {
    path: 'vencimientos',
    component: VencimientosPageComponent,
    canActivate: [permissionGuard],
    data: { permission: 'reporte.vencimientos_ver' },
    title: 'Inscripciones vencidas y por vencer | TalitaCumi',
  },
  {
    path: 'servicios-profecionales',
    redirectTo: 'servicios-profesionales',
    pathMatch: 'full',
  },
  {
    path: 'servicios-profesionales',
    component: AnaliticaPageComponent,
    canActivate: [permissionGuard],
    data: { permission: 'reporte.analitica_ver' },
    title: 'Reportes por servicio, profesional y sucursal | TalitaCumi',
  },
];
