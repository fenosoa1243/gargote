<?php

namespace App\Services;

final class FormValidator
{
    public const MAX_PRICE = 10000000;

    /** Texte sur une ligne : caractères de contrôle retirés, espaces réduits. */
    public static function line(mixed $v): string
    {
        if (!is_string($v)) {
            return '';
        }
        $v = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $v) ?? '';
        return trim(preg_replace('/\s+/u', ' ', $v) ?? '');
    }

    /** Texte sur plusieurs lignes : seuls les retours à la ligne sont conservés. */
    public static function text(mixed $v): string
    {
        if (!is_string($v)) {
            return '';
        }
        $v = str_replace("\r\n", "\n", $v);
        return trim(preg_replace('/[^\P{C}\n]+/u', '', $v) ?? '');
    }

    /** Numéro normalisé (sans séparateurs, +261 devient 0), ou null s'il est invalide. */
    public static function phone(string $raw): ?string
    {
        $p = preg_replace('/[\s.\-()]/', '', $raw) ?? '';
        if (preg_match('/^(?:\+|00)?261(\d{9})$/', $p, $m)) {
            return '0' . $m[1];
        }
        return preg_match('/^\+?\d{9,15}$/', $p) ? $p : null;
    }

    public static function customer(array $in): array
    {
        $e      = [];
        $nom    = self::line($in['nom'] ?? '');
        $prenom = self::line($in['prenom'] ?? '');
        $tel    = self::line($in['telephone'] ?? '');
        $adr    = self::line($in['adresse'] ?? '');
        $name   = "/^\p{L}[\p{L}\p{M} '’.\-]*$/u";
        $msg    = 'ne peut contenir que des lettres, espaces, tirets et apostrophes.';

        if ($nom === '') {
            $e['nom'] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($nom) > 100) {
            $e['nom'] = 'Le nom est trop long (100 caractères maximum).';
        } elseif (!preg_match($name, $nom)) {
            $e['nom'] = "Le nom $msg";
        }

        if ($prenom !== '') {
            if (mb_strlen($prenom) > 100) {
                $e['prenom'] = 'Le prénom est trop long (100 caractères maximum).';
            } elseif (!preg_match($name, $prenom)) {
                $e['prenom'] = "Le prénom $msg";
            }
        }

        if ($tel !== '') {
            $norm = self::phone($tel);
            if ($norm === null) {
                $e['telephone'] = 'Numéro de téléphone invalide (exemple : 034 12 345 67 ou +261 34 12 345 67).';
            } else {
                $tel = $norm;
            }
        }

        if (mb_strlen($adr) > 255) {
            $e['adresse'] = "L'adresse est trop longue (255 caractères maximum).";
        }

        return [
            'data' => [
                'nom'       => $nom,
                'prenom'    => $prenom,
                'telephone' => $tel === '' ? null : $tel,
                'adresse'   => $adr === '' ? null : $adr,
            ],
            'errors' => $e,
        ];
    }

    public static function category(array $in): array
    {
        $e    = [];
        $nom  = self::line($in['nom'] ?? '');
        $desc = self::text($in['description'] ?? '');

        if ($nom === '') {
            $e['nom'] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($nom) < 2) {
            $e['nom'] = 'Le nom doit contenir au moins 2 caractères.';
        } elseif (mb_strlen($nom) > 100) {
            $e['nom'] = 'Le nom est trop long (100 caractères maximum).';
        }
        if (mb_strlen($desc) > 500) {
            $e['description'] = 'La description est trop longue (500 caractères maximum).';
        }

        return [
            'data'   => ['nom' => $nom, 'description' => $desc === '' ? null : $desc],
            'errors' => $e,
        ];
    }

    public static function product(array $in): array
    {
        $e    = [];
        $nom  = self::line($in['nom'] ?? '');
        $desc = self::text($in['description'] ?? '');
        $cat  = self::line($in['category_id'] ?? '');
        $type = self::line($in['type'] ?? '');
        $prix = is_string($in['prix'] ?? null) ? (preg_replace('/[\s\x{00A0}\x{202F}]+/u', '', $in['prix']) ?? '') : '';

        if ($nom === '') {
            $e['nom'] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($nom) < 2) {
            $e['nom'] = 'Le nom doit contenir au moins 2 caractères.';
        } elseif (mb_strlen($nom) > 100) {
            $e['nom'] = 'Le nom est trop long (100 caractères maximum).';
        }

        if (mb_strlen($desc) > 1000) {
            $e['description'] = 'La description est trop longue (1000 caractères maximum).';
        }

        $catId = 0;
        if ($cat === '') {
            $e['category_id'] = 'Choisissez une catégorie.';
        } elseif (!ctype_digit($cat) || strlen($cat) > 12 || (int) $cat < 1) {
            $e['category_id'] = 'Catégorie invalide.';
        } else {
            $catId = (int) $cat;
        }

        if (!in_array($type, ['plat', 'boisson'], true)) {
            $e['type'] = 'Choisissez « Plat » ou « Boisson ».';
        }

        $price = 0;
        if ($prix === '') {
            $e['prix'] = 'Le prix est obligatoire.';
        } elseif (!ctype_digit($prix)) {
            $e['prix'] = 'Le prix doit être un nombre entier positif, en Ariary (exemple : 7500).';
        } else {
            $digits = ltrim($prix, '0');
            $price  = $digits === '' ? 0 : (strlen($digits) > 9 ? PHP_INT_MAX : (int) $digits);
            if ($price < 1) {
                $e['prix'] = 'Le prix doit être supérieur à 0.';
            } elseif ($price > self::MAX_PRICE) {
                $e['prix'] = 'Le prix ne peut pas dépasser 10 000 000 Ar.';
            }
        }

        // Stock : vide = non suivi ; sinon entier >= 0. Seuil d'alerte : entier >= 0 (5 par défaut).
        $stockRaw = is_string($in['stock'] ?? null) ? preg_replace('/[\s\x{00A0}\x{202F}]+/u', '', $in['stock']) : '';
        $stock    = null;
        if ($stockRaw !== '' && $stockRaw !== null) {
            if (!ctype_digit($stockRaw) || strlen($stockRaw) > 6) {
                $e['stock'] = 'Le stock doit être un nombre entier positif ou nul (999 999 maximum), ou rester vide si non suivi.';
            } else {
                $stock = (int) $stockRaw;
            }
        }
        $seuilRaw = is_string($in['seuil_alerte'] ?? null) ? preg_replace('/[\s\x{00A0}\x{202F}]+/u', '', $in['seuil_alerte']) : '';
        $seuil    = 5;
        if ($seuilRaw !== '' && $seuilRaw !== null) {
            if (!ctype_digit($seuilRaw) || strlen($seuilRaw) > 6) {
                $e['seuil_alerte'] = "Le seuil d'alerte doit être un nombre entier positif ou nul (999 999 maximum).";
            } else {
                $seuil = (int) $seuilRaw;
            }
        }

        return [
            'data' => [
                'nom'          => $nom,
                'description'  => $desc === '' ? null : $desc,
                'category_id'  => $catId,
                'type'         => $type,
                'prix'         => $price,
                'disponible'   => ($in['disponible'] ?? '') === '1' ? 1 : 0,
                'stock'        => $stock,
                'seuil_alerte' => $seuil,
            ],
            'errors' => $e,
        ];
    }
}