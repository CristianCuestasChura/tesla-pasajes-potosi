#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
while IFS= read -r -d '' file; do php -l "$file"; done < <(find . -name '*.php' -print0)
node --check public/assets/app.js
node tests/check_ui.js
python3 -m py_compile src/qr.py bin/create_env.py tests/run_smoke.py
python3 - <<'PY'
import yaml
cfg=yaml.safe_load(open('docker-compose.yml',encoding='utf-8'))
assert set(cfg['services'])=={'web','db'}
assert 'tesla_db' in cfg['volumes']
print('Docker Compose YAML: OK')
PY
