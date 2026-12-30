# Tasks

## 1. Esquema UUID de dominio y modelos

- [x] 1.1 Reescribir las migraciones de dominio (`users`/`sessions`, `organization_units`, `locations`, `employees`, `employee_location` con PK compuesta UUID, `attendances`) con PK UUID y FKs `foreignUuid` (incluyendo `locations.qr_seed` en lugar de `uuid`); verificar con `php artisan migrate:fresh` en el entorno de testing.
- [x] 1.2 Agregar `HasUuids` a `User`, `OrganizationUnit`, `Location`, `Employee` y `Attendance`, y actualizar factories/seeders y tests de modelos para IDs UUID; verificar con los tests de modelos y factories.
- [x] 1.3 Actualizar la generación y consumo de `qr_seed`: `Location` (generación si está vacío), `LocationFactory`, `LocationObserver`, `ShowLocationQrAction`, `LocationResource` y tests de locations/QR; verificar `LocationTest` y `ShowLocationQrActionTest`.

## 2. UUID en Spatie, Activitylog, Passport y sesiones

- [x] 2.1 Reescribir la migración de Spatie Permission con `roles`/`permissions` UUID y pivotes/FKs UUID, crear `App\Models\Role` y `App\Models\Permission` con `HasUuids` y configurarlos en `config/permission.php`; verificar `RolePermissionTest`, `RoleActionsTest` y tests de modelos/usuarios con roles.
- [x] 2.2 Reescribir `activity_log` con `id` UUID y morphs UUID, crear `App\Models\Activity` con `HasUuids` y configurarlo en `config/activitylog.php`; verificar `ActivityLoggerTest` y tests de actividad de modelos.
- [x] 2.3 Actualizar migraciones OAuth de Passport (`user_id` y `owner` morph) y `sessions.user_id` a UUID; verificar flujos de login/refresh/logout de users y employees passando `AuthContractTest` y `AuthFlowTest`.

## 3. Requests, DTOs, policies, dominio y controllers UUID

- [x] 3.1 Cambiar las validaciones de IDs de modelo de `integer` a `uuid` en FormRequests/traits y actualizar comparaciones y filtros de listado (`HandlesListFilters`, `AuthorizesOrganizationUnitAssignment`, `CheckInRequest`, requests de attendance/users) a strings; verificar con tests de requests y filtros (UUID inválido → `422`).
- [x] 3.2 Actualizar DTOs, domain helpers, queries y policies para IDs string (`CreateAttendanceData`, `AttendanceUnitCoherence`, `ResolveOrganizationUnitForAssignment`, `OrganizationUnitQueryScope`, `BasePolicy`, actions de attendance); verificar con tests unitarios/feature de asistencias, coherencia y scopes.
- [x] 3.3 Cambiar `restore`/`forceDestroy` de controllers a `string $id` y verificar route binding/respuestas con UUID (UUID inválido en ruta → `404`); verificar `LocationTest`, `EmployeeTest`, `UserPolicyTest`, `OrganizationUnitTest` y `OrgScopingTest`.

## 4. Resources, factories, seeders y suite

- [x] 4.1 Actualizar `LocationResource` para exponer `qr_seed` en lugar de `uuid` y revisar resources/contracts para confirmar IDs UUID string; verificar `ResourceContractTest`, `AuthContractTest` y tests de resources.
- [x] 4.2 Actualizar factories/seeders (`LocationFactory`, `EmployeeLocationSeeder`, `DatabaseSeeder`, `RolePermissionSeeder`, `CreateAdminCommand`) para operar con UUIDs sin asumir IDs enteros; verificar tests de seeders, factories y `CreateAdminCommandTest`.
- [x] 4.3 Reemplazar en la suite de tests los IDs enteros/`toBeInt`/payloads numéricos por UUID y cubrir explícitamente UUIDv7 de modelos, FKs/morphs, Spatie/Activitylog/Passport y validación de UUID inválido; verificar ejecución de los suites afectados.

## 5. Integración y validación final

- [x] 5.1 Revisar que no queden `$table->id()`, `bigIncrements`, `foreignId` ni casts/validaciones `integer` aplicados a IDs de modelos en migraciones y código; verificar con búsqueda y revisión de esquema.
- [x] 5.2 Ejecutar la suite completa `docker compose exec -T app php artisan test --compact` (y cobertura si aplica), `phpstan analyse --memory-limit=512M` y `pint --test`; corregir regresiones hasta dejar todo en verde.
- [x] 5.3 Verificar explícitamente los criterios de las specs (`model-identifiers` y `location-qr-seed`) con los tests de integración y `migrate:fresh` en una base limpia.

## Workflow follow-up

- Archivar el change una vez implementado y con suite/phpstan/pint en verde.
- Revisar/archivar `org-units-scoping` pendiente antes o durante el cierre de este change.
- Luego continuar con `location-qr-on-demand-rotation` sobre la base UUID.
