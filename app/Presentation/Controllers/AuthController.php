<?php
/**
 * PRESENTATION LAYER
 * FR1: login page, login submit, logout, and role-based landing redirect.
 */

declare(strict_types=1);

namespace App\Presentation\Controllers;

use App\BusinessLogic\Auth;

final class AuthController
{
    /** GET / : send users to their dashboard, guests to login. */
    public function home(): void
    {
        redirect(Auth::check() ? Auth::homeRoute() : 'login');
    }

    /** GET /login */
    public function showLogin(): void
    {
        if (Auth::check()) {
            redirect(Auth::homeRoute());
        }
        view('auth/login', ['pageTitle' => 'Login', 'email' => '', 'errors' => []]);
    }

    /** POST /login */
    public function login(): void
    {
        if (Auth::check()) {
            redirect(Auth::homeRoute());
        }

        $email = (string) ($_POST['email'] ?? '');
        $password = (string) ($_POST['password'] ?? '');

        $result = (new Auth())->attempt($email, $password);

        if ($result['errors']) {
            view('auth/login', [
                'pageTitle' => 'Login',
                'email'     => trim($email),
                'errors'    => $result['errors'],
            ], 422);
        }

        Auth::login($result['user']);
        flash('success', 'Welcome back, ' . $result['user']['name'] . '!');
        redirect(Auth::homeRoute($result['user']['role']));
    }

    /** POST /logout */
    public function logout(): void
    {
        Auth::logout();
        flash('success', 'You have been logged out.');
        redirect('login');
    }
}
