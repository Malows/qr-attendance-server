# user-management Specification

## Purpose

Define cómo el administrador gestiona los usuarios del sistema y cómo cada usuario autenticado administra su propio perfil. Incluye la creación de administradores sin unidad, la asignación obligatoria de unidad a roles no-admin y el cierre del registro público.

## Requirements

### Requirement: Gestión de usuarios exclusiva del administrador
El sistema SHALL permitir listar, consultar, crear, actualizar, eliminar, restaurar y purgar usuarios únicamente al rol `administrator`. `manager`, `supervisor` y usuarios sin rol MUST recibir `403` al intentar operar sobre el CRUD administrativo de usuarios, incluso sobre su propio ID.

#### Scenario: Administrador lista y consulta usuarios
- **WHEN** un `administrator` envía `GET /api/users/users` o `GET /api/users/users/{id}`
- **THEN** el sistema responde `200` con los usuarios y sus datos, incluidos `organization_unit_id` y roles

#### Scenario: No administrador es rechazado
- **WHEN** un `manager`, `supervisor` o usuario regular envía una operación al CRUD `/api/users/users`
- **THEN** el sistema responde `403`

#### Scenario: Administrador edita cualquier dato de un usuario
- **WHEN** un `administrator` envía `PUT /api/users/users/{id}` con cambios de `name`, `email`, `password`, `force_password_change`, `role` u `organization_unit_id`
- **THEN** el sistema aplica todos los cambios válidos y responde `200` con el usuario actualizado

### Requirement: Reglas de rol y unidad en usuarios administrados
Al crear o actualizar un usuario, el `administrator` SHALL poder asignar los roles `administrator`, `manager` o `supervisor`. Un `administrator` MAY tener `organization_unit_id = null`; un `manager` o `supervisor` MUST tener una unidad existente y no soft-deleted.

#### Scenario: Crear administrador sin unidad
- **WHEN** un `administrator` crea un usuario con rol `administrator` y sin `organization_unit_id`
- **THEN** el sistema crea el usuario con unidad nula y responde `201`

#### Scenario: Crear manager o supervisor con unidad
- **WHEN** un `administrator` crea un usuario con rol `manager` o `supervisor` y una `organization_unit_id` válida
- **THEN** el sistema crea el usuario asociado a esa unidad y responde `201`

#### Scenario: Rechazar rol no-admin sin unidad
- **WHEN** un `administrator` intenta crear o actualizar un usuario con rol `manager` o `supervisor` sin `organization_unit_id`
- **THEN** el sistema responde `422` con error de validación

#### Scenario: Reasignar unidad de usuario
- **WHEN** un `administrator` actualiza `organization_unit_id` de un usuario existente a otra unidad válida
- **THEN** el sistema guarda la nueva unidad y el alcance del usuario cambia en consecuencia

### Requirement: Registro público oculto
El endpoint público de registro de usuarios MUST NOT estar expuesto. La creación de cuentas MUST realizarse únicamente mediante el CRUD administrativo o el comando de consola de creación del primer administrador.

#### Scenario: Intento de registro público
- **WHEN** un cliente envía `POST /api/users/auth/register`
- **THEN** el sistema no crea ningún usuario y responde con error de ruta inexistente

#### Scenario: Primer administrador por consola
- **WHEN** se ejecuta el comando de creación del primer administrador sin administradores existentes
- **THEN** el sistema crea el usuario con rol `administrator` y `organization_unit_id = null`

### Requirement: Perfil propio del usuario autenticado
El sistema SHALL exponer `GET /api/users/auth/profile` y `PUT /api/users/auth/profile` al usuario autenticado. La actualización de perfil MUST aceptar únicamente `name` y `email`; el resto de los campos, incluidos `organization_unit_id`, rol y `force_password_change`, MUST ignorarse y no modificarse desde esa ruta. La contraseña se sigue gestionando por `POST /api/users/auth/update-password`.

#### Scenario: Consultar perfil propio
- **WHEN** un usuario autenticado envía `GET /api/users/auth/profile`
- **THEN** el sistema responde `200` con sus datos de usuario

#### Scenario: Actualizar nombre y email propios
- **WHEN** un usuario autenticado envía `PUT /api/users/auth/profile` con `name` y `email` válidos
- **THEN** el sistema actualiza solo esos campos y responde `200`

#### Scenario: Intentar cambiar campos protegidos desde el perfil
- **WHEN** un usuario autenticado envía `PUT /api/users/auth/profile` con `name` válido e incluyendo `organization_unit_id`, `role` o `force_password_change`
- **THEN** el sistema actualiza solo `name` y responde `200` sin modificar los campos protegidos

#### Scenario: Ruta /me reemplazada
- **WHEN** un cliente envía `GET /api/users/auth/me`
- **THEN** el sistema responde con error de ruta inexistente
