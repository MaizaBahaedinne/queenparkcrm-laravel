<?php

namespace App\Services\EspaceClient;

use App\Models\Reservation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Contrats d'un numéro de téléphone : tous les contrats principaux (salle, ou service réservé seul) où ce numéro
 * figure en téléphone 1, 2, 3 ou WhatsApp. Le mari, la mariée, la mère… se connectent chacun avec leur numéro.
 * Un contrat dont l'équipe a fermé l'espace client (espace_client_ferme) n'est pas proposé.
 */
class ContratsClient
{
    public const COLONNES = ['telephone', 'telephone2', 'telephone3', 'whatsapp'];

    /** @var array<string, Collection<int, Reservation>> */
    private array $memo = [];

    /** « +216 22 123 456 », « 22123456 (Le marié) » → « 22123456 » ; null si ce n'est pas un numéro tunisien. */
    public static function normaliser(?string $saisie): ?string
    {
        $texte = preg_replace('/\([^()]*\)/u', '', (string) $saisie);
        $chiffres = preg_replace('/\D+/', '', (string) $texte);
        $chiffres = preg_replace('/^(00216|216)(?=\d{8}$)/', '', (string) $chiffres);

        return preg_match('/^[2-9]\d{7}$/', (string) $chiffres) ? $chiffres : null;
    }

    /** Requête des contrats principaux d'un numéro. */
    public function requete(string $telephone): Builder
    {
        return Reservation::query()->whereNull('id_contrat_salle')->where('espace_client_ferme', false)
            ->where(function (Builder $q) use ($telephone) {
                foreach (self::COLONNES as $col) {
                    // chiffres seuls, sans le « (Le marié) » ; le WhatsApp est gardé avec 216 devant
                    $q->orWhereRaw("REGEXP_REPLACE(REGEXP_REPLACE(COALESCE($col, ''), '[(][^)]*[)]', ''), '[^0-9]', '') IN (?, ?, ?)", [$telephone, '216'.$telephone, '00216'.$telephone]);
                }
            });
    }

    /** @return Collection<int, Reservation> du plus proche au plus ancien : à venir d'abord, puis passés */
    public function contrats(string $telephone): Collection
    {
        return $this->memo[$telephone] ??= $this->requete($telephone)->with(['salle', 'services' => fn ($q) => $q->orderBy('date_reservation')->orderBy('heure_debut')])
            ->get()
            ->sortBy(fn (Reservation $r) => [$r->date_reservation->lt(today()) ? 1 : 0, $r->date_reservation->lt(today()) ? -$r->date_reservation->timestamp : $r->date_reservation->timestamp])
            ->values();
    }

    public function existe(string $telephone): bool
    {
        return $this->requete($telephone)->exists();
    }

    /** Le contrat principal est-il à ce numéro ? */
    public function possede(string $telephone, int $idContrat): bool
    {
        return $this->contrats($telephone)->contains('id', $idContrat);
    }

    /** Contrat principal ou service rattaché à un contrat du numéro. */
    public function peutVoir(string $telephone, Reservation $r): bool
    {
        return $this->possede($telephone, (int) ($r->id_contrat_salle ?: $r->id));
    }

    public function oublier(): void
    {
        $this->memo = [];
    }
}
