import { Routes } from '@angular/router';
import { IngresosPageComponent } from './ingresos/ingresos.page';

export const REPORTES_ROUTES: Routes = [
  {
    path: '',
    redirectTo: 'ingresos',
    pathMatch: 'full',
  },
  {
    path: 'ingresos',
    component: IngresosPageComponent,
    title: 'Ingresos diarios y semanales | TalitaCumi',
  },
];
