# TESLA Pasajes Potosí — sistema web PHP + MariaDB

Código fuente de TESLA para **ejecución local real** con PHP 8.3, Apache, MariaDB/InnoDB, HTML, CSS y JavaScript. Las rutas iniciales son registros de **demostración**: no constituyen una oferta pública de una empresa real. El sistema incluye API, usuarios, reservas, ventas y boletos con QR de autenticidad verificable. No almacena datos bancarios ni procesa automáticamente pagos con una entidad financiera.

## Cambio de prueba realizado desde ChatGPT

En la rama `mejora/primera-prueba-chatgpt` se incorporaron tres mejoras fáciles de verificar: un aviso visible de **demostración académica** en la portada, un enlace accesible **Saltar al contenido principal** (visible al pulsar Tab) y el estilo visual de ambos elementos. No se modificaron los flujos de reservas, pagos, base de datos ni QR. Para ver el aviso en la web, la rama debe integrarse y la aplicación debe volver a desplegarse o reconstruirse localmente.

## Diseño de portada (capturas TESLA, noviembre 2026)

La portada pública se rediseñó para acercarse a las **capturas de referencia facilitadas por el propietario**: encabezado blanco con insignia de bus, portada fotográfica, turquesa oscuro y dorado, buscador de cuatro campos, tarjetas claras de destinos, franja de prestaciones y sección para empresas. El nuevo estilo está aislado en `public/assets/tesla-home.css` y se carga solamente desde `public/index.php`.

- La fotografía de la cabecera es **ilustrativa** (Rupesh Prazapati, [Pexels: Bus Transport on the Mountain Road](https://www.pexels.com/photo/bus-transport-on-the-mountain-road-12711538/), licencia Pexels). Se carga desde un servidor externo, por lo que sin conexión a internet se verá el fondo de color, no la foto. No se presenta como fotografía real de Potosí ni de una flota propia de TESLA.
- Las cinco tarjetas muestran destinos de ejemplo; el frontend **desactiva «Ver salidas»** cuando la ruta aún no existe en MariaDB. Las duraciones orientativas son textos visuales de referencia y **no constituyen horarios confirmados**.
- El selector de pasajeros muestra solamente **1**, porque la API de reserva actual opera con un asiento por reserva. No simula selección múltiple todavía.
- Todos los formularios existentes (búsqueda, reserva, consulta, boletería, administración y QR) conservan sus identificadores para seguir trabajando con el backend actual.
- Para ver los cambios después de fusionar en `main` y ejecutar la app localmente: `git pull origin main` y `docker compose up -d --build`; después abrir `http://localhost:8080` y recargar con Ctrl+F5. **No usar `docker compose down -v`**, que borra la BD persistente.

**Validación previa a la integración:** comprobación estática de IDs únicos, enlaces internos, sintaxis de JavaScript, presencia de formularios originales y balance de llaves CSS. La visualización real y las reservas HTTP deben comprobarse en navegador con Docker; no se declaran pruebas funcionales realizadas sin ejecutarlas.

## 1. Instalarlo en tu computadora (Windows / Linux / macOS)

**Requisitos:** Docker Desktop en ejecución, Python 3 para generar el archivo de configuración y un navegador. En Windows, puedes ejecutar estos comandos desde **PowerShell**, situado en la carpeta que contiene `docker-compose.yml`:

```powershell
python bin/create_env.py
# guarda las claves que aparecen; se generan de manera aleatoria

docker compose up -d --build

docker compose ps
```

Abre **http://localhost:8080**. Los dos servicios deben aparecer operativos: `db` y `web`. El contenedor web espera a MariaDB, crea tablas e inserta rutas y salidas de demostración y dos cuentas iniciales. No debes ejecutar manualmente `sql/schema.sql`.

**Las credenciales de administración y boletería** aparecen en pantalla al ejecutar `python bin/create_env.py`. No se incluyen contraseñas operativas dentro del ZIP. Se guardan en `.env` local y se deben mantener privadas.

Si `python` no se reconoce en Windows, usa `py bin/create_env.py`. Si el puerto 8080 está ocupado, cambia en `docker-compose.yml` `"8080:80"` por `"8081:80"` y también `APP_URL=http://localhost:8081` en `.env`.

### Inicio y cierre

```bash
docker compose up -d
docker compose logs -f web
docker compose down
```

`docker compose down` **no** elimina la base de datos: se conserva en el volumen `tesla_db`. **No ejecutes `docker compose down -v`** salvo que quieras borrar permanentemente la BD local, las reservas y los pagos.

## 2. Funciones implementadas

- Consulta de rutas, fechas, salidas, tarifa y vehículos (RF-01/02).
- Plano de asientos por salida, `FREE/HELD/SOLD/DISABLED` y bloqueo de asientos (RF-03/10).
- Reserva en línea con código y token privado, duración configurable y cancelación (RF-04/05/16).
- Exclusividad con una PK compuesta `departure_id+seat_id` en `active_occupancy`, transacción InnoDB, bloqueo `FOR UPDATE`, idempotencia por cabecera (RF-17).
- Login/logout de boletería y administrador, autorización de servidor, hashing de contraseñas, sesiones y protección CSRF (RF-08/14).
- Venta presencial sin reserva previa y registro de pago confirmado con referencia única (RF-11/13).
- Pago QR bancario **solo si hay un QR bancario auténtico configurado** y el operador verifica el depósito en la plataforma bancaria; no existe pasarela automática (RF-06/13).
- Boleto imprimible con QR que abre verificación en el servidor; solo personal autorizado puede registrar su uso; segundo uso rechazado (RF-07).
- CRUD parcial de catálogo: agregar rutas, vehículos y salidas, cambiar tarifa/habilitar plaza; cuentas y roles; reportes de turno/global según rol; auditoría (RF-09/10/14/15/18).
- Rechazo de entradas inválidas, operaciones no autorizadas y respuestas HTTP con errores controlados (RF-19); esquema SQL y procedimiento de respaldo (RF-20).

## 3. El QR: dos conceptos distintos

**QR de boleto (funciona sin banco):** cuando se confirma un pago manualmente, se emite un boleto con URL y token de verificación único. La página `/verify.php` comprueba estado, destino, salida y asiento. Si el empleado está autenticado, puede pulsar **Registrar uso del boleto**. El mismo boleto no se puede utilizar dos veces.

**QR bancario (requiere intervención externa):** solicita a tu banco o proveedor de cobros un QR de comercio válido, alojado en una **imagen HTTPS**, y pega su URL en la variable `BANK_QR_IMAGE_URL` del archivo `.env`; reinicia web con `docker compose up -d --force-recreate web`. Solo entonces se habilita en la página la opción de reserva con pago QR. El empleado debe comprobar el abono en el banco e introducir importe y referencia en TESLA. Una imagen de transferencia enviada por el pasajero no es comprobante definitivo. **No se inventan ni generan QR de cobro con datos arbitrarios.**

### Leer el QR desde un teléfono por la red Wi-Fi local

El QR de boleto contiene `APP_URL`. Con el valor inicial `http://localhost:8080` funciona **en el mismo computador**, pero al escanear con el celular `localhost` no apunta a tu computadora. Para usarlo con el teléfono: identifica la IP local de tu PC (en Windows: `ipconfig`, busca IPv4, por ejemplo `192.168.1.50`), cambia `APP_URL=http://192.168.1.50:8080` en `.env` y ejecuta `docker compose up -d --force-recreate web`. Conecta ambos equipos a la misma Wi-Fi y permite el puerto 8080 en el firewall solo para tu red privada. Si publicas el sitio con un dominio HTTPS, configura esa URL en vez de la IP. **No compartas tokens QR en redes sociales.**

## 4. Consultar la base de datos

Abre una consola MariaDB dentro del servicio de base de datos:

```bash
docker compose exec db mariadb -u tesla_app -p tesla
# contraseña: DB_PASSWORD desde tu .env
```

Pruebas de inspección:

```sql
SHOW TABLES;
SELECT id,origin,destination FROM routes;
SELECT id,departure_at,price FROM departures LIMIT 10;
SELECT code,status,amount FROM reservations ORDER BY id DESC LIMIT 10;
SELECT * FROM active_occupancy;
SELECT code,used_at FROM tickets;
```

## 5. Copias de seguridad y recuperación

```bash
# copia local de la BD, solicita clave de root
mkdir -p backups
docker compose exec -T db sh -c 'exec mariadb-dump -u root -p"$MARIADB_ROOT_PASSWORD" tesla' > backups/tesla_backup.sql

# restauración manual: PRECAUCIÓN, sobrescribe registros al aplicar SQL
cat backups/tesla_backup.sql | docker compose exec -T db sh -c 'exec mariadb -u root -p"$MARIADB_ROOT_PASSWORD" tesla'
```

No subas las copias ni `.env` a un repositorio público. Los backups deben cifrarse y probarse antes de usarse en producción.

## 6. Pruebas HTTP reproducibles para el Capítulo III

```bash
# en otra terminal, con Docker activo:
python tests/run_smoke.py

# para probar también login, venta directa, QR y único uso, carga tus claves de .env
# PowerShell:
$env:TESLA_TEST_ADMIN_USER = 'admin'
$env:TESLA_TEST_ADMIN_PASSWORD = 'TU-CLAVE-GENERADA'
python tests/run_smoke.py
```

**Nota:** las pruebas modifican la BD (crean y cancelan una reserva; si se pasan credenciales, venden y usan un boleto), por lo que deben ejecutarse solo con datos académicos y en ambiente de pruebas. Documenta los resultados observados y capturas **en el Capítulo III**, no los marques como aprobados antes de ejecutarlos. También deben realizarse pruebas manuales de accesibilidad y seguridad.

## 7. Publicarlo en internet (pasos externos)

- El paquete **no ha sido publicado en Vercel** ni en otros servidores porque requiere acceso a tus cuentas y una base persistente. La instalación local con Docker es la ruta reproducible recomendada.
- Para publicar PHP+MariaDB, elige un servicio de contenedores con **BD MariaDB persistente** o un VPS; confirma los límites del plan gratis. Vercel puede ejecutar PHP con Docker o mediante runtime comunitario, pero **no ofrece una BD MariaDB persistente dentro de la función**. Nunca uses almacenamiento de archivos efímero como base de datos comercial.
- Carga el proyecto desde un repositorio Git privado (sin `.env`), configura todas las variables secretas y el `APP_URL` https público, BD administrada, TLS, backups y dominio, y desactiva/reemplaza las cuentas de demostración.
- Antes de operar con usuarios reales: evaluar tratamiento de datos personales, cumplimiento normativo, facturación, políticas de cancelación, seguridad, permisos y uso de un QR financiero autorizado.

## 8. Pantallas para tu informe

Consulta web y filtro, mapa de asientos, reserva con vencimiento y token **ocultando el token en capturas públicas**, consulta/estado, panel de boletería, comprobación de cobro, venta sin reserva, boleto con QR, verificador (válido/usado), administración de rutas/salidas, roles, reportes, auditoría, SQL de MariaDB y resultados reales de pruebas CP-01 a CP-28. Solo adjuntar capturas de procesos realmente ejecutados.

## 9. Tecnologías y estructura

- `public/` frontend, páginas de validación, endpoint `api.php` y imagen QR dinámica.
- `src/core.php` consultas PDO, transacciones, sesión, idempotencia, acceso.
- `src/operations.php` operaciones de negocio y control de permisos.
- `sql/schema.sql` tablas y restricciones de MariaDB.
- `bin/setup.php` migración y datos semilla iniciales, `expire.php` tarea automática, `create_env.py` genera secretos.
- `tests/run_smoke.py` pruebas reales contra el servidor.
- `docs/API.md`, `docs/TRACEABILITY.md` contratos y correspondencia con el informe.

**No es una certificación de seguridad ni un procesador bancario.** Las operaciones visibles dependen de levantar Docker con MariaDB y de que las pruebas HTTP terminen correctamente en el equipo donde se instale.
