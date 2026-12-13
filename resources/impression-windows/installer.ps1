# Queen Park - installation de l'impression automatique sur ce PC (Windows 10 / 11).
# A lancer depuis le dossier C:\QueenParkImpression, avec le compte Windows qui restera connecte :
#   clic droit sur installer.ps1 > "Executer avec PowerShell"
#   ou : powershell -ExecutionPolicy Bypass -File C:\QueenParkImpression\installer.ps1
# Fichier en ASCII volontairement (PowerShell 5.1).

$ErrorActionPreference = 'Stop'
$Dossier = $PSScriptRoot
$NomTache = 'Queen Park Impression'

function Write-Titre([string]$t) { Write-Host ''; Write-Host "== $t ==" -ForegroundColor Magenta }

Write-Host 'Queen Park - impression automatique' -ForegroundColor Magenta
Write-Host "Dossier : $Dossier"

# Fichiers telecharges : on retire le blocage "venu d'Internet"
Get-ChildItem $Dossier -File | Unblock-File -ErrorAction SilentlyContinue

if (-not (Test-Path (Join-Path $Dossier 'imprimer.ps1'))) { throw "imprimer.ps1 doit etre dans $Dossier" }

# 1. SumatraPDF : la version installee (le meme fichier sert d'installateur : copie ailleurs, il redemande l'installation)
Write-Titre '1. SumatraPDF'
$sumatra = @("$env:LOCALAPPDATA\SumatraPDF\SumatraPDF.exe", "$env:ProgramFiles\SumatraPDF\SumatraPDF.exe", "${env:ProgramFiles(x86)}\SumatraPDF\SumatraPDF.exe") |
    Where-Object { Test-Path $_ } | Select-Object -First 1
if (-not $sumatra) {
    $setup = Get-ChildItem $Dossier, "$env:USERPROFILE\Downloads" -Filter 'SumatraPDF*.exe' -ErrorAction SilentlyContinue | Select-Object -First 1
    if ($setup) {
        Write-Host "Installation de SumatraPDF ($($setup.Name)) : cliquez sur Install, puis fermez SumatraPDF."
        Start-Process $setup.FullName -Wait
        $sumatra = @("$env:LOCALAPPDATA\SumatraPDF\SumatraPDF.exe", "$env:ProgramFiles\SumatraPDF\SumatraPDF.exe") | Where-Object { Test-Path $_ } | Select-Object -First 1
    }
}
if (-not $sumatra) {
    Write-Host 'SumatraPDF n est pas installe.' -ForegroundColor Red
    Write-Host 'Telechargez-le sur https://www.sumatrapdfreader.org/download-free-pdf-viewer (installateur 64 bits),'
    Write-Host 'installez-le, puis relancez cette installation.'
    Read-Host 'Entree pour fermer'; exit 1
}
Write-Host "OK : $sumatra" -ForegroundColor Green

# 2. Google Chrome
Write-Titre '2. Google Chrome'
$chrome = @("$env:ProgramFiles\Google\Chrome\Application\chrome.exe", "${env:ProgramFiles(x86)}\Google\Chrome\Application\chrome.exe", "$env:LOCALAPPDATA\Google\Chrome\Application\chrome.exe") | Where-Object { Test-Path $_ } | Select-Object -First 1
if (-not $chrome) {
    Write-Host 'Google Chrome est introuvable. Installez-le (https://www.google.com/chrome), puis relancez l installation.' -ForegroundColor Red
    Read-Host 'Entree pour fermer'; exit 1
}
Write-Host "OK : $chrome" -ForegroundColor Green

# 3. Site et cle
Write-Titre '3. Site et cle du PC'
$site = Read-Host 'Adresse du site [https://queenpark.tn]'
if ([string]::IsNullOrWhiteSpace($site)) { $site = 'https://queenpark.tn' }
$site = $site.Trim().TrimEnd('/')
Write-Host 'Collez la cle du PC (Administration > Impression automatique). Elle ne s affiche pas a l ecran.'
$cleSecure = Read-Host 'Cle' -AsSecureString
$bstr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($cleSecure)
try { $cle = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($bstr).Trim() } finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($bstr) }
if (-not $cle.StartsWith('qp_')) { Write-Host 'Cette cle ne ressemble pas a une cle Queen Park (elle commence par qp_).' -ForegroundColor Red; Read-Host 'Entree pour fermer'; exit 1 }

# Verification de la cle sans rien prendre dans la file (imprimante signalee "introuvable" le temps du test)
try {
    $r = Invoke-RestMethod -Uri "$site/api/impression/a-imprimer?imprimante=introuvable" -Headers @{ Authorization = "Bearer $cle"; 'X-Version-Script' = 'installation'; Accept = 'application/json' } -TimeoutSec 30
    Write-Host "OK : cle acceptee pour le PC '$($r.poste)', papier $($r.papier)." -ForegroundColor Green
} catch {
    Write-Host "La cle est refusee ou le site est injoignable : $($_.Exception.Message)" -ForegroundColor Red
    Read-Host 'Entree pour fermer'; exit 1
}
# Cle chiffree par Windows pour ce compte (DPAPI) : illisible depuis un autre compte ou un autre PC
ConvertFrom-SecureString -SecureString (ConvertTo-SecureString $cle -AsPlainText -Force) | Set-Content (Join-Path $Dossier 'cle.dat') -Encoding ASCII
$cle = $null

# 4. Imprimante
Write-Titre '4. Imprimante'
$imprimantes = @(Get-Printer | Sort-Object Name)
for ($i = 0; $i -lt $imprimantes.Count; $i++) { Write-Host ("  {0}. {1}   [{2}]" -f ($i + 1), $imprimantes[$i].Name, $imprimantes[$i].PrinterStatus) }
$defaut = [array]::FindIndex([object[]]$imprimantes, [Predicate[object]] { param($p) $p.Name -match 'Smart Tank' })
$choix = Read-Host ("Numero de l imprimante" + $(if ($defaut -ge 0) { " [$($defaut + 1)]" } else { '' }))
if ([string]::IsNullOrWhiteSpace($choix) -and $defaut -ge 0) { $choix = $defaut + 1 }
$imprimante = $imprimantes[[int]$choix - 1].Name
Write-Host "OK : $imprimante" -ForegroundColor Green

# 5. Configuration
@{ site = $site; imprimante = $imprimante; sumatra = $sumatra; navigateur = $chrome; reglages = 'noscale' } | ConvertTo-Json | Set-Content (Join-Path $Dossier 'config.json') -Encoding ASCII
Write-Host 'config.json enregistre.' -ForegroundColor Green

# 6. Tache planifiee : a l ouverture de session, puis chaque minute, sans fenetre
Write-Titre '5. Tache planifiee'
$ps = "$env:SystemRoot\System32\WindowsPowerShell\v1.0\powershell.exe"
$action = New-ScheduledTaskAction -Execute "$env:SystemRoot\System32\conhost.exe" `
    -Argument "--headless `"$ps`" -NoProfile -NonInteractive -ExecutionPolicy Bypass -File `"$(Join-Path $Dossier 'imprimer.ps1')`"" -WorkingDirectory $Dossier
$chaqueMinute = New-ScheduledTaskTrigger -Once -At (Get-Date).AddMinutes(1) -RepetitionInterval (New-TimeSpan -Minutes 1)
$ouverture = New-ScheduledTaskTrigger -AtLogOn -User "$env:USERDOMAIN\$env:USERNAME"
$ouverture.Repetition = $chaqueMinute.Repetition
$reglages = New-ScheduledTaskSettingsSet -MultipleInstances IgnoreNew -ExecutionTimeLimit (New-TimeSpan -Minutes 10) `
    -StartWhenAvailable -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries
$principal = New-ScheduledTaskPrincipal -UserId "$env:USERDOMAIN\$env:USERNAME" -LogonType Interactive -RunLevel Limited
Register-ScheduledTask -TaskName $NomTache -Action $action -Trigger @($chaqueMinute, $ouverture) -Settings $reglages -Principal $principal `
    -Description 'Imprime les fiches de pre-reservation de Queen Park (chaque minute).' -Force | Out-Null
Write-Host "OK : tache '$NomTache' creee." -ForegroundColor Green

# 7. Veille
Write-Titre '6. Mise en veille'
$veille = Read-Host 'Empecher la mise en veille du PC sur secteur ? (O/n)'
if ($veille -notmatch '^[nN]') { powercfg /change standby-timeout-ac 0; Write-Host 'OK : plus de veille sur secteur.' -ForegroundColor Green }

Write-Titre 'Termine'
Write-Host "Le PC passe chaque minute. Journal : $(Join-Path $Dossier 'journal')"
Write-Host 'Pour un essai : sur une fiche de pre-reservation du site, bouton "Imprimer" (ou "Reimprimer").'
Write-Host 'Lancer tout de suite : Start-ScheduledTask -TaskName "Queen Park Impression"'
Read-Host 'Entree pour fermer'
