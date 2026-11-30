# API TESLA (PHP 8.3 + MariaDB) — v1

La ruta efectiva de la entrega es `GET|POST /api.php?op=nombre`, con JSON UTF-8. Funciona por conexión de servidor a MariaDB. En una futura API REST con rutas `/api/v1` se podrá añadir un router sin modificar el modelo de datos. En esta versión los nombres de operación son contratos efectivos (no ejemplos falsos).

## Operaciones públicas

| Método | `op` | Parámetros / cuerpo | Respuesta |
|---|---|---|---|
| GET | `health` | ninguno | `{ok, service, database, time}` |
| GET | `config` | ninguno | habilitación QR bancario y vencimiento de reserva |
| GET | `routes` | ninguno | rutas activas |
| GET | `vehicles` | ninguno | vehículos activos (catálogo público mínimo) |
| GET | `departures` | `date`, `origin`, `destination` opcionales | salidas futuras y plazas |
| GET | `seats` | `departure_id` | asientos y sus estados |
| POST | `reserve` | `departure_id,seat,passenger,contact,document?,method` + cabecera `Idempotency-Key` | código, token privado y vencimiento |
| GET | `reservation` | `code,token` | reserva del titular, y URL de boleto cuando confirmado |
| POST | `cancel` | `code,token` | cambio de estado y liberación de plaza |
| GET | `verify_ticket` | `code,token` | validez, usado y ruta; **sin datos personales** |
| POST | `login` | `username,password` | perfil + CSRF |
| GET | `me` | cookie de sesión | perfil y CSRF |

`method`: `CASH` o `BANK_QR`; si no existe código bancario de comercio configurado en `.env`, `BANK_QR` es rechazado para nuevas reservas. La validación externa del banco queda a cargo del personal. El QR de **boleto** es otro proceso.

### Ejemplo de reserva

```
POST /api.php?op=reserve
Content-Type: application/json
Idempotency-Key: 9d3fd5b9-b07f-4f70-a70d-1e93dcae0001

{"departure_id":1,"seat":1,"passenger":"Persona de ejemplo","contact":"demo@example.test","method":"CASH"}
```

La respuesta `201 Created` incluye `code`, `access_token`, `status`, `expires_at`, `amount`; usa estos valores para consultar. Guarda el token en privado. Un reintento con la misma clave no crea otra reserva, pero por seguridad no vuelve a entregar el token privado.

## Operaciones protegidas de boletería

Requieren sesión obtenida con `login`; para operaciones POST agregar cabecera `X-CSRF-Token` entregada por `login`/`me`.

| Método | `op` | Cuerpo/resultado |
|---|---|---|
| POST | `logout` | cierra sesión e invalida cookies |
| GET | `staff_reservations` | últimas 200 reservas, filtro `status` opcional |
| GET | `report` | en boletería: **cobros del propio operador en el día**; admin: global |
| POST | `confirm` | `code,method,amount,reference,verified:true` + Idempotency-Key; confirma cobro manual |
| POST | `sell` | `departure_id,seat,passenger,contact,method,reference,verified:true` + Idempotency-Key |
| POST | `use_ticket` | `code,token`; verifica y registra uso **una sola vez** |

`verified:true` es declaración del empleado de que revisó el cobro, **no evidencia de conciliación bancaria automática**. En producción se requiere controles y procedimientos de autorización adicionales.

## Operaciones exclusivas del administrador

| Método | `op` | Cuerpo |
|---|---|---|
| POST | `admin_route` | `origin,destination` |
| POST | `admin_vehicle` | `label,plate,capacity` |
| POST | `admin_departure` | `route_id,vehicle_id,departure_at,price` |
| POST | `admin_seat` | `departure_id,seat,enabled` (boolean) |
| POST | `admin_tariff` | `departure_id,price` |
| POST | `admin_user` | `full_name,username,password,role` (`ADMIN`,`CLERK`) |
| GET | `admin_catalog` | rutas, vehículos y salidas con estado |
| PATCH | `admin_edit` | `entity` (`route`, `vehicle`, `departure`, `user`), `id`, `active` o `status`; protege operaciones vigentes |
| GET | `admin_users` | cuentas, roles y estado (sin hashes) |
| GET | `admin_audit` | auditoría de acciones |

## Errores principales

- `400` datos no válidos; `401` sin autenticación; `403` sin autorización o CSRF inválido.
- `404` recurso no encontrado, token de reserva/QR incorrecto.
- `409` asiento ocupado, venta ya utilizada, clave de idempotencia reutilizada con datos distintos, restricciones SQL.
- `422` medio QR no habilitado u otra regla de dominio.
- `429` intentos repetidos de login.
- `500` error interno sin detalles sensibles; buscar detalles en logs de servidor.

## Seguridad importante

Cookies de sesión HTTP-only y SameSite=Lax; TLS en internet; contraseñas mediante `password_hash`; consultas PDO parametrizadas; PK de ocupación por salida/asiento; operaciones de cobro y reserva transaccionales; secretos generados y excluidos de Git. En configuración pública usar `APP_URL` con HTTPS, no alojar `.env` ni la base en directorio público y gestionar respaldos fuera del servidor.
