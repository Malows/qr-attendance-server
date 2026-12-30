# location-qr-seed Specification

## Purpose

Define la semilla UUID `qr_seed` de una `Location` como dato separado de su ID primario, usada para generar y servir la imagen QR actual y expuesta como `qr_seed` en la API.

## Requirements

### Requirement: Semilla QR en locations
La tabla `locations` SHALL reemplazar la columna `uuid` por `qr_seed` de tipo UUID. Al crear una `Location`, el sistema MUST generar un `qr_seed` UUID si no se proporciona y MUST conservarlo si se envía explícitamente. El `qr_seed` MUST ser distinto del `id` UUID del modelo y no MUST cambiar al actualizar la location.

#### Scenario: Generación automática de qr_seed
- **WHEN** se crea una `Location` sin `qr_seed`
- **THEN** la location queda con un `qr_seed` UUID válido, distinto de su `id`

#### Scenario: Conservar qr_seed explícito
- **WHEN** se crea o actualiza una `Location` con un `qr_seed` UUID explícito
- **THEN** el sistema conserva ese `qr_seed` en la respuesta y en la base

#### Scenario: Actualización no cambia la semilla
- **WHEN** se actualiza el nombre o la dirección de una `Location`
- **THEN** su `qr_seed` permanece igual

### Requirement: Generación y servicio del QR con qr_seed
La generación síncrona vigente del PNG y su entrega por el endpoint de QR SHALL usar `qr_seed` como contenido de la semilla y como identificador del archivo `qrs/{qr_seed}.png`. La desaparición de `locations.uuid` MUST NOT romper el flujo actual de crear, guardar y servir el PNG.

#### Scenario: Crear location genera imagen con qr_seed
- **WHEN** se crea una `Location` por API
- **THEN** se genera el archivo `qrs/{qr_seed}.png` en el disco público y la location guarda `qrcode_path`/`qrcode_url`

#### Scenario: Servir QR existente
- **WHEN** un usuario autorizado solicita `GET /api/users/locations/{location}/qr` con un PNG existente
- **THEN** el sistema devuelve la imagen correspondiente a `qrs/{qr_seed}.png` o a `qrcode_path`

#### Scenario: Semilla sin imagen
- **WHEN** no existe el archivo PNG para el `qr_seed` de la location
- **THEN** el endpoint de QR responde `404` con `QrCodeNotFoundException`

### Requirement: Contrato API de qr_seed
Los recursos de `Location` SHALL exponer `qr_seed` como string UUID y MUST dejar de exponer el campo `uuid`. Los factories, tests y consumidores del contrato deben usar `qr_seed`.

#### Scenario: Respuesta de location expone qr_seed
- **WHEN** un cliente consulta el listado o detalle de una `Location`
- **THEN** la respuesta incluye `qr_seed` UUID y no incluye `uuid`

#### Scenario: Factory genera qr_seed
- **WHEN** se crea una `Location` mediante factory
- **THEN** el modelo tiene `id` UUID y `qr_seed` UUID distintos y válidos
