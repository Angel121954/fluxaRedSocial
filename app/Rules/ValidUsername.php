<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidUsername implements ValidationRule
{
    private const RESERVED = [
        'avatar', 'create', 'edit', 'delete', 'update', 'store', 'show',
        'profile', 'dashboard', 'explore', 'search', 'trending', 'recent',
        'following', 'topic', 'technologies', 'about-fluxa', 'about',
        'configuration', 'account', 'security', 'privacy',
        'notifications', 'notification-preference',
        'projects', 'work-experiences', 'educations', 'suggestions',
        'admin', 'onboarding', 'cv', 'download',
        'guest', 'auth', 'login', 'register', 'logout',
        'password', 'email', 'verify', 'confirm',
        'home', 'index', 'api', 'user', 'users',
        'feed', 'diary', 'messages', 'settings', 'blocked', 'credentials',
        'salaries', 'contact', 'terms', 'unsubscribe', 'report-problem',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('El nombre de usuario no es válido.');

            return;
        }

        if (! preg_match('/^[a-zA-Z0-9_]{3,30}$/', $value)) {
            $fail('El nombre de usuario debe tener entre 3 y 30 caracteres y solo puede contener letras, números y guiones bajos.');

            return;
        }

        if (in_array(strtolower($value), self::RESERVED, true)) {
            $fail('Este nombre de usuario no está disponible.');
        }
    }
}
