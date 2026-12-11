# TalitaCumi · Historias de usuario

**Proyecto:** TalitaCumi — Sistema de Gestión  
**Cliente:** Centro Integral de Desarrollo Infantil TalitaCumi (Yacuiba, Bolivia)  
**Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4  
**Moneda:** BOB · **Zona horaria:** America/La_Paz  
**Historias:** 39 · **Módulos:** 10 · **Revisiones:** 5  
**Jira:** KAN-4 a KAN-42 · **Prefijo:** `HU-` (numeración continua)  
**Etiquetas Jira:** `modulo-<slug>` y `revision-<n>`

> Documento funcional para desarrollo y carga en Jira. Las historias están ordenadas por revisión y módulo, con dependencias sin ciclos. Las claves de Jira se agregan al final, después de crearlas.
>
> Base de datos: [database.md](database.md) · Visor: [database.html](database.html)

---

## 1. Resumen del sistema

TalitaCumi es un centro integral de desarrollo infantil en Yacuiba, Bolivia, con dos áreas: **Salas Grupales** e **Intervención Terapéutica**. Hoy agenda turnos en pizarra, registra pacientes y asistencias en cuadernos, cobra con libro de recibos y coordina por WhatsApp. El sistema reemplaza esos soportes con una aplicación web que centraliza pacientes y padres, profesionales, servicios y tarifas, inscripciones, agenda, asistencia, pagos, comprobantes, inventario y reportes.

El sistema opera con una sucursal al inicio, pero queda preparado para gestionar más sucursales: los pacientes y los catálogos de servicios son globales; las inscripciones, turnos, pagos, actividades y el stock pertenecen a una sucursal; los usuarios se asignan a una o más sucursales y el Administrador ve la vista consolidada.

El problema principal es la dispersión: no hay trazabilidad, no hay registro de turnos, se pierden horarios y saldos, y los datos de menores quedan expuestos. El sistema no controla choques de agenda: esa coordinación se maneja internamente. Tampoco emite facturas: solo registra pagos y comprobantes internos. 

### Actores

| Actor | Qué hace |
|---|---|
| **Administrador** | Configura empresa, sucursales, usuarios, roles, servicios, tarifas y profesionales. Opera pacientes, agenda, pagos, inventario y reportes de todas las sucursales. Ve la vista consolidada. |
| **Recepcionista** | Registra niños y padres, inscripciones, turnos, asistencia, pagos, comprobantes, actividades y ventas en sus sucursales asignadas. No configura usuarios ni roles. |
| **Profesional** | Usuario del sistema. Ve su agenda y sus pacientes asignados en la sucursal activa, registra asistencia y escribe notas de sesión. No ve pagos ni configuración. |
| **Tutor / padre / madre** | No accede al sistema. Recibe comprobantes y mensajes manuales por WhatsApp. |
| **Sistema** | Valida permisos, genera turnos, calcula saldos y emite comprobantes. |

Un mismo usuario puede tener **más de un rol**. El menú muestra la unión de módulos permitidos y no hay selector de rol; “Mi agenda” aparece si el usuario tiene perfil profesional.

### Supuestos aceptados

- **S1.** Al inicio hay una sucursal operativa, pero el sistema queda preparado para gestionar varias sucursales: los pacientes y los catálogos de servicios son globales; inscripciones, turnos, pagos, actividades y stock pertenecen a una sucursal; los usuarios se asignan a una o más sucursales; el Administrador ve la vista consolidada.
- **S2.** Tres roles fijos: Administrador, Recepcionista y Profesional. Un usuario puede tener uno o más roles; un administrador o una recepcionista también puede ser profesional.
- **S3.** Sin bitácora ni auditoría. Las acciones no se registran en una bitácora aparte.
- **S4.** Contraseña mínima de **4 caracteres**, sin complejidad obligatoria. El Administrador genera una contraseña temporal y el usuario la cambia en su primer ingreso.
- **S5.** El sistema **no bloquea ni valida choques** de agenda. Puede haber turnos a la misma hora; la coordinación es interna.
- **S6.** Diagnóstico clínico, evaluaciones e historia clínica **fuera de alcance**. La **entrevista inicial** es el único paso de evaluación que se registra, con recomendación y observaciones.
- **S7.** Cada sesión dura **50 minutos** por defecto, configurable.
- **S8.** El turno no lleva sala ni profesional al crearse. El profesional se asigna **después, por turno o por lote**.
- **S9.** El horario de la inscripción es editable: al cambiarlo se mueven los turnos futuros y se conservan los pasados.
- **S10.** Los servicios tienen **varias tarifas o paquetes con descripción**; Recepción elige una al inscribir. No se emite factura.
- **S11.** Pagos en efectivo o QR, registrados manualmente. Sin pasarela. Sin caja diaria; los ingresos se consultan por día y por semana. Sin plan de cuotas.
- **S12.** Inventario con categorías **venta** y **activo fijo**; ambas con precio.
- **S13.** Actividades extra: talleres o eventos con cobro y cupo opcional.
- **S14.** WhatsApp solo como enlace manual (`wa.me`); no hay envío automático.
- **S15.** La carga automática de documentos con una API de IA queda como evolución futura, fuera de este backlog.
- **S16.** El stack de implementación es el del repo actual: Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4.
- **S17.** Los códigos `HU-xxx` son internos y no se muestran en la interfaz del sistema.
- **S18.** Los comprobantes llevan numeración correlativa por sucursal; los reportes pueden verse por sucursal o consolidados para el Administrador.
- **S19.** El período mensual es de **30 días**, configurable. La ventana de alerta y la anticipación del pago individual también son configurables. El próximo pago se calcula automáticamente con esas reglas.

### Fuera de alcance

- Facturación electrónica y cualquier documento fiscal.
- App móvil y portal de padres.
- Envío automático de WhatsApp.
- Bloqueo o validación de choques de agenda.
- Control de cupos en servicios (solo en actividades, si se configura).
- Diagnóstico clínico, evaluaciones, historia clínica, laboratorio y derivaciones.
- Bitácora y auditoría.
- 2FA, expiración de contraseña y políticas estrictas.
- Plan de cuotas y caja diaria.
- API de IA para completar documentos (futuro).
- Compras a proveedores, kardex avanzado y contabilidad.
- Transferencias de stock entre sucursales: **previstas para una etapa futura**, cuando existan varias sucursales; no forman parte de estas 5 revisiones. Se podrá mover stock de activo fijo y de materiales de venta entre sucursales.

---

## 2. Mapa de módulos

| Código | Módulo | Objetivo (1 línea) | Incluye | Fuera de alcance | Etiqueta Jira | Depende de |
|---|---|---|---|---|---|---|
| **M1** | Sucursales y configuración | Configurar los datos del centro, las sucursales y los parámetros generales. | Datos de la empresa (nombre, NIT, dirección, teléfonos, correo, logo); gestión de sucursales (alta, edición y desactivación); datos de cada sucursal; moneda BOB; zona America/La_Paz; duración de sesión de 50 min; horario de atención. | Usuarios; catálogos de servicios; reportes consolidados. | `modulo-configuracion` | Ninguno |
| **M2** | Usuarios, roles y seguridad y permisos | Administrar usuarios, roles y permisos de acceso. | Login/logout; alta, edición y desactivación de usuarios; roles fijos Administrador, Recepcionista y Profesional, combinables en un mismo usuario; permisos por módulo y sucursal; menú combinado sin selector de rol; perfil profesional; asignación de una o más sucursales; sucursal activa; contraseña temporal; cambio obligatorio en el primer ingreso; mínimo 4 caracteres. | Bitácora; 2FA; expiración de contraseña; políticas estrictas; roles adicionales. | `modulo-seguridad` | M1 |
| **M3** | Servicios | Mantener las áreas de servicio, los servicios y sus tarifas. | Áreas Intervención Terapéutica y Programas Grupales; servicios por área (entrevista, terapias, salas grupales); nombre, duración (50 min por defecto), estado; varias tarifas o paquetes con descripción y precio, globales o por sucursal; el precio vive en el servicio final. | Inventario; actividades extra; vigencia de tarifas. | `modulo-servicios` | M1 |
| **M4** | Profesionales | Gestionar el directorio de profesionales y su acceso como usuarios. | Datos del profesional; usuario vinculado; especialidad; servicios que atiende; sucursales donde trabaja; consulta de sus pacientes asignados. | Pagos; configuración; acceso a todos los pacientes; asignación automática. | `modulo-profesionales` | M2, M3 |
| **M5** | Pacientes (niños), padres | Registrar niños y padres, la entrevista inicial y la inscripción a servicios. | Ficha global del niño (nombres, fecha de nacimiento, carnet, número de emergencia, domicilio, si tiene alergias y medicamentos); catálogos de alergias y medicamentos administrados por Administrador y Recepción; medicamentos con dosis, frecuencia y observaciones; padre y madre (nombres, carnet, ocupación); foto del formulario de inscripción firmado; pregunta de entrevista; recomendación y observaciones; inscripción por sucursal con servicio, tarifa y horario; búsqueda y estado. | Diagnóstico clínico; evaluaciones; historia clínica; laboratorio; derivaciones médicas. | `modulo-pacientes` | M1, M3, M4 |
| **M6** | Agenda y turnos | Programar turnos, ver la agenda, asignar profesionales y registrar asistencia. | Turnos por sucursal, paciente, servicio, fecha y hora (50 min); turno sin sala; profesional asignado después; agenda diaria y semanal por sucursal; agenda del profesional por sucursal activa; edición de horario y reprogramación; asistencia; notas de sesión; envío de horario por WhatsApp. | Bloqueo de solapamientos; cupos; salas físicas; asignación automática; WhatsApp automático. | `modulo-agenda` | M4, M5 |
| **M7** | Pagos | Registrar pagos, emitir comprobantes y controlar saldos. | Pago total o a cuenta por sucursal; efectivo/QR; quién pagó (padre, madre o tutor); comprobante imprimible no fiscal con numeración por sucursal; próximo pago calculado; historial; anulación con motivo; saldo pendiente. | Facturación electrónica; pasarela de pago; conciliación bancaria; caja diaria; plan de cuotas; devoluciones automáticas. | `modulo-pagos` | M3, M5 |
| **M8** | Actividades extra | Gestionar talleres y eventos con inscripción y cobro. | Alta de actividades por sucursal (nombre, descripción, fecha, hora, precio, cupo opcional, responsable); inscripción de pacientes; cobro; lista de participantes. | Actividades no definidas por el cliente; agenda recurrente. | `modulo-actividades` | M5, M7 |
| **M9** | Inventario | Controlar productos, activos fijos, stock por sucursal y ventas. | Categorías venta y activo fijo; productos con precio; stock por sucursal; venta de materiales; descuento de stock de la sucursal activa; ajustes; alerta de stock bajo. | Compras; proveedores; kardex avanzado; facturación; depreciación contable; transferencias entre sucursales (etapa futura). | `modulo-inventario` | M7 |
| **M10** | Reportes y alertas | Generar reportes operativos y alertas de cobro. | Niños por programa grupal; asistencia del mes; inscritos del mes; ingresos diarios y semanales (efectivo/QR, detalle y quién pagó); ventas; actividades; exportaciones PDF/Excel; alertas de próximo pago con cálculo automático y WhatsApp; filtros por sucursal y vista consolidada para el Administrador. | Contabilidad; impuestos; reportes financieros formales; envío automático de mensajes. | `modulo-reportes` | M5, M6, M7, M9 |

---

## 3. Plan de revisiones

| Revisión | Presentación | Fecha límite interna | Módulos | Historias | Qué se puede mostrar funcionando |
|---|---|---|---|---|---|
| **1** | Sábado 12/12/2026 | Viernes 11/12/2026 | M2, M5, M6 (sucursal principal y datos semilla de M3/M4) | **6** | Login; alta de niño y padres con formulario firmado, alergias y medicamentos; inscripción con calendario, turnos y envío por WhatsApp; asignación de profesional; agenda con arrastrar y soltar y ficha resumen. |
| **2** | Sábado 26/12/2026 | Viernes 25/12/2026 | M1, M2, M3, M4, M5, M6 | **10** | Empresa, sucursales y parámetros; usuarios con uno o más roles y sucursales; permisos por unión; contraseña temporal; servicios y tarifas globales o por sucursal; profesionales con usuario y sucursales; agenda del profesional; entrevista y recomendación; búsqueda y estado de pacientes. |
| **3** | Sábado 09/01/2027 | Viernes 08/01/2027 | M6, M7, M8, M10 | **10** | Asistencia y notas por sucursal; envío de horario por WhatsApp; edición de horario y reprogramación; pagos por sucursal, comprobante, anulación y saldo; actividades con cobro; alerta de próximo pago calculado con WhatsApp. |
| **4** | Sábado 23/01/2027 | Viernes 22/01/2027 | M9, M10 | **8** | Inventario por categorías, stock por sucursal, venta y ajuste; niños por programa grupal; asistencia e inscritos del mes; ingresos diarios y semanales por sucursal o consolidado. |
| **5** | Sábado 06/02/2027 | Viernes 05/02/2027 | M10, M5, M7 | **5** | Reportes de ventas y actividades; exportaciones; ficha del paciente imprimible; historial de pagos por sucursal. |

**Total: 39 historias.** La Revisión 1 es el flujo mínimo para la primera presentación y usa datos semilla de servicios, tarifas y profesionales; opera con la sucursal principal. La gestión de varias sucursales y la asignación de usuarios a sucursales llegan en la Revisión 2. Si el 25/12 no es hábil, la Revisión 2 se mueve al 02/01/2027 y se ajustan las siguientes.

---

## 4. Trazabilidad

> Creadas en Jira el 11/12/2026: **KAN-4 a KAN-42**.

| HU | Título | Módulo | Revisión | Depende de | La usan | Jira |
|---|---|---|---|---|---|---|
| HU-001 | Inicio de sesión y roles | Usuarios, roles y seguridad y permisos | 1 | Ninguna. | HU-002, HU-008. | [KAN-4](https://grillodev.atlassian.net/browse/KAN-4) |
| HU-002 | Registro de paciente, padres y formulario firmado | Pacientes (niños), padres | 1 | HU-001. | HU-003, HU-004, HU-015, HU-016. | [KAN-5](https://grillodev.atlassian.net/browse/KAN-5) |
| HU-003 | Inscripción con servicio, tarifa y horario | Pacientes (niños), padres | 1 | HU-002. | HU-005, HU-015, HU-020, HU-021, HU-026, HU-031, HU-033. | [KAN-6](https://grillodev.atlassian.net/browse/KAN-6) |
| HU-004 | Ficha resumen del paciente | Pacientes (niños), padres | 1 | HU-002. | HU-016, HU-019, HU-021, HU-034, HU-038. | [KAN-7](https://grillodev.atlassian.net/browse/KAN-7) |
| HU-005 | Turnos y agenda | Agenda y turnos | 1 | HU-003. | HU-006, HU-014, HU-015, HU-017, HU-019, HU-020, HU-026. | [KAN-8](https://grillodev.atlassian.net/browse/KAN-8) |
| HU-006 | Asignación de profesional a turnos | Agenda y turnos | 1 | HU-005. | HU-014. | [KAN-9](https://grillodev.atlassian.net/browse/KAN-9) |
| HU-007 | Datos de la empresa, sucursales y parámetros | Sucursales y configuración | 2 | Ninguna. | HU-008, HU-011, HU-022, HU-024, HU-027. | [KAN-10](https://grillodev.atlassian.net/browse/KAN-10) |
| HU-008 | Usuarios | Usuarios, roles y seguridad y permisos | 2 | HU-001, HU-007. | HU-009, HU-010, HU-013. | [KAN-11](https://grillodev.atlassian.net/browse/KAN-11) |
| HU-009 | Roles y permisos por sucursal | Usuarios, roles y seguridad y permisos | 2 | HU-008. | Todos los módulos. | [KAN-12](https://grillodev.atlassian.net/browse/KAN-12) |
| HU-010 | Contraseña temporal y primer ingreso | Usuarios, roles y seguridad y permisos | 2 | HU-008. | HU-013. | [KAN-13](https://grillodev.atlassian.net/browse/KAN-13) |
| HU-011 | Servicios | Servicios | 2 | HU-007. | HU-012, HU-013, HU-015, HU-031. | [KAN-14](https://grillodev.atlassian.net/browse/KAN-14) |
| HU-012 | Precios y paquetes por servicio | Servicios | 2 | HU-011. | HU-021. | [KAN-15](https://grillodev.atlassian.net/browse/KAN-15) |
| HU-013 | Profesionales | Profesionales | 2 | HU-008, HU-010, HU-011. | HU-014. | [KAN-16](https://grillodev.atlassian.net/browse/KAN-16) |
| HU-014 | Agenda del profesional | Agenda y turnos | 2 | HU-005, HU-006, HU-013. | HU-017, HU-032. | [KAN-17](https://grillodev.atlassian.net/browse/KAN-17) |
| HU-015 | Entrevista inicial y recomendación | Pacientes (niños), padres | 2 | HU-002, HU-003, HU-005, HU-011. | Ninguna. | [KAN-18](https://grillodev.atlassian.net/browse/KAN-18) |
| HU-016 | Búsqueda y estado del paciente | Pacientes (niños), padres | 2 | HU-002, HU-004. | HU-021, HU-026, HU-031, HU-033, HU-038. | [KAN-19](https://grillodev.atlassian.net/browse/KAN-19) |
| HU-017 | Registro de asistencia | Agenda y turnos | 3 | HU-005, HU-014. | HU-018, HU-032. | [KAN-20](https://grillodev.atlassian.net/browse/KAN-20) |
| HU-018 | Notas de sesión | Agenda y turnos | 3 | HU-017. | Ninguna. | [KAN-21](https://grillodev.atlassian.net/browse/KAN-21) |
| HU-019 | Envío de horario por WhatsApp | Agenda y turnos | 3 | HU-004, HU-005. | Ninguna. | [KAN-22](https://grillodev.atlassian.net/browse/KAN-22) |
| HU-020 | Edición de horario y reprogramación de turnos | Agenda y turnos | 3 | HU-003, HU-005. | Ninguna. | [KAN-23](https://grillodev.atlassian.net/browse/KAN-23) |
| HU-021 | Registro de pagos | Pagos | 3 | HU-003, HU-004, HU-012, HU-016. | HU-022, HU-023, HU-025, HU-026, HU-029, HU-034, HU-039. | [KAN-24](https://grillodev.atlassian.net/browse/KAN-24) |
| HU-022 | Comprobante de pago | Pagos | 3 | HU-021, HU-007. | HU-023, HU-039. | [KAN-25](https://grillodev.atlassian.net/browse/KAN-25) |
| HU-023 | Anulación de pago y saldo | Pagos | 3 | HU-021, HU-022. | HU-026, HU-034, HU-039. | [KAN-26](https://grillodev.atlassian.net/browse/KAN-26) |
| HU-024 | Actividades extra | Actividades extra | 3 | HU-007. | HU-025, HU-036. | [KAN-27](https://grillodev.atlassian.net/browse/KAN-27) |
| HU-025 | Inscripción y cobro de actividad | Actividades extra | 3 | HU-024, HU-021. | HU-036. | [KAN-28](https://grillodev.atlassian.net/browse/KAN-28) |
| HU-026 | Alerta de próximo pago con WhatsApp | Reportes y alertas | 3 | HU-003, HU-005, HU-016, HU-021, HU-023. | Ninguna. | [KAN-29](https://grillodev.atlassian.net/browse/KAN-29) |
| HU-027 | Categorías de inventario | Inventario | 4 | HU-007. | HU-028. | [KAN-30](https://grillodev.atlassian.net/browse/KAN-30) |
| HU-028 | Productos y stock | Inventario | 4 | HU-027. | HU-029, HU-030. | [KAN-31](https://grillodev.atlassian.net/browse/KAN-31) |
| HU-029 | Venta de materiales | Inventario | 4 | HU-028, HU-021. | HU-034, HU-035. | [KAN-32](https://grillodev.atlassian.net/browse/KAN-32) |
| HU-030 | Ajuste de inventario | Inventario | 4 | HU-028. | HU-035. | [KAN-33](https://grillodev.atlassian.net/browse/KAN-33) |
| HU-031 | Niños por programa grupal | Reportes y alertas | 4 | HU-003, HU-011, HU-016. | HU-037. | [KAN-34](https://grillodev.atlassian.net/browse/KAN-34) |
| HU-032 | Asistencia del mes | Reportes y alertas | 4 | HU-017, HU-014. | HU-037. | [KAN-35](https://grillodev.atlassian.net/browse/KAN-35) |
| HU-033 | Inscritos del mes | Reportes y alertas | 4 | HU-003, HU-016. | HU-037. | [KAN-36](https://grillodev.atlassian.net/browse/KAN-36) |
| HU-034 | Ingresos diarios y semanales | Reportes y alertas | 4 | HU-004, HU-021, HU-023, HU-029. | HU-037. | [KAN-37](https://grillodev.atlassian.net/browse/KAN-37) |
| HU-035 | Reporte de ventas | Reportes y alertas | 5 | HU-029, HU-030. | HU-037. | [KAN-38](https://grillodev.atlassian.net/browse/KAN-38) |
| HU-036 | Reporte de actividades | Reportes y alertas | 5 | HU-024, HU-025. | HU-037. | [KAN-39](https://grillodev.atlassian.net/browse/KAN-39) |
| HU-037 | Exportación de reportes | Reportes y alertas | 5 | HU-031, HU-032, HU-033, HU-034, HU-035, HU-036. | Ninguna. | [KAN-40](https://grillodev.atlassian.net/browse/KAN-40) |
| HU-038 | Ficha del paciente imprimible | Pacientes (niños), padres | 5 | HU-004, HU-016. | Ninguna. | [KAN-41](https://grillodev.atlassian.net/browse/KAN-41) |
| HU-039 | Historial de pagos del paciente | Pagos | 5 | HU-021, HU-022, HU-023. | Ninguna. | [KAN-42](https://grillodev.atlassian.net/browse/KAN-42) |

---
## 5. Detalle

### Revisión 1 · Sábado 12/12/2026

**Módulo: Usuarios, roles y seguridad y permisos**

#### HU-001 · Inicio de sesión y roles

##### Historia

**Como** usuario con uno o más roles, **necesito** iniciar sesión con mi correo o username y contraseña **para** acceder a los módulos que tengo permitidos.

##### Criterios de aceptación

- [ ] El usuario ingresa con correo o username y contraseña; si son incorrectos, ve un mensaje claro.
- [ ] Al iniciar, el sistema muestra el panel principal con los módulos permitidos por sus roles; si tiene varios, ve la unión y no elige un rol.
- [ ] Si el usuario tiene más de una sucursal asignada, elige la sucursal activa al iniciar sesión.
- [ ] Un usuario desactivado no puede iniciar sesión.
- [ ] El usuario puede cerrar sesión desde el menú.

##### Reglas a cuidar

* Las contraseñas se almacenan con hash; nunca en texto plano. El username y el correo son únicos y cualquiera de los dos sirve para iniciar sesión.
* Los roles son fijos: Administrador, Recepcionista y Profesional; un usuario puede combinarlos. Toda operación se registra con la sucursal activa.
* No hay bitácora de inicios de sesión.
* El acceso a cada módulo se valida también en el backend, no solo ocultando botones.

##### Dependencias

Ninguna. La usan HU-002 y HU-008.

##### Entrega

* **Módulo:** Usuarios, roles y seguridad y permisos
* **Presentación:** Revisión 1, sábado 12/12/2026
* **Fecha límite interna:** viernes 11/12/2026
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

**Módulo: Pacientes (niños), padres**

#### HU-002 · Registro de paciente, padres y formulario firmado

##### Historia

**Como** Recepcionista, **necesito** registrar al niño, a los padres, sus alergias y medicamentos y adjuntar el formulario firmado **para** tener su ficha completa.

##### Criterios de aceptación

- [ ] Se registran nombres y apellidos del niño, fecha de nacimiento, carnet, número de emergencia, domicilio, si tiene alergias y si tiene medicamentos.
- [ ] Se seleccionan tutores existentes o se crean; un tutor puede vincularse a varios hermanos. Se registran nombres, carnet, ocupación, teléfono con código de país (por defecto +591) y al menos un contacto.
- [ ] Las alergias y los medicamentos se seleccionan de catálogos administrados por el sistema; si falta uno, Administrador o Recepción pueden crearlo. La medicación guarda dosis, frecuencia y observaciones.
- [ ] Se adjunta el formulario firmado (obligatorio para inscribir) y, opcionalmente, una foto de la ficha como evidencia.
- [ ] El sistema distingue “No tiene” de “sin dato” en alergias y medicamentos.
- [ ] Al guardar, el niño aparece en el listado y se abre su ficha.

##### Reglas a cuidar

* El carnet es único por ficha; si ya existe, el sistema alerta por nombre y fecha de nacimiento antes de crear otra.
* La ficha se puede guardar incompleta, pero la inscripción queda bloqueada hasta adjuntar el formulario firmado.
* Las alergias y los medicamentos son datos sensibles: solo los ven Administrador, Recepción y el Profesional asignado. Si se marca que tiene, debe existir al menos un elemento; los catálogos los administran Administrador y Recepción, y los inactivos no se ofrecen en nuevas selecciones.
* La ficha del paciente es global entre sucursales; las inscripciones, turnos y pagos se registran por sucursal. Un tutor puede estar vinculado a varios hermanos sin duplicar sus datos; el teléfono se guarda en E.164 con código de país (por defecto +591). No hay bitácora.

##### Dependencias

HU-001.

##### Entrega

* **Módulo:** Pacientes (niños), padres
* **Presentación:** Revisión 1, sábado 12/12/2026
* **Fecha límite interna:** viernes 11/12/2026
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

#### HU-003 · Inscripción con servicio, tarifa y horario

##### Historia

**Como** Recepcionista, **necesito** inscribir al niño en un servicio, elegir su tarifa y definir las fechas y hora **para** generar sus turnos.

##### Criterios de aceptación

- [ ] La inscripción se registra automáticamente en la sucursal activa; Recepción no elige sucursal. Se selecciona al niño, el área y un servicio activo.
- [ ] Se muestran las tarifas o paquetes activos del servicio (globales o de la sucursal) con su descripción y precio; se elige uno.
- [ ] Se seleccionan las fechas en un calendario —consecutivas, intercaladas, por rango o arbitrarias— y una hora de inicio; cada sesión dura 50 minutos. Se muestra un resumen de “X días seleccionados”.
- [ ] Antes de guardar, se muestra la cantidad de turnos que se generarán y el precio aplicado.
- [ ] Se puede cancelar antes de guardar sin crear la inscripción.
- [ ] Al guardar, se crean la inscripción, las fechas y los turnos; se ofrece enviar el resumen de turnos por WhatsApp al tutor.

##### Reglas a cuidar

* El precio elegido queda congelado en la inscripción y la inscripción pertenece a la sucursal activa; el servicio debe pertenecer al área seleccionada. Si cambia la tarifa del servicio, la inscripción mantiene su precio.
* El sistema no valida choques de horario ni controla cupos; puede haber turnos a la misma hora. Las fechas seleccionadas se guardan y los turnos se generan de ellas.
* El profesional no se elige aquí: se asigna después, por turno (HU-006).
* Si el niño no tiene el formulario firmado, no se permite crear la inscripción.

##### Dependencias

HU-002.

##### Entrega

* **Módulo:** Pacientes (niños), padres
* **Presentación:** Revisión 1, sábado 12/12/2026
* **Fecha límite interna:** viernes 11/12/2026
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

#### HU-004 · Ficha resumen del paciente

##### Historia

**Como** Recepcionista, **necesito** ver una ficha resumen del niño **para** responder consultas sobre sus datos, servicios y turnos.

##### Criterios de aceptación

- [ ] Se puede buscar por nombre del niño, carnet o nombre del padre o madre.
- [ ] La ficha muestra los datos globales del niño y sus tutores, formulario, alergias y medicamentos; para Recepción, solo los servicios y turnos de su sucursal activa.
- [ ] Se indica si el paciente tiene servicios en otras sucursales, sin mostrar sus turnos.
- [ ] Se muestra el estado del paciente: activo, en pausa o retirado.
- [ ] Desde la ficha se accede a la inscripción y a la agenda del niño.

##### Reglas a cuidar

* Recepción y Administrador ven todas las fichas; Recepción solo ve los turnos de su sucursal activa, el Administrador ve el consolidado y el Profesional solo sus pacientes asignados.
* No se muestran diagnósticos ni datos clínicos.
* La ficha es global; las inscripciones y turnos se muestran por sucursal.
* El resumen de pagos se completa en HU-039; esta ficha funciona sin él.

##### Dependencias

HU-002.

##### Entrega

* **Módulo:** Pacientes (niños), padres
* **Presentación:** Revisión 1, sábado 12/12/2026
* **Fecha límite interna:** viernes 11/12/2026
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

**Módulo: Agenda y turnos**

#### HU-005 · Turnos y agenda

##### Historia

**Como** Recepcionista, **necesito** ver los turnos en una agenda diaria y semanal **para** organizar la operación.

##### Criterios de aceptación

- [ ] La agenda muestra los turnos de la sucursal activa por día y semana, con niño, servicio, hora, profesional (o “sin asignar”) y estado; se navega entre semanas y se filtra por servicio, profesional y estado.
- [ ] Se puede arrastrar un turno a otro día u hora; al soltar, el sistema pregunta si aplicar solo a ese turno o a todas las semanas futuras.
- [ ] Si es solo ese turno, se mueve únicamente ese; si es todas, se mueven los turnos futuros de la misma inscripción y se conservan los pasados.
- [ ] Al abrir un turno, se ve su detalle: niño, servicio, fecha, hora, duración, tarifa y profesional.
- [ ] Se puede crear, editar y cancelar un turno individual; no se borra.

##### Reglas a cuidar

* Cada turno dura 50 minutos, se muestra en la zona America/La_Paz y la agenda se filtra por la sucursal activa.
* Los turnos no llevan sala, pertenecen a la sucursal activa y no se valida que dos turnos coincidan en fecha y hora.
* Cada arrastre se registra con su alcance: “solo este turno” o “todas las semanas futuras”. Si es futuro, solo se mueven las fechas futuras.
* Un turno cancelado queda visible con su estado; no se elimina.

##### Dependencias

HU-003.

##### Entrega

* **Módulo:** Agenda y turnos
* **Presentación:** Revisión 1, sábado 12/12/2026
* **Fecha límite interna:** viernes 11/12/2026
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

#### HU-006 · Asignación de profesional a turnos

##### Historia

**Como** Administrador o Recepcionista, **necesito** asignar un profesional a uno o varios turnos **para** que él vea su agenda.

##### Criterios de aceptación

- [ ] Se selecciona uno o varios turnos y se elige un profesional activo de la sucursal del turno.
- [ ] El turno muestra el profesional asignado; si no tiene, muestra “sin asignar”.
- [ ] Se puede reasignar el profesional de un turno.
- [ ] Para un programa grupal, se pueden asignar todos los turnos del grupo en una sola operación.

##### Reglas a cuidar

* Solo se asignan profesionales activos y que trabajen en la sucursal del turno.
* El sistema no valida choques de horario del profesional.
* La asignación no cambia el precio ni el horario del turno.
* No hay bitácora de asignaciones; el turno conserva el profesional actual.

##### Dependencias

HU-005.

##### Entrega

* **Módulo:** Agenda y turnos
* **Presentación:** Revisión 1, sábado 12/12/2026
* **Fecha límite interna:** viernes 11/12/2026
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

### Revisión 2 · Sábado 26/12/2026

**Módulo: Sucursales y configuración**

#### HU-007 · Datos de la empresa, sucursales y parámetros

##### Historia

**Como** Administrador, **necesito** configurar los datos del centro, las sucursales y los parámetros generales **para** que aparezcan en la operación y los documentos.

##### Criterios de aceptación

- [ ] Se registran nombre, NIT, dirección, teléfonos, correo y logo de la empresa.
- [ ] Se listan, crean, editan y desactivan sucursales con nombre, dirección, teléfonos, encargado y estado.
- [ ] Al inicio hay una sucursal activa; se pueden agregar más sucursales después.
- [ ] Se configuran moneda BOB, zona America/La_Paz, duración de sesión (50 min por defecto), horario de atención, período mensual (30 días por defecto), ventana de alerta y anticipación de pago individual.
- [ ] Los datos de la empresa y de la sucursal se reflejan en comprobantes y reportes; no están fijos en plantillas.

##### Reglas a cuidar

* El nombre de la sucursal es único; no se puede desactivar la última sucursal activa.
* Una sucursal inactiva no recibe nuevas inscripciones, turnos, pagos, actividades ni movimientos de stock.
* El logo es opcional; el período mensual, la ventana de alerta y la anticipación de pago individual son configurables.
* Los cambios de configuración no alteran documentos ya emitidos; no hay bitácora.

##### Dependencias

Ninguna. La usan HU-008, HU-011, HU-022, HU-024 y HU-027.

##### Entrega

* **Módulo:** Sucursales y configuración
* **Presentación:** Revisión 2, sábado 26/12/2026
* **Fecha límite interna:** viernes 25/12/2026
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

**Módulo: Usuarios, roles y seguridad y permisos**

#### HU-008 · Usuarios

##### Historia

**Como** Administrador, **necesito** crear, editar y desactivar usuarios **para** controlar quién accede al sistema.

##### Criterios de aceptación

- [ ] Se listan los usuarios con nombre, username, correo, roles, sucursales y estado.
- [ ] Se crea un usuario con nombre, username, correo, roles, sucursales, contraseña temporal y estado activo.
- [ ] Se edita nombre, username, correo, roles y sucursales asignadas; se desactiva o reactiva.
- [ ] El username y el correo son únicos; un usuario desactivado no puede iniciar sesión.
- [ ] Un usuario no Administrador debe tener al menos una sucursal asignada; el Administrador puede operar en todas.
- [ ] Un usuario debe tener al menos un rol.

##### Reglas a cuidar

* No se puede desactivar ni quitar el rol Administrador al último usuario con ese rol.
* Solo el Administrador gestiona usuarios, roles y asignación de sucursales.
* Un usuario con varias sucursales elige la sucursal activa al iniciar sesión.
* Los usuarios con rol Profesional se vinculan a una ficha de profesional (HU-013); no hay bitácora.

##### Dependencias

HU-001 y HU-007.

##### Entrega

* **Módulo:** Usuarios, roles y seguridad y permisos
* **Presentación:** Revisión 2, sábado 26/12/2026
* **Fecha límite interna:** viernes 25/12/2026
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

#### HU-009 · Roles y permisos por sucursal

##### Historia

**Como** Administrador, **necesito** asignar permisos por rol **para** que cada usuario vea solo lo que le corresponde según la unión de sus roles.

##### Criterios de aceptación

- [ ] Existen tres roles fijos: Administrador, Recepcionista y Profesional.
- [ ] Se pueden ajustar los permisos de cada rol por módulo y sucursal: ver, crear, editar, anular y exportar.
- [ ] El Administrador tiene acceso total y vista consolidada de todas las sucursales; Recepción opera solo sus sucursales; el rol Profesional aporta su agenda, pacientes asignados, asistencia y notas en su sucursal activa.
- [ ] Un usuario con varios roles recibe la unión de permisos; el menú no duplica módulos.
- [ ] El backend rechaza las acciones no permitidas, aunque el botón esté oculto.

##### Reglas a cuidar

* Solo el Administrador puede modificar roles y permisos.
* Un usuario no puede darse más permisos de los que ya tiene ni administrar la cuenta de un par.
* La vista de profesional no incluye pagos ni configuración; si el usuario tiene otro rol, esos módulos aparecen por ese rol.
* No hay bitácora.

##### Dependencias

HU-008.

##### Entrega

* **Módulo:** Usuarios, roles y seguridad y permisos
* **Presentación:** Revisión 2, sábado 26/12/2026
* **Fecha límite interna:** viernes 25/12/2026
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

#### HU-010 · Contraseña temporal y primer ingreso

##### Historia

**Como** Administrador, **necesito** generar una contraseña temporal **para** que el usuario la cambie en su primer ingreso.

##### Criterios de aceptación

- [ ] El Administrador genera o restablece una contraseña temporal de al menos 4 caracteres.
- [ ] El usuario debe cambiarla en el primer inicio de sesión; no puede entrar a los módulos hasta cambiarla.
- [ ] La nueva contraseña se confirma y cumple el mínimo de 4 caracteres.
- [ ] El usuario puede cambiar su propia contraseña desde su perfil.

##### Reglas a cuidar

* No se exige mayúscula, número ni símbolo.
* No hay expiración de contraseña ni 2FA.
* No hay bitácora de cambios de contraseña.
* La contraseña temporal se muestra una sola vez al Administrador.

##### Dependencias

HU-008.

##### Entrega

* **Módulo:** Usuarios, roles y seguridad y permisos
* **Presentación:** Revisión 2, sábado 26/12/2026
* **Fecha límite interna:** viernes 25/12/2026
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

**Módulo: Servicios**

#### HU-011 · Servicios

##### Historia

**Como** Administrador, **necesito** administrar las áreas de servicio y sus servicios **para** definir qué ofrece el centro.

##### Criterios de aceptación

- [ ] Se crean y editan las áreas de servicio con nombre, tipo (terapéutica o grupal), descripción y estado.
- [ ] Se crean, editan y desactivan servicios dentro de un área, con nombre, duración y descripción.
- [ ] Se listan y buscan servicios por área y estado.
- [ ] Los servicios del área Programas Grupales quedan identificados para el reporte por sala.
- [ ] Un servicio inactivo no se ofrece en nuevas inscripciones.

##### Reglas a cuidar

* No se elimina un área ni un servicio; se desactivan y conservan el historial. El tipo de servicio se deduce del área (terapéutica o grupal).
* La duración por defecto es 50 minutos; se puede ajustar por servicio.
* Los precios se administran en HU-012, en el servicio final; el área no tiene precio.
* Los servicios son globales; las tarifas pueden definirse por sucursal en HU-012.

##### Dependencias

HU-007.

##### Entrega

* **Módulo:** Servicios
* **Presentación:** Revisión 2, sábado 26/12/2026
* **Fecha límite interna:** viernes 25/12/2026
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

#### HU-012 · Precios y paquetes por servicio

##### Historia

**Como** Administrador, **necesito** agregar varias tarifas o paquetes con descripción a cada servicio **para** manejar los precios del negocio.

##### Criterios de aceptación

- [ ] Se agregan varias tarifas por servicio final (no por área), cada una con descripción, monto, tipo de cobro (por sesión o mensual), sucursal opcional (vacío = global) y estado.
- [ ] Ejemplos: “Sesión 1 vez/semana — 100 Bs”, “Sesión 3 veces/semana sin grupo — 90 Bs”, “Sesión diaria + grupo — 80 Bs”, “Estimulación mensual — 750 Bs”, “Escolares mensual — 650 Bs”.
- [ ] Al inscribir, Recepción ve las tarifas activas de la sucursal y las globales; elige una.
- [ ] El precio elegido queda congelado en la inscripción.

##### Reglas a cuidar

* El precio vive en el servicio final, no en el área. El sistema no calcula descuentos por frecuencia: la tarifa se elige de la lista; una tarifa sin sucursal es global y con sucursal aplica solo a esa sucursal.
* Los montos están en BOB, con dos decimales.
* No se emite factura; la descripción de la tarifa es solo informativa.
* Cambiar una tarifa no modifica inscripciones existentes.

##### Dependencias

HU-011.

##### Entrega

* **Módulo:** Servicios
* **Presentación:** Revisión 2, sábado 26/12/2026
* **Fecha límite interna:** viernes 25/12/2026
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

**Módulo: Profesionales**

#### HU-013 · Profesionales

##### Historia

**Como** Administrador, **necesito** registrar profesionales y vincularlos a un usuario **para** que accedan a su agenda.

##### Criterios de aceptación

- [ ] Se crean, editan y desactivan profesionales con nombre, carnet, teléfono, correo, especialidad, servicios que atiende, sucursales donde trabaja y estado.
- [ ] Se vincula el profesional a un usuario que tenga el rol Profesional, pudiendo tener otros roles.
- [ ] Un usuario puede tener un solo perfil profesional.
- [ ] Se listan y buscan profesionales por nombre, especialidad, servicio o sucursal.
- [ ] Un profesional inactivo no se ofrece para nuevas asignaciones.

##### Reglas a cuidar

* El carnet y el correo son únicos; el perfil profesional no otorga permisos por sí solo, el usuario debe tener el rol Profesional.
* Un profesional puede atender uno o más servicios y trabajar en una o más sucursales; puede tener otros roles.
* Los turnos ya asignados al profesional se conservan si se desactiva.
* No hay bitácora.

##### Dependencias

HU-008, HU-010 y HU-011.

##### Entrega

* **Módulo:** Profesionales
* **Presentación:** Revisión 2, sábado 26/12/2026
* **Fecha límite interna:** viernes 25/12/2026
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

**Módulo: Agenda y turnos**

#### HU-014 · Agenda del profesional

##### Historia

**Como** usuario con perfil profesional, **necesito** ver mi agenda de turnos asignados **para** organizar mis sesiones.

##### Criterios de aceptación

- [ ] Al iniciar sesión, el usuario con perfil profesional elige la sucursal activa si tiene más de una y ve “Mi agenda” con sus turnos asignados.
- [ ] La agenda muestra niño, servicio, fecha, hora y estado.
- [ ] Puede abrir la ficha resumen de sus pacientes asignados en esa sucursal.
- [ ] En “Mi agenda” solo ve sus turnos; los módulos de pagos y configuración aparecen solo si otro rol se los permite.

##### Reglas a cuidar

* Solo aparecen los turnos con su nombre asignado en la sucursal activa.
* Un turno “sin asignar” no aparece en su agenda.
* En “Mi agenda” el profesional no puede cambiar el horario ni el precio; si tiene otro rol, puede hacerlo desde el módulo de agenda administrativa.
* No hay bitácora.

##### Dependencias

HU-005, HU-006 y HU-013.

##### Entrega

* **Módulo:** Agenda y turnos
* **Presentación:** Revisión 2, sábado 26/12/2026
* **Fecha límite interna:** viernes 25/12/2026
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

**Módulo: Pacientes (niños), padres**

#### HU-015 · Entrevista inicial y recomendación

##### Historia

**Como** Recepcionista, **necesito** registrar si el niño requiere entrevista, agendarla y guardar la recomendación **para** derivarlo al servicio adecuado.

##### Criterios de aceptación

- [ ] Al inscribir, se pregunta si el niño requiere entrevista (sí/no).
- [ ] Si requiere, se agenda un turno de entrevista en la sucursal de la inscripción, con el servicio y la tarifa de entrevista; el profesional se asigna después.
- [ ] Se registra la recomendación: Intervención Terapéutica, Programa Grupal o derivación externa.
- [ ] Se registran observaciones de la entrevista y su estado (pendiente o realizada).
- [ ] Si no requiere, se pasa directo a la selección del servicio.

##### Reglas a cuidar

* No se guarda diagnóstico clínico ni informe médico; solo recomendación y observaciones.
* La entrevista es un servicio global con precio configurable y pertenece a la sucursal de la inscripción.
* Si el niño llega con una orden externa y ya hizo la entrevista, se marca “no requiere” y se deja una observación.
* No hay bitácora.

##### Dependencias

HU-002, HU-003, HU-005 y HU-011.

##### Entrega

* **Módulo:** Pacientes (niños), padres
* **Presentación:** Revisión 2, sábado 26/12/2026
* **Fecha límite interna:** viernes 25/12/2026
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

#### HU-016 · Búsqueda y estado del paciente

##### Historia

**Como** Recepcionista, **necesito** buscar pacientes y cambiar su estado **para** mantener la ficha actualizada.

##### Criterios de aceptación

- [ ] Se busca por nombre, carnet o nombre del padre o madre.
- [ ] Se filtra por estado: activo, en pausa o retirado.
- [ ] Se muestran las sucursales donde tiene inscripciones.
- [ ] Se cambia el estado con una observación.
- [ ] Un paciente retirado no puede recibir nuevas inscripciones hasta reactivarse.

##### Reglas a cuidar

* Recepción y Administrador pueden cambiar el estado; el Profesional no.
* No se elimina la ficha; solo se cambia de estado.
* El cambio de estado no borra turnos ni pagos históricos.
* La ficha es global; las inscripciones y turnos se muestran por sucursal. No hay bitácora.

##### Dependencias

HU-002 y HU-004.

##### Entrega

* **Módulo:** Pacientes (niños), padres
* **Presentación:** Revisión 2, sábado 26/12/2026
* **Fecha límite interna:** viernes 25/12/2026
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

### Revisión 3 · Sábado 09/01/2027

**Módulo: Agenda y turnos**

#### HU-017 · Registro de asistencia

##### Historia

**Como** Recepcionista o Profesional, **necesito** marcar si el paciente asistió o faltó **para** llevar el control de asistencia.

##### Criterios de aceptación

- [ ] Se marca el turno de la sucursal activa como asistió, faltó o cancelado.
- [ ] El Profesional solo puede marcar los turnos que tiene asignados en su sucursal activa; Recepción puede marcar los de sus sucursales.
- [ ] El estado se refleja en la agenda y en los reportes.
- [ ] Se puede corregir el estado de un turno.

##### Reglas a cuidar

* No se puede marcar un turno futuro como asistió o faltó.
* El cambio de estado no afecta el pago.
* No se elimina el turno; se cambia de estado.
* El turno y su asistencia pertenecen a la sucursal del turno; no hay bitácora.

##### Dependencias

HU-005 y HU-014.

##### Entrega

* **Módulo:** Agenda y turnos
* **Presentación:** Revisión 3, sábado 09/01/2027
* **Fecha límite interna:** viernes 08/01/2027
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

#### HU-018 · Notas de sesión

##### Historia

**Como** usuario con perfil profesional, **necesito** escribir una nota de la sesión **para** dejar registro de lo trabajado.

##### Criterios de aceptación

- [ ] Se agrega una nota de texto libre a un turno.
- [ ] La nota queda asociada al turno, al paciente, al profesional y a la sucursal.
- [ ] El profesional asignado puede editar su nota; el Administrador puede verla.
- [ ] La vista de Recepción no muestra las notas; si el mismo usuario también es profesional, las ve en su agenda.

##### Reglas a cuidar

* La nota es una observación simple; no es diagnóstico ni historia clínica.
* Solo el profesional asignado y el Administrador ven la nota; se muestra en la agenda profesional, no en la vista de Recepción.
* No se borra la nota; se puede editar.
* La nota pertenece a la sucursal del turno; no hay bitácora.

##### Dependencias

HU-017.

##### Entrega

* **Módulo:** Agenda y turnos
* **Presentación:** Revisión 3, sábado 09/01/2027
* **Fecha límite interna:** viernes 08/01/2027
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

#### HU-019 · Envío de horario por WhatsApp

##### Historia

**Como** Recepcionista, **necesito** reenviar al tutor el horario asignado por WhatsApp **para** confirmar sus turnos.

##### Criterios de aceptación

- [ ] Desde la ficha, la inscripción o la agenda se genera un enlace de WhatsApp con el teléfono del tutor en formato E.164.
- [ ] El mensaje incluye sucursal, nombre del niño, servicio, fechas seleccionadas y hora.
- [ ] El enlace abre WhatsApp Web o la app; no envía automáticamente.
- [ ] Se puede copiar el mensaje.

##### Reglas a cuidar

* El teléfono sale de la ficha del tutor; si falta, se pide completarlo. Se usa el código de país registrado (por defecto +591).
* El mensaje indica la sucursal de la inscripción.
* El envío al guardar está en HU-003; esta historia permite reenviarlo después.
* No hay envío automático ni API de WhatsApp.

##### Dependencias

HU-004 y HU-005.

##### Entrega

* **Módulo:** Agenda y turnos
* **Presentación:** Revisión 3, sábado 09/01/2027
* **Fecha límite interna:** viernes 08/01/2027
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

#### HU-020 · Edición de horario y reprogramación de turnos

##### Historia

**Como** Recepcionista, **necesito** cambiar el horario de una inscripción o mover un turno **para** ajustar la agenda sin perder el historial.

##### Criterios de aceptación

- [ ] Se edita el horario de la inscripción (fechas y hora) desde una fecha determinada.
- [ ] Antes de confirmar, se muestra qué turnos futuros se moverán.
- [ ] Los turnos futuros se mueven al nuevo horario; los turnos pasados o ya marcados no cambian.
- [ ] Se puede reprogramar un turno individual a otra fecha u hora.
- [ ] Se puede cancelar un turno con una observación.

##### Reglas a cuidar

* Solo se mueven turnos futuros; los asistidos, faltados o pasados quedan como están.
* El sistema no valida choques; el nuevo horario puede coincidir con otro turno.
* El cambio de horario no modifica el precio de la inscripción ni la sucursal.
* Los turnos movidos conservan la sucursal de la inscripción; cada cambio se registra con alcance futuro. No hay bitácora.

##### Dependencias

HU-003 y HU-005.

##### Entrega

* **Módulo:** Agenda y turnos
* **Presentación:** Revisión 3, sábado 09/01/2027
* **Fecha límite interna:** viernes 08/01/2027
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

**Módulo: Pagos**

#### HU-021 · Registro de pagos

##### Historia

**Como** Recepcionista, **necesito** registrar el pago de un servicio o actividad **para** dejar constancia del ingreso.

##### Criterios de aceptación

- [ ] Se selecciona la sucursal activa, al paciente, la inscripción/servicio/actividad y **quién pagó** (padre, madre o tutor).
- [ ] Se registra monto, fecha, medio (efectivo o QR) y concepto.
- [ ] Se registra el período que cubre el pago (desde/hasta) o se toma del período de la inscripción.
- [ ] Se muestra el monto esperado, el saldo si el pago es parcial y la **fecha de próximo pago calculada**.
- [ ] Se guarda el pago con estado “registrado”.
- [ ] Se listan y filtran pagos por sucursal, fecha, paciente y medio.

##### Reglas a cuidar

* Los pagos no se eliminan; se anulan con motivo (HU-023). El tutor que paga debe estar vinculado al paciente.
* Los montos están en BOB, con dos decimales, y la fecha del pago no puede ser futura.
* No se emite factura; el comprobante es interno (HU-022).
* No hay caja diaria; los ingresos se consultan por día y por semana (HU-034), y el pago pertenece a la sucursal activa.

##### Dependencias

HU-003, HU-004, HU-012 y HU-016.

##### Entrega

* **Módulo:** Pagos
* **Presentación:** Revisión 3, sábado 09/01/2027
* **Fecha límite interna:** viernes 08/01/2027
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

#### HU-022 · Comprobante de pago

##### Historia

**Como** Recepcionista, **necesito** imprimir un comprobante del pago **para** entregarlo al padre.

##### Criterios de aceptación

- [ ] Se genera un comprobante con número, fecha, sucursal, paciente, concepto, monto, medio, saldo y datos de la empresa.
- [ ] El comprobante lleva la leyenda “No es factura”.
- [ ] Se puede imprimir o descargar en PDF.
- [ ] Se puede reimprimir desde el detalle del pago.

##### Reglas a cuidar

* El número es correlativo por sucursal, no editable y se genera dentro de la transacción para evitar duplicados con usuarios simultáneos.
* Los datos de la empresa salen de HU-007.
* No se emite documento fiscal.
* Un pago anulado conserva su comprobante con la marca “anulado”.

##### Dependencias

HU-021 y HU-007.

##### Entrega

* **Módulo:** Pagos
* **Presentación:** Revisión 3, sábado 09/01/2027
* **Fecha límite interna:** viernes 08/01/2027
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

#### HU-023 · Anulación de pago y saldo

##### Historia

**Como** Administrador, **necesito** anular un pago con motivo **para** corregir errores sin borrar el registro.

##### Criterios de aceptación

- [ ] Se anula un pago con motivo obligatorio.
- [ ] El pago queda visible como “anulado”.
- [ ] El saldo del paciente o de la inscripción se recalcula.
- [ ] Solo el Administrador puede anular pagos de cualquier sucursal.

##### Reglas a cuidar

* No se elimina el pago; se anula.
* El motivo se guarda en el pago.
* Si el pago está vinculado a una venta de inventario, la venta se anula desde HU-029.
* El pago anulado conserva su sucursal; no hay bitácora.

##### Dependencias

HU-021 y HU-022.

##### Entrega

* **Módulo:** Pagos
* **Presentación:** Revisión 3, sábado 09/01/2027
* **Fecha límite interna:** viernes 08/01/2027
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

**Módulo: Actividades extra**

#### HU-024 · Actividades extra

##### Historia

**Como** Administrador, **necesito** crear talleres o eventos con fecha, precio y cupo opcional **para** ofrecerlos a las familias.

##### Criterios de aceptación

- [ ] Se crean, editan y desactivan actividades por sucursal con nombre, descripción, fecha, hora, precio, cupo opcional y responsable.
- [ ] Se listan las actividades con estado: programada, realizada o cancelada.
- [ ] Si se define cupo, se muestra la cantidad disponible.
- [ ] Una actividad inactiva no se ofrece para nuevas inscripciones.

##### Reglas a cuidar

* Las actividades no son servicios y no generan turnos recurrentes.
* El precio está en BOB.
* No se elimina una actividad; se cancela con una observación.
* La actividad pertenece a una sucursal y el cupo es por actividad; no hay bitácora.

##### Dependencias

HU-007.

##### Entrega

* **Módulo:** Actividades extra
* **Presentación:** Revisión 3, sábado 09/01/2027
* **Fecha límite interna:** viernes 08/01/2027
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

#### HU-025 · Inscripción y cobro de actividad

##### Historia

**Como** Recepcionista, **necesito** inscribir a un niño en una actividad y registrar su pago **para** completar la participación.

##### Criterios de aceptación

- [ ] Se selecciona la actividad de la sucursal activa y el paciente.
- [ ] Si la actividad tiene cupo, se valida que haya disponibilidad.
- [ ] Se registra la inscripción y se muestra el precio.
- [ ] Se registra el pago (HU-021) o se marca pendiente.
- [ ] Se lista a los participantes por actividad.

##### Reglas a cuidar

* Si el cupo está lleno, se bloquea la inscripción.
* Si no hay cupo definido, la actividad es ilimitada.
* El pago sigue el flujo de HU-021 y HU-022.
* La inscripción y el pago pertenecen a la sucursal de la actividad; no hay bitácora.

##### Dependencias

HU-024 y HU-021.

##### Entrega

* **Módulo:** Actividades extra
* **Presentación:** Revisión 3, sábado 09/01/2027
* **Fecha límite interna:** viernes 08/01/2027
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

**Módulo: Reportes y alertas**

#### HU-026 · Alerta de próximo pago con WhatsApp

##### Historia

**Como** Recepcionista, **necesito** ver los pagos próximos o pendientes y enviar un recordatorio por WhatsApp al padre **para** reducir la mora.

##### Criterios de aceptación

- [ ] Se listan pacientes con saldo pendiente o próximo pago dentro de la ventana configurable, de la sucursal activa; el Administrador puede ver el consolidado.
- [ ] Se muestra el niño, el padre, la madre, el teléfono, el monto y la fecha de próximo pago.
- [ ] La fecha de próximo pago se calcula automáticamente: en programas mensuales, inicio del período + 30 días configurable; en terapias individuales, antes de la última sesión del bloque, con anticipación configurable.
- [ ] Se puede abrir WhatsApp con un mensaje preescrito; no envía automáticamente. Se filtra por sucursal, fecha y estado.

##### Reglas a cuidar

* La fecha de próximo pago se recalcula al registrar un pago o cambiar el horario de la inscripción.
* La ventana de alerta es configurable (7 días por defecto).
* El teléfono sale de la ficha del padre o madre.
* No hay envío automático ni API de WhatsApp; no hay bitácora.

##### Dependencias

HU-003, HU-005, HU-016, HU-021 y HU-023.

##### Entrega

* **Módulo:** Reportes y alertas
* **Presentación:** Revisión 3, sábado 09/01/2027
* **Fecha límite interna:** viernes 08/01/2027
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

### Revisión 4 · Sábado 23/01/2027

**Módulo: Inventario**

#### HU-027 · Categorías de inventario

##### Historia

**Como** Administrador, **necesito** crear categorías **para** diferenciar materiales para venta y activos fijos.

##### Criterios de aceptación

- [ ] Se crean y editan categorías con nombre, tipo (venta o activo fijo) y estado.
- [ ] Se listan las categorías y se filtran por tipo.
- [ ] Un producto se asigna a una categoría.
- [ ] Una categoría inactiva no se ofrece para nuevos productos.

##### Reglas a cuidar

* El tipo define si el producto se puede vender (venta) o solo contar (activo fijo).
* No se elimina una categoría; se desactiva.
* Las categorías son globales; el stock es por sucursal.
* No hay bitácora.

##### Dependencias

HU-007.

##### Entrega

* **Módulo:** Inventario
* **Presentación:** Revisión 4, sábado 23/01/2027
* **Fecha límite interna:** viernes 22/01/2027
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

#### HU-028 · Productos y stock

##### Historia

**Como** Administrador, **necesito** registrar productos y activos con precio y stock **para** controlar el inventario.

##### Criterios de aceptación

- [ ] Se crean y editan productos con nombre, categoría, precio, stock mínimo opcional y estado.
- [ ] Se registra el stock por sucursal; el Administrador puede ver el consolidado.
- [ ] Se listan y filtran por categoría y estado.
- [ ] Se muestra una alerta cuando un producto de venta baja del stock mínimo.
- [ ] Un producto inactivo no se ofrece para nuevas ventas.

##### Reglas a cuidar

* El stock de un producto de venta no puede quedar negativo en la sucursal activa.
* Los activos fijos se controlan por cantidad y no se venden.
* El precio está en BOB, con dos decimales.
* No se elimina un producto; se desactiva.

##### Dependencias

HU-027.

##### Entrega

* **Módulo:** Inventario
* **Presentación:** Revisión 4, sábado 23/01/2027
* **Fecha límite interna:** viernes 22/01/2027
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

#### HU-029 · Venta de materiales

##### Historia

**Como** Recepcionista, **necesito** vender materiales didácticos y descontar stock, registrando el pago **para** completar la venta.

##### Criterios de aceptación

- [ ] Se seleccionan uno o más productos de venta de la sucursal activa, cantidad y paciente o tutor opcional.
- [ ] Se valida el stock de la sucursal; si no alcanza, se bloquea la venta.
- [ ] Se registra la venta y el pago (HU-021); se descuenta el stock.
- [ ] Se puede anular una venta con motivo: repone el stock y anula el pago.
- [ ] Se listan las ventas por fecha y producto.

##### Reglas a cuidar

* Solo se venden productos de categoría “venta”; los activos fijos no.
* El precio se congela en la venta.
* No se emite factura; el comprobante es HU-022.
* El descuento de stock de la sucursal activa se valida dentro de la transacción para evitar sobreventa con usuarios simultáneos.

##### Dependencias

HU-028 y HU-021.

##### Entrega

* **Módulo:** Inventario
* **Presentación:** Revisión 4, sábado 23/01/2027
* **Fecha límite interna:** viernes 22/01/2027
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

#### HU-030 · Ajuste de inventario

##### Historia

**Como** Administrador, **necesito** ajustar el stock por conteo, rotura o pérdida **para** mantener el inventario real.

##### Criterios de aceptación

- [ ] Se ajusta la cantidad de un producto de la sucursal activa en positivo o negativo.
- [ ] Se exige motivo y observación.
- [ ] Se registra el ajuste y se actualiza el stock de la sucursal.
- [ ] Se listan los ajustes por producto, sucursal y fecha.

##### Reglas a cuidar

* Un ajuste negativo no puede dejar el stock de la sucursal por debajo de cero.
* Solo el Administrador puede ajustar stock.
* El ajuste no cambia el precio del producto.
* No hay bitácora; el ajuste guarda motivo, usuario y fecha.

##### Dependencias

HU-028.

##### Entrega

* **Módulo:** Inventario
* **Presentación:** Revisión 4, sábado 23/01/2027
* **Fecha límite interna:** viernes 22/01/2027
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

**Módulo: Reportes y alertas**

#### HU-031 · Niños por programa grupal

##### Historia

**Como** Administrador, **necesito** ver cuántos niños hay en cada servicio del área Programas Grupales (“sala”) **para** controlar la ocupación.

##### Criterios de aceptación

- [ ] El reporte muestra la cantidad de niños activos por servicio del área Programas Grupales y sucursal; el Administrador puede ver el consolidado.
- [ ] Se filtra por área, servicio, período, sucursal y estado.
- [ ] Se puede abrir la lista de niños del servicio.
- [ ] Se muestra el total general.

##### Reglas a cuidar

* “Sala” es el servicio del área Programas Grupales, no una sala física.
* Se cuentan inscripciones activas en el período.
* No hay límite de cupo.
* Recepción solo ve sus sucursales; el Administrador ve el consolidado. No hay bitácora.

##### Dependencias

HU-003, HU-011 y HU-016.

##### Entrega

* **Módulo:** Reportes y alertas
* **Presentación:** Revisión 4, sábado 23/01/2027
* **Fecha límite interna:** viernes 22/01/2027
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

#### HU-032 · Asistencia del mes

##### Historia

**Como** Administrador, **necesito** ver la asistencia del mes por paciente, servicio y profesional **para** evaluar la operación.

##### Criterios de aceptación

- [ ] El reporte muestra asistidos, faltados y cancelados por mes y sucursal; el Administrador puede ver el consolidado.
- [ ] Se filtra por servicio, profesional, paciente y sucursal.
- [ ] Se muestran totales y porcentajes.

##### Reglas a cuidar

* Se basa en los estados de HU-017.
* Las fechas se manejan en America/La_Paz.
* Recepción solo ve sus sucursales; el Administrador ve el consolidado. No hay bitácora.

##### Dependencias

HU-017 y HU-014.

##### Entrega

* **Módulo:** Reportes y alertas
* **Presentación:** Revisión 4, sábado 23/01/2027
* **Fecha límite interna:** viernes 22/01/2027
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

#### HU-033 · Inscritos del mes

##### Historia

**Como** Administrador, **necesito** ver los niños inscritos en el mes **para** medir la captación.

##### Criterios de aceptación

- [ ] El reporte muestra las inscripciones nuevas del mes por sucursal, con niño, servicio, fecha y precio.
- [ ] Se filtra por servicio, programa y sucursal.
- [ ] Se muestran totales por servicio.

##### Reglas a cuidar

* Se cuenta por fecha de inicio de la inscripción.
* Un niño puede tener más de una inscripción en el mes.
* Recepción solo ve sus sucursales; el Administrador ve el consolidado. No hay bitácora.

##### Dependencias

HU-003 y HU-016.

##### Entrega

* **Módulo:** Reportes y alertas
* **Presentación:** Revisión 4, sábado 23/01/2027
* **Fecha límite interna:** viernes 22/01/2027
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

#### HU-034 · Ingresos diarios y semanales

##### Historia

**Como** Administrador o Recepcionista, **necesito** ver los ingresos diarios y semanales por medio de pago **para** controlar la caja y responder consultas.

##### Criterios de aceptación

- [ ] El reporte diario muestra el total por efectivo y QR, la cantidad de pagos y el detalle con niño, padre, madre, quién pagó, concepto, monto, medio, hora y usuario.
- [ ] El reporte semanal muestra el total por día y por semana, separado por efectivo y QR, con el mismo detalle.
- [ ] Incluye pagos de servicios, actividades y ventas de materiales.
- [ ] Muestra los pagos anulados por separado.
- [ ] Se filtra por sucursal, fecha o semana y medio de pago.
- [ ] Recepción puede imprimir el reporte diario de sus sucursales; el Administrador ve el consolidado.

##### Reglas a cuidar

* No hay cierre de caja diario; es un reporte de consulta, no un cierre.
* Los pagos anulados no suman a los ingresos, pero quedan visibles.
* Montos en BOB, con dos decimales; fechas en America/La_Paz.
* Recepción imprime el reporte diario de sus sucursales; la exportación PDF/Excel es del Administrador (HU-037).

##### Dependencias

HU-004, HU-021, HU-023 y HU-029.

##### Entrega

* **Módulo:** Reportes y alertas
* **Presentación:** Revisión 4, sábado 23/01/2027
* **Fecha límite interna:** viernes 22/01/2027
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

### Revisión 5 · Sábado 06/02/2027

**Módulo: Reportes y alertas**

#### HU-035 · Reporte de ventas

##### Historia

**Como** Administrador, **necesito** ver las ventas de materiales por período **para** controlar la salida de stock y los ingresos.

##### Criterios de aceptación

- [ ] El reporte muestra las ventas por rango de fechas, sucursal, categoría y producto, con cantidad, precio y total; el Administrador puede ver el consolidado.
- [ ] Se filtran las ventas anuladas por separado.
- [ ] Se muestra el total vendido.

##### Reglas a cuidar

* Se basa en HU-029; las ventas anuladas no suman a los totales.
* No se emite factura.
* Recepción solo ve sus sucursales; el Administrador ve el consolidado.
* No hay bitácora.

##### Dependencias

HU-029 y HU-030.

##### Entrega

* **Módulo:** Reportes y alertas
* **Presentación:** Revisión 5, sábado 06/02/2027
* **Fecha límite interna:** viernes 05/02/2027
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

#### HU-036 · Reporte de actividades

##### Historia

**Como** Administrador, **necesito** ver las actividades realizadas, inscritos y montos cobrados **para** evaluar su resultado.

##### Criterios de aceptación

- [ ] El reporte muestra por actividad, fecha y sucursal los participantes, el cupo, el monto cobrado y el estado; el Administrador puede ver el consolidado.
- [ ] Se filtra por estado, fecha y sucursal.
- [ ] Se muestra el total de participantes e ingresos.

##### Reglas a cuidar

* Se basa en HU-024 y HU-025.
* Los pagos anulados no suman a los ingresos.
* Recepción solo ve sus sucursales; el Administrador ve el consolidado.
* No hay bitácora.

##### Dependencias

HU-024 y HU-025.

##### Entrega

* **Módulo:** Reportes y alertas
* **Presentación:** Revisión 5, sábado 06/02/2027
* **Fecha límite interna:** viernes 05/02/2027
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

#### HU-037 · Exportación de reportes

##### Historia

**Como** Administrador, **necesito** exportar los reportes a PDF o Excel **para** compartirlos.

##### Criterios de aceptación

- [ ] Se exportan los reportes de niños por programa, asistencia, inscritos, ingresos, ventas y actividades.
- [ ] La exportación respeta los filtros aplicados, incluida la sucursal o el consolidado del Administrador.
- [ ] El archivo incluye los datos de la empresa y la fecha de generación.
- [ ] Solo el Administrador puede exportar.

##### Reglas a cuidar

* La exportación respeta los permisos, la sucursal seleccionada o el consolidado del Administrador, y no incluye datos que el usuario no puede ver.
* No se incluyen notas clínicas.
* No hay bitácora de exportaciones.

##### Dependencias

HU-031, HU-032, HU-033, HU-034, HU-035 y HU-036.

##### Entrega

* **Módulo:** Reportes y alertas
* **Presentación:** Revisión 5, sábado 06/02/2027
* **Fecha límite interna:** viernes 05/02/2027
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

**Módulo: Pacientes (niños), padres**

#### HU-038 · Ficha del paciente imprimible

##### Historia

**Como** Recepcionista, **necesito** imprimir la ficha del paciente **para** entregarla o archivarla.

##### Criterios de aceptación

- [ ] Se genera un PDF con los datos del niño y los padres, las sucursales donde tiene inscripciones, servicios, horario, alergias y medicamentos (con dosis, frecuencia y observaciones).
- [ ] Se indica si el formulario firmado está adjunto.
- [ ] Se respetan los permisos: Recepción y Administrador; el Profesional solo sus pacientes.
- [ ] Incluye logo y datos de la empresa.

##### Reglas a cuidar

* No se incluyen notas de sesión ni diagnósticos.
* La ficha refleja los datos actuales al momento de imprimir.
* La ficha muestra las sucursales donde tiene inscripciones.
* No hay bitácora.

##### Dependencias

HU-004 y HU-016.

##### Entrega

* **Módulo:** Pacientes (niños), padres
* **Presentación:** Revisión 5, sábado 06/02/2027
* **Fecha límite interna:** viernes 05/02/2027
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

**Módulo: Pagos**

#### HU-039 · Historial de pagos del paciente

##### Historia

**Como** Recepcionista, **necesito** ver el historial de pagos de un paciente **para** responder sobre su saldo.

##### Criterios de aceptación

- [ ] Desde la ficha del paciente se listan los pagos por sucursal, con fecha, concepto, monto, medio y estado; el Administrador puede ver el consolidado.
- [ ] Se muestra el total pagado y el saldo pendiente.
- [ ] Se filtra por sucursal, fecha y estado.
- [ ] Se accede al comprobante (HU-022) y a la anulación (HU-023) según permisos.

##### Reglas a cuidar

* Los pagos anulados quedan visibles.
* No hay caja diaria.
* La vista de profesional no ve pagos; si el usuario tiene otro rol, los ve por ese rol.
* Recepción solo ve sus sucursales; el Administrador ve el consolidado. No hay bitácora.

##### Dependencias

HU-021, HU-022 y HU-023.

##### Entrega

* **Módulo:** Pagos
* **Presentación:** Revisión 5, sábado 06/02/2027
* **Fecha límite interna:** viernes 05/02/2027
* **Stack:** Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind 4 + MySQL 8.4

---

## 6. Pendientes

Preguntas abiertas y supuestos que el cliente debe confirmar antes o durante el desarrollo:

- **Jira:** confirmar la clave real del proyecto (`KAN` en el enlace, “TalitaCumi” en el nombre), el tipo `Story` y la prioridad por defecto.
- **Demo de la Revisión 1:** confirmar si la sucursal principal, los servicios, las tarifas y los profesionales se cargan como datos semilla o si se crearán en vivo. Si se crean en vivo, agregar las historias de alta a la Revisión 1.
- **Sucursales:** confirmar si los pacientes siguen siendo globales y si los servicios y tarifas son globales o por sucursal. El documento asume pacientes globales, servicios globales con tarifas opcionales por sucursal y stock por sucursal.
- **Transferencias entre sucursales (futuro):** cuando se abra la segunda sucursal, se podrá mover stock de activo fijo y materiales de venta entre sucursales, con origen, destino, cantidad, motivo y comprobante. No se incluye en las 5 revisiones actuales.
- **Precios:** confirmar los valores iniciales para 2 y 4 veces por semana. El modelo de tarifas con descripción permite agregarlos sin cambiar el sistema.
- **Parámetros de pago:** confirmar la ventana de alerta por defecto (7 días) y la anticipación del pago individual (por ejemplo, 3 días antes de la última sesión); ambos son configurables.
- **Precios grupales:** confirmar si 750 Bs (estimulación) y 650 Bs (escolares) son mensuales.
- **Pagos parciales:** confirmar si se permiten pagos a cuenta o solo pago total; hoy el módulo contempla ambos.
- **Padres:** confirmar si se exigen ambos padres o si basta uno con teléfono de contacto.
- **Factura:** el sistema no emitirá factura; si el padre pide factura, se elige la tarifa de 100 Bs y el documento se gestiona fuera del sistema.
- **Actividades:** confirmar si además del cupo y el cobro se necesita control de asistencia.
- **Inventario:** confirmar si los activos fijos requieren valorización o depreciación contable; hoy quedan fuera de alcance.
- **Exportaciones:** confirmar si se necesitan PDF y Excel o solo uno de los dos.
- **Notas de sesión:** confirmar que Recepción no debe verlas y que solo las ven el Profesional asignado y el Administrador.
- **IA para documentos:** queda como evolución futura; no se incluye en este backlog.
- **Fecha del 25/12/2026:** si no es hábil, mover la Revisión 2 al 02/01/2027 y ajustar las siguientes.

---

## 7. Siguiente paso opcional

Si el cliente aprueba este backlog, el siguiente paso es el **diseño de la base de datos por módulo**:

- principios y convenciones (varias sucursales, pacientes globales, operaciones por sucursal, turnos sin sala, precios congelados, anulaciones lógicas);
- diagramas entidad-relación por módulo;
- diccionario de tablas y campos;
- migraciones ordenadas por revisión;
- trazabilidad historia → tablas.

**Fin del documento.**

