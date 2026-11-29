# Builds the folder to upload to InfinityFree: deploy\infinityfree\dist\htdocs
#
# Run from the project folder (PowerShell):
#     powershell -ExecutionPolicy Bypass -File deploy\infinityfree\build.ps1
#
# Then upload EVERYTHING inside dist\htdocs (including the hidden .env and
# .htaccess files) into your site's htdocs folder with FileZilla.
# See deploy\infinityfree\README.md for the full steps.

$ErrorActionPreference = 'Stop'
$root = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$dist = Join-Path $PSScriptRoot 'dist\htdocs'

if (-not (Test-Path (Join-Path $root '.env.infinityfree'))) {
    throw '.env.infinityfree is missing. Create it first (see deploy\infinityfree\README.md).'
}

Write-Host '1/6  Building the frontend (npm run build)...'
Push-Location $root
npm run build | Out-Null
if ($LASTEXITCODE -ne 0) { throw 'npm run build failed' }
Pop-Location

Write-Host '2/6  Copying the app files...'
if (Test-Path $dist) { Remove-Item $dist -Recurse -Force }
New-Item -ItemType Directory -Force $dist | Out-Null

# Not needed on the server: tests, sources already built into public\build,
# development tools, local settings and logs.
$skipDirs = @('.git', '.github', '.claude', '.agents', 'node_modules', 'vendor', 'tests', 'deploy', 'docs',
    (Join-Path $root 'resources\js'), (Join-Path $root 'resources\css'), (Join-Path $root 'storage'))
$skipFiles = @('.env', '.env.*', 'hot', '*.log', 'phpunit.xml', '.phpunit.result.cache', 'er ci:check',
    'phpstan.neon', 'pint.json', 'tsconfig.json', 'vite.config.ts', 'components.json', 'pnpm-workspace.yaml',
    'package.json', 'package-lock.json', 'eslint.config.js', '.prettierrc', '.prettierignore', '.editorconfig')

robocopy $root $dist /E /NFL /NDL /NJH /NJS /NP /XD $skipDirs /XF $skipFiles | Out-Null
if ($LASTEXITCODE -ge 8) { throw "Copy failed (robocopy code $LASTEXITCODE)" }

Write-Host '3/6  Making empty storage folders...'
foreach ($folder in @('app\private', 'app\public', 'framework\cache\data', 'framework\sessions', 'framework\views', 'logs')) {
    New-Item -ItemType Directory -Force (Join-Path $dist "storage\$folder") | Out-Null
}
# Old caches from this PC may list development packages that are not uploaded.
Get-ChildItem (Join-Path $dist 'bootstrap\cache') -Filter '*.php' | Remove-Item -Force

Write-Host '4/6  Adding the InfinityFree settings (.env) and .htaccess...'
Copy-Item (Join-Path $root '.env.infinityfree') (Join-Path $dist '.env')
Copy-Item (Join-Path $PSScriptRoot 'htaccess-root') (Join-Path $dist '.htaccess')

Write-Host '5/6  Installing PHP packages for production (composer install --no-dev)...'
composer install --working-dir="$dist" --no-dev --optimize-autoloader --no-interaction --quiet
if ($LASTEXITCODE -ne 0) { throw 'composer install failed' }

Write-Host '6/6  Checking...'
$files = (Get-ChildItem $dist -Recurse -File -Force | Measure-Object).Count
$sizeMb = [math]::Round(((Get-ChildItem $dist -Recurse -File -Force | Measure-Object Length -Sum).Sum / 1MB), 1)
Write-Host ''
Write-Host "Done: $dist"
Write-Host "      $files files, $sizeMb MB"
Write-Host 'Upload everything inside that folder (including .env and .htaccess) into htdocs.'
