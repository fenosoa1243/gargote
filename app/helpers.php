<?php

use App\Core\Config;
use App\Core\Csrf;
use App\Core\View;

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