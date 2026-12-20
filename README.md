# onitok-com/onitok-com

Publiczna strona WWW, oferta komercyjna B2B oraz warstwa dokumentów prawnych i produktowych dla **[onitok.com](https://onitok.com)**, publikowana na Plesk (`prototypowanie.pl`).

## Granica odpowiedzialności (SSOT)

To repozytorium jest źródłem prawdy dla:
- publicznej witryny [site/index.html](site/index.html) i stron prawnych [site/legal/](site/legal/),
- publikacji statycznej na Plesk ([deploy/publish-plesk.sh](deploy/publish-plesk.sh)),
- maszynowych deklaracji standardów Wellmanifest w [ssot/](ssot/):
  - [ssot/project.ssot.json](ssot/project.ssot.json) (`wellmanifest/project-ssot`),
  - [ssot/legal-policy.json](ssot/legal-policy.json) (`wellmanifest/legal-lifecycle`),
  - [ssot/product-catalog.json](ssot/product-catalog.json) (`wellmanifest/product-lifecycle`),
  - [ssot/saas-offer.json](ssot/saas-offer.json) (`wellmanifest/saas-lifecycle`).

Środowisko uruchomieniowe On-Premise (`compose.yml`, cyfrowy bliźniak sieci, `auth-lifecycle`, `authority-lifecycle`, `data-plane`, `data-gateway`) żyje w osobnym repozytorium **[onitok-com/local-box](https://github.com/onitok-com/local-box)**.

## Publikacja i walidacja

```bash
make validate   # walidacja AST project-ssot oraz katalogów JSON
make publish    # publikacja na Plesk prototypowanie.pl i sonda HTTPS
```

- [Spis dokumentacji (`docs/README.md`)](docs/README.md)
- [Katalog błędów publikacji (`errors/README.md`)](errors/README.md)
