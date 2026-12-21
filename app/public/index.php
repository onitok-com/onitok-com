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
    $op = (string)($_GET['op'] ?? '');
    if ($op === 'config') {
        $revParam = $_GET['revision'] ?? null;
        $rev = (is_string($revParam) && preg_match('/^[1-9]\d{0,6}$/', $revParam) === 1) ? (int)$revParam : null;
        $profile = OnitokPageDsl::overlayLiveOffers(OnitokPageDsl::current(null, $rev));
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($profile, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($op === 'openapi') {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(OnitokPageDsl::openapi(OnitokPageDsl::current()), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-cache');
    echo OnitokRenderer::render(OnitokPageDsl::overlayLiveOffers(OnitokPageDsl::current()));
} catch (\Throwable $e) {
    $code = $e->getCode();
    $status = (is_int($code) && $code >= 400 && $code < 600) ? $code : 500;
    http_response_code($status);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Onitok page error: ' . $e->getMessage();
}
