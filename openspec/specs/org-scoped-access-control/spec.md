# org-scoped-access-control Specification

## Purpose

Define el control de acceso multi-tenant basado en `OrganizationUnit`, la matriz de roles y permisos con Spatie, la visibilidad de los listados y las reglas administrativas de papelera y auditoría.

## Requirements

### Requirement: Matriz de permisos y alcance por rol
El sistema SHALL aplicar la matriz: `administrator` alcance global y todos los permisos; `manager` alcance de su unidad con CRUD de locations/employees y gestión completa de attendances; `supervisor` alcance de su unidad con lectura de locations/employees y creación/edición completa de attendances y check-in/check-out. Ninguno de los dos últimos MUST acceder a users, organization-units, papelera, restore ni forceDelete.

#### Scenario: Manager opera su unidad
- **WHEN** un `manager` de la Unidad A crea, edita o elimina una location o employee de la Unidad A, o gestiona una attendance de un empleado y location de la Unidad A
- **THEN** el sistema permite la operación según su permiso Spatie

#### Scenario: Supervisor crea y edita attendances
- **WHEN** un `supervisor` de la Unidad A crea o edita una attendance de la Unidad A enviando fechas, coordenadas y notes
- **THEN** el sistema permite la edición completa de los campos válidos

#### Scenario: Supervisor no elimina attendances ni administra usuarios
- **WHEN** un `supervisor` intenta eliminar una attendance o acceder al CRUD de users u organization-units
- **THEN** el sistema responde `403`

#### Scenario: Manager no administra usuarios ni unidades
- **WHEN** un `manager` intenta acceder al CRUD de users u organization-units o ejecutar restore/forceDelete
- **THEN** el sistema responde `403`

### Requirement: Aislamiento por unidad en listados y recursos
El sistema SHALL filtrar locations, employees, attendances y users por la `organization_unit_id` del actor cuando el rol es `manager` o `supervisor`. El `administrator` MUST ver todos los registros salvo filtro explícito por unidad. Un actor sin unidad MUST obtener listados vacíos y `403` al operar recursos.

#### Scenario: Listados aislados entre unidades
- **WHEN** un `manager` o `supervisor` de la Unidad A lista locations, employees o attendances
- **THEN** el sistema devuelve solo registros de la Unidad A y no muestra los de la Unidad B

#### Scenario: Acceso directo cross-unit
- **WHEN** un `manager` o `supervisor` de la Unidad A consulta, edita o elimina un recurso de la Unidad B por ID
- **THEN** el sistema responde `403`

#### Scenario: Administrador con filtro opcional
- **WHEN** un `administrator` lista recursos con `organization_unit_id` de la Unidad B
- **THEN** el sistema devuelve solo registros de la Unidad B; sin filtro devuelve los de todas las unidades

#### Scenario: Actor sin unidad
- **WHEN** un usuario no administrador con `organization_unit_id = null` lista o accede a un recurso
- **THEN** sus listados quedan vacíos y el acceso directo responde `403`

### Requirement: Filtros de consulta y parámetros de papelera
Los listados SHALL aceptar `organization_unit_id` y `trashed=only|with`. Solo el `administrator` MAY usar `trashed`; un no-admin que lo envíe MUST recibir `403`. Un `organization_unit_id` distinto a la unidad propia para no-admin MUST recibir `403`. Valores inválidos de `trashed` MUST responder `422`.

#### Scenario: Papelera solo para administrador
- **WHEN** un `administrator` lista usuarios, locations, employees u organization-units con `trashed=only` o `trashed=with`
- **THEN** el sistema incluye los registros soft-deleted según el valor solicitado

#### Scenario: No administrador intenta ver papelera
- **WHEN** un `manager` o `supervisor` envía `trashed=only` o `trashed=with` en un listado
- **THEN** el sistema responde `403`

#### Scenario: Valor de trashed inválido
- **WHEN** un `administrator` envía `trashed=deleted` o otro valor distinto de `only` y `with`
- **THEN** el sistema responde `422` con error de validación

#### Scenario: Filtro de unidad ajeno para no administrador
- **WHEN** un `manager` o `supervisor` de la Unidad A envía `organization_unit_id` de la Unidad B
- **THEN** el sistema responde `403`; si omite el filtro o envía el de su unidad, se fuerza su propia unidad

### Requirement: Restauración y purga exclusivas del administrador
El sistema SHALL exponer `POST /api/users/{recurso}/{id}/restore` y `DELETE /api/users/{recurso}/{id}/force` para users, locations, employees y organization-units solo a `administrator`. `Attendance` MUST quedar excluida por ser append-only. Los no-admin MUST recibir `403`.

#### Scenario: Administrador restaura un registro
- **WHEN** un `administrator` restaura una location, employee, user u organization-unit soft-deleted
- **THEN** el sistema limpia `deleted_at`, responde `200` y registra la restauración en `activity_log`

#### Scenario: Administrador purga un registro
- **WHEN** un `administrator` fuerza la eliminación de un registro soportado
- **THEN** el sistema elimina el registro, responde `200` y registra el evento en `activity_log`

#### Scenario: No administrador intenta restaurar o purgar
- **WHEN** un `manager` o `supervisor` envía una solicitud de restore o forceDelete
- **THEN** el sistema responde `403`

#### Scenario: Attendance sin papelera
- **WHEN** se intenta invocar restore o forceDelete sobre una attendance
- **THEN** el sistema no expone esa operación

### Requirement: Asignación de unidad al crear y actualizar recursos
Al crear locations o employees, el `administrator` MUST indicar una `organization_unit_id` válida y no soft-deleted; el `manager` MUST heredar su propia unidad y recibir `403` si intenta imponer otra. En actualizaciones de locations, employees y attendances, `organization_unit_id` MUST ser inmutable para todos los roles. El administrador MAY reasignar la unidad de un `User`.

#### Scenario: Manager crea un recurso en su unidad
- **WHEN** un `manager` de la Unidad A crea una location o employee sin especificar unidad
- **THEN** el sistema asigna la Unidad A y responde `201`

#### Scenario: Manager intenta crear en otra unidad
- **WHEN** un `manager` de la Unidad A envía `organization_unit_id` de la Unidad B al crear una location o employee
- **THEN** el sistema responde `403`

#### Scenario: Administrador debe indicar unidad
- **WHEN** un `administrator` crea una location o employee sin `organization_unit_id` o con una unidad inexistente/soft-deleted
- **THEN** el sistema responde `422` con error de validación

#### Scenario: Unidad inmutable en recursos operativos
- **WHEN** un `administrator` intenta cambiar `organization_unit_id` en el update de una location, employee o attendance
- **THEN** el sistema no modifica la unidad del registro

#### Scenario: Administrador reasigna un usuario
- **WHEN** un `administrator` actualiza `organization_unit_id` de un usuario existente
- **THEN** el sistema guarda la nueva unidad y aplica el nuevo alcance en sus accesos

### Requirement: Seeder de roles y permisos idempotente
El seeder de roles y permisos SHALL crear los roles `administrator`, `manager` y `supervisor` y sincronizar sus permisos en cada ejecución. Una nueva ejecución MUST actualizar los permisos existentes sin dejar permisos obsoletos.

#### Scenario: Reseed actualiza permisos del supervisor
- **WHEN** se ejecuta el seeder sobre una base donde el supervisor tenía `delete-attendances`
- **THEN** el rol queda con la matriz vigente definida y sin permisos obsoletos

#### Scenario: Administrador conserva todos los permisos
- **WHEN** se ejecuta el seeder
- **THEN** el rol `administrator` queda con todos los permisos del sistema

### Requirement: Auditoría de acciones administrativas
Las operaciones de creación, edición, baja lógica, restauración y purga sobre `OrganizationUnit`, `User`, `Location` y `Employee` SHALL registrarse en `activity_log`. Los eventos de `Attendance` se especifican en la capacidad `attendance-scoping`.

#### Scenario: Edición auditada
- **WHEN** se actualiza una location, employee, user u organization-unit
- **THEN** existe un registro en `activity_log` con el sujeto afectado y el evento correspondiente

#### Scenario: Restauración auditada
- **WHEN** un `administrator` restaura un registro soft-deleted
- **THEN** existe un registro en `activity_log` del sujeto restaurado
