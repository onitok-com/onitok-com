<?php
// SPDX-License-Identifier: Apache-2.0
declare(strict_types=1);

$libDir = getenv('ONITOK_LIB_DIR') ?: (is_dir(dirname(__DIR__) . '/onitok-dsl-app/lib')
    ? dirname(__DIR__) . '/onitok-dsl-app/lib'
    : dirname(__DIR__) . '/lib');

require_once $libDir . '/OnitokAuth.php';

use Onitok\Dsl\OnitokAuth;

header_remove('X-Powered-By');
header('Strict-Transport-Security: max-age=31536000');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
header('Cache-Control: no-store');
$cspNonce = base64_encode(random_bytes(16));
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-{$cspNonce}' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; font-src 'self' data:; connect-src 'self' https://onitok.com https://personauth.com; frame-src 'self' https://onitok.com; frame-ancestors 'none'; base-uri 'self'");

$actor = OnitokAuth::actor();
$csrf = OnitokAuth::csrfToken();
$email = $actor !== null ? htmlspecialchars((string)$actor['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : '';
?>
<!doctype html>
<html lang="pl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Onitok Admin Studio — NL &rarr; DSL</title>
  <style>
    :root { --bg:#0b1020; --card:#121932; --border:#25335c; --text:#eef2ff; --muted:#9aa7c7; --accent:#38bdf8; --ok:#34d399; --err:#f87171; }
    * { box-sizing:border-box; margin:0; padding:0; }
    body { font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif; background:var(--bg); color:var(--text); min-height:100vh; }
    header { display:flex; align-items:center; justify-content:space-between; padding:12px 20px; background:var(--card); border-bottom:1px solid var(--border); gap:12px; flex-wrap:wrap; }
    .brand { font-weight:800; font-size:1.05rem; display:flex; align-items:center; gap:10px; }
    .dot { width:10px; height:10px; border-radius:50%; background:linear-gradient(135deg,var(--accent),var(--ok)); }
    .pill { background:#172142; border:1px solid var(--border); padding:4px 10px; border-radius:999px; font-size:0.8rem; color:var(--accent); }
    .btn { padding:8px 14px; border-radius:8px; border:1px solid var(--border); background:#172142; color:var(--text); font-weight:600; cursor:pointer; text-decoration:none; font-size:0.85rem; display:inline-flex; align-items:center; gap:6px; }
    .btn-primary { background:linear-gradient(135deg,var(--accent),#2563eb); border-color:transparent; color:#fff; }
    .btn-ok { background:#059669; border-color:transparent; color:#fff; }
    .btn:disabled { opacity:0.5; cursor:not-allowed; }
    .login-box { max-width:520px; margin:80px auto; background:var(--card); border:1px solid var(--border); border-radius:16px; padding:34px; text-align:center; }
    .login-box h1 { font-size:1.5rem; margin-bottom:12px; }
    .login-box p { color:var(--muted); margin-bottom:24px; line-height:1.6; }
    .studio { display:grid; grid-template-columns:var(--left-w, minmax(360px, 30%)) 1fr; height:calc(100vh - 57px); }
    .left { padding:14px 16px; overflow-y:auto; border-right:1px solid var(--border); display:flex; flex-direction:column; gap:11px; }
    .right { display:flex; flex-direction:column; background:#050814; }
    .preview-bar { padding:8px 14px; background:#0f162d; border-bottom:1px solid var(--border); display:flex; justify-content:space-between; align-items:center; font-size:0.82rem; color:var(--muted); gap:10px; flex-wrap:wrap; }
    iframe { width:100%; height:100%; border:none; background:#0b1020; }
    label { font-size:0.76rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:var(--accent); display:block; margin-bottom:5px; }
    textarea, input, select { width:100%; background:#0b1020; color:var(--text); border:1px solid var(--border); border-radius:8px; padding:8px 10px; font-family:inherit; font-size:0.88rem; }
    textarea.mono-ed { font-family:ui-monospace,Menlo,Consolas,monospace; font-size:0.78rem; min-height:280px; resize:vertical; white-space:pre; overflow-x:auto; }
    .chips { display:flex; flex-wrap:wrap; gap:6px; }
    .chip { background:#172142; border:1px solid var(--border); color:#cbd5e1; border-radius:999px; padding:4px 9px; font-size:0.75rem; cursor:pointer; }
    .chip:hover { border-color:var(--accent); color:#fff; }
    .row { display:flex; gap:8px; flex-wrap:wrap; }
    .actions-grid { display:grid; grid-template-columns:1fr 1fr; gap:8px; }
    .actions-grid .btn { width:100%; justify-content:center; padding:9px 10px; font-size:0.84rem; }
    .width-btn { padding:4px 9px; font-size:0.76rem; }
    .width-btn.active { border-color:var(--accent); color:var(--accent); }
    .status { font-size:0.83rem; padding:8px 10px; border-radius:8px; border:1px solid var(--border); background:#0b1020; }
    .status.ok { border-color:var(--ok); color:var(--ok); }
    .status.err { border-color:var(--err); color:var(--err); }
    .hist-item { display:flex; justify-content:space-between; align-items:center; padding:8px 10px; border:1px solid var(--border); border-radius:8px; margin-bottom:6px; font-size:0.79rem; gap:8px; }
    details.panel { border:1px solid var(--border); border-radius:8px; padding:9px 11px; background:#0f162d; }
    details.panel summary { cursor:pointer; font-size:0.8rem; font-weight:700; color:var(--accent); }
    .oq-grid { display:grid; gap:8px; margin-top:10px; }
    @media (max-width: 980px) { .studio { grid-template-columns:1fr; height:auto; } iframe { height:70vh; } }
    footer.onitok-portal-footer { border-top:1px solid var(--border); padding:24px 20px 36px; color:var(--muted); font-size:0.84rem; background:var(--card); }
    .onitok-foot-inner { max-width:1180px; margin:0 auto; }
    .onitok-foot-head { display:flex; flex-wrap:wrap; justify-content:space-between; gap:10px 16px; padding-bottom:12px; border-bottom:1px solid var(--border); margin-bottom:14px; }
    .onitok-foot-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(190px, 1fr)); gap:14px 22px; }
    .onitok-foot-group { display:flex; flex-direction:column; gap:5px; }
    .onitok-foot-group strong { color:var(--text); font-size:0.78rem; text-transform:uppercase; letter-spacing:0.05em; margin-bottom:2px; }
    .onitok-foot-group a, .onitok-foot-head a { color:var(--muted); text-decoration:none; }
    .onitok-foot-group a:hover, .onitok-foot-head a:hover { color:var(--accent); text-decoration:underline; }
  </style>
</head>
<body>
  <header>
    <div class="brand">
      <span class="dot"></span>
      <span>Onitok Admin Studio (NL &rarr; DSL)</span>
      <?php if ($actor !== null): ?>
        <span id="revBadge" class="pill">rev #...</span>
      <?php endif; ?>
    </div>
    <div class="row">
      <a class="btn" href="https://onitok.com/" target="_blank" rel="noopener">Otwórz onitok.com &nearr;</a>
      <?php if ($actor !== null): ?>
        <span class="pill"><?= $email ?></span>
        <button id="logoutBtn" class="btn" type="button">Wyloguj</button>
      <?php endif; ?>
    </div>
  </header>

<?php if ($actor === null): ?>
  <main class="login-box">
    <h1>Dynamiczna edycja układu <code>onitok.com</code></h1>
    <p>Zaloguj się przez <strong>PersonAuth</strong> (OIDC + PKCE S256), aby zmieniać układ, menu i ofertę w języku naturalnym oraz publikować wersje z audytem SHA-256.</p>
    <a class="btn btn-primary" href="/api.php?op=auth/login">Zaloguj przez PersonAuth</a>
  </main>
<?php else: ?>
  <main class="studio">
    <section class="left">
      <div class="actions-grid">
        <div>
          <label for="engineSelect">Silnik NL &rarr; DSL</label>
          <select id="engineSelect">
            <option value="rules">Reguły lokalne (0 ms)</option>
            <option value="oqllm">OQLLM (api.oqllm.com + TellMesh)</option>
          </select>
        </div>
        <div>
          <label for="modelInput">Model OQLLM</label>
          <input id="modelInput" list="oqllmModels" value="oqlos/system-one-router">
          <datalist id="oqllmModels"></datalist>
        </div>
      </div>

      <div>
        <label for="nlInput">Polecenie NL &rarr; DSL (układ, menu, oferta)</label>
        <textarea id="nlInput" rows="3" placeholder="Np. przenieś pakiety na początek; zmień menu pakiety na Cennik; zmień cenę local-box na 9 900 PLN"></textarea>
      </div>

      <div class="chips">
        <button class="chip" type="button" data-nl="przenieś pakiety na początek; zmień menu pakiety na Cennik">Pakiety na początek + Cennik</button>
        <button class="chip" type="button" data-nl="dodaj do menu Blog https://blog.onitok.com; ukryj kompatybilność">Dodaj Blog do menu</button>
        <button class="chip" type="button" data-nl="zmień cenę local-box na 9 900 PLN; wyróżnij autonomous-pro; dodaj punkt do pakietu start: Wsparcie 24/7">Zmiana ceny i funkcji</button>
        <button class="chip" type="button" data-nl="motyw jasny; zmień kolor na #2563EB; zmień nagłówek pakiety na Przejrzysty cennik B2B">Motyw jasny + nagłówek</button>
        <button class="chip" type="button" data-nl="układ klasyczny; pokaż kompatybilność; zmień kolor na #38BDF8; wyróżnij local-box">Reset klasyczny</button>
      </div>

      <div class="actions-grid">
        <button id="proposeBtn" class="btn btn-primary" type="button">1. Proponuj (Podgląd)</button>
        <button id="applyBtn" class="btn btn-ok" type="button" disabled>2. Opublikuj</button>
      </div>

      <div id="statusBox" class="status">Gotowy. Wpisz polecenie po polsku lub wybierz szablon powyżej.</div>

      <details class="panel">
        <summary id="oqllmSummary">Silnik api.oqllm.com + TellMesh (status: sprawdzanie...)</summary>
        <div class="oq-grid">
          <div class="row">
            <a id="tmPermLink" class="btn" href="#" target="_blank" rel="noopener">Uprawnienia TellMesh &nearr;</a>
            <a id="tmConnLink" class="btn" href="#" target="_blank" rel="noopener">Połącz TellMesh &nearr;</a>
          </div>
          <div>
            <label for="oqBaseInput">Adres OQLLM API</label>
            <input id="oqBaseInput" type="url" value="https://api.oqllm.com">
          </div>
          <div>
            <label for="oqGrantInput">TellMesh Grant (X-TellMesh-Grant: tmrcpt1...)</label>
            <input id="oqGrantInput" type="password" placeholder="wklej nowy grant lub zostaw puste aby zachować obecny">
          </div>
          <div>
            <label for="oqBearerInput">Opcjonalny token Bearer OQLLM</label>
            <input id="oqBearerInput" type="password" placeholder="opcjonalny klucz API Bearer">
          </div>
          <div class="actions-grid">
            <button id="saveOqBtn" class="btn btn-primary" type="button">Zapisz połączenie OQLLM</button>
            <button id="clearOqBtn" class="btn" type="button">Wyczyść sekrety</button>
          </div>
        </div>
      </details>

      <div>
        <label for="noteInput">Notatka wersji (audyt)</label>
        <input id="noteInput" type="text" value="Aktualizacja układu z NL Studio">
      </div>

      <div>
        <label for="dslJson">Aktywny / Proponowany DSL JSON (<code>dsllm.onitok-page/2</code>)</label>
        <textarea id="dslJson" class="mono-ed" spellcheck="false"></textarea>
      </div>

      <div>
        <label>Historia wersji (SHA-256 + Rollback)</label>
        <div id="historyList"></div>
      </div>
    </section>

    <section class="right">
      <div class="preview-bar">
        <span id="previewLabel">Podgląd na żywo: aktualna opublikowana wersja</span>
        <div class="row" style="align-items:center;">
          <button class="btn width-btn active" type="button" data-left="minmax(360px, 30%)">30%</button>
          <button class="btn width-btn" type="button" data-left="45%">45%</button>
          <button class="btn width-btn" type="button" data-left="60%">60%</button>
          <button id="previewJsonBtn" class="btn" type="button" style="padding:4px 10px;font-size:0.78rem;">Odśwież podgląd z JSON</button>
        </div>
      </div>
      <iframe id="previewFrame" title="Podgląd onitok.com"></iframe>
    </section>
  </main>

  <script nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    (function () {
      const CSRF = <?= json_encode($csrf) ?>;
      let activeCfg = null;
      let draftCfg = null;

      const engineSelect = document.getElementById('engineSelect');
      const modelInput = document.getElementById('modelInput');
      const nlInput = document.getElementById('nlInput');
      const dslJson = document.getElementById('dslJson');
      const statusBox = document.getElementById('statusBox');
      const revBadge = document.getElementById('revBadge');
      const applyBtn = document.getElementById('applyBtn');
      const previewFrame = document.getElementById('previewFrame');
      const previewLabel = document.getElementById('previewLabel');
      const historyList = document.getElementById('historyList');
      const noteInput = document.getElementById('noteInput');
      const oqllmSummary = document.getElementById('oqllmSummary');

      function setStatus(msg, cls) {
        statusBox.textContent = msg;
        statusBox.className = 'status' + (cls ? ' ' + cls : '');
      }

      async function api(op, body) {
        const opts = body === undefined
          ? { method: 'GET' }
          : {
              method: 'POST',
              headers: { 'content-type': 'application/json', 'X-DSLLM': '1', 'X-CSRF': CSRF },
              body: JSON.stringify(body),
            };
        const res = await fetch('/api.php?op=' + encodeURIComponent(op), opts);
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || ('HTTP ' + res.status));
        return data;
      }

      async function renderPreview(cfg, label) {
        const p = await api('preview', { draft: cfg });
        previewFrame.srcdoc = p.html;
        previewLabel.textContent = label;
      }

      async function loadOqllmStatus() {
        try {
          const st = await api('oqllm/status');
          document.getElementById('oqBaseInput').value = st.oqllm_base;
          if (st.model) modelInput.value = st.model;
          document.getElementById('tmPermLink').href = st.permissions_pregrant_url;
          document.getElementById('tmConnLink').href = st.connect_url;
          const dl = document.getElementById('oqllmModels');
          dl.innerHTML = '';
          for (const m of (st.available_models || [])) {
            const opt = document.createElement('option');
            opt.value = m;
            dl.appendChild(opt);
          }
          const badge = st.configured ? 'skonfigurowany' : 'brak grantu/tokenu';
          oqllmSummary.textContent = 'Silnik api.oqllm.com + TellMesh (' + badge + ')';
        } catch (e) {
          oqllmSummary.textContent = 'Silnik api.oqllm.com + TellMesh (błąd odczytu)';
        }
      }

      async function loadAll() {
        activeCfg = await api('config');
        draftCfg = null;
        applyBtn.disabled = true;
        revBadge.textContent = 'rev #' + activeCfg.revision;
        dslJson.value = JSON.stringify(activeCfg, null, 2);
        await renderPreview(activeCfg, 'Podgląd na żywo: opublikowana wersja #' + activeCfg.revision);

        const hist = await api('history');
        historyList.innerHTML = '';
        for (const item of hist.items) {
          const div = document.createElement('div');
          div.className = 'hist-item';
          const shortSha = (item.sha || '').slice(0, 10);
          const info = document.createElement('div');
          const strong = document.createElement('strong');
          strong.textContent = 'rev #' + item.revision;
          const meta = document.createElement('span');
          meta.style.color = '#9aa7c7';
          meta.textContent = shortSha + ' • ' + item.at;
          info.appendChild(strong);
          info.appendChild(document.createTextNode(' • ' + item.note));
          info.appendChild(document.createElement('br'));
          info.appendChild(meta);
          div.appendChild(info);
          if (item.revision < activeCfg.revision) {
            const btn = document.createElement('button');
            btn.className = 'btn';
            btn.style.padding = '4px 9px';
            btn.style.fontSize = '0.76rem';
            btn.textContent = 'Przywróć';
            btn.onclick = async () => {
              try {
                const res = await api('rollback', { revision: activeCfg.revision, target: item.revision });
                setStatus('Przywrócono wersję #' + item.revision + ' jako rev #' + res.profile.revision, 'ok');
                await loadAll();
              } catch (e) { setStatus(e.message, 'err'); }
            };
            div.appendChild(btn);
          }
          historyList.appendChild(div);
        }
      }

      document.querySelectorAll('.width-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
          document.querySelectorAll('.width-btn').forEach((b) => b.classList.remove('active'));
          btn.classList.add('active');
          document.querySelector('.studio').style.setProperty('--left-w', btn.getAttribute('data-left'));
        });
      });

      document.querySelectorAll('.chip').forEach((btn) => {
        btn.addEventListener('click', () => {
          nlInput.value = btn.getAttribute('data-nl') || '';
        });
      });

      document.getElementById('proposeBtn').addEventListener('click', async () => {
        try {
          const res = await api('propose', {
            text: nlInput.value,
            engine: engineSelect.value,
            model: modelInput.value,
          });
          draftCfg = res.draft;
          dslJson.value = JSON.stringify(draftCfg, null, 2);
          applyBtn.disabled = false;
          const summary = res.changes.length ? res.changes.join(' | ') : 'Brak zmian względem obecnej wersji.';
          const warn = (res.unmatched && res.unmatched.length) ? ' (nierozpoznano: ' + res.unmatched.join('; ') + ')' : '';
          const receipt = res.grant_receipt ? ' [TellMesh receipt: ' + res.grant_receipt + ']' : '';
          setStatus('[' + res.source + '] ' + summary + warn + receipt, res.changes.length ? 'ok' : '');
          await renderPreview(draftCfg, 'PODGLĄD SZKICU (jeszcze nieopublikowany)');
        } catch (e) { setStatus(e.message, 'err'); }
      });

      document.getElementById('saveOqBtn').addEventListener('click', async () => {
        try {
          await api('oqllm/config', {
            oqllm_base: document.getElementById('oqBaseInput').value,
            model: modelInput.value,
            tellmesh_grant: document.getElementById('oqGrantInput').value,
            bearer_token: document.getElementById('oqBearerInput').value,
          });
          document.getElementById('oqGrantInput').value = '';
          document.getElementById('oqBearerInput').value = '';
          await loadOqllmStatus();
          setStatus('Zapisano konfigurację silnika api.oqllm.com + TellMesh.', 'ok');
        } catch (e) { setStatus(e.message, 'err'); }
      });

      document.getElementById('clearOqBtn').addEventListener('click', async () => {
        try {
          await api('oqllm/config', { clear_secrets: true });
          await loadOqllmStatus();
          setStatus('Wyczyszczono zapisane sekrety OQLLM / TellMesh.', 'ok');
        } catch (e) { setStatus(e.message, 'err'); }
      });

      document.getElementById('previewJsonBtn').addEventListener('click', async () => {
        try {
          draftCfg = JSON.parse(dslJson.value);
          applyBtn.disabled = false;
          await renderPreview(draftCfg, 'PODGLĄD Z RĘCZNEGO JSON (jeszcze nieopublikowany)');
          setStatus('JSON zwalidowany poprawnie.', 'ok');
        } catch (e) { setStatus(e.message, 'err'); }
      });

      applyBtn.addEventListener('click', async () => {
        try {
          const toSave = JSON.parse(dslJson.value);
          const res = await api('apply', { revision: activeCfg.revision, draft: toSave, note: noteInput.value });
          setStatus('Opublikowano rev #' + res.profile.revision + ' na onitok.com!', 'ok');
          await loadAll();
        } catch (e) { setStatus(e.message, 'err'); }
      });

      document.getElementById('logoutBtn').addEventListener('click', async () => {
        await api('auth/logout', {});
        location.reload();
      });

      loadAll().then(loadOqllmStatus).catch((e) => setStatus(e.message, 'err'));
    })();
  </script>
<?php endif; ?>
  <footer class="onitok-portal-footer">
    <div class="onitok-foot-inner">
      <div class="onitok-foot-head">
        <div><strong>admin.onitok.com</strong> &bull; Studio NL &rarr; DSL (<code>dsllm.onitok-page/2</code>)</div>
        <div><a href="https://personauth.com/" target="_blank" rel="noopener">PersonAuth SSO</a> &bull; <a href="mailto:info@prototypowanie.pl">info@prototypowanie.pl</a></div>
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
        </div>
        <div class="onitok-foot-group">
          <strong>Infrastruktura i tożsamość</strong>
          <a href="https://personauth.com/" target="_blank" rel="noopener">PersonAuth SSO</a>
          <a href="https://personauth.com/api/v1/portal/menu" target="_blank" rel="noopener">Katalog portali PersonAuth</a>
          <a href="https://github.com/semcod/portalhub" target="_blank" rel="noopener">PortalHub</a>
          <a href="https://github.com/semcod/portalmenu" target="_blank" rel="noopener">PortalMenu</a>
        </div>
        <div class="onitok-foot-group">
          <strong>Prawne i kontakt</strong>
          <a href="https://onitok.com/legal/terms.html">Regulamin</a>
          <a href="https://onitok.com/legal/privacy.html">RODO</a>
          <a href="https://onitok.com/legal/dpa.html">DPA</a>
          <a href="https://onitok.com/legal/sla.html">SLA</a>
          <a href="mailto:info@prototypowanie.pl">info@prototypowanie.pl</a>
        </div>
      </div>
    </div>
  </footer>
  <script src="https://cdn.jsdelivr.net/gh/semcod/portalmenu@9edbccfa3a311e5256540c6ff184ab5e3ac38edd/portalmenu.js" data-portalmenu data-title="PortalHub • PersonAuth" defer></script>
</body>
</html>
