# Ejecutar desde PowerShell con Git instalado y sesion iniciada en GitHub.
# Clona el repositorio existente y agrega los archivos del proyecto TESLA.
$ErrorActionPreference = 'Stop'
$repo = 'https://github.com/CristianCuestasChura/tesla-pasajes-potosi.git'
$source = $PSScriptRoot
$destination = Join-Path (Split-Path -Parent $source) 'tesla-pasajes-potosi-github'

if (-not (Get-Command git -ErrorAction SilentlyContinue)) {
    throw 'Git no esta instalado. Instalalo desde https://git-scm.com/downloads'
}
if (Test-Path $destination) {
    throw "Ya existe $destination. Cambia su nombre o utiliza la carpeta existente para evitar sobrescribir trabajo."
}
Write-Host '1/4 Clonando repositorio TESLA...'
& git clone $repo $destination
if ($LASTEXITCODE -ne 0) { throw 'No se pudo clonar. Verifica el acceso a GitHub.' }

Write-Host '2/4 Copiando codigo del proyecto (sin archivos privados)...'
Get-ChildItem -LiteralPath $source -Force | Where-Object {
    $_.Name -notin @('.git', '.env', 'var', '__pycache__', '.DS_Store')
} | ForEach-Object {
    Copy-Item -LiteralPath $_.FullName -Destination $destination -Recurse -Force
}
Set-Location $destination
Write-Host '3/4 Preparando commit...'
& git add -A
if ($LASTEXITCODE -ne 0) { throw 'Fallo git add.' }
& git diff --cached --check
if ($LASTEXITCODE -ne 0) { throw 'Se detectaron problemas en el diff; revisa los archivos antes de subir.' }
& git diff --cached --quiet
if ($LASTEXITCODE -eq 0) {
    Write-Host 'No hay cambios para subir.'
    exit 0
}
& git commit -m 'Agregar sistema TESLA PHP MariaDB y QR'
if ($LASTEXITCODE -ne 0) { throw 'No se pudo confirmar el commit. Configura nombre y correo en Git si es necesario.' }
Write-Host '4/4 Publicando en GitHub...'
& git push origin HEAD:main
if ($LASTEXITCODE -ne 0) { throw 'El push fallo. Revisa autenticacion, permisos o cambios remotos.' }
Write-Host 'Subida completada: https://github.com/CristianCuestasChura/tesla-pasajes-potosi'
