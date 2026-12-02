# Activación del QR de Yape en TESLA

El QR de cobro es **real** y está vinculado a una cuenta personal autorizada por su titular. Solo utilizar con autorización. Las transferencias deben verificarse en Yape por el operador **antes** de confirmar la reserva en TESLA. El sistema no verifica abonos automáticamente.

La imagen del QR **no se incluye en GitHub**, porque el repositorio es público. Se guarda en el volumen persistente `tesla_logs`, fuera del directorio servido directamente por Apache. Solo se presenta por `/payment-qr.php` mientras esté vigente.

## Instalar (Ubuntu WSL)

1. Actualizar:
   ```bash
   cd ~/tesla-pasajes-potosi
   git pull origin main
   docker compose up -d --build
   ```
2. Descargar el archivo `TESLA_Yape_QR_privado.png` adjunto en el chat y guardarlo en una carpeta local (por ejemplo Descargas de Windows). En Ubuntu WSL, copiarlo al contenedor. Adaptar el nombre de usuario o la ruta al archivo:
   ```bash
   docker compose cp "/mnt/c/Users/Tortuga/Downloads/TESLA_Yape_QR_privado.png" web:/var/www/tesla/var/payment-qr.png
   docker compose exec -u root web chmod 644 /var/www/tesla/var/payment-qr.png
   ```
   El archivo queda en un volumen de Docker y permanece tras `docker compose up -d --build`. **No ejecutar `docker compose down -v`**, porque elimina datos persistentes.

3. En `.env` (archivo local, nunca subir a Git), configurar:
   ```dotenv
   BANK_QR_IMAGE_URL=/payment-qr.php
   BANK_QR_EXPIRES_AT=2027-01-02
   ```
4. Recrear únicamente el servicio web para cargar variables:
   ```bash
   docker compose up -d --force-recreate web
   ```
5. Verificar la configuración y la imagen:
   ```bash
   curl -s http://localhost:8081/api.php?op=config
   curl -I http://localhost:8081/payment-qr.php
   ```
   Si el proyecto usa el puerto 8080, sustituir 8081 por 8080. La configuración debe mostrar `bank_qr_enabled: true` y `/payment-qr.php` debe responder `200` a una solicitud GET (la ruta solo acepta GET; `curl -I` usa HEAD y puede devolver 405).

**Importante:** El QR de la imagen proporcionada indica validez **hasta el 2 de enero de 2027**. TESLA lo desactiva al pasar esa fecha (zona horaria Bolivia). Sustituir la imagen y actualizar la fecha cada vez que Yape emita un QR nuevo. El importe debe coincidir con el precio del pasaje y el titular debe verificarse en Yape antes de transferir.

La URL pública temporal `trycloudflare.com` puede cambiar; la imagen funciona por URL relativa en cualquier dominio. Para que los enlaces y QR **del boleto** abran desde internet, `APP_URL` debe apuntar al dominio HTTPS vigente. 
