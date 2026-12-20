<?php
// SPDX-License-Identifier: Apache-2.0
declare(strict_types=1);

$libDir = getenv('ONITOK_LIB_DIR') ?: (is_dir(dirname(__DIR__) . '/onitok-dsl-app/lib')
    ? dirname(__DIR__) . '/onitok-dsl-app/lib'
    : dirname(__DIR__) . '/lib');

require_once $libDir . '/OnitokAuth.php';

use Onitok\Dsl\OnitokAuth;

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
    header { display:flex; align-items:center; justify-content:space-between; padding:14px 24px; background:var(--card); border-bottom:1px solid var(--border); gap:12px; flex-wrap:wrap; }
    .brand { font-weight:800; font-size:1.1rem; display:flex; align-items:center; gap:10px; }
    .dot { width:10px; height:10px; border-radius:50%; background:linear-gradient(135deg,var(--accent),var(--ok)); }
    .pill { background:#172142; border:1px solid var(--border); padding:4px 10px; border-radius:999px; font-size:0.82rem; color:var(--accent); }
    .btn { padding:9px 16px; border-radius:8px; border:1px solid var(--border); background:#172142; color:var(--text); font-weight:600; cursor:pointer; text-decoration:none; font-size:0.88rem; display:inline-flex; align-items:center; gap:6px; }
    .btn-primary { background:linear-gradient(135deg,var(--accent),#2563eb); border-color:transparent; color:#fff; }
    .btn-ok { background:#059669; border-color:transparent; color:#fff; }
    .btn:disabled { opacity:0.5; cursor:not-allowed; }
    .login-box { max-width:520px; margin:80px auto; background:var(--card); border:1px solid var(--border); border-radius:16px; padding:34px; text-align:center; }
    .login-box h1 { font-size:1.5rem; margin-bottom:12px; }
    .login-box p { color:var(--muted); margin-bottom:24px; line-height:1.6; }
    .studio { display:grid; grid-template-columns:var(--left-w, minmax(360px, 30%)) 1fr; height:calc(100vh - 61px); }
    .left { padding:14px 16px; overflow-y:auto; border-right:1px solid var(--border); display:flex; flex-direction:column; gap:11px; }
    .right { display:flex; flex-direction:column; background:#050814; }
    .preview-bar { padding:8px 14px; background:#0f162d; border-bottom:1px solid var(--border); display:flex; justify-content:space-between; align-items:center; font-size:0.82rem; color:var(--muted); gap:10px; flex-wrap:wrap; }
    iframe { width:100%; height:100%; border:none; background:#0b1020; }
    label { font-size:0.78rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:var(--accent); display:block; margin-bottom:5px; }
    textarea, input { width:100%; background:#0b1020; color:var(--text); border:1px solid var(--border); border-radius:8px; padding:9px 10px; font-family:inherit; font-size:0.9rem; }
    textarea.mono-ed { font-family:ui-monospace,Menlo,Consolas,monospace; font-size:0.78rem; min-height:280px; resize:vertical; white-space:pre; overflow-x:auto; }
    .chips { display:flex; flex-wrap:wrap; gap:6px; }
    .chip { background:#172142; border:1px solid var(--border); color:#cbd5e1; border-radius:999px; padding:5px 10px; font-size:0.76rem; cursor:pointer; }
    .chip:hover { border-color:var(--accent); color:#fff; }
    .row { display:flex; gap:8px; flex-wrap:wrap; }
    .actions-grid { display:grid; grid-template-columns:1fr 1fr; gap:8px; }
    .actions-grid .btn { width:100%; justify-content:center; padding:9px 10px; font-size:0.84rem; }
    .width-btn { padding:4px 9px; font-size:0.76rem; }
    .width-btn.active { border-color:var(--accent); color:var(--accent); }
    .status { font-size:0.84rem; padding:8px 10px; border-radius:8px; border:1px solid var(--border); background:#0b1020; }
    .status.ok { border-color:var(--ok); color:var(--ok); }
    .status.err { border-color:var(--err); color:var(--err); }
    .hist-item { display:flex; justify-content:space-between; align-items:center; padding:8px 10px; border:1px solid var(--border); border-radius:8px; margin-bottom:6px; font-size:0.8rem; gap:8px; }
    @media (max-width: 980px) { .studio { grid-template-columns:1fr; height:auto; } iframe { height:70vh; } }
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
    <p>Zaloguj się przez <strong>PersonAuth</strong> (OIDC + PKCE S256), aby proponować zmiany układu w języku naturalnym, przeglądać różnice DSL, testować podgląd na żywo i publikować wersje z audytem SHA-256.</p>
    <a class="btn btn-primary" href="/api.php?op=auth/login">Zaloguj przez PersonAuth</a>
  </main>
<?php else: ?>
  <main class="studio">
    <section class="left">
      <div>
        <label for="nlInput">Polecenie NL &rarr; DSL (język naturalny)</label>
        <textarea id="nlInput" rows="3" placeholder="Np. przenieś pakiety na początek; motyw jasny; zmień kolor na #2563eb; cena local-box na 9 900 PLN"></textarea>
      </div>

      <div class="chips">
        <button class="chip" type="button" data-nl="przenieś pakiety na początek">Pakiety na początek</button>
        <button class="chip" type="button" data-nl="motyw jasny; zmień kolor na #2563EB">Motyw jasny + niebieski</button>
        <button class="chip" type="button" data-nl="układ kompaktowy; ukryj kompatybilność">Kompaktowy + ukryj tabelę</button>
        <button class="chip" type="button" data-nl="wyróżnij pakiet autonomous-pro; cena local-box na 9 900 PLN">Wyróżnij Pro + cena</button>
        <button class="chip" type="button" data-nl="układ klasyczny; pokaż kompatybilność; zmień kolor na #38BDF8; wyróżnij local-box">Reset klasyczny</button>
      </div>

      <div class="actions-grid">
        <button id="proposeBtn" class="btn btn-primary" type="button">1. Proponuj (Podgląd)</button>
        <button id="applyBtn" class="btn btn-ok" type="button" disabled>2. Opublikuj</button>
      </div>

      <div id="statusBox" class="status">Gotowy. Wpisz polecenie po polsku lub wybierz szablon powyżej.</div>

      <div>
        <label for="noteInput">Notatka wersji (audyt)</label>
        <input id="noteInput" type="text" value="Aktualizacja układu z NL Studio">
      </div>

      <div>
        <label for="dslJson">Aktywny / Proponowany DSL JSON (<code>dsllm.onitok-page/1</code>)</label>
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

  <script>
    (function () {
      const CSRF = <?= json_encode($csrf) ?>;
      let activeCfg = null;
      let draftCfg = null;

      const nlInput = document.getElementById('nlInput');
      const dslJson = document.getElementById('dslJson');
      const statusBox = document.getElementById('statusBox');
      const revBadge = document.getElementById('revBadge');
      const applyBtn = document.getElementById('applyBtn');
      const previewFrame = document.getElementById('previewFrame');
      const previewLabel = document.getElementById('previewLabel');
      const historyList = document.getElementById('historyList');
      const noteInput = document.getElementById('noteInput');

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
          const res = await api('propose', { text: nlInput.value });
          draftCfg = res.draft;
          dslJson.value = JSON.stringify(draftCfg, null, 2);
          applyBtn.disabled = false;
          const summary = res.changes.length ? res.changes.join(' | ') : 'Brak zmian względem obecnej wersji.';
          const warn = res.unmatched.length ? ' (nierozpoznano: ' + res.unmatched.join('; ') + ')' : '';
          setStatus('Propozycja gotowa: ' + summary + warn, res.changes.length ? 'ok' : '');
          await renderPreview(draftCfg, 'PODGLĄD SZKICU (jeszcze nieopublikowany)');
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

      loadAll().catch((e) => setStatus(e.message, 'err'));
    })();
  </script>
<?php endif; ?>
</body>
</html>
