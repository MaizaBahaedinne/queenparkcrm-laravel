{{-- Style commun des documents A4 portrait (contrats de service, reçus, devis, factures) :
     le même que le contrat de salle — Poppins, violet Queen Park, champagne, perle, ivoire. --}}
<style>
    :root { --violet: #4B1F5C; --aubergine: #211527; --champagne: #C3A477; --champagne-fonce: #9a7b4f; --champagne-clair: #e6d8c0; --ivoire: #EDE5DC; --perle: #F8F5F0; --texte: #2a2230; --gris: #6f6675; --rouge: #9f1239; --vert: #047857; }
    html { line-height: normal; }
    body { margin: 0; background: #e9e4ec; font-family: 'Poppins', 'Segoe UI', sans-serif; color: var(--texte); -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .feuille { width: 210mm; min-height: 297mm; margin: 0 auto 24px; background: #fff; box-shadow: 0 10px 30px rgba(33, 21, 39, .18);
        padding: 12mm 14mm 9mm; font-size: 10.6px; line-height: 1.5; display: flex; flex-direction: column; }
    .feuille::before { content: ''; position: absolute; inset: 0 0 auto; height: 3mm; background: var(--violet); }
    .feuille::after { content: ''; position: absolute; inset: 3mm 0 auto; height: .8mm; background: var(--champagne); }

    /* en-tête */
    .doc-entete { display: flex; align-items: center; gap: 4mm; padding-bottom: 3.5mm; border-bottom: 1px solid var(--ivoire); }
    .doc-entete img { height: 15mm; width: auto; }
    .doc-entete .societe { font-size: 9.4px; color: var(--gris); line-height: 1.5; }
    .doc-entete .societe b { display: block; font-size: 11.5px; font-weight: 600; color: var(--aubergine); }
    .doc-entete .ref { margin-left: auto; text-align: right; background: var(--perle); border: 1px solid var(--ivoire); border-radius: 2.5mm; padding: 2mm 3.4mm; font-size: 9.4px; color: var(--gris); line-height: 1.55; }
    .doc-entete .ref .type { display: block; font-weight: 700; font-size: 14px; color: var(--violet); letter-spacing: .2px; }
    .doc-entete .ref b { color: var(--aubergine); font-weight: 600; }
    .statut { display: inline-block; margin-top: .8mm; font-size: 8.8px; font-weight: 600; border-radius: 10mm; padding: .2mm 2.6mm; }
    .statut.ok { background: #ecfdf5; color: var(--vert); } .statut.du { background: #fff1f2; color: var(--rouge); } .statut.neutre { background: #f8f4fa; color: var(--violet); }

    .doc-titre { text-align: center; margin: 3.5mm 0 0; }
    .doc-titre h1 { font-weight: 700; font-size: 18px; color: var(--violet); letter-spacing: -.2px; margin: 0; }
    .doc-titre .sous { display: inline-block; margin-top: 1.4mm; background: var(--violet); color: #fff; font-weight: 600; font-size: 8.6px; letter-spacing: 1.8px; text-transform: uppercase; border-radius: 10mm; padding: .7mm 3.4mm; }

    /* sections */
    .feuille h3 { font-weight: 600; font-size: 9px; letter-spacing: 1.8px; text-transform: uppercase; color: var(--violet); margin: 3.4mm 0 1.3mm; display: flex; align-items: center; gap: 2mm; }
    .feuille h3 i { display: inline-flex; align-items: center; justify-content: center; width: 5mm; height: 5mm; border-radius: 50%; background: var(--perle); border: 1px solid var(--champagne-clair); color: var(--violet); font-size: 9.5px; }
    .feuille h3::after { content: ''; flex: 1; height: 1px; background: var(--ivoire); }
    .feuille h3 .num { display: inline-flex; align-items: center; justify-content: center; width: 5mm; height: 5mm; border-radius: 50%; background: var(--violet); color: #fff; font-size: 8.4px; letter-spacing: 0; }
    .feuille p { margin: 0; }
    .texte { text-align: justify; color: #3b3340; }
    .texte b { font-weight: 600; color: var(--aubergine); }
    .nb { display: block; margin-top: .8mm; font-size: 9.6px; color: var(--gris); font-style: italic; }

    /* cartes */
    .cartes { display: grid; grid-template-columns: 1fr 1fr; gap: 3mm; margin-top: 3mm; }
    .carte { background: rgba(248, 245, 240, .9); border: 1px solid var(--ivoire); border-radius: 2.5mm; padding: 2mm 3.2mm; font-size: 9.8px; line-height: 1.55; color: #3b3340; }
    .carte .role { font-weight: 600; font-size: 7.8px; letter-spacing: 1.6px; text-transform: uppercase; color: var(--champagne-fonce); }
    .carte .nom { font-weight: 600; font-size: 12.5px; color: var(--aubergine); margin: .2mm 0 .4mm; }
    .carte b { font-weight: 600; color: var(--aubergine); }
    .carte .discret { color: var(--gris); font-size: 9.4px; }

    /* tableaux */
    .feuille table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 10.4px; border: 1px solid var(--ivoire); border-radius: 2.5mm; overflow: hidden; background: rgba(255, 255, 255, .9); }
    .feuille th, .feuille td { padding: 2mm 2.6mm; border-bottom: 1px solid var(--ivoire); vertical-align: top; text-align: left; }
    .feuille tbody tr:last-child td { border-bottom: 0; }
    .feuille thead th { background: var(--perle); color: var(--violet); font-weight: 600; font-size: 7.8px; letter-spacing: 1.2px; text-transform: uppercase; border-bottom: 1px solid var(--champagne-clair); }
    .feuille td b { font-weight: 600; color: var(--aubergine); }
    .feuille .droite { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .feuille .plus { color: var(--vert); font-weight: 600; }
    .feuille .moins { color: var(--rouge); }
    .detail { color: var(--gris); font-size: 9.4px; white-space: pre-line; }

    /* totaux */
    .totaux { width: 62%; margin: 4mm 0 0 auto; border: 1px solid var(--ivoire); border-radius: 2.5mm; overflow: hidden; background: rgba(255, 255, 255, .9); }
    .totaux > div { display: flex; justify-content: space-between; gap: 4mm; padding: 1.8mm 3.4mm; font-size: 10.6px; border-bottom: 1px solid var(--ivoire); }
    .totaux > div:last-child { border-bottom: 0; }
    .totaux span:last-child { font-weight: 600; font-variant-numeric: tabular-nums; color: var(--aubergine); }
    .totaux .fort { background: var(--violet); color: #fff; font-size: 12px; }
    .totaux .fort span, .totaux .fort span:last-child { color: #fff; font-weight: 700; }
    .totaux .paye span { color: var(--vert) !important; }
    .totaux .du span { color: var(--rouge) !important; }

    /* prix en 3 cases (contrats) */
    .prix { display: grid; grid-template-columns: 1.15fr 1fr 1fr; border: 1px solid var(--ivoire); border-radius: 2.5mm; overflow: hidden; background: rgba(255, 255, 255, .9); }
    .prix > div { padding: 1.5mm 3mm; text-align: center; }
    .prix > div + div { border-left: 1px solid var(--ivoire); }
    .prix .lbl { font-size: 7.8px; font-weight: 500; letter-spacing: 1.4px; text-transform: uppercase; color: var(--gris); }
    .prix .val { font-weight: 700; font-size: 13px; margin-top: .2mm; color: var(--aubergine); }
    .prix .total { background: var(--violet); } .prix .total .lbl { color: var(--champagne-clair); } .prix .total .val { color: #fff; }

    .liste { margin: 0; padding: 0; list-style: none; }
    .liste li { position: relative; padding-left: 4.5mm; margin-bottom: .3mm; color: #3b3340; }
    .liste li::before { content: ''; position: absolute; left: .8mm; top: 2.1mm; width: 1.6mm; height: 1.6mm; border-radius: 50%; background: var(--champagne); }
    .liste b { font-weight: 600; color: var(--aubergine); }
    .alerte { border-left: 2.5px solid var(--rouge); background: #fff1f2; padding: 1.8mm 3mm; border-radius: 0 2mm 2mm 0; color: #3b3340; }
    .alerte b { color: var(--rouge); font-weight: 600; }
    .mention { margin-top: 4mm; font-size: 9.8px; color: var(--gris); background: var(--perle); border: 1px solid var(--ivoire); border-radius: 2.5mm; padding: 2.2mm 3.4mm; }
    .mention b { color: var(--aubergine); font-weight: 600; }

    /* espace client (QR) */
    .espace { display: flex; gap: 3.4mm; align-items: center; background: var(--aubergine); color: #fff; border-radius: 2.5mm; padding: 2.2mm 3.2mm; margin-top: 3mm; }
    .espace .qr { flex-shrink: 0; width: 20mm; height: 20mm; background: #fff; border-radius: 1.6mm; padding: 1mm; }
    .espace .qr svg { width: 100%; height: 100%; display: block; }
    .espace .lbl { font-weight: 600; font-size: 7.8px; letter-spacing: 1.6px; text-transform: uppercase; color: var(--champagne); }
    .espace .grand { font-weight: 600; font-size: 11.5px; }
    .espace .petit { font-size: 9.2px; color: #d9cfe0; line-height: 1.5; }
    .espace .petit b { color: #fff; letter-spacing: 1.2px; font-weight: 700; }

    /* signatures et pied */
    .signatures { margin-top: auto; padding-top: 3.5mm; display: grid; grid-template-columns: 1fr 1fr; gap: 4mm; }
    .fait { grid-column: span 2; text-align: right; font-size: 10px; color: var(--gris); }
    .fait b { color: var(--aubergine); font-weight: 600; }
    .sig { border: 1px dashed var(--champagne); border-radius: 2.5mm; height: 27mm; padding: 1.6mm 2.8mm; font-size: 8.8px; color: var(--gris); background: rgba(248, 245, 240, .6); }
    .sig b { display: block; color: var(--violet); font-weight: 600; font-size: 11px; }
    .pied { margin-top: 3mm; padding-top: 1.6mm; border-top: 1px solid var(--ivoire); display: flex; justify-content: space-between; font-size: 7.8px; color: #a59cab; }

    @media print {
        @page { size: A4 portrait; margin: 0; }
        html, body { background: #fff !important; margin: 0 !important; padding: 0 !important; }
        .barre { display: none !important; }
        .feuille { margin: 0; box-shadow: none; width: 210mm; min-height: 297mm; }
    }
    @media screen and (max-width: 900px) { .feuille { width: auto; min-height: 0; margin: 10px; padding: 18px; } }
</style>
