<?php

namespace App\Support;

use App\Models\Prospect;
use App\Models\Reservation;
use App\Services\Messages\MessagesClientsService;
use App\Services\Sav\SavService;

/**
 * 🔔 Pastilles du menu : ce qui attend un traitement (messages non lus, SAV, prospects nouveaux ou à relancer)
 * et, en rouge, les contrats pas soldés à temps (fête dans les 30 jours, comme le clignotement du calendrier), par service.
 * Calculées une seule fois par requête.
 */
class AlertesMenu
{
    /** Module du menu => type de service des réservations. */
    public const SERVICES = ['salles' => 'salle', 'limousine' => 'limousine', 'troupe' => 'troupe', 'prestation' => 'prestation', 'photographe' => 'photographe'];

    /** @return array{nombre: int, titre: string, urgent?: bool}|null */
    public static function pour(string $module): ?array
    {
        $attributs = request()->attributes;
        if (! $attributs->has('alertes_menu')) {
            $attributs->set('alertes_menu', self::toutes());
        }
        $a = $attributs->get('alertes_menu')[$module] ?? null;

        return $a && $a['nombre'] > 0 ? $a : null;
    }

    /** Total d'un groupe de modules (point sur le groupe replié). */
    public static function groupe(array $modules): int
    {
        return collect($modules)->sum(fn ($m) => self::pour($m)['nombre'] ?? 0);
    }

    /** Le groupe contient-il une alerte rouge (contrat pas soldé) ? */
    public static function groupeUrgent(array $modules): bool
    {
        return collect($modules)->contains(fn ($m) => self::pour($m)['urgent'] ?? false);
    }

    /** @return array<string, array{nombre: int, titre: string}> */
    private static function toutes(): array
    {
        $u = auth()->user();
        if (! $u) {
            return [];
        }
        $voit = fn (string $cle) => Modules::accessible($u, $cle);
        $alertes = [];
        if ($voit('messages')) {
            $alertes['messages'] = ['nombre' => MessagesClientsService::nombreNonLus(), 'titre' => 'Messages non lus'];
        }
        if ($voit('sav')) {
            $alertes['sav'] = ['nombre' => SavService::nombreNonLus(), 'titre' => 'Demandes à traiter'];
        }
        if ($voit('prospects')) {
            $nouveaux = Prospect::where('statut', 'nouveau')->count();
            $relances = Prospect::aRelancer()->count();
            $total = Prospect::ouverts()->where(fn ($q) => $q->where('statut', 'nouveau')
                ->orWhere(fn ($r) => $r->whereNotNull('date_relance')->whereDate('date_relance', '<=', today())))->count();
            $alertes['prospects'] = ['nombre' => $total, 'titre' => collect([
                $nouveaux ? $nouveaux.' nouveau'.($nouveaux > 1 ? 'x' : '').' à contacter' : null,
                $relances ? $relances.' à relancer' : null,
            ])->filter()->join(' · ')];
        }

        $services = array_filter(self::SERVICES, fn ($type, $cle) => $voit($cle), ARRAY_FILTER_USE_BOTH);
        if ($services && ! $u->estPartenaire()) {
            $jours = (int) config('queenpark.salles.jours_delai_paiement');
            $impayes = Reservation::query()->actives()->contrats()->whereIn('type_service', array_values($services))
                ->whereDate('date_reservation', '>=', today())->whereDate('date_reservation', '<=', today()->addDays($jours))
                ->whereRaw('ROUND(COALESCE(prix_total, 0) - COALESCE(avance, 0), 3) > 0')
                ->selectRaw('type_service, COUNT(*) n')->groupBy('type_service')->pluck('n', 'type_service');
            foreach ($services as $cle => $type) {
                $n = (int) ($impayes[$type] ?? 0);
                $alertes[$cle] = ['nombre' => $n, 'urgent' => true,
                    'titre' => $n.' contrat'.($n > 1 ? 's' : '').' pas soldé'.($n > 1 ? 's' : '')." (fête dans moins de $jours jours)"];
            }
        }

        return $alertes;
    }
}
