# Design

## Context

Ver `proposal.md - Why` y las specs `model-identifiers` y `location-qr-seed`. Hoy todos los modelos usan IDs bigint autoincrementales y `locations.uuid` es una columna UUID separada usada como semilla del QR. Laravel 13 incluye `HasUuids` con generación de UUIDv7 (`Str::uuid7()`) y `HasUniqueStringIds`, que configura `keyType = string`, `incrementing = false` y resolución de route binding invalidando UUID inválidos (`ModelNotFoundException`). La suite base tiene 529 tests.

## Goals / Non-Goals

**Goals:**

- Unificar la identidad de todos los modelos Eloquent en UUIDv7, incluyendo Spatie Permission y Activitylog.
- Reescribir el esquema limpio con PK/FK/morph UUID y mantener el comportamiento funcional existente.
- Renombrar la semilla QR a `qr_seed` y actualizar el contrato de `Location` sin mezclar el rediseño de rotación de QR.

**Non-Goals:**

- Migrar/backfillear datos productivos existentes; el cambio asume `migrate:fresh`.
- Implementar `location-qr-on-demand-rotation` (estados de QR, gracia, cola asíncrona).
- Cambiar IDs internos de tablas de framework sin modelo Eloquent (`jobs`, `failed_jobs`) ni tokens opacos de Passport (`char(80)`).

## Decisions

### Estrategia de UUID

- Los modelos de dominio usan `HasUuids` (UUIDv7) directamente: `User`, `OrganizationUnit`, `Location`, `Employee`, `Attendance`.
- Se crean modelos propios `App\Models\Role` y `App\Models\Permission` que extienden las clases de Spatie Permission y usan `HasUuids`; se configuran en `config/permission.php` (`models.role`, `models.permission`). Se mantiene la tabla de roles/permissions con ID UUID y los pivotes `role_has_permissions`, `model_has_roles`, `model_has_permissions` con `foreignUuid`/`uuid`.
- Se crea `App\Models\Activity` extendiendo `Spatie\Activitylog\Models\Activity` con `HasUuids` y se configura `config/activitylog.php` -> `activity_model`. `activity_log.id` pasa a UUID y `subject_id`/`causer_id` a `nullableUuidMorphs`.
- `qr_seed` se genera automáticamente con `HasUuids::uniqueIds()` (UUIDv7) cuando la location no lo trae; es independiente del `id` y se conserva si se envía explícitamente.

### Migraciones reescritas

- Se modifican las migraciones existentes para usar `$table->uuid('id')->primary()` y `foreignUuid(...)` en lugar de `$table->id()` y `foreignId(...)`. Esto aplica a `users`, `organization_units`, `locations`, `employees`, `attendances`, tablas de Spatie, `activity_log`, migraciones OAuth de Passport y `sessions.user_id`. El pivote `employee_location` usa PK compuesta `(employee_id, location_id)` con FKs UUID, sin `id` autoincremental.
- En Passport: `oauth_auth_codes.user_id`, `oauth_access_tokens.user_id`, `oauth_device_codes.user_id` pasan a `foreignUuid`; `oauth_clients.owner` pasa a `nullableUuidMorphs`; `oauth_clients.id` ya es UUID y las PK de tokens/códigos siguen siendo strings opacos. `sessions.user_id` pasa a `foreignUuid`.
- No se crea migración de transición ni backfill: se corre `migrate:fresh` en desarrollo y los tests usan `DatabaseMigrations` en SQLite en memoria. Rollback equivalente a recrear la base.
- `locations.uuid` se renombra a `locations.qr_seed` (`uuid`), manteniendo la generación si está vacío (ahora en el modelo/factory) y actualizando `LocationObserver`, `ShowLocationQrAction`, `LocationResource`, `LocationFactory` y tests. `LocationObserver` sigue generando el PNG síncronamente en este change; su paso a cola queda para `location-qr-on-demand-rotation`.

### Contrato de aplicación

- **Validación:** todas las reglas `integer` de IDs de modelo pasan a `uuid`, y los filtros `organization_unit_id`/`employee_id`/`location_id` aceptan UUID; valores no-UUID responden `422`. `Rule::exists` y `Rule::unique` se mantienen con columnas UUID.
- **Route binding y controllers:** `HasUuids` invalida UUID malformados con 404; los métodos `restore`/`forceDestroy` de controllers usan `string $id` en lugar de `int $id`.
- **DTOs/policies/scopes:** `CreateAttendanceData` usa `string $employeeId`/`string $locationId`; `BasePolicy::canAccessResource/belongsToSameOrganizationUnit`, `OrganizationUnitQueryScope`, `VisibleToUser`, `AppliesOrganizationUnitFilters`, `AttendanceUnitCoherence`, `ResolveOrganizationUnitForAssignment` y `HandlesListFilters` usan `?string`/comparación de UUID strings sin casts a `(int)`.
- **Resources:** los `id` y `*_id` se serializan como strings UUID; `LocationResource` expone `qr_seed` y elimina `uuid`.
- **Activitylog:** el causer se sigue resolviendo con `ActivityCauser`; `ActivityLogger` y eventos de modelos usan UUID en subject/causer automáticamente.
- **Tests/factories:** los factories no definen `id` (HasUuids lo genera); los tests que esperan IDs enteros o usan IDs numéricos inventados se actualizan a UUID/strings, incluyendo `AttendanceDataTest`, `UserTest`, `AttendanceTest`, `LocationTest` y tests de QR.

## Risks / Trade-offs

- [Breaking change de contrato API] → es intencional; se actualizan resources/tests y Scramble documenta strings UUID.
- [Paquetes Spatie/Activitylog con modelos propios] → se cubren con tests de asignación de roles/permisos, `Role::findByName`, actividad con subject/causer UUID; si alguna firma interna de Spatie asume int, se ajusta el modelo/config antes de continuar.
- [Passport con `user_id` UUID] → se actualizan migraciones OAuth y se cubren flujos de login/refresh/logout de users y employees.
- [SQLite en tests vs PostgreSQL/MySQL] → `DatabaseMigrations` recrea tablas; se valida `migrate:fresh` y toda la suite.
- [Pérdida de datos por reescritura de migraciones] → asumido entorno limpio; no ejecutar en una base con datos productivos sin backfill.
- [`locations.qr_seed` y futura rotación] → se conserva la semilla actual y el QR síncrono; el change de rotación reemplazará el flujo por `location_qr_codes` UUID y generación en cola.

## Migration Plan

1. En entorno limpio (o base de desarrollo descartable), ejecutar `php artisan migrate:fresh --seed` para crear el esquema UUID.
2. Ejecutar `php artisan passport:install` si se regeneran clientes OAuth locales; verificar `CreateAdminCommand`/seeders con IDs UUID.
3. Ejecutar la suite completa y `phpstan`/`pint`.
4. Rollback: no aplica migración incremental de datos; restaurar base desde cero con `migrate:fresh`.

## Open Questions

No quedan preguntas abiertas que cambien specs, enfoque o tareas. El rediseño de QR con rotación/cola se resolverá en `location-qr-on-demand-rotation`.
