<?php

namespace App\Services\NotesServices;

use App\Models\NoteService;
use App\Models\Utilisateur;
use App\Support\Permissions;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Les notes de l'administration vues par un compte : un serveur reçoit celles de la salle,
 * un partenaire celles de ses services (troupe, limousine, photographe, artistes).
 */
class NotesServices
{
    /** @return list<string> */
    public function servicesDe(Utilisateur $u): array
    {
        if ($u->estServeur()) {
            return ['salle'];
        }
        if (! $u->estPartenaire()) {
            return [];
        }

        return array_values(array_filter(Permissions::SERVICES_PARTENAIRES, fn (string $s) => $u->peutVoir($s)));
    }

    /**
     * Notes encore visibles pour ces services, chacune avec « lue » pour ce compte.
     *
     * @param  list<string>  $services
     * @return Collection<int, NoteService>
     */
    public function notes(Utilisateur $u, array $services): Collection
    {
        $notes = NoteService::query()->visibles()->pour($services)->enOrdre()->get();
        $lues = DB::table('notes_services_lues')->where('id_utilisateur', $u->id)->whereIn('id_note', $notes->pluck('id'))->pluck('id_note')->all();

        return $notes->each(fn (NoteService $n) => $n->setAttribute('lue', in_array($n->id, $lues, true)));
    }

    public function nonLues(Utilisateur $u): int
    {
        $services = $this->servicesDe($u);
        if ($services === []) {
            return 0;
        }

        return NoteService::query()->visibles()->pour($services)
            ->whereNotExists(fn ($q) => $q->from('notes_services_lues')->whereColumn('id_note', 'notes_services.id')->where('id_utilisateur', $u->id))
            ->count();
    }

    /** @param  list<int>|null  $ids  null : toutes les notes visibles du compte */
    public function marquerLues(Utilisateur $u, ?array $ids = null): void
    {
        $ids ??= NoteService::query()->visibles()->pour($this->servicesDe($u))->pluck('id')->all();
        foreach ($ids as $id) {
            DB::table('notes_services_lues')->insertOrIgnore(['id_note' => (int) $id, 'id_utilisateur' => $u->id, 'lu_le' => now()]);
        }
    }
}
