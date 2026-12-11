<?php

namespace App\Core;

use Throwable;

/**
 * Langue de l'interface. Le texte français sert de clé : t('Enregistrer') renvoie le texte français
 * tel quel, ou sa traduction si l'utilisateur a choisi une autre langue et qu'elle existe dans
 * resources/lang/<langue>.php. Un texte sans traduction reste en français (jamais de clé brute).
 */
final class I18n
{
    public const DEFAULT = 'fr';
    /** code => nom affiché dans les préférences (toujours dans sa propre langue) */
    public const LOCALES = ['fr' => 'Français', 'en' => 'English'];

    private static ?string $locale = null;
    /** @var array<string,array<string,string>> */
    private static array $catalogs = [];

    public static function isSupported(mixed $code): bool
    {
        return is_string($code) && isset(self::LOCALES[$code]);
    }

    /** Langue de l'utilisateur connecté (français pour un visiteur ou en ligne de commande). */
    public static function locale(): string
    {
        if (self::$locale !== null) {
            return self::$locale;
        }
        $code = null;
        if (PHP_SAPI !== 'cli') {
            try {
                $code = Gate::user()['pref_langue'] ?? null;
            } catch (Throwable) {
                $code = null;
            }
        }
        return self::$locale = self::isSupported($code) ? $code : self::DEFAULT;
    }

    /** Pour les tests et pour appliquer un changement de langue sans attendre la requête suivante. */
    public static function force(?string $code): void
    {
        self::$locale = $code === null ? null : (self::isSupported($code) ? $code : self::DEFAULT);
    }

    /** @param array<string,scalar> $params remplace {nom} par la valeur */
    public static function t(string $text, array $params = []): string
    {
        $out = $text;
        $loc = self::locale();
        if ($loc !== self::DEFAULT) {
            $out = self::catalog($loc)[$text] ?? $text;
        }
        foreach ($params as $k => $v) {
            $out = str_replace('{' . $k . '}', (string) $v, $out);
        }
        return $out;
    }

    /** @return array<string,string> */
    public static function catalog(string $code): array
    {
        if (!isset(self::$catalogs[$code])) {
            $file = BASE_PATH . '/resources/lang/' . $code . '.php';
            self::$catalogs[$code] = is_file($file) ? (array) require $file : [];
        }
        return self::$catalogs[$code];
    }
}
