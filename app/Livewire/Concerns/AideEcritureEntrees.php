<?php

namespace App\Livewire\Concerns;

use App\Support\CorrecteurEntrees;

/**
 * ✍️ Aide d'écriture sur le nom des entrées du couple : quand on quitte le champ « Nature », l'orthographe est corrigée
 * si c'est sûr (avec « Annuler »), sinon des propositions s'affichent. « 40 jus » tapé dans la nature remplit la quantité.
 * Champs pris en charge : plan.{phase}.{étape}.{n}.nature (Entrées & distribution) et lignes.{n}.nature (serveurs).
 */
trait AideEcritureEntrees
{
    /** @var array<string, array{avant: string, suggestions: list<string>}> chemin du champ => correction / propositions */
    public array $aides = [];

    private static function cheminNature(string $chemin): bool
    {
        return (bool) preg_match('/^(plan\.\d+\.\d+\.\d+|lignes\.\d+)\.nature$/', $chemin);
    }

    public function aiderNature(string $chemin): void
    {
        if (! self::cheminNature($chemin) || ! is_string(data_get($this, $chemin))) {
            return;
        }
        $saisie = (string) data_get($this, $chemin);
        // « 40 jus » : le nombre va dans la quantité (si elle est vide)
        $quantite = substr($chemin, 0, -strlen('nature')).'quantite';
        if (preg_match('/^\s*(\d+(?:[.,]\d+)?)\s+(\S.*)$/u', $saisie, $m) && trim((string) data_get($this, $quantite)) === '') {
            data_set($this, $quantite, $m[1]);
            $saisie = $m[2];
        }
        $r = CorrecteurEntrees::corriger($saisie);
        data_set($this, $chemin, $r['texte']);
        if ($r['corrige'] || $r['suggestions']) {
            $this->aides[$chemin] = ['avant' => $r['corrige'] ? trim($saisie) : '', 'suggestions' => $r['suggestions']];
        } else {
            unset($this->aides[$chemin]);
        }
    }

    public function choisirSuggestion(string $chemin, string $valeur): void
    {
        if (self::cheminNature($chemin) && is_string(data_get($this, $chemin))) {
            data_set($this, $chemin, CorrecteurEntrees::nettoyer(mb_substr($valeur, 0, 255)));
            unset($this->aides[$chemin]);
        }
    }

    public function annulerCorrection(string $chemin): void
    {
        if (self::cheminNature($chemin) && ($avant = $this->aides[$chemin]['avant'] ?? '') !== '') {
            data_set($this, $chemin, $avant);
        }
        unset($this->aides[$chemin]);
    }
}
