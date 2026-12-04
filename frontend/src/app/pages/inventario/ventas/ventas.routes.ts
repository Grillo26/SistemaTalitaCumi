import { Routes } from '@angular/router';
import { permissionGuard } from '../../../core/guards/permission.guard';
import { VentasPageComponent } from './ventas.page';

export const VENTAS_ROUTES: Routes = [
  {
    path: '',
    component: VentasPageComponent,
    canActivate: [permissionGuard],
    data: { permission: 'venta.ver' },
    title: 'Ventas de materiales | TalitaCumi',
  },
];
