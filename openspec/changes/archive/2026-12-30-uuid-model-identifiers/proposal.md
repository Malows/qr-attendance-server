# Proposal

## Why

El sistema usa IDs enteros autoincrementales en todos los modelos, incluidas entidades de dominio, Spatie Permission y Activitylog. Eso complica la identificación global, acopla el orden a la secuencia de base de datos y obliga a mantener columnas UUID separadas como `locations.uuid`. Adoptar UUID en todos los modelos con UUIDv7 ordenable unifica la identidad del dominio y prepara la futura rotación de QR basada en UUID.

## What Changes

- **BREAKING**: Todas las tablas de modelos Eloquent pasan a clave primaria UUID: `users`, `organization_units`, `locations`, `employees`, `attendances`, `roles`, `permissions`, `activity_log` y las relaciones/pivotes asociados. El pivote `employee_location` usa PK compuesta `(employee_id, location_id)` con ambas FKs UUID.
- **BREAKING**: Todas las FKs y columnas morph que referencian modelos pasan a UUID: FKs de dominio, pivotes de Spatie, `model_has_roles.model_id` / `model_has_permissions.model_id`, `activity_log.subject_id`/`causer_id`, `oauth_auth_codes.user_id`, `oauth_access_tokens.user_id`, `oauth_device_codes.user_id`, `oauth_clients.owner_id` y `sessions.user_id`.
- Se agrega `HasUuids` (UUIDv7) a `User`, `OrganizationUnit`, `Location`, `Employee` y `Attendance`.
- Se crean `App\Models\Role`, `App\Models\Permission` y `App\Models\Activity` propios con UUID, configurados en `config/permission.php` y `config/activitylog.php`.
- **BREAKING**: `locations.uuid` se renombra a `qr_seed` (columna UUID semilla del QR, campo `qr_seed` en la API). El `id` UUID de `Location` queda independiente de la semilla.
- **BREAKING**: Las validaciones de IDs pasan de `integer` a `uuid`, los DTOs y policies dejan de usar `int`, los endpoints `restore`/`forceDelete` aceptan `string $id` y las respuestas exponen IDs UUID string.
- Se reescriben las migraciones originales con UUID; no hay migración de datos existentes (`migrate:fresh` en desarrollo/tests).
- Se actualizan factories, seeders y la suite de tests para IDs UUID y `qr_seed`.
- Las tablas internas del framework sin modelo Eloquent (`jobs`, `failed_jobs`) conservan sus IDs numéricos.

Fuera de alcance: migración/backfill de datos productivos, implementación de `location-qr-on-demand-rotation` (rotación con gracia, estados de QR y generación asíncrona) y tokens opacos de Passport que ya son strings.

## Capabilities

### New Capabilities

- `model-identifiers`: identidad UUIDv7 para todos los modelos Eloquent, claves primarias, FKs, morphs, integración con Spatie/Activitylog/Passport y contrato de IDs UUID en la API.
- `location-qr-seed`: semilla UUID `qr_seed` separada del ID de `Location`, su generación, uso en el QR y exposición en la API.

### Modified Capabilities

<!-- No existen specs principales en openspec/specs; todas las capacidades de este change son nuevas. -->

## Impact

- Migraciones: reescritura de users, locations, employees, attendances, employee_location, organization_units, permission tables, activity_log, OAuth de Passport y sessions.
- Modelos y configuración: modelos de dominio, modelos propios de Spatie/Activitylog y configuración de ambos paquetes.
- Requests, DTOs, policies, domain scopes, controllers, resources, factories, seeders y tests.
- API: IDs de recursos y parámetros pasan a UUID string; `LocationResource` expone `qr_seed` en lugar de `uuid`.
- Compatibilidad: breaking change total de contrato de IDs; no se preservan datos existentes.
