# Katalog błędów publikacji (`onitok-com/onitok-com`)

| Kod | Objaw | Przyczyna | Rozwiązanie |
| --- | --- | --- | --- |
| `ERR-PLESK-OWNER-001` | nginx zwraca `403 Forbidden` po `rsync` | Pliki przesłane jako `root` zamiast użytkownika subskrypcji Plesk | `deploy/publish-plesk.sh` wymusza `chown -R onitok.com_iph20yrpw5o:psacln` i `chmod 644/755` |
| `ERR-LEGAL-LINK-002` | Brak strony prawnej `404` pod `/legal/*.html` | Niepełny sync podkatalogu `site/legal/` | Zawsze publikować cały katalog `site/` przez `make publish` |
