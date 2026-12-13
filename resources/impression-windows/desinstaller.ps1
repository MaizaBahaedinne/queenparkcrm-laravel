# Queen Park - retire l'impression automatique de ce PC (tache planifiee, cle, configuration).
# Pensez aussi a supprimer ou desactiver le PC dans Administration > Impression automatique.
# Fichier en ASCII volontairement (PowerShell 5.1).

$Dossier = $PSScriptRoot
Unregister-ScheduledTask -TaskName 'Queen Park Impression' -Confirm:$false -ErrorAction SilentlyContinue
Remove-Item (Join-Path $Dossier 'cle.dat'), (Join-Path $Dossier 'config.json') -Force -ErrorAction SilentlyContinue
Remove-Item (Join-Path $Dossier 'tmp'), (Join-Path $Dossier 'chrome-profil'), (Join-Path $Dossier 'edge-profil') -Recurse -Force -ErrorAction SilentlyContinue
Write-Host 'Impression automatique retiree de ce PC.' -ForegroundColor Green
Read-Host 'Entree pour fermer'
