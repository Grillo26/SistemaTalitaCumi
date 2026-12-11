# Base de datos

Referencia del esquema **MySQL 8.4** de **TalitaCumi**, Centro Integral de Desarrollo Infantil (Yacuiba, Bolivia). Es el diseño acordado antes de programar: las migraciones deben coincidir con este documento y, si cambias una, actualizas el otro en el mismo cambio.

> Visor en el navegador: `docs/database.html` (se genera con `python3 scripts/build-db-docs.py`; no se edita a mano).

## Contexto del negocio

TalitaCumi atiende niños en dos áreas: **Salas Grupales** e **Intervención Terapéutica** (entrevista, terapias individuales y programas grupales). El sistema registra pacientes y padres, profesionales, servicios y tarifas, inscripciones con horario, agenda de turnos, asistencia, notas de sesión, pagos y comprobantes, actividades extra, inventario y reportes.

Al inicio opera **una sucursal**, pero el diseño queda preparado para varias: los **pacientes** y los **servicios** son globales; las **inscripciones, turnos, pagos, actividades y stock** pertenecen a una sucursal; los usuarios se asignan a una o más sucursales; el Administrador ve la vista consolidada. El sistema **no controla choques de agenda** (la coordinación es interna) y **no emite facturas** (solo comprobantes internos). No hay bitácora: los historiales operativos son los cambios de turno y los movimientos de stock.

El diseño sigue las **39 historias de usuario** del backlog (`talitacumi-historias.md`), organizadas en 10 módulos y 5 revisiones. La [trazabilidad](#trazabilidad) dice qué tablas cubren cada historia.

| # | Módulo | Tablas principales |
|---|---|---|
| M1 | Sucursales y configuración | `company_profile`, `branches`, `settings`, `document_sequences`, `media` |
| M2 | Usuarios, roles y seguridad y permisos | `users`, `roles`, `role_user`, `permissions`, `permission_role`, `branch_user` |
| M3 | Servicios | `service_areas`, `services`, `service_prices` |
| M4 | Profesionales | `professionals`, `professional_service`, `professional_branch` |
| M5 | Pacientes, padres e inscripciones | `patients`, `guardians`, `patient_guardian`, `allergies`, `patient_allergies`, `medications`, `patient_medications`, `enrollments`, `enrollment_dates` |
| M6 | Agenda y turnos | `turns`, `session_notes`, `turn_changes` |
| M7 | Pagos | `payments` |
| M8 | Actividades extra | `activities`, `activity_registrations` |
| M9 | Inventario | `inventory_categories`, `products`, `stocks`, `stock_movements`, `sales`, `sale_items` |
| M10 | Reportes y alertas | Sin tablas propias: consultas de solo lectura (ver «Reportes y panel») |

## Principios

- **Multisucursal preparado, una sucursal al inicio.** Toda operación lleva `branch_id`: inscripciones, turnos, pagos, actividades y stock. Los pacientes y los servicios son globales; las tarifas pueden ser globales o por sucursal. El Administrador puede consultar el consolidado.
- **Lo que la base puede garantizar, lo garantiza.** FKs, CHECKs, índices únicos y transacciones. La aplicación valida antes solo para dar mensajes claros.
- **Los documentos no se borran.** Los pagos se anulan; los turnos se cancelan; las ventas se anulan; las inscripciones se cancelan. Cada anulación guarda estado, fecha, usuario y motivo. No hay bitácora general.
- **Precios congelados.** La inscripción copia precio, descripción y tipo de cobro. La venta copia el precio del producto. La actividad copia su precio en la inscripción. Cambiar un precio no altera documentos pasados.
- **Sin control de choques.** No hay restricción única por profesional, paciente o sala en el mismo horario. El sistema permite turnos superpuestos; la coordinación es interna.
- **Próximo pago calculado.** `enrollments.next_payment_date` es una caché derivada. En programas mensuales se calcula con el período configurable (30 días por defecto) desde el inicio del período cubierto. En terapias individuales se calcula antes de la última sesión del bloque, con la anticipación configurable. Se recalcula al registrar un pago o al cambiar el horario.
- **Caja solo por reporte.** No hay cierre diario. Los ingresos diarios y semanales son consultas sobre `payments`.
- **Stock por sucursal.** `stocks.quantity` es la existencia actual por sucursal; `stock_movements` es el kardex que la explica. La cantidad no puede ser negativa. La venta y el ajuste se validan dentro de la transacción.
- **Un pago, un origen.** Un pago se vincula a una inscripción, una inscripción a actividad o una venta; nunca a dos. La base lo garantiza con un CHECK.
- **Comprobantes correlativos por sucursal.** `document_sequences` entrega el número dentro de la transacción; la base lo hace único por sucursal.
- **Permisos en el servidor.** Cada acción se valida en el backend, no solo ocultando botones. El Profesional solo ve su agenda, sus pacientes asignados y sus notas; no ve pagos ni configuración.
- **Multi-rol.** Un usuario puede tener uno o más de los tres roles fijos. No hay selector de rol: el menú muestra la unión de módulos permitidos. El perfil profesional se vincula al usuario y habilita «Mi agenda» cuando tiene el rol Profesional.

## Convenciones

| Tema | Convención |
|---|---|
| Nombres | Tablas y columnas en inglés, `snake_case`, tablas en plural. La interfaz va en español. |
| Claves | `bigint` identity (`$table->id()`). |
| Dinero | `numeric(12,2)` en bolivianos. En PHP usar `brick/math` o casts `decimal:2`; nunca `float`. |
| Cantidades | `integer` en unidades. No hay fracciones. |
| Fechas | `date` para fechas sin hora; `time` para horarios de inscripción; `timestamp` para eventos, guardado en UTC y mostrado en `America/La_Paz`. |
| Estados | `varchar` + `CHECK (... IN (...))`, mapeado a enums de PHP. No usar el tipo ENUM de MySQL. |
| FKs | Índice explícito. `ON DELETE RESTRICT` en lo transaccional; `ON DELETE CASCADE` solo en detalles propios. |
| Borrado | No hay borrado físico de documentos. Los maestros se desactivan con `is_active` o `status`. |
| Nulos | `NOT NULL` salvo las columnas marcadas como NULL en el diccionario. |
| Correlativos | `document_sequences` por sucursal y tipo; el número se genera dentro de la transacción del pago. |
| Archivos | `media` guarda el logo y el formulario de inscripción firmado; disco privado y URL firmada. Se valida tipo y tamaño. |
| WhatsApp | Sin API ni envíos automáticos. El botón abre `https://wa.me/<número>?text=<mensaje>`; los teléfonos se guardan en E.164 (`+591...`). |
| Anulación | `status`, `voided_at`, `voided_by`, `void_reason`; el CHECK exige los tres cuando `status = 'voided'`. |
| Búsqueda | Índices en nombres y documentos de pacientes, profesionales y productos. |
| Tablas de Laravel | `cache`, `jobs`, `sessions`, `password_reset_tokens`, `failed_jobs`, etc. las crea el framework y no se detallan aquí. |

### Migraciones por revisión

Las tablas se crean por revisión, a medida que se construye cada módulo (`database/migrations/`):

| Revisión | Módulos | Tablas |
|---|---|---|
| 1 (12/12/2026) | M1–M6 (núcleo) | `company_profile`, `branches`, `users`, `roles`, `role_user`, `permissions`, `permission_role`, `branch_user`, `settings`, `document_sequences`, `media`, `service_areas`, `services`, `service_prices`, `professionals`, `professional_service`, `professional_branch`, `patients`, `guardians`, `patient_guardian`, `allergies`, `patient_allergies`, `medications`, `patient_medications`, `enrollments`, `enrollment_dates`, `turns`, `session_notes`, `turn_changes` |
| 2 (26/12/2026) | M1–M6 (completar UI) | Sin tablas nuevas: se completan usuarios, roles, sucursales, servicios, profesionales, entrevista y búsqueda sobre el esquema de la Revisión 1 |
| 3 (09/01/2027) | M7–M8 | `payments`, `activities`, `activity_registrations` |
| 4 (23/01/2027) | M9 | `inventory_categories`, `products`, `stocks`, `stock_movements`, `sales`, `sale_items`; se agrega `payments.sale_id` con FK |
| 5 (06/02/2027) | M10 | Sin tablas nuevas: reportes y exportaciones son consultas |

**Orden de FKs en la Revisión 3/4.** En la Revisión 3 se crean `activities`, `activity_registrations` y `payments` (con `enrollment_id` y `activity_registration_id`). En la Revisión 4 se crean `sales` y se agrega `payments.sale_id` con FK. El CHECK final de `payments` exige exactamente un origen: inscripción, actividad o venta.

## Diagramas por módulo

No se dibujan las relaciones con `branches` ni con `users` en todos los módulos: toda tabla con `branch_id` pertenece a una sucursal, y `user_id`/`*_by` apuntan a `users`. Las tablas de otros módulos aparecen solo con su `id` o con sus columnas mínimas.

### M1 · Sucursales y configuración

`company_profile` es una sola fila con los datos de **la empresa**, comunes a todas las sucursales. `branches` guarda cada sucursal; al inicio hay una activa y se pueden agregar más. `settings` guarda los parámetros configurables. `media` guarda el logo y el formulario de inscripción firmado.

```mermaid
erDiagram
    company_profile {
        smallint id PK
        varchar name
        varchar nit
        text address
        json phones
        varchar email
    }
    branches {
        bigint id PK
        varchar code UK
        varchar name
        text address
        varchar phone
        varchar email
        varchar manager_name
        boolean is_active
    }
    settings {
        bigint id PK
        varchar key UK
        text value
        varchar type
        varchar group
    }
    document_sequences {
        bigint id PK
        bigint branch_id FK
        varchar document_type
        varchar prefix
        bigint next_number
        smallint padding
    }
    media {
        bigint id PK
        varchar mediable_type
        bigint mediable_id
        varchar collection
        varchar disk
        varchar path
        varchar original_name
    }
    users {
        bigint id PK
        varchar email
    }
    branches ||--o{ document_sequences : "correlativos"
    users ||--o{ media : "sube"
```

### M2 · Usuarios, roles y seguridad y permisos

`users` puede tener uno o más roles en `role_user`; el menú muestra la unión de módulos permitidos y no hay selector de rol. `roles` y `permissions` se relacionan en `permission_role`. La contraseña temporal y el cambio obligatorio viven en `users`.

```mermaid
erDiagram
    users {
        bigint id PK
        varchar first_name
        varchar last_name
        varchar username UK
        varchar email UK
        boolean is_active
        boolean must_change_password
    }
    roles {
        bigint id PK
        varchar name
        varchar slug UK
    }
    role_user {
        bigint user_id FK
        bigint role_id FK
    }
    permissions {
        bigint id PK
        varchar name
        varchar slug UK
        varchar module
    }
    permission_role {
        bigint role_id FK
        bigint permission_id FK
    }
    branch_user {
        bigint branch_id FK
        bigint user_id FK
    }
    branches {
        bigint id PK
        varchar name
    }
    users ||--o{ role_user : "tiene"
    roles ||--o{ role_user : "asignado"
    users ||--o{ branch_user : "trabaja"
    branches ||--o{ branch_user : "asigna"
    roles ||--o{ permission_role : "posee"
    permissions ||--o{ permission_role : "asignado"
```

### M3 · Servicios

`service_areas` contiene las dos áreas: **Intervención Terapéutica** y **Programas Grupales**. Los servicios cuelgan de un área; el precio vive en el servicio final. `service_prices` permite varias tarifas o paquetes por servicio, con `branch_id` nulo para precios globales o con sucursal para precios locales.

```mermaid
erDiagram
    service_areas {
        bigint id PK
        varchar name UK
        varchar kind
        text description
        boolean is_active
    }
    services {
        bigint id PK
        bigint area_id FK
        varchar name
        smallint duration_minutes
        boolean is_active
    }
    service_prices {
        bigint id PK
        bigint service_id FK
        bigint branch_id FK
        varchar description
        numeric amount_bob
        varchar billing_type
        boolean is_active
    }
    branches {
        bigint id PK
        varchar name
    }
    service_areas ||--o{ services : "agrupa"
    services ||--o{ service_prices : "tarifas"
    branches ||--o{ service_prices : "precio local"
```

### M4 · Profesionales

`professionals` se vincula a un usuario y puede atender varios servicios y trabajar en varias sucursales.

```mermaid
erDiagram
    professionals {
        bigint id PK
        bigint user_id FK
        varchar first_name
        varchar last_name
        varchar document_number UK
        varchar email UK
        varchar specialty
        boolean is_active
    }
    professional_service {
        bigint professional_id FK
        bigint service_id FK
    }
    professional_branch {
        bigint professional_id FK
        bigint branch_id FK
    }
    users {
        bigint id PK
        varchar email
    }
    services {
        bigint id PK
        varchar name
    }
    branches {
        bigint id PK
        varchar name
    }
    users ||--|| professionals : "cuenta"
    professionals ||--o{ professional_service : "atiende"
    services ||--o{ professional_service : "asignado"
    professionals ||--o{ professional_branch : "trabaja"
    branches ||--o{ professional_branch : "sucursal"
```

### M5 · Pacientes, padres e inscripciones

El paciente es global. Los tutores se guardan una sola vez en `guardians` y se vinculan a uno o varios pacientes en `patient_guardian` con relación `father`, `mother` o `guardian`. Las alergias y los medicamentos se seleccionan de catálogos administrados por el sistema; la medicación guarda dosis, frecuencia y observaciones por paciente. La inscripción pertenece a una sucursal y las fechas reales de las sesiones se guardan en `enrollment_dates`. El formulario firmado y la foto opcional de la ficha se guardan en `media`.

```mermaid
erDiagram
    patients {
        bigint id PK
        varchar code UK
        varchar first_name
        varchar last_name
        date birth_date
        varchar document_number UK
        varchar emergency_phone
        text address
        boolean has_allergies
        boolean has_medication
        varchar status
    }
    guardians {
        bigint id PK
        varchar first_name
        varchar last_name
        varchar document_number UK
        varchar phone
        varchar phone_country_code
        varchar email
        varchar occupation
    }
    patient_guardian {
        bigint patient_id FK
        bigint guardian_id FK
        varchar relationship
        boolean is_primary
    }
    allergies {
        bigint id PK
        varchar name UK
        boolean is_active
    }
    patient_allergies {
        bigint patient_id FK
        bigint allergy_id FK
    }
    medications {
        bigint id PK
        varchar name UK
        boolean is_active
    }
    patient_medications {
        bigint patient_id FK
        bigint medication_id FK
        varchar dose
        varchar frequency
        text observations
    }
    enrollments {
        bigint id PK
        bigint patient_id FK
        bigint branch_id FK
        bigint service_id FK
        bigint service_price_id FK
        numeric price_amount_bob
        varchar billing_type
        date start_date
        date end_date
        date next_payment_date
        varchar interview_status
        varchar status
    }
    enrollment_dates {
        bigint id PK
        bigint enrollment_id FK
        date session_date
        time start_time
        smallint duration_minutes
    }
    branches {
        bigint id PK
        varchar name
    }
    services {
        bigint id PK
        varchar name
    }
    service_prices {
        bigint id PK
        bigint service_id FK
        numeric amount_bob
    }
    patients ||--o{ patient_guardian : "tiene"
    guardians ||--o{ patient_guardian : "tutor"
    patients ||--o{ patient_allergies : "tiene"
    allergies ||--o{ patient_allergies : "registrada"
    patients ||--o{ patient_medications : "toma"
    medications ||--o{ patient_medications : "registrado"
    patients ||--o{ enrollments : "inscribe"
    branches ||--o{ enrollments : "sucursal"
    services ||--o{ enrollments : "servicio"
    service_prices ||--o{ enrollments : "tarifa"
    enrollments ||--o{ enrollment_dates : "fechas"
```

### M6 · Agenda y turnos

`turns` nace sin profesional y con estado `scheduled`; después se asigna el profesional. No hay sala ni restricción de choques. `session_notes` guarda la nota del turno y `turn_changes` el historial de reprogramaciones y cambios de profesional, con alcance `single` o `future`.

```mermaid
erDiagram
    turns {
        bigint id PK
        bigint branch_id FK
        bigint patient_id FK
        bigint enrollment_id FK
        bigint service_id FK
        bigint professional_id FK
        timestamp starts_at
        smallint duration_minutes
        varchar status
    }
    session_notes {
        bigint id PK
        bigint turn_id FK
        bigint professional_id FK
        text note
    }
    turn_changes {
        bigint id PK
        bigint turn_id FK
        varchar change_type
        varchar change_scope
        timestamp old_starts_at
        timestamp new_starts_at
        bigint old_professional_id FK
        bigint new_professional_id FK
        bigint changed_by FK
    }
    enrollments {
        bigint id PK
        bigint patient_id FK
        bigint service_id FK
    }
    patients {
        bigint id PK
        varchar first_name
        varchar last_name
    }
    professionals {
        bigint id PK
        varchar first_name
        varchar last_name
    }
    services {
        bigint id PK
        varchar name
    }
    branches {
        bigint id PK
        varchar name
    }
    enrollments ||--o{ turns : "genera"
    patients ||--o{ turns : "recibe"
    services ||--o{ turns : "servicio"
    professionals ||--o{ turns : "atiende"
    branches ||--o{ turns : "sucursal"
    turns ||--o| session_notes : "nota"
    turns ||--o{ turn_changes : "cambios"
```

### M7 · Pagos

El pago pertenece a una sucursal y a un paciente. Se vincula a **una** inscripción, inscripción a actividad o venta. Guarda quién pagó (`guardians`), el período cubierto y el comprobante correlativo por sucursal.

```mermaid
erDiagram
    payments {
        bigint id PK
        bigint branch_id FK
        bigint patient_id FK
        bigint enrollment_id FK
        bigint activity_registration_id FK
        bigint sale_id FK
        bigint payer_guardian_id FK
        varchar payer_type
        numeric amount_bob
        timestamp paid_at
        varchar method
        date period_start
        date period_end
        varchar status
        varchar receipt_number
    }
    patients {
        bigint id PK
        varchar first_name
        varchar last_name
    }
    guardians {
        bigint id PK
        varchar first_name
        varchar last_name
        varchar phone
        varchar phone_country_code
    }
    enrollments {
        bigint id PK
        bigint service_id FK
    }
    activity_registrations {
        bigint id PK
        bigint activity_id FK
    }
    sales {
        bigint id PK
        numeric total_bob
    }
    branches {
        bigint id PK
        varchar name
    }
    patients ||--o{ payments : "paga"
    branches ||--o{ payments : "sucursal"
    enrollments ||--o{ payments : "cubre"
    guardians ||--o{ payments : "pagador"
    activity_registrations ||--o{ payments : "actividad"
    sales ||--o{ payments : "venta"
```

### M8 · Actividades extra

La actividad pertenece a una sucursal y tiene precio y cupo opcional. La inscripción a la actividad es única por niño y actividad; el pago se registra en `payments`.

```mermaid
erDiagram
    activities {
        bigint id PK
        bigint branch_id FK
        varchar name
        date activity_date
        time start_time
        numeric price_bob
        integer capacity
        varchar status
    }
    activity_registrations {
        bigint id PK
        bigint activity_id FK
        bigint patient_id FK
        numeric price_bob
        varchar status
    }
    patients {
        bigint id PK
        varchar first_name
        varchar last_name
    }
    payments {
        bigint id PK
        numeric amount_bob
        varchar method
        varchar status
    }
    branches {
        bigint id PK
        varchar name
    }
    branches ||--o{ activities : "sucursal"
    activities ||--o{ activity_registrations : "inscribe"
    patients ||--o{ activity_registrations : "participa"
    activity_registrations ||--o{ payments : "pago"
```

### M9 · Inventario

Las categorías son globales y distinguen `sale` (venta) de `fixed_asset` (activo fijo). El stock es por sucursal; `stock_movements` es el kardex. La venta descuenta stock y se cobra con un pago.

```mermaid
erDiagram
    inventory_categories {
        bigint id PK
        varchar name UK
        varchar type
        boolean is_active
    }
    products {
        bigint id PK
        bigint category_id FK
        varchar code UK
        varchar name
        numeric price_bob
        boolean is_active
    }
    stocks {
        bigint id PK
        bigint product_id FK
        bigint branch_id FK
        integer quantity
        integer min_stock
    }
    stock_movements {
        bigint id PK
        bigint branch_id FK
        bigint product_id FK
        varchar movement_type
        integer quantity_delta
        varchar reason
        varchar reference_type
        bigint reference_id
    }
    sales {
        bigint id PK
        bigint branch_id FK
        bigint patient_id FK
        timestamp sold_at
        numeric total_bob
        varchar status
    }
    sale_items {
        bigint id PK
        bigint sale_id FK
        bigint product_id FK
        integer quantity
        numeric unit_price_bob
        numeric subtotal_bob
    }
    branches {
        bigint id PK
        varchar name
    }
    patients {
        bigint id PK
        varchar first_name
        varchar last_name
    }
    inventory_categories ||--o{ products : "clasifica"
    products ||--o{ stocks : "existencias"
    branches ||--o{ stocks : "sucursal"
    products ||--o{ stock_movements : "movimientos"
    branches ||--o{ stock_movements : "sucursal"
    branches ||--o{ sales : "sucursal"
    patients ||--o{ sales : "compra"
    sales ||--o{ sale_items : "detalle"
    products ||--o{ sale_items : "producto"
    sales ||--o{ stock_movements : "origen"
```

### M10 · Reportes y alertas

Sin tablas propias. Los reportes son consultas de solo lectura sobre `payments`, `turns`, `enrollments`, `sales`, `activities` y `stocks`. La alerta de próximo pago lee `enrollments.next_payment_date` y los teléfonos de `guardians`.


## Diccionario

### M1 · Sucursales y configuración

#### `company_profile`: Datos de la empresa

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | `smallint` | No | PK. Siempre `1`: una sola fila. |
| `name` | `varchar(150)` | No | Nombre comercial de TalitaCumi. |
| `nit` | `varchar(30)` | Sí | NIT para el comprobante interno. |
| `address` | `text` | Sí | Dirección de la empresa. |
| `phones` | `json` | Sí | Teléfonos; lista de strings. |
| `email` | `varchar(150)` | Sí | Correo de contacto. |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

#### `branches`: Sucursales

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | `bigint` | No | PK. |
| `code` | `varchar(10)` | No | Único. Prefijo de comprobantes (ej. `CEN`). |
| `name` | `varchar(100)` | No | Único por empresa. |
| `address` | `text` | Sí | Dirección de la sucursal. |
| `phone` | `varchar(30)` | Sí | Teléfono. |
| `email` | `varchar(150)` | Sí | Correo. |
| `manager_name` | `varchar(150)` | Sí | Encargado. |
| `is_active` | `boolean` | No | Default `true`. Una sucursal inactiva no recibe nuevas operaciones. |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

#### `settings`: Parámetros del sistema

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | `bigint` | No | PK. |
| `key` | `varchar(80)` | No | Único. |
| `value` | `text` | Sí | |
| `type` | `varchar(20)` | No | `string`, `integer`, `boolean`, `json`. |
| `group` | `varchar(50)` | No | `general`, `billing`, `agenda`. |
| `description` | `varchar(255)` | Sí | |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

Parámetros iniciales: `monthly_period_days = 30`, `alert_window_days = 7`, `individual_payment_lead_days = 3`, `session_duration_minutes = 50`, `currency = BOB`, `timezone = America/La_Paz`, `default_phone_country_code = +591`.

#### `document_sequences`: Correlativos

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | `bigint` | No | PK. |
| `branch_id` | `bigint` | No | FK → `branches`. |
| `document_type` | `varchar(30)` | No | `receipt`. |
| `prefix` | `varchar(10)` | Sí | Prefijo visible. |
| `next_number` | `bigint` | No | Default `1`. |
| `padding` | `smallint` | No | Default `6`. |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

Único: (`branch_id`, `document_type`). El número se reserva con `SELECT ... FOR UPDATE` dentro de la transacción del pago.

#### `media`: Archivos y documentos

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | `bigint` | No | PK. |
| `mediable_type` | `varchar(100)` | No | Modelo: `CompanyProfile`, `Patient`. |
| `mediable_id` | `bigint` | No | ID del modelo. |
| `collection` | `varchar(50)` | No | `logo`, `enrollment_form`, `patient_card`. |
| `disk` | `varchar(30)` | No | Default `local` (`storage/app/private`). |
| `path` | `varchar(500)` | No | Ruta interna. |
| `original_name` | `varchar(255)` | Sí | Nombre original. |
| `mime_type` | `varchar(100)` | Sí | |
| `size` | `bigint` | Sí | Bytes. |
| `uploaded_by` | `bigint` | Sí | FK → `users`. |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

Índice: (`mediable_type`, `mediable_id`, `collection`).

### M2 · Usuarios, roles y seguridad y permisos

#### `users`: Usuarios

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | `bigint` | No | PK. |
| `first_name` | `varchar(80)` | No | |
| `last_name` | `varchar(80)` | No | |
| `username` | `varchar(50)` | No | Único. Login junto con el correo. |
| `email` | `varchar(150)` | No | Único. Login junto con el username. |
| `email_verified_at` | `timestamp` | Sí | Estándar de Laravel. |
| `password` | `varchar(255)` | No | Hash. Mínimo 4 caracteres. |
| `is_active` | `boolean` | No | Default `true`. |
| `must_change_password` | `boolean` | No | Default `true` para contraseña temporal. |
| `last_login_at` | `timestamp` | Sí | |
| `remember_token` | `varchar(100)` | Sí | |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

Los roles se asignan en `role_user`; un usuario puede tener uno o más.

#### `roles`: Roles

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | `bigint` | No | PK. |
| `name` | `varchar(50)` | No | `Administrador`, `Recepcionista`, `Profesional`. |
| `slug` | `varchar(50)` | No | Único. `admin`, `receptionist`, `professional`. |
| `description` | `varchar(255)` | Sí | |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

Los roles son fijos; un usuario puede combinar varios.

#### `role_user`: Roles del usuario

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `user_id` | `bigint` | No | PK compuesta, FK → `users`. |
| `role_id` | `bigint` | No | PK compuesta, FK → `roles`. |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

Un usuario puede ser, por ejemplo, Administrador + Profesional o Recepcionista + Profesional. Los permisos efectivos son la unión de sus roles.

#### `permissions`: Permisos

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | `bigint` | No | PK. |
| `name` | `varchar(100)` | No | Nombre visible. |
| `slug` | `varchar(100)` | No | Único. Ej. `patients.create`, `payments.void`. |
| `module` | `varchar(50)` | No | Módulo al que pertenece. |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

#### `permission_role`: Permisos por rol

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `role_id` | `bigint` | No | PK compuesta, FK → `roles`. |
| `permission_id` | `bigint` | No | PK compuesta, FK → `permissions`. |

#### `branch_user`: Usuario en sucursal

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `branch_id` | `bigint` | No | PK compuesta, FK → `branches`. |
| `user_id` | `bigint` | No | PK compuesta, FK → `users`. |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

### M3 · Servicios

#### `service_areas`: Áreas de servicio

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | `bigint` | No | PK. |
| `name` | `varchar(100)` | No | Único. `Intervención Terapéutica`, `Programas Grupales`. |
| `kind` | `varchar(20)` | No | CHECK: `therapeutic`, `group`. Define la modalidad del área. |
| `description` | `text` | Sí | |
| `is_active` | `boolean` | No | Default `true`. |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

Dos filas iniciales: **Intervención Terapéutica** (`therapeutic`) y **Programas Grupales** (`group`). El tipo de cada servicio se deduce del área; el área no tiene precio.

#### `services`: Servicios por área

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | `bigint` | No | PK. |
| `area_id` | `bigint` | No | FK → `service_areas`. |
| `name` | `varchar(120)` | No | Ej. `Entrevista inicial`, `Terapia de lenguaje`, `Preescolar`, `Estimulación temprana`. |
| `description` | `text` | Sí | |
| `duration_minutes` | `smallint` | No | Default `50`. |
| `is_active` | `boolean` | No | Default `true`. |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

Índice: (`area_id`, `is_active`). Un servicio pertenece a un área; no hay `type` en el servicio: la modalidad se deduce de `service_areas.kind`.

#### `service_prices`: Tarifas y paquetes

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | `bigint` | No | PK. |
| `service_id` | `bigint` | No | FK → `services`. |
| `branch_id` | `bigint` | Sí | FK → `branches`. NULL = precio global. |
| `description` | `varchar(150)` | No | Ej. `Sesión 1 vez/semana`, `Estimulación mensual`. |
| `amount_bob` | `numeric(12,2)` | No | Precio. |
| `billing_type` | `varchar(20)` | No | CHECK: `per_session`, `monthly`. |
| `is_active` | `boolean` | No | Default `true`. |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

Índice: (`service_id`, `branch_id`, `is_active`).

### M4 · Profesionales

#### `professionals`: Profesionales

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | `bigint` | No | PK. |
| `user_id` | `bigint` | No | Único, FK → `users`. Usuario con rol Profesional; puede tener otros roles. |
| `first_name` | `varchar(80)` | No | |
| `last_name` | `varchar(80)` | No | |
| `document_number` | `varchar(30)` | No | Único. Carnet. |
| `phone` | `varchar(30)` | Sí | |
| `email` | `varchar(150)` | No | Único. |
| `specialty` | `varchar(100)` | Sí | Ej. `Psicología`, `Fonoaudiología`. |
| `is_active` | `boolean` | No | Default `true`. |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

#### `professional_service`: Servicios que atiende

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `professional_id` | `bigint` | No | PK compuesta, FK → `professionals`. |
| `service_id` | `bigint` | No | PK compuesta, FK → `services`. |

#### `professional_branch`: Sucursales del profesional

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `professional_id` | `bigint` | No | PK compuesta, FK → `professionals`. |
| `branch_id` | `bigint` | No | PK compuesta, FK → `branches`. |

### M5 · Pacientes, padres e inscripciones

#### `patients`: Pacientes

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | `bigint` | No | PK. |
| `code` | `varchar(20)` | No | Único. Código visible, ej. `PAC-0001`. |
| `first_name` | `varchar(80)` | No | |
| `last_name` | `varchar(80)` | No | |
| `birth_date` | `date` | No | |
| `document_number` | `varchar(30)` | Sí | Único si existe. Carnet del niño. |
| `emergency_phone` | `varchar(30)` | Sí | Número de emergencia. |
| `address` | `text` | Sí | Domicilio. |
| `has_allergies` | `boolean` | No | Default `false`. Distingue “No tiene” de “sin dato”. Las alergias se guardan en `patient_allergies`. |
| `has_medication` | `boolean` | No | Default `false`. Distingue “No toma” de “sin dato”. Los medicamentos se guardan en `patient_medications`. |
| `status` | `varchar(20)` | No | CHECK: `active`, `paused`, `withdrawn`. Default `active`. |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

Índices: (`last_name`, `first_name`), (`document_number`).

#### `guardians`: Padres y tutores

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | `bigint` | No | PK. |
| `first_name` | `varchar(80)` | No | |
| `last_name` | `varchar(80)` | No | |
| `document_number` | `varchar(30)` | Sí | Único si existe. Carnet. |
| `phone` | `varchar(30)` | No | E.164 para WhatsApp. |
| `phone_country_code` | `varchar(5)` | No | Default `+591`. Se usa en el formulario. |
| `email` | `varchar(150)` | Sí | |
| `occupation` | `varchar(100)` | Sí | Ocupación. |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

Un tutor se crea una sola vez y puede estar vinculado a varios pacientes (hermanos).

#### `patient_guardian`: Vínculo paciente ↔ tutor

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `patient_id` | `bigint` | No | PK compuesta, FK → `patients`. |
| `guardian_id` | `bigint` | No | PK compuesta, FK → `guardians`. |
| `relationship` | `varchar(20)` | No | CHECK: `father`, `mother`, `guardian`. |
| `is_primary` | `boolean` | No | Default `false`. |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

Un paciente puede tener varios tutores y un tutor puede estar en varios hermanos. La aplicación valida un padre y una madre como máximo; los guardianes pueden ser varios.

#### `allergies`: Catálogo de alergias

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | `bigint` | No | PK. |
| `name` | `varchar(100)` | No | Único. Ej. `Penicilina`, `Polvo`, `Lactosa`. |
| `is_active` | `boolean` | No | Default `true`. Un elemento inactivo no se ofrece en nuevas selecciones. |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

Administrado por el Administrador y por Recepción. Los elementos inactivos conservan las relaciones existentes.

#### `patient_allergies`: Alergias del paciente

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `patient_id` | `bigint` | No | PK compuesta, FK → `patients`. |
| `allergy_id` | `bigint` | No | PK compuesta, FK → `allergies`. |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

Si `patients.has_allergies = true`, debe existir al menos una fila; si es `false`, ninguna. Permite contar niños por alergia.

#### `medications`: Catálogo de medicamentos

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | `bigint` | No | PK. |
| `name` | `varchar(100)` | No | Único. Ej. `Salbutamol`, `Metilfenidato`. |
| `is_active` | `boolean` | No | Default `true`. Un elemento inactivo no se ofrece en nuevas selecciones. |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

Administrado por el Administrador y por Recepción. Los elementos inactivos conservan las relaciones existentes.

#### `patient_medications`: Medicamentos del paciente

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `patient_id` | `bigint` | No | PK compuesta, FK → `patients`. |
| `medication_id` | `bigint` | No | PK compuesta, FK → `medications`. |
| `dose` | `varchar(100)` | Sí | Dosis indicada. |
| `frequency` | `varchar(100)` | Sí | Frecuencia, ej. `cada 8 horas`. |
| `observations` | `text` | Sí | Observaciones. |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

Si `patients.has_medication = true`, debe existir al menos una fila; si es `false`, ninguna. La dosis, la frecuencia y las observaciones son por paciente; el nombre vive en `medications`.

#### `enrollments`: Inscripciones

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | `bigint` | No | PK. |
| `patient_id` | `bigint` | No | FK → `patients`. |
| `branch_id` | `bigint` | No | FK → `branches`. Sucursal de la inscripción. |
| `service_id` | `bigint` | No | FK → `services`. |
| `service_price_id` | `bigint` | No | FK → `service_prices`. |
| `price_amount_bob` | `numeric(12,2)` | No | Precio congelado. |
| `price_description` | `varchar(150)` | No | Descripción congelada. |
| `billing_type` | `varchar(20)` | No | CHECK: `per_session`, `monthly`. |
| `start_date` | `date` | No | |
| `end_date` | `date` | Sí | |
| `next_payment_date` | `date` | Sí | Caché derivada; la recalcula `NextPaymentCalculator`. |
| `interview_required` | `boolean` | No | Default `false`. |
| `interview_status` | `varchar(20)` | No | CHECK: `not_required`, `pending`, `done`. |
| `interview_recommendation` | `varchar(30)` | Sí | CHECK: `therapeutic`, `group`, `external`. |
| `interview_observations` | `text` | Sí | Recomendación y observaciones de la entrevista. |
| `status` | `varchar(20)` | No | CHECK: `active`, `finished`, `cancelled`. Default `active`. |
| `cancelled_at` | `timestamp` | Sí | |
| `cancelled_by` | `bigint` | Sí | FK → `users`. |
| `cancel_reason` | `varchar(255)` | Sí | |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

Índices: (`patient_id`, `status`), (`branch_id`, `status`), (`service_id`), (`next_payment_date`).

#### `enrollment_dates`: Fechas de sesión

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | `bigint` | No | PK. |
| `enrollment_id` | `bigint` | No | FK → `enrollments`. |
| `session_date` | `date` | No | Fecha seleccionada en el calendario. |
| `start_time` | `time` | No | Hora de inicio. |
| `duration_minutes` | `smallint` | No | Default `50`. |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

Único: (`enrollment_id`, `session_date`, `start_time`). Guarda las fechas reales seleccionadas, sean consecutivas, intercaladas o por rango. Los turnos se generan desde estas filas. Al cambiar el horario se mueven solo las fechas futuras.

### M6 · Agenda y turnos

#### `turns`: Turnos

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | `bigint` | No | PK. |
| `branch_id` | `bigint` | No | FK → `branches`. |
| `patient_id` | `bigint` | No | FK → `patients`. |
| `enrollment_id` | `bigint` | No | FK → `enrollments`. |
| `service_id` | `bigint` | No | FK → `services`. |
| `professional_id` | `bigint` | Sí | FK → `professionals`. Se asigna después; NULL = “sin asignar”. |
| `starts_at` | `timestamp` | No | Fecha y hora de inicio. |
| `duration_minutes` | `smallint` | No | Default `50`. |
| `status` | `varchar(20)` | No | CHECK: `scheduled`, `attended`, `absent`, `cancelled`. |
| `attended_at` | `timestamp` | Sí | |
| `cancelled_at` | `timestamp` | Sí | |
| `cancelled_by` | `bigint` | Sí | FK → `users`. |
| `cancel_reason` | `varchar(255)` | Sí | |
| `created_by` | `bigint` | Sí | FK → `users`. |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

Índices: (`branch_id`, `starts_at`), (`professional_id`, `starts_at`), (`patient_id`, `starts_at`), (`enrollment_id`, `starts_at`), (`status`). No hay único por profesional ni por paciente a la misma hora: el sistema no bloquea choques.

#### `session_notes`: Notas de sesión

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | `bigint` | No | PK. |
| `turn_id` | `bigint` | No | Único, FK → `turns`. |
| `professional_id` | `bigint` | Sí | FK → `professionals`. Autor. |
| `note` | `text` | No | Observación simple; no es diagnóstico. |
| `created_by` | `bigint` | No | FK → `users`. |
| `updated_by` | `bigint` | Sí | FK → `users`. |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

#### `turn_changes`: Historial de cambios del turno

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | `bigint` | No | PK. |
| `turn_id` | `bigint` | No | FK → `turns`. |
| `change_type` | `varchar(30)` | No | CHECK: `reprogram`, `professional_change`, `schedule_change`. |
| `change_scope` | `varchar(20)` | No | CHECK: `single`, `future`. Indica si el arrastre afectó solo un turno o todas las fechas futuras. |
| `old_starts_at` | `timestamp` | Sí | |
| `new_starts_at` | `timestamp` | Sí | |
| `old_professional_id` | `bigint` | Sí | FK → `professionals`. |
| `new_professional_id` | `bigint` | Sí | FK → `professionals`. |
| `old_status` | `varchar(20)` | Sí | |
| `new_status` | `varchar(20)` | Sí | |
| `reason` | `varchar(255)` | Sí | |
| `changed_by` | `bigint` | No | FK → `users`. |
| `created_at` | `timestamp` | No | |

Índice: (`turn_id`, `created_at`). Es historial operativo, no bitácora general.

### M7 · Pagos

#### `payments`: Pagos

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | `bigint` | No | PK. |
| `branch_id` | `bigint` | No | FK → `branches`. |
| `patient_id` | `bigint` | No | FK → `patients`. |
| `enrollment_id` | `bigint` | Sí | FK → `enrollments`. Una de las tres fuentes. |
| `activity_registration_id` | `bigint` | Sí | FK → `activity_registrations`. Una de las tres fuentes. |
| `sale_id` | `bigint` | Sí | FK → `sales`. Una de las tres fuentes. |
| `payer_guardian_id` | `bigint` | Sí | FK → `guardians`. Quién pagó; debe estar vinculado al paciente. |
| `payer_type` | `varchar(20)` | No | CHECK: `father`, `mother`, `guardian`, `other`. |
| `amount_bob` | `numeric(12,2)` | No | Monto. |
| `paid_at` | `timestamp` | No | Fecha y hora del pago. |
| `method` | `varchar(10)` | No | CHECK: `cash`, `qr`. |
| `concept` | `varchar(200)` | No | Concepto visible. |
| `period_start` | `date` | Sí | Inicio del período cubierto. |
| `period_end` | `date` | Sí | Fin del período cubierto. |
| `status` | `varchar(20)` | No | CHECK: `registered`, `voided`. Default `registered`. |
| `voided_at` | `timestamp` | Sí | |
| `voided_by` | `bigint` | Sí | FK → `users`. |
| `void_reason` | `varchar(255)` | Sí | |
| `receipt_number` | `varchar(30)` | Sí | Único por sucursal. |
| `receipt_sequence` | `bigint` | Sí | Número interno de la secuencia. |
| `created_by` | `bigint` | No | FK → `users`. |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

Índices: (`branch_id`, `paid_at`), (`patient_id`, `paid_at`), (`enrollment_id`), (`status`). Único: (`branch_id`, `receipt_number`).

CHECK `payments_one_source`: exactamente uno de `enrollment_id`, `activity_registration_id` o `sale_id` no es NULL. CHECK `payments_void_fields`: si `status = 'voided'`, entonces `voided_at`, `voided_by` y `void_reason` no son NULL.

El comprobante se calcula desde `document_sequences` dentro de la transacción. El pago guarda `receipt_sequence` y `receipt_number`; no se reutiliza un número anulado.

### M8 · Actividades extra

#### `activities`: Actividades

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | `bigint` | No | PK. |
| `branch_id` | `bigint` | No | FK → `branches`. |
| `name` | `varchar(150)` | No | |
| `description` | `text` | Sí | |
| `activity_date` | `date` | No | |
| `start_time` | `time` | No | |
| `end_time` | `time` | Sí | |
| `price_bob` | `numeric(12,2)` | No | |
| `capacity` | `integer` | Sí | NULL = sin cupo. |
| `responsible_name` | `varchar(150)` | Sí | |
| `is_active` | `boolean` | No | Default `true`. |
| `status` | `varchar(20)` | No | CHECK: `scheduled`, `done`, `cancelled`. |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

#### `activity_registrations`: Inscripciones a actividades

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | `bigint` | No | PK. |
| `activity_id` | `bigint` | No | FK → `activities`. |
| `patient_id` | `bigint` | No | FK → `patients`. |
| `price_bob` | `numeric(12,2)` | No | Precio congelado. |
| `status` | `varchar(20)` | No | CHECK: `registered`, `cancelled`. |
| `registered_at` | `timestamp` | No | |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

Único: (`activity_id`, `patient_id`). El cupo se valida en la transacción: contar inscripciones `registered` y comparar con `activities.capacity` si no es NULL.

### M9 · Inventario

#### `inventory_categories`: Categorías de inventario

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | `bigint` | No | PK. |
| `name` | `varchar(100)` | No | Único. |
| `type` | `varchar(20)` | No | CHECK: `sale` (material de venta), `fixed_asset` (activo fijo). |
| `is_active` | `boolean` | No | Default `true`. |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

#### `products`: Productos y activos

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | `bigint` | No | PK. |
| `category_id` | `bigint` | No | FK → `inventory_categories`. |
| `code` | `varchar(30)` | No | Único. |
| `name` | `varchar(150)` | No | |
| `price_bob` | `numeric(12,2)` | No | Precio de venta o valor del activo. |
| `is_active` | `boolean` | No | Default `true`. |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

#### `stocks`: Existencias por sucursal

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | `bigint` | No | PK. |
| `product_id` | `bigint` | No | FK → `products`. |
| `branch_id` | `bigint` | No | FK → `branches`. |
| `quantity` | `integer` | No | Default `0`. CHECK `quantity >= 0`. |
| `min_stock` | `integer` | Sí | Alerta de stock bajo. |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

Único: (`product_id`, `branch_id`).

#### `stock_movements`: Kardex

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | `bigint` | No | PK. |
| `branch_id` | `bigint` | No | FK → `branches`. |
| `product_id` | `bigint` | No | FK → `products`. |
| `movement_type` | `varchar(30)` | No | CHECK: `initial`, `sale`, `sale_void`, `adjustment_positive`, `adjustment_negative`. |
| `quantity_delta` | `integer` | No | Positivo o negativo. |
| `reason` | `varchar(255)` | Sí | Obligatorio en ajustes. |
| `observation` | `text` | Sí | |
| `reference_type` | `varchar(30)` | Sí | `sale` en ventas. |
| `reference_id` | `bigint` | Sí | ID de la venta. |
| `created_by` | `bigint` | No | FK → `users`. |
| `created_at` | `timestamp` | No | |

Índice: (`branch_id`, `product_id`, `created_at`). El movimiento se inserta en la misma transacción que actualiza `stocks.quantity`; el stock no puede quedar negativo.

#### `sales`: Ventas de materiales

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | `bigint` | No | PK. |
| `branch_id` | `bigint` | No | FK → `branches`. |
| `patient_id` | `bigint` | Sí | FK → `patients`; venta a un tutor. |
| `sold_at` | `timestamp` | No | |
| `total_bob` | `numeric(12,2)` | No | |
| `status` | `varchar(20)` | No | CHECK: `completed`, `voided`. |
| `voided_at` | `timestamp` | Sí | |
| `voided_by` | `bigint` | Sí | FK → `users`. |
| `void_reason` | `varchar(255)` | Sí | |
| `created_by` | `bigint` | No | FK → `users`. |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

Índices: (`branch_id`, `sold_at`), (`patient_id`).

#### `sale_items`: Detalle de venta

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | `bigint` | No | PK. |
| `sale_id` | `bigint` | No | FK → `sales`. |
| `product_id` | `bigint` | No | FK → `products`. |
| `quantity` | `integer` | No | CHECK `quantity > 0`. |
| `unit_price_bob` | `numeric(12,2)` | No | Precio congelado. |
| `subtotal_bob` | `numeric(12,2)` | No | |
| `created_at` | `timestamp` | No | |
| `updated_at` | `timestamp` | No | |

El total de la venta debe coincidir con la suma de `subtotal_bob`; se valida en la transacción. La venta solo admite productos de categoría `sale`.
## Reglas de integridad

- **Un pago, un origen.** `payments_one_source`: exactamente uno de `enrollment_id`, `activity_registration_id` o `sale_id` no es NULL.
- **Anulaciones completas.** Si `payments.status = 'voided'`, entonces `voided_at`, `voided_by` y `void_reason` no son NULL. Lo mismo aplica a `sales.status = 'voided'` y a los campos de cancelación de `enrollments` y `turns`.
- **Roles del usuario.** Cada usuario tiene al menos un rol en `role_user`; los permisos efectivos son la unión de `permission_role` de sus roles. El último usuario con rol Administrador no puede quedar sin ese rol ni ser desactivado.
- **Nada se borra.** Los documentos se anulan o cancelan; los maestros se desactivan con `is_active` o `status`. No hay borrado físico de pacientes, pagos, ventas, turnos ni inscripciones.
- **Stock no negativo.** `stocks.quantity >= 0`. La venta y el ajuste negativo se validan dentro de la transacción que inserta el `stock_movements` y actualiza `stocks`.
- **Kardex coherente.** Cada cambio de `stocks.quantity` tiene su fila en `stock_movements` con el mismo `quantity_delta`, en la misma transacción. La suma histórica de movimientos por producto y sucursal debe coincidir con `stocks.quantity`.
- **Venta coherente.** `sales.total_bob` es igual a la suma de `sale_items.subtotal_bob`. Solo se venden productos de categoría `sale`; los `fixed_asset` no se venden.
- **Montos y cantidades.** `payments.amount_bob > 0`, `service_prices.amount_bob >= 0`, `enrollments.price_amount_bob >= 0`, `products.price_bob >= 0`, `activities.price_bob >= 0`, `activities.capacity >= 0` (si no es NULL) y `sale_items.quantity > 0`.
- **Cupo de actividad.** Si `activities.capacity` no es NULL, la cantidad de `activity_registrations.status = 'registered'` no puede superarlo. Se valida en la transacción.
- **Correlativo de comprobante.** `document_sequences` se bloquea con `SELECT ... FOR UPDATE`; `payments.receipt_number` es único por sucursal. Un número anulado no se reutiliza.
- **Área → servicio.** Cada `services` pertenece a un `service_areas`; el área define la modalidad (`therapeutic` o `group`) y **el precio vive en `service_prices` del servicio final**, no en el área. Un servicio no puede quedar sin área y un área inactiva no ofrece sus servicios.
- **Alergias y medicamentos.** `has_allergies` y `has_medication` distinguen “No tiene” de “sin dato”. Si `has_allergies = true`, debe existir al menos una fila en `patient_allergies`; si es `false`, ninguna. Si `has_medication = true`, al menos una fila en `patient_medications`; si es `false`, ninguna. Los nombres viven en los catálogos `allergies`/`medications`; la dosis, la frecuencia y las observaciones en `patient_medications`.
- **Catálogos clínicos.** `allergies` y `medications` tienen nombre único; el Administrador y Recepción pueden crear, editar y desactivar. Un elemento inactivo no se ofrece en nuevas selecciones; las relaciones existentes se conservan.
- **Tutores compartidos.** `guardians` se crea una vez y `patient_guardian` lo vincula a uno o varios pacientes. Un tutor puede ser padre, madre o tutor de varios hermanos sin duplicar sus datos. El teléfono se guarda en E.164 y usa `settings.default_phone_country_code` (`+591` por defecto).
- **Fechas de sesión.** `enrollment_dates` guarda las fechas reales seleccionadas; los `turns` se generan desde esas filas. Al cambiar el horario se modifican solo las fechas futuras y los turnos pasados quedan.
- **Arrastre con alcance.** `turn_changes.change_scope` registra `single` o `future`. Si es `future`, se mueven las fechas futuras de la inscripción; si es `single`, solo el turno arrastrado.
- **Pago con tutor vinculado.** `payments.payer_guardian_id` debe existir en `patient_guardian` para el `patient_id` del pago. El tutor que paga debe estar vinculado al paciente.
- **Ficha como evidencia.** La foto de la ficha es opcional y se guarda en `media` con `collection = patient_card`; no reemplaza al formulario firmado.
- **Precio congelado.** `enrollments.price_amount_bob`, `enrollments.price_description`, `sale_items.unit_price_bob` y `activity_registrations.price_bob` copian el precio del momento. Cambiar el catálogo no altera documentos pasados.
- **Próximo pago derivado.** `enrollments.next_payment_date` no se edita a mano: lo recalcula la aplicación al registrar un pago, al cambiar el horario o al mover turnos. Es una caché; la fuente son `payments`, `enrollment_dates` y `turns`.
- **Sin control de choques.** No hay índice único por `professional_id` + `starts_at`, ni por `patient_id` + `starts_at`. El sistema permite turnos superpuestos; la coordinación es interna.
- **Sin sala.** `turns` no tiene `room_id`; la agenda se organiza por sucursal, fecha, hora y profesional.
- **Sucursal activa.** Toda operación lleva `branch_id`. Una sucursal con `is_active = false` no recibe nuevas inscripciones, turnos, pagos, actividades ni movimientos de stock. Los datos históricos se conservan.
- **Paciente global.** `patients` no tiene `branch_id`; la inscripción, el turno y el pago sí. Un paciente puede tener inscripciones en más de una sucursal.
- **Permisos en el servidor.** El backend valida `permissions.slug` y la sucursal del usuario en `branch_user`; no alcanza con ocultar botones.
- **Archivos.** `media` es polimórfico; el formulario firmado se guarda en `collection = 'enrollment_form'` sobre `Patient`; la foto opcional de la ficha en `collection = 'patient_card'`; el logo en `collection = 'logo'` sobre `CompanyProfile`. El disco es privado y se sirve con URL firmada.

## Flujos que escriben en varias tablas

### Registrar paciente, padres y formulario

1. Insertar `patients` con domicilio y sus indicadores `has_allergies`/`has_medication`; insertar o reutilizar `guardians` y vincularlos en `patient_guardian` con relación y `is_primary`.
2. Insertar las alergias seleccionadas en `patient_allergies` y los medicamentos en `patient_medications` con dosis, frecuencia y observaciones.
3. Guardar el formulario firmado en `media` (`collection = enrollment_form`) y, si existe, la foto de la ficha en `media` (`collection = patient_card`).
4. La ficha queda global; no se asigna sucursal al paciente.

### Agregar alergia o medicamento al catálogo

1. Administrador o Recepción buscan el nombre en `allergies` o `medications`.
2. Si no existe, lo crean con `name` único y `is_active = true`.
3. Si existe inactivo, pueden reactivarlo.
4. La selección del paciente se guarda en `patient_allergies` o `patient_medications`.

### Asignar roles y sucursales a un usuario

1. Crear o editar `users`.
2. Insertar una fila por rol en `role_user`; un usuario debe tener al menos uno.
3. Insertar una fila por sucursal en `branch_user`.
4. Si el usuario atiende pacientes, vincular `professionals.user_id` y sus `professional_branch`.
5. Validar que el último Administrador conserve el rol y que nadie se asigne roles por sí mismo.

### Inscribir a un servicio

1. Validar paciente `active`, sucursal activa `is_active`, área `is_active`, servicio `is_active` del área y tarifa `is_active` del servicio final.
2. Insertar `enrollments` con precio, descripción, tipo de cobro y sucursal activa congelados.
3. Insertar las fechas seleccionadas en `enrollment_dates` con `session_date`, `start_time` y `duration_minutes`.
4. Generar los `turns` desde esas fechas; `professional_id` queda NULL.
5. Calcular `enrollments.next_payment_date` (mensual o individual) y guardarlo como caché.
6. Al guardar, ofrecer enviar el resumen de turnos por WhatsApp al tutor.

### Asignar profesional a un turno

1. Validar que el profesional esté activo y pertenezca a la sucursal del turno (`professional_branch`).
2. Actualizar `turns.professional_id`.
3. Insertar `turn_changes` con `change_type = professional_change`, profesional anterior/nuevo y usuario.

### Editar horario y mover turnos futuros

1. Actualizar `enrollment_dates`: agregar, quitar o mover solo las fechas futuras.
2. Mover los `turns` futuros correspondientes; los pasados quedan como están.
3. Insertar `turn_changes` por cada turno movido (`change_type = schedule_change`, `change_scope = future`).
4. Recalcular `enrollments.next_payment_date` si cambia la última sesión del bloque individual.

### Registrar asistencia y nota

1. Actualizar `turns.status` (`attended`, `absent` o `cancelled`) y `attended_at`/`cancelled_at`.
2. Si hay nota, insertar o actualizar `session_notes` (una por turno).
3. No se modifica el pago; la asistencia es independiente del cobro.

### Registrar un pago

1. Validar la sucursal, el paciente y exactamente un origen (`enrollment_id`, `activity_registration_id` o `sale_id`).
2. Reservar el número en `document_sequences` y calcular `receipt_number`.
3. Insertar `payments` con `payer_guardian_id`, `payer_type`, `period_start`/`period_end`, método y estado `registered`.
4. Recalcular `enrollments.next_payment_date` si el pago cubre una inscripción.
5. Si el pago es de una venta, la venta ya descontó stock y quedó `completed`.

### Anular un pago

1. Actualizar `payments.status = 'voided'` con `voided_at`, `voided_by` y `void_reason`.
2. Si el pago está vinculado a una venta, anular la venta y reponer el stock con `stock_movements` (`sale_void`).
3. Si está vinculado a una actividad, cancelar la inscripción a la actividad.
4. Recalcular el saldo y `enrollments.next_payment_date`.

### Vender materiales

1. Validar que los productos sean de categoría `sale` y que haya stock en la sucursal.
2. Insertar `sales` y `sale_items` con precios congelados.
3. Insertar `stock_movements` (`sale`) y actualizar `stocks.quantity` en la misma transacción.
4. Insertar `payments` vinculado a `sale_id` y generar el comprobante.

### Ajustar inventario

1. Validar producto, sucursal y cantidad.
2. Insertar `stock_movements` (`adjustment_positive` o `adjustment_negative`) con motivo y observación.
3. Actualizar `stocks.quantity`; si el resultado es negativo, rechazar toda la transacción.

### Inscribir y cobrar una actividad

1. Validar actividad activa, sucursal, cupo y paciente.
2. Insertar `activity_registrations` con precio congelado.
3. Insertar `payments` vinculado a `activity_registration_id` y generar el comprobante.

### Calcular el próximo pago

`NextPaymentCalculator` lee `settings`, `enrollments`, `payments`, `enrollment_dates` y `turns`:

- **Mensual:** si hay un pago con `period_end`, el próximo pago es `period_end + 1 día`; si no, `start_date + monthly_period_days` (30 por defecto).
- **Individual:** busca la última sesión futura del bloque (`turns.starts_at` máximo no cancelado) y resta `individual_payment_lead_days` (3 por defecto).
- **Excepción:** si no hay turnos futuros, usa `end_date` o deja `next_payment_date` en NULL.

La fecha se guarda en `enrollments.next_payment_date` para que la alerta y el reporte no recalculen en cada consulta.

## Reportes y panel

Los reportes son consultas de solo lectura; no tienen tablas propias.

| Reporte | Fuente | Filtros |
|---|---|---|
| Ingresos diarios | `payments`, `patients`, `guardians`, `enrollments`, `activities`, `sales` | Sucursal, fecha, medio |
| Ingresos semanales | Igual, agrupado por día y semana | Sucursal, semana, medio |
| Niños por programa grupal | `service_areas` (`kind = group`), `services`, `enrollments`, `patients` | Sucursal, área, período, estado |
| Asistencia del mes | `turns` | Sucursal, mes, servicio, profesional, paciente |
| Inscritos del mes | `enrollments` | Sucursal, mes, servicio |
| Pacientes por alergia/medicamento (futuro) | `allergies`, `patient_allergies`, `medications`, `patient_medications`, `patients` | Sucursal, alergia/medicamento, estado |
| Ventas de materiales | `sales`, `sale_items`, `products` | Sucursal, fecha, categoría, producto |
| Actividades | `activities`, `activity_registrations`, `payments` | Sucursal, fecha, estado |
| Alerta de próximo pago | `enrollments.next_payment_date`, `guardians`, `patient_guardian`, `payments` | Sucursal, ventana configurable |
| Comprobante de pago | `payments`, `company_profile`, `branches` | Pago |

**Detalle del reporte diario:** niño, padre, madre, quién pagó (`payer_type` + `payer_guardian_id`), concepto, monto, medio, hora y usuario. **Recepción** puede imprimir el reporte diario de sus sucursales; el **Administrador** ve el consolidado y exporta PDF/Excel. No hay cierre de caja diario.

## Reconciliación

- **Stock.** `stocks.quantity` debe coincidir con la suma de `stock_movements.quantity_delta` por producto y sucursal. Un comando de mantenimiento `inventory:reconcile` puede verificar y reportar diferencias; no forma parte de las historias.
- **Próximo pago.** `enrollments.next_payment_date` se recalcula desde `payments`, `enrollment_dates` y `turns`. Si hay diferencias, un comando `billing:recalculate-next-payments` las corrige.
- **Ventas.** `sales.total_bob` debe coincidir con la suma de `sale_items.subtotal_bob`; `payments` vinculados a una venta deben sumar el total o quedar marcados como pendientes.
- **Comprobantes.** `payments.receipt_number` no se repite por sucursal; los pagos anulados conservan su número y no se reutilizan.

## Supuestos y preguntas abiertas

- **Sucursales:** una activa al inicio, pero el esquema está preparado para varias. Los pacientes y los servicios son globales; las tarifas pueden ser globales o por sucursal; el stock es por sucursal. Confirmar si los pacientes deben seguir siendo globales.
- **Próximo pago:** período mensual de 30 días configurable; ventana de alerta de 7 días configurable; anticipación del pago individual de 3 días configurable. Confirmar los valores por defecto.
- **Pagos parciales:** el esquema permite pagos a cuenta; confirmar si se usan o solo pago total.
- **Padres:** el esquema permite uno o ambos; la aplicación exige al menos un tutor con teléfono. Confirmar si se exigen padre y madre.
- **Actividades:** no se modela asistencia; confirmar si se necesita.
- **Activos fijos:** se controlan por cantidad y valor; no se modela depreciación contable.
- **Transferencias entre sucursales:** quedan para una etapa futura, cuando existan varias sucursales; no están en estas 5 revisiones.
- **IA para documentos:** queda como evolución futura; no se incluye en este esquema.
- **Facturación:** no se emite factura; el comprobante es interno y lleva “No es factura”.
- **Choques de agenda:** no se validan ni bloquean; la coordinación es interna.
- **Bitácora:** no se implementa; `turn_changes` y `stock_movements` son historiales operativos, no auditoría general.

## Trazabilidad

> Creadas en Jira el 11/12/2026: **KAN-4 a KAN-42**.

| HU | Título | Tablas | Jira |
|---|---|---|---|
| HU-001 | Inicio de sesión y roles | `users`, `roles`, `role_user`, `branch_user`, `branches` | [KAN-4](https://grillodev.atlassian.net/browse/KAN-4) |
| HU-002 | Registro de paciente, padres y formulario firmado | `patients`, `guardians`, `patient_guardian`, `allergies`, `patient_allergies`, `medications`, `patient_medications`, `media` | [KAN-5](https://grillodev.atlassian.net/browse/KAN-5) |
| HU-003 | Inscripción con servicio, tarifa y horario | `enrollments`, `enrollment_dates`, `service_areas`, `services`, `service_prices`, `patients`, `branches` | [KAN-6](https://grillodev.atlassian.net/browse/KAN-6) |
| HU-004 | Ficha resumen del paciente | `patients`, `guardians`, `patient_guardian`, `allergies`, `patient_allergies`, `medications`, `patient_medications`, `enrollments`, `turns`, `media` | [KAN-7](https://grillodev.atlassian.net/browse/KAN-7) |
| HU-005 | Turnos y agenda | `turns`, `enrollment_dates`, `turn_changes`, `enrollments`, `patients`, `services`, `professionals` | [KAN-8](https://grillodev.atlassian.net/browse/KAN-8) |
| HU-006 | Asignación de profesional a turnos | `turns`, `professionals`, `professional_branch`, `turn_changes` | [KAN-9](https://grillodev.atlassian.net/browse/KAN-9) |
| HU-007 | Datos de la empresa, sucursales y parámetros | `company_profile`, `branches`, `settings`, `media` | [KAN-10](https://grillodev.atlassian.net/browse/KAN-10) |
| HU-008 | Usuarios | `users`, `roles`, `role_user`, `branch_user`, `branches` | [KAN-11](https://grillodev.atlassian.net/browse/KAN-11) |
| HU-009 | Roles y permisos por sucursal | `roles`, `role_user`, `permissions`, `permission_role`, `branch_user`, `users` | [KAN-12](https://grillodev.atlassian.net/browse/KAN-12) |
| HU-010 | Contraseña temporal y primer ingreso | `users` | [KAN-13](https://grillodev.atlassian.net/browse/KAN-13) |
| HU-011 | Servicios | `service_areas`, `services` | [KAN-14](https://grillodev.atlassian.net/browse/KAN-14) |
| HU-012 | Precios y paquetes por servicio | `service_areas`, `service_prices`, `services`, `branches` | [KAN-15](https://grillodev.atlassian.net/browse/KAN-15) |
| HU-013 | Profesionales | `professionals`, `professional_service`, `professional_branch`, `users`, `roles`, `role_user` | [KAN-16](https://grillodev.atlassian.net/browse/KAN-16) |
| HU-014 | Agenda del profesional | `turns`, `professionals`, `patients`, `branches`, `role_user` | [KAN-17](https://grillodev.atlassian.net/browse/KAN-17) |
| HU-015 | Entrevista inicial y recomendación | `enrollments`, `turns`, `services`, `service_prices`, `patients` | [KAN-18](https://grillodev.atlassian.net/browse/KAN-18) |
| HU-016 | Búsqueda y estado del paciente | `patients`, `guardians`, `patient_guardian`, `enrollments` | [KAN-19](https://grillodev.atlassian.net/browse/KAN-19) |
| HU-017 | Registro de asistencia | `turns`, `professionals`, `users` | [KAN-20](https://grillodev.atlassian.net/browse/KAN-20) |
| HU-018 | Notas de sesión | `session_notes`, `turns`, `professionals` | [KAN-21](https://grillodev.atlassian.net/browse/KAN-21) |
| HU-019 | Envío de horario por WhatsApp | `enrollments`, `enrollment_dates`, `guardians`, `patient_guardian`, `patients` | [KAN-22](https://grillodev.atlassian.net/browse/KAN-22) |
| HU-020 | Edición de horario y reprogramación de turnos | `enrollment_dates`, `turns`, `turn_changes` | [KAN-23](https://grillodev.atlassian.net/browse/KAN-23) |
| HU-021 | Registro de pagos | `payments`, `guardians`, `patient_guardian`, `enrollments`, `activity_registrations`, `sales`, `document_sequences`, `settings` | [KAN-24](https://grillodev.atlassian.net/browse/KAN-24) |
| HU-022 | Comprobante de pago | `payments`, `company_profile`, `branches`, `document_sequences` | [KAN-25](https://grillodev.atlassian.net/browse/KAN-25) |
| HU-023 | Anulación de pago y saldo | `payments`, `enrollments`, `sales`, `activity_registrations` | [KAN-26](https://grillodev.atlassian.net/browse/KAN-26) |
| HU-024 | Actividades extra | `activities`, `branches` | [KAN-27](https://grillodev.atlassian.net/browse/KAN-27) |
| HU-025 | Inscripción y cobro de actividad | `activities`, `activity_registrations`, `payments`, `patients` | [KAN-28](https://grillodev.atlassian.net/browse/KAN-28) |
| HU-026 | Alerta de próximo pago con WhatsApp | `enrollments`, `payments`, `guardians`, `patient_guardian`, `settings`, `turns`, `enrollment_dates` | [KAN-29](https://grillodev.atlassian.net/browse/KAN-29) |
| HU-027 | Categorías de inventario | `inventory_categories` | [KAN-30](https://grillodev.atlassian.net/browse/KAN-30) |
| HU-028 | Productos y stock | `products`, `stocks`, `inventory_categories`, `branches` | [KAN-31](https://grillodev.atlassian.net/browse/KAN-31) |
| HU-029 | Venta de materiales | `sales`, `sale_items`, `products`, `stocks`, `stock_movements`, `payments`, `patients` | [KAN-32](https://grillodev.atlassian.net/browse/KAN-32) |
| HU-030 | Ajuste de inventario | `stock_movements`, `stocks`, `products`, `branches`, `users` | [KAN-33](https://grillodev.atlassian.net/browse/KAN-33) |
| HU-031 | Niños por programa grupal | `service_areas`, `services`, `enrollments`, `patients`, `branches` | [KAN-34](https://grillodev.atlassian.net/browse/KAN-34) |
| HU-032 | Asistencia del mes | `turns`, `professionals`, `enrollments`, `branches` | [KAN-35](https://grillodev.atlassian.net/browse/KAN-35) |
| HU-033 | Inscritos del mes | `enrollments`, `patients`, `services`, `branches` | [KAN-36](https://grillodev.atlassian.net/browse/KAN-36) |
| HU-034 | Ingresos diarios y semanales | `payments`, `guardians`, `patient_guardian`, `patients`, `enrollments`, `activities`, `sales` | [KAN-37](https://grillodev.atlassian.net/browse/KAN-37) |
| HU-035 | Reporte de ventas | `sales`, `sale_items`, `products`, `inventory_categories`, `branches` | [KAN-38](https://grillodev.atlassian.net/browse/KAN-38) |
| HU-036 | Reporte de actividades | `activities`, `activity_registrations`, `payments`, `patients`, `branches` | [KAN-39](https://grillodev.atlassian.net/browse/KAN-39) |
| HU-037 | Exportación de reportes | Sin tablas propias: consultas de reportes | [KAN-40](https://grillodev.atlassian.net/browse/KAN-40) |
| HU-038 | Ficha del paciente imprimible | `patients`, `guardians`, `patient_guardian`, `allergies`, `patient_allergies`, `medications`, `patient_medications`, `enrollments`, `media`, `company_profile` | [KAN-41](https://grillodev.atlassian.net/browse/KAN-41) |
| HU-039 | Historial de pagos del paciente | `payments`, `guardians`, `enrollments`, `document_sequences` | [KAN-42](https://grillodev.atlassian.net/browse/KAN-42) |

**Fin del documento.**
