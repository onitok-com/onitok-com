# onitok-com/onitok-com

Publiczna strona WWW (**[onitok.com](https://onitok.com)**), dynamiczny generator stron oparty o **DSLLM** (`oqlos/dsllm`), panel administratora **NL &rarr; DSL** (**[admin.onitok.com](https://admin.onitok.com)** logowany przez **PersonAuth**) oraz warstwa dokumentów prawnych i produktowych.

## Architektura dynamicznej strony (`NL -> DSL -> HTML`)

- [app/lib/OnitokPageDsl.php](app/lib/OnitokPageDsl.php) — deterministyczny parser poleceń NL (PL) -> walidowany profil `dsllm.onitok-page/1`, atomowy zapis wersji z sumami SHA-256, optymistycznym blokowaniem (`409`) i rollbackiem.
- [app/lib/OnitokRenderer.php](app/lib/OnitokRenderer.php) — generator HTML z pełnym escapowaniem (`htmlspecialchars`), dynamiczną kolejnością/widocznością sekcji, motywami (`classic`, `compact`, `pricing-first`, `light`, `split-hero`) oraz cennikiem pakietów.
- [app/lib/OnitokAuth.php](app/lib/OnitokAuth.php) — logowanie administratora do `admin.onitok.com` przez `personauth.com` (OIDC + PKCE S256, `admin-onitok-com`, `info@prototypowanie.pl`).
- [app/public/index.php](app/public/index.php) — publiczny kontroler `onitok.com` (`/` renderuje HTML, `/?op=config` zwraca aktywny JSON DSL, `/?op=openapi` zwraca OpenAPI 3.1.0).
- [app/admin/](app/admin/) — panel Studio NL &rarr; DSL na `admin.onitok.com` z podglądem na żywo w `<iframe>` i historią wersji.

## Granica odpowiedzialności (SSOT)

- [ssot/project.ssot.json](ssot/project.ssot.json) (`wellmanifest/project-ssot`)
- [ssot/legal-policy.json](ssot/legal-policy.json) (`wellmanifest/legal-lifecycle`)
- [ssot/product-catalog.json](ssot/product-catalog.json) (`wellmanifest/product-lifecycle`)
- [ssot/saas-offer.json](ssot/saas-offer.json) (`wellmanifest/saas-lifecycle`)

## Testy i publikacja

```bash
make test       # testy jednostkowe PHP DSL, walidacji, rollbacku i ochrony XSS
make validate   # walidacja AST project-ssot oraz katalogów JSON
make publish    # publikacja na Plesk prototypowanie.pl (onitok.com + admin.onitok.com)
```

- [Spis dokumentacji (`docs/README.md`)](docs/README.md)
- [Katalog błędów publikacji (`errors/README.md`)](errors/README.md)
