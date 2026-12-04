# TalitaCumi — Frontend

Frontend del **Sistema de Gestión TalitaCumi**, un sistema de turnos, inscripciones y cobros para un centro de desarrollo infantil. Está construido con Angular standalone y Tailwind CSS, tomando como base visual y técnica el template TailAdmin Angular.

> Esta entrega incluye la base del sistema, autenticación real (Fase 1 del módulo 02) y las páginas de referencia de componentes. Los módulos del negocio están creados como rutas vacías listas para implementarse.

---

## Stack

| Tecnología | Versión |
|---|---|
| Angular | 22.3 |
| TypeScript | 6.0 |
| Tailwind CSS | 4.x |
| Spartan NG Brain | 1.6.3 |
| FullCalendar | 7.0.2 |
| ApexCharts / ng-apexcharts | 7.x / 3.x |
| Flatpickr | 4.6 |
| Zone.js | 0.15 |

---

## Requisitos

- Node.js 22.x
- npm 10.x

El proyecto fue verificado con `npm install` y `npm run build`. No se levantó el servidor de desarrollo.

---

## Instalación y ejecución

```bash
cd frontend
npm install
npm run build
npm start
```

`npm start` ejecuta `ng serve`. Por defecto usa el puerto `4200`; si necesitas otro puerto:

```bash
npm start -- --port 4300
```

---

## Acceso y autenticación

La aplicación abre en el login si no hay una sesión activa.

- Ruta: `/login`
- El acceso es exclusivo para usuarios creados por el backend.
- El primer Superadmin se crea con `php artisan seguridad:crear-superadmin` (ver README del backend). No hay contraseñas de demostración.
- “Recordar mi correo” guarda **solo el identificador** en `localStorage` para prellenar el formulario. El token se guarda en `sessionStorage` y nunca en `localStorage`.
- Si el usuario tiene una contraseña temporal (`debe_cambiar_password`), el sistema lo redirige a `/cambiar-password` y bloquea el resto de las pantallas hasta que la cambie.
- El cierre de sesión está en el menú de usuario del header y también en el mismo menú está “Cambiar contraseña”.

> La autenticación es real contra `/api/auth/*`. Los servicios de 01/02/03 consumen la API con el token mediante un interceptor HTTP.

---

## Rutas

### Autenticación

| Ruta | Descripción |
|---|---|
| `/login` | Inicio de sesión real |
| `/cambiar-password` | Cambio de contraseña propio o forzado |
| `/` | Inicio (protegido) |

### Módulos del sistema

Todas las rutas están dentro del layout principal y protegidas por `authGuard`.

| Ruta | Módulo |
|---|---|
| `/` | Inicio |
| `/agenda-turnos/agenda-semanal` | Agenda semanal por sucursal (solo consulta) |
| `/agenda` | Redirige a `/agenda-turnos/agenda-semanal` |
| `/pacientes` | Pacientes: listado, ficha, alta/edición, estados y tutores principales |
| `/pacientes/:id` | Ficha del paciente |
| `/pacientes/:id/resumen` | Ficha resumen de solo lectura con indicadores y acciones frecuentes (04.04) |
| `/pacientes/:id/ficha-ingreso` | Ficha administrativa de ingreso, consentimientos y observaciones del paciente (04.03 Fases A, B y C) |
| `/pacientes/tutores` | Tutores: listado, búsqueda, alta y filtros |
| `/pacientes/tutores/:id` | Ficha del tutor, contacto, estado y pacientes asociados |
| `/inscripciones` | Redirige a `/inscripciones-atenciones/salas-grupales` |
| `/inscripciones-atenciones/salas-grupales` | Inscripciones a salas grupales: listado, ficha, alta, renovación y baja |
| `/inscripciones-atenciones/paquetes-sesiones` | Paquetes de sesiones individuales: listado, ficha, alta, edición, renovación, baja y comprobante |
| `/inscripciones-atenciones/entrevista-diagnostico` | Entrevistas y diagnósticos: listado, ficha, alta, edición, baja, vinculación de entrevista y comprobante |
| `/inscripciones-atenciones/vigencias` | Vigencias: panel de vencimientos, renovación individual/múltiple, reportes y ventana de alerta |
| `/inscripciones-atenciones/estados` | Estados: pacientes, inscripciones, pausa/reactivación/retiro, historial y reportes |
| `/pagos` | Pagos y saldos (08.01) |
| `/pagos/comprobantes` | Comprobantes de pago (08.02) |
| `/pagos/caja` | Caja diaria y cierre (08.03) |
| `/pagos/caja/cierres` | Consulta de cierres y actas (08.03) |
| `/reportes` | Redirige a `/reportes/ingresos` |
| `/reportes/ingresos` | Reporte de ingresos diarios, semanales y por rango (09.1) |
| `/reportes/alertas` | Panel unificado de alertas de próximo pago, atención, reversión y configuración (09.2) |
| `/reportes/vencimientos` | Reporte de inscripciones y paquetes vencidos o por vencer (09.3) |
| `/reportes/servicios-profesionales` | Reporte analítico por servicio, profesional y sucursal (09.4). El alias `/reportes/servicios-profecionales` redirige aquí. |
| `/catalogo` | Catálogo de servicios: áreas, servicios y tipos |
| `/catalogo-servicios/servicios` | Redirige a `/catalogo` |
| `/catalogo-servicios/tarifas` | Tarifas y categorías: vigencias, precios y consulta aplicable |
| `/catalogo-servicios/tipos-diagnostico` | Tipos de diagnóstico: especialidades requeridas, días estimados y estado |
| `/profesionales` | Profesionales: directorio, especialidades y sucursales |
| `/inventario` | Inventario general: artículos por sucursal, categorías, conteos y exportación (10.1) |
| `/inventario/materiales` | Materiales didácticos: catálogo, precios, stock por sucursal, categorías y exportación (10.2) |
| `/inventario/ventas` | Ventas de materiales: registro con pago, comprobante, caja, listado y anulación (10.3) |
| `/configuracion` | Redirige a `/organizacion/configuracion` |
| `/organizacion/sucursales` | Organización y sucursales |
| `/organizacion/salas-ambientes` | Salas y ambientes |
| `/organizacion/configuracion` | Configuración general y parámetros |
| `/seguridad/usuarios` | Usuarios, roles asignados y alcance por sucursal |
| `/seguridad/roles-permisos` | Matriz de roles y permisos |
| `/seguridad/bitacora` | Consulta y reconstrucción de bitácora |

Las rutas `/pacientes`, `/profesionales`, `/inventario`, `/inventario/materiales`, `/inventario/ventas`, `/organizacion/sucursales`, `/organizacion/salas-ambientes`, `/organizacion/configuracion`, `/seguridad/usuarios`, `/seguridad/roles-permisos`, `/seguridad/bitacora`, `/inscripciones-atenciones/salas-grupales`, `/reportes/ingresos`, `/reportes/alertas`, `/reportes/vencimientos`, `/reportes/servicios-profesionales` y `/agenda-turnos/agenda-semanal` ya están implementadas y consumen la API real del backend. Los módulos sin implementar muestran un estado vacío reutilizable (`app-module-placeholder`). `/pacientes` usa `permissionGuard` con `paciente.ver` y el sidebar oculta la entrada sin permiso; `/inventario` usa `inventario.ver`, `/inventario/materiales` usa `material.ver` y `/inventario/ventas` usa `venta.ver`.

### Páginas de referencia

No aparecen en el menú principal. Se acceden por URL y sirven como material de apoyo:

| Ruta | Página |
|---|---|
| `/shared` | Índice de referencia UI |
| `/shared/form-elements` | Formularios |
| `/shared/basic-tables` | Tabla básica 2 |
| `/shared/data-tables` | Data Tables |
| `/shared/calendar` | Calendario |
| `/shared/line-chart` | Gráfico de líneas |
| `/shared/bar-chart` | Gráfico de barras |
| `/shared/pie-chart` | Gráfico circular |
| `/shared/buttons` | Botones |
| `/shared/badge` | Badges |
| `/shared/alerts` | Alertas y toasts |
| `/shared/invoice` | Comprobante de pago |
| `/shared/blank` | Página en blanco |

### Errores

| Ruta | Página |
|---|---|
| `/error-404` | Página no encontrada |
| `/error-500` | Error interno |
| `/error-503` | Servicio no disponible |
| `/mantenimiento` | Mantenimiento |
| `/exito` | Operación exitosa |
| `/**` | Redirige visualmente al 404 |

---

## Estructura de carpetas

```text
frontend/
├── public/
│   ├── favicon.ico
│   ├── favicon.png
│   └── images/
│       ├── error/
│       ├── shape/
│       └── user/
├── src/
│   ├── app/
│   │   ├── core/
│   │   │   ├── guards/
│   │   │   │   ├── auth.guard.ts
│   │   │   │   └── guest.guard.ts
│   │   │   └── services/
│   │   │       ├── auth.service.ts
│   │   │       ├── dropdown.service.ts
│   │   │       ├── live-directionality.service.ts
│   │   │       ├── sidebar.service.ts
│   │   │       ├── theme.service.ts
│   │   │       └── toast.service.ts
│   │   ├── layout/
│   │   │   ├── header/
│   │   │   │   ├── notification-dropdown/
│   │   │   │   └── user-dropdown/
│   │   │   └── shell/
│   │   │       ├── app-header/
│   │   │       ├── app-layout/
│   │   │       ├── app-sidebar/
│   │   │       ├── auth-page-layout/
│   │   │       └── backdrop/
│   │   ├── pages/
│   │   │   ├── agenda/
│   │   │   ├── auth-pages/sign-in/
│   │   │   ├── blank/
│   │   │   ├── calendar/
│   │   │   ├── catalogo/
│   │   │   ├── charts/
│   │   │   ├── configuracion/
│   │   │   ├── ecommerce/
│   │   │   ├── forms/
│   │   │   ├── home/
│   │   │   ├── inscripciones-atenciones/
│   │   │   ├── inventario/
│   │   │   ├── other-page/
│   │   │   ├── organizacion/
│   │   │   │   ├── configuracion/
│   │   │   │   ├── salas-ambientes/
│   │   │   │   └── sucursales/
│   │   │   ├── pacientes/
│   │   │   ├── pagos/
│   │   │   ├── profesionales/
│   │   │   ├── reference/
│   │   │   ├── reportes/
│   │   │   ├── tables/
│   │   │   └── ui-elements/
│   │   ├── shared/
│   │   │   ├── components/
│   │   │   │   ├── common/
│   │   │   │   ├── form/
│   │   │   │   ├── full-width-pages/
│   │   │   │   └── ui/
│   │   │   ├── directive/
│   │   │   └── pipe/
│   │   ├── app.component.*
│   │   ├── app.config.ts
│   │   └── app.routes.ts
│   ├── environments/
│   ├── index.html
│   ├── main.ts
│   └── styles.css
├── .postcssrc.json
├── angular.json
├── package.json
├── tsconfig.json
└── README.md
```

---

## Componentes reutilizables

### 1. Layout principal

**Selectores:** `app-layout`, `app-sidebar`, `app-header`, `app-backdrop`

- `app-layout`: contenedor del área autenticada. Incluye sidebar, header y `router-outlet`.
- `app-sidebar`: menú lateral colapsable y responsive. Se expande al hacer hover cuando está colapsado y se abre como panel en mobile.
- `app-header`: header sticky con toggle del menú, búsqueda, notificaciones, modo oscuro y menú de usuario.
- `app-backdrop`: fondo oscuro para cerrar el menú en mobile.

```html
<app-layout />
```

> Las rutas hijas se renderizan dentro del layout; no se usa el componente directamente en páginas.

---

### 2. BrandLogo

**Selector:** `app-brand-logo`
**Archivo:** `src/app/shared/components/common/brand-logo/brand-logo.component.ts`

Muestra el logo oficial de TalitaCumi (`public/images/logos/`) dentro de una tarjeta blanca, para que se vea bien en modo claro, oscuro y en el panel morado del login.

**Inputs:**

| Input | Tipo | Default | Descripción |
|---|---|---|---|
| `compact` | `boolean` | `false` | Muestra solo el isotipo (sidebar colapsado) |
| `size` | `'sm' \| 'md' \| 'lg'` | `'md'` | Altura del logo: 48, 72 o 104 px (isotipo: 32, 40 o 52 px) |

```html
<app-brand-logo size="lg" />
<app-brand-logo [compact]="true" />
```

Archivos de imagen:

| Archivo | Uso |
|---|---|
| `logo-talitacumi.png` | Original (no se usa en la web) |
| `logo-talitacumi-web.png` | Logo completo para la web (800 px) |
| `logo-talitaCumi-isotipo.png` | Isotipo original |
| `logo-talitacumi-isotipo-web.png` | Isotipo para la web (256 px) |
| `public/favicon.png` y `favicon.ico` | Favicon generado a partir del isotipo |

Para cambiar el logo, reemplaza los archivos `-web.png` manteniendo el mismo nombre (o regenera los derivados desde los originales).

---

### 3. Tema oscuro

**Servicio:** `src/app/core/services/theme.service.ts`
**Selectores:** `app-theme-toggle-button`, `app-theme-toggle-two`

`ThemeService` guarda la preferencia en `localStorage`, aplica la clase `dark` al documento y expone `isDarkMode$`.

```ts
import { ThemeService } from '../../core/services/theme.service';

private readonly theme = inject(ThemeService);
this.theme.toggleTheme();
```

```html
<app-theme-toggle-button />
```

La página de login usa `app-theme-toggle-two` (botón circular sobre el contenido).

---

### 4. Autenticación real

**Archivos:**

- `src/app/core/models/auth.models.ts`
- `src/app/core/services/session-store.service.ts`
- `src/app/core/services/auth.service.ts`
- `src/app/core/interceptors/auth.interceptor.ts`
- `src/app/core/guards/auth.guard.ts`
- `src/app/core/guards/guest.guard.ts`
- `src/app/core/guards/permission.guard.ts`
- `src/app/pages/seguridad/cambiar-password/`
- `src/app/pages/other-page/forbidden/`

**API de `AuthService`:**

```ts
readonly user = this.auth.user;                          // Signal<SessionUser | null>
readonly isAuthenticated = this.auth.isAuthenticated;
readonly mustChangePassword = this.auth.mustChangePassword;
readonly permissions = this.auth.permissions;

await this.auth.initialize();                            // rehidrata con GET /api/auth/me
await this.auth.login(identificador, password, remember);
await this.auth.logout();
await this.auth.changePassword(actual, nueva, confirmacion);
this.auth.hasPermission('usuario.ver');
```

- `SessionStore` guarda el token en `sessionStorage`; “Recordar mi correo” solo persiste el identificador en `localStorage`.
- El login acepta nombre de usuario o correo. El correo es opcional en el alta y no se usa para envíos; el identificador principal es `username`.
- `auth.initialize()` se ejecuta con `provideAppInitializer` antes de la primera navegación.
- El interceptor adjunta `Authorization: Bearer`, limpia la sesión y redirige a `/login?expirada=1` ante un 401, y redirige a `/cambiar-password` ante `PASSWORD_CHANGE_REQUIRED`.
- `authGuard` protege el layout y fuerza el cambio de contraseña; `guestGuard` evita volver al login con sesión activa; `permissionGuard` usa `route.data.permission` y redirige a `/error-403`.
- La página `/cambiar-password` muestra la política vigente que llega en `me`, valida 422 por campo y conserva lo digitado si falla la red.

---

### 5. ToastService y Toast

**Selector:** `app-toast`
**Archivo:** `src/app/shared/components/ui/toast/toast.component.ts`
**Servicio:** `src/app/core/services/toast.service.ts`

**API del servicio:**

```ts
this.toast.success('Guardado', 'Los cambios se guardaron.');
this.toast.info('Información', 'Operación completada.');
this.toast.warning('Atención', 'Revisa los datos.');
this.toast.error('Error', 'No se pudo completar la operación.');
```

**Inputs del componente:** `variant`, `title`, `message`, `show`, `closing`
**Output:** `close`

Los toasts se crean programáticamente y se apilan en la esquina inferior derecha.

---

### 6. Paginación

**Selector:** `app-pagination`
**Archivo:** `src/app/shared/components/ui/pagination/pagination.component.ts`

**Inputs:** `currentPage = 1`, `totalPages = 10`, `variant: 'default' | 'icon' | 'text' | 'text-icon'`
**Output:** `pageChange: number`

```html
<app-pagination
  [currentPage]="page"
  [totalPages]="10"
  variant="text-icon"
  (pageChange)="goToPage($event)"
/>
```

---

### 7. Directivas de tabla

**Archivo:** `src/app/shared/components/ui/table/table.directive.ts`

**Selectores:** `table[app-table]`, `thead[app-table-header]`, `tbody[app-table-body]`, `tr[app-table-row]`, `th[app-table-cell]`, `td[app-table-cell]`

```html
<table app-table>
  <thead app-table-header>
    <tr app-table-row>
      <th app-table-cell>Nombre</th>
    </tr>
  </thead>
  <tbody app-table-body>
    <tr app-table-row>
      <td app-table-cell>María López</td>
    </tr>
  </tbody>
</table>
```

También se exporta `TABLE_IMPORTS` para importar todas las directivas juntas.

---

### 7.1 Modal compartido

**Selector:** `app-modal`
**Archivo:** `src/app/shared/components/ui/modal/modal.component.ts`

Modal centrado con altura máxima del 90% del viewport, scroll interno y foco atrapado. Reemplaza los overlays Tailwind que estaban repetidos en las páginas de negocio.

**Inputs:**

| Input | Tipo | Default | Descripción |
|---|---|---|---|
| `open` | `boolean` | `true` | Controla la visibilidad. También se puede usar `@if` desde la página |
| `title` | `string` | `''` | Título del header estándar |
| `subtitle` | `string` | `''` | Subtítulo del header estándar |
| `size` | `'sm' \| 'md' \| 'lg' \| 'xl'` | `'md'` | Ancho máximo del panel |
| `customHeader` | `boolean` | `false` | Usa el header propio proyectado con `modal-header` |
| `showClose` | `boolean` | `true` | Muestra el botón de cierre del header estándar |
| `showFooter` | `boolean` | `false` | Muestra el wrapper de footer estándar |
| `padded` | `boolean` | `true` | Agrega padding al cuerpo; desactivarlo para contenido que ya trae `p-*` |

**Output:** `closed`

```html
<app-modal
  [open]="open()"
  title="Nueva sucursal"
  subtitle="Los campos marcados con * son obligatorios."
  size="lg"
  (closed)="close()"
>
  <div modal-body>...</div>
  <div modal-footer class="flex justify-end gap-2">...</div>
</app-modal>
```

Para páginas con header propio:

```html
<app-modal [customHeader]="true" [showClose]="false" size="lg" (closed)="close()">
  <div modal-header>...</div>
  <div>...</div>
</app-modal>
```

El componente bloquea el scroll del body, cierra con Escape/backdrop y usa `cdkTrapFocus` para devolver el foco al cerrar.

---

### 8. DataTableOne — ordenamiento y paginación

**Selector:** `app-data-table-one`
**Archivo:** `src/app/pages/tables/components/data-tables/data-table-one/data-table-one.component.ts`

Tabla de pacientes de ejemplo con:

- Ordenamiento ascendente/descendente por columnas (nombre, sala, sucursal, edad, ingreso y cuota).
- Paginación funcional de 5 registros por página.
- Selección por fila y selección de la página actual.
- Formato de moneda en Bs y fechas en español.

```html
<app-data-table-one />
```

---

### 9. TableTwo — búsqueda y filtro

**Selector:** `app-table-two`
**Archivo:** `src/app/pages/tables/components/basic-tables/table-two/table-two.component.ts`

Tabla con búsqueda por texto, filtro por estado y selección de filas.

```html
<app-table-two />
```

---

### 10. Formularios

**Input de texto:** `input[app-input]`

```html
<input app-input type="text" placeholder="Nombre del paciente" />
<input app-input type="text" [error]="true" />
```

**Select:** `app-select-field`

```ts
options = [
  { value: 'sala-cuna', label: 'Sala cuna' },
  { value: 'inicial', label: 'Inicial' },
];
```

```html
<app-select-field
  [options]="options"
  placeholder="Selecciona una sala"
  (valueChange)="room = $event"
/>
```

**Textarea:** `textarea[app-textarea]`

```html
<textarea app-textarea rows="4" placeholder="Observaciones"></textarea>
```

**Switch:** `app-switch`
**Inputs:** `checked`, `disabled`, `size`, `ariaLabel`
**Output:** `checkedChange`

```html
<app-switch [checked]="active" (checkedChange)="active = $event" />
```

**Radio:** `app-radio`
Debe ir dentro de un grupo `brnRadioGroup` de Spartan.

**Fecha y hora:** Flatpickr

Los ejemplos `app-date-picker-input` y `app-time-select-input` muestran el uso de Flatpickr con formato de fecha y hora.

**Validación visual:** input y textarea aceptan `[error]="true"`; además, el login usa validadores reactivos y mensajes de error.

---

### 11. Botones

**Selector:** `app-button`, `button[app-button]`, `a[app-button]`
**Archivo:** `src/app/shared/components/ui/button/button.component.ts`

**Inputs:** `variant`, `size`, `type`, `disabled`, `ariaLabel`, `startIcon`, `endIcon`, `className`
**Output:** `btnClick`

**Variantes:** `default`, `outline`, `ghost`, `destructive`, `link`, `unstyled`

```html
<button app-button type="button">Guardar</button>
<button app-button variant="outline" size="sm">Cancelar</button>
<button app-button variant="destructive">Eliminar</button>
```

---

### 12. Badges

**Selector:** `app-badge`
**Archivo:** `src/app/shared/components/ui/badge/badge.component.ts`

**Inputs:** `variant`, `size`, `color`, `className`, `startIcon`, `endIcon`

**Colores:** `primary`, `success`, `error`, `warning`, `info`, `gray`, `light`, `dark`
**Variantes:** `light`, `solid`, `ghost`

```html
<app-badge color="success" size="sm">Activo</app-badge>
<app-badge color="warning" variant="light">Pendiente</app-badge>
<app-badge color="error" variant="solid">Anulado</app-badge>
```

---

### 13. Alertas

**Selector:** `app-alert`
**Archivo:** `src/app/shared/components/ui/alert/alert.component.ts`

**Inputs:** `variant`, `title`, `message`, `showLink`, `linkHref`, `linkText`

**Variantes:** `default`, `success`, `warning`, `error`, `destructive`, `info`

```html
<app-alert
  variant="success"
  title="Pago registrado"
  message="El comprobante fue emitido correctamente."
/>
```

---

### 14. Página de error / estado

**Selector:** `app-error-page-layout`
**Archivo:** `src/app/shared/components/common/error-page-layout/error-page-layout.component.ts`

**Inputs:** `title`, `message`, `imageLight`, `imageDark`, `imageAlt`, `imageWrapperClass`, `titleAbove`

```html
<app-error-page-layout
  title="ERROR 500"
  message="Ocurrió un error interno."
  imageLight="/images/error/500.svg"
  imageDark="/images/error/500-dark.svg"
  imageAlt="Error 500"
/>
```

---

### 15. Calendario / agenda

**Selector:** `app-calendar`
**Archivo:** `src/app/pages/calendar/calendar.component.ts`

Base de la agenda con FullCalendar:

- Vistas año, mes, semana y día.
- Creación y edición de turnos con modal.
- Colores por área mediante `extendedProps.calendar`.
- Áreas disponibles: `Primary`, `Secondary`, `Accent`, `Highlight`, `Danger`, `Success`, `Warning`, `Info`.
- Adaptación automática a modo oscuro.

```ts
{
  title: 'Turno de terapia',
  start: '2026-11-19',
  extendedProps: { calendar: 'Primary' },
}
```

La vista semanal (`timeGridWeek`) es la base para la grilla de turnos de la agenda.

---

### 16. Gráficos

**Base:** `ng-apexcharts` + `apexcharts`
**Páginas:** `src/app/pages/charts/`

Se incluyen gráficos de líneas, barras y circular, con soporte de modo oscuro y ejemplos de ingresos.

```ts
import { NgApexchartsModule } from 'ng-apexcharts';

@Component({
  imports: [NgApexchartsModule],
  template: `
    <apx-chart
      [series]="series"
      [chart]="chart"
      [xaxis]="xaxis"
    />
  `,
})
```

Los componentes de ejemplo están en:

- `pages/charts/components/line/`
- `pages/charts/components/bar/`
- `pages/charts/components/pie/`

---

### 17. Comprobante de pago

**Página:** `src/app/pages/ecommerce/invoice/invoice.component.ts`
**Componentes:** `src/app/pages/ecommerce/components/invoice-detail/`

Incluye:

- `app-invoice-sidebar`: búsqueda y listado de comprobantes.
- `app-invoice-main`: comprobante completo.
- `app-invoice-header`, `app-invoice-address`, `app-invoice-table`, `app-invoice-summary`, `app-invoice-actions`.

La acción **Imprimir** usa `window.print()`. Es la base para el comprobante de pago imprimible.

---

### 18. Componentes de apoyo

**`app-page-breadcrumb`**
Input: `pageTitle`. Muestra el título de página y la navegación a Inicio.

**`app-component-card`**
Inputs: `title`, `desc`, `className`. Tarjeta contenedora usada en las páginas de referencia.

**`app-grid-shape`**
Decoración de fondo para login y páginas de error.

**`app-module-placeholder`**
Inputs: `title`, `description`. Estado vacío de los módulos pendientes.

```html
<app-module-placeholder
  title="Pacientes"
  description="Ficha, búsqueda y seguimiento de los niños y niñas del centro."
/>
```

---

### 19. Organización y sucursales

**Ruta:** `/organizacion/sucursales`
**Entrada de sidebar:** `Organización`
**Archivos:**

- `src/app/pages/organizacion/sucursales/sucursales.page.ts`
- `src/app/pages/organizacion/sucursales/sucursales.page.html`
- `src/app/pages/organizacion/sucursales/sucursales.routes.ts`
- `src/app/pages/organizacion/sucursales/sucursales.service.ts`
- `src/app/pages/organizacion/sucursales/sucursales.models.ts`

**API consumida:**

| Método | Endpoint | Acción |
|---|---|---|
| GET | `/api/organizacion/sucursales` | Listado paginado con búsqueda, estado, orden y paginación |
| GET | `/api/organizacion/sucursales/{id}` | Ficha de sucursal |
| POST | `/api/organizacion/sucursales` | Alta |
| PATCH | `/api/organizacion/sucursales/{id}` | Edición de datos/contacto |
| POST | `/api/organizacion/sucursales/{id}/activar` | Activación con motivo |
| POST | `/api/organizacion/sucursales/{id}/desactivar` | Desactivación con motivo |

**Funcionalidad:**

- Listado paginado con búsqueda por código o nombre, filtro por estado, orden por columnas y paginación.
- Ficha con datos, estado, fecha de creación y última modificación.
- Alta y edición en diálogo; el formulario conserva lo digitado si falla la red.
- Activación/desactivación con motivo obligatorio y advertencia de RN-003.
- Sin eliminación física ni exportación PDF/Excel (RF-008 y RF-012 pendientes).
- Errores `422` resaltados por campo, `409` de edición concurrente con opción de recargar, y `403`/`503` con alerta.

**Componentes reutilizados:** `app-page-breadcrumb`, `app-component-card`, `app-button`, `app-badge`, `app-alert`, `app-pagination`, `app-modal`, `TABLE_IMPORTS`, `input[app-input]`, `app-select-field`, `textarea[app-textarea]`, `app-switch` y `ToastService`. Los diálogos usan el modal compartido centrado.

**Permisos y alcance:** la API devuelve `can` (`create`, `update`, `update_contact`, `change_status`, `delete`) y la UI oculta las acciones no permitidas. Existe `permissionGuard` para rutas y el sidebar filtra por permiso; la seguridad real se valida en Laravel. El alcance por sucursal es real desde la Fase 2 del módulo 02: las listas se filtran por las sucursales asignadas y las operaciones fuera de alcance responden `403`.

**Autenticación:** `AuthService` es real desde la Fase 1 del módulo 02; el token se adjunta con el interceptor y la página redirige al login si la sesión expira. No se usan datos mock.

**Estado:** RF-001 a RF-008, RF-011 y RF-013 implementados o parciales según el backend; RF-009, RF-010, RF-012 y el alcance por usuario quedan pendientes.

---

### 20. Salas y ambientes

**Ruta:** `/organizacion/salas-ambientes`
**Entrada de sidebar:** `Salas y ambientes` (entrada plana, después de Organización)

**Archivos:**

- `src/app/pages/organizacion/salas-ambientes/salas-ambientes.page.ts`
- `src/app/pages/organizacion/salas-ambientes/salas-ambientes.page.html`
- `src/app/pages/organizacion/salas-ambientes/salas-ambientes.routes.ts`
- `src/app/pages/organizacion/salas-ambientes/salas-ambientes.service.ts`
- `src/app/pages/organizacion/salas-ambientes/salas-ambientes.models.ts`

**API consumida:**

| Entidad | Endpoints |
|---|---|
| Áreas | `GET /api/organizacion/salas-ambientes/areas` |
| Tipos de sala | `GET/POST /tipos-sala`, `GET/PATCH /tipos-sala/{id}`, `POST /{id}/activar`, `POST /{id}/desactivar`, `DELETE /{id}` |
| Turnos | `GET/POST /turnos-catalogo`, `GET/PATCH /turnos-catalogo/{id}`, `POST /{id}/activar`, `POST /{id}/desactivar`, `DELETE /{id}` |
| Salas | `GET/POST /salas`, `GET/PATCH /salas/{id}`, `POST /{id}/activar`, `POST /{id}/desactivar`, `DELETE /{id}` |
| Ambientes | `GET/POST /ambientes`, `GET/PATCH /ambientes/{id}`, `POST /{id}/activar`, `POST /{id}/desactivar`, `DELETE /{id}` |

**Funcionalidad:**

- Una sola página con cuatro secciones: **Salas grupales**, **Ambientes**, **Tipos de sala** y **Turnos**.
- Salas: búsqueda, filtros por sucursal (solo alcance global), tipo, turno y estado; paginación; ficha; alta/edición; activar/desactivar con motivo al desactivar.
- Ambientes: búsqueda, filtros por sucursal, uso y estado; paginación; ficha; alta/edición; activar/desactivar.
- Tipos y turnos: listas con búsqueda/estado, alta/edición y cambio de estado.
- Formularios con estado inicial explícito, tolerancia a errores de red y conservación de lo digitado.
- Errores `422` por campo, duplicado de sala/ambiente con conflicto visible, `409` de concurrencia con recarga, y `403`/`503`/`401` con alerta.
- Sin eliminación física y sin exportación PDF/Excel (RF-012 y RF-016 pendientes).

**Componentes reutilizados:** `app-page-breadcrumb`, `app-component-card`, `app-button`, `app-badge`, `app-alert`, `app-pagination`, `app-modal`, `TABLE_IMPORTS`, `input[app-input]`, `app-select-field`, `textarea[app-textarea]`, `app-switch` y `ToastService`. Los diálogos usan el modal compartido centrado; las tabs de secciones siguen siendo propias de la página.

**Permisos y alcance:** la API devuelve `can` para catálogos, salas y ambientes; la UI oculta las acciones no permitidas. Existe `permissionGuard` para rutas y el sidebar filtra por permiso. El selector de sucursales reutiliza `SucursalesService` en modo lectura. El alcance por sucursal es real desde la Fase 2 del módulo 02.

**Autenticación:** `AuthService` es real desde la Fase 1 del módulo 02; el token se adjunta con el interceptor y la página redirige al login si la sesión expira. No se usan datos mock.

**Estado:** RF-001 a RF-011, RF-015 y RF-017 implementados o parciales según el backend; RF-012 (chequeo de asociaciones), RF-013/RF-014 (consumidores 06/07), RF-016 y el alcance por usuario quedan pendientes. El contrato `AmbienteDirectoryContract` está listo, pero la agenda actual no tiene `ambiente_id`; el módulo 07 deberá agregarlo.

---

### 21. Configuración general y parámetros

**Ruta:** `/organizacion/configuracion` (la ruta heredada `/configuracion` redirige aquí)
**Entrada de sidebar:** `Configuración`

**Archivos:**

- `src/app/pages/organizacion/configuracion/configuracion.page.ts`
- `src/app/pages/organizacion/configuracion/configuracion.page.html`
- `src/app/pages/organizacion/configuracion/configuracion.routes.ts`
- `src/app/pages/organizacion/configuracion/configuracion.service.ts`
- `src/app/pages/organizacion/configuracion/configuracion.models.ts`
- `src/app/pages/organizacion/configuracion/parameter-time-input.component.ts` (campo de hora con Flatpickr y `ControlValueAccessor`)

**API consumida:**

| Método | Endpoint | Acción |
|---|---|---|
| GET | `/api/organizacion/configuracion/parametros` | Listado con búsqueda y filtro por categoría |
| GET | `/api/organizacion/configuracion/parametros/{id}` | Ficha del parámetro |
| PATCH | `/api/organizacion/configuracion/parametros/{id}` | Edición con versión, confirmación y motivo |
| POST | `/api/organizacion/configuracion/parametros/{id}/restaurar` | Restauración al valor por defecto |
| GET | `/api/organizacion/configuracion/parametros/{id}/historial` | Historial paginado desde bitácora |
| POST | `/api/organizacion/configuracion/logo` | Carga del logo del centro (multipart) |

**Funcionalidad:**

- Listado agrupado por categoría con clave, descripción, valor vigente, valor por defecto, unidad y marcas (`Sensible`, `Solo lectura`, `Recepción`).
- Búsqueda por clave/descripción y filtro por categoría; ambas consultas se resuelven en el backend.
- Ficha con tipo, unidad, rango permitido, versión y última modificación.
- Edición con control adaptado al tipo: numérico para entero/decimal, Flatpickr para hora, input/textarea para texto y `app-switch` para booleano.
- Parámetros sensibles: alerta, confirmación explícita y motivo obligatorio antes de guardar; el backend revalida.
- Restauración con confirmación y motivo cuando el parámetro es sensible. La acción se oculta si el valor ya es el de defecto.
- Historial con usuario, fecha, acción, motivo y valores anterior/nuevo, con paginación.
- Logo del centro con vista previa y carga de JPG/PNG/WebP (máx. 2 MB) desde la ficha de `centro.logo`.
- Errores `422` por campo, `409` de concurrencia con opción de recargar, `403`/`401` con alerta. El formulario conserva lo digitado si falla la red.
- Sin botón de exportación: RF-015 queda pendiente de infraestructura.

**Componentes reutilizados:** `app-page-breadcrumb`, `app-component-card`, `app-button`, `app-badge`, `app-alert`, `app-pagination`, `app-modal`, `TABLE_IMPORTS`, `input[app-input]`, `app-select-field`, `textarea[app-textarea]`, `app-switch`, Flatpickr y `ToastService`. Los diálogos usan el modal compartido centrado.

**Permisos:** la API devuelve `can` (`view`, `view_all`, `view_operatives`, `update`, `update_logo`, `restore`, `export`). Recepción solo ve parámetros operativos con `visible_recepcion = true`; Administración ve todo en modo lectura; Superadmin edita y restaura. Existe `permissionGuard` para rutas; la seguridad real se valida en Laravel.

**Autenticación:** `AuthService` es real desde la Fase 1 del módulo 02; el token se adjunta con el interceptor y la página redirige al login si la sesión expira. No se usan datos mock.

**Estado:** RF-001 a RF-014 y RF-016 implementados en backend y frontend; RF-015 (PDF/Excel) pendiente y sin botón. El logo de RF-009 está implementado con el disco `public`.

---

### 22. Usuarios y alcance por sucursal

**Ruta:** `/seguridad/usuarios`
**Entrada de sidebar:** `Seguridad → Usuarios` (visible con `usuario.ver`)

**Archivos:**

- `src/app/pages/seguridad/usuarios/usuarios.page.ts`
- `src/app/pages/seguridad/usuarios/usuarios.page.html`
- `src/app/pages/seguridad/usuarios/usuarios.routes.ts`
- `src/app/pages/seguridad/usuarios/usuarios.service.ts`
- `src/app/pages/seguridad/usuarios/usuarios.models.ts`
- `src/app/pages/seguridad/usuarios/username.util.ts` (generación de usuario desde el nombre)

**API consumida:**

| Método | Endpoint | Acción |
|---|---|---|
| GET | `/api/seguridad/usuarios` | Listado paginado con búsqueda y filtros por rol, sucursal y estado |
| GET | `/api/seguridad/usuarios/opciones` | Catálogo de roles y sucursales activas del alcance |
| GET | `/api/seguridad/usuarios/{id}` | Ficha |
| GET | `/api/seguridad/usuarios/{id}/historial` | Historial de eventos |
| POST | `/api/seguridad/usuarios` | Alta con rol y sucursales; devuelve contraseña temporal |
| PATCH | `/api/seguridad/usuarios/{id}` | Edición con versión |
| POST | `/api/seguridad/usuarios/{id}/activar` | Activación |
| POST | `/api/seguridad/usuarios/{id}/desactivar` | Desactivación con motivo |
| POST | `/api/seguridad/usuarios/{id}/resetear-password` | Reseteo con temporal |
| POST | `/api/seguridad/usuarios/{id}/desbloquear` | Desbloqueo con motivo |
| POST | `/api/seguridad/usuarios/{id}/cerrar-sesiones` | Cierre remoto con motivo |
| DELETE | `/api/seguridad/usuarios/{id}` | Siempre `409 USER_DELETE_NOT_ALLOWED` |

**Funcionalidad:**

- Listado paginado con búsqueda por nombre, correo, usuario o documento; filtros por rol, sucursal y estado (`activo`, `inactivo`, `bloqueado`).
- Ficha con datos, rol, sucursales, estado, último acceso, sesiones activas, intentos fallidos y versión.
- Alta/edición en modal compartido con rol único y selector de sucursales; el selector se refresca desde `/opciones` en cada apertura y solo muestra sucursales activas del alcance. El formulario conserva lo digitado si falla la red.
- El nombre de usuario se autogenera desde el nombre completo en el alta (`Juan Pérez` → `juan.perez`), quitando tildes y normalizando espacios. Si se edita manualmente, deja de autocompletarse; en edición se conserva el existente.
- El correo es opcional en el alta y la edición. Si se deja vacío se envía `null`; no se envían correos desde el sistema.
- La contraseña temporal se muestra una sola vez, con botón de copiar; no se guarda en el frontend.
- Activación/desactivación con motivo; desactivar invalida las sesiones del usuario.
- Reseteo con cierre de sesiones y cambio forzado; desbloqueo y cierre remoto con motivo.
- Historial con acción, actor, fecha, IP, motivo, resultado, marca de crítico y detalle antes/después.
- Errores `422` por campo, `409` de versión con recarga, `403`/`401` con alerta.
- Sin eliminación física y sin exportación (RF-U15 pendiente de infraestructura).

**Componentes reutilizados:** `app-page-breadcrumb`, `app-component-card`, `app-button`, `app-badge`, `app-alert`, `app-pagination`, `app-modal`, `TABLE_IMPORTS`, `input[app-input]`, `app-select-field`, `textarea[app-textarea]` y `ToastService`. Los diálogos usan el modal compartido centrado.

**Permisos:** la API devuelve `can` (`create`, `export=false`) y un `can` por fila (`update`, `change_status`, `reset_password`, `unlock`, `close_sessions`, `delete=false`). Superadmin administra; Administración solo consulta usuarios de sus sucursales; Recepción no accede. El backend revalida permisos y alcance en cada endpoint.

**Estado:** RF-U01 a RF-U14 y RF-U16 implementados en backend y frontend; RF-U15 (exportación) pendiente y sin botón. El alcance por sucursal es real desde la Fase 2 del módulo 02.

---

### 23. Roles y permisos

**Ruta:** `/seguridad/roles-permisos`
**Entrada de sidebar:** `Seguridad → Roles y permisos` (visible con `rol.ver`)

**Archivos:**

- `src/app/pages/seguridad/roles-permisos/roles-permisos.page.ts`
- `src/app/pages/seguridad/roles-permisos/roles-permisos.page.html`
- `src/app/pages/seguridad/roles-permisos/roles-permisos.routes.ts`
- `src/app/pages/seguridad/roles-permisos/roles-permisos.service.ts`
- `src/app/pages/seguridad/roles-permisos/roles-permisos.models.ts`
- `src/app/pages/seguridad/roles-permisos/role-matrix-date-input.component.ts` (Flatpickr)

**API consumida:**

| Método | Endpoint | Acción |
|---|---|---|
| GET | `/api/seguridad/roles` | Matriz completa: roles, módulos, acciones y total |
| GET | `/api/seguridad/roles/{id}` | Matriz de un rol |
| GET | `/api/seguridad/roles/{id}/historial?fecha=AAAA-MM-DD` | Vigencia histórica desde bitácora |
| PUT | `/api/seguridad/roles/{id}/permisos` | Edición con `version` |
| DELETE | `/api/seguridad/roles/{id}` | Siempre `409 ROLE_DELETE_NOT_ALLOWED` |

**Funcionalidad:**

- Selector de rol con contador de permisos y versión.
- Grilla por módulo y acción con checkboxes; el Superadmin edita y Administración consulta.
- Permisos críticos del Superadmin bloqueados con candado y aviso.
- Guardado con `version`; 409 de concurrencia con recarga; `MATRIX_UNCHANGED` y `CRITICAL_PERMISSION_PROTECTED` con mensajes claros.
- Consulta de vigencia por fecha con selector Flatpickr y detalle de permisos vigentes.
- Los cambios aplican en la siguiente operación (RN-22).
- Sin creación/eliminación de roles y sin exportación (RF-R03 pendiente de infraestructura).

**Componentes reutilizados:** `app-page-breadcrumb`, `app-component-card`, `app-button`, `app-badge`, `app-alert` y Flatpickr. No se agregó una primitiva compartida de tabs; el selector de roles usa botones Tailwind.

**Permisos:** `rol.ver` para consultar; `rol.editar_permisos` para editar. Superadmin edita; Administración solo consulta; Recepción no accede. La API devuelve `can.edit` y `can.export=false`.

**Estado:** RF-R01–R15 implementados en backend y frontend, salvo la exportación de RF-R03, pendiente de infraestructura.

---

### 24. Bitácora

**Ruta:** `/seguridad/bitacora`
**Entrada de sidebar:** `Seguridad → Bitácora` (visible con `bitacora.ver`)

**Archivos:**

- `src/app/pages/seguridad/bitacora/bitacora.page.ts`
- `src/app/pages/seguridad/bitacora/bitacora.page.html`
- `src/app/pages/seguridad/bitacora/bitacora.routes.ts`
- `src/app/pages/seguridad/bitacora/bitacora.service.ts`
- `src/app/pages/seguridad/bitacora/bitacora.models.ts`
- `src/app/pages/seguridad/bitacora/bitacora-date-input.component.ts` (Flatpickr)

**API consumida:**

| Método | Endpoint | Acción |
|---|---|---|
| GET | `/api/seguridad/bitacora` | Listado paginado con filtros |
| GET | `/api/seguridad/bitacora/opciones` | Usuarios, módulos, entidades, acciones, resultados y retención |
| GET | `/api/seguridad/bitacora/reconstruir` | Estado de una entidad en una fecha |
| GET | `/api/seguridad/bitacora/{id}` | Detalle del evento |

**Funcionalidad:**

- Filtros por fecha desde/hasta (Flatpickr), usuario, módulo, entidad, acción, resultado, criticidad y sucursal.
- Paginación y tabla con usuario, módulo, entidad/ID, acción, resultado, crítico, IP y sucursal.
- Detalle con antes/después en JSON, motivo, IP, actor y resultado.
- Marca visual de eventos críticos.
- Panel de reconstrucción por entidad, ID y fecha.
- Nota de retención configurada y ausencia de purga manual.
- Sin botón de exportación: RF-B09 pendiente de infraestructura.

**Componentes reutilizados:** `app-page-breadcrumb`, `app-component-card`, `app-button`, `app-badge`, `app-alert`, `app-pagination`, `app-modal`, `TABLE_IMPORTS`, `input[app-input]`, `app-select-field` y Flatpickr.

**Permisos:** `bitacora.ver`. Superadmin ve todo; Administración ve eventos de sus sucursales, incluidos los eventos de seguridad de sus usuarios; la matriz de permisos queda solo para Superadmin. Recepción no accede. La API devuelve `can.export=false`.

**Estado:** RF-B01–B08 y B10–B15 implementados en backend y frontend; RF-B09 (exportar bitácora) pendiente de infraestructura.

---

### 25. Profesionales

**Ruta:** `/profesionales`
**Entrada de sidebar:** `Profesionales` (visible con `profesional.ver`)

**Archivos:**

- `src/app/pages/profesionales/profesionales.page.ts`
- `src/app/pages/profesionales/profesionales.page.html`
- `src/app/pages/profesionales/profesionales.routes.ts`
- `src/app/pages/profesionales/profesionales.service.ts`
- `src/app/pages/profesionales/profesionales.models.ts`

**API consumida:**

| Entidad | Endpoints |
|---|---|
| Profesionales | `GET/POST /api/profesionales/profesionales`, `GET/PATCH /profesionales/{id}`, `GET /profesionales/opciones`, `POST /{id}/activar`, `POST /{id}/desactivar` |
| Sucursales de trabajo | `GET/POST /profesionales/{id}/sucursales`, `POST /{id}/sucursales/{sucursalId}/activar`, `POST /{id}/sucursales/{sucursalId}/desactivar` |
| Especialidades | `GET/POST /api/profesionales/especialidades`, `GET/PATCH /especialidades/{id}`, `POST /{id}/activar`, `POST /{id}/desactivar` |
| Matriz | `GET /api/profesionales/matriz`, `GET /api/profesionales/matriz/opciones` |

**Funcionalidad:**

- Una sola página con tabs propias: **Directorio**, **Especialidades** y **Matriz**.
- Directorio: búsqueda por nombre/CI/correo, filtros por especialidad, sucursal y estado, paginación, ficha, alta/edición en modal y activación/desactivación con motivo.
- Ficha con especialidades, sucursales, estado, última modificación y marca **Asignable / No asignable** con los motivos (sin sucursal activa, especialidad inactiva, profesional inactivo).
- Modal de sucursales de trabajo: asignar, activar y desactivar relaciones con motivo.
- Especialidades: búsqueda, filtro por estado, paginación, alta/edición, activación/desactivación con motivo y conteo de profesionales activos. La desactivación se deshabilita si hay profesionales activos.
- Matriz: consulta filtrable por profesional, especialidad, sucursal, estado del profesional y “solo asignables”; muestra el tipo de especialidad, los estados de profesional/especialidad/sucursal y el motivo de no asignabilidad. Solo lectura, con acceso a la ficha del profesional y al modal de sucursales para quien puede administrarlas. Sin exportación.
- Administración solo puede editar contactos: el formulario deshabilita y omite nombre, CI, matrícula y especialidades. Recepción solo consulta.
- El formulario conserva lo digitado si falla la red. Errores `422` por campo (incluido documento duplicado), `409` de concurrencia con recarga, `409` de especialidad en uso, y `403`/`401` con alerta.
- Sin botón de exportación (pendiente de infraestructura).
- Sin pantalla de asignación a turnos: la agenda (07) consumirá los contratos del backend.
- Sin datos mock: todo se carga desde la API.

**Componentes reutilizados:** `app-page-breadcrumb`, `app-component-card`, `app-button`, `app-badge`, `app-alert`, `app-pagination`, `app-modal`, `TABLE_IMPORTS`, `input[app-input]`, `app-select-field`, `textarea[app-textarea]`, `app-switch` y `ToastService`. Los selectores de sucursal reutilizan `SucursalesService` en lectura cuando corresponde.

**Permisos y alcance:** `permissionGuard` con `profesional.ver`; el sidebar oculta la entrada sin permiso. La API devuelve `can` de pantalla y por fila. Sin alcance global, el usuario solo ve profesionales con relación activa a sus sucursales; un profesional sin sucursal solo lo ve el alcance global.

**Estado:** Fases 1 y 2 implementadas en backend y frontend (directorio, especialidades, sucursales, matriz y validador cacheado). La Fase 3 del backend entrega contratos/stubs de agenda, diagnósticos y exportación; no agrega pantallas. La exportación PDF/Excel y la asignación real a turnos quedan fuera de esta entrega.

---

### 26. Pacientes

**Rutas:** `/pacientes` (listado) y `/pacientes/:id` (ficha).
**Entrada de sidebar:** `Pacientes` (visible con `paciente.ver`).

**Archivos:**

- `src/app/pages/pacientes/pacientes.page.ts`
- `src/app/pages/pacientes/pacientes.page.html`
- `src/app/pages/pacientes/paciente-ficha.page.ts`
- `src/app/pages/pacientes/paciente-ficha.page.html`
- `src/app/pages/pacientes/pacientes.routes.ts`
- `src/app/pages/pacientes/pacientes.service.ts`
- `src/app/pages/pacientes/pacientes.models.ts`
- `src/app/pages/pacientes/paciente-form-modal.component.*`
- `src/app/pages/pacientes/paciente-status-modal.component.*`
- `src/app/pages/pacientes/paciente-tutor-modal.component.*`
- `src/app/pages/pacientes/paciente-date-input.component.ts`
- `src/app/pages/pacientes/tutores.page.ts`
- `src/app/pages/pacientes/tutores.page.html`
- `src/app/pages/pacientes/tutor-ficha.page.ts`
- `src/app/pages/pacientes/tutor-ficha.page.html`
- `src/app/pages/pacientes/tutor-form-modal.component.*`
- `src/app/pages/pacientes/tutor-status-modal.component.*`
- `src/app/pages/pacientes/contacto-emergencia-modal.component.*`
- `src/app/pages/pacientes/paciente-ficha-ingreso.page.*`
- `src/app/pages/pacientes/paciente-resumen.page.*`
- `src/app/pages/pacientes/paciente-resumen.models.ts`
- `src/app/pages/pacientes/ficha-ingreso.models.ts`
- `src/app/pages/pacientes/ficha-ingreso.service.ts`
- `src/app/pages/pacientes/ficha-ingreso-estado-modal.component.*`
- `src/app/pages/pacientes/ficha-ingreso-revisiones-modal.component.*`
- `src/app/pages/pacientes/consentimiento-form-modal.component.*`
- `src/app/pages/pacientes/consentimiento-revoke-modal.component.*`
- `src/app/pages/pacientes/consentimiento-tipos-modal.component.*`
- `src/app/pages/pacientes/observacion-form-modal.component.*`

**API consumida:**

| Entidad | Endpoints |
|---|---|
| Pacientes | `GET/POST /api/pacientes/pacientes`, `GET/PATCH /pacientes/{id}`, `GET /opciones`, `POST /{id}/estado`, `DELETE /{id}` |
| Tutores del paciente | `GET/POST /pacientes/{id}/tutores`, `POST /{tutorId}/principal`, `DELETE /{tutorId}` |
| Tutores | `GET/POST /api/pacientes/tutores`, `GET /tutores/opciones`, `GET /tutores/exportar`, `GET/PATCH /tutores/{id}`, `POST /tutores/{id}/estado`, `DELETE /tutores/{id}` → 409 |
| Contactos de emergencia | `GET/POST /pacientes/{id}/contactos-emergencia`, `PATCH/DELETE /contactos-emergencia/{contactoId}` |
| Ficha de ingreso 04.03 | `GET/POST /pacientes/{id}/ficha-ingreso`, `GET/PATCH /ficha-ingreso/{fichaId}`, `POST /{fichaId}/completar`, `/archivar`, `/reactivar`, `GET /{fichaId}/revisiones` |
| Consentimientos 04.03 | `GET/POST /pacientes/{id}/ficha-ingreso/{fichaId}/consentimientos`, `POST /{consentimientoId}/revocar`, `GET/POST/PATCH /ficha-ingreso/consentimientos/tipos` |
| Observaciones 04.03 | `GET/POST /pacientes/{id}/ficha-ingreso/{fichaId}/observaciones`, `DELETE /{observacionId}` → 409 |
| Búsqueda/resumen 04.04 | `GET /pacientes` extendido (tutor, apellido), `GET /pacientes/{id}/resumen`, `GET /{id}/resumen/indicadores`, `GET /pacientes/exportar` (CSV) |

**Funcionalidad:**

- Listado paginado con búsqueda por nombre/documento/código, filtros por estado, sucursal de registro y “solo sin diagnóstico”, orden y paginación. El filtro por tipo de diagnóstico está deshabilitado hasta el módulo 05; el de sucursal de inscripción, hasta el 06.
- La tabla no muestra alergias, condiciones ni observaciones.
- Ficha con datos, edad calculada por el backend, estado, sucursal de registro, diagnóstico o “sin diagnóstico definido”, observaciones, última modificación y aviso de auditoría.
- Datos sensibles (alergias/condiciones) solo con `can.view_sensibles`; si no, tarjeta protegida. El backend nunca los envía sin permiso.
- Alta en modal con tutor principal nuevo o existente. El paciente no puede quedar activo sin tutor. Si el submódulo no estuviera disponible, el submit se bloquea con mensaje explícito.
- Edición en modal reutilizando la ficha cargada (sin GET extra); campos sensibles bajo `app-switch` y permiso.
- Cambio de estado con transiciones permitidas y motivo obligatorio según la regla. `PATIENT_TUTOR_REQUIRED` se muestra si falta tutor para activar.
- Duplicados: bloqueo duro por documento y confirmación con motivo para coincidencias por nombre/fecha. Los datos fuera de alcance no se muestran; “Abrir ficha” navega y audita.
- Sección de tutores real (04.02 Fase A): principal, agregar existente/nuevo, hacer principal con motivo cuando se reemplaza y quitar. El backend impide quitar el principal de un paciente activo.
- Listado standalone de tutores con búsqueda, filtros por estado/sucursal, orden y paginación. El teléfono se muestra enmascarado (`712***67`) salvo que el usuario tenga `tutor.ver_contacto`.
- Botón **Exportar Excel** visible con `tutor.exportar`; descarga un CSV compatible con Excel respetando filtros y alcance. La exportación queda auditada en backend.
- Ficha standalone de tutor con identificación, contacto, estado, motivo de desactivación, última modificación y pacientes asociados. La consulta se audita y es fail-closed.
- Alta/edición de tutor en modal con catálogo de parentescos y sucursal de registro. Si el tutor está compartido con sucursales fuera del alcance, el modal deshabilita identidad y solo permite contacto.
- Activación/desactivación con motivo obligatorio al desactivar; se informa si el tutor es principal de un paciente activo. No hay botón de eliminación: el `DELETE` siempre es 409.
- Asociación de tutor existente con parentesco por relación; el alta de paciente usa el catálogo de parentescos y envía `parentesco_id`.
- Contactos de emergencia adicionales en la ficha del paciente: listado, alta, edición y eliminación en modal. Solo se muestran con `paciente.ver_contacto_emergencia` y se gestionan con `paciente.editar_contacto_emergencia`; el teléfono usa la misma normalización que los tutores.
- Ficha de ingreso 04.03 Fase A en ruta hija `/pacientes/:id/ficha-ingreso`, con carga diferida y auditoría explícita: crear borrador, consultar, editar, completar, archivar, reactivar y ver revisiones. Los campos sensibles se muestran con `ficha_ingreso.ver_sensibles`; sin permiso se muestran protegidos. Los contactos de emergencia existentes se muestran en modo lectura y se administran desde la ficha del paciente. No hay botón de exportación; PDF y módulo 06 quedan pendientes.
- Consentimientos 04.03 Fase B en la misma ficha: vigentes e historial, alta de otorgado/negado con tipo, tutor y fecha, revocación con motivo y catálogo administrable por Superadmin. Sin tutores activos o con la ficha archivada se muestran los bloqueos y se ocultan las acciones. El motivo libre se muestra solo con permiso de revocación o `ficha_ingreso.ver_sensibles`; la bitácora no lo guarda.
- Observaciones fechadas 04.03 Fase C en la misma ficha: listado cronológico, alta con fecha y texto, y corrección opcional referenciando una observación anterior. No hay edición ni eliminación. La ficha archivada bloquea el alta. Sin `ficha_ingreso.ver_sensibles` el texto se muestra protegido y no se permite agregar.
- Búsqueda 04.04 en `/pacientes`: nombre/apellido/documento/código y tutor principal, con teléfono solo si `tutor.ver_contacto`; orden por apellido, fecha de nacimiento o estado; ayuda visible y filtros de inscripción/servicio/pago deshabilitados hasta 06/08. La fila abre la ficha resumen.
- Ficha resumen 04.04 en `/pacientes/:id/resumen`: datos básicos, banderas sensibles, tutores y contactos con máscara/permiso, y bloques de servicios, pago, asistencia, vencimiento, sucursales y alerta con estado “no disponible” explícito mientras no existan 06/07/08/09. Incluye “Actualizar indicadores”, “Ver ficha completa” y “Ver ficha de ingreso” si corresponde. No permite editar.
- Exportación CSV 04.04 desde `/pacientes` con `paciente.exportar_listado`; columnas mínimas sin teléfonos ni datos clínicos. PDF no se muestra: pendiente de infraestructura.
- Errores 422 por campo, 409 de concurrencia con recarga, 409 de duplicado, 403/404/503 con `app-alert`. `503 AUDIT_UNAVAILABLE` no muestra la ficha (fail-closed).
- Sin prefetch: la ficha solo se carga al navegar a `/pacientes/:id`; cada apertura queda auditada.
- Sin botón de exportación (pendiente de infraestructura) y sin datos mock.

**Componentes reutilizados:** `app-page-breadcrumb`, `app-component-card`, `app-button`, `app-badge`, `app-alert`, `app-pagination`, `app-modal`, `TABLE_IMPORTS`, `input[app-input]`, `app-select-field`, `textarea[app-textarea]`, `app-switch` y `ToastService`. La fecha usa Flatpickr mediante `app-paciente-date-input`, con `maxDate: today`.

**Permisos y alcance:** el padre `/pacientes` acepta `paciente.ver` o `tutor.ver`; cada hijo exige el permiso de su pantalla (`paciente.ver` o `tutor.ver`). El sidebar oculta Pacientes y Tutores según permiso. Sin alcance global, el usuario solo ve pacientes/tutores de sus sucursales; la ficha fuera de alcance responde 404. La API devuelve `can` de pantalla y por fila; la UI solo oculta acciones, el backend revalida.

**Estado:** 04.01 Fase 1, 04.02 Fases A y B, 04.03 Fases A/B/C y 04.04 Fases A/B/C implementados en lo que no depende de infraestructura. Incluye búsqueda por tutor, ficha resumen con bloques `no_disponible`, auditoría de lectura, exportación CSV y permisos. Pendientes de 04.03: PDF y vínculo real con la entrevista 06. Pendientes de 04.04: PDF del listado, indicadores reales de 06/07/08/09 y alerta de pago. Pendientes generales: PDF de tutores/ficha de ingreso, consumo del teléfono por la alerta del módulo 09, catálogo 05, filtro/visibilidad 06, ejecución 07/08 e importación CSV.

### 27. Catálogo de servicios

**Ruta:** `/catalogo` (se mantiene la ruta existente; reemplaza el placeholder).
**Entrada de sidebar:** `Catálogo` (visible con `servicios.ver`).
**Guard:** `permissionGuard` con `areas.ver` o `servicios.ver`.

**Archivos:**

- `src/app/pages/catalogo-servicios/servicios/servicios.page.ts`
- `src/app/pages/catalogo-servicios/servicios/servicios.page.html`
- `src/app/pages/catalogo-servicios/servicios/servicios.routes.ts`
- `src/app/pages/catalogo-servicios/servicios/servicios.service.ts`
- `src/app/pages/catalogo-servicios/servicios/servicios.models.ts`

**API consumida:**

| Entidad | Endpoints |
|---|---|
| Áreas | `GET/POST /api/catalogo-servicios/areas`, `GET/PATCH /areas/{id}`, `POST /{id}/activar`, `POST /{id}/desactivar`, `DELETE /{id}` → `409` |
| Servicios | `GET/POST /api/catalogo-servicios/servicios`, `GET/PATCH /servicios/{id}`, `POST /{id}/activar`, `POST /{id}/desactivar`, `DELETE /{id}` → `409` |
| Tipos de servicio | `GET/POST /api/catalogo-servicios/tipos-servicio`, `GET/PATCH /tipos-servicio/{id}`, `POST /{id}/activar`, `POST /{id}/desactivar`, `DELETE /{id}` → `409` |

**Funcionalidad:**

- Una sola página con tabs propias: **Servicios** (default), **Áreas** y **Tipos de servicio**.
- Servicios: búsqueda, filtros por área, tipo y estado, orden por nombre/área/tipo/duración/estado y paginación. La tabla muestra área con swatch de color, tipo, duración, estado y última modificación.
- Ficha de servicio en `app-modal` con área, tipo, duración, estado, descripción y última modificación.
- Áreas: búsqueda, filtro por estado, orden, servicios activos, color, estado y última modificación.
- Alta/edición de área con nombre, descripción, color (picker nativo + hex con validación) y estado inicial. El color se usa solo en el swatch/etiqueta del área.
- Tipos de servicio: búsqueda, filtro por estado, alta/edición y cambio de estado.
- Cambio de estado con motivo obligatorio; si el área tiene servicios activos se muestra el `409 AREA_CON_SERVICIOS_ACTIVOS` con el conteo y acceso a “Ver servicios del área”.
- `409 VERSION_CONFLICT` con opción de recargar; `422` por campo; `403`/`401`/`503` con alerta. El formulario conserva lo digitado si falla la red.
- Controles de escritura ocultos si el `can` correspondiente es `false`. El backend revalida permisos.
- Sin botón de eliminación: las entidades se desactivan.
- Sin exportación: RF-C17 pendiente de infraestructura, sin botón.

**Componentes reutilizados:** `app-page-breadcrumb`, `app-component-card`, `app-button`, `app-badge`, `app-alert`, `app-pagination`, `app-modal`, `TABLE_IMPORTS`, `input[app-input]`, `app-select-field`, `textarea[app-textarea]`, `app-switch` y `ToastService`.

**Permisos:** `areas.ver`/`servicios.ver` para consultar; `areas.editar`/`servicios.editar` para crear, editar, cambiar color o estado. Administración y Recepción solo consultan; Superadmin administra.

**Estado:** submódulo 01 implementado contra la API real. Pendientes: exportación PDF/Excel, migración inicial desde planilla del cliente y consolidación del mapeo `Area` con 01.02.

### 28. Tarifas y categorías

**Ruta:** `/catalogo-servicios/tarifas`.
**Entrada de sidebar:** `Tarifas` (visible con `tarifas.ver`).
**Guard:** `permissionGuard` con `tarifas.ver` o `categorias.ver`.

**Archivos:**

- `src/app/pages/catalogo-servicios/tarifas/tarifas.page.ts`
- `src/app/pages/catalogo-servicios/tarifas/tarifas.page.html`
- `src/app/pages/catalogo-servicios/tarifas/tarifas.routes.ts`
- `src/app/pages/catalogo-servicios/tarifas/tarifas.service.ts`
- `src/app/pages/catalogo-servicios/tarifas/tarifas.models.ts`
- `src/app/pages/catalogo-servicios/tarifas/tarifa-date-input.component.ts`

**API consumida:**

| Entidad | Endpoints |
|---|---|
| Categorías | `GET/POST /api/catalogo-servicios/categorias-tarifa`, `GET/PATCH /{id}`, `POST /{id}/activar`, `POST /{id}/desactivar`, `DELETE /{id}` → `409` |
| Tarifas | `GET/POST /api/catalogo-servicios/tarifas`, `GET/PATCH /{id}`, `POST /{id}/cerrar-vigencia`, `DELETE /{id}` → `409` |
| Aplicable | `GET /api/catalogo-servicios/tarifas/aplicable?servicio_id&sucursal_id&categoria_tarifa_id&fecha` |

**Funcionalidad:**

- Una sola página con tabs propias: **Tarifas** (default) y **Categorías**.
- Tarifas: búsqueda por servicio, filtros por servicio, sucursal (incluye “Globales”), categoría y estado de vigencia; orden y paginación.
- Tabla con servicio/área, categoría, sucursal/Global, monto `Bs 0.00`, vigencia, estado (`Vigente`, `Futura`, `Cerrada`) y acciones.
- Ficha de tarifa en `app-modal`.
- Alta/edición con servicio (API del 01), categoría, sucursal, monto y vigencia desde/hasta. En edición, `vigente_hasta` no se edita: se cierra con la acción específica.
- “Cerrar vigencia” con fecha fin y motivo obligatorio.
- “Consultar tarifa aplicable” con servicio, sucursal, categoría y fecha; muestra monto, origen sucursal/global o “sin tarifa aplicable”.
- Categorías: búsqueda, filtro por estado, tarifas vigentes/totales, alta/edición y activación/desactivación con motivo.
- `409 TARIFA_SOLAPADA` con detalle del conflicto; `409 CATEGORIA_CON_TARIFAS_VIGENTES`; `409 TARIFA_CERRADA`/`TARIFA_YA_CERRADA`; `409 VERSION_CONFLICT`.
- `422` por campo, `403`/`401`/`503` con alerta. El formulario conserva lo digitado si falla la red.
- Controles de escritura ocultos según `can` de pantalla y `can` por fila de tarifa.
- Sin eliminación y sin exportación (RF-T18 pendiente, sin botón).
- Montos como string, nunca `float`; fechas con Flatpickr (`app-tarifa-date-input`).

**Componentes reutilizados:** `app-page-breadcrumb`, `app-component-card`, `app-button`, `app-badge`, `app-alert`, `app-pagination`, `app-modal`, `TABLE_IMPORTS`, `input[app-input]`, `app-select-field`, `textarea[app-textarea]`, `app-switch`, `SucursalesService`, `CatalogoServiciosService` del 01 y `ToastService`.

**Permisos:** `tarifas.ver`/`categorias.ver` para consultar; `tarifas.editar` para tarifas (según alcance por sucursal); `categorias.editar` para categorías (Superadmin). Administración edita tarifas de sus sucursales; Recepción solo consulta.

**Estado:** submódulo 02 implementado contra API real. Pendientes: selección de categoría en inscripción (06), integración de pagos (08), exportación PDF/Excel y migración inicial de tarifas.

### 29. Tipos de diagnóstico

**Ruta:** `/catalogo-servicios/tipos-diagnostico`.
**Entrada de sidebar:** `Diagnósticos` (visible con `tipos_diagnostico.ver`).
**Guard:** `permissionGuard` con `tipos_diagnostico.ver`.

**Archivos:**

- `src/app/pages/catalogo-servicios/tipos-diagnostico/tipos-diagnostico.page.ts`
- `src/app/pages/catalogo-servicios/tipos-diagnostico/tipos-diagnostico.page.html`
- `src/app/pages/catalogo-servicios/tipos-diagnostico/tipos-diagnostico.routes.ts`
- `src/app/pages/catalogo-servicios/tipos-diagnostico/tipos-diagnostico.service.ts`
- `src/app/pages/catalogo-servicios/tipos-diagnostico/tipos-diagnostico.models.ts`

**API consumida:**

| Entidad | Endpoints |
|---|---|
| Tipos de diagnóstico | `GET/POST /api/catalogo-servicios/tipos-diagnostico`, `GET/PATCH /tipos-diagnostico/{id}`, `POST /{id}/activar`, `POST /{id}/desactivar`, `DELETE /{id}` → `409` |
| Requisitos | `GET /api/catalogo-servicios/tipos-diagnostico/{id}/especialidades-requeridas` |
| Catálogos | `GET /api/catalogo-servicios/servicios` (filtra `tipo_servicio.codigo = diagnostico_evaluacion`) y `GET /api/profesionales/especialidades` |

**Funcionalidad:**

- Listado con búsqueda por nombre/descripción, filtros por estado y especialidad, orden por tipo/estado/días/última modificación y paginación.
- Tabla con tipo y descripción, servicio y área, días estimados, especialidades requeridas con cantidad, estado y última modificación.
- Ficha del tipo en `app-modal` con servicio, área, días, versión, descripción y especialidades requeridas; permite pasar a edición.
- Alta/edición con servicio (solo servicios activos de tipo diagnóstico/evaluación), nombre, descripción, días estimados y configurador de especialidades con cantidad mínima. El estado inicial se define con `app-switch`; en edición el estado se cambia solo con las acciones de activar/desactivar.
- Validación en cliente de al menos una especialidad, sin duplicados y cantidad `>= 1`; los errores `422` del backend se muestran por campo, incluidos los de las filas de especialidades.
- Activación/desactivación con motivo obligatorio y `version`; `409 VERSION_CONFLICT` muestra alerta y permite recargar.
- Sin eliminación: el botón no existe y el `DELETE` de la API responde `409`. Sin exportación (RF-D13 pendiente, sin botón).
- Controles de escritura ocultos según `can.tipos_diagnostico`; el backend revalida permisos.
- Los catálogos de servicios y especialidades son reales; si fallan se muestra una alerta y no se usan datos mock.

**Componentes reutilizados:** `app-page-breadcrumb`, `app-component-card`, `app-button`, `app-badge`, `app-alert`, `app-pagination`, `app-modal`, `TABLE_IMPORTS`, `input[app-input]`, `app-select-field`, `textarea[app-textarea]`, `app-switch`, `CatalogoServiciosService`, `ProfesionalesService` y `ToastService`.

**Permisos:** `tipos_diagnostico.ver` para consultar; `tipos_diagnostico.editar` para crear, editar y cambiar estado. Superadmin administra; Administración y Recepción solo consultan.

**Estado:** submódulo 03 implementado contra API real. Pendientes: exportación PDF/Excel, integración del tipo en la ficha de paciente (04), bloqueo de tipos inactivos en inscripciones (06) y snapshot de requisitos en diagnósticos (11).

---

## Paleta de colores

Definida en `src/styles.css` dentro de `@theme`.

| Token | Color | Uso |
|---|---|---|
| `brand-500` | `#671c61` | Color primario: botones, links, sidebar activo |
| `brand-600` | `#5a1855` | Hover del primario |
| `secondary-400` | `#d27eba` | Color secundario |
| `accent-500` | `#f9733f` | Acento / llamadas de atención |
| `highlight-500` | `#ffbd5d` | Resaltados |
| `white` | `#fdfefe` | Fondo claro |
| `gray-900` | `#000000` | Fondo oscuro |

Los gráficos, el calendario, Flatpickr y los focus rings usan estos tokens en lugar de azules hardcodeados.

---

## Dependencias principales añadidas

- `@angular/cdk`
- `@spartan-ng/brain`
- `@fullcalendar/angular` + `fullcalendar` + `temporal-polyfill`
- `apexcharts` + `ng-apexcharts`
- `flatpickr`
- `tailwindcss` + `@tailwindcss/postcss` + `postcss`
- `tw-animate-css`
- `zone.js`
- `clsx`

No se agregaron `swiper` ni `jsvectormap` porque sus componentes no forman parte de esta entrega.

---

## Qué se dejó fuera

- Dashboards de demostración (Ecommerce, Analytics, Marketing, Stocks, SaaS).
- Profile.
- FAQs, Pricing Tables, File Manager.
- Tasks y Kanban.
- Coming Soon.
- Carrusel, mapas vectoriales, avatares, tabs y popovers no solicitados. Los diálogos de las páginas de negocio usan el modal compartido `app-modal`; las tabs de salas/ambientes siguen siendo propias de esa página.
- Exportación PDF/Excel de parámetros (RF-015), del catálogo de servicios (RF-C17) y de tarifas (RF-T18): sin librerías instaladas y sin botón en la UI.
- Tarifas: selección de categoría dentro del flujo de inscripción (06) e integración con pagos (08). El submódulo 02 expone la API y el contrato de resolución.
- Exportaciones de usuarios/matriz/bitácora/profesionales/pacientes y envío automático de contraseña temporal (pendiente de infraestructura).
- Persistencia real de asignaciones a turnos/diagnósticos (módulo 07). Los contratos/stubs de Fase 3 ya están implementados en backend.
- Asignación de profesionales a turnos/diagnósticos (módulo 07): solo se documentan los contratos.
- 04.02 Fase C: PDF de tutores y enlace de WhatsApp consumido por el módulo 09. El CSV de tutores ya está implementado.
- 04.03 Fase C: PDF y entrevista 06 (las observaciones fechadas ya están implementadas).
- 04.04: PDF del listado, indicadores reales de 06/07/08/09, alternancia de sucursal y alerta de pago. La búsqueda, la ficha resumen y el CSV ya están implementados.
- Integración de tipos de diagnóstico en pacientes (04 con 05): el catálogo ya existe en `/catalogo-servicios/tipos-diagnostico`, pero en la ficha de paciente el campo queda “sin diagnóstico definido” y el filtro deshabilitado hasta habilitar `DIAGNOSTICOS_DISPONIBLES`.
- Filtro y visibilidad por sucursal de inscripción vigente (06), y bloqueo real de inscripciones/turnos (06/07).
- Importación CSV de pacientes: no hay planilla del cliente; técnicamente viable sin librerías.
- Cifrado de campo de datos clínicos (`encrypted`): no implementado por defecto; se evalúa con el cliente.
- Registro, recuperación de contraseña y verificación en dos pasos.
- Widget promocional del sidebar.

---

## Verificación

```bash
npm install
npm run build
```

Resultado esperado: compilación exitosa en `dist/talitacumi`.

No se ejecutó `ng serve` ni se levantó el servidor.

---

## Notas

- Todos los componentes son standalone.
- Se usa la sintaxis moderna `@if` / `@for`.
- El layout y las rutas están preparados para implementar cada módulo de forma independiente.
- La autenticación es real desde la Fase 1 del módulo 02: token Sanctum en `sessionStorage`, interceptor HTTP, `authGuard`/`guestGuard`/`permissionGuard` y cambio de contraseña forzado. El alcance real por sucursal y la pantalla de usuarios están en la Fase 2; la matriz de roles y permisos en la Fase 3; la bitácora en la Fase 4.
- La página `/organizacion/sucursales` ya consume la API real con el token del interceptor. El alcance por sucursal es real desde la Fase 2: Administración y Recepción ven solo sus sucursales asignadas; las operaciones fuera de alcance responden `403`.
- La página `/organizacion/salas-ambientes` también consume la API real, con cuatro secciones y overlays propios. No se agregaron dependencias nuevas.
- La página `/organizacion/configuracion` consume la API real, agrupa parámetros por categoría (incluida la nueva categoría `seguridad`) y usa overlays propios para ficha, edición, restauración e historial. `/configuracion` redirige a la ruta canónica.
- La pantalla `/cambiar-password` es la única operación permitida cuando el usuario tiene contraseña temporal; el resto de las rutas se redirige allí.
- **Estado Fase 4:** consulta/detalle de bitácora, filtros, scoping, catálogo de acciones, reconstrucción por fecha y mecanismo de auditoría de datos sensibles/exportaciones implementados. Solo quedan las exportaciones PDF/Excel y los consumidores de los módulos 04/08/11.
- La página `/profesionales` consume la API real con dos tabs propias (Directorio y Especialidades), ficha, modales de alta/edición/estado y modal de sucursales de trabajo. El sidebar la oculta sin `profesional.ver`.
- No se agregaron datos mock ni dependencias nuevas para sucursales, salas/ambientes, configuración, profesionales ni autenticación. La exportación PDF/Excel sigue fuera de alcance y no se muestra el botón.
- `npm run build` se ejecutó correctamente después de implementar el módulo.
- No se realizó commit.

---

### 30. Inscripciones a salas grupales

**Ruta:** `/inscripciones-atenciones/salas-grupales` (la ruta heredada `/inscripciones` redirige).
**Entrada de sidebar:** grupo `Inscripciones` → `Salas grupales` (visible con `inscripcion.ver`).
**Guard:** `permissionGuard` con `inscripcion.ver`.

**Archivos:**

- `src/app/pages/inscripciones-atenciones/salas-grupales/salas-grupales.page.ts`
- `src/app/pages/inscripciones-atenciones/salas-grupales/salas-grupales.page.html`
- `src/app/pages/inscripciones-atenciones/salas-grupales/salas-grupales.routes.ts`
- `src/app/pages/inscripciones-atenciones/salas-grupales/salas-grupales.service.ts`
- `src/app/pages/inscripciones-atenciones/salas-grupales/salas-grupales.models.ts`
- `src/app/pages/inscripciones-atenciones/salas-grupales/inscripcion-paciente-search.component.ts`
- `src/app/pages/inscripciones-atenciones/salas-grupales/inscripcion-date-input.component.ts`
- `src/app/pages/inscripciones-atenciones/salas-grupales/inscripcion-comprobante.component.ts`

**API consumida:**

| Método | Endpoint | Acción |
|---|---|---|
| GET | `/api/inscripciones-atenciones/salas-grupales` | Listado paginado con filtros |
| GET | `/api/inscripciones-atenciones/salas-grupales/monto-esperado` | Vista previa del monto |
| GET | `/api/inscripciones-atenciones/salas-grupales/{id}` | Ficha |
| GET | `/api/inscripciones-atenciones/salas-grupales/{id}/renovacion` | Fechas y tarifa propuestas |
| POST | `/api/inscripciones-atenciones/salas-grupales` | Alta |
| PATCH | `/api/inscripciones-atenciones/salas-grupales/{id}` | Edición |
| POST | `/api/inscripciones-atenciones/salas-grupales/{id}/renovar` | Renovación |
| POST | `/api/inscripciones-atenciones/salas-grupales/{id}/retirar` | Baja |
| GET | `/api/inscripciones-atenciones/salas-grupales/{id}/pago` | Estado de pago (stub 503) |
| POST | `/api/inscripciones-atenciones/salas-grupales/{id}/pago` | Inicio de registro de pago (stub 503) |
| GET | `/api/inscripciones-atenciones/salas-grupales/{id}/asistencia` | Asistencia (stub 503) |
| GET | `/api/inscripciones-atenciones/salas-grupales/{id}/turnos-futuros` | Pre-chequeo de turnos (stub 503) |
| GET | `/api/inscripciones-atenciones/salas-grupales/{id}/comprobante` | Datos del comprobante |
| GET | `/api/inscripciones-atenciones/salas-grupales/{id}/comprobante/pdf` | PDF pendiente (503) |
| GET | `/api/inscripciones-atenciones/salas-grupales/exportar` | Exportación pendiente (503) |

**Funcionalidad:**

- Listado paginado con filtros por sucursal, sala, paciente (autocompletado por nombre/apellido/CI/código), mes, año y estado; orden por período, monto o estado.
- Alta en modal con búsqueda de paciente, tutor responsable, sucursal, sala, servicio de sala grupal, categoría, fechas, observaciones y vista previa del monto calculada por el backend.
- Bloqueo de paciente no activo con mensaje “Debe reactivar al paciente antes de inscribir”.
- Confirmación explícita cuando la tarifa vigente cambió (`409 TARIFA_CAMBIO`).
- Errores claros de duplicidad, sala inactiva, sucursal fuera de alcance y fechas inválidas.
- Ficha en modal con resumen, pago, asistencia, comprobante, vínculo de renovación y datos de baja.
- Edición de fechas, servicio, categoría y observaciones; paciente, tutor, sucursal y sala son inmutables.
- Renovación con fechas propuestas, tarifa vigente y vínculo con la inscripción anterior.
- Baja con motivo cerrado, detalle, fecha y pre-chequeo separado de turnos futuros; si Agenda no está disponible, se informa y la baja continúa.
- Comprobante imprimible con datos reales del centro, paciente, tutor, sala, período y leyenda de que no es factura.
- Enlace `wa.me` solo en la ficha y solo con `tutor.ver_contacto`.
- Pagos y asistencia se muestran como “No disponible” mientras los módulos 08/07 no existan; nunca con valores falsos.
- Sin eliminación física y sin botón de exportación; PDF/Excel pendientes de infraestructura.

**Componentes reutilizados:** `app-page-breadcrumb`, `app-component-card`, `app-button`, `app-badge`, `app-alert`, `app-pagination`, `app-modal`, `TABLE_IMPORTS`, `input[app-input]`, `app-select-field`, `textarea[app-textarea]`, Flatpickr, `ToastService`, `SucursalesService`, `SalasAmbientesService`, `CatalogoServiciosService`, `TarifasService` y `PacientesService`.

**Permisos:** `inscripcion.ver` para acceder; `inscripcion.crear` para alta; `inscripcion.editar` para modificar; `inscripcion.renovar` para renovar; `inscripcion.retirar` para baja. Recepción crea/consulta/renueva; Administración además edita y da de baja. El backend revalida permisos y alcance por sucursal.

**Estado:** submódulo implementado contra API real. Pendientes: Pagos (08), Asistencia/Agenda (07), PDF real y exportación PDF/Excel, y el flujo de ajuste de RF-009 cuando existan pagos.

### 31. Paquetes de sesiones individuales

**Ruta:** `/inscripciones-atenciones/paquetes-sesiones`.
**Entrada de sidebar:** grupo `Inscripciones` → `Paquetes de sesiones` (visible con `paquete.ver`).
**Guard:** `permissionGuard` con `paquete.ver`.

**Archivos:**

- `src/app/pages/inscripciones-atenciones/paquetes-sesiones/paquetes-sesiones.page.ts`
- `src/app/pages/inscripciones-atenciones/paquetes-sesiones/paquetes-sesiones.page.html`
- `src/app/pages/inscripciones-atenciones/paquetes-sesiones/paquetes-sesiones.routes.ts`
- `src/app/pages/inscripciones-atenciones/paquetes-sesiones/paquetes-sesiones.service.ts`
- `src/app/pages/inscripciones-atenciones/paquetes-sesiones/paquetes-sesiones.models.ts`
- `src/app/pages/inscripciones-atenciones/paquetes-sesiones/paquete-comprobante.component.ts`

Reutiliza `InscripcionPacienteSearchComponent` y `InscripcionDateInputComponent` del submódulo de Salas Grupales sin modificarlos.

**API consumida:**

| Método | Endpoint | Acción |
|---|---|---|
| GET | `/api/inscripciones-atenciones/paquetes-sesiones` | Listado paginado con filtros |
| GET | `/api/inscripciones-atenciones/paquetes-sesiones/opciones` | Defaults de cantidad y duración |
| GET | `/api/inscripciones-atenciones/paquetes-sesiones/monto-esperado` | Vista previa del monto total |
| GET | `/api/inscripciones-atenciones/paquetes-sesiones/{id}` | Ficha |
| GET | `/api/inscripciones-atenciones/paquetes-sesiones/{id}/renovacion` | Fechas, tarifa y configuración propuestas |
| GET | `/api/inscripciones-atenciones/paquetes-sesiones/{id}/consumo` | Consumo/saldo (stub 503) |
| GET | `/api/inscripciones-atenciones/paquetes-sesiones/{id}/turnos-futuros` | Pre-chequeo de turnos (stub 503) |
| GET | `/api/inscripciones-atenciones/paquetes-sesiones/{id}/pago` | Estado de pago (stub 503) |
| POST | `/api/inscripciones-atenciones/paquetes-sesiones/{id}/pago` | Inicio de pago (stub 503) |
| GET | `/api/inscripciones-atenciones/paquetes-sesiones/{id}/comprobante` | Datos del comprobante |
| GET | `/api/inscripciones-atenciones/paquetes-sesiones/{id}/comprobante/pdf` | PDF pendiente (503) |
| GET | `/api/inscripciones-atenciones/paquetes-sesiones/exportar` | Exportación pendiente (503) |
| POST | `/api/inscripciones-atenciones/paquetes-sesiones` | Alta |
| PATCH | `/api/inscripciones-atenciones/paquetes-sesiones/{id}` | Edición limitada |
| POST | `/api/inscripciones-atenciones/paquetes-sesiones/{id}/renovar` | Renovación |
| POST | `/api/inscripciones-atenciones/paquetes-sesiones/{id}/retirar` | Baja con motivo |

**Funcionalidad:**

- Listado paginado con filtros por sucursal, servicio, profesional, paciente (autocompletado) y rango de fechas; orden por período, cantidad, monto o estado.
- Alta en modal con paciente, tutor, sucursal, servicio de terapia individual, profesional opcional, categoría, cantidad de sesiones, días (lunes a sábado), hora, duración, fechas y observaciones.
- Vista previa del monto total calculada por el backend, monto por sesión, sesiones estimadas y advertencia cuando el período no alcanza.
- Confirmación explícita si la tarifa cambió (`409 TARIFA_CAMBIO`).
- Edición limitada a profesional, días, hora y observaciones; se informa que fechas/cantidad/servicio/categoría se cambian por renovación.
- Ficha con pestañas Resumen, Consumo, Pago y Comprobante; el consumo y el pago muestran “No disponible” mientras existan los stubs, sin inventar valores.
- Renovación con fechas propuestas por el backend (día siguiente y misma duración), configuración editable, detección de cambio de tarifa y vínculo con el origen.
- Baja con motivo cerrado, detalle obligatorio para “Otro”, fecha no futura y pre-chequeo de turnos separado.
- Comprobante imprimible con datos reales del centro, paciente, tutor, servicio, profesional, días/horario, período, sesiones y leyenda “No es factura”.
- Enlaces `wa.me` solo si el tutor tiene contacto visible.
- Sin eliminación física; la baja conserva el historial.

**Componentes reutilizados:** `app-page-breadcrumb`, `app-component-card`, `app-button`, `app-badge`, `app-alert`, `app-pagination`, `app-modal`, `TABLE_IMPORTS`, `input[app-input]`, `app-select-field`, `textarea[app-textarea]`, `InscripcionPacienteSearchComponent`, `InscripcionDateInputComponent`, `ToastService`, `SucursalesService`, `CatalogoServiciosService`, `TarifasService`, `ProfesionalesService` y `PacientesService`.

**Permisos:** `paquete.ver` para acceder y consultar; `paquete.crear` para alta; `paquete.editar` para modificar; `paquete.renovar` para renovar; `paquete.retirar` para baja. Recepción crea/consulta/renueva; Administración además edita y da de baja. El backend revalida permisos y alcance por sucursal.

**Estado:** submódulo implementado contra API real. Pendientes: Agenda/Turnos (07) para consumo y turnos futuros, Pagos (08) para estado/registro de pago, PDF real y exportación PDF/Excel.

### 32. Entrevistas y diagnósticos como atenciones

**Ruta:** `/inscripciones-atenciones/entrevista-diagnostico`.
**Entrada de sidebar:** grupo `Inscripciones` → `Entrevistas y diagnósticos` (visible con `atencion.ver`).
**Guard:** `permissionGuard` con `atencion.ver`.

**Archivos:**

- `src/app/pages/inscripciones-atenciones/entrevista-diagnostico/entrevista-diagnostico.page.ts`
- `src/app/pages/inscripciones-atenciones/entrevista-diagnostico/entrevista-diagnostico.page.html`
- `src/app/pages/inscripciones-atenciones/entrevista-diagnostico/entrevista-diagnostico.routes.ts`
- `src/app/pages/inscripciones-atenciones/entrevista-diagnostico/entrevista-diagnostico.service.ts`
- `src/app/pages/inscripciones-atenciones/entrevista-diagnostico/entrevista-diagnostico.models.ts`
- `src/app/pages/inscripciones-atenciones/entrevista-diagnostico/atencion-comprobante.component.ts`

**API consumida:**

| Método | Endpoint | Acción |
|---|---|---|
| GET | `/api/inscripciones-atenciones/entrevista-diagnostico/entrevistas` | Listado de entrevistas |
| GET | `/api/inscripciones-atenciones/entrevista-diagnostico/entrevistas/monto-esperado` | Preview de monto |
| GET | `/api/inscripciones-atenciones/entrevista-diagnostico/entrevistas/exportar` | Exportación pendiente (503) |
| POST | `/api/inscripciones-atenciones/entrevista-diagnostico/entrevistas` | Alta |
| GET/PATCH | `/api/inscripciones-atenciones/entrevista-diagnostico/entrevistas/{id}` | Ficha / edición |
| POST | `/api/inscripciones-atenciones/entrevista-diagnostico/entrevistas/{id}/retirar` | Baja |
| GET | `/api/inscripciones-atenciones/entrevista-diagnostico/entrevistas/{id}/pago` | Pago (stub 503) |
| GET | `/api/inscripciones-atenciones/entrevista-diagnostico/entrevistas/{id}/comprobante` | Comprobante |
| GET | `/api/inscripciones-atenciones/entrevista-diagnostico/diagnosticos` | Listado de diagnósticos |
| GET | `/api/inscripciones-atenciones/entrevista-diagnostico/diagnosticos/monto-esperado` | Preview de monto |
| GET | `/api/inscripciones-atenciones/entrevista-diagnostico/diagnosticos/requisitos` | Especialidades requeridas |
| GET | `/api/inscripciones-atenciones/entrevista-diagnostico/diagnosticos/exportar` | Exportación pendiente (503) |
| GET | `/api/inscripciones-atenciones/entrevista-diagnostico/entrevistas-previas` | Aviso de entrevista previa |
| POST | `/api/inscripciones-atenciones/entrevista-diagnostico/diagnosticos` | Alta |
| GET/PATCH | `/api/inscripciones-atenciones/entrevista-diagnostico/diagnosticos/{id}` | Ficha / edición |
| POST | `/api/inscripciones-atenciones/entrevista-diagnostico/diagnosticos/{id}/retirar` | Baja |
| POST | `/api/inscripciones-atenciones/entrevista-diagnostico/diagnosticos/{id}/vincular-entrevista` | Vincular entrevista |
| GET | `/api/inscripciones-atenciones/entrevista-diagnostico/diagnosticos/{id}/pago` | Pago (stub 503) |
| GET | `/api/inscripciones-atenciones/entrevista-diagnostico/diagnosticos/{id}/comprobante` | Comprobante |

**Funcionalidad:**

- Página con tabs Entrevistas y Diagnósticos.
- Tablas con filtros por sucursal, paciente, rango de fechas, estado; diagnósticos agregan tipo y profesional; orden y paginación.
- Entrevista: paciente, tutor, sucursal, servicio, categoría, fecha, notas y monto calculado por backend.
- Diagnóstico: paciente, sucursal, tipo, categoría, fechas, profesionales por especialidad, requisitos con cantidades, aviso de entrevista previa y monto calculado.
- Diagnóstico sin profesionales (“Sin asignar”) permitido; cobertura parcial bloqueada con el mensaje “Faltan profesionales requeridos por el tipo”.
- Omitir entrevista con motivo opcional; vinculación posterior de una entrevista existente.
- Confirmación de cambio de tarifa (`409 TARIFA_CAMBIO`).
- Ficha con tabs Resumen, Pago y Comprobante; baja con motivo/fecha y bloqueo de edición posterior.
- Pago, PDF y exportación muestran “No disponible” o responden 503 mientras los módulos/infraestructura no existan.
- Tablas, modales, badges, alertas, paginación y comprobante reutilizan los componentes y estilos del proyecto.

**Componentes reutilizados:** `app-page-breadcrumb`, `app-component-card`, `app-button`, `app-badge`, `app-alert`, `app-pagination`, `app-modal`, `TABLE_IMPORTS`, `input[app-input]`, `app-select-field`, `textarea[app-textarea]`, `InscripcionPacienteSearchComponent`, `InscripcionDateInputComponent`, `ToastService`, `SucursalesService`, `CatalogoServiciosService`, `TiposDiagnosticoService`, `TarifasService`, `ProfesionalesService` y `PacientesService`.

**Permisos:** `atencion.ver` para consultar; `atencion.crear` para alta; `atencion.editar` para modificar/vincular; `atencion.retirar` para baja; `atencion.exportar` reservado para cuando exista la infraestructura de exportación. Recepción consulta y crea; Administración además edita y da de baja; Superadmin todo. El backend revalida permisos y alcance por sucursal.

**Estado:** submódulo implementado contra API real. Pendientes: Pagos (08), Agenda/Turnos (07), Reportes (09), PDF/Excel y vínculo real con `EntrevistaDirectoryContract` de Pacientes.

### 33. Vigencia, vencimiento y renovación

**Ruta:** `/inscripciones-atenciones/vigencias`.
**Entrada de sidebar:** grupo `Inscripciones` → `Vigencias y renovaciones` (visible con `vigencia.ver`).
**Guard:** `permissionGuard` con `vigencia.ver`.

**Archivos:**

- `src/app/pages/inscripciones-atenciones/vigencias/vigencias.page.ts`
- `src/app/pages/inscripciones-atenciones/vigencias/vigencias.page.html`
- `src/app/pages/inscripciones-atenciones/vigencias/vigencias.routes.ts`
- `src/app/pages/inscripciones-atenciones/vigencias/vigencias.service.ts`
- `src/app/pages/inscripciones-atenciones/vigencias/vigencias.models.ts`
- `src/app/pages/inscripciones-atenciones/vigencias/vigencia-alerta.component.ts` (componente reutilizable RF-015; no integrado en Pacientes)

**API consumida:**

| Método | Endpoint | Acción |
|---|---|---|
| GET | `/api/inscripciones-atenciones/vigencias/panel` | Panel por vencer/vencidos |
| GET | `/api/inscripciones-atenciones/vigencias/reportes` | Reporte filtrable |
| GET | `/api/inscripciones-atenciones/vigencias/reportes/exportar` | Exportación (stub 503) |
| GET | `/api/inscripciones-atenciones/vigencias/pacientes/{id}/resumen` | Resumen RF-015 |
| GET | `/api/inscripciones-atenciones/vigencias/entidades/{tipo}/{id}/renovacion` | Preview anterior/vigente |
| POST | `/api/inscripciones-atenciones/vigencias/entidades/{tipo}/{id}/renovar` | Renovación individual |
| POST | `/api/inscripciones-atenciones/vigencias/renovaciones` | Renovación múltiple |
| GET/PATCH | `/api/inscripciones-atenciones/vigencias/configuracion/ventana` | Ventana de alerta |

**Funcionalidad:**

- Página con tabs **Panel**, **Reportes** y **Configuración**.
- Panel con tabs/selector de sucursal, filtros por tipo/estado, tabla con paciente, tutor, servicio, período, vencimiento, estado y saldo.
- Selección múltiple limitada al mismo paciente; renovación atómica.
- Renovación individual y múltiple en modal, con tarifa anterior vs vigente y confirmación explícita cuando cambió.
- No se trasladan sesiones: la nueva entidad conserva la cantidad pactada de su configuración.
- WhatsApp `wa.me` solo si hay teléfono visible y `tutor.ver_contacto`.
- Comprobante HTML reutilizado de Salas/Paquetes; el pago usa los endpoints de origen y tolera el stub 503.
- Reportes con filtros, validación de rango, mensaje de vacío y botones PDF/Excel que muestran el error 503 del backend si falta infraestructura.
- Configuración de ventana de alerta de 1 a 365 días con `vigencia.configurar`.
- Sin datos clínicos en panel/reportes.

**Componentes reutilizados:** `app-page-breadcrumb`, `app-component-card`, `app-button`, `app-badge`, `app-alert`, `app-pagination`, `app-modal`, `TABLE_IMPORTS`, `input[app-input]`, `app-select-field`, `InscripcionDateInputComponent`, `InscripcionComprobanteComponent`, `PaqueteComprobanteComponent`, `ToastService`, `SucursalesService`, `CatalogoServiciosService`, `SalasGrupalesService` y `PaquetesSesionesService`.

**Permisos:** `vigencia.ver`, `vigencia.reportes`, `vigencia.exportar`, `vigencia.configurar`; la renovación exige además `inscripcion.renovar` o `paquete.renovar`. Recepción consulta y renueva; Administración consulta reportes, renueva y configura.

**Estado:** implementado contra API real. Pendientes: Agenda (07) para saldo/asistencias reales, Pagos (08), PDF/Excel, integración del componente de alerta en Pacientes y widget del panel al iniciar sesión.

### 34. Estados del paciente y de la inscripción

**Ruta:** `/inscripciones-atenciones/estados`.
**Entrada de sidebar:** grupo `Inscripciones` → `Estados` (visible con `estado.ver`).
**Guard:** `permissionGuard` con `estado.ver`.

**Archivos:**

- `src/app/pages/inscripciones-atenciones/estados/estados.page.ts`
- `src/app/pages/inscripciones-atenciones/estados/estados.page.html`
- `src/app/pages/inscripciones-atenciones/estados/estados.routes.ts`
- `src/app/pages/inscripciones-atenciones/estados/estados.service.ts`
- `src/app/pages/inscripciones-atenciones/estados/estados.models.ts`
- `src/app/pages/inscripciones-atenciones/estados/estado-badge.component.ts`
- `src/app/pages/inscripciones-atenciones/estados/cambio-estado-modal.component.*`
- `src/app/pages/inscripciones-atenciones/estados/retiro-paciente-modal.component.*`
- `src/app/pages/inscripciones-atenciones/estados/historial-estados.component.ts`

**API consumida:**

| Método | Endpoint | Acción |
|---|---|---|
| GET | `/api/inscripciones-atenciones/estados/opciones` | Estados, acciones y motivos |
| GET | `/api/inscripciones-atenciones/estados/pacientes` | Listado de pacientes por estado |
| GET | `/api/inscripciones-atenciones/estados/pacientes/{id}/historial` | Historial del paciente |
| POST | `/api/inscripciones-atenciones/estados/pacientes/{id}/pausar` | Pausa de paciente |
| POST | `/api/inscripciones-atenciones/estados/pacientes/{id}/reactivar` | Reactivación de paciente |
| POST | `/api/inscripciones-atenciones/estados/pacientes/{id}/retirar` | Retiro con cascada |
| GET | `/api/inscripciones-atenciones/estados/pacientes/{id}/retiro/preview` | Inscripciones que se arrastran |
| GET | `/api/inscripciones-atenciones/estados/pacientes/{id}/retiro/prechequeo` | Advertencias de turnos/pago |
| GET | `/api/inscripciones-atenciones/estados/inscripciones` | Listado de salas/paquetes por estado efectivo |
| GET | `/api/inscripciones-atenciones/estados/inscripciones/{tipo}/{id}/historial` | Historial de la inscripción |
| POST | `/api/inscripciones-atenciones/estados/inscripciones/{tipo}/{id}/pausar` | Pausa |
| POST | `/api/inscripciones-atenciones/estados/inscripciones/{tipo}/{id}/reactivar` | Reactivación |
| POST | `/api/inscripciones-atenciones/estados/inscripciones/{tipo}/{id}/retirar` | Retiro delegado |
| GET | `/api/inscripciones-atenciones/estados/inscripciones/{tipo}/{id}/prechequeo-*` | Advertencias separadas |
| GET | `/api/inscripciones-atenciones/estados/reportes` | Reporte por estado |
| GET | `/api/inscripciones-atenciones/estados/reportes/exportar` | Exportación (stub 503) |

**Funcionalidad:**

- Tabs **Pacientes**, **Inscripciones** y **Reportes**.
- Pacientes: filtros por búsqueda, estado y sucursal; acciones Pausar, Reactivar, Retirar e Historial según permisos.
- Inscripciones: filtros por tipo, estado efectivo, sucursal, servicio y período; acciones Pausar, Reactivar, Retirar e Historial.
- Pausa y retiro exigen motivo cerrado + detalle; “Otro” exige texto.
- Retiro de paciente con preview de inscripciones activas/en pausa, confirmación explícita y mismo motivo/fecha.
- Prechequeos de turnos y pago como advertencias no bloqueantes; con stubs muestran “verificación no disponible”, nunca “sin turnos” o “sin saldo”.
- Historial en línea de tiempo con fecha, usuario, estado anterior, estado nuevo y motivo.
- Reportes con conteos por estado, filtros, paginación y botones PDF/Excel con `503` explícito si falta infraestructura.
- 409 por estado desactualizado con opción de recargar.
- Sin datos clínicos; colores solo con tokens `brand`, `success`, `warning`, `error`, `info` y `gray`.

**Componentes reutilizables:** `app-page-breadcrumb`, `app-component-card`, `app-button`, `app-badge`, `app-alert`, `app-pagination`, `app-modal`, `TABLE_IMPORTS`, `input[app-input]`, `app-select-field`, `textarea[app-textarea]`, `InscripcionDateInputComponent`, `ToastService`, `SucursalesService` y `CatalogoServiciosService`.

**Permisos:** `estado.ver`, `estado.reportes`, `estado.exportar`, `inscripcion.pausar`, `inscripcion.reactivar`; el retiro de inscripción exige `inscripcion.retirar`/`paquete.retirar`; el paciente exige `paciente.cambiar_estado` o `paciente.retirar`. Recepción consulta y pausa/reactiva inscripciones; Administración ejecuta los cambios de paciente y los retiros.

**Estado:** implementado contra API real. Pendientes: integración de los componentes en las fichas de Pacientes/Salas/Paquetes, motivos administrables en tabla, Agenda (07), Pagos (08), alertas de próximo pago y PDF/Excel.

### 35. Agenda semanal por sucursal

**Ruta:** `/agenda-turnos/agenda-semanal` (con redirect desde `/agenda`).
**Entrada de sidebar:** `Agenda` (visible con `turno.ver`).
**Guard:** `permissionGuard` con `turno.ver`.

**Archivos:**

- `src/app/pages/agenda-turnos/agenda-semanal/agenda-semanal.page.ts`
- `src/app/pages/agenda-turnos/agenda-semanal/agenda-semanal.page.html`
- `src/app/pages/agenda-turnos/agenda-semanal/agenda-semanal.routes.ts`
- `src/app/pages/agenda-turnos/agenda-semanal/agenda-semanal.service.ts`
- `src/app/pages/agenda-turnos/agenda-semanal/agenda-semanal.models.ts`
- `src/app/pages/agenda-turnos/agenda-semanal/agenda-semanal.constants.ts`
- `src/app/pages/agenda-turnos/agenda-semanal/agenda-semanal.utils.ts`
- `components/agenda-toolbar`, `agenda-filtros`, `agenda-calendario`, `agenda-vista-agrupada`, `turno-detalle-panel`, `resumen-semana`, `agenda-impresion`
- `src/app/core/services/agenda-refresh.service.ts`

**API consumida:**

| Método | Endpoint | Acción |
|---|---|---|
| GET | `/api/agenda-turnos/agenda-semanal` | Semana, turnos, resumen y avisos |
| GET | `/api/agenda-turnos/agenda-semanal/opciones` | Áreas, salas, servicios, profesionales y estados |
| GET | `/api/agenda-turnos/agenda-semanal/sucursales` | Sucursales asignadas y predeterminada |
| GET | `/api/agenda-turnos/agenda-semanal/turnos/{id}` | Detalle y acciones disponibles |
| GET | `/api/agenda-turnos/agenda-semanal/exportar` | PDF (503 mientras falta infraestructura) |

**Funcionalidad:**

- Selector de sucursal solo con las asignadas; navegación semana anterior/siguiente/hoy; día actual destacado.
- Grilla semanal FullCalendar 7 con plugins gratuitos (`timegrid`); sin `resource-timegrid` premium.
- Vistas **Semana**, **Por profesional** y **Por sala** con el mismo conjunto de datos agrupado. Grupos “Sin asignar” y “Sin sala”.
- Turnos con paciente, servicio, sala, estado con texto/icono, marca “Sin asignar” y color del área del Catálogo con texto de contraste. El color solo se aplica al bloque y se valida como hex.
- Filtros por área, sala, profesional (con “Sin asignar”), servicio y estado; debounce de 300 ms. Una sola fuente de verdad en backend.
- Resumen al pie por estado sobre turnos filtrados visibles.
- Detalle en panel lateral con datos operativos; sin edición directa ni drag-and-drop. Las acciones de 7.3 y 7.4 ya están integradas.
- Exportar PDF solo con `turno.exportar`; si falta infraestructura muestra el error del backend. Botón **Imprimir** con vista `@media print` de respaldo.
- Refresco sin recargar la página: `AgendaRefreshService` + polling configurable (`environment.agendaRefreshSeconds`, 60 s; 0 lo desactiva). Sin websockets.
- Mensajes “Sin turnos para esta semana”, “Sin turnos para este profesional” y error de sucursales no asignadas.
- Si un contrato de Pacientes/Profesionales/Salas falla, los campos muestran “No disponible” y la agenda sigue funcionando.

**Componentes reutilizados:** `app-page-breadcrumb`, `app-component-card`, `app-button`, `app-badge`, `app-alert`, `app-select-field`, `input[app-input]`, `ToastService`, `FullCalendarModule` y `AgendaRefreshService`.

**Permisos:** `turno.ver` para la ruta y las consultas; `turno.exportar` para el botón PDF. El backend revalida siempre.

**Estado:** implementado contra API real. Pendientes: PDF backend y 7.5 multi-profesional. Las acciones de asistencia, reprogramación y cancelación están integradas.

### 36. Programación de turnos y patrones de días

**Ruta:** `/agenda-turnos/programacion-turnos`.
**Entrada de sidebar:** `Programación` (visible con `turno.ver`).
**Guard:** `permissionGuard` con `turno.ver`.

**Archivos:**

- `src/app/pages/agenda-turnos/programacion-turnos/programacion-turnos.page.ts`
- `src/app/pages/agenda-turnos/programacion-turnos/programacion-turnos.page.html`
- `src/app/pages/agenda-turnos/programacion-turnos/programacion-turnos.routes.ts`
- `src/app/pages/agenda-turnos/programacion-turnos/programacion-turnos.service.ts`
- `src/app/pages/agenda-turnos/programacion-turnos/programacion-turnos.models.ts`
- `components/generar-turnos-wizard/generar-turnos-wizard.component.ts|html`

**API consumida:**

| Método | Endpoint | Acción |
|---|---|---|
| GET | `/api/agenda-turnos/programacion-turnos/origenes/{tipo}/{id}` | Datos del origen y si puede generar/regenerar |
| GET | `.../origenes/{tipo}/{id}/turnos` | Turnos ya generados |
| GET | `.../origenes/{tipo}/{id}/preview-generacion` | Previsualización sin persistir |
| POST | `.../origenes/{tipo}/{id}/generar` | Generación manual con idempotencia |
| GET | `.../origenes/{tipo}/{id}/preview-regeneracion` | Turnos a cancelar/preservar y nuevos |
| POST | `.../origenes/{tipo}/{id}/regenerar` | Regeneración transaccional |
| POST | `.../turnos/asignar-profesional` | Asignación por lote o subconjunto |
| GET/POST/PATCH | `.../feriados` | Catálogo de feriados |

`{tipo}` es `inscripcion_sala` o `paquete_sesiones`.

**Funcionalidad:**

- Pestaña **Programación**: carga un origen por tipo/ID o por query params (`tipo`, `id`, `accion`) desde las fichas; muestra paciente, servicio, sala, profesional, período, cantidad, estado, patrón y turnos existentes. Si el origen ya tiene turnos, ofrece Regenerar; si no, Generar.
- `GenerarTurnosWizardComponent` autocontenido y reutilizable, máximo 4 pasos:
  1. patrón y período del origen (solo lectura);
  2. previsualización con fecha, día, horas, estado y hallazgos (bloqueo/advertencia/informativo) con texto, no solo color; los bloqueos impiden continuar;
  3. profesional opcional con “Sin asignar” y “Profesional del origen”; el cambio recalcula la previsualización;
  4. confirmación con resumen, checkbox obligatorio si hay advertencias o sesiones faltantes, botón deshabilitado durante el guardado y clave de idempotencia por intento.
- Regeneración: muestra cantidades y listas de turnos a cancelar/preservar, incluidos asistidos, faltados y programados pasados sin marcar.
- Resultado final con creados, cancelados y preservados; al cerrar se recarga el origen y se llama a `AgendaRefreshService.notificarCambio()` para refrescar la agenda semanal.
- Pestaña **Feriados** (solo `turno.feriados`): filtro por año/sucursal, alta global o por sucursal y baja lógica. Sin precarga.
- Mensajes claros para sala sin patrón (“generación pendiente”), origen vencido/pausado/retirado, sucursal no asignada, advertencias no confirmadas y conflictos aparecidos entre preview y confirmación.
- Si Pacientes/Profesionales/Salas/Catálogo fallan, los nombres muestran “No disponible” sin romper el cálculo.

**Integración en fichas:** las fichas de Salas Grupales y Paquetes muestran “Generar turnos” con `turno.generar` o `turno.regenerar` y navegan con `tipo`, `id` y `accion=generar`. No se generan turnos automáticamente al crear, renovar o editar.

**Componentes reutilizados:** `app-page-breadcrumb`, `app-component-card`, `app-button`, `app-alert`, `app-select-field`, `input[app-input]`, `app-modal`, `ToastService`, `AgendaRefreshService` y los tokens de color de `styles.css`.

**Permisos:** `turno.ver` para la ruta; `turno.generar`, `turno.regenerar`, `turno.asignar_profesional` y `turno.feriados` para las acciones. El backend revalida permisos, origen y sucursal.

**Estado:** implementado contra API real. Pendiente: generación desde sala cuando Organización exponga el patrón (`SalaPatronContract`), PDF del preview (RNF-010) y la implementación real de los contratos de turnos futuros/consumo de Inscripciones.

### 37. Reprogramación y cancelación de turnos

**Ruta:** `/agenda-turnos/cambios-turnos`.
**Entrada de sidebar:** `Cambios de turnos` (visible con `turno.cancelar_masivo`).
**Guard:** `permissionGuard` con cualquiera de `turno.cancelar_masivo` o `turno.reporte_cambios`.

**Archivos:**

- `src/app/pages/agenda-turnos/cambios-turnos/cambios-turnos.page.ts|html|routes.ts|service.ts|models.ts`
- `components/reprogramar-turno-modal/`
- `components/cancelar-turno-modal/`
- `components/historial-turno/`
- `components/cancelacion-masiva/`
- `components/reporte-cambios/`

**API consumida:**

| Método | Endpoint | Acción |
|---|---|---|
| GET | `/api/agenda-turnos/cambios-turnos/turnos/{id}` | Turno, origen, profesionales, salas y motivos |
| POST | `.../turnos/{id}/preview-reprogramacion` | Resumen y disponibilidad sin persistir |
| POST | `.../turnos/{id}/reprogramar` | Reprogramación transaccional |
| POST | `.../turnos/{id}/preview-cancelacion` | Efecto en saldo y motivo |
| POST | `.../turnos/{id}/cancelar` | Cancelación individual |
| GET | `.../turnos/{id}/historial` | Línea de tiempo |
| GET | `.../turnos/{id}/contacto-whatsapp` | Enlace wa.me |
| GET | `.../pacientes/{id}/origenes-cancelables` | Orígenes con turnos futuros |
| POST | `.../cancelacion-masiva/preview` | Elegibles/excluidos |
| POST | `.../cancelacion-masiva` | Cancelación masiva exacta |
| GET | `.../reporte-cambios` | Reporte paginado |
| GET | `.../reporte-cambios/exportar` | PDF/Excel (503 mientras falte infraestructura) |

**Funcionalidad:**

- El panel de detalle de 7.1 ahora muestra botones **Reprogramar**, **Cancelar** y **Ver historial** según estado y permisos; abre los modales de 7.3 sin salir de la agenda.
- `ReprogramarTurnoModalComponent`: motivo, nueva fecha/hora, profesional con “Sin asignar”, sala; preview con bloqueos/advertencias; confirmación; WhatsApp manual.
- `CancelarTurnoModalComponent`: motivo, preview de saldo o “Efecto en saldo no disponible”, confirmación y WhatsApp opcional.
- `HistorialTurnoComponent`: línea de tiempo con usuario, fecha, acción, motivo, snapshot de saldo y vínculo original↔nuevo navegable.
- **Cancelación masiva:** búsqueda de paciente, selección de inscripciones/paquetes, filtro por servicio, preview de elegibles y excluidos con razón, un solo motivo, confirmación con cantidad y resultado con lote.
- **Reporte de cambios:** filtros período, sucursal, tipo, motivo, servicio y paciente; conteos, paginación y exportación con error 503 claro.
- Protección de doble clic, estados con texto/icono, tokens de color de `styles.css`, “No disponible” si fallan contratos y `AgendaRefreshService` tras cada cambio.

**Componentes reutilizados:** `app-page-breadcrumb`, `app-component-card`, `app-button`, `app-alert`, `app-badge`, `app-select-field`, `input[app-input]`, `textarea[app-textarea]`, `app-modal`, `app-pagination`, `app-inscripcion-paciente-search`, `ToastService`, `AgendaRefreshService`.

**Permisos:** `turno.reprogramar`, `turno.cancelar`, `turno.historial` (Recepción/Administración); `turno.cancelar_masivo`, `turno.reporte_cambios`, `turno.exportar_cambios` (Administración); `tutor.ver_contacto` para WhatsApp. El backend revalida permisos y sucursal.

**Estado:** implementado contra API real. Pendientes: exportación PDF/Excel (infraestructura) y autorización expresa de Administración para reprogramar Faltó (fuera de alcance). El saldo real y el historial de asistencias/faltas quedaron integrados con 07.04.

### 38. Registro de asistencia por turno

**Ruta:** `/agenda-turnos/asistencia`.
**Entrada de sidebar:** `Asistencia` (visible con `asistencia.ver_indicadores`).
**Guard:** `permissionGuard` con cualquiera de `asistencia.ver_indicadores` o `asistencia.resumen_diario`.

**Archivos:**

- `src/app/pages/agenda-turnos/asistencia-turno/asistencia-turno.models.ts|service.ts`
- `.../components/asistencia-turno-acciones/`
- `.../components/corregir-asistencia-modal/`
- `src/app/pages/agenda-turnos/asistencia/asistencia.page.ts|html|routes.ts`
- `.../components/indicadores-asistencia/`
- `.../components/resumen-diario-asistencia/`

**API consumida:**

| Método | Endpoint | Acción |
|---|---|---|
| GET | `/api/agenda-turnos/asistencia/turnos/{id}` | Estado, `can` por ventana y efecto de corrección |
| POST | `.../turnos/{id}/registrar` | Asistió/Faltó en un clic |
| POST | `.../turnos/{id}/corregir` | Corrección con versión y motivo |
| GET | `.../indicadores` | Agregados por paciente/sala/servicio/profesional/sucursal/día |
| GET | `.../resumen-diario` | Atendidos, faltados, cancelados y pendientes |
| GET | `.../exportar` | CSV compatible con Excel; PDF 503 |

**Funcionalidad:**

- Botones ✓/✕ directamente en el evento de FullCalendar para turnos `programado` ya iniciados. Un clic, botón bloqueado durante el envío, toast y refresco de la agenda.
- `AsistenciaTurnoAccionesComponent` en el panel de detalle: estado actual, registro, corrección e historial. Si la ventana venció y el usuario no tiene permiso, muestra “Contactá a Administración”.
- `CorregirAsistenciaModalComponent`: aviso de efecto en saldo/indicadores, motivo obligatorio fuera de ventana, confirmación explícita y manejo de 409 por versión.
- Página de indicadores con filtros de período, sucursal y agrupación; tabla, totales y paginación; sin resultados sugiere ampliar el rango. Resumen diario con tarjetas y detalle por sala.
- Exportación CSV solo por agregados (no por paciente), con BOM UTF-8 y `;`. Sin botón PDF; si se pide PDF, el backend responde 503.
- Errores 401/403/404/409/422/503 con `app-alert` y mensajes del backend. Reutiliza `app-page-breadcrumb`, `app-component-card`, `app-button`, `app-alert`, `app-badge`, `app-modal`, `app-pagination`, `app-select-field`, `input[app-input]`, `textarea[app-textarea]`, `ToastService` y `AgendaRefreshService`.

**Permisos:** `asistencia.ver`, `asistencia.registrar` (Recepción/Administración); `asistencia.corregir_fuera_ventana` y `asistencia.exportar` (Administración); `asistencia.ver_indicadores` y `asistencia.resumen_diario` (Recepción/Administración). El backend revalida permisos, sucursal, estado y ventana.

**Estado:** implementado contra API real. Pendientes: PDF (infraestructura), exportación por paciente (decisión de privacidad), “pasar lista” masivo en sala grupal y validación funcional de la fórmula/período de indicadores.

### 39. Diagnóstico con varios profesionales

**Rutas:** `/agenda-turnos/diagnosticos` (listado/reporte) y `/agenda-turnos/diagnosticos/:id` (coordinación).
**Entrada de sidebar:** `Diagnósticos` (visible con `asignacion.ver`).
**Guard:** `permissionGuard` con `asignacion.ver`.

**Archivos:**

- `src/app/pages/agenda-turnos/diagnosticos/diagnosticos.page.ts|html|routes.ts|models.ts|service.ts`
- `.../diagnostico-coordinacion/diagnostico-coordinacion.page.ts|html`
- `.../components/programar-turno-diagnostico-modal/`
- Botón “Coordinar” en `src/app/pages/inscripciones-atenciones/entrevista-diagnostico/entrevista-diagnostico.page.html`.

**API consumida:**

| Método | Endpoint | Acción |
|---|---|---|
| GET | `/api/agenda-turnos/diagnosticos` | Listado/reporte con filtros y alcance |
| GET | `.../opciones` | Sucursales, tipos, profesionales y estados |
| GET | `.../exportar` | CSV compatible con Excel; PDF 503 |
| GET | `.../{id}` | Coordinación, puestos, turnos, advertencias y WhatsApp |
| POST | `.../{id}/turnos` | Programar turno de un profesional |
| PATCH | `.../{id}/estado-general` | Actualización manual validada |
| POST | `.../{id}/cancelar` | Cancelar diagnóstico con motivo |
| GET | `.../{id}/whatsapp` | Enlace `wa.me` (sin envío automático) |

Acciones reutilizadas: `POST /api/agenda-turnos/cambios-turnos/turnos/{id}/reprogramar` (07.3) y `POST /api/agenda-turnos/asistencia/turnos/{id}/registrar|corregir` (07.4).

**Funcionalidad:**

- Listado con filtros de sucursal, período, tipo, estado general y profesional; paginación de 25; exportación CSV solo con `asignacion.exportar`.
- Tabla con estado general y, por profesional, fecha, hora y estado del turno. Sin resultados sugiere ampliar el período.
- Coordinación en una sola pantalla: puestos requeridos por especialidad, cobertura, profesionales asignados, turnos, advertencias de puesto faltante, estado general y acciones.
- Programar turno: modal con profesional (solo disponibles de la sucursal), fecha Flatpickr limitada al período del diagnóstico y hora. La duración se calcula en backend; se puede indicar una duración opcional.
- Reprogramar: reutiliza `ReprogramarTurnoModalComponent` de 07.3; al completar, recarga la coordinación. Para turnos de diagnóstico el modal conserva el profesional y no permite asignar sala.
- Asistencia: reutiliza `AsistenciaTurnoAccionesComponent` de 07.4 en un panel expandible por turno.
- Cancelar: motivo obligatorio, aviso de que se cancelan turnos futuros y se conservan los pasados.
- Actualizar estado: solo los estados coherentes con la cobertura; 409 muestra los faltantes.
- WhatsApp: botón solo con `tutor.ver_contacto` y teléfono disponible; abre `wa.me` en otra pestaña, sin envío automático.
- Errores 422 por campo, 409 de reglas/estado, 403/404/503 con `app-alert`; 503 `AUDIT_UNAVAILABLE` no muestra el detalle. Sin botón de PDF.
- Reutiliza `app-page-breadcrumb`, `app-component-card`, `app-button`, `app-badge`, `app-alert`, `app-modal`, `app-pagination`, `TABLE_IMPORTS`, `app-select-field`, `input[app-input]`, `textarea[app-textarea]`, `InscripcionDateInputComponent`, `ToastService`, `ReprogramarTurnoModalComponent` y `AsistenciaTurnoAccionesComponent`.

**Permisos:** `asignacion.ver` (listado/coordinación), `asignacion.crear` (programar), `asignacion.exportar` (CSV), `diagnostico_agenda.actualizar_estado` y `diagnostico_agenda.cancelar` (Administración/Superadmin), `tutor.ver_contacto` (WhatsApp). El backend revalida permiso, sucursal y estado.

**Estado:** implementado contra API real. Pendientes: PDF (503), duración distinta por profesional (RF-015 parcial) y cancelación automática al retirar el diagnóstico desde 06.03.

### 40. Registro de pagos y saldos (08.01)

**Rutas:** `/pagos` (listado; `permissionGuard` con `pago.ver`, carga diferida). El placeholder anterior se reemplazó.
**Entrada de sidebar:** `Pagos y caja` (visible con `pago.ver`).

**Archivos:**

- `src/app/pages/pagos/pagos.routes.ts`
- `src/app/pages/pagos/pagos.page.ts` / `pagos.page.html` (listado, filtros, detalle, búsqueda, exportación)
- `src/app/pages/pagos/pago-registro-modal.component.ts` / `.html` (modal reutilizable)
- `src/app/pages/pagos/pagos.service.ts` y `pagos.models.ts`

**API consumida:**

| Método | Endpoint | Acción |
|---|---|---|
| GET | `/api/pagos` | Listado paginado con filtros |
| GET | `/api/pagos/{id}` | Detalle con líneas del grupo |
| GET | `/api/pagos/opciones` | Medios activos |
| GET | `/api/pagos/buscar-entidades?q=` | Búsqueda de entidad (503 hasta conectar 06) |
| GET | `/api/pagos/entidades/{tipo}/{id}/historial` | Monto esperado, pagado, saldo e historial |
| POST | `/api/pagos` | Registro (idempotente) |
| GET | `/api/pagos/exportar` | CSV (solo con `pago.exportar`) |

**Modal `app-pago-registro-modal`** (reutilizable; 06 lo abrirá desde sus fichas):

```html
<app-pago-registro-modal
  [open]="open()"
  [tipo]="'paquete_sesiones'"
  [entidadId]="paqueteId"
  [puedeFutura]="abilities().authorize_future"
  (closed)="cerrar()"
  (registered)="recargar()"
/>
```

- Muestra monto esperado, total pagado y saldo desde el historial de la entidad.
- Hasta dos líneas (efectivo y QR); el monto se envía como texto decimal, sin aritmética en punto flotante.
- Fecha con `InscripcionDateInputComponent` (Flatpickr). `maxDate` hoy salvo permiso de fecha futura; si es futura, el motivo es obligatorio.
- La clave de idempotencia se genera al abrir y se reutiliza en reintentos. Se regenera solo si el backend responde `PAGO_IDEMPOTENCIA_CONFLICTO`.
- El botón se deshabilita durante el envío. Lo digitado se conserva si falla.
- Errores: 422 por campo; 409 `PAGO_SALDO_EXCEDIDO` con el saldo máximo; 403 y 503 como alerta.

**Funcionalidad del listado:**

- Filtros por período, número, medio y estado; paginación de 20 filas.
- Clic en una fila: detalle con las líneas del mismo grupo.
- Búsqueda de entidad por nombre del paciente. Mientras 06 no esté conectado, muestra “Búsqueda no disponible”.
- Exportación CSV solo con `can.export`.
- Sin botón de PDF ni de anulación. La reimpresión del comprobante aparece como aviso hasta 8.2.

**Permisos:** `pago.ver` para el listado y el detalle; `pago.registrar` para el bloque de registro; `pago.autorizar_fecha_futura` para fechas futuras; `pago.exportar` para CSV.

**Estado:** registro, listado, detalle, exportación y modal implementados contra la API real. Pendientes: entidades reales de 06 (búsqueda y registro desde el listado), integración del modal en las fichas de 06, reimpresión de comprobante (8.2) y anulación (8.4).

### 41. Comprobante de pago imprimible (08.02)

**Rutas:** `/pagos/comprobantes` con carga diferida y `permissionGuard` `comprobante.ver`.
**Sidebar:** grupo `Pagos y caja` → `Pagos` (`pago.ver`) y `Comprobantes` (`comprobante.ver`).

**Archivos:**

- `src/app/pages/pagos/comprobantes/comprobantes.routes.ts`
- `src/app/pages/pagos/comprobantes/comprobantes.page.ts` / `.html` (búsqueda y listado)
- `src/app/pages/pagos/comprobantes/comprobante-viewer.component.ts` / `.html` (visor reutilizable)
- `src/app/pages/pagos/comprobantes/comprobantes.service.ts` y `comprobantes.models.ts`

**API consumida:**

| Método | Endpoint | Acción |
|---|---|---|
| GET | `/api/pagos/comprobantes` | Listado por período (solo `comprobante.listar`) |
| GET | `/api/pagos/comprobantes/buscar?numero=` | Búsqueda por número |
| GET | `/api/pagos/comprobantes/por-pago/{pagoId}` | Comprobantes de un pago |
| GET | `/api/pagos/comprobantes/{id}` | Detalle |
| GET | `/api/pagos/comprobantes/{id}/pdf?papel=a5` | Primera entrega original |
| POST | `/api/pagos/comprobantes/{id}/reimprimir?papel=a5` | Reimpresión auditada |
| DELETE | `/api/pagos/comprobantes/{id}` | Siempre 409 |

**Visor `app-comprobante-viewer`:**

- Descarga el PDF como `Blob` con `HttpClient`; el interceptor adjunta el token. **Nunca** se pone el token en la URL.
- Crea un object URL, lo usa en un `iframe` con `DomSanitizer` solo para blobs propios y lo revoca al cerrar.
- Imprimir usa el `iframe`; no `window.print()` sobre la página.
- Conserva el blob original de la sesión para reintentos de impresión/descarga; al reabrir desde el listado usa la reimpresión auditada.
- Si el original ya fue entregado (`409 COMPROBANTE_YA_ENTREGADO`), cambia a reimpresión.
- Selector A5/A4/térmico 80 mm (perfil térmico PROPUESTO - VALIDAR).
- Conserva el estado ante errores 403/404/409/503; `503 AUDIT_UNAVAILABLE` no entrega PDF y `503 PDF_UNAVAILABLE` muestra “PDF no disponible”.
- Sin botones de correo/WhatsApp, sin PDF mock.

**Integración con 08.01:**

- El modal de registro de 08.01 emite el resultado con los IDs de las líneas; la página abre el visor con **todos** los comprobantes del pago (combinado incluido).
- El detalle del pago tiene “Ver comprobante”; el visor usa `por-pago` y decide original/reimpresión.
- El frontend de 08.01 ya no muestra el aviso fijo de “disponible con 8.2”.

**Permisos:** `comprobante.ver` para acceder, buscar y ver PDFs; `comprobante.reimprimir` para reimprimir; `comprobante.listar` para el listado por período; `comprobante.exportar_lote` reservado (sin lote en esta etapa). Recepción ve/busca/reimprime; Administración además lista.

**Estado:** emisión, visor, original, reimpresión, búsqueda, listado y marca ANULADO implementados. Pendientes: disparo real del comprobante de anulación por 8.4, lote RF-015 e integración de entidades reales de 06/10 para que existan pagos en producción.

### 42. Caja diaria y cierre (08.03)

**Rutas:** `/pagos/caja` (caja del día) y `/pagos/caja/cierres` (consulta de cierres), ambas con carga diferida y `permissionGuard` `caja.ver`.
**Sidebar:** grupo `Pagos y caja` → `Caja diaria` (`caja.ver`) y `Cierres de caja` (`caja.ver`).

**Archivos:**

- `src/app/pages/pagos/caja/caja.routes.ts` y `caja.page.ts` / `.html`
- `src/app/pages/pagos/caja/caja.models.ts` y `caja.service.ts`
- `src/app/pages/pagos/caja/caja-acta-viewer.component.ts` / `.html`
- `src/app/pages/pagos/caja/cierres/cierres.routes.ts` y `cierres.page.ts` / `.html`

**Página `/pagos/caja`:**

- Selector de sucursal tomado de la sesión (`AuthService.branches`), sin consultar sucursales ajenas. Fecha por defecto: hoy; acepta `?sucursal_id=&fecha=` para abrir una caja pendiente desde la alerta.
- Sin caja: botón “Abrir caja” (monto inicial ≥ 0, solo hoy) y aviso de pagos pendientes de caja.
- Abierta: totales por medio (bruto, anulado y neto), gastos, pagos del día, “Registrar gasto” y “Cerrar caja”.
- Cerrada: contado, diferencia y observaciones del último cierre; “Ver acta” y “Reabrir caja” si tiene `caja.reabrir`.
- Alerta `app-alert` para cajas abiertas de días anteriores o de hoy pasada `agenda.horario_cierre`, con acceso directo a la caja.
- Cierre en 4 pasos o menos (menú → Cerrar caja → contado/observaciones/confirmación → confirmar). El backend calcula la diferencia con `GET /cierre/preview`; si supera el umbral aparece una confirmación adicional y las observaciones son obligatorias cuando corresponde.
- Gastos: catálogo, detalle, monto y referencia textual. Clave de idempotencia generada al abrir; se regenera solo ante conflicto. Sin archivo adjunto.
- Anulación de gastos: solo con `caja.gasto_anular` y caja abierta; pide motivo.
- Montos como texto decimal formateado `Bs.`, sin aritmética flotante. Botones deshabilitados durante el envío y lo digitado se conserva ante error.

**Página `/pagos/caja/cierres`:**

- Filtros por sucursal (sesión), período y estado (vigente/reemplazado); paginación de 20.
- Detalle con totales, pagos, gastos, diferencia, observaciones y vínculo al cierre reemplazado.
- Acta original/reimpresión y exportación CSV solo con `caja.exportar`.
- Badge “Reemplazado” para el cierre anterior tras una reapertura. Sin nombres de pacientes.

**Visor de acta `app-caja-acta-viewer`:**

- Descarga el PDF como `Blob` con `HttpClient`; el token viaja en la cabecera del interceptor, nunca en la URL.
- Usa `object URL` + `iframe` con `DomSanitizer` y lo revoca al cerrar.
- Si el original ya fue entregado (`409 ACTA_YA_ENTREGADA`), reintenta como reimpresión.
- Imprimir/descargar sin `window.print()` sobre la app. Sin PDF mock.

**Integración con 08.01:**

- `PagoRow` incorpora `caja_id`, `caja_estado`, `caja_estado_label` y `pendiente_caja`.
- El listado y el detalle muestran “Pendiente de caja”, “Caja abierta” o “Caja cerrada”.
- El modal de registro de pagos muestra un mensaje específico ante `409 CASH_CLOSED` y sugiere la reapertura autorizada.

**Permisos de UI:** `caja.ver` para acceder; `caja.abrir`, `caja.cerrar`, `caja.gasto_registrar`, `caja.gasto_anular`, `caja.reabrir`, `caja.acta_reimprimir` y `caja.exportar` según `can` del backend.

**Estado:** caja del día, apertura, gastos, cierre con diferencia, reapertura, alerta, cierres, acta y CSV implementados contra la API real. `npm run build` pasa sin errores. La anulación de pagos de 8.4 está implementada en la sección 43; reportes de 9.1 sigue pendiente.

---

### 43. Anulación de pagos (08.04)

**Rutas:** `/pagos/anulaciones` (listado/reporte) y el botón **Anular pago** dentro del detalle de `/pagos`.

**Entrada de sidebar:** `Pagos y caja → Anulaciones` (visible con `anulacion.ver`).

**Archivos:**

- `src/app/pages/pagos/anulaciones/anulaciones.page.ts`
- `src/app/pages/pagos/anulaciones/anulaciones.page.html`
- `src/app/pages/pagos/anulaciones/anulaciones.routes.ts`
- `src/app/pages/pagos/anulaciones/anulaciones.service.ts`
- `src/app/pages/pagos/anulaciones/anulaciones.models.ts`
- `src/app/pages/pagos/anulaciones/anulaciones-date-input.component.ts` (Flatpickr)
- `src/app/pages/pagos/anulaciones/anulacion-pago-modal.component.ts/html`
- `src/app/pages/pagos/anulaciones/anulacion-detalle-modal.component.ts/html`
- Integración en `src/app/pages/pagos/pagos.page.ts/html`
- Ajustes visibles en `src/app/pages/pagos/caja/caja.page.html` y `cierres/cierres.page.html`

**API consumida:**

| Método | Endpoint | Acción |
|---|---|---|
| GET | `/api/pagos/anulaciones/opciones` | Sucursales del alcance + motivos activos |
| GET | `/api/pagos/anulaciones` | Listado paginado + resumen + `can` |
| GET | `/api/pagos/anulaciones/exportar` | CSV compatible con Excel |
| GET | `/api/pagos/{pago}/anulacion` | Vista previa y detalle |
| POST | `/api/pagos/{pago}/anulacion` | Anulación con `motivo_id`, `observaciones`, `efecto_hash` |

**Funcionalidad:**

- Listado con filtros por sucursal, período (Flatpickr), paciente (nombre) y motivo; paginación de 20 y resumen de cantidad, monto, ajustes y motivos.
- Exportación CSV con BOM, `;`, escape de fórmulas y auditoría; sin nombres de pacientes (usa el código). Sin botón PDF (`can.pdf=false`).
- Detalle de la anulación con motivo, usuario, fecha, saldos, caja de imputación, ajuste y comprobante de anulación.
- Desde el detalle de un pago vigente, botón **Anular pago** visible con `can.annul`. El modal muestra motivo, observaciones, saldo antes/después, caja afectada, etiqueta “Ajuste por anulación”, aviso de pago combinado y el aviso de que **no devuelve dinero**.
- 3 pasos o menos: abrir el detalle, completar el modal con la vista previa automática y confirmar.
- Tras anular, se abre el visor de 08.02 con el comprobante de anulación y se refresca el listado.
- Si el pago ya está anulado, el detalle muestra los datos de la anulación y oculta la acción.
- Errores: 422 por campo (incluido “Otro” sin observaciones), 409 ya anulado/caja cerrada/efecto cambiado con el nuevo efecto, 403/404/503. El botón se deshabilita al confirmar y el formulario conserva lo digitado si falla la red.

**Caja 08.03:** la tarjeta de efectivo/QR muestra los ajustes por anulación, la tabla de pagos indica si el ajuste se imputó a otra caja y el detalle del cierre/acta lista los ajustes imputados.

**Componentes reutilizados:** `app-page-breadcrumb`, `app-component-card`, `app-button`, `app-badge`, `app-alert`, `app-modal`, `app-pagination`, `TABLE_IMPORTS`, `input[app-input]`, `app-select-field`, `textarea[app-textarea]`, Flatpickr, `ToastService` y `app-comprobante-viewer`. Colores solo con tokens de `styles.css`; sin NgModules; `@if/@for`; español; sin datos mock.

**Permisos:** `anulacion.ver` para la ruta/listado; `pago.anular` para el botón y el POST; `anulacion.exportar` para el CSV; `comprobante.ver` para el visor. Recepción no accede por defecto.

**Estado:** flujo de anulación, listado, reporte CSV, vista previa, comprobante, ajuste en caja y avisos implementados contra la API real. `npm run build` pasa sin errores. Pendientes: PDF del reporte y CRUD de motivos (dependen de confirmación).

---

### 44. Planes de cuotas (08.05)

**Rutas:** `/pagos/planes-cuotas` con carga diferida y `permissionGuard` `plan_cuotas.ver`.

**Entrada de sidebar:** `Pagos y caja → Planes de cuotas` (visible con `plan_cuotas.ver`).

**Archivos:**

- `src/app/pages/pagos/planes-cuotas/planes-cuotas.routes.ts`
- `src/app/pages/pagos/planes-cuotas/planes-cuotas.page.ts` / `.html`
- `src/app/pages/pagos/planes-cuotas/planes-cuotas.models.ts`
- `src/app/pages/pagos/planes-cuotas/planes-cuotas.service.ts`
- `src/app/pages/pagos/planes-cuotas/plan-cuotas-form-modal.component.ts` / `.html`
- `src/app/pages/pagos/planes-cuotas/plan-cuotas-pago-modal.component.ts` / `.html`
- `src/app/pages/pagos/planes-cuotas/plan-cuotas-anular-modal.component.ts` / `.html`
- Integración en `src/app/app.routes.ts` y `src/app/layout/shell/app-sidebar/app-sidebar.component.ts`

**API consumida:**

| Método | Endpoint | Acción |
|---|---|---|
| GET | `/api/pagos/planes-cuotas/opciones` | Sucursales, estados, máximo de cuotas, ventana de alerta y `payable_entities` |
| GET | `/api/pagos/planes-cuotas` | Listado paginado + resumen + `can` |
| GET | `/api/pagos/planes-cuotas/{id}` | Detalle del plan y cuotas |
| GET | `/api/pagos/planes-cuotas/alertas` | Cuotas por vencer/vencidas |
| GET | `/api/pagos/planes-cuotas/exportar` | CSV con BOM |
| POST | `/api/pagos/planes-cuotas` | Crear plan |
| PATCH | `/api/pagos/planes-cuotas/{id}` | Editar plan sin pagos |
| POST | `/api/pagos/planes-cuotas/{id}/anular` | Anular plan |
| POST | `/api/pagos/planes-cuotas/{plan}/cuotas/{cuota}/anular` | Anular cuota |
| POST | `/api/pagos/planes-cuotas/{plan}/pagos` | Registrar pago imputado |
| GET | `/api/pagos/buscar-entidades?q=` | Buscar inscripción/paquete (08.01) |
| GET | `/api/pagos/entidades/{tipo}/{id}/historial` | Saldo vigente de la entidad (08.01) |

**Funcionalidad:**

- Listado con filtros por sucursal, paciente y estado; paginación de 20; resumen de planes, activos, total, pagado y saldo; exportación CSV con `plan_cuotas.exportar`.
- Alta en 2 pasos: buscar la entidad por paciente, elegirla, tomar su saldo vigente y distribuir las cuotas. La suma se compara en centavos contra el saldo; si el backend detecta un cambio de saldo, muestra `suma`, `saldo` y `diferencia` y actualiza el saldo del formulario.
- Edición solo si `can.editar`: se reemplazan las cuotas y se envía `version`; un conflicto de versión pide recargar. Si el plan tiene imputaciones (aunque hayan sido anuladas), el backend responde `PLAN_CUOTAS_CON_PAGOS` y se sugiere anular y recrear.
- Detalle con cuotas, vencimientos, montos, pagado, saldo, estado efectivo (`vencida` incluida), imputaciones por cuota y acciones **Pagar**, **Anular cuota**, **Editar plan** y **Anular plan** según `can`.
- Pago: selección de una o varias cuotas, monto editable por cuota, total calculado, medio efectivo/QR, referencia QR obligatoria, fecha opcional y motivo si es futura. La clave de idempotencia se genera al abrir el modal y evita duplicados al reintentar. Al confirmar se actualiza el plan y se refresca el listado.
- Anulación de cuota/plan: motivo obligatorio, aviso de que no devuelve dinero y recálculo del saldo. La anulación del plan conserva las cuotas pagadas y anula las impagas.
- Panel de alertas con filtro por sucursal y estado (`todas`, `por_vencer`, `vencida`), ventana configurable y “Ver plan”. El enlace **WhatsApp** usa `https://wa.me/...` con mensaje prellenado y solo aparece si el backend devuelve teléfono (permiso `tutor.ver_contacto`); nunca envía automáticamente.
- Sin botón de PDF: `can.pdf=false`.

**Componentes reutilizados:** `app-page-breadcrumb`, `app-component-card`, `app-button`, `app-badge`, `app-alert`, `app-modal`, `app-pagination`, `TABLE_IMPORTS`, `input[app-input]`, `app-select-field`, Flatpickr (`app-inscripcion-date-input`), `ToastService`. Sin NgModules; `@if/@for`; español; sin datos mock.

**Permisos de UI:** `plan_cuotas.ver` para la ruta y el panel; `plan_cuotas.crear`, `plan_cuotas.editar`, `plan_cuotas.anular`, `cuota.anular`, `plan_cuotas.exportar` según `can`; `pago.registrar` + `plan_cuotas.ver` para pagar. Recepción consulta y paga, no crea/edita/anula/exporta.

**Estado:** listado, detalle, alta/edición, pago, anulación, alertas, WhatsApp y CSV implementados contra la API real. `npm run build` pasa sin errores. Pendientes: PDF (diferido, sin botón) e integración de 06 para que existan entidades reales. El panel unificado de 9.2 consume `CuotasAlertaContract`.

---

### 45. Alertas de próximo pago (09.2)

**Rutas:** `/reportes/alertas`, con carga diferida y `permissionGuard` `reporte.alertas_ver`. La ruta padre `/reportes` acepta `reporte.ver` o `reporte.alertas_ver`.

**Entrada de sidebar:** `Reportes → Alertas de próximo pago` (visible con `reporte.alertas_ver`).

**Archivos:**

- `src/app/pages/reportes/alertas/alertas.page.ts` / `.html`
- `src/app/pages/reportes/alertas/alertas.models.ts`
- `src/app/pages/reportes/alertas/alertas.service.ts`
- `src/app/pages/home/components/alertas-widget/alertas-widget.component.ts`
- Integración en `src/app/app.routes.ts`, `src/app/pages/reportes/reportes.routes.ts`, `src/app/layout/shell/app-sidebar/app-sidebar.component.ts` y `src/app/pages/home/home.component.ts`

**API consumida:**

| Método | Endpoint | Acción |
|---|---|---|
| GET | `/api/reportes/alertas` | Panel paginado, resumen, filtros y `can` |
| GET | `/api/reportes/alertas/exportar` | PDF o CSV compatible con Excel |
| POST | `/api/reportes/alertas/atender` | Marcar alerta como atendida |
| POST | `/api/reportes/alertas/{id}/revertir` | Revertir atención con motivo |
| GET | `/api/reportes/alertas/configuracion` | Ventana y plantilla con versión |
| PATCH | `/api/reportes/alertas/configuracion` | Actualizar ventana y/o plantilla |

**Funcionalidad:**

- Panel con filtros por sucursal, tipo, estado, rango de fechas, búsqueda y “Ver atendidas”.
- Tarjetas de resumen: alertas activas, vencidas, por vencer, saldo pendiente, cuotas y atendidas.
- Tabla con paciente, tutor, teléfono visible o enmascarado, tipo, concepto, referencia, vencimiento, días, montos y estado.
- Acciones: WhatsApp (`wa.me` generado por el backend, sin envío automático), “Ver origen” a Vigencias o Planes de cuotas, “Atender” con observación opcional y “Revertir” con motivo obligatorio para Administración/Superadmin.
- Modal de atención y modal de reversión con validación y recarga del panel.
- Pestaña Configuración: días de anticipación (1–30), plantilla de WhatsApp con placeholders `{tutor}`, `{paciente}`, `{concepto}`, `{fecha}`, `{monto}`, `{saldo}`, `{estado}` y control de versión; un 409 pide recargar.
- Exportación PDF/Excel respetando filtros; sin datos mock.
- Widget en Inicio con contadores, top 3 de alertas y enlace al panel. No redirige automáticamente.
- La entidad con plan activo muestra sus cuotas y no duplica el saldo global; puede seguir apareciendo por vencimiento de vigencia.

**Componentes reutilizados:** `app-page-breadcrumb`, `app-component-card`, `app-button`, `app-badge`, `app-alert`, `app-modal`, `app-pagination`, `TABLE_IMPORTS`, `input[app-input]`, `textarea[app-textarea]`, `app-select-field`, Flatpickr (`app-inscripcion-date-input`) y `ToastService`. Sin NgModules; `@if/@for`; español.

**Permisos de UI:** `reporte.alertas_ver` para ruta, sidebar y widget; `reporte.alertas_atender`, `reporte.alertas_revertir`, `reporte.alertas_exportar` y `reporte.alertas_configurar` según `can`; `tutor.ver_contacto` condiciona el teléfono completo y el botón WhatsApp. El backend revalida cada permiso.

**Estado:** panel, filtros, atención, reversión, configuración, exportaciones y widget de Inicio implementados contra la API real. `npm run build` pasa sin errores. Pendientes: `PatientPaymentAlertContract` de la ficha resumen (fuera de esta entrega) y envío automático de mensajes (no previsto).

---

### 46. Inscripciones vencidas y por vencer (09.3)

**Ruta:** `/reportes/vencimientos`, con carga diferida y `permissionGuard` `reporte.vencimientos_ver`. La ruta padre `/reportes` acepta `reporte.ver`, `reporte.alertas_ver` o `reporte.vencimientos_ver`.

**Entrada de sidebar:** `Reportes → Inscripciones vencidas y por vencer` (visible con `reporte.vencimientos_ver`).

**Archivos:**

- `src/app/pages/reportes/vencimientos/vencimientos.page.ts` / `.html`
- `src/app/pages/reportes/vencimientos/vencimientos.models.ts`
- `src/app/pages/reportes/vencimientos/vencimientos.service.ts`
- Integración en `src/app/app.routes.ts`, `src/app/pages/reportes/reportes.routes.ts` y `src/app/layout/shell/app-sidebar/app-sidebar.component.ts`
- Soporte de `?entidad=ID` en `salas-grupales.page.ts` y `paquetes-sesiones.page.ts`

**API consumida:**

| Método | Endpoint | Acción |
|---|---|---|
| GET | `/api/reportes/vencimientos` | Reporte paginado, resumen, filtros y `can` |
| GET | `/api/reportes/vencimientos/opciones` | Áreas, servicios, profesionales, tipos y ventana |
| GET | `/api/reportes/vencimientos/exportar` | PDF o CSV compatible con Excel |

**Funcionalidad:**

- Filtros por sucursal, tipo de entidad, estado (`vencidas`/`por vencer`), renovación, área, servicio, profesional, período, búsqueda y “Incluir retiradas”.
- Los servicios se filtran en pantalla según el área elegida.
- Tarjetas de resumen: vencidas, renovadas, no renovadas y por vencer.
- Tabla con paciente/código, tutor, sucursal, tipo, área, servicio, sala/profesional, fechas, días, estado, monto y acción “Ver ficha”.
- Badges diferenciados: vencida no renovada en rojo, renovada en verde, por vencer en ámbar, retirada en gris y en pausa en azul.
- “Ver ficha” navega a Salas Grupales o Paquetes con `?entidad=ID`; la página destino abre la ficha existente y limpia el query param.
- Exportación PDF/Excel respetando filtros, con auditoría.
- Paginación de 25 y mensajes de vacío/error.

**Permisos de UI:** `reporte.vencimientos_ver` para ruta/listado/opciones; `reporte.vencimientos_exportar` para los botones de exportación. El backend revalida y además exige `inscripcion.ver`/`paquete.ver` para incluir cada tipo en el reporte.

**Estado:** reporte, filtros, resumen, exportaciones y navegación a ficha implementados contra la API real. `npm run build` pasa sin errores. La ventana de vencimiento se configura en Vigencias y renovaciones.

---

### 47. Reportes por servicio, profesional y sucursal (09.4)

**Rutas:** `/reportes/servicios-profesionales`, con carga diferida y `permissionGuard` `reporte.analitica_ver`. El alias `/reportes/servicios-profecionales` redirige al slug correcto. La ruta padre `/reportes` acepta también `reporte.analitica_ver`.

**Entrada de sidebar:** `Reportes → Servicios, profesionales y sucursales` (visible con `reporte.analitica_ver`).

**Archivos:**

- `src/app/pages/reportes/analitica/analitica.page.ts` / `.html`
- `src/app/pages/reportes/analitica/analitica.models.ts`
- `src/app/pages/reportes/analitica/analitica.service.ts`
- `src/app/pages/reportes/analitica/components/analitica-bar-chart.component.ts`
- Integración en `src/app/app.routes.ts`, `src/app/pages/reportes/reportes.routes.ts` y `src/app/layout/shell/app-sidebar/app-sidebar.component.ts`

**API consumida:**

| Método | Endpoint | Acción |
|---|---|---|
| GET | `/api/reportes/analitica` | Reporte por servicio/profesional/sucursal y comparación |
| GET | `/api/reportes/analitica/opciones` | Filtros, métricas y rango máximo |
| GET | `/api/reportes/analitica/exportar` | PDF o CSV compatible con Excel |

**Funcionalidad:**

- Tabs por servicio, profesional y sucursal.
- Filtros por sucursal, servicio, profesional, período y comparación con período anterior.
- Resumen de ingresos netos, anulaciones, inscripciones, sesiones atendidas y porcentaje de asistencia.
- Tabla con ingresos brutos, anulaciones, netos, inscripciones, turnos programados/atendidos/faltados/cancelados y porcentaje.
- Columnas de período anterior y variación absoluta/porcentual cuando se compara.
- Gráfico de barras dinámico con ApexCharts para ingresos netos o sesiones atendidas.
- Acción **Ver desglose** en cada fila: servicio/profesional se desglosa por sucursal; sucursal se desglosa por servicio.
- Exportación PDF/Excel respetando filtros.
- Nota sobre atribución de ingresos por profesional y ausencia de datos clínicos.

**Permisos de UI:** `reporte.analitica_ver` para ruta, opciones y consulta; `reporte.analitica_exportar` para exportar. Recepción no accede. El backend revalida permisos y sucursales.

**Estado:** reporte, tabs, filtros, comparación, gráfico, desglose y exportaciones implementados contra la API real. `npm run build` pasa sin errores.

---

### 48. Inventario general (10.1)

**Ruta:** `/inventario`, con carga diferida y `permissionGuard` `inventario.ver`.
**Entrada de sidebar:** `Inventario` (visible con `inventario.ver`).

**Archivos:**

- `src/app/pages/inventario/inventario.page.ts` / `.html`
- `src/app/pages/inventario/inventario.models.ts`
- `src/app/pages/inventario/inventario.service.ts`
- `src/app/pages/inventario/inventario.routes.ts`
- `src/app/pages/inventario/inventario-date-input.component.ts`
- Integración en `src/app/app.routes.ts` y `src/app/layout/shell/app-sidebar/app-sidebar.component.ts`

**API consumida:**

| Método | Endpoint | Acción |
|---|---|---|
| GET | `/api/inventario/general/articulos` | Listado paginado con búsqueda, sucursal, categoría, estado, faltantes y orden |
| GET | `/api/inventario/general/articulos/{id}` | Ficha del artículo |
| GET | `/api/inventario/general/articulos/{id}/historial` | Historial paginado de conteos |
| GET | `/api/inventario/general/opciones` | Categorías y sucursales accesibles |
| POST | `/api/inventario/general/articulos` | Alta con conteo inicial |
| PATCH | `/api/inventario/general/articulos/{id}` | Edición descriptiva con versión |
| POST | `/api/inventario/general/articulos/{id}/conteos` | Registrar conteo |
| POST | `/api/inventario/general/articulos/{id}/baja` | Dar de baja con motivo |
| GET | `/api/inventario/general/articulos/exportar` | PDF o CSV/Excel del listado |
| GET | `/api/inventario/general/articulos/{id}/historial/exportar` | PDF o CSV/Excel del historial |
| GET/POST | `/api/inventario/general/categorias` | Listado y alta de categorías |
| PATCH | `/api/inventario/general/categorias/{id}` | Edición de categoría |
| POST | `/api/inventario/general/categorias/{id}/activar` | Activación |
| POST | `/api/inventario/general/categorias/{id}/desactivar` | Desactivación con motivo |

**Funcionalidad:**

- Página con tabs **Inventario** y **Categorías**; la segunda solo aparece con `inventario_categoria.administrar`.
- Tarjetas de resumen: artículos, faltantes, sin stock, dañados y de baja.
- Listado paginado con búsqueda por nombre/descripción, filtros por sucursal, categoría y estado, y filtro “Solo faltantes”.
- Orden por nombre, cantidad, estado y último conteo.
- Alta/edición en modal; el alta registra el conteo inicial y la edición no modifica cantidad ni estado.
- Ficha en modal con datos, estado, último conteo, versión e historial paginado.
- Registro de conteo en modal con fecha Flatpickr, cantidad, estado y observaciones. El historial es inmutable y el motivo de la baja se conserva.
- Baja con motivo obligatorio y advertencia de irreversibilidad.
- Categorías: listado, alta, edición y activación/desactivación con motivo; no se eliminan y no se desactivan con artículos activos.
- Exportación PDF y Excel (CSV compatible) del listado y del historial, respetando filtros.
- Errores `422` por campo, `409` de concurrencia o categoría con artículos, `403`/`401` y `503` de PDF.

**Permisos de UI:** `inventario.ver` para ruta, listado y ficha; `inventario.crear`, `inventario.editar`, `inventario.registrar_conteo`, `inventario.dar_baja` y `inventario.exportar` para acciones; `inventario_categoria.administrar` para la tab de categorías. Recepción solo consulta. El backend revalida permisos y alcance por sucursal.

**Estado:** RF-001 a RF-014 implementados; `npm run build` pasa sin errores.

---

### 49. Materiales didácticos (10.2)

**Ruta:** `/inventario/materiales`, con carga diferida y `permissionGuard` `material.ver`.
**Entrada de sidebar:** `Inventario → Materiales didácticos` (visible con `material.ver`).

**Archivos:**

- `src/app/pages/inventario/materiales/materiales.page.ts` / `.html`
- `src/app/pages/inventario/materiales/materiales.models.ts`
- `src/app/pages/inventario/materiales/materiales.service.ts`
- Reutiliza `src/app/pages/inventario/inventario-date-input.component.ts` para la fecha de vigencia.
- Integración en `src/app/pages/inventario/inventario.routes.ts` y `src/app/layout/shell/app-sidebar/app-sidebar.component.ts`.

**API consumida:**

| Método | Endpoint | Acción |
|---|---|---|
| GET | `/api/inventario/materiales` | Catálogo paginado por sucursal, categoría, estado y stock |
| GET | `/api/inventario/materiales/opciones` | Categorías y sucursales accesibles |
| GET | `/api/inventario/materiales/{id}` | Ficha con stock por sucursal |
| GET | `/api/inventario/materiales/{id}/precios` | Historial de precios |
| GET | `/api/inventario/materiales/{id}/stock/movimientos` | Movimientos de stock |
| POST | `/api/inventario/materiales` | Alta con precio y stock inicial |
| PATCH | `/api/inventario/materiales/{id}` | Edición descriptiva |
| POST | `/api/inventario/materiales/{id}/precio` | Actualización de precio |
| POST | `/api/inventario/materiales/{id}/stock` | Ajuste de stock |
| POST | `/api/inventario/materiales/{id}/activar` / `desactivar` | Estado |
| GET | `/api/inventario/materiales/exportar` | PDF o CSV/Excel |
| GET/POST | `/api/inventario/materiales/categorias` | Categorías |
| PATCH | `/api/inventario/materiales/categorias/{id}` | Edición de categoría |
| POST | `/api/inventario/materiales/categorias/{id}/activar` / `desactivar` | Estado de categoría |

**Funcionalidad:**

- Selector de sucursal para consultar precio y stock.
- Resumen: total, activos, inactivos, stock bajo y sin stock.
- Filtros por búsqueda, categoría, estado y stock bajo/sin stock; orden por nombre, precio y stock.
- Tabla con precio, stock actual, stock mínimo, estado, alerta y “Con ventas”.
- Alta/edición de material; el alta permite cargar stock inicial por cada sucursal accesible.
- Actualización de precio con fecha de vigencia e historial.
- Ajuste manual de stock con motivo; el historial muestra stock anterior/nuevo y usuario.
- Ficha con stock por sucursal, historial de precios y movimientos de stock.
- Inactivación con motivo; el material inactivo no puede venderse. Reactivación disponible.
- Categorías con alta, edición, activación/desactivación y conteo de materiales.
- Material con ventas: solo se habilitan precio y estado; los datos descriptivos quedan bloqueados.
- Exportación PDF/Excel del catálogo respetando la sucursal y los filtros.
- Manejo de `422`, `409`, `403`/`401` y `503`.

**Permisos de UI:** `material.ver` para consulta; `material.crear`, `material.editar`, `material.cambiar_precio`, `material.ajustar_stock`, `material.cambiar_estado` y `material.exportar` para acciones; `material_categoria.administrar` para la tab de categorías. Recepción solo consulta. El backend revalida permisos y alcance por sucursal.

**Estado:** RF-001 a RF-014 implementados; contratos y tabla de movimientos integrados con 10.3. `npm run build` pasa sin errores.

---

### 50. Ventas de materiales (10.3)

**Ruta:** `/inventario/ventas`, con carga diferida y `permissionGuard` `venta.ver`.
**Entrada de sidebar:** `Inventario → Ventas de materiales` (visible con `venta.ver`).

**Archivos:**

- `src/app/pages/inventario/ventas/ventas.page.ts` / `.html`
- `src/app/pages/inventario/ventas/ventas.models.ts`
- `src/app/pages/inventario/ventas/ventas.service.ts`
- `src/app/pages/inventario/ventas/ventas.routes.ts`
- Reutiliza `inventario-date-input.component.ts`, `MaterialesService`, `PacientesService` y `ComprobanteViewerComponent`.
- Integración en `inventario.routes.ts`, `app.routes.ts` y `app-sidebar.component.ts`.

**API consumida:**

| Método | Endpoint | Acción |
|---|---|---|
| GET | `/api/inventario/ventas` | Listado paginado con filtros |
| GET | `/api/inventario/ventas/opciones` | Sucursales, pacientes/materiales con ventas, medios y motivos |
| GET | `/api/inventario/ventas/{id}` | Detalle |
| POST | `/api/inventario/ventas` | Registrar venta con pago |
| GET | `/api/inventario/ventas/{id}/anulacion` | Vista previa del efecto |
| POST | `/api/inventario/ventas/{id}/anulacion` | Anular con motivo |
| GET | `/api/inventario/ventas/exportar` | PDF o CSV/Excel |
| GET | `/api/pacientes/pacientes?search=...` | Búsqueda de paciente para la venta |
| GET | `/api/pacientes/pacientes/{id}/tutores` | Tutores del paciente |
| GET | `/api/inventario/materiales?sucursal_id=...` | Materiales activos con stock y precio |

**Funcionalidad:**

- Resumen: ventas, pagadas, anuladas, ingreso vigente y monto anulado.
- Filtros por sucursal, búsqueda, paciente, material, estado y período.
- Registro en modal: sucursal, búsqueda de paciente, tutor principal, comprador opcional, búsqueda de materiales con stock, cantidades, total y medio de pago efectivo/QR.
- Validación local de 1 a 5 materiales, stock disponible, cantidades enteras y referencia QR obligatoria.
- Clave de idempotencia generada al abrir el modal y regenerada solo ante conflicto.
- Detalle con materiales, cantidades, precios, pago y estado; visor de comprobante reutilizado.
- Anulación con motivo, observaciones y confirmación del `efecto_hash`; muestra saldo y caja antes/después.
- Exportación PDF/Excel respetando los filtros.
- Listado de comprobantes `tipo=venta` disponible en el filtro de 8.2.
- Manejo de `422`, `409`, `403`/`401` y `503`.

**Permisos de UI:** `venta.ver` para ruta, listado y detalle; `venta.crear` para registrar; `venta.anular` para anular; `venta.exportar` para exportar. Recepción registra ventas, Administración anula y exporta. El backend revalida permisos y alcance por sucursal.

**Estado:** RF-001 a RF-016 implementados; `npm run build` y `tsc --noEmit` pasan sin errores.
