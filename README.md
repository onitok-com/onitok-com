# onitok-com/onitok-com

Publiczna strona WWW (**[onitok.com](https://onitok.com)**), dynamiczny generator stron oparty o **DSLLM** (`oqlos/dsllm`, schemat **`dsllm.onitok-page/2`**), panel administratora **NL &rarr; DSL** (**[admin.onitok.com](https://admin.onitok.com)** logowany przez **PersonAuth**) oraz warstwa dokumentów prawnych i produktowych.

## Architektura dynamicznej strony (`NL -> DSL -> HTML`)

- [app/lib/OnitokPageDsl.php](app/lib/OnitokPageDsl.php) — deterministyczny parser poleceń NL (PL) -> walidowany profil **`dsllm.onitok-page/2`** (z automatyczną migracją starszych profili `dsllm.onitok-page/1`), atomowy zapis wersji z sumami SHA-256, optymistycznym blokowaniem (`409`), rollbackiem oraz nakładką cen na żywo (`OnitokPageDsl::overlayLiveOffers()`).
- [app/lib/OnitokRenderer.php](app/lib/OnitokRenderer.php) — generator HTML z pełnym escapowaniem (`htmlspecialchars`), dynamicznym menu, kolejnością/widocznością sekcji, motywami (`classic`, `compact`, `pricing-first`, `light`, `split-hero`), aktualnym cennikiem pakietów oraz widgetem cen na żywo `https://api.prototypowanie.pl/client/live-prices.js` (kanał [pay-onitok-com/channel.json](pay-onitok-com/channel.json)).
- [app/lib/OnitokAuth.php](app/lib/OnitokAuth.php) — logowanie administratora do `admin.onitok.com` przez `personauth.com` (OIDC + PKCE S256, `admin-onitok-com`, `info@prototypowanie.pl`) oraz ochrona CSRF (`X-DSLLM: 1`, `X-CSRF`).
- [app/lib/OnitokOqllm.php](app/lib/OnitokOqllm.php) — przełączalny adapter propozycji NL &rarr; DSL przez **`https://api.oqllm.com`** (domyślny model `oqlos/system-one-router`) i granty **`tellmesh.com`** (`tellmesh.grant-receipt/v1`, nagłówek `X-TellMesh-Grant`); brak poświadczeń kończy się fail-closed (`HTTP 503`).
- [app/public/index.php](app/public/index.php) — publiczny kontroler `onitok.com` (`/` renderuje HTML z cenami na żywo, `/?op=config` zwraca aktywny JSON DSL, `/?op=openapi` zwraca OpenAPI 3.1.0).
- [app/admin/](app/admin/) — panel Studio NL &rarr; DSL na `admin.onitok.com` z podglądem na żywo w `<iframe>`, konfiguracją OQLLM/TellMesh i historią wersji.

## Aktualna oferta (`ssot/product-catalog.json` v2.0.0)

- **Onitok One (`one`)** — **199 PLN / mies. netto** (1 organizacja, nielimitowani użytkownicy LAN, PersonAuth + Lockerless + SubAuth + Caddy).
- **Onitok Multi Mesh (`multi`)** — **499 PLN / mies. netto** (multi-tenant `scope://`, szyfrowany mesh, flota `onitok.net`, `session://`, `grant://`, lokalny LLM, SLA MSP).
- **Sprzęt `onitok.net` (`hardware-only`)** — **od 300 PLN / szt. netto** (wysyłka PL 0 PLN / UE 49 PLN): `nano.onitok.net` (300 PLN), `pi.onitok.net` (900 PLN), `orin.onitok.net` (2 900 PLN).

## Ekosystem i zależności

Pełny opis 29 repozytoriów/modułów i wszystkich zależności znajduje się w [docs/architecture.md](docs/architecture.md) oraz w centralnej dokumentacji **[docs.onitok.com](https://docs.onitok.com/)**:

- **Portale `*.onitok.com`:** `onitok-com` ([onitok.com](https://onitok.com), [admin.onitok.com](https://admin.onitok.com)), `user` ([user.onitok.com](https://user.onitok.com)), `pay` ([pay.onitok.com](https://pay.onitok.com)), `get` ([get.onitok.com](https://get.onitok.com)), `docs` ([docs.onitok.com](https://docs.onitok.com)), `.github`.
- **Rdzeń On-Premise i narzędzia:** `local-box` (`onitok-infra_0.2.1_all.deb`), `cli` (`onitok`), `net-twin` (18/18 E2E + `test-discover`), `profile-bridge` (`0.8.0-dev`).
- **Sprzęt, firmware, aplikacje i mesh `onitok.net`:** `onitok-net`, `web-mesh`, `nano-onitok-net`, `pi-onitok-net`, `orin-onitok-net`, `get-onitok-net`, `docs-onitok-net`, `nas-onitok-net`, `digitname-import`, `esp32-p4`, `esphome`, `pi`, `host`, `android`, `ios`, `oqllm-edge`, `tellmesh-bridge`, `build`, `release`.
- **Zależności zewnętrzne (ADOPT):** `PersonAuth`, `Lockerless`, `SubAuth`, `oqlos/dsllm`, `oqlos/oqllm`, `TellMesh`, `api.prototypowanie.pl` (ceny i geo-routing PSP: Stripe / Przelewy24 / PayU / Tpay), `subactor.com`, `wellmanifest/*`.

## Granica odpowiedzialności (SSOT)

- [ssot/project.ssot.json](ssot/project.ssot.json) (`wellmanifest/project-ssot`)
- [ssot/legal-policy.json](ssot/legal-policy.json) (`wellmanifest/legal-lifecycle`)
- [ssot/product-catalog.json](ssot/product-catalog.json) (`wellmanifest/product-lifecycle`, v2.0.0)
- [ssot/saas-offer.json](ssot/saas-offer.json) (`wellmanifest/saas-lifecycle`)

## Testy i publikacja

```bash
make test       # testy jednostkowe PHP DSL v2, OQLLM/TellMesh, overlayLiveOffers, rollback i ochrona XSS
make validate   # walidacja AST project-ssot oraz katalogów JSON
make publish    # publikacja na Plesk prototypowanie.pl (onitok.com + admin.onitok.com)
```

- [Architektura i zależności (`docs/architecture.md`)](docs/architecture.md)
- [Spis dokumentacji (`docs/README.md`)](docs/README.md)
- [Katalog błędów publikacji (`errors/README.md`)](errors/README.md)
