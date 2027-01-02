<?php
// SPDX-License-Identifier: Apache-2.0
declare(strict_types=1);

$libDir = getenv('ONITOK_LIB_DIR') ?: (is_dir(dirname(__DIR__) . '/onitok-dsl-app/lib')
    ? dirname(__DIR__) . '/onitok-dsl-app/lib'
    : dirname(__DIR__) . '/lib');

require_once $libDir . '/OnitokPageDsl.php';
require_once $libDir . '/OnitokAuth.php';
require_once $libDir . '/OnitokRenderer.php';
require_once $libDir . '/OnitokOqllm.php';

use Onitok\Dsl\OnitokAuth;
use Onitok\Dsl\OnitokOqllm;
use Onitok\Dsl\OnitokPageDsl;
use Onitok\Dsl\OnitokRenderer;

$sendJson = static function (int $status, array $payload): never {
    http_response_code($status);
    header_remove('X-Powered-By');
    header('Strict-Transport-Security: max-age=31536000');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header('X-Frame-Options: DENY');
    header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
};

try {
    $op = (string)($_GET['op'] ?? '');
    $method = (string)($_SERVER['REQUEST_METHOD'] ?? 'GET');

    if ($op === 'auth/login' && $method === 'GET') {
        OnitokAuth::beginLogin();
    }
    if ($op === 'auth/callback' && $method === 'GET') {
        OnitokAuth::handleCallback($_GET);
        header('Location: /', true, 302);
        exit;
    }
    if ($op === 'session' && $method === 'GET') {
        $actor = OnitokAuth::actor();
        $sendJson(200, [
            'authenticated' => $actor !== null,
            'email' => $actor['email'] ?? null,
            'csrf' => OnitokAuth::csrfToken(),
        ]);
    }
    if ($op === 'auth/logout' && $method === 'POST') {
        OnitokAuth::requireCsrf();
        OnitokAuth::logout();
        $sendJson(200, ['ok' => true]);
    }

    $actor = OnitokAuth::requireAdmin();

    if ($op === 'config' && $method === 'GET') {
        $revParam = $_GET['revision'] ?? null;
        $rev = (is_string($revParam) && preg_match('/^[1-9]\d{0,6}$/', $revParam) === 1) ? (int)$revParam : null;
        $sendJson(200, OnitokPageDsl::current(null, $rev));
    }
    if ($op === 'history' && $method === 'GET') {
        $sendJson(200, ['items' => OnitokPageDsl::history()]);
    }
    if ($op === 'oqllm/status' && $method === 'GET') {
        $sendJson(200, ['ok' => true] + OnitokOqllm::status());
    }

    if ($method !== 'POST') {
        $sendJson(405, ['ok' => false, 'error' => 'Metoda niedozwolona.']);
    }
    OnitokAuth::requireCsrf();
    $raw = (string)file_get_contents('php://input', false, null, 0, 262144);
    $body = json_decode($raw, true);
    if (!is_array($body)) {
        $sendJson(400, ['ok' => false, 'error' => 'Wymagane poprawne ciało JSON.']);
    }

    if ($op === 'oqllm/config') {
        $saved = OnitokOqllm::saveConfig($body);
        $sendJson(200, ['ok' => true] + $saved);
    }

    if ($op === 'propose') {
        $text = (string)($body['text'] ?? '');
        if (trim($text) === '' || mb_strlen($text, 'UTF-8') > 2000) {
            $sendJson(422, ['ok' => false, 'error' => 'Podaj polecenie tekstowe (1–2000 znaków).']);
        }
        $engine = (string)($body['engine'] ?? 'rules');
        $current = OnitokPageDsl::current();
        if ($engine === 'oqllm') {
            $model = isset($body['model']) ? (string)$body['model'] : null;
            $res = OnitokOqllm::proposeViaOqllm($text, $current, $model);
        } else {
            $res = OnitokPageDsl::propose($text, $current);
        }
        $sendJson(200, ['ok' => true] + $res);
    }

    if ($op === 'preview') {
        $draft = $body['draft'] ?? null;
        if (!is_array($draft)) {
            $sendJson(422, ['ok' => false, 'error' => 'Brak obiektu draft.']);
        }
        $validated = OnitokPageDsl::validate($draft, (int)($draft['revision'] ?? 0));
        $sendJson(200, ['ok' => true, 'html' => OnitokRenderer::render($validated)]);
    }

    if ($op === 'apply') {
        $rev = (int)($body['revision'] ?? 0);
        $draft = $body['draft'] ?? null;
        $note = trim((string)($body['note'] ?? 'Zmiana przez Admin Studio NL->DSL'));
        if (!is_array($draft) || $rev < 1) {
            $sendJson(422, ['ok' => false, 'error' => 'Nieprawidłowy draft lub numer rewizji.']);
        }
        $saved = OnitokPageDsl::commit($draft, $rev, 'admin:' . $actor['email'], $note);
        $sendJson(200, ['ok' => true, 'profile' => $saved]);
    }

    if ($op === 'rollback') {
        $rev = (int)($body['revision'] ?? 0);
        $target = (int)($body['target'] ?? 0);
        $saved = OnitokPageDsl::rollback($target, $rev, 'admin:' . $actor['email']);
        $sendJson(200, ['ok' => true, 'profile' => $saved]);
    }

    $sendJson(404, ['ok' => false, 'error' => 'Nieznana operacja API.']);
} catch (\Throwable $e) {
    $code = $e->getCode();
    $status = (is_int($code) && $code >= 400 && $code < 600) ? $code : 500;
    $sendJson($status, ['ok' => false, 'error' => $e->getMessage()]);
}
