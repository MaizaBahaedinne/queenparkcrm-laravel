<?php

namespace App\Services\Clients;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

/**
 * 📱 Scan de la pièce d'identité par téléphone pour le formulaire de contrat ouvert sur le PC.
 *
 * Le PC ouvre une session (lien secret de 15 minutes, montré en QR code) ; le téléphone filme le recto et le verso,
 * lit la carte sur place (OCR dans le navigateur du téléphone : aucune image ne quitte le téléphone) et envoie
 * seulement le texte lu ; le PC le récupère une fois, puis la session est effacée.
 */
final class ScanCin
{
    public const MINUTES = 15;

    public function ouvrir(int $idUtilisateur): string
    {
        $jeton = Str::random(40);
        Cache::put(self::cle($jeton), ['user' => $idUtilisateur, 'etat' => 'attente', 'donnees' => null], now()->addMinutes(self::MINUTES));

        return $jeton;
    }

    /** @return array{user: int, etat: string, donnees: ?array<string, string>}|null */
    public function session(string $jeton): ?array
    {
        return preg_match('/^[A-Za-z0-9]{40}$/', $jeton) ? Cache::get(self::cle($jeton)) : null;
    }

    /** État vu du PC : attente · telephone (page ouverte) · recu ; null si expirée ou pas à lui. */
    public function etat(string $jeton, int $idUtilisateur): ?string
    {
        $s = $this->session($jeton);

        return $s && $s['user'] === $idUtilisateur ? $s['etat'] : null;
    }

    public function marquerOuvert(string $jeton): bool
    {
        $s = $this->session($jeton);
        if (! $s || $s['etat'] === 'recu') {
            return false;
        }
        $s['etat'] === 'attente' && Cache::put(self::cle($jeton), ['etat' => 'telephone'] + $s, now()->addMinutes(self::MINUTES));

        return true;
    }

    /** @param array<string, mixed> $donnees */
    public function deposer(string $jeton, array $donnees): bool
    {
        $s = $this->session($jeton);
        if (! $s || $s['etat'] === 'recu') {
            return false;
        }
        Cache::put(self::cle($jeton), ['etat' => 'recu', 'donnees' => self::nettoyer($donnees)] + $s, now()->addMinutes(self::MINUTES));

        return true;
    }

    /** @return array<string, string>|null le résultat, une seule fois */
    public function recuperer(string $jeton, int $idUtilisateur): ?array
    {
        $s = $this->session($jeton);
        if (! $s || $s['user'] !== $idUtilisateur || $s['etat'] !== 'recu') {
            return null;
        }
        Cache::forget(self::cle($jeton));

        return $s['donnees'];
    }

    public function fermer(string $jeton): void
    {
        $this->session($jeton) && Cache::forget(self::cle($jeton));
    }

    /**
     * Champs du formulaire, nettoyés : rien d'autre n'est gardé.
     *
     * @param  array<string, mixed>  $d
     * @return array<string, string>
     */
    public static function nettoyer(array $d): array
    {
        $texte = fn (string $k, int $max) => mb_substr(trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) ($d[$k] ?? '')))), 0, $max);
        $propre = [
            'cin' => mb_substr((string) preg_replace('/[^0-9A-Za-z]/', '', (string) ($d['cin'] ?? '')), 0, 20),
            'nom_client' => $texte('nom_client', 100),
            'prenom_client' => $texte('prenom_client', 100),
            'adresse' => $texte('adresse', 500),
            'wilaya' => in_array($d['wilaya'] ?? null, (array) config('queenpark.wilayas'), true) ? (string) $d['wilaya'] : '',
            'date_delivrance' => '',
        ];
        $date = trim((string) ($d['date_delivrance'] ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            try {
                $c = Carbon::createFromFormat('!Y-m-d', $date);
                $propre['date_delivrance'] = $c->format('Y-m-d') === $date && $c->year >= 1960 && ! $c->isFuture() ? $date : '';
            } catch (Throwable) {
            }
        }

        return array_filter($propre, fn ($v) => $v !== '');
    }

    private static function cle(string $jeton): string
    {
        return 'scan-cin:'.$jeton;
    }
}
