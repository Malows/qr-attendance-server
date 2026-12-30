# model-identifiers Specification

## Purpose

Define la identidad UUID en todos los modelos Eloquent del sistema, incluyendo claves primarias, relaciones foráneas, morphs, integración con Spatie Permission/Activitylog/Passport y el contrato de IDs UUID en la API.

## Requirements

### Requirement: Claves primarias UUIDv7 en todos los modelos
Todos los modelos Eloquent SHALL usar una clave primaria UUIDv7 no incremental generada automáticamente al crear el registro. Esto aplica a `User`, `OrganizationUnit`, `Location`, `Employee`, `Attendance`, `Role`, `Permission`, `Activity` y cualquier modelo futuro.

#### Scenario: Creación de modelos de dominio con UUID
- **WHEN** se crea un `User`, `OrganizationUnit`, `Location`, `Employee` o `Attendance`
- **THEN** su `id` es un UUID válido de versión 7 y no es un entero autoincremental

#### Scenario: Creación de modelos de Spatie y Activitylog con UUID
- **WHEN** se crea un `Role`, un `Permission` o un registro de `activity_log`
- **THEN** su `id` es un UUID válido de versión 7

#### Scenario: Identificadores no incrementales
- **WHEN** se crean dos instancias consecutivas del mismo modelo
- **THEN** ambas tienen `id` UUID distintos y el modelo no usa autoincremento

### Requirement: Relaciones y morphs con UUID
Las claves foráneas, pivotes y columnas morph que referencian modelos SHALL usar UUID en todas las tablas: FKs de dominio, `employee_location`, pivotes y `model_id` de Spatie, `activity_log.subject_id`/`causer_id`, `oauth_auth_codes.user_id`, `oauth_access_tokens.user_id`, `oauth_device_codes.user_id`, `oauth_clients.owner_id` y `sessions.user_id`. Las tablas internas sin modelo Eloquent (`jobs`, `failed_jobs`) conservan sus IDs numéricos.

#### Scenario: Relaciones de dominio
- **WHEN** se crea una `Attendance` asociada a un `Employee` y una `Location`
- **THEN** `employee_id`, `location_id` y `organization_unit_id` almacenan UUID válidos y las relaciones Eloquent resuelven correctamente

#### Scenario: Permisos y roles con usuario UUID
- **WHEN** se asigna un rol y un permiso a un `User` con ID UUID
- **THEN** las filas de `model_has_roles` y `model_has_permissions` referencian el `model_id` UUID y `hasRole`/`hasPermissionTo` funcionan

#### Scenario: Auditoría con sujeto y causer UUID
- **WHEN** se registra una actividad sobre un modelo UUID o con un usuario UUID como causer
- **THEN** `subject_id` y `causer_id` almacenan el UUID correspondiente y la relación morph resuelve el modelo

#### Scenario: Tokens OAuth de usuarios UUID
- **WHEN** un `User` o `Employee` con ID UUID inicia sesión y obtiene tokens
- **THEN** las tablas OAuth almacenan su `user_id` UUID y la autenticación Passport funciona

### Requirement: Contrato de IDs UUID en la API
La API SHALL exponer los identificadores y FKs como strings UUID y aceptar únicamente UUID válidos en parámetros de ruta, filtros y payloads de creación/edición. Los endpoints `restore`/`forceDelete`, DTOs, policies y scopes SHALL usar IDs string UUID, y un UUID de ruta inválido MUST responder `404`.

#### Scenario: Respuestas con IDs UUID string
- **WHEN** un cliente consulta un recurso como `Location`, `User`, `Employee`, `Attendance` u `OrganizationUnit`
- **THEN** el campo `id` y los campos `*_id` de la respuesta son strings UUID válidos

#### Scenario: Validación de IDs en payload
- **WHEN** un cliente envía un `employee_id`, `location_id` u `organization_unit_id` que no es un UUID válido
- **THEN** el sistema responde `422` con error de validación en el campo correspondiente

#### Scenario: Filtros y rutas con UUID
- **WHEN** un cliente filtra por `organization_unit_id` o invoca `restore`/`forceDelete` usando un UUID válido
- **THEN** el filtro/operación procesa el UUID correctamente; con un UUID inválido en la ruta responde `404`

#### Scenario: DTOs y policies con IDs string
- **WHEN** se crea una asistencia desde back-office con IDs UUID
- **THEN** el DTO conserva los IDs como strings y las policies comparan unidades por UUID sin castear a entero

### Requirement: Migraciones UUID sin datos previos
Las migraciones originales SHALL reescribirse para crear todas las claves de modelos como UUID y todas las FKs/morphs referenciadas como UUID, sin migración ni backfill de datos existentes. La instalación limpia con `migrate:fresh` MUST completar correctamente.

#### Scenario: Instalación limpia
- **WHEN** se ejecuta `migrate:fresh` en una base vacía
- **THEN** todas las tablas de modelos se crean con PK UUID y las FKs/morphs UUID sin errores de esquema

#### Scenario: Sin autoincrementales en tablas de modelos
- **WHEN** se inspecciona el esquema de las tablas de modelos y pivotes
- **THEN** ninguna usa `bigIncrements`/`$table->id()` entero como clave primaria o FK de modelo
