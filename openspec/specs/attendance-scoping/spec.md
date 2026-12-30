# attendance-scoping Specification

## Purpose

Define el comportamiento de las asistencias dentro del alcance de una `OrganizationUnit`: coherencia de unidad, locations habilitadas por empleado, creación/edición/check-in/check-out y trazabilidad en `activity_log`.

## Requirements

### Requirement: Coherencia de unidad en asistencias
Toda `Attendance` MUST tener `organization_unit_id` obligatorio derivado del `employee`. Al crear una asistencia desde back-office, el sistema MUST validar que `employee.organization_unit_id` coincida con `location.organization_unit_id` y MUST rechazar inconsistencias con `422`. El cliente MUST NOT poder fijar ni modificar `organization_unit_id`.

#### Scenario: Creación coherente
- **WHEN** un `administrator`, `manager` o `supervisor` crea una attendance con un employee y una location de la misma unidad accesible para el actor
- **THEN** el sistema responde `201` y guarda `organization_unit_id` igual al del employee

#### Scenario: Employee y location de distintas unidades
- **WHEN** un actor con acceso a ambas unidades intenta crear una attendance con un employee de la Unidad A y una location de la Unidad B
- **THEN** el sistema responde `422` con error de validación y no crea la asistencia

#### Scenario: Recurso de unidad ajena
- **WHEN** un `manager` o `supervisor` de la Unidad A intenta crear una attendance usando un employee o location de la Unidad B
- **THEN** el sistema responde `403`

#### Scenario: Unidad inmutable en update
- **WHEN** se actualiza una attendance existente
- **THEN** `organization_unit_id`, `employee_id` y `location_id` no cambian

### Requirement: Locations habilitadas del empleado
Las locations disponibles para un empleado SHALL ser únicamente las asignadas mediante el pivot `employee_location`, activas y pertenecientes a la misma `OrganizationUnit` del empleado. El check-in MUST exigir que la location solicitada cumpla esas condiciones.

#### Scenario: Listado de locations del empleado
- **WHEN** un empleado autenticado consulta `GET /api/employees/locations`
- **THEN** el sistema devuelve solo sus locations asignadas, activas y de su misma unidad

#### Scenario: Check-in en location asignada
- **WHEN** un empleado envía `POST /api/employees/attendances/check-in` con una location asignada, activa y de su unidad
- **THEN** el sistema registra la asistencia con la `organization_unit_id` del empleado y responde `201`

#### Scenario: Check-in en location no asignada o ajena
- **WHEN** un empleado intenta check-in usando una location que no está en su pivot, está inactiva o pertenece a otra unidad
- **THEN** el sistema responde `422` con error de validación en `location_id` y no crea la asistencia

### Requirement: Creación, edición y check-in/check-out de asistencias
Back-office SHALL permitir crear y editar attendances según permisos Spatie y alcance de unidad, con edición completa de fechas, coordenadas y notes. El check-in/check-out de autoservicio SHALL seguir disponible para el empleado autenticado. `Attendance` MUST NOT usar soft deletes ni papelera.

#### Scenario: Supervisor edita campos completos
- **WHEN** un `supervisor` de la Unidad A actualiza `check_in`, `check_out`, coordenadas o `notes` de una attendance de su unidad
- **THEN** el sistema persiste los cambios y responde `200`

#### Scenario: Check-out de autoservicio
- **WHEN** un empleado con una asistencia abierta envía `POST /api/employees/attendances/check-out`
- **THEN** el sistema actualiza `check_out` y coordenadas de su asistencia abierta y responde `200`

#### Scenario: Attendance sin soft delete
- **WHEN** se elimina una attendance mediante `DELETE /api/users/attendances/{id}` con permiso `delete-attendances`
- **THEN** el registro se elimina físicamente y no existe columna ni papelera de `deleted_at` para attendances

#### Scenario: Supervisor no elimina
- **WHEN** un `supervisor` intenta eliminar una attendance
- **THEN** el sistema responde `403`

### Requirement: Auditoría de asistencias con causer explícito
Crear o editar una asistencia desde back-office SHALL registrar un evento en `activity_log` con el usuario autenticado como causer. El check-in y check-out de autoservicio SHALL registrar el evento con el empleado autenticado como causer. Los cambios de `organization_unit_id` y demás campos de asistencia MUST incluirse en las opciones de log.

#### Scenario: Auditoría de creación por supervisor
- **WHEN** un `supervisor` crea una attendance
- **THEN** existe una entrada `created` en `activity_log` con el `Attendance` como sujeto y el `User` supervisor como causer

#### Scenario: Auditoría de edición por manager
- **WHEN** un `manager` actualiza una attendance de su unidad
- **THEN** existe una entrada `updated` en `activity_log` con el `User` manager como causer y los atributos modificados

#### Scenario: Auditoría de check-in de empleado
- **WHEN** un empleado realiza check-in
- **THEN** existe una entrada `created` en `activity_log` con el `Attendance` como sujeto y el `Employee` como causer

#### Scenario: Auditoría de check-out de empleado
- **WHEN** un empleado realiza check-out
- **THEN** existe una entrada `updated` en `activity_log` con el `Employee` como causer
