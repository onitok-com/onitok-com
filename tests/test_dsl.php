<?php
// SPDX-License-Identifier: Apache-2.0
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/lib/OnitokPageDsl.php';
require_once dirname(__DIR__) . '/app/lib/OnitokRenderer.php';
require_once dirname(__DIR__) . '/app/lib/OnitokOqllm.php';

use Onitok\Dsl\OnitokOqllm;
use Onitok\Dsl\OnitokPageDsl;
use Onitok\Dsl\OnitokRenderer;

function assertTrue(bool $cond, string $msg): void
{
    if (!$cond) {
        fwrite(STDERR, "ASSERTION FAILED: {$msg}\n");
        exit(1);
    }
}

$tmpDir = sys_get_temp_dir() . '/onitok-dsl-test-' . bin2hex(random_bytes(4));
mkdir($tmpDir, 0700, true);

try {
    // 1. Default Revision 1 validation (v2 schema)
    $base = OnitokPageDsl::current($tmpDir);
    assertTrue($base['schema'] === OnitokPageDsl::SCHEMA, 'schema matches v2');
    assertTrue($base['revision'] === 1, 'initial revision is 1');
    assertTrue(count($base['menu']) === 6, 'base menu has 6 items');
    OnitokPageDsl::validate($base, 1);

    // 2. All 14 real-world admin NL commands (menu, offer/packages, sections, brand, layout)
    $nlCommands = [
        'zmień menu pakiety na Cennik',
        'dodaj do menu Blog https://blog.onitok.com',
        'ukryj Dokumentacja w menu',
        'zmień nazwę pakietu one na Local Mesh B2B',
        'zmień opis pakietu multi na Szyfrowana sieć mesh w chmurze dla wielu lokalizacji',
        'dodaj punkt do pakietu one: Wsparcie 24/7',
        'usuń punkt z pakietu local-mesh: Ciągłe aktualizacje',
        'zmień cenę cloud-mesh na 249 PLN',
        'zmień badge na Nowa edycja 2026 • Zero-Trust',
        'zmień drugi przycisk na Zobacz demo na żywo',
        'zmień nagłówek pakiety na Przejrzysty cennik B2B',
        'przenieś architekturę przed bezpieczeństwo',
        'przenieś pakiet multi na początek',
        'motyw jasny; zmień kolor na #22c55e; ukryj kompatybilność',
    ];
    $draft = $base;
    foreach ($nlCommands as $cmd) {
        $res = OnitokPageDsl::propose($cmd, $draft);
        assertTrue(count($res['unmatched']) === 0, "unmatched command: {$cmd}");
        assertTrue(count($res['changes']) > 0, "expected changes for: {$cmd}");
        $draft = $res['draft'];
    }

    // Verify exact mutations
    $menuById = array_column($draft['menu'], null, 'id');
    assertTrue($menuById['pakiety']['label_pl'] === 'Cennik', 'menu label renamed');
    assertTrue(isset($menuById['blog']) && $menuById['blog']['href'] === 'https://blog.onitok.com', 'menu blog added');
    assertTrue($menuById['docs']['enabled'] === false, 'docs menu hidden');

    // Remove custom menu item via NL
    $resRmMenu = OnitokPageDsl::propose('usuń z menu Blog', $draft);
    assertTrue(count($resRmMenu['unmatched']) === 0, 'remove menu matched');
    $menuAfterRm = array_column($resRmMenu['draft']['menu'], null, 'id');
    assertTrue(!isset($menuAfterRm['blog']), 'custom blog menu item removed');

    $pkgLocal = array_values(array_filter($draft['packages'], fn($p) => $p['id'] === 'local-mesh'))[0];
    $pkgCloud = $draft['packages'][0];
    assertTrue($pkgCloud['id'] === 'cloud-mesh' && $pkgCloud['price'] === '249 PLN', 'cloud-mesh (alias multi) moved first and price updated');
    assertTrue($pkgLocal['name'] === 'Local Mesh B2B', 'local-mesh (alias one) package renamed');
    assertTrue(in_array('Wsparcie 24/7', $pkgLocal['features'], true), 'feature added to local-mesh');
    assertTrue(count($pkgLocal['features']) === 5, '1 feature removed and 1 added on local-mesh');
    assertTrue($pkgCloud['sub_pl'] === 'Szyfrowana sieć mesh w chmurze dla wielu lokalizacji', 'cloud-mesh subtitle updated');
    assertTrue($draft['brand']['badge_pl'] === 'Nowa edycja 2026 • Zero-Trust', 'badge updated');
    assertTrue($draft['brand']['cta_secondary_pl'] === 'Zobacz demo na żywo', 'secondary CTA updated');
    assertTrue($draft['theme']['layout'] === 'light' && $draft['theme']['accent'] === '#22C55E', 'light theme + green');

    $secById = array_column($draft['sections'], null, 'id');
    assertTrue($secById['pakiety']['heading_pl'] === 'Przejrzysty cennik B2B', 'pakiety heading updated without touching hero title');
    assertTrue($draft['brand']['title_pl'] === $base['brand']['title_pl'], 'hero title untouched');
    $secOrder = array_column($draft['sections'], 'id');
    assertTrue(array_search('architektura', $secOrder, true) < array_search('bezpieczenstwo', $secOrder, true), 'architektura moved before bezpieczenstwo');
    assertTrue($secById['kompatybilnosc']['enabled'] === false, 'kompatybilnosc hidden');

    // 3. Fail-closed invariants: hero cannot be hidden & javascript: href rejected
    $heroHidden = false;
    try {
        OnitokPageDsl::propose('ukryj hero', $base);
    } catch (\RuntimeException $e) {
        $heroHidden = ($e->getCode() === 422);
    }
    assertTrue($heroHidden, 'hiding hero must fail closed with 422');

    $xssMenuBlocked = false;
    try {
        OnitokPageDsl::propose('dodaj do menu Evil javascript:alert(1)', $base);
    } catch (\RuntimeException $e) {
        $xssMenuBlocked = ($e->getCode() === 422);
    }
    assertTrue($xssMenuBlocked, 'javascript: menu link must fail closed with 422');

    // 4. Backward compatibility: legacy v1 snapshot migration + SHA-256 verification
    $v1 = $base;
    $v1['schema'] = OnitokPageDsl::LEGACY_SCHEMA;
    unset($v1['menu'], $v1['brand']['footer_pl']);
    foreach ($v1['sections'] as $i => $s) {
        unset($v1['sections'][$i]['heading_pl'], $v1['sections'][$i]['heading_en'], $v1['sections'][$i]['sub_pl'], $v1['sections'][$i]['sub_en']);
    }
    $legacyDir = $tmpDir . '/legacy';
    mkdir($legacyDir, 0700, true);
    file_put_contents($legacyDir . '/versions.json', json_encode(['versions' => [[
        'revision' => 1,
        'at' => gmdate('c'),
        'by' => 'system',
        'note' => 'Legacy v1',
        'sha' => hash('sha256', OnitokPageDsl::json($v1)),
        'profile' => $v1,
    ]]]));
    $migrated = OnitokPageDsl::current($legacyDir);
    assertTrue($migrated['schema'] === OnitokPageDsl::SCHEMA && count($migrated['menu']) === 6, 'legacy v1 migrated cleanly');

    // 5. Commit + optimistic lock 409 + rollback
    $rev2 = OnitokPageDsl::commit($draft, 1, 'admin:test@prototypowanie.pl', 'Test v2 NL update', $tmpDir);
    assertTrue($rev2['revision'] === 2, 'committed revision is 2');
    $staleBlocked = false;
    try {
        OnitokPageDsl::commit($draft, 1, 'admin:test@prototypowanie.pl', 'Stale commit', $tmpDir);
    } catch (\RuntimeException $e) {
        $staleBlocked = ($e->getCode() === 409);
    }
    assertTrue($staleBlocked, 'stale revision must fail with 409');
    $rev3 = OnitokPageDsl::rollback(1, 2, 'admin:test@prototypowanie.pl', $tmpDir);
    assertTrue($rev3['revision'] === 3 && $rev3['theme']['layout'] === 'classic', 'rollback creates revision 3');

    // 6. Renderer dynamic menu, heading, customer/payment portal links, and XSS protection
    $html = OnitokRenderer::render($draft);
    assertTrue(str_contains($html, 'Cennik') && str_contains($html, 'Przejrzysty cennik B2B'), 'rendered HTML contains renamed menu & section heading');
    assertTrue(str_contains($html, 'https://user.onitok.com/?plan=local-mesh') && str_contains($html, 'https://user.onitok.com/?plan=cloud-mesh') && str_contains($html, 'https://pay.onitok.com/'), 'rendered HTML wires Local Mesh / Cloud Mesh to user.onitok.com and links pay.onitok.com');
    assertTrue(str_contains($html, 'https://nano.onitok.net/') && str_contains($html, 'https://pi.onitok.net/') && str_contains($html, 'https://orin.onitok.net/'), 'rendered HTML links nano/pi/orin.onitok.net hardware pages');
    assertTrue(
        str_contains($html, 'onitok-portal-footer')
        && str_contains($html, 'portalmenu@9edbccfa3a311e5256540c6ff184ab5e3ac38edd/portalmenu.js')
        && str_contains($html, 'data-portalmenu')
        && str_contains($html, 'https://personauth.com/')
        && str_contains($html, 'https://onitok.net/')
        && str_contains($html, 'https://get.onitok.com/')
        && str_contains($html, 'https://docs.onitok.com/'),
        'rendered HTML includes standardized ecosystem footer and pinned PortalMenu widget'
    );
    $xssDraft = OnitokPageDsl::propose('ustaw tytuł na <script>alert(1)</script>', $rev3)['draft'];
    $xssHtml = OnitokRenderer::render($xssDraft);
    assertTrue(!str_contains($xssHtml, '<script>alert(1)</script>'), 'raw script tag must not appear');
    assertTrue(str_contains($xssHtml, '&lt;script&gt;alert(1)&lt;/script&gt;'), 'script tag must be escaped');

    // 7. OnitokOqllm TellMesh config & fail-closed unconfigured propose
    $oqCfg = $tmpDir . '/oqllm.config.php';
    $st = OnitokOqllm::status($oqCfg, false);
    assertTrue($st['configured'] === false && str_contains($st['permissions_pregrant_url'], 'tellmesh.com/login/permissions.html'), 'TellMesh pregrant URL built');
    $oqBlocked = false;
    try {
        OnitokOqllm::proposeViaOqllm('zmień kolor na #112233', $rev3, null, $oqCfg);
    } catch (\RuntimeException $e) {
        $oqBlocked = ($e->getCode() === 503);
    }
    assertTrue($oqBlocked, 'unconfigured OQLLM must fail closed with 503');

    // 8. Central live-prices.js + OnitokPageDsl::overlayLiveOffers() check
    assertTrue(
        str_contains($html, 'https://api.prototypowanie.pl/client/live-prices.js')
        && str_contains($html, 'data-channel="pay-onitok-com"')
        && str_contains($html, 'data-offer-price="local-mesh"'),
        'rendered HTML includes live-prices.js widget and data-offer-price markers'
    );
    $mockDir = $tmpDir . '/mock-offers';
    mkdir($mockDir, 0700, true);
    file_put_contents($mockDir . '/api.php', <<<'PHP'
<?php
header('Content-Type: application/json');
echo json_encode([
    'ok' => true,
    'channel' => [
        'channel_id' => 'pay-onitok-com',
        'plans' => [
            ['id' => 'local-mesh', 'net_minor' => 5900, 'quote_only' => false, 'active' => true],
        ],
    ],
]);
PHP
    );
    $sock = @stream_socket_server('tcp://127.0.0.1:0');
    assertTrue(is_resource($sock), 'allocated free port for onitok mock offers server');
    $addr = stream_socket_get_name($sock, false);
    fclose($sock);
    $mockPort = (int)substr((string)$addr, strrpos((string)$addr, ':') + 1);
    $pidM = (int)trim((string)shell_exec(sprintf('php -S 127.0.0.1:%d -t %s >/dev/null 2>&1 & echo $!', $mockPort, escapeshellarg($mockDir))));
    try {
        $mReady = false;
        for ($i = 0; $i < 25; $i++) {
            usleep(80000);
            if (is_string(@file_get_contents("http://127.0.0.1:{$mockPort}/api.php?op=offers/channel&channel=pay-onitok-com"))) {
                $mReady = true;
                break;
            }
        }
        assertTrue($mReady, 'mock central offers server started for onitok-com');
        $overlaid = OnitokPageDsl::overlayLiveOffers($base, "http://127.0.0.1:{$mockPort}");
        $overLocal = array_values(array_filter($overlaid['packages'], fn($p) => $p['id'] === 'local-mesh'))[0] ?? null;
        assertTrue($overLocal !== null && $overLocal['price'] === '59 PLN' && ($overlaid['offers_source'] ?? '') === 'api.prototypowanie.pl', 'overlayLiveOffers updates package price from central API');
    } finally {
        if ($pidM > 0) shell_exec("kill {$pidM} 2>/dev/null || true");
        @unlink($mockDir . '/api.php');
        @rmdir($mockDir);
    }

    echo "ALL ONITOK DSLLM v2 + OQLLM/TELLMESH TESTS PASSED\n";
} finally {
    array_map('unlink', glob($tmpDir . '/legacy/*') ?: []);
    @rmdir($tmpDir . '/legacy');
    array_map('unlink', glob($tmpDir . '/*') ?: []);
    @rmdir($tmpDir);
}
