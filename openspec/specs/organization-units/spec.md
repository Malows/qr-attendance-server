# organization-units Specification

## Purpose

Define la administración de las unidades organizativas que delimitan el alcance multi-tenant del sistema. Cada unidad agrupa usuarios, locations, employees y attendances bajo un ciclo de vida administrado exclusivamente por el rol `administrator`.

## Requirements

### Requirement: Administración exclusiva de unidades organizativas
El sistema SHALL exponer el listado, consulta, creación, edición, baja lógica, restauración y purga de `OrganizationUnit` únicamente al rol `administrator`. Cualquier otro rol MUST recibir `403` en esas operaciones.

#### Scenario: Administrador crea una unidad
- **WHEN** un `administrator` envía `POST /api/users/organization-units` con `name` e `is_active` válidos
- **THEN** el sistema responde `201` con `id`, `name`, `is_active`, `created_at`, `updated_at` y `deleted_at`

#### Scenario: No administrador es rechazado
- **WHEN** un `manager` o `supervisor` intenta listar, crear, editar o eliminar `organization-units`
- **THEN** el sistema responde `403`

#### Scenario: Validación de unidad inválida
- **WHEN** un `administrator` crea o actualiza una unidad sin `name` o con `is_active` no booleano
- **THEN** el sistema responde `422` con los errores de validación correspondientes

### Requirement: Edición y flag administrativo de la unidad
El `administrator` SHALL poder actualizar `name` e `is_active` de una unidad. El valor `is_active` MUST ser un flag administrativo editable solo por el administrador y MUST NOT bloquear el login, el acceso ni la visibilidad de los datos asociados.

#### Scenario: Administrador edita una unidad
- **WHEN** un `administrator` actualiza `name` o `is_active` de una unidad existente
- **THEN** el sistema responde `200` con los valores actualizados y registra la actividad

#### Scenario: Desactivar una unidad no bloquea acceso
- **WHEN** un `administrator` marca una unidad como `is_active = false`
- **THEN** los usuarios existentes de esa unidad conservan su acceso y sus datos siguen siendo consultables según sus permisos

### Requirement: Ciclo de vida, papelera y purga en cascade
La baja de una `OrganizationUnit` SHALL ser lógica (`deleted_at`) y solo visible mediante `trashed=only|with` para `administrator`. La restauración MUST restaurar la unidad, y el `forceDelete` MUST eliminar en cascade los usuarios, locations, employees y attendances asociados.

#### Scenario: Baja lógica y listado normal
- **WHEN** un `administrator` elimina una unidad
- **THEN** la unidad queda con `deleted_at` y no aparece en el listado por defecto

#### Scenario: Papelera y restauración
- **WHEN** un `administrator` consulta `GET /api/users/organization-units?trashed=only` y luego envía `POST /api/users/organization-units/{id}/restore`
- **THEN** ve la unidad eliminada y tras restaurar deja de estar soft-deleted

#### Scenario: Purga en cascade
- **WHEN** un `administrator` envía `DELETE /api/users/organization-units/{id}/force` sobre una unidad con usuarios, locations, employees y attendances
- **THEN** el sistema elimina la unidad y todos los registros asociados

#### Scenario: No administrador no accede a la papelera
- **WHEN** un `manager` o `supervisor` envía `trashed=only`, `trashed=with`, `restore` o `forceDelete`
- **THEN** el sistema responde `403`

### Requirement: Unidad válida para asignaciones
Cuando se asigna `organization_unit_id` a un usuario, location o employee, el sistema SHALL exigir que la unidad exista y no esté soft-deleted. El valor `is_active` MUST NOT impedir la asignación ni el acceso.

#### Scenario: Asignación a unidad eliminada
- **WHEN** se intenta asignar un `organization_unit_id` que no existe o está soft-deleted
- **THEN** el sistema responde `422` con error de validación

#### Scenario: Asignación a unidad inactiva
- **WHEN** un `administrator` asigna una unidad existente con `is_active = false`
- **THEN** el sistema acepta la asignación y no bloquea el acceso por ese motivo
