<?php
/**
 * Front controller — every request enters here.
 *
 *   Presentation layer   : app/Presentation (router + controllers) and views/
 *   Business logic layer : app/BusinessLogic (auth, RBAC, validation, status rules)
 *   Data access layer    : app/DataAccess (PDO + SQL)
 */

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\BusinessLogic\Auth;
use App\Presentation\Router;
use App\Presentation\Controllers\AuthController;
use App\Presentation\Controllers\StaffController;
use App\Presentation\Controllers\AdminController;

$router = new Router();

// ---- Public -----------------------------------------------------------
$router->add('GET',  '/',       [AuthController::class, 'home']);
$router->add('GET',  'login',   [AuthController::class, 'showLogin']);
$router->add('POST', 'login',   [AuthController::class, 'login']);
$router->add('POST', 'logout',  [AuthController::class, 'logout']);

// ---- Staff only -------------------------------------------------------
$router->add('GET',  'my-records',          [StaffController::class, 'index'],   Auth::ROLE_STAFF);
$router->add('GET',  'records/add',         [StaffController::class, 'create'],  Auth::ROLE_STAFF);
$router->add('POST', 'records/add',         [StaffController::class, 'store'],   Auth::ROLE_STAFF);
$router->add('GET',  'records/{id}',        [StaffController::class, 'show'],    Auth::ROLE_STAFF);
$router->add('GET',  'records/{id}/edit',   [StaffController::class, 'edit'],    Auth::ROLE_STAFF);
$router->add('POST', 'records/{id}/edit',   [StaffController::class, 'update'],  Auth::ROLE_STAFF);
$router->add('POST', 'records/{id}/delete', [StaffController::class, 'destroy'], Auth::ROLE_STAFF);

// ---- Admin only -------------------------------------------------------
$router->add('GET',  'pending-records',      [AdminController::class, 'pending'], Auth::ROLE_ADMIN);
$router->add('GET',  'all-records',          [AdminController::class, 'all'],     Auth::ROLE_ADMIN);
$router->add('GET',  'review/{id}',          [AdminController::class, 'review'],  Auth::ROLE_ADMIN);
$router->add('POST', 'review/{id}/approve',  [AdminController::class, 'approve'], Auth::ROLE_ADMIN);
$router->add('POST', 'review/{id}/reject',   [AdminController::class, 'reject'],  Auth::ROLE_ADMIN);

// ---- Work out the route path relative to the app folder ----------------
$uriPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$base = base_path();
if ($base !== '' && strpos($uriPath, $base) === 0) {
    $uriPath = substr($uriPath, strlen($base));
}
if (strpos($uriPath, '/index.php') === 0) {
    $uriPath = substr($uriPath, strlen('/index.php'));
}

try {
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $uriPath);
} catch (PDOException $ex) {
    error_log('[CalTrack] Database error: ' . $ex->getMessage());
    view('errors/error', [
        'pageTitle' => 'Database error',
        'code'      => 500,
        'heading'   => 'Cannot reach the database',
        'message'   => config('app.debug')
            ? $ex->getMessage()
            : 'Check that MySQL is running, that database/schema.sql has been imported, and that config/config.php has the right credentials.',
    ], 500);
}
