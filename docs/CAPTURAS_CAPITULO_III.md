# Guía de capturas del sistema para Capítulo III

Captura solo resultados **reales**, obtenidos tras ejecutar Docker y las pruebas. Para capturas de usuarios, utiliza personas ficticias y oculta números de documento, teléfonos, tokens privados y contraseñas.

1. **Entorno:** terminal `docker compose ps` con servicios `web` y `db` operativos; `GET /api.php?op=health` mostrando MariaDB.
2. **Estructura de código:** carpetas `public`, `src`, `sql`, `bin` y `tests` en VS Code; fragmentos relevantes de `createReservation`, `paymentConfirmed` y `issueTicket`.
3. **Base de datos:** phpMyAdmin opcional o consola MariaDB con `SHOW TABLES`; tablas `routes`, `departures`, `active_occupancy`, `reservations`, `payments`, `tickets` y claves del archivo `schema.sql`.
4. **Consulta:** portada web, formulario con origen/destino/fecha y tarjetas de resultados.
5. **Disponibilidad:** mapa de asientos, leyenda Libre/Reservado/Vendido/No habilitado; mismo asiento antes y después de crear reserva.
6. **Reserva:** confirmación de reserva y fecha de vencimiento, pero oculta el token privado.
7. **Consulta/cancelación:** reserva pendiente y resultado después de cancelar.
8. **Autenticación:** login administrador y boletería, con datos privados ocultos.
9. **Venta de boletería:** formulario, opción efectivo, referencia y confirmación de recepción, resultado final.
10. **Pago QR:** solo captura un QR de cobro real cuando la entidad lo haya proporcionado. No lo presentes como cobro procesado automáticamente.
11. **Boleto digital:** versión imprimible con QR de validación. Nunca publicar token de verificación real activo junto con información de viajeros.
12. **Validación del boleto:** pantalla de QR válido, primer uso registrado y rechazo del segundo uso.
13. **Administración:** crear ruta/vehículo/salida y cambiar tarifa; bloqueo de plaza.
14. **Control de acceso:** mostrar un rechazo 403 al intentar operar como boletería con privilegio de administrador.
15. **Reportes:** resumen del turno y global, con saldos de ensayo claramente indicados.
16. **Pruebas:** salida completa de `python tests/run_smoke.py` con fecha; CP-11 dos sesiones simultáneas; CP-20 reversión; CP-15 respaldo/restauración; CP-17 navegación teclado; CP-18 móvil y escritorio.
17. **Gestión Scrum:** capturas reales de ramas/commits, tablero, registro de incidencias y actividades completadas si existen (no inventarlas).

### Relación con el Word

En **Capítulo II** corresponde mantener diagramas, modelos, requisitos, historias, arquitectura y planificación de pruebas. En **Capítulo III** van las fotos auténticas de interfaz, código, BD, endpoints, tickets y resultados de la ejecución.
