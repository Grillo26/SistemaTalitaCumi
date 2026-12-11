# Sistema Talita Cumi

Sistema de gestión para el **Centro Integral de Desarrollo Infantil TalitaCumi** (Yacuiba, Bolivia). Centraliza pacientes y tutores, profesionales, servicios y tarifas, inscripciones, agenda, asistencia, pagos, comprobantes, actividades, inventario y reportes.

Aplicación web construida con **Laravel 13 + Inertia + Vue 3 + TypeScript + MySQL 8.4**, sobre el tema **TailAdmin Vue** (Tailwind CSS 4). Todo el entorno de desarrollo corre en Docker.

## Descripción

TalitaCumi trabaja en dos áreas:

- **Salas Grupales:** preescolar, atención temprana, estimulación temprana y otros programas grupales.
- **Intervención Terapéutica:** entrevista inicial, terapias individuales y seguimiento.

Hoy la operación se lleva con cuadernos, pizarra de turnos, libro de recibos y WhatsApp. El sistema reemplaza esos soportes por una aplicación web que permite:

- Registrar niños, tutores, alergias, medicamentos y el formulario de inscripción firmado.
- Administrar profesionales, servicios, tarifas y programas.
- Inscribir a un niño con fechas y horarios, y generar sus turnos.
- Ver la agenda, asignar profesionales, registrar asistencia y notas de sesión.
- Registrar pagos, emitir comprobantes internos y calcular el próximo pago.
- Gestionar actividades extra, inventario y ventas de materiales.
- Consultar reportes por sucursal y consolidados para el Administrador.

El sistema arranca con **una sucursal**, pero está preparado para varias: los pacientes y los servicios son globales; las inscripciones, turnos, pagos, actividades y el stock pertenecen a una sucursal. Los usuarios pueden tener **uno o más roles** (Administrador, Recepcionista y Profesional).

## Estado del proyecto

- **Backlog funcional:** 39 historias, 10 módulos y 5 revisiones. Ver [Historias de usuario](docs/talitacumi-historias.md).
- **Jira:** proyecto `KAN · TalitaCumi`; historias `KAN-4` a `KAN-42`.
- **Base de datos:** 38 tablas, diagramas, diccionario y trazabilidad. Ver [Base de datos](docs/database.md) y el [visor](docs/database.html).
- **Aplicación:** autenticación, tema base y estructura Inertia listos; los módulos de negocio están en desarrollo.

## Alcance y reglas generales

- **Una sucursal al inicio**, con el modelo preparado para agregar más.
- **Pacientes globales**; inscripciones, turnos, pagos, actividades y stock por sucursal.
- **Sin facturación electrónica:** el comprobante es un documento interno y lleva “No es factura”.
- **Sin bitácora general:** los historiales operativos son los cambios de turno y los movimientos de stock.
- **Sin control de choques de agenda:** la coordinación es interna.
- **Sin caja diaria:** los ingresos se consultan por día y por semana.
- **Sin plan de cuotas.**
- **Sin app móvil ni portal de padres.**
- **WhatsApp solo como enlace manual** (`wa.me`); no hay envío automático.
- **Diagnóstico clínico, evaluaciones e historia clínica** fuera de alcance.
- **Transferencias de stock entre sucursales:** etapa futura.
- **IA para completar documentos:** evolución futura.

## Roles

| Rol | Alcance |
|---|---|
| **Administrador** | Configura empresa, sucursales, usuarios, roles, servicios, tarifas y profesionales. Ve todas las sucursales y el consolidado. |
| **Recepcionista** | Registra pacientes, tutores, alergias/medicamentos, inscripciones, turnos, asistencia, pagos, comprobantes, actividades y ventas. Solo sus sucursales. |
| **Profesional** | Usuario del sistema. Ve “Mi agenda”, sus pacientes asignados, registra asistencia y escribe notas. No ve pagos ni configuración. |

Un usuario puede combinar roles: por ejemplo, **Administrador + Profesional** o **Recepcionista + Profesional**. El menú muestra la unión de módulos permitidos; no hay selector de rol. “Mi agenda” aparece si el usuario tiene perfil profesional.

## Módulos

| Código | Módulo | Objetivo |
|---|---|---|
| M1 | Sucursales y configuración | Datos de la empresa, sucursales, parámetros, logo y archivos. |
| M2 | Usuarios, roles y seguridad y permisos | Usuarios, multi-rol, permisos por módulo y sucursal, contraseña temporal. |
| M3 | Servicios | Áreas, servicios, duración y tarifas globales o por sucursal. |
| M4 | Profesionales | Directorio, especialidad, servicios, sucursales y agenda propia. |
| M5 | Pacientes (niños), padres | Ficha del niño, tutores, alergias, medicamentos, entrevista e inscripción. |
| M6 | Agenda y turnos | Agenda por sucursal, turnos, arrastrar y soltar, asistencia y notas. |
| M7 | Pagos | Pagos, comprobantes, anulación, saldo y próximo pago. |
| M8 | Actividades extra | Talleres y eventos con cupo, inscripción y cobro. |
| M9 | Inventario | Categorías de venta y activo fijo, stock por sucursal, ventas y ajustes. |
| M10 | Reportes y alertas | Ingresos, asistencia, inscritos, ventas, actividades y alertas de pago. |

El detalle de cada historia, sus criterios y dependencias está en [Historias de usuario](docs/talitacumi-historias.md).

## Jira

- **Proyecto:** `KAN` · **TalitaCumi**
- **Board:** https://grillodev.atlassian.net/jira/software/projects/KAN/boards/1
- **Historias:** `KAN-4` a `KAN-42`
- **Etiquetas:** `modulo-<slug>` y `revision-<n>`

## Base de datos

- **Motor:** MySQL 8.4.
- **Tablas:** 38, organizadas por módulo.
- **Documento fuente:** [docs/database.md](docs/database.md).
- **Visor autocontenido:** [docs/database.html](docs/database.html). Se abre con doble clic, sin servidor.
- **Regenerar el visor:** `make docs-db`.

El diseño está documentado; las migraciones se implementan por revisión. Las migraciones deben coincidir con `docs/database.md`; si cambia una, se actualiza el otro en el mismo cambio.

## Documentación

- [Historias de usuario](docs/talitacumi-historias.md): 39 historias, 10 módulos, 5 revisiones y trazabilidad Jira.
- [Base de datos](docs/database.md): principios, diagramas, diccionario de tablas, reglas y flujos.
- [Visor de la base de datos](docs/database.html): navegable, con búsqueda, modo oscuro y diagramas ampliables.
- [Índice de documentación](docs/README.md).

## Stack

| Capa | Tecnología |
|---|---|
| Backend | Laravel 13 / PHP 8.4-FPM |
| Frontend | Vue 3 + Inertia 3 + TypeScript |
| Estilos | Tailwind CSS 4 + tema TailAdmin |
| Base de datos | MySQL 8.4 |
| Servidor web | Nginx |
| Build/dev | Vite 8 + Node 22 LTS |
| Autenticación | Sesiones Laravel + Inertia `useForm` |
| Contenedores | Docker + Docker Compose |

Versiones fijadas en Docker: **PHP 8.4.27**, **Node 22.23.5**, **MySQL 8.4**, **Nginx 1.30.7**.

## Requisitos

- Docker Engine + Docker Compose v2+.
- Git.
- `make` (Linux/macOS; en Windows usar WSL).
- Puertos libres: **8091**, **5175**, **8082**, **8027** y **3308**. Se pueden cambiar en `.env`.
- No se necesita PHP, Composer ni Node instalados en el host.

## Instalación

### Primer arranque

```bash
git clone <URL_DEL_REPOSITORIO> sistemaTalitaCumi
cd sistemaTalitaCumi
cp .env.example .env
make up
```

`make up` construye las imágenes y levanta el stack. La primera vez puede tardar varios minutos porque instala dependencias de Composer, crea la base, ejecuta las migraciones, siembra el usuario administrador y crea el storage link.

Si el archivo `.env` ya existe, no lo sobrescribas.

### Verificación

```bash
make ps
make logs S=app
```

Cuando los servicios estén saludables, abre:

| Servicio | URL |
|---|---|
| Aplicación | http://localhost:8091 |
| Vite (assets/HMR, solo desarrollo) | http://localhost:5175 |
| Adminer | http://localhost:8082 |
| Mailpit | http://localhost:8027 |
| MySQL (host) | `localhost:3308` |

### Credenciales de desarrollo

- **App:** `admin@talitacumi.test` / `Admin12345!`
- **Adminer:** servidor `db`, usuario `talitacumi`, contraseña `talitacumi_dev_password`, base `talitacumi`
- **MySQL root:** contraseña `root`

> Cambia estas credenciales antes de desplegar fuera del entorno local.

### Detener, reiniciar y resetear

```bash
make down       # detiene y elimina contenedores; conserva la base
make restart    # reinicia
make fresh      # migrate:fresh + seed; borra los datos
make up         # vuelve a levantar
```

### Si cambian los puertos

Edita `.env` y vuelve a levantar:

```dotenv
APP_PORT=8091
VITE_PORT=5175
MYSQL_HOST_PORT=3308
ADMINER_PORT=8082
MAILPIT_PORT=8027
```

```bash
make up
```

## Variables de entorno

| Variable | Uso | Valor por defecto |
|---|---|---|
| `APP_NAME` | Nombre de la aplicación | `Sistema Talita Cumi` |
| `APP_ENV` | Entorno | `local` |
| `APP_KEY` | Clave de Laravel | Se genera en el primer arranque |
| `APP_URL` | URL pública | `http://localhost:8091` |
| `APP_PORT` | Puerto de Nginx/App | `8091` |
| `APP_LOCALE` | Idioma | `es` |
| `APP_TIMEZONE` | Zona horaria | `America/La_Paz` |
| `APP_CURRENCY` | Moneda | `BOB` |
| `DB_HOST` | Host de MySQL dentro de Docker | `db` |
| `DB_PORT` | Puerto interno de MySQL | `3306` |
| `DB_DATABASE` | Base de datos | `talitacumi` |
| `DB_USERNAME` | Usuario de la base | `talitacumi` |
| `DB_PASSWORD` | Contraseña de la base | `talitacumi_dev_password` |
| `MYSQL_HOST_PORT` | Puerto de MySQL en el host | `3308` |
| `VITE_PORT` | Puerto de Vite/HMR | `5175` |
| `ADMINER_PORT` | Puerto de Adminer | `8082` |
| `MAILPIT_PORT` | Puerto de Mailpit | `8027` |
| `MAIL_HOST` | Host SMTP de desarrollo | `mailpit` |
| `MAIL_PORT` | Puerto SMTP de desarrollo | `1025` |
| `SESSION_DRIVER` | Sesiones | `database` |
| `QUEUE_CONNECTION` | Colas | `database` |
| `FILESYSTEM_DISK` | Archivos | `local` |
| `UID` / `GID` | Permisos del host | `1000` |

## Puertos

| Servicio | Host | Interno |
|---|---|---|
| Nginx / App | 8091 | 80 |
| MySQL | 3308 | 3306 |
| Vite | 5175 | 5175 |
| Adminer | 8082 | 8080 |
| Mailpit | 8027 | 8025 |
| PHP-FPM | — | 9000 |
| SMTP Mailpit | — | 1025 |

El proyecto Compose se llama `sistema-talitacumi-dev`, con red y volúmenes propios, para no chocar con el proyecto `TalitaCumi` existente ni con otros stacks.

## Comandos

```bash
make up                     # construir y levantar
make ps                     # estado de servicios
make logs S=app             # logs en vivo de un servicio
make down                   # detener y eliminar contenedores (conserva BD)
make restart                # reiniciar
make shell                  # shell dentro del contenedor app
make artisan ARGS="route:list"
make composer ARGS="require paquete"
make npm ARGS="install paquete"
make migrate
make seed
make fresh                  # migrate:fresh + seed (borra datos)
make test                   # PHPUnit
make type-check             # vue-tsc
make build                  # build de producción del frontend
make docs-db                # regenera docs/database.html
```

También se puede usar directamente `docker compose`.

## Estructura

```text
app/
├── Http/
│   ├── Controllers/Auth/      # Login y registro
│   ├── Middleware/            # HandleInertiaRequests
│   └── Requests/Auth/         # Validación y rate limiting
└── Models/

resources/
├── css/app.css                # Tailwind 4 + estilos del tema
├── js/
│   ├── app.ts                 # Bootstrap de Inertia
│   ├── core/                  # Composables, directivas, toasts
│   ├── layout/                # Sidebar, header, layouts
│   ├── pages/                 # Páginas del tema + módulos
│   ├── shared/                # Componentes UI reutilizables
│   └── types/
└── views/app.blade.php        # Documento raíz de Inertia

database/
├── migrations/                # Migraciones versionadas
└── seeders/                   # Datos iniciales

docs/                          # Historias, base de datos y visor
scripts/                       # Generador del visor de la base
routes/web.php                 # Rutas de auth + rutas Inertia
lang/es/                       # Mensajes de auth/validación en español
docker/                        # PHP, Nginx y Node
docker-compose.yml
```

## Autenticación

El esqueleto actual incluye:

- `GET/POST /login` — inicio de sesión con correo y contraseña, rate limiting y “recordarme”.
- `GET/POST /register` — registro público del esqueleto; se ajustará al modelo de usuarios del backlog.
- `POST /logout` — cierre de sesión desde el menú de usuario.
- Todas las páginas del panel están protegidas por el middleware `auth`; los invitados se redirigen a `/login`.
- El usuario autenticado se comparte con Inertia desde `HandleInertiaRequests` (`auth.user`).
- `APP_LOCALE=es`, zona horaria `America/La_Paz`, moneda `BOB`.

El backlog define además:

- Login con **correo o username**.
- Usuarios con **uno o más roles**.
- Contraseña temporal y cambio obligatorio en el primer ingreso.
- Permisos por rol y sucursal.

## Añadir un módulo

1. Crea la página en `resources/js/pages/modulos/MiModulo.vue`.
2. Registra la ruta dentro del grupo `auth` en `routes/web.php`:

```php
Route::inertia('/modulos/mi-modulo', 'modulos/MiModulo', [
    'title' => 'Mi módulo',
]);
```

3. Agrega la entrada en `resources/js/layout/shell/app-sidebar/sidebarData.ts`.
4. Si la página debe usar el layout del panel, colócala bajo un prefijo incluido en `adminPrefixes` de `resources/js/app.ts` (por ejemplo `modulos/`) o asígnalo explícitamente con `defineOptions({ layout: AppLayout })`.

Los formularios usan `useForm` de Inertia:

```ts
const form = useForm({ nombre: '' })
form.post('/modulos/mi-modulo')
```

Los errores de validación del backend llegan en `form.errors` y se muestran automáticamente vía props compartidas.

## Vite y HMR en Docker

- Vite corre en su propio contenedor y publica el puerto **5175**.
- Laravel lee `public/hot` y genera las URLs de assets hacia `http://localhost:5175`.
- El HMR funciona a través de ese puerto; la app se sigue usando en `http://localhost:8091`.
- Si cambias `package.json`, reconstruye la imagen de Node:

```bash
docker compose build vite
docker compose up -d vite
```

Si necesitas reinstalar dependencias desde cero:

```bash
docker compose down
docker volume rm sistema-talitacumi-dev-node-modules
make up
```

Para dependencias PHP:

```bash
make composer ARGS="require proveedor/paquete"
# o, si el volumen vendor quedó inconsistente:
docker compose down
docker volume rm sistema-talitacumi-dev-vendor
make up
```

## Pruebas

```bash
make test
```

Las pruebas usan **SQLite en memoria** (`phpunit.xml` fuerza `APP_ENV=testing`, `DB_CONNECTION=sqlite` y `DB_DATABASE=:memory:`), por lo que nunca tocan la base MySQL de desarrollo.

## Despliegue

El compose actual está pensado para desarrollo local (bind mounts, Vite con HMR y seed automático). Para producción:

1. Genera los assets:

```bash
make build
```

2. Elimina `public/hot` y no levantes el servicio `vite`.
3. Ajusta `.env`:
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_URL` con el dominio real
   - `APP_KEY` generada
   - credenciales de MySQL
   - correo SMTP real
4. Ejecuta migraciones y enlaces:

```bash
make artisan ARGS="migrate --force"
make artisan ARGS="storage:link"
```

5. Genera las cachés de Laravel:

```bash
make artisan ARGS="config:cache"
make artisan ARGS="route:cache"
make artisan ARGS="view:cache"
```

6. Nginx sirve `public/` y PHP-FPM atiende Laravel.
7. Configura HTTPS, respaldos de la base y de los archivos, y monitoreo.
8. Si se usan colas, ejecuta un worker con `php artisan queue:work`.

## Solución de problemas

| Problema | Causa probable | Solución |
|---|---|---|
| Un puerto está ocupado | Otro servicio usa 8091, 5175, 8082, 8027 o 3308 | Cambia el puerto en `.env` y ejecuta `make up`. |
| Vite no carga assets o HMR | `public/hot` apunta a un Vite caído | Revisa `make logs S=vite`, reinicia con `make restart` y verifica `http://localhost:5175`. |
| Error 500 al abrir la app | `.env`, `APP_KEY` o permisos | Revisa `make logs S=app`; genera la clave o corrige permisos de `storage` y `bootstrap/cache`. |
| Cambios en `package.json` no se aplican | Imagen/volumen de Node desactualizado | `docker compose build vite`, `docker compose up -d vite`, o elimina el volumen `node-modules`. |
| Cambios en `composer.json` no se aplican | Imagen/volumen de PHP desactualizado | Reconstruye `app` o elimina el volumen `vendor`. |
| Las migraciones fallan | MySQL aún no está listo o credenciales incorrectas | `make ps`, `make logs S=db` y revisa `DB_*`/`MYSQL_*`. |
| No llegan correos de prueba | Mailpit no está configurado | Usa `MAIL_HOST=mailpit`, `MAIL_PORT=1025` y abre http://localhost:8027. |
| `make: command not found` | Falta `make` en el host | Instala `make` o usa los comandos equivalentes de `docker compose`. |
| Choca con el proyecto `TalitaCumi` anterior | Puertos o nombres de contenedores repetidos | Este compose usa `sistema-talitacumi-dev` y puertos propios; cambia los puertos en `.env` si hace falta. |

## Tema y licencia

El diseño base es **TailAdmin** (free admin dashboard template). Los logos actuales son los del tema; se reemplazan en `public/images/logo/` cuando exista la identidad visual de Talita Cumi. Se conserva la atribución y licencia del template original.
