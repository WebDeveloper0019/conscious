<?php
declare(strict_types=1);

function load_app_env(): void
{
    $configured = trim((string)(getenv('APP_ENV_FILE') ?: ''));
    $candidates = array_filter([$configured, __DIR__ . '/.env', dirname(__DIR__, 2) . '/.env']);
    $envFile = null;

    foreach ($candidates as $candidate) {
        if (is_file($candidate)) {
            $envFile = $candidate;
            break;
        }
    }

    if ($envFile === null) {
        return;
    }

    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = array_map('trim', explode('=', $line, 2));
        $value = trim($value, "\"'");
        if ($key !== '' && getenv($key) === false) {
            putenv($key . '=' . $value);
        }
    }
}

load_app_env();
date_default_timezone_set('UTC');

function app_is_local_request(): bool
{
    if (PHP_SAPI === 'cli') return true;
    $host = strtolower((string)parse_url('http://' . (string)($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST));
    $remote = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    return in_array($host, ['localhost', '127.0.0.1', '::1'], true)
        && in_array($remote, ['127.0.0.1', '::1'], true);
}

$configuredEnvironment = strtolower(trim((string)(getenv('APP_ENV') ?: '')));
$effectiveEnvironment = $configuredEnvironment !== '' ? $configuredEnvironment : (app_is_local_request() ? 'local' : 'production');
if ($effectiveEnvironment === 'local' && !app_is_local_request()) $effectiveEnvironment = 'production';
if (!in_array($effectiveEnvironment, ['local', 'production'], true)) $effectiveEnvironment = 'production';

if ($effectiveEnvironment === 'production') {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    ini_set('log_errors', '1');
}

define('APP_ENV', $effectiveEnvironment);
define('APP_URL', rtrim(getenv('APP_URL') ?: '', '/'));
define('APP_KEY', getenv('APP_KEY') ?: getenv('JWT_SECRET') ?: (APP_ENV === 'local' ? 'local-only-change-before-deployment-32-chars' : ''));
define('SESSION_TTL', 60 * 60 * 8);
define('SESSION_TTL_REMEMBER', 60 * 60 * 24 * 30);
define('AUTH_COOKIE', 'ci_session');
define('CSRF_COOKIE', 'ci_csrf');

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'conscious_indi');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('CORS_ORIGIN', rtrim(getenv('CORS_ORIGIN') ?: '', '/'));
define('RESEND_API_KEY', getenv('RESEND_API_KEY') ?: '');
define('RESEND_FROM', getenv('RESEND_FROM') ?: 'onboarding@resend.dev');
define('RESEND_FROM_NAME', getenv('RESEND_FROM_NAME') ?: 'Conscious India');
define('MAIL_TRANSPORT', getenv('MAIL_TRANSPORT') ?: (APP_ENV === 'local' ? 'log' : 'resend'));
define('PRIVATE_STORAGE_PATH', getenv('PRIVATE_STORAGE_PATH') ?: dirname(__DIR__) . '/storage/private');
define('MAX_UPLOAD_BYTES', (int)(getenv('MAX_UPLOAD_BYTES') ?: 10485760));
define('CLAMAV_BINARY', getenv('CLAMAV_BINARY') ?: '');
define('MALWARE_SCAN_MODE', strtolower(trim((string)(getenv('MALWARE_SCAN_MODE') ?: 'required'))));
define('DOCUMENT_STORAGE_DRIVER', strtolower(trim((string)(getenv('DOCUMENT_STORAGE_DRIVER') ?: 'local'))));
define('R2_ACCOUNT_ID', trim((string)(getenv('R2_ACCOUNT_ID') ?: '')));
define('R2_ACCESS_KEY_ID', trim((string)(getenv('R2_ACCESS_KEY_ID') ?: '')));
define('R2_SECRET_ACCESS_KEY', trim((string)(getenv('R2_SECRET_ACCESS_KEY') ?: '')));
define('R2_BUCKET', trim((string)(getenv('R2_BUCKET') ?: '')));
define('R2_ENDPOINT', rtrim(trim((string)(getenv('R2_ENDPOINT') ?: '')), '/'));
define('PAYMENT_WEBHOOK_SECRET', getenv('PAYMENT_WEBHOOK_SECRET') ?: '');
define('PAYMENT_GATEWAY', strtolower(getenv('PAYMENT_GATEWAY') ?: 'razorpay'));
define('RAZORPAY_KEY_ID', getenv('RAZORPAY_KEY_ID') ?: '');
define('RAZORPAY_KEY_SECRET', getenv('RAZORPAY_KEY_SECRET') ?: '');
define('RAZORPAY_WEBHOOK_SECRET', getenv('RAZORPAY_WEBHOOK_SECRET') ?: PAYMENT_WEBHOOK_SECRET);
define('AI_PROVIDER', strtolower(trim((string)(getenv('AI_PROVIDER') ?: 'disabled'))));
define('CF_ACCOUNT_ID', trim((string)(getenv('CF_ACCOUNT_ID') ?: '')));
define('CF_AI_TOKEN', trim((string)(getenv('CF_AI_TOKEN') ?: '')));
define('CF_AI_MODEL', trim((string)(getenv('CF_AI_MODEL') ?: '@cf/meta/llama-3.3-70b-instruct-fp8-fast')));
define('OLLAMA_BASE_URL', rtrim(trim((string)(getenv('OLLAMA_BASE_URL') ?: '')), '/'));

if (APP_ENV === 'production' && (DB_USER === 'root' || DB_PASS === '')) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Production database credentials are not configured.']);
    exit;
}

if (APP_ENV === 'production' && (!str_starts_with(APP_URL, 'https://') || parse_url(APP_URL, PHP_URL_HOST) === null)) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Production application URL must use HTTPS.']);
    exit;
}

if (APP_ENV !== 'local' && (strlen(APP_KEY) < 32 || str_contains(APP_KEY, 'replace-with'))) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Server authentication is not configured.']);
    exit;
}
if (APP_ENV !== 'local' && MAIL_TRANSPORT !== 'resend') {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Production email transport is not configured.']);
    exit;
}
if (!in_array(DOCUMENT_STORAGE_DRIVER, ['local', 'r2'], true)) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Document storage driver is not supported.']);
    exit;
}
if (!in_array(MALWARE_SCAN_MODE, ['required', 'disabled'], true)) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Malware scan mode is not supported.']);
    exit;
}
if (DOCUMENT_STORAGE_DRIVER === 'r2' && (R2_ACCOUNT_ID === '' || R2_ACCESS_KEY_ID === '' || R2_SECRET_ACCESS_KEY === '' || R2_BUCKET === '')) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'R2 document storage is not fully configured.']);
    exit;
}
