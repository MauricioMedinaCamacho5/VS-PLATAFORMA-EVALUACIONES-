$ErrorActionPreference = 'Stop'

$chromeCandidates = @(
    (Join-Path $env:ProgramFiles 'Google\Chrome\Application\chrome.exe'),
    (Join-Path ${env:ProgramFiles(x86)} 'Google\Chrome\Application\chrome.exe'),
    (Join-Path $env:LOCALAPPDATA 'Google\Chrome\Application\chrome.exe')
)
$chromeCommand = Get-Command chrome.exe -ErrorAction SilentlyContinue
if ($chromeCommand) {
    $chrome = $chromeCommand.Source
}
else {
    $chrome = $chromeCandidates | Where-Object { Test-Path $_ } | Select-Object -First 1
}

if (-not $chrome) {
    throw 'No se encontro Google Chrome en las ubicaciones habituales.'
}

$url = 'http://localhost/'
foreach ($port in @(80, 3306)) {
    $probe = New-Object System.Net.Sockets.TcpClient
    try {
        $probe.Connect('127.0.0.1', $port)
    }
    catch [System.Net.Sockets.SocketException] {
        throw "El puerto $port no responde. Inicia Apache y MySQL desde XAMPP Control Panel."
    }
    finally {
        $probe.Dispose()
    }
}

try {
    $response = Invoke-WebRequest -Uri $url -UseBasicParsing -TimeoutSec 15
    if ([int]$response.StatusCode -lt 200 -or [int]$response.StatusCode -ge 400) {
        throw "Apache respondio con HTTP $([int]$response.StatusCode) en $url."
    }
}
catch {
    throw "No se pudo abrir $url. Verifica que Apache y MySQL esten iniciados en XAMPP. $($_.Exception.Message)"
}

Start-Process -FilePath $chrome -ArgumentList $url
Write-Host "Proyecto abierto en Chrome desde Apache: $url"
