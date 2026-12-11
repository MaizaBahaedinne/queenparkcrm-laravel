<?php

namespace App\Livewire\Client;

use App\Livewire\Client\Concerns\ContratOuvert;
use App\Models\Reservation;
use App\Services\EspaceClient\EspaceClientService;
use App\Services\JourJ\JourJService;
use App\Support\Format;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Documents & paiements du contrat choisi : échéancier (payé, reste, date limite), paiements, documents à imprimer. */
#[Layout('layouts::client')]
#[Title('Documents & paiements')]
class Documents extends Component
{
    use ContratOuvert;

    /** @return array<string, mixed> */
    #[Computed]
    public function donnees(): array
    {
        return app(EspaceClientService::class)->contrat($this->idContrat());
    }

    protected function apresChoixContrat(): void
    {
        unset($this->donnees, $this->documents);
    }

    /** @return list<array{titre: string, detail: string, icone: string, url: string}> */
    #[Computed]
    public function documents(): array
    {
        $d = $this->donnees;
        $c = $d['contrat'];
        $liste = [];
        $ajouter = function (Reservation $r, string $doc, string $titre, string $icone) use (&$liste): void {
            $liste[] = [
                'titre' => $titre, 'detail' => $r->libelleService().' · '.$r->date_reservation->format('d/m/Y'), 'icone' => $icone,
                'url' => route('client.document', [$r->id, $doc]),
            ];
        };

        $lignes = $c->type_service === 'salle' ? collect() : collect([$c]);
        if ($c->type_service === 'salle') {
            if ($c->estPreContrat()) {
                $ajouter($c, 'devis', 'Devis', 'bi-file-earmark-text');
            } else {
                if (round((float) $c->avance, 3) >= (float) config('queenpark.salles.avance_min_contrat')) {
                    $ajouter($c, 'location', 'Contrat de location', 'bi-file-earmark-check');
                }
                $ajouter($c, 'facture', 'Facture', 'bi-receipt-cutoff');
            }
            if ((float) $c->avance > 0) {
                $ajouter($c, 'recu', 'Reçu de paiement (salle)', 'bi-receipt');
            }
            if (app(JourJService::class)->evaluation($c)) {
                $ajouter($c, 'decharge', 'Évaluation & Décharge de Responsabilité', 'bi-clipboard-check');
            }
        }
        foreach ($lignes->concat($d['services']) as $s) {
            if ($s->estAnnulee()) {
                continue;
            }
            $ajouter($s, 'contrat', 'Contrat '.Format::service($s->type_service), 'bi-file-earmark-check');
            if ((float) $s->avance > 0) {
                $ajouter($s, 'recu', 'Reçu de paiement '.Format::service($s->type_service), 'bi-receipt');
            }
        }

        return $liste;
    }

    public function render()
    {
        return view('livewire.client.documents');
    }
}
