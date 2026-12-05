param(
    [string]$OutputPath
)

$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot
if ([string]::IsNullOrWhiteSpace($OutputPath)) {
    $stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
    $OutputPath = Join-Path $projectRoot "dist\infinityfree-$stamp.zip"
} elseif (-not [System.IO.Path]::IsPathRooted($OutputPath)) {
    $OutputPath = Join-Path $projectRoot $OutputPath
}
$output = [System.IO.Path]::GetFullPath($OutputPath)
$stage = Join-Path ([System.IO.Path]::GetTempPath()) ('evaluaciones-infinityfree-' + [guid]::NewGuid().ToString('N'))

if (-not (Test-Path -LiteralPath (Join-Path $projectRoot 'vendor\autoload.php'))) {
    throw 'Faltan dependencias en vendor. Ejecuta composer install antes de crear el paquete.'
}
if (Test-Path -LiteralPath $output) {
    throw "El paquete ya existe y no será sobrescrito: $output"
}

New-Item -ItemType Directory -Path $stage | Out-Null
try {
    foreach ($directory in @('app', 'includes', 'public', 'vendor')) {
        Copy-Item -LiteralPath (Join-Path $projectRoot $directory) -Destination $stage -Recurse
    }
    $testRunner = Join-Path $stage 'public\test_runner.php'
    if (Test-Path -LiteralPath $testRunner) {
        Remove-Item -LiteralPath $testRunner -Force
    }
    $localPhotos = Join-Path $stage 'public\fotos_perfil'
    if (Test-Path -LiteralPath $localPhotos -PathType Container) {
        Get-ChildItem -LiteralPath $localPhotos -Force | ForEach-Object {
            Remove-Item -LiteralPath $_.FullName -Recurse -Force
        }
    }
    Copy-Item -LiteralPath (Join-Path $projectRoot 'deploy\infinityfree-root.htaccess') `
        -Destination (Join-Path $stage '.htaccess')
    $privateConfigDirectory = Join-Path $stage 'evaluaciones-config'
    New-Item -ItemType Directory -Path $privateConfigDirectory | Out-Null
    Copy-Item -LiteralPath (Join-Path $projectRoot 'deploy\evaluaciones-config.htaccess') `
        -Destination (Join-Path $privateConfigDirectory '.htaccess')

    $outputDirectory = Split-Path -Parent $output
    New-Item -ItemType Directory -Path $outputDirectory -Force | Out-Null
    Add-Type -AssemblyName System.IO.Compression.FileSystem
    [System.IO.Compression.ZipFile]::CreateFromDirectory(
        $stage,
        $output,
        [System.IO.Compression.CompressionLevel]::Optimal,
        $false
    )
    Write-Output "Paquete creado: $output"
    Write-Output 'Carga su contenido en htdocs; coloca config.php y .env en htdocs\evaluaciones-config, protegida por .htaccess.'
}
finally {
    Remove-Item -LiteralPath $stage -Recurse -Force
}
