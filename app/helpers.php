<?php
/**
 * Small global helpers used by every layer (config, URLs, output escaping,
 * flash messages, rendering).
 */

declare(strict_types=1);

/** Read a config value with dot notation, e.g. config('db.host'). */
function config(string $key, $default = null)
{
    $value = $GLOBALS['__config'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

/** Escape a value for safe HTML output. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** URL path of the app folder, e.g. "/calibration-tracker" ("" when at web root). */
function base_path(): string
{
    static $base = null;
    if ($base === null) {
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        $base = rtrim($dir, '/.');
    }
    return $base;
}

/** Build a link to an application route, e.g. url('records/5/edit'). */
function url(string $route = '', array $query = []): string
{
    $route = ltrim($route, '/');
    $prefix = config('app.pretty_urls', true) ? base_path() : base_path() . '/index.php';
    $link = $prefix . '/' . $route;
    $query = array_filter($query, static function ($v) {
        return $v !== null && $v !== '';
    });
    if ($query) {
        $link .= '?' . http_build_query($query);
    }
    return $link;
}

/** Link to a static file under /assets. */
function asset(string $path): string
{
    $file = BASE_PATH . '/assets/' . ltrim($path, '/');
    $version = is_file($file) ? (string) filemtime($file) : '1';
    return base_path() . '/assets/' . ltrim($path, '/') . '?v=' . $version;
}

/** Send a redirect to an application route and stop. */
function redirect(string $route, array $query = []): void
{
    header('Location: ' . url($route, $query), true, 303);
    exit;
}

/** Store a one-time message shown on the next page. Types: success, error, info. */
function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

/** Read and clear all pending flash messages. */
function pull_flashes(): array
{
    $messages = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $messages;
}

/** Render a view inside the main layout. */
function view(string $__view, array $__vars = [], int $__status = 200): void
{
    http_response_code($__status);
    $__vars['__template'] = $__view;
    extract($__vars, EXTR_SKIP);
    unset($__vars);
    require BASE_PATH . '/views/layout/layout.php';
    exit;
}

/** Include a partial view file (used inside templates). */
function partial(string $__partial, array $__vars = []): void
{
    extract($__vars, EXTR_SKIP);
    unset($__vars);
    require BASE_PATH . '/views/' . $__partial . '.php';
}

/** Hidden CSRF input for forms. */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(\App\BusinessLogic\Csrf::token()) . '">';
}

/** Format a Y-m-d date for display. */
function fmt_date(?string $date): string
{
    if (!$date) {
        return '';
    }
    $ts = strtotime($date);
    return $ts ? date('d M Y', $ts) : $date;
}

/** Format a timestamp for display. */
function fmt_datetime(?string $value): string
{
    if (!$value) {
        return '';
    }
    $ts = strtotime($value);
    return $ts ? date('d M Y, h:i A', $ts) : $value;
}

/** Path of the current request relative to the app folder, e.g. "my-records". */
function current_route(): string
{
    return $GLOBALS['__route'] ?? '';
}

/** Coloured status pill: Pending / Approved / Rejected. */
function status_badge(string $status): string
{
    $class = [
        'Pending'  => 'badge--pending',
        'Approved' => 'badge--approved',
        'Rejected' => 'badge--rejected',
    ][$status] ?? 'badge--neutral';
    return '<span class="badge ' . $class . '"><span class="badge__dot" aria-hidden="true"></span>' . e($status) . '</span>';
}

/** Pass / Fail result marker. */
function result_badge(string $result): string
{
    $class = $result === 'Pass' ? 'result--pass' : ($result === 'Fail' ? 'result--fail' : '');
    $icon = $result === 'Pass' ? '&#10003;' : ($result === 'Fail' ? '&#10005;' : '');
    return '<span class="result ' . $class . '"><span aria-hidden="true">' . $icon . '</span> ' . e($result) . '</span>';
}
