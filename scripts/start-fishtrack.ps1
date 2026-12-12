param(
    [string] $PhpPath,
    [int] $WebPort = 8000,
    [int] $PythonPort = 8100
)

$ErrorActionPreference = 'Stop'
$project = Split-Path -Parent $PSScriptRoot
$pythonDirectory = Join-Path $project 'python_service'
$pythonPath = Join-Path $pythonDirectory '.venv/Scripts/python.exe'

if (-not $PhpPath) {
    $PhpPath = (Get-Command php.exe -ErrorAction SilentlyContinue).Source
    if (-not $PhpPath) {
        $PhpPath = 'C:\wamp64\bin\php\php8.5.0\php.exe'
    }
}

foreach ($required in @($PhpPath, $pythonPath, (Join-Path $project '.env'), (Join-Path $project 'public/build/manifest.json'))) {
    if (-not (Test-Path -LiteralPath $required)) {
        throw "Missing $required. Follow the installation steps in README.md."
    }
}

$listeners = [Net.NetworkInformation.IPGlobalProperties]::GetIPGlobalProperties().GetActiveTcpListeners()
foreach ($port in @($WebPort, $PythonPort)) {
    if ($listeners.Port -contains $port) {
        throw "Port $port is already in use. Use the running FishTrack instance or choose different ports."
    }
}

if ($WebPort -eq $PythonPort) {
    throw 'The web server and Python service need different ports.'
}

$logs = Join-Path $project 'storage/logs'
$env:PHP_INI_SCAN_DIR = Join-Path $project 'config'
$env:APP_URL = "http://127.0.0.1:$WebPort"
$env:FISHTRACK_PYTHON_URL = "http://127.0.0.1:$PythonPort"
$env:OPENBLAS_NUM_THREADS = '1'
$env:OMP_NUM_THREADS = '1'

function Start-FishTrackProcess([string] $Executable, [string] $Arguments, [string] $Directory, [string] $Name) {
    $launch = @{
        FilePath = $Executable
        ArgumentList = $Arguments
        WorkingDirectory = $Directory
        WindowStyle = 'Hidden'
        PassThru = $true
        RedirectStandardOutput = Join-Path $logs "$Name.log"
        RedirectStandardError = Join-Path $logs "$Name-error.log"
    }

    Start-Process @launch
}

$processes = @()
try {
    $processes += Start-FishTrackProcess $pythonPath "-m uvicorn main:app --host 127.0.0.1 --port $PythonPort" $pythonDirectory 'fishtrack-python-service'
    $processes += Start-FishTrackProcess $PhpPath "artisan serve --host=127.0.0.1 --port=$WebPort --tries=1 --no-reload --no-interaction" $project 'fishtrack-web-server'
    $processes += Start-FishTrackProcess $PhpPath 'artisan queue:work database --queue=video-processing --sleep=1 --tries=1 --timeout=82800 --no-interaction' $project 'fishtrack-queue-worker'
    $processes += Start-FishTrackProcess $PhpPath 'artisan schedule:work --no-interaction' $project 'fishtrack-scheduler'

    Write-Host "FishTrack is starting at $env:APP_URL. Press Ctrl+C to stop. Logs $logs"

    while ($true) {
        Start-Sleep -Seconds 1
        foreach ($process in $processes) {
            if ($process.HasExited) {
                throw "A FishTrack process exited. See $logs for the error."
            }
        }
    }
} finally {
    foreach ($process in $processes) {
        if (-not $process.HasExited) {
            & taskkill.exe /PID $process.Id /T /F | Out-Null
        }
    }
}
