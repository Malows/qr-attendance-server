# Proposal

## Why

El servidor gestiona locations, employees, attendances y usuarios sin un límite de organización real: las policies y consultas se basan en `user_id` y los supervisores no tienen un alcance operativo útil. Necesitamos aislamiento multi-tenant mediante `OrganizationUnit` para que cada unidad solo acceda a sus datos, el `administrator` conserve alcance global y la papelera, y los roles `manager` y `supervisor` puedan operar dentro de su unidad sin filtrar información de otras.

## What Changes

- **BREAKING**: Se crea la entidad `OrganizationUnit` (`name`, `is_active`, timestamps, soft deletes) con CRUD completo administrado solo por `administrator`.
- **BREAKING**: Se agrega `organization_unit_id` a `users` (nullable para `administrator`) y de forma obligatoria a `locations`, `employees` y `attendances`, con FK `cascadeOnDelete()`.
- **BREAKING**: Se agregan filtros `organization_unit_id` y `trashed=only|with` en listados; `trashed`, restore y forceDelete quedan reservados al administrador.
- Se centraliza la visibilidad en `scopeVisible(User, ?int $organizationUnitId = null)` por `organization_unit_id`; manager y supervisor quedan limitados a su unidad.
- Se ajustan las policies para validar permiso Spatie + pertenencia a la misma unidad, con `restore` y `forceDelete` exclusivos del administrador.
- Se redefine la matriz de permisos: `administrator` global con CRUD de usuarios y unidades; `manager` con CRUD de locations/employees y gestión completa de attendances de su unidad; `supervisor` con lectura de locations/employees y creación/edición completa de attendances y check-in/check-out de su unidad, sin eliminar asistencias ni acceder a users/organization-units.
- **BREAKING**: Se oculta `POST /api/users/auth/register`; los usuarios se crean desde el CRUD administrado. El perfil propio pasa a `GET/PUT /api/users/auth/profile` con lista blanca `name`/`email`; se conserva `update-password`.
- **BREAKING**: El `PUT/PATCH /api/users/users/{id}` queda exclusivo del administrador y permite editar todos los datos del usuario, incluidos rol y `organization_unit_id`.
- Se garantiza coherencia de unidad en asistencias: la unidad se deriva de `employee` y se rechaza si no coincide con la de `location`. Las locations disponibles del empleado son solo las asignadas por el pivot `employee_location`, activas y de su misma unidad.
- Se agregan endpoints admin-only de restore y forceDelete para locations, employees y organization-units, y se mantiene `Attendance` sin `SoftDeletes` por ser append-only.
- Se asegura auditoría en `activity_log` para creación, edición y check-in/check-out de asistencias, con causer explícito (usuario o empleado autenticado).
- Se actualizan factories, seeders (idempotente con `syncPermissions`) y tests para el nuevo contrato.

Fuera de alcance: pivots N:M de `User`/`Employee` a múltiples `OrganizationUnit`, `teams` de Spatie, gestión de asignaciones/horarios/recurrencia, cambios append-only/auditoría PWA de asistencias, rotación de QR, seats, suscripciones, Mercado Pago o ARCA.

## Capabilities

### New Capabilities

- `organization-units`: alta, edición, baja lógica, restauración, purga en cascade y ciclo administrativo de `OrganizationUnit`, incluyendo su filtro y papelera.
- `user-management`: administración de usuarios por el administrador, creación de administrators sin unidad, ocultamiento del registro público y perfil propio con lista blanca.
- `org-scoped-access-control`: matriz de roles/permisos, aislamiento por `organization_unit_id`, filtros de listado, política de papelera y auditoría de acciones.
- `attendance-scoping`: coherencia de unidad en asistencias, locations disponibles del empleado por pivot, check-in/check-out y edición de asistencias dentro de la unidad.

### Modified Capabilities

<!-- No existen specs previas en el proyecto; todas las capacidades son nuevas. -->

## Impact

- Modelos: `OrganizationUnit` nuevo; `User`, `Location`, `Employee`, `Attendance`, `VisibleToUser` y policies.
- Migraciones: nueva tabla `organization_units` y columnas `organization_unit_id` con FKs e índices.
- API: rutas de organization-units, profile, restore/forceDelete, filtros de listados y cambios en requests/controllers/actions/resources.
- Seguridad y auditoría: Spatie Permission (guard `api`), policies, `activity_log` con causer explícito y bloqueo de parámetros de papelera.
- Datos y pruebas: factories, seeders, `OrganizationUnitFactory`, tests de aceptación y actualización de la suite existente (513 tests baseline).
