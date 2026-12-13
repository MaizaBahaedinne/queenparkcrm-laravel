# Queen Park - impression automatique des fiches de pre-reservation.
# Lance chaque minute par la tache planifiee "Queen Park Impression" (voir installer.ps1).
#  1. verifie l'imprimante et le signale au site ;
#  2. recupere les fiches a imprimer (API, cle du poste) ;
#  3. Google Chrome (sans fenetre) transforme chaque fiche en PDF, SumatraPDF l'imprime ;
#  4. donne le resultat au site, efface le PDF.
# Fichier en ASCII volontairement (PowerShell 5.1).

param([string]$Dossier = $PSScriptRoot)

$ErrorActionPreference = 'Stop'
$Version = '1.1'
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12

$journalDir = Join-Path $Dossier 'journal'
New-Item -ItemType Directory -Force -Path $journalDir | Out-Null

# Lance un programme sans fenetre et attend sa fin (pas celle de ses sous-processus), au plus $secondes.
function Invoke-Programme([string]$exe, [string[]]$arguments, [int]$secondes) {
    $p = Start-Process -FilePath $exe -ArgumentList $arguments -WindowStyle Hidden -PassThru
    $null = $p.Handle
    if (-not $p.WaitForExit($secondes * 1000)) {
        try { $p.Kill() } catch {}
        throw "$([IO.Path]::GetFileName($exe)) ne repond pas apres $secondes s."
    }
    return $p.ExitCode
}

# Attend qu'un fichier existe et que sa taille ne bouge plus (Chrome peut rendre la main avant d'avoir fini d'ecrire le PDF).
function Wait-Fichier([string]$chemin, [int]$secondes) {
    $fin = (Get-Date).AddSeconds($secondes)
    $taille = -1
    while ((Get-Date) -lt $fin) {
        if (Test-Path $chemin) {
            $t = (Get-Item $chemin).Length
            if ($t -gt 2000 -and $t -eq $taille) { return $true }
            $taille = $t
        }
        Start-Sleep -Milliseconds 700
    }
    return $false
}

function Write-Journal([string]$texte) {
    $ligne = '{0}  {1}' -f (Get-Date -Format 'yyyy-MM-dd HH:mm:ss'), $texte
    Add-Content -Path (Join-Path $journalDir ((Get-Date -Format 'yyyy-MM-dd') + '.log')) -Value $ligne -Encoding UTF8
}

# Une seule execution a la fois
$mutex = New-Object System.Threading.Mutex($false, 'Local\QueenParkImpression')
if (-not $mutex.WaitOne(0)) { exit 0 }

try {
    # Journal : 30 jours
    Get-ChildItem $journalDir -Filter '*.log' | Where-Object { $_.LastWriteTime -lt (Get-Date).AddDays(-30) } | Remove-Item -Force -ErrorAction SilentlyContinue

    $cfg = Get-Content (Join-Path $Dossier 'config.json') -Raw | ConvertFrom-Json
    $site = $cfg.site.TrimEnd('/')

    # Cle du poste : chiffree par Windows (DPAPI) pour ce compte, dans cle.dat
    $secure = (Get-Content (Join-Path $Dossier 'cle.dat') -Raw).Trim() | ConvertTo-SecureString
    $bstr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure)
    try { $cle = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($bstr) } finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($bstr) }
    $entetes = @{ Authorization = "Bearer $cle"; 'X-Version-Script' = $Version; Accept = 'application/json' }

    # 1. Etat de l'imprimante
    $etat = 'ok'
    try {
        $imp = Get-Printer -Name $cfg.imprimante -ErrorAction Stop
        if ($imp.WorkOffline -or ("$($imp.PrinterStatus)" -match 'Offline|NotAvailable|Error|PaperOut|PaperJam|NoToner|DoorOpen')) { $etat = 'hors_ligne' }
    } catch { $etat = 'introuvable' }

    # 2. Fiches a imprimer (le site ne donne rien si l'imprimante n'est pas prete)
    $rep = Invoke-RestMethod -Method Get -Uri "$site/api/impression/a-imprimer?imprimante=$etat" -Headers $entetes -TimeoutSec 30
    if ($etat -ne 'ok') { Write-Journal "Imprimante '$($cfg.imprimante)' : $etat. Rien n'est pris."; exit 0 }

    $chrome = if ($cfg.navigateur -and (Test-Path $cfg.navigateur)) { $cfg.navigateur } else { @("$env:ProgramFiles\Google\Chrome\Application\chrome.exe", "${env:ProgramFiles(x86)}\Google\Chrome\Application\chrome.exe", "$env:LOCALAPPDATA\Google\Chrome\Application\chrome.exe") | Where-Object { Test-Path $_ } | Select-Object -First 1 }
    $sumatra = if ($cfg.sumatra -and (Test-Path $cfg.sumatra)) { $cfg.sumatra } else { @("$env:LOCALAPPDATA\SumatraPDF\SumatraPDF.exe", "$env:ProgramFiles\SumatraPDF\SumatraPDF.exe", "${env:ProgramFiles(x86)}\SumatraPDF\SumatraPDF.exe") | Where-Object { Test-Path $_ } | Select-Object -First 1 }
    $tmp = Join-Path $Dossier 'tmp'
    New-Item -ItemType Directory -Force -Path $tmp | Out-Null
    Get-ChildItem $tmp -Filter '*.pdf' | Where-Object { $_.LastWriteTime -lt (Get-Date).AddMinutes(-30) } | Remove-Item -Force -ErrorAction SilentlyContinue

    foreach ($f in @($rep.fiches)) {
        $pdf = Join-Path $tmp $f.fichier
        try {
            if (-not $chrome) { throw 'Google Chrome introuvable sur ce PC.' }
            if (-not $sumatra) { throw 'SumatraPDF introuvable (installez-le).' }

            # 3a. La fiche en PDF (Chrome sans fenetre ; profil a part pour ne pas gener le Chrome de l'utilisateur)
            Remove-Item $pdf -Force -ErrorAction SilentlyContinue
            $argsChrome = @('--headless=new', '--disable-gpu', '--no-first-run', '--no-pdf-header-footer',
                '--run-all-compositor-stages-before-draw', '--virtual-time-budget=8000',
                "--user-data-dir=`"$(Join-Path $Dossier 'chrome-profil')`"", "--print-to-pdf=`"$pdf`"", "`"$($f.url)`"")
            $code = Invoke-Programme $chrome $argsChrome 60
            if (-not (Wait-Fichier $pdf 45)) { throw "PDF non cree par Chrome (code $code)." }

            # 3b. Impression (taille reelle : la page est deja au format du papier)
            $reglages = if ($cfg.reglages) { $cfg.reglages } else { 'noscale' }
            $argsSumatra = @('-print-to', "`"$($cfg.imprimante)`"", '-print-settings', "`"$reglages`"", '-silent', "`"$pdf`"")
            $code = Invoke-Programme $sumatra $argsSumatra 120
            if ($code -ne 0) { throw "SumatraPDF a echoue (code $code)." }

            # 4. Resultat
            Invoke-RestMethod -Method Post -Uri "$site/api/impression/$($f.id)/resultat" -Headers $entetes -ContentType 'application/json' -Body '{"ok":true}' -TimeoutSec 30 | Out-Null
            Write-Journal "Imprimee : $($f.fichier)"
        } catch {
            $msg = $_.Exception.Message
            Write-Journal "ERREUR $($f.fichier) : $msg"
            try {
                $corps = @{ ok = $false; erreur = $msg } | ConvertTo-Json -Compress
                Invoke-RestMethod -Method Post -Uri "$site/api/impression/$($f.id)/resultat" -Headers $entetes -ContentType 'application/json; charset=utf-8' -Body ([Text.Encoding]::UTF8.GetBytes($corps)) -TimeoutSec 30 | Out-Null
            } catch { Write-Journal "Resultat non envoye : $($_.Exception.Message)" }
        } finally {
            Remove-Item $pdf -Force -ErrorAction SilentlyContinue
        }
    }
} catch {
    Write-Journal "ERREUR : $($_.Exception.Message)"
    exit 1
} finally {
    $mutex.ReleaseMutex()
}
