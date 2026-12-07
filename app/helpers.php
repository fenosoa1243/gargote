<?php

use App\Core\Config;
use App\Core\Csrf;
use App\Core\View;
use App\Core\Gate;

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