<?php

declare(strict_types=1);

namespace App\Support;

final class Mentions
{
    /**
     * Escapa el texto y convierte las menciones @usuario en enlaces internos.
     */
    public static function linkify(?string $text): string
    {
        $escaped = e((string) $text);

        return preg_replace_callback(
            '/(?<![\w])@([A-Za-z0-9_]{3,30})/',
            static function (array $matches): string {
                $username = $matches[1];

                return '<a class="mention-link" href="'.e(route('profile.show', $username)).'">@'.e($username).'</a>';
            },
            $escaped,
        ) ?? '';
    }
}
