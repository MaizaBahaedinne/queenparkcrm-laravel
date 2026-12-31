<?php

namespace App\Services\EspaceClient;

use App\Models\EspaceClient;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * 📊 Journal de l'espace client (statistiques d'usage) : ce que les clients ouvrent et font.
 * Rien n'est noté pendant la démo de la remise du contrat (écran tourné vers le client, lecture seule).
 */
class Journal
{
    /** Pages de l'espace (nom de route sans « client. ») → libellé, icône. */
    public const PAGES = [
        'accueil' => ['Accueil', 'bi-house-heart'],
        'contrat' => ['Mon contrat', 'bi-file-earmark-text'],
        'documents' => ['Documents', 'bi-folder2-open'],
        'preparation' => ['Préparer mon mariage', 'bi-list-check'],
        'invitations' => ['Mes invitations', 'bi-envelope-heart'],
        'messagerie' => ['Messagerie', 'bi-chat-dots'],
        'sav' => ['Service après-vente', 'bi-tools'],
        'soiree' => ['Ma soirée', 'bi-stars'],
        'limousine' => ['Limousine', 'bi-car-front'],
        'avis' => ['Mon avis', 'bi-star'],
    ];

    /** Actions → libellé, icône. */
    public const ACTIONS = [
        'connexion' => ['Connexion', 'bi-box-arrow-in-right'],
        'document' => ['Document téléchargé', 'bi-download'],
        'message' => ['Message envoyé', 'bi-send'],
        'sav' => ['Demande SAV envoyée', 'bi-tools'],
        'preparation' => ['Préparation enregistrée', 'bi-check2-square'],
        'avis' => ['Avis donné', 'bi-star-fill'],
        'invitation_modifiee' => ['Carte d\'invitation modifiée', 'bi-pencil'],
        'invitation_lien' => ['Lien d\'invitation copié', 'bi-link-45deg'],
        'invitation_partagee' => ['Invitation envoyée', 'bi-share-fill'],
        'invitation_vue' => ['Carte ouverte par un invité', 'bi-eye'],
    ];

    public static function page(string $cle, ?int $idReservation = null): void
    {
        self::noter('page', $cle, null, $idReservation);
    }

    public static function action(string $cle, ?string $detail = null, ?int $idReservation = null, ?EspaceClient $compte = null): void
    {
        self::noter('action', $cle, $detail, $idReservation, $compte);
    }

    /** Un invité ouvre la carte d'invitation (pas de compte). */
    public static function carteOuverte(int $idReservation, bool $personnalisee): void
    {
        self::noter('action', 'invitation_vue', $personnalisee ? 'personnalisée' : 'générale', $idReservation, null, false);
    }

    private static function noter(string $type, string $cle, ?string $detail, ?int $idReservation, ?EspaceClient $compte = null, bool $client = true): void
    {
        if (app()->bound('qp.demo-espace-client')) {
            return;
        }
        try {
            if ($client) {
                $compte ??= Auth::guard('client')->user();
                if (! $compte instanceof EspaceClient) {
                    return;
                }
                $idReservation ??= $compte->id_reservation;
            }
            $agent = (string) request()->userAgent();
            DB::table('espace_client_journal')->insert([
                'id_espace' => $compte?->id,
                'id_reservation' => $idReservation,
                'type' => $type,
                'cle' => mb_substr($cle, 0, 40),
                'detail' => $detail === null ? null : mb_substr($detail, 0, 60),
                'appareil' => $agent === '' ? null : (preg_match('/Mobi|Android|iPhone|iPad/i', $agent) ? 'mobile' : 'ordinateur'),
                'cree_le' => now(),
            ]);
        } catch (Throwable $e) {
            report($e); // une statistique ratée ne bloque jamais le client
        }
    }
}
