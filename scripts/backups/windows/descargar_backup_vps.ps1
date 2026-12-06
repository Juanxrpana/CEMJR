<#
.SYNOPSIS
  Descarga el respaldo ZIP más reciente del VPS directamente al PC.

.DESCRIPTION
  Se conecta por SSH, busca el ZIP más nuevo en la carpeta remota y lo copia
  con SCP. Por defecto lo deja en la carpeta de Descargas del usuario.
  Para el Escritorio:
    -Destino "$env:USERPROFILE\Desktop"

.EXAMPLE
  .\descargar_backup_vps.ps1 -VpsHost cemjr.duckdns.org -User root `
      -RemoteDir /www/wwwroot/Sistema-del--CEM--JEHOVA-RAFA/database/respaldos

.EXAMPLE
  .\descargar_backup_vps.ps1 -VpsHost cemjr.duckdns.org -User root `
      -RemoteDir /www/... -Destino "$env:USERPROFILE\Desktop"
#>
param(
    [Parameter(Mandatory = $true)]
    [string]$VpsHost,

    [Parameter(Mandatory = $true)]
    [string]$User,

    [Parameter(Mandatory = $true)]
    [string]$RemoteDir,

    [string]$Destino = (Join-Path $env:USERPROFILE 'Downloads'),

    [int]$Port = 22,

    [string]$KeyFile = ''
)

$ErrorActionPreference = 'Stop'

if (-not (Test-Path -LiteralPath $Destino)) {
    New-Item -ItemType Directory -Force -Path $Destino | Out-Null
}

# Ruta remota entre comillas simples para el shell del VPS.
$remoteSafe = $RemoteDir.TrimEnd('/').Replace("'", "'\''")

$sshArgs = @(
    '-p', $Port,
    '-o', 'ConnectTimeout=15'
)
if ($KeyFile) {
    $sshArgs += @('-i', $KeyFile)
}
$sshArgs += @("${User}@${VpsHost}", "ls -1t '$remoteSafe'/*.zip 2>/dev/null | head -n 1")

$latest = (& ssh @sshArgs | Out-String).Trim()
if ([string]::IsNullOrWhiteSpace($latest)) {
    throw "No se encontraron respaldos ZIP en $RemoteDir"
}

$nombre = Split-Path -Leaf $latest
$destinoFinal = Join-Path $Destino $nombre

$scpArgs = @(
    '-P', $Port,
    '-o', 'ConnectTimeout=15'
)
if ($KeyFile) {
    $scpArgs += @('-i', $KeyFile)
}
$scpArgs += @("${User}@${VpsHost}:$latest", $destinoFinal)

& scp @scpArgs
if ($LASTEXITCODE -ne 0) {
    throw "SCP falló al descargar $latest"
}

Write-Host "Descargado: $destinoFinal"
