# Tasks

## 1. Esquema y modelos base de organización

- [ ] 1.1 Crear la migración de `organization_units` y las columnas `organization_unit_id` en `users` (nullable), `locations`, `employees` y `attendances` (NOT NULL), con FK `cascadeOnDelete()` e índices; verificar con `php artisan migrate:fresh` en el entorno de testing.
- [ ] 1.2 Crear el modelo `OrganizationUnit` (fillable, casts, `SoftDeletes`, `LogsActivity`, relaciones `hasMany`) y agregar `belongsTo(OrganizationUnit::class)`, `organization_unit_id` en fillable y en las opciones de Activitylog de `User`, `Location`, `Employee` y `Attendance`; verificar con tests de modelos actualizados.
- [ ] 1.3 Crear `OrganizationUnitFactory` y actualizar `UserFactory`, `LocationFactory`, `EmployeeFactory`, `AttendanceFactory` y `DatabaseSeeder` para generar unidades coherentes; verificar que los tests de modelos/factories creen registros válidos y que `AttendanceFactory` use employee y location de la misma unidad.

## 2. Roles, permisos, visibilidad y policies

- [ ] 2.1 Actualizar `RolePermissionSeeder`: quitar el `return` temprano, usar `syncPermissions`, agregar permisos de organization-units solo al administrador y dejar la matriz acordada para manager/supervisor; verificar con tests de reseed idempotente y de permisos por rol.
- [ ] 2.2 Implementar `User::isSupervisor()` y rehacer `VisibleToUser::scopeVisible(User $user, ?int $organizationUnitId = null)` con la lógica admin/manager/supervisor/unidad nula; incorporar el trait en `User`, eliminar el override de `Attendance` y aplicar/difundir el scope en `ListUserLocationsAction`, `EmployeesQuery`, `UserAttendancesQuery` y `UserQuery`; verificar con tests de visibilidad por rol, filtro por unidad y actor sin unidad.
- [ ] 2.3 Refactorizar `BasePolicy` y las policies de `Location`, `Employee`, `Attendance` y `User`: permiso + misma unidad, admin global, `restore`/`forceDelete` solo admin, edición completa de `Attendance` para supervisor y eliminación de la autoedición en `UserPolicy`; verificar con tests de policies cross-unit y matriz de acciones permitidas/denegadas.

## 3. API de OrganizationUnit, papelera, filtros y resources

- [ ] 3.1 Implementar `OrganizationUnitPolicy`, controller, requests, actions, resource y rutas `/api/users/organization-units` (CRUD, restore/forceDelete, filtro `trashed`); verificar con tests de CRUD admin, validación, `403` para no-admin, soft delete/restore, cascade en forceDelete y `is_active` sin bloqueo de acceso.
- [ ] 3.2 Agregar validación de `organization_unit_id` y `trashed=only|with` en los listados de users/locations/employees/attendances, con `403` para no-admin y `422` para valores inválidos; agregar acciones y endpoints admin-only de restore/forceDelete para locations y employees; verificar con tests de filtros, papelera, restauración y purga.
- [ ] 3.3 Exponer `organization_unit_id` en `UserResource`, `EmployeeResource`, `LocationResource` y `AttendanceResource`, crear `OrganizationUnitResource` con los campos acordados y actualizar tests de contrato de resources y auth; verificar con `ResourceContractTest` y `AuthContractTest` actualizados.

## 4. Usuarios, autenticación y perfil

- [ ] 4.1 Ocultar el registro público: eliminar la ruta `POST /api/users/auth/register` y su endpoint/asociados no usados, actualizando tests de auth para esperar ruta inexistente; verificar que login, refresh, logout y update-password sigan pasando.
- [ ] 4.2 Reemplazar `GET /api/users/auth/me` por `GET/PUT /api/users/auth/profile`, con `UpdateProfileRequest` de lista blanca `name`/`email` y conservando `update-password`; verificar con tests de perfil propio, campos protegidos ignorados, contratos y CORS.
- [ ] 4.3 Implementar en el CRUD admin de usuarios la validación de `role` y `organization_unit_id` (admin nullable; manager/supervisor con unidad existente y no soft-deleted), la sincronización de roles en `UpdateUserAction` y la invariante en acciones de asignación de roles; verificar creación de admin sin unidad, rechazo de no-admin sin unidad, edición completa por admin y `403` para no-admin.
- [ ] 4.4 Verificar que `admin:create` sigue creando el primer administrador con `organization_unit_id = null` y que los endpoints de roles/permisos existentes siguen funcionando; ejecutar `CreateAdminCommandTest` y `RolePermissionTest`.

## 5. Asistencias, pivot de locations y auditoría

- [ ] 5.1 Aplicar coherencia de unidad en creación/edición de attendances: derivar `organization_unit_id` del employee, validar coincidencia con location (`422` si difiere), rechazar recursos fuera del alcance del actor (`403`) y mantener la unidad inmutable en updates; verificar con tests de aceptación de coherencia y alcance admin/manager/supervisor.
- [ ] 5.2 Restringir las locations del empleado y el check-in al pivot `employee_location` activo y de la misma unidad en `ListEmployeeLocationsAction`, `CheckInRequest` y `CheckInAction`; verificar con tests de listado permitido/denegado y check-in en locations asignadas, inactivas, no asignadas y de otra unidad.
- [ ] 5.3 Confirmar la edición completa de attendances para supervisor (todos los campos válidos) y la denegación de `delete-attendances`, manteniendo `DELETE` físico para manager/admin; verificar con tests de permisos y edición.
- [ ] 5.4 Garantizar causer explícito en `activity_log` al crear/editar attendances desde back-office (`User`) y en check-in/check-out de autoservicio (`Employee`), incluyendo `organization_unit_id` en la auditoría; verificar con tests de `activity_log` (subject, event y causer) para supervisor, manager y empleado.

## 6. Integración y validación final

- [ ] 6.1 Revisar y actualizar los tests existentes que aún asuman ownership por `user_id`, arrays exactos de fillable, `/auth/me`, `/auth/register` o la matriz vieja de permisos; verificar con búsqueda de referencias obsoletas y ejecución de los suites afectados.
- [ ] 6.2 Ejecutar la suite completa en el contenedor con `docker compose exec -T app php artisan test --compact` y corregir regresiones hasta dejar todos los tests en verde.
- [ ] 6.3 Verificar explícitamente los cinco criterios de aceptación del change (cross-unit, supervisor, manager, alcance/papelera/auditoría del administrator y coherencia de Attendance) ejecutando los tests dedicados y comprobando los registros de `activity_log`.

## Workflow follow-up

- Crear la rama `feat/org-units-scoping` antes de iniciar la implementación, si no existe.
- Archivar el change una vez implementado, con la suite completa en verde y los criterios de aceptación verificados.
- Diseñar la gestión de asignaciones y horarios/recurrencia en un change separado.
