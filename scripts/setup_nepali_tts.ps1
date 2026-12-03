param(
    [string]$Python = "python"
)

$ErrorActionPreference = "Stop"
$projectRoot = Split-Path -Parent $PSScriptRoot
$ttsDirectory = Join-Path $projectRoot "private\tts"
$pythonPath = (Get-Command $Python -ErrorAction Stop).Source
$venvDirectory = Join-Path $ttsDirectory ".venv"
$venvPython = Join-Path $venvDirectory "Scripts\python.exe"
$modelRevision = "e5349433ed883a32f893a434dc43a6c66b95ef7c"
$voiceModels = @(
    @{
        Directory = "ne/ne_NP/google/medium"
        Model = "ne_NP-google-medium.onnx"
        Sha256 = "4C917F2346A79D2F8D66EAC1ECF5E7CA88777036E5930564D514C1E01F1E833C"
        Language = "Nepali"
    },
    @{
        Directory = "en/en_GB/northern_english_male/medium"
        Model = "en_GB-northern_english_male-medium.onnx"
        Sha256 = "41199D55776C142C151E018CF77BEA80CA5F01B7B834F81CD781DF5B751BF2FB"
        Language = "English"
    }
)

New-Item -ItemType Directory -Path $ttsDirectory -Force | Out-Null
if (-not (Test-Path $venvPython)) {
    & $pythonPath -m venv $venvDirectory
    if ($LASTEXITCODE -ne 0) {
        throw "Could not create the local Python environment (exit code $LASTEXITCODE)."
    }
}

& $venvPython -m pip install -r (Join-Path $projectRoot "requirements-tts.txt")
if ($LASTEXITCODE -ne 0) {
    throw "Piper installation failed with exit code $LASTEXITCODE."
}

foreach ($voice in $voiceModels) {
    $modelBaseUrl = "https://huggingface.co/rhasspy/piper-voices/resolve/$modelRevision/$($voice.Directory)"
    $files = @(
        @{ Source = $voice.Model; Name = $voice.Model },
        @{ Source = "$($voice.Model).json"; Name = "$($voice.Model).json" },
        @{ Source = "MODEL_CARD"; Name = $voice.Model -replace '\.onnx$', '.MODEL_CARD' }
    )
    foreach ($file in $files) {
        $target = Join-Path $ttsDirectory $file.Name
        if (Test-Path $target) {
            if ($file.Name -eq $voice.Model -and $voice.Sha256 -ne "") {
                $existingHash = (Get-FileHash $target -Algorithm SHA256).Hash
                if ($existingHash -eq $voice.Sha256) {
                    continue
                }
            } elseif ((Get-Item $target).Length -gt 0) {
                continue
            }
        }

        $temporary = "$target.download"
        Invoke-WebRequest -Uri "$modelBaseUrl/$($file.Source)" -OutFile $temporary -UseBasicParsing
        if (-not (Test-Path $temporary) -or (Get-Item $temporary).Length -eq 0) {
            throw "The $($voice.Language) voice file '$($file.Source)' did not download correctly."
        }
        if ($file.Name -eq $voice.Model -and $voice.Sha256 -ne "") {
            $downloadHash = (Get-FileHash $temporary -Algorithm SHA256).Hash
            if ($downloadHash -ne $voice.Sha256) {
                throw "The $($voice.Language) voice model checksum did not match the pinned release."
            }
        }
        Move-Item -Path $temporary -Destination $target -Force
    }
}

Set-Content -Path (Join-Path $ttsDirectory "python-path.txt") -Value $venvPython -Encoding ASCII
Write-Output "Free English and Nepali read-aloud are installed. Restart Apache/PHP to enable them."
