<?php
declare(strict_types=1);
header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header('X-Frame-Options: DENY');
header('X-Robots-Tag: noindex, nofollow');
header('Strict-Transport-Security: max-age=31536000');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self'; connect-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'");
header_remove('X-Powered-By');
?><!doctype html>
<html lang="pl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <title>Status usług Onitok.com — Onitok</title>
  <link rel="icon" href="/favicon.svg" type="image/svg+xml">
  <link rel="stylesheet" href="/style.css">
  <script src="/app.js" defer></script>
</head>
<body>
  <main class="shell">
    <header class="header">
      <div>
        <p class="eyebrow">ONITOK ECOSYSTEM</p>
        <h1>Status usług Onitok.com</h1>
        <p class="intro">Publiczny widok dostępności portali onitok.com. Dostępność HTTP i zgodność publikacji są raportowane oddzielnie; brak dowodu z kontraktu nie jest uznawany za poprawne wdrożenie.</p>
      </div>
      <div class="actions">
        <button id="copy-json" type="button" disabled>Kopiuj JSON</button>
        <button id="refresh" type="button">Odśwież</button>
      </div>
    </header>

    <section class="summary" aria-live="polite">
      <div class="state"><span id="dot" class="dot pending"></span><strong id="state">Sprawdzanie…</strong></div>
      <div class="metrics">
        <span><b id="healthy">—</b> osiągalnych</span>
        <span><b id="failed">—</b> nieosiągalnych</span>
        <span><b id="percentage">—</b> dostępności</span>
        <span><b id="verified">—</b> publikacji potwierdzonych</span>
      </div>
    </section>

    <section aria-labelledby="projects-heading">
      <div class="section-heading">
        <h2 id="projects-heading">Monitorowane usługi</h2>
        <p id="copy-status" class="copy-status" role="status" aria-live="polite"></p>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th scope="col">Usługa</th>
              <th scope="col">Domena</th>
              <th scope="col">Dostępność</th>
              <th scope="col">Publikacja</th>
              <th scope="col">HTTP</th>
              <th scope="col">Czas</th>
              <th scope="col">Szczegóły</th>
            </tr>
          </thead>
          <tbody id="projects">
            <tr><td colspan="7" class="empty">Pobieranie stanu…</td></tr>
          </tbody>
        </table>
      </div>
      <p id="updated" class="updated">Pobieranie stanu…</p>
    </section>
    <footer class="footer">
      <nav aria-label="Powiązane portale"><a href="https://onitok.com/" rel="noopener noreferrer">onitok.com</a> <a href="https://status.onitok.net/" rel="noopener noreferrer">onitok.net Status</a> <a href="https://status.personauth.com/" rel="noopener noreferrer">PersonAuth Status</a> <a href="https://personauth.com/" rel="noopener noreferrer">PersonAuth</a> <a href="https://status.subactor.com/" rel="noopener noreferrer">Subactor Status</a></nav>
    </footer>
  </main>
</body>
</html>
