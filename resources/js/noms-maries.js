/**
 * Noms des mariés : « Prénom & Prénom » (même règle que App\Support\NomsMaries côté serveur).
 *   <input wire:model="noms_maries" x-noms-maries>
 * En quittant le champ : « Sami - Rim », « Sami-Rim », « Sami / Rim », « Sami et Rim » → « Sami & Rim ».
 */
export function normaliserNomsMaries(valeur) {
    let v = String(valeur ?? '').replace(/\s+/gu, ' ').trim();
    if (v === '') return v;
    v = v.replace(/\s*(?:&|\+|\/|\s(?:et|and|و)\s|\s[-–—]+\s*|\s*[-–—]+\s)\s*/giu, '&');
    if (!v.includes('&') && (v.match(/[-–—]/gu) || []).length === 1) {
        v = v.replace(/\s*[-–—]\s*/u, '&');
    }
    return v.split('&').map((p) => p.trim()).filter((p) => p !== '').join(' & ');
}

export function nomsMaries(el) {
    el.addEventListener('blur', () => {
        const propre = normaliserNomsMaries(el.value);
        if (propre !== el.value) {
            el.value = propre;
            el.dispatchEvent(new Event('input', { bubbles: true }));
        }
    });
}
