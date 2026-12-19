<?php
/**
 * BUSINESS LOGIC LAYER
 * FR1: authentication (login / logout) and role-based access control.
 */

declare(strict_types=1);

namespace App\BusinessLogic;

use App\DataAccess\UserRepository;

final class Auth
{
    public const ROLE_STAFF = 'Staff';
    public const ROLE_ADMIN = 'Admin';

    /** Landing page for each role. */
    private const HOME = [
        self::ROLE_STAFF => 'my-records',
        self::ROLE_ADMIN => 'pending-records',
    ];

    /** @var UserRepository */
    private $users;

    public function __construct(?UserRepository $users = null)
    {
        $this->users = $users ?? new UserRepository();
    }

    /**
     * Validate the login form and check the credentials.
     *
     * @return array{user: array|null, errors: array<string,string>}
     */
    public function attempt(string $email, string $password): array
    {
        $email = trim($email);
        $errors = [];

        if ($email === '') {
            $errors['email'] = 'Email is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address (e.g. name@example.com).';
        }

        if ($password === '') {
            $errors['password'] = 'Password is required.';
        }

        if ($errors) {
            return ['user' => null, 'errors' => $errors];
        }

        $user = $this->users->findByEmail($email);

        if ($user === null) {
            return ['user' => null, 'errors' => ['email' => 'No account found with this email address.']];
        }

        if (!password_verify($password, $user['password'])) {
            return ['user' => null, 'errors' => ['password' => 'Incorrect password. Please try again.']];
        }

        return ['user' => $user, 'errors' => []];
    }

    /** Start an authenticated session for $user. */
    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'user_id' => (int) $user['user_id'],
            'name'    => $user['name'],
            'email'   => $user['email'],
            'role'    => $user['role'],
        ];
        unset($_SESSION['_csrf']); // fresh token for the new session
    }

    /** End the session: wipe all data and switch to a brand-new session ID. */
    public static function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true); // deletes the old session file
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): int
    {
        return (int) (self::user()['user_id'] ?? 0);
    }

    public static function role(): ?string
    {
        return self::user()['role'] ?? null;
    }

    public static function homeRoute(?string $role = null): string
    {
        $role = $role ?? self::role();
        return self::HOME[$role] ?? 'login';
    }

    /**
     * Gatekeeper used by the router for every protected route.
     * Not logged in  -> redirect to login.
     * Wrong role     -> 403 Forbidden (Staff cannot reach Admin pages and vice versa).
     */
    public static function requireRole(string $role): void
    {
        if (!self::check()) {
            flash('error', 'Please log in to continue.');
            redirect('login');
        }

        if (self::role() !== $role) {
            view('errors/error', [
                'pageTitle' => 'Access denied',
                'code'      => 403,
                'heading'   => 'Access denied',
                'message'   => 'Your role (' . self::role() . ') is not allowed to open this page.',
            ], 403);
        }
    }
}
