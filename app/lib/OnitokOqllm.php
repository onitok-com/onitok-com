<?php
// SPDX-License-Identifier: Apache-2.0
declare(strict_types=1);

namespace Onitok\Dsl;

/**
 * Switchable OQLLM (https://api.oqllm.com) + TellMesh Grant (tellmesh.grant-receipt/v1)
 * NL -> DSL proposal adapter. Never bypasses OnitokPageDsl::validate().
 */
final class OnitokOqllm
{
    public const DEFAULT_OQLLM_BASE = 'https://api.oqllm.com';
    public const DEFAULT_TELLMESH_ORIGIN = 'https://tellmesh.com';
    public const DEFAULT_MODEL = 'oqlos/system-one-router';
    public const DEFAULT_DEVICE_ID = 'onitok-plesk';

    public static function configPath(?string $override = null): string
    {
        if ($override !== null && $override !== '') {
            return $override;
        }
        $env = getenv('ONITOK_OQLLM_CONFIG');
        if (is_string($env) && $env !== '') {
            return $env;
        }
        return OnitokPageDsl::storeDir() . '/oqllm.config.php';
    }

    public static function loadConfig(?string $configFile = null): array
    {
        $path = self::configPath($configFile);
        $raw = is_file($path) ? (require $path) : [];
        if (!is_array($raw)) {
            $raw = [];
        }
        return [
            'oqllm_base' => rtrim((string)($raw['oqllm_base'] ?? self::DEFAULT_OQLLM_BASE), '/'),
            'model' => (string)($raw['model'] ?? self::DEFAULT_MODEL),
            'tellmesh_origin' => rtrim((string)($raw['tellmesh_origin'] ?? self::DEFAULT_TELLMESH_ORIGIN), '/'),
            'device_id' => (string)($raw['device_id'] ?? self::DEFAULT_DEVICE_ID),
            'bearer_token' => trim((string)($raw['bearer_token'] ?? '')),
            'tellmesh_grant' => trim((string)($raw['tellmesh_grant'] ?? '')),
        ];
    }

    public static function buildTellmeshUrls(array $cfg): array
    {
        $base = rtrim((string)($cfg['tellmesh_origin'] ?? self::DEFAULT_TELLMESH_ORIGIN), '/');
        $deviceId = (string)($cfg['device_id'] ?? self::DEFAULT_DEVICE_ID);
        $connectUrl = $base . '/login/connect.html?' . http_build_query([
            'scope' => 'resources',
            'ttl' => '604800',
            'portal' => 'admin-onitok-com',
            'group' => 'oqllm',
            'device' => $deviceId,
        ]);
        $permissionsUrl = $base . '/login/permissions.html?' . http_build_query([
            'pregrant_uri' => "proc://device/{$deviceId}/oqllm/*",
            'pregrant_principal' => 'portal:admin-onitok-com',
            'pregrant_kind' => 'device',
            'pregrant_effect' => 'read',
            'pregrant_ttl' => '604800',
            'pregrant_summary' => "Onitok Admin Studio (admin.onitok.com) -> api.oqllm.com ({$deviceId})",
        ]);
        return [
            'connect_url' => $connectUrl,
            'permissions_pregrant_url' => $permissionsUrl,
        ];
    }

    public static function probeModels(string $oqllmBase): array
    {
        if (!str_starts_with($oqllmBase, 'https://') || !extension_loaded('curl')) {
            return ['ok' => false, 'models' => []];
        }
        $ch = curl_init($oqllmBase . '/v1/models/');
        if ($ch === false) {
            return ['ok' => false, 'models' => []];
        }
        $body = '';
        curl_setopt_array($ch, [
            CURLOPT_TIMEOUT => 3,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
            CURLOPT_WRITEFUNCTION => static function ($c, string $chunk) use (&$body): int {
                if (strlen($body) + strlen($chunk) > 65536) {
                    return 0;
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ]);
        $ok = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($ok === false || $code !== 200) {
            return ['ok' => false, 'models' => []];
        }
        $decoded = json_decode($body, true);
        $models = [];
        foreach ((array)($decoded['data'] ?? []) as $row) {
            if (is_array($row) && is_string($row['id'] ?? null)) {
                $models[] = $row['id'];
            }
        }
        return ['ok' => true, 'models' => $models];
    }

    public static function status(?string $configFile = null, bool $probe = true): array
    {
        $cfg = self::loadConfig($configFile);
        $urls = self::buildTellmeshUrls($cfg);
        $modelsInfo = $probe ? self::probeModels($cfg['oqllm_base']) : ['ok' => false, 'models' => []];
        return [
            'configured' => $cfg['bearer_token'] !== '' || $cfg['tellmesh_grant'] !== '',
            'has_bearer' => $cfg['bearer_token'] !== '',
            'has_tellmesh_grant' => $cfg['tellmesh_grant'] !== '',
            'oqllm_base' => $cfg['oqllm_base'],
            'model' => $cfg['model'],
            'tellmesh_origin' => $cfg['tellmesh_origin'],
            'device_id' => $cfg['device_id'],
            'connect_url' => $urls['connect_url'],
            'permissions_pregrant_url' => $urls['permissions_pregrant_url'],
            'upstream_reachable' => $modelsInfo['ok'],
            'available_models' => $modelsInfo['models'],
        ];
    }

    private static function validHttpsUrl(string $raw, string $field): string
    {
        $url = rtrim(trim($raw), '/');
        if (!str_starts_with($url, 'https://') || filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new \RuntimeException("Pole {$field} musi być poprawnym adresem https://.", 422);
        }
        return $url;
    }

    public static function saveConfig(array $input, ?string $configFile = null): array
    {
        $existing = self::loadConfig($configFile);
        $oqllmBase = isset($input['oqllm_base'])
            ? self::validHttpsUrl((string)$input['oqllm_base'], 'oqllm_base')
            : $existing['oqllm_base'];
        $tellmeshOrigin = isset($input['tellmesh_origin'])
            ? self::validHttpsUrl((string)$input['tellmesh_origin'], 'tellmesh_origin')
            : $existing['tellmesh_origin'];
        $model = trim((string)($input['model'] ?? $existing['model']));
        if ($model === '' || strlen($model) > 120 || preg_match('/^[A-Za-z0-9._:\/-]+$/D', $model) !== 1) {
            throw new \RuntimeException('Nieprawidłowy identyfikator modelu.', 422);
        }
        $deviceId = trim((string)($input['device_id'] ?? $existing['device_id']));
        if ($deviceId === '' || preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $deviceId) !== 1) {
            throw new \RuntimeException('Nieprawidłowy identyfikator urządzenia TellMesh.', 422);
        }

        $clearSecrets = !empty($input['clear_secrets']);
        $bearer = $clearSecrets ? '' : trim((string)($input['bearer_token'] ?? ''));
        if (!$clearSecrets && $bearer === '') {
            $bearer = $existing['bearer_token'];
        }
        $grant = $clearSecrets ? '' : trim((string)($input['tellmesh_grant'] ?? ''));
        if (!$clearSecrets && $grant === '') {
            $grant = $existing['tellmesh_grant'];
        }

        $next = [
            'oqllm_base' => $oqllmBase,
            'model' => $model,
            'tellmesh_origin' => $tellmeshOrigin,
            'device_id' => $deviceId,
            'bearer_token' => $bearer,
            'tellmesh_grant' => $grant,
        ];

        $path = self::configPath($configFile);
        $dir = dirname($path);
        if (!is_dir($dir)) {
            OnitokPageDsl::check(mkdir($dir, 0700, true) || is_dir($dir), 500, 'Nie można utworzyć katalogu prywatnego.');
        }
        $php = "<?php\ndeclare(strict_types=1);\nreturn " . var_export($next, true) . ";\n";
        $tmp = $path . '.tmp.' . bin2hex(random_bytes(6));
        OnitokPageDsl::check(file_put_contents($tmp, $php) !== false, 500, 'Nie można zapisać konfiguracji OQLLM.');
        chmod($tmp, 0600);
        OnitokPageDsl::check(rename($tmp, $path), 500, 'Nie można podmienić konfiguracji OQLLM.');
        return self::status($configFile, false);
    }

    public static function proposeViaOqllm(string $nlText, array $current, ?string $modelOverride = null, ?string $configFile = null): array
    {
        $cfg = self::loadConfig($configFile);
        if ($cfg['bearer_token'] === '' && $cfg['tellmesh_grant'] === '') {
            throw new \RuntimeException(
                'Silnik OQLLM nie ma jeszcze poświadczeń. Skonfiguruj grant TellMesh lub token Bearer w panelu poniżej.',
                503
            );
        }
        $model = trim((string)($modelOverride ?: $cfg['model']));
        if ($model === '') {
            $model = self::DEFAULT_MODEL;
        }
        if (!str_starts_with($cfg['oqllm_base'], 'https://') || !extension_loaded('curl')) {
            throw new \RuntimeException('Wymagany transport HTTPS oraz cURL do połączenia z OQLLM.', 503);
        }

        $current = OnitokPageDsl::migrate($current);
        $systemPrompt = "Jesteś silnikiem NL->DSL dla strony onitok.com (schemat dsllm.onitok-page/2).\n"
            . "Zwróć WYŁĄCZNIE poprawny obiekt JSON bez żadnego komentarza ani markdown.\n"
            . "Preferowany format odpowiedzi: {\"commands\": [\"polskie polecenie 1\", \"polskie polecenie 2\"]} "
            . "albo pełny zaktualizowany obiekt JSON zgodny ze schematem dsllm.onitok-page/2.\n"
            . "Dozwolone sekcje: hero, bezpieczenstwo, architektura, pakiety, kompatybilnosc, kontakt.\n"
            . "Dozwolone układy: classic, compact, pricing-first, light, split-hero.\n"
            . "Dozwolone pakiety: start, local-box, autonomous-pro, msp.";

        $userPrompt = "Aktualna konfiguracja JSON:\n" . OnitokPageDsl::json($current) . "\n\nPolecenie administratora:\n" . $nlText;
        $payload = json_encode([
            'model' => $model,
            'temperature' => 0.1,
            'messages' => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $userPrompt],
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $headers = ['Content-Type: application/json', 'Accept: application/json'];
        if ($cfg['bearer_token'] !== '') {
            $headers[] = 'Authorization: Bearer ' . $cfg['bearer_token'];
        }
        if ($cfg['tellmesh_grant'] !== '') {
            $headers[] = 'X-TellMesh-Grant: ' . $cfg['tellmesh_grant'];
        }

        $ch = curl_init($cfg['oqllm_base'] . '/v1/chat/completions');
        if ($ch === false) {
            throw new \RuntimeException('Nie można zainicjalizować połączenia z api.oqllm.com.', 503);
        }
        $body = '';
        $receiptId = null;
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_TIMEOUT => 18,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_HEADERFUNCTION => static function ($c, string $headerLine) use (&$receiptId): int {
                if (stripos($headerLine, 'X-TellMesh-Grant-Receipt:') === 0) {
                    $receiptId = trim(substr($headerLine, strlen('X-TellMesh-Grant-Receipt:')));
                }
                return strlen($headerLine);
            },
            CURLOPT_WRITEFUNCTION => static function ($c, string $chunk) use (&$body): int {
                if (strlen($body) + strlen($chunk) > 262144) {
                    return 0;
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ]);
        $ok = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if ($ok === false || $httpCode < 200 || $httpCode >= 300) {
            throw new \RuntimeException('Błąd api.oqllm.com (HTTP ' . $httpCode . '). Sprawdź ważność grantu TellMesh lub model.', 502);
        }
        $resp = json_decode($body, true);
        $content = trim((string)($resp['choices'][0]['message']['content'] ?? ($resp['output'] ?? '')));
        if ($content === '') {
            throw new \RuntimeException('Pusta odpowiedź z api.oqllm.com.', 502);
        }
        if (preg_match('/```(?:json)?\s*(\{.*\})\s*```/s', $content, $fm) === 1) {
            $content = $fm[1];
        }
        $parsed = json_decode($content, true);
        if (!is_array($parsed)) {
            throw new \RuntimeException('Odpowiedź OQLLM nie jest poprawnym JSON-em.', 502);
        }

        if (isset($parsed['commands']) && is_array($parsed['commands'])) {
            $lines = array_values(array_filter($parsed['commands'], static fn($x): bool => is_string($x) && trim($x) !== ''));
            $out = OnitokPageDsl::propose(implode("\n", $lines), $current);
            $out['source'] = 'oqllm:' . $model;
            $out['grant_receipt'] = $receiptId;
            return $out;
        }

        $parsed['revision'] = (int)$current['revision'];
        $validated = OnitokPageDsl::validate($parsed, (int)$current['revision']);
        $changes = [];
        foreach (['brand' => 'Treść marki', 'theme' => 'Motyw i układ', 'menu' => 'Menu nawigacji', 'sections' => 'Sekcje i nagłówki', 'packages' => 'Pakiety i ceny'] as $k => $label) {
            if (OnitokPageDsl::json($current[$k]) !== OnitokPageDsl::json($validated[$k])) {
                $changes[] = $label . ' → zaktualizowano (OQLLM)';
            }
        }
        return [
            'draft' => $validated,
            'changes' => $changes,
            'revision' => (int)$validated['revision'],
            'source' => 'oqllm:' . $model,
            'grant_receipt' => $receiptId,
            'unmatched' => [],
        ];
    }
}
