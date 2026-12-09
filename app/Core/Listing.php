<?php

namespace App\Core;

use DateTimeImmutable;
use DateTimeZone;
use PDO;

final class Listing
{
    public const PER_PAGE_OPTIONS = [10, 25, 50, 100];
    public const DEFAULT_PER_PAGE = 10;

    /**
     * $cfg :
     *  select        colonnes (sans le mot SELECT)
     *  from          tables et jointures (sans le mot FROM)
     *  where         conditions (liste de chaînes, liées par AND)
     *  params        paramètres nommés de ces conditions
     *  sorts         clé de tri => expression SQL (liste blanche)
     *  default_sort, default_dir, tiebreak
     *  filtered      true si un filtre ou une recherche est actif
     *
     * $get : paramètres d'URL bruts, jamais utilisés tels quels dans le SQL.
     */
    public static function run(PDO $db, array $cfg, array $get): array
    {
        $sorts = $cfg['sorts'];

        $sort = $get['sort'] ?? null;
        if (!is_string($sort) || !isset($sorts[$sort])) {
            $sort = $cfg['default_sort'];
        }
        $dir = $get['dir'] ?? null;
        if ($dir !== 'asc' && $dir !== 'desc') {
            $dir = $sort === $cfg['default_sort'] ? $cfg['default_dir'] : 'asc';
        }

        $perPage = (int) ($get['per_page'] ?? 0);
        if (!in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = self::preferredPerPage();
        }
        $page = max(1, (int) ($get['page'] ?? 1));

        $whereSql = $cfg['where'] ? 'WHERE ' . implode(' AND ', $cfg['where']) : '';

        $stmt = $db->prepare("SELECT COUNT(*) FROM {$cfg['from']} $whereSql");
        $stmt->execute($cfg['params']);
        $total = (int) $stmt->fetchColumn();

        $pages  = max(1, (int) ceil($total / $perPage));
        $page   = min($page, $pages);
        $offset = ($page - 1) * $perPage;

        // $sorts[$sort], $dir, $perPage et $offset viennent de listes blanches ou d'entiers
        $stmt = $db->prepare(
            "SELECT {$cfg['select']} FROM {$cfg['from']} $whereSql
             ORDER BY {$sorts[$sort]} $dir, {$cfg['tiebreak']} $dir
             LIMIT $perPage OFFSET $offset"
        );
        $stmt->execute($cfg['params']);
        $rows = $stmt->fetchAll();

        return [
            'rows'     => $rows,
            'total'    => $total,
            'page'     => $page,
            'pages'    => $pages,
            'per_page' => $perPage,
            'sort'     => $sort,
            'dir'      => $dir,
            'from'     => $total > 0 ? $offset + 1 : 0,
            'to'       => $offset + count($rows),
            'filtered' => (bool) ($cfg['filtered'] ?? false),
        ];
    }

    /** Taille de page choisie dans « Mes préférences » (sinon la valeur par défaut). */
    private static function preferredPerPage(): int
    {
        if (PHP_SAPI === 'cli') {   // scripts de test : pas de session
            return self::DEFAULT_PER_PAGE;
        }
        try {
            $pref = (int) (Gate::user()['pref_per_page'] ?? 0);
        } catch (\Throwable) {
            $pref = 0;
        }
        return in_array($pref, self::PER_PAGE_OPTIONS, true) ? $pref : self::DEFAULT_PER_PAGE;
    }

    /** Texte nettoyé : chaîne, sans espaces autour, longueur limitée. */
    public static function text(array $get, string $key, int $max = 100): string
    {
        $v = $get[$key] ?? '';
        return is_string($v) ? mb_substr(trim($v), 0, $max) : '';
    }

    /** Valeur autorisée, sinon chaîne vide (le filtre est alors ignoré). */
    public static function choice(array $get, string $key, array $allowed): string
    {
        $v = $get[$key] ?? '';
        return (is_string($v) && in_array($v, $allowed, true)) ? $v : '';
    }

    /** Date AAAA-MM-JJ valide, sinon null. */
    public static function date(array $get, string $key): ?string
    {
        $v = self::text($get, $key, 10);
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $v);
        return ($d && $d->format('Y-m-d') === $v) ? $v : null;
    }

    /**
     * Début d'un jour (ou du lendemain si $nextDay) en heure locale, converti en UTC.
     * Sert à comparer avec created_at stocké en UTC.
     */
    public static function utcBounds(string $day, bool $nextDay): string
    {
        $tz = new DateTimeZone((string) Config::get('app.display_timezone', 'UTC'));
        $d  = new DateTimeImmutable($day . ' 00:00:00', $tz);
        if ($nextDay) {
            $d = $d->modify('+1 day');
        }
        return $d->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    /**
     * Condition de recherche (OR sur plusieurs colonnes) avec paramètres liés.
     * % et _ saisis par l'utilisateur sont échappés. Un nombre cherche aussi l'identifiant.
     */
    public static function search(array $columns, string $q, array &$params, string $prefix = 's', ?string $idColumn = null): string
    {
        $like  = '%' . addcslashes($q, '%_\\') . '%';
        $parts = [];
        foreach (array_values($columns) as $i => $col) {
            $parts[] = "$col LIKE :{$prefix}{$i} ESCAPE '\\'";
            $params["{$prefix}{$i}"] = $like;
        }
        if ($idColumn !== null && ctype_digit($q)) {
            $parts[] = "$idColumn = :{$prefix}id";
            $params["{$prefix}id"] = (int) $q;
        }
        return '(' . implode(' OR ', $parts) . ')';
    }
}