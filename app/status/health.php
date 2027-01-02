<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
header('Strict-Transport-Security: max-age=31536000');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
header_remove('X-Powered-By');

$releaseFiles = ['.htaccess', 'app.js', 'health.php', 'index.php', 'style.css'];

function releaseFingerprint(string $directory, array $files): ?string
{
    $context = hash_init('sha256');
    foreach ($files as $relativePath) {
        $path = $directory . DIRECTORY_SEPARATOR . $relativePath;
        if (!is_file($path)) {
            return null;
        }
        $fileHash = hash_file('sha256', $path);
        if ($fileHash === false) {
            return null;
        }
        hash_update($context, $relativePath . "\0" . $fileHash . "\n");
    }
    return hash_final($context);
}

$releaseFingerprint = releaseFingerprint(__DIR__, $releaseFiles);

// Fixed public HTTPS allowlist only. Request parameters are ignored (SSRF-safe).
$targets = [
    ['id' => 'onitok-com', 'repository' => 'onitok-com/onitok-com', 'label' => 'Onitok Portal', 'domain' => 'onitok.com', 'url' => 'https://onitok.com/', 'self' => false, 'accepted_statuses' => [200]],
    ['id' => 'onitok-com-openapi', 'repository' => 'onitok-com/onitok-com', 'label' => 'Onitok OpenAPI', 'domain' => 'onitok.com', 'url' => 'https://onitok.com/?op=openapi', 'self' => false, 'accepted_statuses' => [200], 'verification' => ['mode' => 'json_subset', 'expected' => ['openapi' => '3.1.0']]],
    ['id' => 'admin-onitok-com', 'repository' => 'onitok-com/onitok-com', 'label' => 'Admin Studio', 'domain' => 'admin.onitok.com', 'url' => 'https://admin.onitok.com/', 'self' => false, 'accepted_statuses' => [200]],
    ['id' => 'user-onitok-com', 'repository' => 'onitok-com/user', 'label' => 'Panel Użytkownika', 'domain' => 'user.onitok.com', 'url' => 'https://user.onitok.com/', 'self' => false, 'accepted_statuses' => [200]],
    ['id' => 'pay-onitok-com', 'repository' => 'onitok-com/pay', 'label' => 'Płatności (bramka Auth)', 'domain' => 'pay.onitok.com', 'url' => 'https://pay.onitok.com/', 'self' => false, 'accepted_statuses' => [200, 401]],
    ['id' => 'get-onitok-com', 'repository' => 'onitok-com/get', 'label' => 'Pobieranie (get)', 'domain' => 'get.onitok.com', 'url' => 'https://get.onitok.com/', 'self' => false, 'accepted_statuses' => [200]],
    ['id' => 'docs-onitok-com', 'repository' => 'onitok-com/docs', 'label' => 'Dokumentacja Onitok', 'domain' => 'docs.onitok.com', 'url' => 'https://docs.onitok.com/', 'self' => false, 'accepted_statuses' => [200]],
    ['id' => 'status-onitok-com', 'repository' => 'onitok-com/onitok-com', 'label' => 'Status Onitok.com', 'domain' => 'status.onitok.com', 'url' => 'https://status.onitok.com/health.php', 'self' => true, 'verification' => ['mode' => 'json_subset']]
];

function normalizedError(int $errno, int $status, ?array $acceptedStatuses = null): ?string
{
    if ($errno === 0) {
        $accepted = $acceptedStatuses === null
            ? $status >= 200 && $status < 400
            : in_array($status, $acceptedStatuses, true);
        return $accepted ? null : 'http_' . $status;
    }
    if ($errno === 28) {
        return 'timeout';
    }
    if (in_array($errno, [35, 58, 60], true)) {
        return 'tls_error';
    }
    return 'unreachable';
}

function sameHostTrailingSlashUrl(string $originalUrl, int $status, ?string $locationHeader): ?string
{
    if (!in_array($status, [301, 308], true) || !$locationHeader) {
        return null;
    }
    $base = parse_url($originalUrl);
    if (!is_array($base) || empty($base['scheme']) || empty($base['host'])) {
        return null;
    }
    $resolved = parse_url(str_starts_with($locationHeader, 'http')
        ? $locationHeader
        : ($base['scheme'] . '://' . $base['host']
            . (isset($base['port']) ? ':' . $base['port'] : '')
            . (str_starts_with($locationHeader, '/')
                ? $locationHeader
                : (rtrim(dirname($base['path'] ?? '/'), '/') . '/' . $locationHeader))));
    if (!is_array($resolved) || ($resolved['host'] ?? '') !== $base['host']) {
        return null;
    }
    if (($resolved['scheme'] ?? '') !== 'https') {
        return null;
    }
    $fromPath = $base['path'] ?? '';
    $toPath = $resolved['path'] ?? '';
    if ($toPath !== $fromPath . '/' && $toPath !== rtrim($fromPath, '/') . '/') {
        return null;
    }
    return $base['scheme'] . '://' . $base['host']
        . (isset($base['port']) ? ':' . $base['port'] : '')
        . $toPath
        . (isset($resolved['query']) ? '?' . $resolved['query'] : '');
}

function probeUrl(string $url): array
{
    $handle = curl_init($url);
    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_NOBODY => false,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_HEADER => true,
        CURLOPT_CONNECTTIMEOUT_MS => 2500,
        CURLOPT_TIMEOUT_MS => 4000,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_USERAGENT => 'WellManifest Public Status/1.0',
    ]);
    $raw = curl_exec($handle);
    $errno = curl_errno($handle);
    $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $headerSize = (int) curl_getinfo($handle, CURLINFO_HEADER_SIZE);
    $latencyMs = (int) round(((float) curl_getinfo($handle, CURLINFO_TOTAL_TIME)) * 1000);
    $headerBlob = is_string($raw) ? substr($raw, 0, $headerSize) : '';
    $body = is_string($raw) ? substr($raw, $headerSize) : null;
    $location = null;
    if (preg_match('/^Location:\s*(.+)$/mi', $headerBlob, $match) === 1) {
        $location = trim($match[1]);
    }
    curl_close($handle);

    $follow = sameHostTrailingSlashUrl($url, $status, $location);
    if ($follow !== null && $errno === 0) {
        $second = probeUrl($follow);
        if (($second['errno'] ?? 1) === 0) {
            return $second;
        }
    }

    return [
        'status' => $status,
        'errno' => $errno,
        'latency_ms' => $latencyMs,
        'body' => $body,
    ];
}

$probes = [];
if (!function_exists('curl_init')) {
    foreach ($targets as $target) {
        $self = (bool) ($target['self'] ?? false);
        $probes[$target['id']] = [
            'status' => $self ? 200 : 0,
            'ok' => $self,
            'latency_ms' => 0,
            'body' => null,
            'error' => $self ? null : 'probe_unavailable',
        ];
    }
} else {
    foreach ($targets as $target) {
        if ((bool) ($target['self'] ?? false)) {
            $probes[$target['id']] = ['status' => 200, 'ok' => true, 'latency_ms' => 0, 'body' => null, 'error' => null];
            continue;
        }
        $probe = probeUrl($target['url']);
        $error = normalizedError((int) $probe['errno'], (int) $probe['status'], $target['accepted_statuses'] ?? null);
        $probes[$target['id']] = [
            'status' => (int) $probe['status'],
            'ok' => $error === null,
            'latency_ms' => (int) $probe['latency_ms'],
            'body' => $probe['body'],
            'error' => $error,
        ];
    }
}

$results = array_map(static function (array $target) use ($probes): array {
    $probe = $probes[$target['id']];
    $verification = $target['verification'] ?? null;
    $publicationState = $probe['ok'] ? 'unknown' : 'not_verified';
    $verificationError = null;
    if ($probe['ok'] && is_array($verification)) {
        if (($verification['mode'] ?? '') === 'status' || (bool) ($target['self'] ?? false)) {
            $publicationState = 'verified';
        } elseif (($verification['mode'] ?? '') === 'json_subset') {
            try {
                $payload = json_decode((string) $probe['body'], true, 32, JSON_THROW_ON_ERROR);
                foreach (($verification['expected'] ?? []) as $key => $expected) {
                    if (!array_key_exists($key, $payload) || $payload[$key] !== $expected) {
                        throw new RuntimeException('json_subset_mismatch');
                    }
                }
                $publicationState = 'verified';
            } catch (Throwable $error) {
                $publicationState = 'not_verified';
                $verificationError = $error->getMessage() === 'json_subset_mismatch' ? 'json_subset_mismatch' : 'invalid_json';
            }
        }
    }
    return [
        'id' => $target['id'],
        'project_id' => $target['id'],
        'repository' => $target['repository'] ?? $target['id'],
        'label' => $target['label'],
        'domain' => $target['domain'],
        'hostname' => $target['domain'],
        'state' => $probe['ok'] ? 'reachable' : 'unreachable',
        'availability_state' => $probe['ok'] ? 'reachable' : 'unreachable',
        'publication_state' => $publicationState,
        'verification_mode' => $verification['mode'] ?? null,
        'status' => $probe['status'],
        'ok' => $probe['ok'],
        'latency_ms' => $probe['latency_ms'],
        'error' => $probe['error'] ?? $verificationError,
    ];
}, $targets);

$healthy = count(array_filter($results, static fn(array $row): bool => $row['ok']));
$publicationVerified = count(array_filter($results, static fn(array $row): bool => $row['publication_state'] === 'verified'));
$publicationNotVerified = count(array_filter($results, static fn(array $row): bool => $row['publication_state'] === 'not_verified'));
$total = count($results);
$status = $healthy === $total ? 'healthy' : ($healthy > 0 ? 'degraded' : 'unhealthy');

echo json_encode([
    'ok' => true,
    'service' => 'onitok-com-public-status',
    'schema' => 'wellmanifest.status/public-portal/v1',
    'release_fingerprint' => $releaseFingerprint,
    'status' => $status,
    'timestamp' => gmdate('c'),
    'summary' => [
        'total' => $total,
        'healthy' => $healthy,
        'failed' => $total - $healthy,
        'health_percentage' => $total > 0 ? (int) round(($healthy / $total) * 100) : 0,
        'reachable' => $healthy,
        'unreachable' => $total - $healthy,
        'publication_verified' => $publicationVerified,
        'publication_not_verified' => $publicationNotVerified,
        'publication_unknown' => $total - $publicationVerified - $publicationNotVerified,
    ],
    'services' => $results,
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
