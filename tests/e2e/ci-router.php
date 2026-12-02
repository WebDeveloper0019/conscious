<?php
declare(strict_types=1);

// Router for the loopback-only CI server. It mirrors the public clean routes
// used by Apache so Playwright exercises the checked-out pull-request code.
$workspace = dirname(__DIR__, 2);
$requestPath = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
$prefix = '/conscious';
$prefixed = $requestPath === $prefix || str_starts_with($requestPath, $prefix . '/');
$relative = ltrim($prefixed ? substr($requestPath, strlen($prefix)) : $requestPath, '/');
$segments = $relative === '' ? [] : explode('/', str_replace('\\', '/', $relative));
$privateRoots = ['.git', '.github', 'build', 'config', 'design', 'docs', 'outputs', 'scripts', 'storage', 'tests'];
$privateApi = ['bin', 'data', 'database', 'dependencies', 'lib', 'migrations'];
$fileName = $segments === [] ? '' : end($segments);

$denied = array_filter($segments, static fn(string $segment): bool => str_starts_with($segment, '.')) !== []
    || (isset($segments[0]) && in_array(strtolower($segments[0]), $privateRoots, true))
    || (isset($segments[0], $segments[1]) && strtolower($segments[0]) === 'api'
        && in_array(strtolower($segments[1]), $privateApi, true))
    || (isset($segments[0], $segments[1]) && strtolower($segments[0]) === 'api'
        && strtolower($segments[1]) === 'config.php')
    || preg_match('/\.(?:sql|log|ini|md)$/i', (string) $fileName) === 1
    || in_array(strtolower((string) $fileName), ['composer.json', 'composer.lock', 'package.json', 'package-lock.json', 'phpunit.xml'], true);

if ($denied) {
    http_response_code(403);
    exit;
}

foreach (['vendor' => 'partner', 'customer' => 'account', 'influencer' => 'creator'] as $legacy => $canonical) {
    if ($relative === $legacy || str_starts_with($relative, $legacy . '/')) {
        header('Location: ' . $prefix . '/' . $canonical, true, 302);
        exit;
    }
}

// Mirror Apache's public asset aliases before resolving physical files.
foreach (['admin' => 'admin', 'partner' => 'vendor', 'account' => 'customer', 'creator' => 'influencer'] as $public => $module) {
    $assetPrefix = $public . '/assets/';
    if (str_starts_with($relative, $assetPrefix)) {
        $relative = 'portals/modules/' . $module . '/assets/' . substr($relative, strlen($assetPrefix));
        $segments = explode('/', $relative);
        $fileName = end($segments);
        break;
    }
}

$routes = [
    '#^join/?$#' => 'portals/modules/vendor/auth/register.php',
    '#^partner/?$#' => 'portals/modules/vendor/index.php',
    '#^partner/(login|forgot-password|reset-password|status|verify-contact)/?$#' => 'portals/modules/vendor/auth/$1.php',
    '#^partner/catalog/new/?$#' => 'portals/modules/vendor/product-editor.php?mode=new',
    '#^partner/catalog/([0-9a-fA-F-]{36})/edit/?$#' => 'portals/modules/vendor/product-editor.php?id=$1',
    '#^partner/([a-z-]+)/?$#' => 'portals/modules/vendor/$1.php',
    '#^account/?$#' => 'portals/modules/account/index.php',
    '#^account/dashboard/?$#' => 'portals/modules/customer/index.php',
    '#^account/profile/?$#' => 'portals/modules/customer/account.php',
    '#^account/(login|register|forgot-password|reset-password|verify-email)/?$#' => 'portals/modules/customer/auth/$1.php',
    '#^account/([a-z-]+)/?$#' => 'portals/modules/customer/$1.php',
    '#^cart/?$#' => 'portals/modules/customer/cart.php',
    '#^checkout/?$#' => 'portals/modules/customer/checkout.php',
    '#^creator/?$#' => 'portals/modules/influencer/index.php',
    '#^creator/(login|forgot-password|reset-password|verify)/?$#' => 'portals/modules/influencer/auth/$1.php',
    '#^admin/?$#' => 'portals/modules/admin/index.php',
    '#^admin/(login|forgot-password|verify)/?$#' => 'portals/modules/admin/auth/$1.php',
    '#^admin/vendors/([^/]+)/?$#' => 'portals/modules/admin/vendor-review.php?id=$1',
    '#^admin/bank-accounts/([^/]+)/?$#' => 'portals/modules/admin/bank-review.php?id=$1',
    '#^admin/catalog/([^/]+)/?$#' => 'portals/modules/admin/catalog-review.php?id=$1',
    '#^admin/customers/([^/]+)/?$#' => 'portals/modules/admin/customer-review.php?id=$1',
    '#^admin/influencers/([^/]+)/?$#' => 'portals/modules/admin/influencer-review.php?id=$1',
    '#^admin/banners/new/?$#' => 'portals/modules/admin/banner-editor.php',
    '#^admin/banners/([^/]+)/edit/?$#' => 'portals/modules/admin/banner-editor.php?id=$1',
    '#^admin/blogs/new/?$#' => 'portals/modules/admin/blog-editor.php',
    '#^admin/blogs/([0-9a-fA-F-]{36})/edit/?$#' => 'portals/modules/admin/blog-editor.php?id=$1',
    '#^admin/blogs/([0-9a-fA-F-]{36})/?$#' => 'portals/modules/admin/blog-view.php?id=$1',
    '#^admin/events/([0-9a-fA-F-]{36})/edit/?$#' => 'portals/modules/admin/event-editor.php?id=$1',
    '#^admin/events/([0-9a-fA-F-]{36})/?$#' => 'portals/modules/admin/event-view.php?id=$1',
    '#^admin/([a-z-]+)/?$#' => 'portals/modules/admin/$1.php',
    '#^events/?$#' => 'events.php',
];

function servePhp(string $workspace, string $target): never
{
    [$path, $query] = array_pad(explode('?', $target, 2), 2, '');
    $file = realpath($workspace . '/' . $path);
    if ($file === false || !str_starts_with($file, $workspace) || !is_file($file)) {
        http_response_code(404);
        exit;
    }
    if ($query !== '') {
        parse_str($query, $routeQuery);
        $_GET = array_merge($routeQuery, $_GET);
    }
    $_SERVER['SCRIPT_FILENAME'] = $file;
    require $file;
    exit;
}

if ($relative === '') {
    servePhp($workspace, 'index.php');
}

$physical = realpath($workspace . '/' . $relative);
if ($physical !== false && str_starts_with($physical, $workspace) && is_file($physical)) {
    if (strtolower(pathinfo($physical, PATHINFO_EXTENSION)) === 'php') {
        servePhp($workspace, substr($physical, strlen($workspace) + 1));
    }
    if ($prefixed) return false;
    $mime = function_exists('mime_content_type') ? mime_content_type($physical) : false;
    if ($mime) header('Content-Type: ' . $mime);
    readfile($physical);
    exit;
}

foreach ($routes as $pattern => $target) {
    if (preg_match($pattern, $relative, $matches) === 1) {
        $resolved = preg_replace_callback('/\$(\d+)/', static fn(array $part): string => $matches[(int) $part[1]] ?? '', $target);
        servePhp($workspace, $resolved);
    }
}

$extensionless = $workspace . '/' . rtrim($relative, '/') . '.php';
if (is_file($extensionless)) {
    servePhp($workspace, substr($extensionless, strlen($workspace) + 1));
}

http_response_code(404);
require $workspace . '/404.php';
exit;
