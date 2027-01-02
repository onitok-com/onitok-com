<?php
// SPDX-License-Identifier: Apache-2.0
declare(strict_types=1);

$libDir = getenv('ONITOK_LIB_DIR') ?: (is_dir(dirname(__DIR__) . '/onitok-dsl-app/lib')
    ? dirname(__DIR__) . '/onitok-dsl-app/lib'
    : dirname(__DIR__) . '/lib');

require_once $libDir . '/OnitokPageDsl.php';
require_once $libDir . '/OnitokRenderer.php';

use Onitok\Dsl\OnitokPageDsl;
use Onitok\Dsl\OnitokRenderer;

try {
    header_remove('X-Powered-By');
    header('Strict-Transport-Security: max-age=31536000');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header('X-Frame-Options: DENY');
    $op = (string)($_GET['op'] ?? '');
    if ($op === 'config') {
        $revParam = $_GET['revision'] ?? null;
        $rev = (is_string($revParam) && preg_match('/^[1-9]\d{0,6}$/', $revParam) === 1) ? (int)$revParam : null;
        $profile = OnitokPageDsl::overlayLiveOffers(OnitokPageDsl::current(null, $rev));
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
        echo json_encode($profile, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($op === 'openapi') {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
        echo json_encode(OnitokPageDsl::openapi(OnitokPageDsl::current()), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }
    $cspNonce = base64_encode(random_bytes(16));
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-cache');
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-{$cspNonce}' https://cdn.jsdelivr.net https://api.prototypowanie.pl; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; font-src 'self' data:; connect-src 'self' https://api.prototypowanie.pl https://personauth.com; frame-ancestors 'none'; base-uri 'self'");
    echo OnitokRenderer::render(OnitokPageDsl::overlayLiveOffers(OnitokPageDsl::current()), $cspNonce);
} catch (\Throwable $e) {
    $code = $e->getCode();
    $status = (is_int($code) && $code >= 400 && $code < 600) ? $code : 500;
    http_response_code($status);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Onitok page error: ' . $e->getMessage();
}
