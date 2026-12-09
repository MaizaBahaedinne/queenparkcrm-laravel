{{-- Évaluation & Décharge de Responsabilité : même document pour l'équipe (fiche) et pour le couple (espace client).
     Paramètres : $contrat, $evaluation, $entrees, $photoUrl (ou null). --}}
@php
    $date = $contrat->date_reservation?->format('d/m/Y');
    $salle = $contrat->salle?->nom ?? 'Queen Park';
    $maries = $contrat->noms_maries ?: trim($contrat->prenom_client.' '.$contrat->nom_client);
    $qte = fn ($v) => $v !== null && $v !== '' ? $v : '--';
@endphp
<div class="decharge space-y-5 text-sm">
    <dl class="grid gap-x-6 gap-y-1 sm:grid-cols-3">
        <div><dt class="text-xs text-gray-500">Salle</dt><dd class="font-semibold">{{ $salle }}</dd></div>
        <div><dt class="text-xs text-gray-500">Date</dt><dd class="font-semibold">{{ $date }}</dd></div>
        <div><dt class="text-xs text-gray-500">Mariés</dt><dd class="font-semibold">{{ $maries }}</dd></div>
    </dl>

    <div>
        <p class="mb-2 font-semibold">Récapitulatif de consommation <span class="font-normal text-gray-500" dir="rtl" lang="ar">(جرد الاستهلاك)</span></p>
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-center text-sm">
                <thead><tr class="bg-gray-50 text-xs text-gray-600">
                    <th class="border border-gray-200 px-2 py-1.5 text-left">Nature</th><th class="border border-gray-200 px-2 py-1.5">Moment</th>
                    <th class="border border-gray-200 px-2 py-1.5">Entrée</th><th class="border border-gray-200 px-2 py-1.5 text-emerald-700">Consommée</th><th class="border border-gray-200 px-2 py-1.5 text-red-700">Retournée</th>
                </tr></thead>
                <tbody>
                    @forelse ($entrees as $e)
                        <tr>
                            <td class="border border-gray-200 px-2 py-1.5 text-left font-semibold">{{ $e->nature }}</td><td class="border border-gray-200 px-2 py-1.5">{{ $e->moment }}</td>
                            <td class="border border-gray-200 px-2 py-1.5">{{ $qte($e->quantite) }}</td>
                            <td class="border border-gray-200 px-2 py-1.5 font-semibold text-emerald-700">{{ $qte($e->quantite_consommee) }}</td>
                            <td class="border border-gray-200 px-2 py-1.5 font-semibold text-red-700">{{ $qte($e->quantite_restante) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="border border-gray-200 px-2 py-3 text-gray-500">Aucune entrée enregistrée.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div class="space-y-2 text-center">
            <div><p class="text-xs font-semibold text-gray-600">Note Salle <span dir="rtl" lang="ar">(تقييم القاعة)</span></p><x-qp.etoiles :note="$evaluation->note_salle" class="text-2xl" /></div>
            <div><p class="text-xs font-semibold text-gray-600">Note Service <span dir="rtl" lang="ar">(تقييم الخدمة)</span></p><x-qp.etoiles :note="$evaluation->note_service" class="text-2xl" /></div>
        </div>
        <div class="text-center">
            <p class="text-xs font-semibold text-gray-600">Réceptionnaire <span dir="rtl" lang="ar">(مستلم الباقي)</span></p>
            @if ($photoUrl)<img src="{{ $photoUrl }}" alt="Selfie du client" class="photo-recep mx-auto my-1 size-40 rounded-full border-4 border-emerald-600 object-cover">@endif
            <p class="font-semibold">{{ $evaluation->nom_receptionnaire ?: $evaluation->nom_prenom_client ?: '---' }}</p>
            @if ($relation = \App\Services\JourJ\JourJService::RELATIONS[$evaluation->relation_receptionnaire] ?? null)<p class="text-sm text-gray-600">{{ $relation }} des mariés</p>@endif
        </div>
    </div>
    <div>
        <p class="text-xs font-semibold text-gray-600">Remarques <span dir="rtl" lang="ar">(الملاحظات)</span></p>
        <p class="whitespace-pre-wrap">{{ trim((string) $evaluation->remarque) !== '' ? $evaluation->remarque : 'Aucune remarque' }}</p>
    </div>

    <div class="border-t border-gray-200 pt-4">
        <p class="mb-2 font-semibold">Décharge de Responsabilité <span class="font-normal" dir="rtl" lang="ar">(إخلاء مسؤولية)</span></p>
        <p>Je soussigné(e), déclare par la présente que la réception organisée le <b>{{ $date }}</b> dans l'espace <b>{{ $salle }}</b> s'est déroulée avec succès et conformément à mes attentes. Je confirme avoir récupéré les quantités restantes ci-dessus et décharge l'administration de Queen Park de toute responsabilité.</p>
        <p class="mt-2" dir="rtl" lang="ar">أنا الممضي أعلاه، أصرح بموجب هذه الوثيقة أن الحفل الذي أقيم بتاريخ <b><bdi>{{ $date }}</bdi></b> قد تم بنجاح، وأؤكد استلامي للمتبقي المذكور في الجدول أعلاه وأخلي مسؤولية إدارة كوين بارك من أي مطالبة لاحقة.</p>
        <div class="mt-10 hidden justify-between text-center print:flex">
            <div><b>Signature Administration</b><br><br><br>_____________________</div>
            <div><b>Signature Client</b> <span class="text-xs">({{ $evaluation->nom_receptionnaire ?: 'Client' }})</span><br><br><br>_____________________</div>
        </div>
    </div>
</div>
