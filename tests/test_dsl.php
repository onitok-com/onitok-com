<?php
// SPDX-License-Identifier: Apache-2.0
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/lib/OnitokPageDsl.php';
require_once dirname(__DIR__) . '/app/lib/OnitokRenderer.php';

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
    // 1. Default Revision 1 validation
    $base = OnitokPageDsl::current($tmpDir);
    assertTrue($base['schema'] === OnitokPageDsl::SCHEMA, 'schema matches');
    assertTrue($base['revision'] === 1, 'initial revision is 1');
    OnitokPageDsl::validate($base, 1);

    // 2. Multi-command Polish NL proposal
    $nl = 'przenieś pakiety na początek; zmień kolor na #22c55e; motyw jasny; cena local-box na 9 900 PLN; wyróżnij autonomous-pro; ukryj kompatybilność';
    $res = OnitokPageDsl::propose($nl, $base);
    $draft = $res['draft'];
    assertTrue($draft['sections'][0]['id'] === 'hero', 'hero stays first');
    assertTrue($draft['sections'][1]['id'] === 'pakiety', 'pakiety moved right after hero');
    assertTrue($draft['theme']['layout'] === 'light', 'layout set to light');
    assertTrue($draft['theme']['accent'] === '#22C55E', 'accent set to #22C55E');

    $compat = array_values(array_filter($draft['sections'], fn($s) => $s['id'] === 'kompatybilnosc'))[0];
    assertTrue($compat['enabled'] === false, 'kompatybilnosc hidden');

    $localBox = array_values(array_filter($draft['packages'], fn($p) => $p['id'] === 'local-box'))[0];
    $autoPro = array_values(array_filter($draft['packages'], fn($p) => $p['id'] === 'autonomous-pro'))[0];
    assertTrue($localBox['price'] === '9 900 PLN', 'local-box price updated');
    assertTrue($localBox['featured'] === false && $autoPro['featured'] === true, 'featured moved to autonomous-pro');

    // 3. Fail-closed invariant: hero cannot be hidden
    $heroHidden = false;
    try {
        OnitokPageDsl::propose('ukryj hero', $base);
    } catch (\RuntimeException $e) {
        $heroHidden = ($e->getCode() === 422);
    }
    assertTrue($heroHidden, 'hiding hero must fail closed with 422');

    // 4. Atomic commit + optimistic lock 409 + rollback
    $rev2 = OnitokPageDsl::commit($draft, 1, 'admin:test@prototypowanie.pl', 'Test NL layout update', $tmpDir);
    assertTrue($rev2['revision'] === 2, 'committed revision is 2');
    $staleBlocked = false;
    try {
        OnitokPageDsl::commit($draft, 1, 'admin:test@prototypowanie.pl', 'Stale commit', $tmpDir);
    } catch (\RuntimeException $e) {
        $staleBlocked = ($e->getCode() === 409);
    }
    assertTrue($staleBlocked, 'stale revision must fail with 409');

    $rev3 = OnitokPageDsl::rollback(1, 2, 'admin:test@prototypowanie.pl', $tmpDir);
    assertTrue($rev3['revision'] === 3, 'rollback creates revision 3');
    assertTrue($rev3['theme']['layout'] === 'classic', 'rollback restores classic layout');
    assertTrue(count(OnitokPageDsl::history($tmpDir)) === 3, 'history has 3 snapshots');

    // 5. Renderer XSS protection
    $xssDraft = OnitokPageDsl::propose('ustaw tytuł na <script>alert(1)</script>', $rev3)['draft'];
    $html = OnitokRenderer::render($xssDraft);
    assertTrue(!str_contains($html, '<script>alert(1)</script>'), 'raw script tag must not appear in rendered HTML');
    assertTrue(str_contains($html, '&lt;script&gt;alert(1)&lt;/script&gt;'), 'script tag must be HTML-escaped');
    assertTrue(str_contains($html, '<!-- onitok-dsl revision=3'), 'HTML comment contains revision marker');

    echo "ALL 5 ONITOK DSLLM TESTS PASSED\n";
} finally {
    array_map('unlink', glob($tmpDir . '/*') ?: []);
    @rmdir($tmpDir);
}
