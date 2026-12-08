<?php

namespace App\Livewire\Client;

use App\Models\CompteClient;
use App\Support\MotDePasse as VerificationMotDePasse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::client')]
#[Title('Mot de passe')]
class MotDePasse extends Component
{
    public string $actuel = '';

    public string $nouveau = '';

    public string $nouveau_confirmation = '';

    public function enregistrer()
    {
        $this->validate([
            'actuel' => 'required|string',
            'nouveau' => 'required|string|min:8|confirmed|different:actuel',
        ], [
            'nouveau.min' => 'Le nouveau mot de passe doit contenir au moins 8 caractères.',
            'nouveau.confirmed' => 'Les deux mots de passe ne sont pas identiques.',
            'nouveau.different' => "Choisissez un mot de passe différent de l'ancien.",
        ], ['actuel' => 'mot de passe actuel', 'nouveau' => 'nouveau mot de passe']);

        /** @var CompteClient $compte */
        $compte = Auth::guard('client')->user();

        if (! VerificationMotDePasse::verifier($this->actuel, (string) $compte->mot_de_passe)) {
            throw ValidationException::withMessages(['actuel' => 'Le mot de passe actuel est incorrect.']);
        }

        $compte->forceFill(['mot_de_passe' => Hash::make($this->nouveau), 'doit_changer' => false])->save();
        $this->masquerMotDePasseProvisoire($compte->id_reservation);
        session()->regenerate();

        return $this->redirectRoute('client.accueil');
    }

    /**
     * 🔑 Le mot de passe provisoire a été envoyé en clair par WhatsApp/SMS (QA R17) :
     * une fois changé, on le masque dans l'historique des messages.
     */
    private function masquerMotDePasseProvisoire(int $idReservation): void
    {
        foreach (['whatsapp_messages', 'sms_messages'] as $table) {
            DB::table($table)
                ->where('id_reservation', $idReservation)
                ->where('message', 'like', '%Mot de passe : %')
                ->where('message', 'not like', '%Mot de passe : ••••••••%')
                ->get(['id', 'message'])
                ->each(fn ($m) => DB::table($table)->where('id', $m->id)->update([
                    'message' => preg_replace('/(Mot de passe : )[^\r\n]*/u', '$1••••••••', $m->message),
                ]));
        }
    }

    public function render()
    {
        return view('livewire.client.mot-de-passe', [
            'premiere_fois' => (bool) Auth::guard('client')->user()->doit_changer,
        ]);
    }
}
