<?php

class Montant
{
    public const MONTANT_MAX_CENTIMES = 9999999999;

    public static function versCentimes(
        $montant,
        bool $permettreDecimalesSupplementairesNulles = true
    ): int
    {
        if (!is_string($montant) && !is_int($montant)) {
            throw new InvalidArgumentException('Le montant doit être décimal.');
        }

        $montant = (string) $montant;

        if (!preg_match('/^([0-9]+)(?:\.([0-9]+))?$/D', $montant, $parties)) {
            throw new InvalidArgumentException('Le format du montant est invalide.');
        }

        $unitesTexte = ltrim($parties[1], '0');
        $unitesTexte = $unitesTexte === '' ? '0' : $unitesTexte;
        $decimales = $parties[2] ?? '';

        if (strlen($decimales) > 2) {
            if (
                !$permettreDecimalesSupplementairesNulles
                || trim(substr($decimales, 2), '0') !== ''
            ) {
                throw new InvalidArgumentException(
                    'Le montant ne peut pas comporter plus de deux décimales.'
                );
            }

            $decimales = substr($decimales, 0, 2);
        }

        $centimesTexte = str_pad($decimales, 2, '0');
        $maximumUnites = (string) intdiv(PHP_INT_MAX, 100);

        if (
            strlen($unitesTexte) > strlen($maximumUnites)
            || (
                strlen($unitesTexte) === strlen($maximumUnites)
                && strcmp($unitesTexte, $maximumUnites) > 0
            )
        ) {
            throw new InvalidArgumentException('Le montant est trop élevé.');
        }

        $unites = (int) $unitesTexte;
        $centimes = (int) $centimesTexte;

        if ($unites > intdiv(PHP_INT_MAX - $centimes, 100)) {
            throw new InvalidArgumentException('Le montant est trop élevé.');
        }

        return $unites * 100 + $centimes;
    }

    public static function enDecimal(int $centimes): string
    {
        if ($centimes < 0) {
            throw new InvalidArgumentException('Le montant ne peut pas être négatif.');
        }

        return intdiv($centimes, 100)
            . '.'
            . str_pad((string) ($centimes % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function ajouterCentimes(int $total, int $montant): int
    {
        if ($total < 0 || $montant < 0 || $total > PHP_INT_MAX - $montant) {
            throw new InvalidArgumentException('Le total dépasse la limite autorisée.');
        }

        return $total + $montant;
    }

    public static function ajouterCentimesSignes(
        int $total,
        int $variation
    ): int {
        if (
            ($variation > 0 && $total > PHP_INT_MAX - $variation)
            || ($variation < 0 && $total < PHP_INT_MIN - $variation)
        ) {
            throw new InvalidArgumentException('Le solde dépasse la limite autorisée.');
        }

        return $total + $variation;
    }

    public static function appliquerPourcentage(int $centimes, int $pourcentage): int
    {
        if ($centimes < 0 || $pourcentage < 0) {
            throw new InvalidArgumentException('Le calcul du montant est invalide.');
        }

        return intdiv($centimes * $pourcentage + 50, 100);
    }

    public static function formaterCentimes(int $centimes): string
    {
        return self::formaterCentimesSansDevise($centimes) . ' €';
    }

    public static function formaterDecimal($montant): string
    {
        if (!is_string($montant) && !is_int($montant)) {
            throw new InvalidArgumentException('Le montant doit être décimal.');
        }

        $montant = (string) $montant;
        $negatif = isset($montant[0]) && $montant[0] === '-';
        $valeurAbsolue = $negatif ? substr($montant, 1) : $montant;
        $centimes = self::versCentimes($valeurAbsolue);

        return ($negatif && $centimes > 0 ? '-' : '')
            . self::formaterCentimesSansDevise($centimes);
    }

    public static function formaterCentimesSansDevise(int $centimes): string
    {
        $negatif = $centimes < 0;
        $centimes = abs($centimes);
        $unites = (string) intdiv($centimes, 100);
        $unitesFormatees = preg_replace('/\B(?=(\d{3})+(?!\d))/', ' ', $unites);

        return ($negatif ? '-' : '')
            . $unitesFormatees
            . ','
            . str_pad((string) ($centimes % 100), 2, '0', STR_PAD_LEFT);
    }
}
