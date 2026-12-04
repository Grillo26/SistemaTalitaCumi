import { Routes } from '@angular/router';
import { permissionGuard } from '../../core/guards/permission.guard';
import { InventarioPageComponent } from './inventario.page';
import { MaterialesPageComponent } from './materiales/materiales.page';

export const INVENTARIO_ROUTES: Routes = [
  {
    path: '',
    component: InventarioPageComponent,
    canActivate: [permissionGuard],
    data: { permission: 'inventario.ver' },
    title: 'Inventario general | TalitaCumi',
  },
  {
    path: 'materiales',
    component: MaterialesPageComponent,
    canActivate: [permissionGuard],
    data: { permission: 'material.ver' },
    title: 'Materiales didácticos | TalitaCumi',
  },
  {
    path: 'ventas',
    loadChildren: () => import('./ventas/ventas.routes').then((m) => m.VENTAS_ROUTES),
  },
];
