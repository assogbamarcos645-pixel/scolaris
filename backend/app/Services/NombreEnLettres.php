<?php

namespace App\Services;

class NombreEnLettres
{
    private static array $unites = [
        0 => 'zéro',
        1 => 'un',
        2 => 'deux',
        3 => 'trois',
        4 => 'quatre',
        5 => 'cinq',
        6 => 'six',
        7 => 'sept',
        8 => 'huit',
        9 => 'neuf',
        10 => 'dix',
        11 => 'onze',
        12 => 'douze',
        13 => 'treize',
        14 => 'quatorze',
        15 => 'quinze',
        16 => 'seize',
        17 => 'dix-sept',
        18 => 'dix-huit',
        19 => 'dix-neuf',
    ];

    private static array $dizaines = [
        2 => 'vingt',
        3 => 'trente',
        4 => 'quarante',
        5 => 'cinquante',
        6 => 'soixante',
        7 => 'soixante-dix',
        8 => 'quatre-vingt',
        9 => 'quatre-vingt-dix',
    ];

    /**
     * Convertit un montant entier en lettres françaises suivi de la devise FCFA.
     */
    public static function convertir(int $montant): string
    {
        if ($montant === 0) {
            return 'Zéro franc CFA';
        }

        $texte = self::nombreVersLettres($montant);

        // En français : "un million de francs CFA", "deux milliards de francs CFA"
        $dernierMot = strtolower(trim(strrchr(' ' . $texte, ' ')));
        if (in_array($dernierMot, ['million', 'millions', 'milliard', 'milliards'], true)) {
            $devise = 'de francs CFA';
        } else {
            $devise = $montant === 1 ? 'franc CFA' : 'francs CFA';
        }

        // Mettre la première lettre en majuscule
        $texte = mb_strtoupper(mb_substr($texte, 0, 1)) . mb_substr($texte, 1);

        return trim($texte . ' ' . $devise);
    }

    /**
     * Convertit un nombre entier en texte français.
     */
    public static function nombreVersLettres(int $nombre, bool $suivi = false): string
    {
        if ($nombre < 0) {
            return 'moins ' . self::nombreVersLettres(abs($nombre), $suivi);
        }

        if ($nombre < 20) {
            return self::$unites[$nombre];
        }

        if ($nombre < 100) {
            $dizaine = (int) ($nombre / 10);
            $reste = $nombre % 10;

            if ($dizaine === 7) {
                if ($reste === 1) {
                    return 'soixante et onze';
                }

                return 'soixante-' . self::$unites[10 + $reste];
            }

            if ($dizaine === 8) {
                if ($reste === 0) {
                    return $suivi ? 'quatre-vingt' : 'quatre-vingts';
                }

                return 'quatre-vingt-' . self::$unites[$reste];
            }

            if ($dizaine === 9) {
                return 'quatre-vingt-' . self::$unites[10 + $reste];
            }

            if ($reste === 1) {
                return self::$dizaines[$dizaine] . ' et un';
            }

            if ($reste === 0) {
                return self::$dizaines[$dizaine];
            }

            return self::$dizaines[$dizaine] . '-' . self::$unites[$reste];
        }

        if ($nombre < 1000) {
            $centaines = (int) ($nombre / 100);
            $reste = $nombre % 100;

            $prefixe = $centaines === 1 ? 'cent' : self::$unites[$centaines] . ' cent';

            if ($reste === 0) {
                return ($centaines > 1 && ! $suivi) ? $prefixe . 's' : $prefixe;
            }

            return $prefixe . ' ' . self::nombreVersLettres($reste, $suivi);
        }

        if ($nombre < 1000000) {
            $milliers = (int) ($nombre / 1000);
            $reste = $nombre % 1000;

            $prefixe = $milliers === 1 ? 'mille' : self::nombreVersLettres($milliers, true) . ' mille';

            if ($reste === 0) {
                return $prefixe;
            }

            return $prefixe . ' ' . self::nombreVersLettres($reste, $suivi);
        }

        if ($nombre < 1000000000) {
            $millions = (int) ($nombre / 1000000);
            $reste = $nombre % 1000000;

            $prefixe = $millions === 1 ? 'un million' : self::nombreVersLettres($millions, false) . ' millions';

            if ($reste === 0) {
                return $prefixe;
            }

            return $prefixe . ' ' . self::nombreVersLettres($reste, $suivi);
        }

        $milliards = (int) ($nombre / 1000000000);
        $reste = $nombre % 1000000000;

        $prefixe = $milliards === 1 ? 'un milliard' : self::nombreVersLettres($milliards, false) . ' milliards';

        if ($reste === 0) {
            return $prefixe;
        }

        return $prefixe . ' ' . self::nombreVersLettres($reste, $suivi);
    }
}
