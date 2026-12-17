<?php

namespace App\Support;

use App\Models\Prospect;
use App\Services\Messages\MessagesClientsService;
use App\Services\Sav\SavService;

/**
 * 🔔 Pastilles du menu : ce qui attend un traitement (messages non lus, SAV, prospects nouveaux ou à relancer).
 * Calculées une seule fois par requête.
 */
class AlertesMenu
{
    /** @return array{nombre: int, titre: string}|null */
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

        return $alertes;
    }
}
