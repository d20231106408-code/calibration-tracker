<?php
/**
 * PRESENTATION LAYER
 * Minimal router: matches METHOD + path, applies the route's access rule
 * (guest / Staff / Admin), checks CSRF on POST, then calls the controller.
 */

declare(strict_types=1);

namespace App\Presentation;

use App\BusinessLogic\Auth;
use App\BusinessLogic\Csrf;
use App\BusinessLogic\RuleViolation;

final class Router
{
    /** @var array<int, array{method:string, regex:string, handler:array, access:?string}> */
    private $routes = [];

    /**
     * @param string      $access null = public, 'Staff' or 'Admin' = that role only
     */
    public function add(string $method, string $pattern, array $handler, ?string $access = null): void
    {
        $regex = '#^' . preg_replace('#\{id\}#', '(\d+)', trim($pattern, '/')) . '$#';
        $this->routes[] = [
            'method'  => strtoupper($method),
            'regex'   => $regex,
            'handler' => $handler,
            'access'  => $access,
        ];
    }

    public function dispatch(string $method, string $path): void
    {
        $method = strtoupper($method);
        $path = trim($path, '/');
        $GLOBALS['__route'] = $path;
        $pathMatched = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $m)) {
                continue;
            }
            $pathMatched = true;
            if ($route['method'] !== $method) {
                continue;
            }

            // 1) Access control (RBAC) runs before anything else
            if ($route['access'] !== null) {
                Auth::requireRole($route['access']);
            }

            // 2) CSRF protection for every state-changing request
            if ($method === 'POST' && !Csrf::verify($_POST['_csrf'] ?? null)) {
                view('errors/error', [
                    'pageTitle' => 'Session expired',
                    'code'      => 403,
                    'heading'   => 'Your session has expired',
                    'message'   => 'The form was open too long or its security token is invalid. Please go back, refresh the page and try again.',
                ], 403);
            }

            // 3) Run the controller
            $params = array_map('intval', array_slice($m, 1));
            [$class, $action] = $route['handler'];
            try {
                (new $class())->$action(...$params);
            } catch (RuleViolation $ex) {
                $this->renderViolation($ex);
            }
            return;
        }

        if ($pathMatched) {
            view('errors/error', [
                'pageTitle' => 'Method not allowed',
                'code'      => 405,
                'heading'   => 'Method not allowed',
                'message'   => 'This page cannot be opened that way.',
            ], 405);
        }

        view('errors/error', [
            'pageTitle' => 'Page not found',
            'code'      => 404,
            'heading'   => 'Page not found',
            'message'   => 'The page you are looking for does not exist.',
        ], 404);
    }

    private function renderViolation(RuleViolation $ex): void
    {
        $code = $ex->httpStatus();
        $headings = [
            400 => 'Bad request',
            403 => 'Access denied',
            404 => 'Record not found',
            409 => 'Action not allowed',
        ];
        view('errors/error', [
            'pageTitle' => $headings[$code] ?? 'Error',
            'code'      => $code,
            'heading'   => $headings[$code] ?? 'Something went wrong',
            'message'   => $ex->getMessage(),
        ], $code);
    }
}
