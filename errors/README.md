# Katalog błędów publikacji (`onitok-com/onitok-com`)

| Kod | Objaw | Przyczyna | Rozwiązanie |
| --- | --- | --- | --- |
| `ERR-PLESK-OWNER-001` | nginx zwraca `403 Forbidden` po `rsync` | Pliki przesłane jako `root` zamiast użytkownika subskrypcji Plesk | `deploy/publish-plesk.sh` używa `--no-owner --no-group` i ustawia `onitok.com_iph20yrpw5o:psacln` / `:psaserv` |
| `ERR-LEGAL-LINK-002` | Brak strony prawnej `404` pod `/legal/*.html` | Niepełny sync podkatalogu `site/legal/` | Publikować przez `make publish` |
| `ERR-DSL-HASH-001` | `409 Niespójna suma SHA-256 konfiguracji` | Ręczna modyfikacja `onitok-dsl-private/versions.json` bez aktualizacji sumy `sha` | Przywrócić wersję przez `admin.onitok.com` lub poprawić `versions.json` |
| `ERR-DSL-LOCK-409` | `409 Inna sesja zmieniła już profil strony` | Równoczesny zapis przez dwóch administratorów (opt. lock) | Odświeżyć profil w `admin.onitok.com` i ponownie zastosować zmianę |
| `ERR-PLESK-DIR-OWNER-003` | `docs.onitok.com` lub `httpdocs` traci grupę `psaserv` | Użycie `rsync -a` bez `--no-owner --no-group` nadpisuje katalog główny vhosta | Zawsze używać `rsync -rlvz --no-owner --no-group --omit-dir-times` |
