<?php

namespace App\Services\Lieux;

use App\Exceptions\RegleMetier;
use App\Models\LieuSauvegarde;
use App\Support\Tunisie;
use Illuminate\Support\Facades\DB;

/** 📍 Base des lieux : ajout, modification, fusion de doublons, compteur d'utilisation. */
class LieuxService
{
    /**
     * @param  array{nom_lieu: string, type: ?string, adresse?: ?string, gouvernorat?: ?string, ville?: ?string, telephone?: ?string, note?: ?string, coords: string}  $d
     *
     * @throws RegleMetier
     */
    public function enregistrer(array $d, ?LieuSauvegarde $lieu = null): LieuSauvegarde
    {
        $nom = mb_substr(trim($d['nom_lieu']), 0, 255);
        if (LieuSauvegarde::typePrive($d['type'] ?? null)) {
            throw new RegleMetier("La maison d'un client ne va pas dans la base des lieux : elle reste seulement sur sa réservation.", 'type');
        }
        if (! Tunisie::contient($d['coords'])) {
            throw new RegleMetier('Placez le lieu sur la carte (en Tunisie).', 'coords');
        }
        $doublon = LieuSauvegarde::whereRaw('LOWER(TRIM(nom_lieu)) = ?', [mb_strtolower($nom)])->when($lieu, fn ($q) => $q->whereKeyNot($lieu->id))->first();
        if ($doublon) {
            throw new RegleMetier("Un lieu porte déjà ce nom : « {$doublon->nom_lieu} »".($doublon->archive ? ' (archivé)' : '').'.', 'nom_lieu');
        }
        [$lat, $lng] = explode(',', $d['coords']);
        $lieu ??= new LieuSauvegarde;
        $lieu->forceFill([
            'nom_lieu' => $nom,
            'type' => ($d['type'] ?? '') ?: null,
            'adresse' => self::texte($d['adresse'] ?? null, 255),
            'gouvernorat' => self::texte($d['gouvernorat'] ?? null, 60),
            'ville' => self::texte($d['ville'] ?? null, 100),
            'telephone' => self::texte($d['telephone'] ?? null, 40),
            'note' => self::texte($d['note'] ?? null, 500),
            'latitude' => (float) $lat,
            'longitude' => (float) $lng,
            'modifie_le' => now(),
        ])->save();

        return $lieu;
    }

    /** Fusion de deux doublons : on garde « $garde » (et ses infos), on ajoute les utilisations de l'autre, puis on le supprime. */
    public function fusionner(LieuSauvegarde $supprime, LieuSauvegarde $garde): void
    {
        if ($supprime->is($garde)) {
            return;
        }
        DB::transaction(function () use ($supprime, $garde) {
            $garde->forceFill([
                'utilisations' => $garde->utilisations + $supprime->utilisations,
                'type' => $garde->type ?: $supprime->type,
                'adresse' => $garde->adresse ?: $supprime->adresse,
                'gouvernorat' => $garde->gouvernorat ?: $supprime->gouvernorat,
                'ville' => $garde->ville ?: $supprime->ville,
                'telephone' => $garde->telephone ?: $supprime->telephone,
                'note' => $garde->note ?: $supprime->note,
                'modifie_le' => now(),
            ])->save();
            $supprime->delete();
        });
    }

    /** Lieu de la base choisi dans un formulaire (par son nom) : +1 utilisation. */
    public static function trouverEtCompter(string $nom): ?LieuSauvegarde
    {
        $nom = mb_strtolower(trim($nom));
        if ($nom === '') {
            return null;
        }
        $lieu = LieuSauvegarde::where('archive', false)->whereRaw('LOWER(TRIM(nom_lieu)) = ?', [$nom])->first();
        $lieu?->increment('utilisations');

        return $lieu;
    }

    /**
     * Point placé sur la carte depuis un trajet, avec « enregistrer » coché : gardé seulement si ce n'est pas une maison de client.
     *
     * @param  array{type?: string, adresse?: string, gouvernorat?: string, ville?: string}  $details
     */
    public static function garderDepuisTrajet(string $nom, string $coords, array $details = []): bool
    {
        if (LieuSauvegarde::typePrive($details['type'] ?? null) || ! Tunisie::contient($coords)) {
            return false;
        }
        [$lat, $lng] = explode(',', $coords);
        $lieu = LieuSauvegarde::whereRaw('LOWER(TRIM(nom_lieu)) = ?', [mb_strtolower(trim($nom))])->first() ?? new LieuSauvegarde(['nom_lieu' => mb_substr(trim($nom), 0, 255)]);
        $lieu->forceFill(array_filter([
            'type' => $lieu->type ?: (($details['type'] ?? '') ?: null),
            'adresse' => $lieu->adresse ?: self::texte($details['adresse'] ?? null, 255),
            'gouvernorat' => $lieu->gouvernorat ?: self::texte($details['gouvernorat'] ?? null, 60),
            'ville' => $lieu->ville ?: self::texte($details['ville'] ?? null, 100),
        ], fn ($v) => $v !== null) + ['latitude' => (float) $lat, 'longitude' => (float) $lng, 'modifie_le' => now()])->save();

        return true;
    }

    private static function texte(?string $v, int $max): ?string
    {
        $v = trim((string) $v);

        return $v === '' ? null : mb_substr($v, 0, $max);
    }
}
