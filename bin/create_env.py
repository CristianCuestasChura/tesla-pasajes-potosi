#!/usr/bin/env python3
"""Genera contraseñas locales seguras sin servicios externos (no las subas a Git)."""
from pathlib import Path
from secrets import token_hex, token_urlsafe
root=Path(__file__).resolve().parents[1]
dst=root/'.env'
if dst.exists():
    print('Ya existe .env. No se han sobrescrito credenciales.')
    raise SystemExit(0)
s=(root/'.env.example').read_text(encoding='utf-8')
values={
    'DB_PASSWORD':token_urlsafe(24),
    'DB_ROOT_PASSWORD':token_urlsafe(24),
    'ADMIN_PASSWORD':token_urlsafe(18),
    'CLERK_PASSWORD':token_urlsafe(18),
    'APP_SIGNING_KEY':token_hex(32),
}
for k,v in values.items():
    lines=[]
    for line in s.splitlines():
        if line.startswith(k+'='):
            line=k+'='+v
        lines.append(line)
    s='\n'.join(lines)+'\n'
dst.write_text(s,encoding='utf-8')
try:dst.chmod(0o600)
except OSError:pass
print('\nCONFIGURACIÓN CREADA EN .env (PRIVADA; NO COMPARTIR)')
print('URL local: http://localhost:8080')
print('Usuario administrador: admin')
print('Clave administrador:',values['ADMIN_PASSWORD'])
print('Usuario boletería: boleteria')
print('Clave boletería:',values['CLERK_PASSWORD'])
print('\nGuarda estas claves. No están incluidas en el ZIP ni en Git.')
