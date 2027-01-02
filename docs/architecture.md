# Architektura i zależności `onitok-com/onitok-com`

Dokument opisuje strukturę aplikacji `onitok.com` i `admin.onitok.com`, integracje zewnętrzne oraz powiązania z całym ekosystemem **@onitok-com**. Pełna dokumentacja przekrojowa publikowana jest pod [https://docs.onitok.com/](https://docs.onitok.com/).

## Struktura kodu i artefaktów

- `app/lib/OnitokPageDsl.php` — schemat **`dsllm.onitok-page/2`** (kompatybilny wstecz z `v1`), parser NL → DSL (PL), walidacja fail-closed (blokada ukrycia `hero`, blokada schematów `javascript:`), atomowy zapis rewizji z SHA-256 i optymistyczną blokadą (`HTTP 409`), rollback, generacja OpenAPI 3.1.0 oraz `overlayLiveOffers()`.
- `app/lib/OnitokRenderer.php` — deterministyczny renderer HTML (`htmlspecialchars`), dynamiczne menu, 6 sekcji (`hero`, `bezpieczenstwo`, `architektura`, `pakiety`, `kompatybilnosc`, `kontakt`), 5 układów (`classic`, `compact`, `pricing-first`, `light`, `split-hero`), integracja `live-prices.js` i linki CTA do `user.onitok.com`, `pay.onitok.com` oraz `nano`/`pi`/`orin.onitok.net`.
- `app/lib/OnitokAuth.php` — klient OIDC + PKCE S256 dla `admin.onitok.com` (`https://personauth.com`, `client_id`: `admin-onitok-com`, `allowed_emails`: domyślnie `info@prototypowanie.pl`), sesja `onitok_admin_sid` (`HttpOnly`, `SameSite=Lax`, `Secure` pod HTTPS) i ochrona CSRF (`X-DSLLM: 1` + `X-CSRF`).
- `app/lib/OnitokOqllm.php` — opcjonalny adapter NL → DSL przez **`https://api.oqllm.com`** (domyślny model `oqlos/system-one-router`, sonda `/v1/models/`) z obsługą grantów **`tellmesh.com`** (`tellmesh.grant-receipt/v1`, nagłówek `X-TellMesh-Grant`). Wynik zawsze przechodzi przez `OnitokPageDsl::validate()`; brak konfiguracji kończy się `HTTP 503`.
- `app/public/index.php` — kontroler publiczny `onitok.com`:
  - `GET /` — HTML z aktywnej rewizji DSL + `overlayLiveOffers()`,
  - `GET /?op=config[&revision=N]` — aktywny lub historyczny JSON DSL,
  - `GET /?op=openapi` — opis OpenAPI 3.1.0.
- `app/admin/{index.php,api.php,auth-callback.php}` — panel Studio NL → DSL na `admin.onitok.com`.
- `site/legal/{terms,privacy,dpa,sla}.html` — statyczne dokumenty prawne PL/UE/RODO (`wellmanifest/legal-lifecycle`).
- `pay-onitok-com/channel.json` — deklaracja kanału płatności (`prototypowanie.pay-channels/v1`) dla routera `https://api.prototypowanie.pl`.
- `ssot/{project.ssot,legal-policy,product-catalog,saas-offer}.json` — kanoniczne źródło prawdy (SSOT).

## Synchronizacja cen na żywo (`api.prototypowanie.pl`)

1. **Po stronie serwera (PHP):** `OnitokPageDsl::overlayLiveOffers()` pobiera `https://api.prototypowanie.pl/api.php?op=offers/channel&channel=pay-onitok-com` (limit połączenia 1 s / całkowity 2 s, tylko HTTPS poza loopback) i nadpisuje ceny aktywnych pakietów; przy błędzie sieci następuje cichy fallback do zapisanej rewizji DSL.
2. **Po stronie przeglądarki:** wyrenderowany HTML ładuje `https://api.prototypowanie.pl/client/live-prices.js` z atrybutami `data-channel="pay-onitok-com"` i `data-offer-price="<id>"`.

## Układ katalogów na produkcji Plesk (`/var/www/vhosts/onitok.com/`)

- `httpdocs/` — `app/public/index.php` oraz `site/legal/` (`https://onitok.com/`)
- `admin.onitok.com/` — `app/admin/*.php` (`https://admin.onitok.com/`)
- `onitok-dsl-app/lib/` — `app/lib/*.php` (poza webrootem)
- `onitok-dsl-private/` (`chmod 700`) — prywatny stan produkcyjny (`versions.json`, `auth.config.php`, `oqllm.config.php`), nienadpisywany przez `deploy/publish-plesk.sh`

Skrypt `deploy/publish-plesk.sh` używa `rsync -rlvz --no-owner --no-group --omit-dir-times --delete`, ustawia właścicieli `onitok.com_iph20yrpw5o:psaserv` (`chmod 750` na katalogach vhostów) oraz `:psacln` (`644` na plikach), uruchamia `/opt/plesk/php/8.3/bin/php -l` na wszystkich plikach PHP i wykonuje weryfikację HTTPS.

## Powiązania z ekosystemem `@onitok-com`

| Warstwa | Repo / Moduły | Rola względem `onitok-com` |
| --- | --- | --- |
| Portale SaaS (`*.onitok.com`) | `user`, `pay`, `get`, `docs`, `.github` | `user` synchronizuje katalog z `onitok.com` i finalizuje zamówienia; `pay` realizuje płatności kanału `pay-onitok-com`; `get` serwuje `.deb` po zalogowaniu; `docs` publikuje dokumentację na [docs.onitok.com](https://docs.onitok.com/) |
| Rdzeń On-Premise | `local-box`, `cli`, `net-twin`, `profile-bridge` | Produkt oferowany w pakietach `one` i `multi` (`onitok-infra_0.2.1_all.deb`, CLI `onitok`, testy E2E 443/8443 w `net-twin`) |
| Węzły sprzętowe (`onitok.net`) | `nano-onitok-net`, `pi-onitok-net`, `orin-onitok-net` | Linkowane bezpośrednio z pakietu `hardware-only` (300 / 900 / 2 900 PLN netto) |
| Workspace `onitok.net` (0.6.0/0.6.1) | `onitok-net`, `web-mesh`, `get-onitok-net`, `docs-onitok-net`, `nas-onitok-net`, `digitname-import`, `esp32-p4`, `esphome`, `pi`, `host`, `android`, `ios`, `oqllm-edge`, `tellmesh-bridge`, `build`, `release` | Warstwa urządzeń, firmware, aplikacji klienckich i pipeline'u wydań obsługiwana przez ofertę Onitok |
| Komponenty zewnętrzne (ADOPT) | `PersonAuth`, `Lockerless`, `SubAuth`, `oqlos/dsllm`, `oqlos/oqllm`, `TellMesh`, `api.prototypowanie.pl`, `subactor.com`, `wellmanifest/*` | Tożsamość, sejf sekretów, brama MCP, silnik DSL, routing LLM/grantów, centralne ceny/PSP oraz governance i niezależna walidacja PR |
