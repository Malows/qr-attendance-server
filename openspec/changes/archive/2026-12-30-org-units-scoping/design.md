# Design

## Context

Ver `proposal.md - Why` y las specs de este change para el comportamiento esperado. El proyecto es Laravel 13 con Passport, Spatie Permission (`guard_name = 'api'`, `teams = false`) y Spatie Activitylog v5. Hoy la visibilidad y autorización se basan en `user_id` mediante `VisibleToUser` y `BasePolicy::owns/canAccessResource`; no existe `OrganizationUnit`. La suite actual tiene 513 tests verdes y migra con SQLite en memoria.

## Goals / Non-Goals

**Goals:**

- Introducir `OrganizationUnit` como límite de aislamiento en modelos, policies, consultas y endpoints.
- Mantener una única fuente de verdad para la visibilidad (`scopeVisible`) y para la autorización (policies).
- Soportar el contrato acordado de perfil, administración de usuarios, papelera, filtros y auditoría.
- Mantener compatibilidad con las convenciones actuales: Actions, Queries, FormRequests, Resources y tests Pest.

**Non-Goals:**

- Gestionar asignaciones/horarios/recurrencia (se hará en un change separado).
- Implementar pivots N:M `User`/`Employee` ↔ `OrganizationUnit` ni activar `permission.teams`.
- Cambiar el modelo append-only/auditoría PWA de asistencias o agregar `SoftDeletes` a `Attendance`.
- Migrar/backfillear datos productivos existentes.

## Decisions

### Esquema y cascada

- Nueva migración crea `organization_units` (`id`, `name`, `is_active` default `true`, timestamps, `deleted_at`) y luego agrega `organization_unit_id` a `users` (nullable, `nullOnDelete` no aplica porque se acordó cascade), `locations`, `employees` y `attendances` (NOT NULL), todas con `cascadeOnDelete()` e índice.
- Se usa una migración nueva con creación de tabla antes de las FK; no se reescriben migraciones históricas. Al no haber datos existentes no se requiere backfill; en una base con datos esta migración fallaría por los NOT NULL, lo cual es esperado por el supuesto del change.
- `OrganizationUnit` usa `SoftDeletes`, `LogsActivity`, `hasMany` a users/locations/employees/attendances, `$fillable = ['name', 'is_active']` y cast booleano de `is_active`.
- `User`, `Location`, `Employee` y `Attendance` agregan `organizationUnit()` `belongsTo`, `organization_unit_id` en `$fillable` y en las opciones de Activitylog.

### Visibilidad y policies

- `VisibleToUser::scopeVisible(Builder $query, User $user, ?int $organizationUnitId = null)`:
  - `administrator`: sin filtro devuelve todo; con filtro `where(organization_unit_id, $filter)`.
  - `manager`/`supervisor`: fuerza `where(organization_unit_id, $user->organization_unit_id)`; si el usuario no tiene unidad devuelve `whereRaw('1 = 0')`.
  - Cualquier otro usuario: `whereRaw('1 = 0')`.
- Se elimina el override `applyManagerVisibility` de `Attendance`; `User` incorpora `VisibleToUser`; los listados (`ListUserLocationsAction`, `EmployeesQuery`, `UserAttendancesQuery`, `UserQuery`) usan `visible($user, $organizationUnitId)`.
- `BasePolicy` reemplaza `owns()` por un helper de pertenencia a unidad: admin siempre accede; el resto requiere permiso Spatie y `$user->organization_unit_id !== null && $user->organization_unit_id === $resource->organization_unit_id`.
- `restore` y `forceDelete` de todas las policies verifican `isAdministrator()`. Se quita la autoedición de `UserPolicy` (el perfil propio tiene ruta dedicada).

### Roles, permisos y seeders

- `RolePermissionSeeder` deja de retornar temprano y usa `syncPermissions` para `administrator`, `manager` y `supervisor`, de modo que cada ejecución deja la matriz exacta.
- Matriz: `administrator` todos los permisos; `manager` supervisor + CRUD locations/employees; `supervisor` `view-locations`, `view-employees`, `view-attendances`, `create-attendances`, `edit-attendances`, `check-in-attendance`, `check-out-attendance` (sin `delete-attendances`); ambos con `view-users`/org-units ausentes.
- El seeder agrega los permisos `view-organization-units`, `create-organization-units`, `edit-organization-units`, `delete-organization-units` solo al administrador.

### Usuarios, autenticación y perfil

- Se elimina la ruta `POST /api/users/auth/register` y el endpoint asociado; los tests de auth se actualizan para esperar ruta inexistente. El alta queda en `admin:create` y en el CRUD `/api/users/users`.
- `AuthController` expone `GET /api/users/auth/profile` y `PUT /api/users/auth/profile`; `UpdateProfileRequest` valida solo `name` y `email`. La contraseña continúa por `POST /api/users/auth/update-password`.
- Se elimina `GET /api/users/auth/me` y su ruta. `CorsTest` ya usa `/api/users/auth/profile`.
- `StoreRequest`/`UpdateRequest` de usuarios validan `role` y `organization_unit_id`; `UpdateUserAction` sincroniza roles y permite modificar cualquier campo al admin. La regla “non-admin requiere unidad existente no soft-deleted” se valida en los FormRequests (con `Rule::exists` que excluye `deleted_at`), manteniendo al administrador con unidad nullable.
- `User` sigue teniendo `isAdministrator()`, `isManager()` y se agrega `isSupervisor()`.

### OrganizationUnit API

- Rutas bajo `routes/users.php`: `Route::apiResource('organization-units', OrganizationUnitController::class)` dentro de `auth:api`, más `POST organization-units/{id}/restore` y `DELETE organization-units/{id}/force` con policies admin-only. Se sigue el patrón de `UserController::restore/forceDestroy` (`withTrashed()->findOrFail`).
- Requests con validación de `name`/`is_active` y parámetro `trashed`; Resource con campos acordados.
- Se agregan Actions equivalentes a las de `User` (list/show/create/update/delete/restore/forceDelete) y Factory.

### Papelera y filtros de listado

- Los FormRequests de listado validan `organization_unit_id` y `trashed` (`in:only,with`). En `authorize`/reglas se rechaza con `403` si un no-admin envía `trashed` o una unidad distinta a la propia; nunca se silencia el intento.
- Las Queries/Actions aplican `onlyTrashed`/`withTrashed` solo cuando el actor es admin y el parámetro está presente; por defecto se mantiene el scope normal de `SoftDeletes`.
- Se agregan endpoints restore/force para locations y employees, siguiendo el patrón de users; `Attendance` no tiene esas rutas.

### Attendance y pivot `employee_location`

- `CreateAttendanceAction`/back-office carga `employee` y `location`, valida que ambos existan, que la unidad coincida y que el actor tenga alcance suficiente en el FormRequest/policy, y persiste `organization_unit_id` derivado del employee.
- `UpdateAttendanceAction` recibe el usuario actor (para causer y chequeo de permisos), solo permite editar campos presentes y no modifica `employee_id`, `location_id` ni `organization_unit_id`. El supervisor puede editar todos los campos válidos.
- `CheckInRequest` valida `location_id` con una regla que exige pertenencia al pivot `employee_location`, `is_active = true` y misma `organization_unit_id` que el empleado autenticado; `ListEmployeeLocationsAction` usa la relación `locations()` del employee filtrando activas y unidad. `CheckInAction` repite la validación de unidad/pivot como defensa en profundidad antes de crear la asistencia con la unidad derivada.
- `CheckOutAction` mantiene la lógica actual; ambas acciones de autoservicio quedan envueltas con causer `Employee`.

### Causer y Activitylog

- Spatie Activitylog resuelve el causer con el guard por defecto (`web`), por lo que en API con guards `api`/`employee` puede quedar nulo aunque el evento se registre. Se usa `CauserResolver::withCauser($actor, ...)` (o `Activity::defaultCauser` acotado) para envolver creación/edición/check-in/check-out de asistencias con el causer correcto: `User` en back-office y `Employee` en autoservicio.
- Los modelos mantienen `logOnly(...)` incluyendo `organization_unit_id`, y se agregan tests que verifican `subject`, `event` y `causer` en `activity_log`.

### Factories y datos de prueba

- Se agrega `OrganizationUnitFactory`; `UserFactory`, `LocationFactory`, `EmployeeFactory` y `AttendanceFactory` se ajustan para producir registros con unidades coherentes. `AttendanceFactory` debe derivar employee/location de la misma unidad para no violar la regla de creación.
- `DatabaseSeeder` crea una unidad de ejemplo y asigna manager/supervisor/test user de forma coherente; el admin queda con unidad nula. `admin:create` no cambia.
- Tests existentes basados en `user_id`, arrays exactos de fillable y matriz vieja de supervisor se actualizan; se agregan tests de aceptación de las cuatro capabilities.

## Risks / Trade-offs

- **Cascade destructivo en forceDelete de OrganizationUnit** → es una acción admin poco común y acordada; se documenta y se prueba explícitamente. El cascade de BD no dispara eventos Eloquent de los hijos; el log del `OrganizationUnit` sí se registra.
- **Migración NOT NULL sobre datos existentes** → el change asume entorno limpio; si se despliega sobre datos reales habrá que crear un backfill o migración en dos pasos.
- **Tests existentes numerosos y acoplados a ownership** → se actualizarán factories/seeders y tests de forma incremental; se ejecuta la suite completa antes de cerrar.
- **Causer nulo con guards múltiples** → se resuelve explícitamente en acciones y se cubre con tests de `activity_log`.
- **Filtros de papelera repetidos en varios FormRequests** → se centraliza la validación en traits/helpers para evitar divergencias entre users, locations, employees y organization-units.
- **Unidad soft-deleted con datos vivos** → acceso no se bloquea por decisión de diseño; la asignación nueva se valida contra unidades no eliminadas.

## Migration Plan

1. Ejecutar migraciones nuevas en entorno limpio (`php artisan migrate`).
2. Ejecutar `RolePermissionSeeder` (idempotente) para crear permisos de organization-units y sincronizar roles.
3. Actualizar configuración/seed de datos de desarrollo si aplica (`DatabaseSeeder`).
4. Rollback: `php artisan migrate:rollback` revierte columnas/tabla; en producción con datos el rollback requiere respaldo y coordinación por las FK.

## Open Questions

No quedan preguntas abiertas que cambien specs, enfoque o tareas de este change. La gestión de asignaciones/horarios/recurrencia queda explícitamente para otro change.
