#!/bin/sh
set -e
php /var/www/tesla/bin/setup.php
# Expira reservas aun cuando nadie abre la web; no sustituye un programador de tareas productivo.
(while true; do php /var/www/tesla/bin/expire.php >/dev/null 2>&1 || true; sleep 60; done) &
exec apache2-foreground
