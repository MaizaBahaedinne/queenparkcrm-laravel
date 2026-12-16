{{--
    Texte SMS d'un message ($champ : ex. « modeles.rappel_reste.sms », $titre) avec un compteur :
    160 caractères par SMS (153 au-delà), 70 (67) dès qu'une lettre sort de l'alphabet GSM (ê, ç, î, émoji, arabe…).
    Même calcul que Sms::parts() ; le compte est fait avant le remplacement des {variables}.
--}}
@php use App\Services\WhatsApp\Sms; @endphp
<div class="mt-3 rounded-lg border border-dashed border-gray-300 bg-gray-50 p-3"
    x-data="{
        n: 0, p: 0, g: true,
        maj(v) {
            const hors = new RegExp('[^' + @js(Sms::GSM.Sms::GSM_DOUBLES) + ']');
            const doubles = new RegExp('[' + @js(Sms::GSM_DOUBLES) + ']', 'g');
            this.g = ! hors.test(v);
            this.n = [...v].length + (this.g ? (v.match(doubles) || []).length : 0);
            const [un, plus] = this.g ? [160, 153] : [70, 67];
            this.p = this.n === 0 ? 0 : (this.n <= un ? 1 : Math.ceil(this.n / plus));
        },
    }" x-init="maj($refs.t.value)">
    <div class="mb-1.5 flex flex-wrap items-center justify-between gap-2">
        <label class="text-sm font-bold text-gray-700"><i class="bi bi-chat-left-text"></i> Texte SMS</label>
        <span class="text-xs font-semibold" x-show="n > 0" x-cloak :class="p > 1 || ! g ? 'text-amber-700' : 'text-emerald-700'">
            <span x-text="n"></span> / <span x-text="g ? 160 : 70"></span> caractères · <span x-text="p"></span> SMS
        </span>
    </div>
    <textarea x-ref="t" @input="maj($event.target.value)" wire:model="{{ $champ }}" rows="3" dir="auto" aria-label="Texte SMS : {{ $titre }}" class="qp-champ text-xs"
        placeholder="Vide : le SMS reprend le texte WhatsApp sans émojis (souvent plusieurs SMS)"></textarea>
    <p class="mt-1 text-xs text-gray-500" x-show="n > 0 && ! g" x-cloak>Une lettre spéciale (ê, ç, î, émoji, arabe…) fait passer le SMS de 160 à 70 caractères.</p>
    <p class="mt-1 text-xs text-gray-500" x-show="n > 0 && g" x-cloak>Les {variables} sont remplacées à l'envoi : un nom ou un montant ajoute quelques caractères.</p>
    @error($champ) <p class="qp-erreur">{{ $message }}</p> @enderror
</div>
