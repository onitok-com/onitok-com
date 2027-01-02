<?php
// SPDX-License-Identifier: Apache-2.0
declare(strict_types=1);

namespace Onitok\Dsl;

/**
 * Deterministic HTML renderer for validated dsllm.onitok-page/2 profiles.
 * Every text field and URL is escaped with htmlspecialchars(); menu, layout, headings,
 * section order, and packages are driven by DSL.
 */
final class OnitokRenderer
{
    private static function h(string $v): string
    {
        return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function render(array $cfg, string $cspNonce = ''): string
    {
        $nonceAttr = $cspNonce !== '' ? ' nonce="' . self::h($cspNonce) . '"' : '';
        $cfg = OnitokPageDsl::migrate($cfg);
        $b = $cfg['brand'];
        $t = $cfg['theme'];
        $layout = (string)$t['layout'];
        $isLight = ($layout === 'light');
        $bg = $isLight ? '#f8fafc' : (string)$t['bg'];
        $bgCard = $isLight ? '#ffffff' : '#121932';
        $bgCardHi = $isLight ? '#f0f9ff' : '#172142';
        $border = $isLight ? '#cbd5e1' : '#25335c';
        $text = $isLight ? '#0f172a' : '#eef2ff';
        $muted = $isLight ? '#475569' : '#9aa7c7';
        $accent = (string)$t['accent'];
        $accent2 = (string)$t['accent2'];
        $rev = (int)$cfg['revision'];
        $sha = substr(hash('sha256', OnitokPageDsl::json($cfg)), 0, 12);

        $secById = [];
        foreach ($cfg['sections'] as $sec) {
            $secById[(string)$sec['id']] = $sec;
        }

        $bodySections = '';
        foreach ($cfg['sections'] as $sec) {
            if (!($sec['enabled'] ?? false)) {
                continue;
            }
            $id = (string)$sec['id'];
            $bodySections .= match ($id) {
                'hero' => self::renderHero($b),
                'bezpieczenstwo' => self::renderSecurity($sec),
                'architektura' => self::renderArchitecture($sec),
                'pakiety' => self::renderPackages($sec, $cfg['packages'], (string)$b['contact_email']),
                'kompatybilnosc' => self::renderCompatibility($sec),
                'kontakt' => self::renderContact($sec, (string)$b['contact_email']),
                default => '',
            } . "\n";
        }

        $navLinks = '';
        foreach ($cfg['menu'] as $item) {
            if (!($item['enabled'] ?? false)) {
                continue;
            }
            $href = (string)$item['href'];
            if (str_starts_with($href, '#')) {
                $targetId = substr($href, 1);
                if (isset($secById[$targetId]) && !($secById[$targetId]['enabled'] ?? false)) {
                    continue;
                }
            }
            $lPl = self::h((string)$item['label_pl']);
            $lEn = self::h((string)$item['label_en']);
            $safeHref = self::h($href);
            $ext = !empty($item['external']) ? ' target="_blank" rel="noopener"' : '';
            $navLinks .= "<a class=\"hide-sm\" href=\"{$safeHref}\"{$ext}><span data-lang=\"pl\">{$lPl}</span><span data-lang=\"en\">{$lEn}</span></a>\n        ";
        }

        $brandName = self::h((string)$b['name']);
        $email = self::h((string)$b['contact_email']);
        $footerPl = self::h((string)$b['footer_pl']);
        $compactPad = $layout === 'compact' ? '40px 0' : '64px 0';
        $heroBg = $isLight
            ? 'linear-gradient(180deg, #e0f2fe 0%, #f8fafc 45%)'
            : "radial-gradient(1200px 600px at 50% -10%, #192652 0%, {$bg} 55%)";

        return <<<HTML
<!doctype html>
<html lang="pl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Onitok — Lokalna infrastruktura Zero-Trust dla autonomicznych agentów AI</title>
  <meta name="description" content="Onitok Local Box: tożsamość (OIDC/OTP/RFC 8628), kustodia sekretów i brama MCP za istniejącym routerem firmy.">
  <!-- onitok-dsl revision={$rev} sha={$sha} layout={$layout} -->
  <style>
    :root {
      --bg: {$bg};
      --bg-card: {$bgCard};
      --bg-card-hi: {$bgCardHi};
      --border: {$border};
      --text: {$text};
      --muted: {$muted};
      --accent: {$accent};
      --accent-2: {$accent2};
      --radius: 14px;
      --max: 1120px;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    html { scroll-behavior: smooth; }
    body {
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, sans-serif;
      background: {$heroBg};
      color: var(--text);
      line-height: 1.6;
      -webkit-font-smoothing: antialiased;
    }
    a { color: var(--accent); text-decoration: none; }
    a:hover { text-decoration: underline; }
    .wrap { max-width: var(--max); margin: 0 auto; padding: 0 24px; }
    header { position: sticky; top: 0; z-index: 50; background: {$bgCard}; border-bottom: 1px solid var(--border); }
    .nav { display: flex; align-items: center; justify-content: space-between; height: 68px; gap: 16px; }
    .brand { display: flex; align-items: center; gap: 10px; font-weight: 800; font-size: 1.2rem; color: var(--text); }
    .brand-dot { width: 12px; height: 12px; border-radius: 50%; background: linear-gradient(135deg, var(--accent), var(--accent-2)); box-shadow: 0 0 14px var(--accent); }
    .nav-links { display: flex; align-items: center; gap: 20px; font-size: 0.94rem; }
    .nav-links a { color: var(--muted); }
    .nav-links a:hover { color: var(--text); text-decoration: none; }
    .lang-btn { background: var(--bg-card); color: var(--text); border: 1px solid var(--border); border-radius: 8px; padding: 6px 11px; font-size: 0.84rem; font-weight: 600; cursor: pointer; }
    .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 13px 22px; border-radius: 10px; font-weight: 600; font-size: 0.96rem; cursor: pointer; border: 1px solid transparent; }
    .btn-primary { background: linear-gradient(135deg, var(--accent), #2563eb); color: #fff; }
    .btn-primary:hover { text-decoration: none; opacity: 0.94; }
    .btn-ghost { background: var(--bg-card); color: var(--text); border-color: var(--border); }
    .btn-ghost:hover { border-color: var(--accent); text-decoration: none; }
    .hero { padding: 78px 0 58px; text-align: center; }
    body.layout-split-hero .hero { text-align: left; }
    body.layout-split-hero .hero-cta, body.layout-split-hero .trust-strip { justify-content: flex-start; }
    .badge { display: inline-flex; align-items: center; gap: 8px; padding: 6px 14px; border-radius: 999px; border: 1px solid var(--accent-2); color: var(--accent-2); font-size: 0.85rem; font-weight: 600; margin-bottom: 22px; }
    h1 { font-size: clamp(2.1rem, 4.5vw, 3.4rem); line-height: 1.12; letter-spacing: -0.03em; font-weight: 800; max-width: 900px; margin: 0 auto 20px; }
    body.layout-split-hero h1, body.layout-split-hero .hero p.lead { margin-left: 0; }
    .hero p.lead { font-size: clamp(1.02rem, 1.8vw, 1.18rem); color: var(--muted); max-width: 740px; margin: 0 auto 30px; }
    .hero-cta { display: flex; flex-wrap: wrap; justify-content: center; gap: 14px; margin-bottom: 36px; }
    .trust-strip { display: flex; flex-wrap: wrap; justify-content: center; gap: 12px 24px; color: var(--muted); font-size: 0.88rem; }
    .trust-strip strong { color: var(--text); }
    section { padding: {$compactPad}; border-top: 1px solid var(--border); }
    .sec-head { max-width: 720px; margin-bottom: 32px; }
    .sec-kicker { color: var(--accent); text-transform: uppercase; letter-spacing: 0.1em; font-size: 0.78rem; font-weight: 700; margin-bottom: 8px; }
    h2 { font-size: clamp(1.55rem, 3vw, 2.2rem); letter-spacing: -0.02em; margin-bottom: 12px; }
    .sec-head p { color: var(--muted); }
    .grid-3 { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; }
    .grid-4 { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; }
    .card { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius); padding: 24px; }
    .card h3 { font-size: 1.12rem; margin-bottom: 10px; }
    .card p { color: var(--muted); font-size: 0.94rem; }
    .mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 0.84rem; color: var(--accent); padding: 2px 6px; border-radius: 6px; border: 1px solid var(--border); }
    .arch-box { background: #0d1429; color: #dbeafe; border: 1px solid var(--border); border-radius: var(--radius); padding: 26px; overflow-x: auto; }
    .arch-pre { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 0.86rem; line-height: 1.55; white-space: pre; }
    .arch-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; margin-top: 20px; }
    .arch-pill { background: #121932; border: 1px solid #25335c; border-radius: 10px; padding: 14px 16px; }
    .arch-pill strong { display: block; margin-bottom: 4px; color: var(--accent-2); font-size: 0.92rem; }
    .arch-pill span { color: #9aa7c7; font-size: 0.86rem; }
    .price-card { display: flex; flex-direction: column; justify-content: space-between; background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius); padding: 26px; position: relative; }
    .price-card.featured { background: var(--bg-card-hi); border-color: var(--accent); }
    .pop-tag { position: absolute; top: -12px; right: 18px; background: var(--accent); color: #081020; font-weight: 800; font-size: 0.72rem; text-transform: uppercase; padding: 4px 10px; border-radius: 999px; }
    .price-card h3 { font-size: 1.2rem; margin-bottom: 6px; }
    .price-sub { color: var(--muted); font-size: 0.88rem; margin-bottom: 16px; min-height: 40px; }
    .price-val { font-size: 1.55rem; font-weight: 800; margin-bottom: 16px; color: var(--text); }
    .price-val small { font-size: 0.84rem; font-weight: 500; color: var(--muted); }
    .feat-list { list-style: none; margin-bottom: 24px; }
    .feat-list li { font-size: 0.9rem; color: var(--text); padding: 6px 0; border-bottom: 1px dashed var(--border); }
    .feat-list li::before { content: "✓ "; color: var(--accent-2); font-weight: 700; }
    .table-wrap { overflow-x: auto; border: 1px solid var(--border); border-radius: var(--radius); }
    table { width: 100%; border-collapse: collapse; background: var(--bg-card); font-size: 0.92rem; }
    th, td { text-align: left; padding: 14px 16px; border-bottom: 1px solid var(--border); }
    th { color: var(--muted); font-size: 0.82rem; text-transform: uppercase; letter-spacing: 0.05em; }
    tr:last-child td { border-bottom: none; }
    .ok { color: var(--accent-2); font-weight: 700; }
    .cta-panel { background: var(--bg-card-hi); border: 1px solid var(--accent); border-radius: 18px; padding: 40px 28px; text-align: center; }
    .cta-panel p { color: var(--muted); max-width: 640px; margin: 12px auto 24px; }
    footer.onitok-portal-footer { border-top: 1px solid var(--border); padding: 28px 0 44px; color: var(--muted); font-size: 0.84rem; margin-top: 24px; }
    .onitok-foot-head { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 10px 16px; padding-bottom: 14px; border-bottom: 1px solid var(--border); margin-bottom: 16px; }
    .onitok-foot-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 16px 24px; }
    .onitok-foot-group { display: flex; flex-direction: column; gap: 5px; }
    .onitok-foot-group strong { color: var(--text); font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 2px; }
    .onitok-foot-group a { color: var(--muted); text-decoration: none; }
    .onitok-foot-group a:hover { color: var(--accent); text-decoration: underline; }
    [data-lang="en"] { display: none; }
    body.en [data-lang="pl"] { display: none; }
    body.en [data-lang="en"] { display: initial; }
    body.en h1[data-lang="en"], body.en h2[data-lang="en"], body.en p[data-lang="en"], body.en div[data-lang="en"] { display: block; }
    body.en a.btn[data-lang="en"] { display: inline-flex; }
    @media (max-width: 720px) { .nav-links a.hide-sm { display: none; } .hero { padding: 52px 0 40px; } }
  </style>
</head>
<body class="layout-{$layout}">
  <header>
    <div class="wrap nav">
      <a class="brand" href="#">
        <span class="brand-dot" aria-hidden="true"></span>
        <span>{$brandName}</span>
      </a>
      <nav class="nav-links">
        {$navLinks}<a href="https://get.onitok.com/">Pobierz (.deb)</a><a href="https://user.onitok.com/" style="color:var(--accent-2);font-weight:700;">Panel klienta</a><button id="langToggle" class="lang-btn" type="button" aria-label="Switch language">EN</button>
      </nav>
    </div>
  </header>

  <main>
{$bodySections}
  </main>

  <footer class="onitok-portal-footer">
    <div class="wrap">
      <div class="onitok-foot-head">
        <div><strong>{$footerPl}</strong> &bull; rev #{$rev}</div>
        <div><a href="https://personauth.com/" target="_blank" rel="noopener">PersonAuth SSO</a> &bull; <a href="mailto:{$email}">{$email}</a></div>
      </div>
      <div class="onitok-foot-grid">
        <div class="onitok-foot-group">
          <strong>Portale onitok.com</strong>
          <a href="https://onitok.com/">onitok.com</a>
          <a href="https://admin.onitok.com/">admin.onitok.com</a>
          <a href="https://user.onitok.com/">user.onitok.com</a>
          <a href="https://pay.onitok.com/">pay.onitok.com</a>
          <a href="https://get.onitok.com/">get.onitok.com</a>
          <a href="https://docs.onitok.com/" target="_blank" rel="noopener">docs.onitok.com</a>
          <a href="https://status.onitok.com/">status.onitok.com</a>
        </div>
        <div class="onitok-foot-group">
          <strong>Ekosystem onitok.net</strong>
          <a href="https://onitok.net/">onitok.net</a>
          <a href="https://nano.onitok.net/">nano.onitok.net</a>
          <a href="https://pi.onitok.net/">pi.onitok.net</a>
          <a href="https://orin.onitok.net/">orin.onitok.net</a>
          <a href="https://get.onitok.net/">get.onitok.net</a>
          <a href="https://docs.onitok.net/">docs.onitok.net</a>
          <a href="https://nas.onitok.net/">nas.onitok.net</a>
          <a href="https://status.onitok.net/">status.onitok.net</a>
        </div>
        <div class="onitok-foot-group">
          <strong>Infrastruktura i tożsamość</strong>
          <a href="https://personauth.com/" target="_blank" rel="noopener">PersonAuth SSO</a>
          <a href="https://personauth.com/api/v1/portal/menu" target="_blank" rel="noopener">Katalog portali PersonAuth</a>
          <a href="https://status.personauth.com/" target="_blank" rel="noopener">PersonAuth Status</a>
          <a href="https://github.com/semcod/portalhub" target="_blank" rel="noopener">PortalHub</a>
          <a href="https://github.com/semcod/portalmenu" target="_blank" rel="noopener">PortalMenu</a>
        </div>
        <div class="onitok-foot-group">
          <strong>Prawne i kontakt</strong>
          <a href="https://onitok.com/legal/terms.html">Regulamin</a>
          <a href="https://onitok.com/legal/privacy.html">RODO</a>
          <a href="https://onitok.com/legal/dpa.html">DPA</a>
          <a href="https://onitok.com/legal/sla.html">SLA</a>
          <a href="mailto:{$email}">{$email}</a>
        </div>
      </div>
    </div>
  </footer>

  <script src="https://api.prototypowanie.pl/client/live-prices.js" data-channel="pay-onitok-com" defer></script>
  <script src="https://cdn.jsdelivr.net/gh/semcod/portalmenu@9edbccfa3a311e5256540c6ff184ab5e3ac38edd/portalmenu.js" data-portalmenu data-title="PortalHub • PersonAuth" defer></script>
  <script{$nonceAttr}>
    (function () {
      var btn = document.getElementById('langToggle');
      if (!btn) return;
      btn.addEventListener('click', function () {
        var isEn = document.body.classList.toggle('en');
        btn.textContent = isEn ? 'PL' : 'EN';
        document.documentElement.lang = isEn ? 'en' : 'pl';
      });
    })();
  </script>
</body>
</html>
HTML;
    }

    private static function renderHero(array $b): string
    {
        $badgePl = self::h((string)$b['badge_pl']);
        $badgeEn = self::h((string)$b['badge_en']);
        $titlePl = self::h((string)$b['title_pl']);
        $titleEn = self::h((string)$b['title_en']);
        $leadPl = self::h((string)$b['lead_pl']);
        $leadEn = self::h((string)$b['lead_en']);
        $cta1Pl = self::h((string)$b['cta_primary_pl']);
        $cta1En = self::h((string)$b['cta_primary_en']);
        $cta2Pl = self::h((string)$b['cta_secondary_pl']);
        $cta2En = self::h((string)$b['cta_secondary_en']);

        return <<<HTML
    <section id="hero" class="hero" style="border-top:none;">
      <div class="wrap">
        <div class="badge"><span data-lang="pl">{$badgePl}</span><span data-lang="en">{$badgeEn}</span></div>
        <h1 data-lang="pl">{$titlePl}</h1>
        <h1 data-lang="en">{$titleEn}</h1>
        <p class="lead" data-lang="pl">{$leadPl}</p>
        <p class="lead" data-lang="en">{$leadEn}</p>
        <div class="hero-cta">
          <a class="btn btn-primary" href="#pakiety" data-lang="pl">{$cta1Pl}</a>
          <a class="btn btn-primary" href="#pakiety" data-lang="en">{$cta1En}</a>
          <a class="btn btn-ghost" href="#kontakt" data-lang="pl">{$cta2Pl}</a>
          <a class="btn btn-ghost" href="#kontakt" data-lang="en">{$cta2En}</a>
        </div>
        <div class="trust-strip">
          <span>&#9989; <strong>Zero zmian na routerze</strong> (LAN behind NAT)</span>
          <span>&#9989; <strong>Windows / macOS / Linux / iOS / Android</strong></span>
          <span>&#9989; <strong>Single-Org &amp; Multi-Org</strong> (<span class="mono">tenant</span> + <span class="mono">scope://</span>)</span>
          <span>&#9989; <strong>18/18 E2E</strong> (443 &amp; 8443 Digital Twin)</span>
        </div>
      </div>
    </section>
HTML;
    }

    private static function renderSecurity(array $sec): string
    {
        $hPl = self::h((string)$sec['heading_pl']);
        $hEn = self::h((string)$sec['heading_en']);
        $sPl = self::h((string)$sec['sub_pl']);
        $sEn = self::h((string)$sec['sub_en']);
        return <<<HTML
    <section id="bezpieczenstwo">
      <div class="wrap">
        <div class="sec-head">
          <div class="sec-kicker"><span data-lang="pl">Dlaczego działy IT wybierają Onitok</span><span data-lang="en">Why IT &amp; Security approve Onitok</span></div>
          <h2 data-lang="pl">{$hPl}</h2>
          <h2 data-lang="en">{$hEn}</h2>
          <p data-lang="pl">{$sPl}</p>
          <p data-lang="en">{$sEn}</p>
        </div>
        <div class="grid-3">
          <div class="card">
            <h3><span data-lang="pl">1. Bezhasłowe logowanie i zatwierdzanie agentów</span><span data-lang="en">1. Passwordless OTP &amp; Agent Approval</span></h3>
            <p data-lang="pl">Pracownicy logują się 8-cyfrowym kodem z firmowego e-maila (SMTP). CLI oraz agenty AI proszą o dostęp przez standard <span class="mono">RFC 8628</span> — człowiek zatwierdza kod jednym kliknięciem.</p>
            <p data-lang="en">Staff sign in with 8-digit e-mail OTP via your corporate SMTP. CLIs and AI agents request scoped access via <span class="mono">RFC 8628</span> device flow — approved by a human in one click.</p>
          </div>
          <div class="card">
            <h3><span data-lang="pl">2. Dzierżawy sekretów zamiast surowych haseł</span><span data-lang="en">2. Scoped Secret Leases, Never Raw Passwords</span></h3>
            <p data-lang="pl">Agenty nigdy nie dostają hasła do ERP/CRM. Otrzymują krótkotrwałą dzierżawę przypiętą do projektu (<span class="mono">scope://domena/org/projekt</span>) lub jednorazowy <span class="mono">grant://</span> do sesji, kasowanej po pracy.</p>
            <p data-lang="en">Agents never see raw ERP/CRM credentials. They receive short-lived leases bound to <span class="mono">scope://domain/org/project</span> or a single-use session <span class="mono">grant://</span> wiped on close.</p>
          </div>
          <div class="card">
            <h3><span data-lang="pl">3. Działa za Twoim obecnym routerem</span><span data-lang="en">3. Drop-In Behind Your Existing Router</span></h3>
            <p data-lang="pl">Wpinasz pudełko kablem Ethernet do sieci LAN. Brak przekierowań portów, pełna obsługa dual-stack DNS (<span class="mono">.internal</span> lub <span class="mono">*.lan.onitok.com</span> z Let’s Encrypt) i niestandardowych portów (np. <span class="mono">8443</span>).</p>
            <p data-lang="en">Plug into your LAN with one Ethernet cable. No port forwarding, full dual-stack DNS (<span class="mono">.internal</span> or <span class="mono">*.lan.onitok.com</span> with Let’s Encrypt), and custom ingress ports (<span class="mono">8443</span>).</p>
          </div>
        </div>
      </div>
    </section>
HTML;
    }

    private static function renderArchitecture(array $sec): string
    {
        $hPl = self::h((string)$sec['heading_pl']);
        $hEn = self::h((string)$sec['heading_en']);
        $sPl = self::h((string)$sec['sub_pl']);
        $sEn = self::h((string)$sec['sub_en']);
        return <<<HTML
    <section id="architektura">
      <div class="wrap">
        <div class="sec-head">
          <div class="sec-kicker"><span data-lang="pl">Architektura wdrożenia</span><span data-lang="en">Deployment Architecture</span></div>
          <h2 data-lang="pl">{$hPl}</h2>
          <h2 data-lang="en">{$hEn}</h2>
          <p data-lang="pl">{$sPl}</p>
          <p data-lang="en">{$sEn}</p>
        </div>
        <div class="arch-box">
<pre class="arch-pre">[Internet]
    |
[Istniejący Router / Firewall firmy]  &lt;-- ZERO zmian i ZERO port-forwardingu
    |
    +-- [Laptopy / Telefony (Win, macOS, Linux, iOS, Android)]
    +-- [Lokalne AI: OpenWebUI / MCP / Subactor / CLI]
    |
    +-- [Onitok Local Box — 1 adres IP w sieci LAN]
          +-- Caddy Ingress (HTTPS/HTTP2, port 443 lub 8443, Let's Encrypt lub Local CA)
          |     +-- https://auth.&lt;domena&gt;   --&gt; PersonAuth (OIDC, OTP SMTP, RFC 8628, tenant)
          |     +-- https://vault.&lt;domena&gt;  --&gt; Lockerless (Credential Vault, dzierżawy scope://)
          |     +-- https://mcp.&lt;domena&gt;    --&gt; SubAuth (weryfikacja tokenów MCP / OpenWebUI)
          +-- [Opcjonalnie] Twinerd Session Service (kontenerowe sesje przeglądarkowe grant://)</pre>
          <div class="arch-grid">
            <div class="arch-pill"><strong>auth.&lt;domena&gt;</strong><span>OIDC Discovery, PKCE S256, OTP e-mail, Device Grant RFC 8628, multi-tenant</span></div>
            <div class="arch-pill"><strong>vault.&lt;domena&gt;</strong><span>Kustodia sekretów, dzierżawy z TTL, brak haseł w kodzie i promptach</span></div>
            <div class="arch-pill"><strong>mcp.&lt;domena&gt;</strong><span>Bezstanowa brama weryfikacji MCP/AI z ujednoliconą tożsamością v1</span></div>
            <div class="arch-pill"><strong>Cross-OS DNS &amp; TLS</strong><span>Standard ICANN .internal lub *.lan.onitok.com — zero pułapek mDNS .local</span></div>
          </div>
        </div>
      </div>
    </section>
HTML;
    }

    private static function renderPackages(array $sec, array $packages, string $contactEmail): string
    {
        $hPl = self::h((string)$sec['heading_pl']);
        $hEn = self::h((string)$sec['heading_en']);
        $sPl = self::h((string)$sec['sub_pl']);
        $sEn = self::h((string)$sec['sub_en']);
        $cards = '';
        $safeEmail = self::h($contactEmail);
        foreach ($packages as $pkg) {
            if (!($pkg['enabled'] ?? false)) {
                continue;
            }
            $featured = !empty($pkg['featured']);
            $cls = $featured ? 'price-card featured' : 'price-card';
            $tag = $featured ? '<span class="pop-tag">Rekomendowany</span>' : '';
            $btnCls = $featured ? 'btn btn-primary' : 'btn btn-ghost';
            $name = self::h((string)$pkg['name']);
            $subPl = self::h((string)$pkg['sub_pl']);
            $subEn = self::h((string)$pkg['sub_en']);
            $price = self::h((string)$pkg['price']);
            $unit = self::h((string)$pkg['unit']);
            $ctaPl = self::h((string)$pkg['cta_pl']);
            $ctaEn = self::h((string)$pkg['cta_en']);
            $orderUrl = 'https://user.onitok.com/?plan=' . rawurlencode((string)$pkg['id']);
            $lis = '';
            foreach ($pkg['features'] as $feat) {
                $lis .= '<li>' . self::h((string)$feat) . '</li>';
            }
            $pkgIdEsc = self::h((string)$pkg['id']);
            $cards .= <<<HTML
          <div class="{$cls}">
            {$tag}
            <div>
              <h3>{$name}</h3>
              <div class="price-sub" data-lang="pl">{$subPl}</div>
              <div class="price-sub" data-lang="en">{$subEn}</div>
              <div class="price-val"><span data-offer-price="{$pkgIdEsc}" data-offer-format="compact">{$price}</span> <small>{$unit}</small></div>
              <ul class="feat-list">{$lis}</ul>
            </div>
            <a class="{$btnCls}" href="{$orderUrl}" data-lang="pl">{$ctaPl}</a>
            <a class="{$btnCls}" href="{$orderUrl}" data-lang="en">{$ctaEn}</a>
          </div>
HTML;
        }

        return <<<HTML
    <section id="pakiety">
      <div class="wrap">
        <div class="sec-head">
          <div class="sec-kicker"><span data-lang="pl">Oferta komercyjna B2B</span><span data-lang="en">Commercial B2B Packages</span></div>
          <h2 data-lang="pl">{$hPl}</h2>
          <h2 data-lang="en">{$hEn}</h2>
          <p data-lang="pl">{$sPl}</p>
          <p data-lang="en">{$sEn}</p>
        </div>
        <div class="grid-3">
{$cards}
        </div>
        <div class="sec-head" style="margin-top:40px;">
          <div class="sec-kicker"><span data-lang="pl">Urządzenia sieciowe onitok.net</span><span data-lang="en">onitok.net Network Appliances</span></div>
          <p data-lang="pl">Opcjonalny sprzęt tworzący lokalną sieć onitok.net — zamawiany razem z subskrypcją Local Mesh lub Cloud Mesh.</p>
          <p data-lang="en">Optional hardware forming your local onitok.net network — ordered bundled with Local Mesh or Cloud Mesh.</p>
        </div>
        <div class="grid-3">
          <div class="price-card">
            <div><h3>nano.onitok.net</h3><div class="price-sub">ESP32 Edge Node &bull; ultrakompaktowy węzeł sieciowy</div><div class="price-val">300 PLN <small>netto</small></div></div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;"><a class="btn btn-ghost" href="https://nano.onitok.net/">Specyfikacja</a><a class="btn btn-primary" href="https://user.onitok.com/?plan=local-mesh&amp;device=nano-onitok-net&amp;qty=1">Zamów</a></div>
          </div>
          <div class="price-card">
            <div><h3>pi.onitok.net</h3><div class="price-sub">Raspberry Pi Gateway &bull; biurowa brama Zero-Trust LAN</div><div class="price-val">900 PLN <small>netto</small></div></div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;"><a class="btn btn-ghost" href="https://pi.onitok.net/">Specyfikacja</a><a class="btn btn-primary" href="https://user.onitok.com/?plan=local-mesh&amp;device=pi-onitok-net&amp;qty=1">Zamów</a></div>
          </div>
          <div class="price-card featured">
            <div><h3>orin.onitok.net</h3><div class="price-sub">Edge AI Appliance &bull; lokalny LLM + Cloud Mesh GPU</div><div class="price-val">2 900 PLN <small>netto</small></div></div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;"><a class="btn btn-ghost" href="https://orin.onitok.net/">Specyfikacja</a><a class="btn btn-primary" href="https://user.onitok.com/?plan=cloud-mesh&amp;device=orin-onitok-net&amp;qty=1">Zamów</a></div>
          </div>
        </div>
      </div>
    </section>
HTML;
    }

    private static function renderCompatibility(array $sec): string
    {
        $hPl = self::h((string)$sec['heading_pl']);
        $hEn = self::h((string)$sec['heading_en']);
        return <<<HTML
    <section id="kompatybilnosc">
      <div class="wrap">
        <div class="sec-head">
          <div class="sec-kicker"><span data-lang="pl">Kompatybilność sieciowa</span><span data-lang="en">Network Compatibility</span></div>
          <h2 data-lang="pl">{$hPl}</h2>
          <h2 data-lang="en">{$hEn}</h2>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr><th>Scenariusz sieciowy klienta</th><th>Tryb DNS</th><th>Certyfikat TLS</th><th>Zmiany na routerze</th></tr>
            </thead>
            <tbody>
              <tr><td><strong>Małe biuro / router SOHO</strong></td><td><span class="mono">*.lan.onitok.com</span> (Magic DNS)</td><td class="ok">Automatyczny Let’s Encrypt (DNS-01)</td><td class="ok">Brak (0 zmian)</td></tr>
              <tr><td><strong>Korporacja / Windows AD DNS</strong></td><td><span class="mono">*.onitok.internal</span> lub własna domena</td><td>Firmowe PKI / Local CA (GPO/MDM)</td><td class="ok">1 rekord wildcard A w DNS</td></tr>
              <tr><td><strong>Zajęty port 443 na serwerze</strong></td><td>Dowolny + <span class="mono">INGRESS_HTTPS_PORT=8443</span></td><td>Let’s Encrypt lub Local CA</td><td class="ok">Brak (pełna propagacja portu w OIDC)</td></tr>
              <tr><td><strong>Sieć w 100% offline (Air-Gapped)</strong></td><td><span class="mono">*.onitok.internal</span> + wbudowany CoreDNS</td><td>Wbudowane lokalne CA (dual-stack <span class="mono">AAAA NOERROR</span>)</td><td class="ok">Brak dostępu do internetu</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </section>
HTML;
    }

    private static function renderContact(array $sec, string $contactEmail): string
    {
        $hPl = self::h((string)$sec['heading_pl']);
        $hEn = self::h((string)$sec['heading_en']);
        $sPl = self::h((string)$sec['sub_pl']);
        $sEn = self::h((string)$sec['sub_en']);
        $safeEmail = self::h($contactEmail);
        return <<<HTML
    <section id="kontakt">
      <div class="wrap">
        <div class="cta-panel">
          <h2 data-lang="pl">{$hPl}</h2>
          <h2 data-lang="en">{$hEn}</h2>
          <p data-lang="pl">{$sPl}</p>
          <p data-lang="en">{$sEn}</p>
          <div class="hero-cta" style="margin-bottom:0;">
            <a class="btn btn-primary" href="mailto:{$safeEmail}?subject=Onitok%20Local%20Box%20-%20demo%20i%20wycena">{$safeEmail}</a>
            <a class="btn btn-ghost" href="https://subactor.com" target="_blank" rel="noopener">Platforma botów: subactor.com &rarr;</a>
          </div>
        </div>
      </div>
    </section>
HTML;
    }
}
