# Correspondencia entre el informe TESLA y el código

Este archivo permite documentar el Capítulo III sin confundir diseño con pruebas aprobadas. La presencia de código no sustituye la evidencia de ejecución en el equipo final.

| Requisito | Desarrollo en el repositorio | Prueba / evidencia sugerida |
|---|---|---|
| RF-01 rutas y filtros | `api.php?op=routes/departures`, buscador | CP-01/02, pantalla de salidas |
| RF-02 horarios y tarifas | `departures`, `departureRow` | CP-02 y SQL tabla departures |
| RF-03 disponibilidad | `seatList`, `departure_seats`, `active_occupancy` | CP-04, pantalla de asientos |
| RF-04 reserva web | `createReservation` transacción InnoDB | CP-03, reserva generada |
| RF-05 consulta/cancelación | `lookup`, `cancelReserve` | CP-05/23 |
| RF-06 medio de pago | reserva CASH/BANK_QR; configurable banco | CP-07; QR bancario requiere cuenta |
| RF-07 comprobante | `issueTicket`, `ticket.php`, `qr.php`, `verify.php` | CP-09, QR y boleto impreso |
| RF-08 sesión | `login`, `me`, `logout`, `staff` | CP-06/10 |
| RF-09 mantenimiento catálogo | `admin_route`, `admin_vehicle`, `admin_departure`, `admin_tariff` | CP-13/28 |
| RF-10 habilitación de plaza | `admin_seat` | CP-04/13 |
| RF-11 venta sin reserva web | `directSale` | CP-08/20 |
| RF-12 panel reservas | `staff_reservations` | CP-05, búsqueda por estado |
| RF-13 pago autorizado | `confirmPayment`, `payments` | CP-09/22/24 |
| RF-14 usuarios y roles | tabla users, `admin_user`, acceso por rol | CP-10/26 |
| RF-15 reportes | `summary` rol ADMIN/CLERK | CP-25 |
| RF-16 vencimiento | `expirePending` y proceso periódico | CP-14/23/24 |
| RF-17 exclusividad/idempotencia | `seatLock`, `active_occupancy`, `idempotency` | CP-11/12/20 |
| RF-18 eventos | `audit_events`, `event` | CP-22 |
| RF-19 validaciones | `need`, `money`, `positiveId`, control de sesión | CP-16/19/27 |
| RF-20 respaldos | volumen DB y comandos `mariadb-dump` | CP-15; comprobar recuperación manual |

## Historias HU-01…12

- HU-01 → rutas/búsqueda/asientos; HU-02 → reserva transaccional; HU-03 → consulta/cancelación; HU-04 → medio de pago y documento.
- HU-05 → login/logout; HU-06 → catálogo inicial; HU-07 → habilitar asiento; HU-08 → venta directa; HU-09 → confirmar pago.
- HU-10 → admin de cuentas; HU-11 → reportes; HU-12 → caducidad y auditoría.

## Alcances que NO deben presentarse como obtenidos automáticamente

- Integración financiera automática ni QR bancario comercial: requiere entidad financiera, autorización y procedimientos.
- Facturación fiscal electrónica, devolución bancaria, notificaciones SMS/correo y aplicación móvil nativa.
- Alta disponibilidad, auditoría de seguridad independiente o rendimiento cuantificado: requiere medirlos en infraestructura seleccionada.
- Pruebas CP-01…CP-28 aprobadas: deben correrse con la BD instalada y registrar resultados reales.
