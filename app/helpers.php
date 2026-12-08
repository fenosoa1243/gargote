<?php

use App\Core\Config;
use App\Core\Csrf;
use App\Core\View;
use App\Core\Gate;
use App\Core\Listing;
use App\Core\FormGuard;

function config(string $key, mixed $default = null): mixed
{
    return Config::get($key, $default);
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
}

function old(string $key, string $default = ''): string
{
    return (string) (View::$old[$key] ?? $default);
}

function field_error(string $key): ?string
{
    return View::$errors[$key] ?? null;
}

function asset(string $path): string
{
    return '/assets/' . ltrim($path, '/');
}


function current_user(): ?array
{
    return Gate::user();
}

function can(string $permission): bool
{
    return Gate::can($permission);
}

/** @param string|string[] $roles */
function has_role(string|array $roles): bool
{
    return Gate::hasRole($roles);
}

function role_label(string $role): string
{
    return Gate::LABELS[$role] ?? ucfirst($role);
}

/** Entrées de menu visibles pour l'utilisateur courant. */
function menu_items(): array
{
    return array_values(array_filter(
        config('navigation', []),
        fn (array $item) => $item['permission'] === null || Gate::can($item['permission'])
    ));
}

function nav_active(string $url): bool
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    return $path === $url || str_starts_with($path, $url . '/');
}

/** Entrées de menu regroupées par section (sections vides ignorées). */
function menu_groups(): array
{
    $groups = [];
    foreach (menu_items() as $item) {
        $groups[$item['group'] ?? 'Menu'][] = $item;
    }
    return $groups;
}

/** Chemin de redirection sûr : interne uniquement (évite les redirections ouvertes). */
function safe_path(mixed $path, string $fallback = '/accueil'): string
{
    if (!is_string($path) || $path === '' || $path[0] !== '/'
        || str_starts_with($path, '//')
        || preg_match('/[\\\\\x00-\x1f]/', $path)
        || preg_match('#^/(login|register|logout|forgot-password|reset-password)(/|\?|$)#', $path)) {
        return $fallback;
    }
    return $path;
}

/** Inclut un morceau de vue réutilisable. */
function partial(string $name, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require BASE_PATH . "/resources/views/partials/$name.php";
}

/** Paramètre d'URL sous forme de chaîne ('' s'il est absent ou s'il s'agit d'un tableau). */
function get_param(string $key): string
{
    return is_string($_GET[$key] ?? null) ? $_GET[$key] : '';
}

/** URL courante avec modifications ; null ou '' retire le paramètre. */
function list_url(array $changes = []): string
{
    $path   = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $params = array_merge(array_filter($_GET, 'is_string'), $changes);
    $params = array_filter($params, fn ($v) => $v !== null && $v !== '');
    if ((int) ($params['page'] ?? 1) <= 1) {
        unset($params['page']);
    }
    return $path . ($params ? '?' . http_build_query($params) : '');
}

/** En-tête de colonne triable. */
function sort_header(string $key, string $label, array $list, string $class = ''): string
{
    $active = $list['sort'] === $key;
    $next   = ($active && $list['dir'] === 'asc') ? 'desc' : 'asc';
    $url    = list_url(['sort' => $key, 'dir' => $next, 'page' => null]);
    $arrow  = $active ? ($list['dir'] === 'asc' ? '▲' : '▼') : '';
    $aria   = $active ? ($list['dir'] === 'asc' ? 'ascending' : 'descending') : 'none';

    return '<th scope="col" aria-sort="' . $aria . '"' . ($class ? ' class="' . e($class) . '"' : '') . '>'
        . '<a class="sort" href="' . e($url) . '">' . e($label) . ' <span class="arrow">' . $arrow . '</span></a></th>';
}

/** Champs cachés qui conservent le tri lors d'une recherche ou d'un filtre. */
function list_hidden(array $list): string
{
    return '<input type="hidden" name="sort" value="' . e($list['sort']) . '">'
         . '<input type="hidden" name="dir" value="' . e($list['dir']) . '">';
}

function per_page_select(array $list): string
{
    $html = '<div class="field-inline"><label for="per_page">Lignes par page</label>'
          . '<select id="per_page" name="per_page" data-auto-submit>';
    foreach (Listing::PER_PAGE_OPTIONS as $n) {
        $html .= '<option value="' . $n . '"' . ($n === $list['per_page'] ? ' selected' : '') . '>' . $n . '</option>';
    }
    return $html . '</select></div>';
}

/** Liste déroulante de filtre (valeur => libellé). */
function filter_select(string $name, string $label, array $options, string $allLabel = 'Tous'): string
{
    $current = get_param($name);
    $html = '<div class="field-inline"><label for="f_' . e($name) . '">' . e($label) . '</label>'
          . '<select id="f_' . e($name) . '" name="' . e($name) . '" data-auto-submit>'
          . '<option value="">' . e($allLabel) . '</option>';
    foreach ($options as $value => $text) {
        $html .= '<option value="' . e((string) $value) . '"' . ((string) $value === $current ? ' selected' : '') . '>'
               . e((string) $text) . '</option>';
    }
    return $html . '</select></div>';
}

/** Bouton « Réinitialiser » : visible seulement si l'URL contient des paramètres. */
function list_reset_link(): string
{
    $active = array_filter(array_filter($_GET, 'is_string'), fn ($v) => $v !== '');
    if (!$active) {
        return '';
    }
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    return '<a class="btn btn-outline btn-sm" href="' . e($path) . '">Réinitialiser</a>';
}

/** Numéros de page à afficher : 1, dernière, et la page courante ±2 (null = « … »). */
function page_window(int $page, int $pages): array
{
    $set = array_unique(array_filter(
        [1, $pages, $page - 2, $page - 1, $page, $page + 1, $page + 2],
        fn ($p) => $p >= 1 && $p <= $pages
    ));
    sort($set);
    $out = [];
    $prev = 0;
    foreach ($set as $p) {
        if ($p - $prev > 1) {
            $out[] = null;
        }
        $out[] = $p;
        $prev = $p;
    }
    return $out;
}

function ariary(int|string|null $n): string
{
    return number_format((int) $n, 0, ',', "\u{00A0}") . "\u{00A0}Ar";
}

/** Date stockée en UTC, affichée en heure locale. */
function fmt_date(?string $utc, bool $withTime = false): string
{
    if (!$utc) {
        return '—';
    }
    try {
        $d = new DateTimeImmutable($utc, new DateTimeZone('UTC'));
        $d = $d->setTimezone(new DateTimeZone((string) config('app.display_timezone', 'UTC')));
        return $d->format($withTime ? 'd/m/Y H:i' : 'd/m/Y');
    } catch (\Throwable) {
        return $utc;
    }
}

function full_name(?string $prenom, ?string $nom): string
{
    return trim(($prenom ?? '') . ' ' . ($nom ?? ''));
}

/**
 * Droit sur une action d'une ressource déclarée dans config/modules.php
 * (évite de répéter les noms de permissions dans les vues).
 */
function module_can(string $module, string $action): bool
{
    $permission = config("modules.$module.permissions.$action");
    return is_string($permission) && Gate::can($permission);
}

/** Attributs HTML (true = attribut seul, false/null = omis). */
function html_attrs(array $attrs): string
{
    $out = '';
    foreach ($attrs as $k => $v) {
        if ($v === false || $v === null) {
            continue;
        }
        $out .= $v === true ? " $k" : " $k=\"" . e((string) $v) . '"';
    }
    return $out;
}

/** Jeton CSRF + identifiant de formulaire à usage unique. */
function form_fields(): string
{
    return csrf_field() . '<input type="hidden" name="_form" value="' . e(FormGuard::issue()) . '">';
}

/** Lignes de commande saisies avant une erreur (null si aucune). */
function old_lines(): ?array
{
    $l = View::$old['lines'] ?? null;
    return is_array($l) ? $l : null;
}

/** Zone d'erreur d'un champ (toujours présente : le JavaScript la remplit côté client). */
function error_box(string $key, string $id): string
{
    $msg = field_error($key);
    return '<p class="field-error" id="' . e($id) . '-error" role="alert"' . ($msg ? '' : ' hidden') . '>' . e((string) $msg) . '</p>';
}

/** Champ de saisie complet : libellé, champ, aide, erreur. */
function input_field(string $name, string $label, string $value = '', array $o = []): string
{
    $id   = 'f_' . $name;
    $type = $o['type'] ?? 'text';
    $err  = field_error($name);

    $attrs = ['name' => $name, 'id' => $id];
    foreach (['maxlength', 'minlength', 'min', 'max', 'step', 'placeholder', 'autocomplete', 'inputmode', 'pattern', 'rows'] as $k) {
        if (isset($o[$k])) {
            $attrs[$k] = $o[$k];
        }
    }
    if (!empty($o['patternMessage'])) {
        $attrs['data-pattern-message'] = $o['patternMessage'];
    }
    $attrs['required'] = !empty($o['required']);
    if ($err) {
        $attrs['aria-invalid']     = 'true';
        $attrs['aria-describedby'] = $id . '-error';
    }

    $html = '<div class="field"><label for="' . $id . '">' . e($label)
          . (!empty($o['required']) ? ' <span class="req" aria-hidden="true">*</span>' : '') . '</label>';

    $html .= $type === 'textarea'
        ? '<textarea' . html_attrs($attrs) . '>' . e($value) . '</textarea>'
        : '<input type="' . e($type) . '"' . html_attrs($attrs) . ' value="' . e($value) . '">';

    if (!empty($o['hint'])) {
        $html .= '<p class="hint">' . e($o['hint']) . '</p>';
    }
    return $html . error_box($name, $id) . '</div>';
}

/** Liste déroulante complète (valeur => libellé). */
function select_field(string $name, string $label, array $options, string $selected = '', array $o = []): string
{
    $id  = 'f_' . $name;
    $err = field_error($name);

    $attrs = ['name' => $name, 'id' => $id, 'required' => !empty($o['required'])];
    if ($err) {
        $attrs['aria-invalid']     = 'true';
        $attrs['aria-describedby'] = $id . '-error';
    }

    $html = '<div class="field"><label for="' . $id . '">' . e($label)
          . (!empty($o['required']) ? ' <span class="req" aria-hidden="true">*</span>' : '') . '</label>'
          . '<select' . html_attrs($attrs) . '>';
    if (isset($o['placeholder'])) {
        $html .= '<option value="">' . e($o['placeholder']) . '</option>';
    }
    foreach ($options as $value => $text) {
        $html .= '<option value="' . e((string) $value) . '"' . ((string) $value === $selected ? ' selected' : '') . '>'
               . e((string) $text) . '</option>';
    }
    $html .= '</select>';
    if (!empty($o['hint'])) {
        $html .= '<p class="hint">' . e($o['hint']) . '</p>';
    }
    return $html . error_box($name, $id) . '</div>';
}