<?php
/**
 * BUSINESS LOGIC LAYER
 * Per-session CSRF token. Every POST request must send it back.
 */

declare(strict_types=1);

namespace App\BusinessLogic;

final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function verify(?string $token): bool
    {
        return is_string($token)
            && !empty($_SESSION['_csrf'])
            && hash_equals($_SESSION['_csrf'], $token);
    }
}
