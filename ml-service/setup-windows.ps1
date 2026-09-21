# Creates a Python 3.12 venv and installs dependencies for the trained Keras model.
$ErrorActionPreference = "Stop"
Set-Location $PSScriptRoot

$python = $null
foreach ($candidate in @("py -3.12", "py -3.11", "py -3.10", "python")) {
    try {
        $version = Invoke-Expression "$candidate --version" 2>$null
        if ($version -match "3\.1[0-2]") {
            $python = $candidate
            break
        }
    } catch {
        continue
    }
}

if (-not $python) {
    Write-Host "Python 3.10–3.12 is required for TensorFlow." -ForegroundColor Red
    Write-Host "Install: winget install Python.Python.3.12"
    exit 1
}

Write-Host "Using $python"
if (Test-Path .venv) {
    Remove-Item -Recurse -Force .venv
}
Invoke-Expression "$python -m venv .venv"
.\.venv\Scripts\python.exe -m pip install -U pip
.\.venv\Scripts\python.exe -m pip install -r requirements.txt

Write-Host ""
Write-Host "Verifying model load..."
.\.venv\Scripts\python.exe -c "import app; print(app.health())"
Write-Host ""
Write-Host "Start service:"
Write-Host "  .\.venv\Scripts\uvicorn.exe app:app --host 127.0.0.1 --port 8600"
