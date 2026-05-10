# QR Attendance API Server

**API REST pura** para registro de asistencia mediante QR con OAuth2, PostgreSQL/PostGIS y control de acceso por roles.

> 🎯 **Aplicación Backend-Only**: Esta es una API REST sin frontend. Los clientes (móviles, web, kioscos) se conectan vía HTTP/JSON.

## 📋 Características

- **API REST Pura**: Sin frontend, solo endpoints JSON
- **OAuth2 Password Grant**: Laravel Passport con clientes separados por contexto
- **Dual Context**: Separación completa entre Users (administración) y Employees (auto-servicio)
- **Internacionalización**: Soporte completo es/en con detección automática
- **Roles & Permissions**: Sistema RBAC con 3 niveles (Administrator, Manager, Supervisor)
- **Rate Limiting**: Protección diferenciada por contexto (users: 120/min, employees: 30/min general, 10/min critical operations)
- **Locations**: Gestión de ubicaciones con coordenadas GPS (PostGIS)
- **Employees**: Gestión de empleados con autenticación independiente
- **Attendances**: Check-in/check-out con geolocalización y cálculo de horas
- **Base de datos**: PostgreSQL 15 + PostGIS para datos geoespaciales
- **Arquitectura Limpia**: RouteServiceProvider, guards separados, named routes
- **Testing Completo**: 365+ tests con cobertura completa de funcionalidad

## 🏗️ Stack Tecnológico

- **Backend**: Laravel 13 + PHP 8.4
- **Autenticación**: Laravel Passport (OAuth2)
- **Base de Datos**: PostgreSQL 15 + PostGIS
- **Permisos**: Spatie Laravel Permission
- **Containerización**: Docker + Docker Compose + Nginx

## 🚀 Instalación Rápida con Docker

### Requisitos Previos

- Docker & Docker Compose
- Make (opcional)

### Instalación

```bash
# Con Make
make install

# Sin Make
docker-compose build
docker-compose up -d
sleep 10
docker-compose exec app php artisan migrate
docker-compose exec app php artisan passport:install
docker-compose exec app php artisan passport:client --password --name="Users Client"
docker-compose exec app php artisan passport:client --password --name="Employees Client"
```

### Configuración OAuth (Producción)

Después de la instalación, configurar las siguientes variables de entorno en tu archivo `.env` con los IDs y secrets generados por los comandos `passport:client`:

```bash
PASSPORT_LOGIN_ENDPOINT=https://your-domain.com/oauth/token
PASSPORT_USERS_CLIENT_ID=your_users_client_id
PASSPORT_USERS_CLIENT_SECRET=your_users_client_secret
PASSPORT_EMPLOYEES_CLIENT_ID=your_employees_client_id
PASSPORT_EMPLOYEES_CLIENT_SECRET=your_employees_client_secret
```

Los client IDs y secrets se obtienen al ejecutar los comandos `passport:client --password`.

**API Base URL**: http://localhost:8080/api

## 🔐 Autenticación OAuth2

El sistema implementa **OAuth2 Password Grant** con Laravel Passport, proporcionando **dos contextos de autenticación separados**:

### 1. Users API (`auth:api`)

Para administradores, managers y supervisores. Gestión completa del sistema.

**Base:** `/api/users/*`

### 2. Employees API (`auth:employee`)

Para empleados. Auto-servicio de check-in/check-out únicamente.

**Base:** `/api/employees/*`

### Configuración OAuth

El sistema utiliza **Password Grant clients** para ambos contextos. En producción, las rutas de login realizan requests HTTP internas al endpoint `/oauth/token`:

**Variables de entorno requeridas:**

```bash
# OAuth Clients para Password Grant
PASSPORT_USERS_CLIENT_ID=your_users_client_id
PASSPORT_USERS_CLIENT_SECRET=your_users_client_secret
PASSPORT_EMPLOYEES_CLIENT_ID=your_employees_client_id
PASSPORT_EMPLOYEES_CLIENT_SECRET=your_employees_client_secret

# Endpoint OAuth (normalmente tu dominio)
PASSPORT_LOGIN_ENDPOINT=https://your-domain.com/oauth/token
```

**Configuración en `config/services.php`:**

```php
'passport' => [
    'login_endpoint' => env('PASSPORT_LOGIN_ENDPOINT', config('app.url').'/oauth/token'),
    'users_client_id' => env('PASSPORT_USERS_CLIENT_ID'),
    'users_client_secret' => env('PASSPORT_USERS_CLIENT_SECRET'),
    'employees_client_id' => env('PASSPORT_EMPLOYEES_CLIENT_ID'),
    'employees_client_secret' => env('PASSPORT_EMPLOYEES_CLIENT_SECRET'),
],
```

---

### Registrar usuario (Users)

```bash
POST /api/users/register
Content-Type: application/json

{
  "name": "Juan Perez",
  "email": "juan@example.com",
  "password": "password123",
  "password_confirmation": "password123"
}
```

### Login Usuario

```bash
POST /api/users/login
Content-Type: application/json

{
  "username": "juan@example.com",
  "password": "password123"
}
```

### Login Empleado

```bash
POST /api/employees/login
Content-Type: application/json

{
  "username": "empleado@empresa.com",
  "password": "password123"
}
```

**Respuesta OAuth estándar:**

```json
{
  "user": {...},
  "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9...",
  "refresh_token": "def502004c...",
  "token_type": "Bearer",
  "expires_in": 21600,
  "message": "Login exitoso"
}
```

### Usar el token

```bash
# Para rutas de Users
Authorization: Bearer {user_access_token}

# Para rutas de Employees
Authorization: Bearer {employee_access_token}
```

### Refresh Token

```bash
POST /api/users/refresh
POST /api/employees/refresh
Authorization: Bearer {current_access_token}
```

### Características OAuth

- **Password Grant**: Flujo seguro para aplicaciones confiables
- **Dual Context**: Clientes OAuth separados para Users y Employees
- **Tokens JWT**: Access tokens con firma RSA256
- **Refresh Support**: Renovación de tokens sin re-autenticación
- **Environment Aware**: Usa autenticación directa en testing, OAuth en producción
- **Error Handling**: Mensajes de error traducidos y consistentes
- **Force Password Change**: Soporte para cambio obligatorio de contraseña

## 🌍 Internacionalización (i18n)

El sistema incluye **soporte completo de internacionalización** con español e inglés:

### Idiomas Disponibles

- **Español (es)**: Idioma por defecto
- **English (en)**: Idioma de respaldo

### Características i18n

- **Headers automáticos**: Detecta idioma por `Accept-Language` header
- **Middleware SetLocale**: Cambia idioma per-request
- **Archivos de traducción organizados**:
    - `resources/lang/es/` y `resources/lang/en/`
    - `validation.php`: Mensajes de validación
    - `messages.php`: Mensajes de la aplicación
    - `attributes.php`: Nombres de campos de formulario

### Uso de Traducciones

**En el código:**

```php
// Mensajes de la aplicación
__('messages.login.success')           // "Login exitoso"
__('messages.login.invalid_credentials') // "Credenciales inválidas"

// Validaciones
__('validation.required')             // "El campo :attribute es requerido"

// Atributos de campos
__('attributes.email')                // "correo electrónico"
```

**Headers HTTP:**

```bash
Accept-Language: es-ES,es;q=0.9,en;q=0.8
Accept-Language: en-US,en;q=0.9
```

### Comando de Verificación

Incluye comando personalizado para verificar cobertura de traducciones:

```bash
php artisan translate:check

# Con idioma específico
php artisan translate:check --lang=en

# Con reporte detallado
php artisan translate:check --verbose
```

### Archivos de Traducción

**Mensajes de aplicación** (`messages.php`):

- Login/logout messages
- CRUD operations
- Error messages
- Success confirmations

**Validaciones** (`validation.php`):

- Field validation rules
- Custom validation messages
- Error format strings

**Atributos** (`attributes.php`):

- Form field names
- Model attribute translations
- User-friendly field labels

## 📱 API Endpoints

### Locations

- `GET /api/locations` - Listar locations
- `POST /api/locations` - Crear location
- `GET /api/locations/{id}` - Ver location
- `PUT /api/locations/{id}` - Actualizar location
- `DELETE /api/locations/{id}` - Eliminar location

**Ejemplo:**

```json
{
    "name": "Oficina Central",
    "address": "Av. Principal 123",
    "city": "Ciudad",
    "latitude": -12.0464,
    "longitude": -77.0428,
    "description": "Oficina principal",
    "is_active": true
}
```

### Employees

- `GET /api/employees` - Listar employees (filtros: `?search=&is_active=`)
- `POST /api/employees` - Crear employee
- `GET /api/employees/{id}` - Ver employee
- `PUT /api/employees/{id}` - Actualizar employee
- `DELETE /api/employees/{id}` - Eliminar employee

**Ejemplo:**

```json
{
    "first_name": "Juan",
    "last_name": "Perez",
    "email": "juan.perez@company.com",
    "phone": "+51999999999",
    "employee_code": "EMP-001",
    "hire_date": "2025-01-15",
    "position": "Desarrollador",
    "is_active": true
}
```

### Attendances

- `GET /api/attendances` - Listar attendances (filtros: `?employee_id=&location_id=&date_from=&date_to=`)
- `POST /api/attendances` - Crear attendance manual
- `GET /api/attendances/{id}` - Ver attendance
- `PUT /api/attendances/{id}` - Actualizar attendance
- `DELETE /api/attendances/{id}` - Eliminar attendance
- `POST /api/attendances/check-in` - Check-in automático
- `POST /api/attendances/{id}/check-out` - Check-out automático

**Check-in:**

```json
{
    "employee_id": 1,
    "location_id": 1,
    "check_in_latitude": -12.0464,
    "check_in_longitude": -77.0428
}
```

**Check-out:**

```json
{
    "check_out_latitude": -12.0464,
    "check_out_longitude": -77.0428,
    "notes": "Día completado"
}
```

## 📊 Modelos

### User

- Gestiona Locations y Employees
- OAuth2 con Laravel Passport

### Location

- Ubicaciones con coordenadas GPS
- Relación con Attendances

### Employee

- Información de empleados
- Código único, email, posición, etc.

### Attendance

- Registro de check-in/check-out
- Geolocalización
- Cálculo automático de horas trabajadas

## � Roles & Permisos

El sistema implementa un control de acceso basado en roles (RBAC) con 3 niveles jerárquicos utilizando Spatie Laravel Permission.

### Roles Disponibles

| Rol               | Descripción                                   | Permisos                |
| ----------------- | --------------------------------------------- | ----------------------- |
| **Administrator** | Acceso total al sistema                       | Todos los permisos (47) |
| **Manager**       | Gestión de locations, employees y attendances | 35 permisos             |
| **Supervisor**    | Acceso de solo lectura + operaciones básicas  | 14 permisos             |

### Categorías de Permisos

#### 1. User Management (12 permisos)

- `view-users`, `create-users`, `edit-users`, `delete-users`
- `view-own-profile`, `edit-own-profile`
- `assign-roles`, `revoke-roles`, `view-roles`, `edit-roles`
- `assign-permissions`, `revoke-permissions`

#### 2. Location Management (7 permisos)

- `view-locations`, `view-any-locations`, `create-locations`
- `edit-locations`, `delete-locations`, `restore-locations`, `force-delete-locations`

#### 3. Employee Management (7 permisos)

- `view-employees`, `view-any-employees`, `create-employees`
- `edit-employees`, `delete-employees`, `restore-employees`, `force-delete-employees`

#### 4. Attendance Management (8 permisos)

- `view-attendances`, `view-any-attendances`, `create-attendances`
- `edit-attendances`, `delete-attendances`, `check-in`, `check-out`, `edit-own-attendance`

#### 5. Reports (4 permisos)

- `view-reports`, `export-reports`, `view-analytics`, `export-data`

#### 6. System Administration (9 permisos)

- `manage-system-settings`, `view-audit-logs`, `manage-api-keys`
- `manage-integrations`, `backup-database`, `restore-database`
- `clear-cache`, `view-system-health`, `manage-maintenance-mode`

### Permisos por Rol

#### Administrator (47 permisos)

✅ **Todos los permisos** del sistema

#### Manager (35 permisos)

✅ User Management: `view-users`, `create-users`, `edit-users`, `view-own-profile`, `edit-own-profile`, `view-roles`
✅ Location Management: Todos (7)
✅ Employee Management: Todos (7)
✅ Attendance Management: Todos (8)
✅ Reports: Todos (4)
✅ System: `view-audit-logs`, `clear-cache`, `view-system-health`

❌ No puede: Asignar roles, eliminar usuarios, gestionar configuración del sistema, backups

#### Supervisor (14 permisos)

✅ User Management: `view-own-profile`, `edit-own-profile`
✅ Location Management: `view-locations`, `view-any-locations`
✅ Employee Management: `view-employees`, `view-any-employees`
✅ Attendance Management: `view-attendances`, `view-any-attendances`, `create-attendances`, `check-in`, `check-out`, `edit-own-attendance`
✅ Reports: `view-reports`

❌ No puede: Crear/editar locations o employees, modificar attendances de otros, exportar reportes, administración

### API Endpoints de Roles

**Listar todos los roles**

```bash
GET /api/roles
Authorization: Bearer {token}
```

**Listar todos los permisos**

```bash
GET /api/permissions
Authorization: Bearer {token}
```

**Asignar rol a usuario**

```bash
POST /api/users/{userId}/assign-role
Authorization: Bearer {token}
Content-Type: application/json

{
  "role": "manager"
}
```

**Remover rol de usuario**

```bash
POST /api/users/{userId}/remove-role
Authorization: Bearer {token}
Content-Type: application/json

{
  "role": "supervisor"
}
```

**Sincronizar roles (reemplaza todos los roles)**

```bash
POST /api/users/{userId}/sync-roles
Authorization: Bearer {token}
Content-Type: application/json

{
  "roles": ["manager"]
}
```

**Dar permiso específico a usuario**

```bash
POST /api/users/{userId}/give-permission
Authorization: Bearer {token}
Content-Type: application/json

{
  "permission": "export-reports"
}
```

**Revocar permiso de usuario**

```bash
POST /api/users/{userId}/revoke-permission
Authorization: Bearer {token}
Content-Type: application/json

{
  "permission": "export-reports"
}
```

### Asignación Automática de Roles

- **Registro de nuevos usuarios**: Automáticamente se asigna el rol `supervisor`
- **Seeders**: Crea usuarios de prueba con cada rol:
    - `admin@example.com` / `password` → Administrator
    - `manager@example.com` / `password` → Manager
    - `supervisor@example.com` / `password` → Supervisor

### Verificación de Permisos

Los permisos se verifican en dos niveles:

1. **Políticas (Policies)**: Verifican permisos antes de la lógica de ownership
2. **Middleware**: Protege rutas con `auth:api` middleware

Ejemplo en código:

```php
// En LocationPolicy
public function view(User $user, Location $location): bool
{
    // Primero verifica el permiso
    if (!$user->hasPermissionTo('view-locations')) {
        return false;
    }

    // Luego verifica ownership
    return $user->id === $location->user_id;
}
```

## 🧪 Testing

El proyecto incluye una suite completa de tests con **365+ tests** y cobertura integral:

### Tipos de Tests

**Tests de Funcionalidad (Feature)**:

- `Controllers/`: Tests de endpoints API
- `Console/`: Tests de comandos Artisan
- `Models/`: Tests de relaciones y comportamientos
- `Policies/`: Tests de autorización y permisos

**Tests Unitarios (Unit)**:

- Lógica de negocio aislada
- Helpers y utilidades

### Ejecutar Tests

**Tip**: Use `--parallel` flag for significantly faster test execution by running tests in parallel processes.

```bash
# Todos los tests
make test
# o
php artisan test --parallel

# Tests específicos
php artisan test --parallel --filter="AuthTest"
php artisan test --parallel --filter="employee can login"

# Con cobertura
php artisan test --parallel --coverage

# Solo tests de un directorio
php artisan test --parallel tests/Feature/Controllers/
```

### Configuración de Testing

- **Base de datos**: SQLite en memoria para velocidad
- **OAuth Testing**: Usa autenticación directa en lugar de HTTP requests
- **Environment**: `.env.testing` con configuración optimizada
- **Factories**: Datos de prueba realistas con Faker
- **Seeders**: Datos iniciales para roles y permisos

### Coverage Areas

✅ **Authentication**: Login, logout, refresh tokens, OAuth flows
✅ **Authorization**: Roles, permissions, policies
✅ **CRUD Operations**: Users, employees, locations, attendances  
✅ **Internationalization**: Traducciones, locale switching
✅ **Validation**: Request validation, error messages
✅ **Business Logic**: Attendance calculations, relationships

## 🛠️ Comandos Docker

```bash
make up           # Iniciar
make down         # Detener
make logs         # Ver logs
make shell        # Shell app
make migrate      # Migraciones
make test         # Tests
```

## 🔧 Comandos Artisan

### Administración

**Crear administrador (si no existe ninguno):**

```bash
php artisan admin:create

# Con parámetros
php artisan admin:create --email=admin@company.com --name="Super Admin" --password=securepass123

# Interactivo (solicita datos)
php artisan admin:create
```

### Internacionalización

**Verificar traducciones:**

```bash
php artisan translate:check

# Con idioma específico
php artisan translate:check --lang=en

# Con reporte detallado
php artisan translate:check --verbose
```

### OAuth

**Instalar Passport:**

```bash
php artisan passport:install
php artisan passport:client --password --name="Users Client"
php artisan passport:client --password --name="Employees Client"
```

## 💡 Casos de Uso

1. **App Móvil**: Check-in/out con QR y geolocalización
2. **Panel Web**: Administración y reportes
3. **Kiosko**: Terminal táctil de entrada
4. **Integración**: API REST para sistemas externos

## 🔒 Seguridad

### Autenticación OAuth2

- **Laravel Passport**: Implementación completa OAuth2 server
- **Password Grant Flow**: Para aplicaciones confiables (móviles, SPAs)
- **Dual Context Authentication**: Guards separados para Users y Employees
- **JWT Tokens**: Access tokens firmados con RSA256
- **Refresh Tokens**: Renovación sin re-autenticación
- **Token Expiration**: Access tokens (6 horas), Refresh tokens (15 días)
- **Client Credentials**: Clientes OAuth separados por contexto

### CORS (Cross-Origin Resource Sharing)

El sistema maneja CORS automáticamente para permitir peticiones desde diferentes dominios.

**Configuración por defecto** (Desarrollo):

```bash
# En .env
CORS_ALLOWED_ORIGINS=*
```

**Configuración para producción**:

```bash
# En .env - especificar dominios permitidos separados por comas
CORS_ALLOWED_ORIGINS=https://app.example.com,https://admin.example.com
```

**Headers permitidos**:

- Todos los headers de origen (`*`)
- Authorization, Content-Type, X-Requested-With (exposed)
- Credenciales habilitadas (`supports_credentials: true`)

**Rutas protegidas por CORS**:

- `api/*` - Todas las rutas de la API
- `oauth/*` - Endpoints de autenticación OAuth

**Solución de problemas CORS**:

1. **Verificar configuración**:

    ```bash
    php artisan config:clear
    php artisan cache:clear
    ```

2. **Verificar headers en la respuesta**:
    - `Access-Control-Allow-Origin`
    - `Access-Control-Allow-Methods`
    - `Access-Control-Allow-Headers`

3. **Problemas comunes**:
    - **OPTIONS requests fallando**: Asegúrate de que el servidor responde a preflight requests
    - **Credenciales bloqueadas**: Verifica que `supports_credentials` esté en `true`
    - **Dominio no permitido**: Agrega el dominio a `CORS_ALLOWED_ORIGINS`

4. **Testing CORS**:
    ```bash
    curl -H "Origin: http://localhost:3000" \
         -H "Access-Control-Request-Method: POST" \
         -H "Access-Control-Request-Headers: Content-Type,Authorization" \
         -X OPTIONS \
         http://localhost:8080/api/users/login
    ```

### Control de Acceso

- **Roles & Permisos**: Control de acceso granular con Spatie Permission (47 permisos)
- **3 Niveles de Usuario**: Administrator, Manager, Supervisor
- **Políticas de autorización**: Verificación de permisos + ownership en todas las operaciones
- **API Guards**: Protección con middlewares `auth:api` y `auth:employee`

### Validación y Protección

- **Request Validation**: Validación de datos en todos los endpoints
- **Rate Limiting**: Protección diferenciada por contexto (users: 120/min, employees: 30/min general, 10/min critical operations)
- **Encriptación bcrypt**: Para contraseñas de usuarios y empleados
- **CORS Handling**: Configuración de CORS para aplicaciones frontend
- **Force Password Change**: Flujo de cambio obligatorio de contraseña

### Configuración de Seguridad

- **Environment Aware**: Comportamiento diferente en testing vs producción
- **Error Handling**: Mensajes de error seguros y traducidos
- **SQL Injection Protection**: Uso de Eloquent ORM y prepared statements
- **XSS Protection**: Sanitización automática de inputs

## 📝 Licencia

MIT

# qr-attendance-server
