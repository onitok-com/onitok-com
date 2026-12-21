<?php
// SPDX-License-Identifier: Apache-2.0
declare(strict_types=1);

namespace Onitok\Dsl;

/**
 * Validated NL -> DSL page, menu, and B2B offer engine for onitok.com (dsllm.onitok-page/2),
 * modeled on oqlos/dsllm (StudioDsl.php + natural.py).
 */
final class OnitokPageDsl
{
    public const SCHEMA = 'dsllm.onitok-page/2';
    public const LEGACY_SCHEMA = 'dsllm.onitok-page/1';
    public const LAYOUTS = ['classic', 'compact', 'pricing-first', 'light', 'split-hero'];
    public const SECTION_IDS = ['hero', 'bezpieczenstwo', 'architektura', 'pakiety', 'kompatybilnosc', 'kontakt'];
    public const PACKAGE_IDS = ['start', 'local-box', 'autonomous-pro', 'msp'];

    private const SECTION_STEMS = [
        'hero' => ['hero', 'naglowek', 'glown'],
        'bezpieczenstwo' => ['bezpiecz', 'ochron', 'hasl', 'problem', 'security'],
        'architektura' => ['architekt', 'schemat', 'topologi', 'diagram'],
        'pakiety' => ['pakiet', 'cen', 'ofert', 'cennik', 'pricing'],
        'kompatybilnosc' => ['kompatybil', 'siec', 'tabel', 'router', 'network'],
        'kontakt' => ['kontakt', 'demo', 'cta', 'contact'],
    ];

    private const PACKAGE_ALIASES = [
        'start' => ['start', 'vm', 'docker'],
        'local-box' => ['local-box', 'local box', 'appliance', 'mini-pc', 'minipc'],
        'autonomous-pro' => ['autonomous-pro', 'autonomous pro', 'pro'],
        'msp' => ['msp', 'multi-org', 'multi org'],
    ];

    public static function base(): array
    {
        return [
            'schema' => self::SCHEMA,
            'revision' => 1,
            'brand' => [
                'name' => 'onitok',
                'badge_pl' => 'Zero-Trust On-Premise • OAuth 2.1 + PKCE + RFC 8628',
                'badge_en' => 'Zero-Trust On-Premise • OAuth 2.1 + PKCE + RFC 8628',
                'title_pl' => 'Lokalna infrastruktura dla autonomicznych agentów AI — za Twoim routerem',
                'title_en' => 'Local Zero-Trust infrastructure for autonomous AI agents — behind your router',
                'lead_pl' => 'Onitok Local Box łączy bezhasłowe logowanie (PersonAuth), kustodię sekretów bez wycieków (Lockerless) oraz bramę weryfikacyjną MCP/OpenWebUI (SubAuth) w jednym pudełku wpinanym w sieć LAN firmy. Bez otwierania portów i bez wysyłania haseł do chmury.',
                'lead_en' => 'Onitok Local Box combines passwordless identity (PersonAuth), zero-exposure secret leases (Lockerless), and an MCP/OpenWebUI verification gate (SubAuth) in one drop-in LAN appliance. Zero port-forwarding, zero passwords in prompts, single-org or multi-org ready.',
                'cta_primary_pl' => 'Zobacz pakiety wdrożeniowe',
                'cta_primary_en' => 'View deployment tiers',
                'cta_secondary_pl' => 'Umów wdrożenie pilotażowe (15 min)',
                'cta_secondary_en' => 'Book a 15-min pilot setup',
                'contact_email' => 'info@prototypowanie.pl',
                'footer_pl' => 'onitok.com — Zero-Trust Identity, Vault & MCP Auth Appliance',
            ],
            'theme' => [
                'accent' => '#38BDF8',
                'accent2' => '#34D399',
                'bg' => '#0B1020',
                'layout' => 'classic',
            ],
            'menu' => [
                ['id' => 'bezpieczenstwo', 'label_pl' => 'Bezpieczeństwo', 'label_en' => 'Security', 'href' => '#bezpieczenstwo', 'enabled' => true, 'external' => false],
                ['id' => 'architektura', 'label_pl' => 'Architektura', 'label_en' => 'Architecture', 'href' => '#architektura', 'enabled' => true, 'external' => false],
                ['id' => 'pakiety', 'label_pl' => 'Pakiety', 'label_en' => 'Pricing', 'href' => '#pakiety', 'enabled' => true, 'external' => false],
                ['id' => 'kompatybilnosc', 'label_pl' => 'Kompatybilność', 'label_en' => 'Compatibility', 'href' => '#kompatybilnosc', 'enabled' => true, 'external' => false],
                ['id' => 'kontakt', 'label_pl' => 'Kontakt', 'label_en' => 'Contact', 'href' => '#kontakt', 'enabled' => true, 'external' => false],
                ['id' => 'docs', 'label_pl' => 'Dokumentacja', 'label_en' => 'Docs', 'href' => 'https://docs.onitok.com/', 'enabled' => true, 'external' => true],
            ],
            'sections' => [
                [
                    'id' => 'hero',
                    'label_pl' => 'Hero',
                    'label_en' => 'Hero',
                    'heading_pl' => 'Lokalna infrastruktura dla autonomicznych agentów AI',
                    'heading_en' => 'Local Zero-Trust infrastructure for autonomous AI agents',
                    'sub_pl' => 'Bez otwierania portów na routerze i bez haseł w promptach.',
                    'sub_en' => 'No router port-forwarding and no raw passwords in prompts.',
                    'enabled' => true,
                ],
                [
                    'id' => 'bezpieczenstwo',
                    'label_pl' => 'Bezpieczeństwo',
                    'label_en' => 'Security',
                    'heading_pl' => 'Koniec z hasłami w promptach i wtyczkach przeglądarkowych',
                    'heading_en' => 'No more passwords in prompts or browser extensions',
                    'sub_pl' => 'Trzy bariery, które blokują wdrożenie agentów AI w firmach — rozwiązane od ręki jednym urządzeniem lub stosem Docker.',
                    'sub_en' => 'Three blockers stopping enterprise AI adoption — solved out of the box with a single appliance or Docker stack.',
                    'enabled' => true,
                ],
                [
                    'id' => 'architektura',
                    'label_pl' => 'Architektura',
                    'label_en' => 'Architecture',
                    'heading_pl' => 'Jedno pudełko w LAN. Pełna izolacja sieci wewnętrznej.',
                    'heading_en' => 'One box on your LAN. Fully isolated internal plane.',
                    'sub_pl' => 'Tylko brama TLS (Caddy) rozmawia z siecią biurową. Bazy tożsamości, sejf sekretów i brama MCP działają w odciętej sieci wewnętrznej.',
                    'sub_en' => 'Only the TLS ingress (Caddy) touches your office LAN. Identity, secret vault, and MCP gate run on an isolated internal network.',
                    'enabled' => true,
                ],
                [
                    'id' => 'pakiety',
                    'label_pl' => 'Pakiety',
                    'label_en' => 'Pricing',
                    'heading_pl' => 'Wybierz model wdrożenia dopasowany do Twojej firmy',
                    'heading_en' => 'Choose the deployment model that fits your organization',
                    'sub_pl' => 'Od szybkiego startu na własnym serwerze Docker po gotowe pudełko sprzętowe „wepnij w router” lub edycję dla grup kapitałowych i MSP.',
                    'sub_en' => 'From a 15-minute Docker stack on your server to a preconfigured hardware appliance or multi-tenant MSP platform.',
                    'enabled' => true,
                ],
                [
                    'id' => 'kompatybilnosc',
                    'label_pl' => 'Kompatybilność',
                    'label_en' => 'Compatibility',
                    'heading_pl' => 'Dopasowane do każdej sieci firmowej',
                    'heading_en' => 'Works in every corporate network setup',
                    'sub_pl' => 'Obsługa SOHO, Windows AD DNS, alternatywnych portów ingress oraz sieci offline.',
                    'sub_en' => 'Supports SOHO routers, Windows AD DNS, custom ingress ports, and air-gapped networks.',
                    'enabled' => true,
                ],
                [
                    'id' => 'kontakt',
                    'label_pl' => 'Kontakt',
                    'label_en' => 'Contact',
                    'heading_pl' => 'Gotowy na bezpieczne agenty AI w swojej sieci?',
                    'heading_en' => 'Ready for secure local AI agents on your network?',
                    'sub_pl' => 'Napisz do nas — w 15 minut pokażemy działanie Onitok Local Box na żywo w cyfrowym bliźniaku sieci i dobierzemy wariant do Twojego routera i zespołu.',
                    'sub_en' => 'Get in touch — in 15 minutes we will demo Onitok Local Box live inside our network digital twin and match the right package to your infrastructure.',
                    'enabled' => true,
                ],
            ],
            'packages' => [
                [
                    'id' => 'start',
                    'name' => 'Start (VM / Docker)',
                    'sub_pl' => 'Dla firm 10–200 osób z własnym serwerem Linux / Proxmox / ESXi.',
                    'sub_en' => 'For 10–200 person companies with an existing Linux / Proxmox / ESXi host.',
                    'price' => '4 900 PLN',
                    'unit' => '/ setup',
                    'featured' => false,
                    'enabled' => true,
                    'cta_pl' => 'Zamów Start',
                    'cta_en' => 'Order Start',
                    'features' => [
                        'PersonAuth + Lockerless + SubAuth + Caddy',
                        '1 organizacja (tenant), do 50 osób',
                        'Integracja z firmowym SMTP (OTP)',
                        'Konfiguracja DNS/TLS (443 lub 8443)',
                        'Wsparcie i aktualizacje: 2 400 PLN / rok',
                    ],
                ],
                [
                    'id' => 'local-box',
                    'name' => 'Local Box (Appliance)',
                    'sub_pl' => 'Gotowe pudełko sprzętowe (mini-PC) — wpinasz kablem w istniejący router.',
                    'sub_en' => 'Preconfigured mini-PC hardware — plug into your existing corporate router.',
                    'price' => '8 900 PLN',
                    'unit' => '/ komplet',
                    'featured' => true,
                    'enabled' => true,
                    'cta_pl' => 'Zamów Local Box',
                    'cta_en' => 'Order Local Box',
                    'features' => [
                        'Wszystko z pakietu Start + sprzęt mini-PC',
                        'Prekonfigurowany, zaszyfrowany dysk',
                        '2h zdalnego wdrożenia z działem IT',
                        'Tryb offline (.internal) lub Let’s Encrypt',
                        'Roczne SLA i aktualizacje bezpieczeństwa',
                    ],
                ],
                [
                    'id' => 'autonomous-pro',
                    'name' => 'Autonomous Pro',
                    'sub_pl' => 'Dla zespołów automatyzujących ERP/CRM przez lokalne agenty AI.',
                    'sub_en' => 'For teams automating ERP/CRM workflows with local autonomous AI agents.',
                    'price' => '16 900 PLN',
                    'unit' => '/ wdrożenie',
                    'featured' => false,
                    'enabled' => true,
                    'cta_pl' => 'Zapytaj o Pro',
                    'cta_en' => 'Request Pro',
                    'features' => [
                        'Wszystko z pakietu Local Box',
                        'Sesje przeglądarkowe session:// + grant://',
                        'Integracja z lokalnym LLM (oqllm / GPU)',
                        'Gotowość pod platformę botów subactor',
                        'Audyt bezpieczeństwa i szkolenie zespołu',
                    ],
                ],
                [
                    'id' => 'msp',
                    'name' => 'Multi-Org / MSP',
                    'sub_pl' => 'Dla software house’ów, grup kapitałowych i integratorów IT.',
                    'sub_en' => 'For software houses, holding groups, and managed service providers.',
                    'price' => 'Indywidualnie',
                    'unit' => '/ per tenant',
                    'featured' => false,
                    'enabled' => true,
                    'cta_pl' => 'Porozmawiajmy',
                    'cta_en' => 'Let’s talk',
                    'features' => [
                        'Izolacja wielu organizacji (tenant + scope://)',
                        'Centralny panel zarządzania klientami',
                        'Lekkie węzły subauth + vault u klientów',
                        'White-label pod domenę partnera',
                        'Dedykowane SLA i integracje CI/CD',
                    ],
                ],
            ],
        ];
    }

    /** Upgrade stored v1 profiles in-memory after SHA-256 verification. */
    public static function migrate(array $profile): array
    {
        $base = self::base();
        if (($profile['schema'] ?? '') === self::LEGACY_SCHEMA) {
            $profile['schema'] = self::SCHEMA;
        }
        if (is_array($profile['brand'] ?? null) && empty($profile['brand']['footer_pl'])) {
            $profile['brand']['footer_pl'] = $base['brand']['footer_pl'];
        }
        if (!isset($profile['menu']) || !is_array($profile['menu'])) {
            $profile['menu'] = $base['menu'];
        }
        if (is_array($profile['sections'] ?? null)) {
            $baseSec = array_column($base['sections'], null, 'id');
            foreach ($profile['sections'] as $i => $sec) {
                $id = (string)($sec['id'] ?? '');
                if (!isset($baseSec[$id])) {
                    continue;
                }
                foreach (['heading_pl', 'heading_en', 'sub_pl', 'sub_en'] as $k) {
                    if (empty($sec[$k])) {
                        $profile['sections'][$i][$k] = $baseSec[$id][$k];
                    }
                }
            }
        }
        return $profile;
    }

    public static function storeDir(?string $dataDir = null): string
    {
        if ($dataDir !== null && $dataDir !== '') {
            return rtrim($dataDir, '/');
        }
        $env = getenv('ONITOK_DATA_DIR');
        if (is_string($env) && $env !== '') {
            return rtrim($env, '/');
        }
        return '/var/www/vhosts/onitok.com/onitok-dsl-private';
    }

    public static function storeFile(?string $dataDir = null): string
    {
        return self::storeDir($dataDir) . '/versions.json';
    }

    public static function json(mixed $value): string
    {
        return (string)json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public static function check(bool $ok, int $status = 422, string $message = 'Nieprawidłowa konfiguracja DSL.'): void
    {
        if (!$ok) {
            throw new \RuntimeException($message, $status);
        }
    }

    private static function text(mixed $value, int $maxLen = 450): string
    {
        self::check(is_string($value), 422, 'Wymagany ciąg tekstowy.');
        $trimmed = trim($value);
        self::check($trimmed !== '' && mb_strlen($trimmed, 'UTF-8') <= $maxLen, 422, 'Tekst pusty lub zbyt długi.');
        return $trimmed;
    }

    private static function hexColor(mixed $value): string
    {
        self::check(is_string($value) && preg_match('/^#[a-fA-F0-9]{6}$/D', $value) === 1, 422, 'Wymagany kolor w formacie #RRGGBB.');
        return strtoupper($value);
    }

    private static function safeHref(mixed $value): string
    {
        self::check(is_string($value), 422, 'Wymagany poprawny adres URL linku.');
        $href = trim($value);
        self::check(
            preg_match('/^(#[a-z0-9-]+|\/[A-Za-z0-9._\/-]*|https:\/\/[^\s"\'<>]+)$/D', $href) === 1,
            422,
            'Niedozwolony schemat adresu linku (dozwolone tylko #kotwica, /ścieżka lub https://).'
        );
        return $href;
    }

    private static function closedKeys(array $actual, array $expected): void
    {
        $a = array_keys($actual);
        sort($a);
        $e = $expected;
        sort($e);
        self::check($a === $e, 422, 'Niedozwolone lub brakujące pola w konfiguracji.');
    }

    public static function validate(array $c, int $expectedRevision): array
    {
        $c = self::migrate($c);
        $base = self::base();
        self::closedKeys($c, array_keys($base));
        self::check(($c['schema'] ?? null) === self::SCHEMA, 422, 'Nieprawidłowa wersja schematu DSL.');
        self::check(is_int($c['revision'] ?? null) && $c['revision'] === $expectedRevision, 409, 'Profil należy do innej rewizji.');

        self::check(is_array($c['brand'] ?? null), 422);
        self::closedKeys($c['brand'], array_keys($base['brand']));
        foreach (array_keys($base['brand']) as $k) {
            if ($k === 'contact_email') {
                $email = self::text($c['brand'][$k], 180);
                self::check(filter_var($email, FILTER_VALIDATE_EMAIL) !== false, 422, 'Nieprawidłowy adres e-mail kontaktowy.');
                $c['brand'][$k] = strtolower($email);
            } else {
                $max = str_starts_with($k, 'lead_') ? 600 : 220;
                $c['brand'][$k] = self::text($c['brand'][$k], $max);
            }
        }

        self::check(is_array($c['theme'] ?? null), 422);
        self::closedKeys($c['theme'], array_keys($base['theme']));
        $c['theme']['accent'] = self::hexColor($c['theme']['accent']);
        $c['theme']['accent2'] = self::hexColor($c['theme']['accent2']);
        $c['theme']['bg'] = self::hexColor($c['theme']['bg']);
        self::check(is_string($c['theme']['layout']) && in_array($c['theme']['layout'], self::LAYOUTS, true), 422, 'Nieznany układ strony.');

        self::check(is_array($c['menu'] ?? null) && array_is_list($c['menu']) && count($c['menu']) <= 12, 422, 'Nieprawidłowa lista pozycji menu.');
        $seenMenu = [];
        foreach ($c['menu'] as $idx => $item) {
            self::check(is_array($item), 422);
            self::closedKeys($item, ['id', 'label_pl', 'label_en', 'href', 'enabled', 'external']);
            $id = $item['id'];
            self::check(is_string($id) && preg_match('/^[a-z0-9][a-z0-9-]{0,32}$/D', $id) === 1 && !isset($seenMenu[$id]), 422, 'Nieprawidłowy lub zduplikowany identyfikator menu.');
            $seenMenu[$id] = true;
            $c['menu'][$idx]['label_pl'] = self::text($item['label_pl'], 48);
            $c['menu'][$idx]['label_en'] = self::text($item['label_en'], 48);
            $c['menu'][$idx]['href'] = self::safeHref($item['href']);
            self::check(is_bool($item['enabled']) && is_bool($item['external']), 422);
        }

        self::check(is_array($c['sections'] ?? null) && array_is_list($c['sections']), 422);
        $seenSec = [];
        foreach ($c['sections'] as $idx => $sec) {
            self::check(is_array($sec), 422);
            self::closedKeys($sec, ['id', 'label_pl', 'label_en', 'heading_pl', 'heading_en', 'sub_pl', 'sub_en', 'enabled']);
            $id = $sec['id'];
            self::check(is_string($id) && in_array($id, self::SECTION_IDS, true) && !isset($seenSec[$id]), 422, 'Nieprawidłowa lub zduplikowana sekcja.');
            $seenSec[$id] = true;
            $c['sections'][$idx]['label_pl'] = self::text($sec['label_pl'], 64);
            $c['sections'][$idx]['label_en'] = self::text($sec['label_en'], 64);
            $c['sections'][$idx]['heading_pl'] = self::text($sec['heading_pl'], 240);
            $c['sections'][$idx]['heading_en'] = self::text($sec['heading_en'], 240);
            $c['sections'][$idx]['sub_pl'] = self::text($sec['sub_pl'], 450);
            $c['sections'][$idx]['sub_en'] = self::text($sec['sub_en'], 450);
            self::check(is_bool($sec['enabled']), 422);
            if ($id === 'hero') {
                self::check($sec['enabled'] === true, 422, 'Sekcja hero nie może zostać ukryta.');
            }
        }
        self::check(count($seenSec) === count(self::SECTION_IDS), 422, 'Brak wymaganych sekcji profilu.');

        self::check(is_array($c['packages'] ?? null) && array_is_list($c['packages']), 422);
        $seenPkg = [];
        $enabledPkgCount = 0;
        foreach ($c['packages'] as $idx => $pkg) {
            self::check(is_array($pkg), 422);
            self::closedKeys($pkg, array_keys($base['packages'][0]));
            $id = $pkg['id'];
            self::check(is_string($id) && in_array($id, self::PACKAGE_IDS, true) && !isset($seenPkg[$id]), 422, 'Nieprawidłowy lub zduplikowany pakiet.');
            $seenPkg[$id] = true;
            foreach (['name', 'sub_pl', 'sub_en', 'price', 'unit', 'cta_pl', 'cta_en'] as $field) {
                $c['packages'][$idx][$field] = self::text($pkg[$field], 220);
            }
            self::check(is_bool($pkg['featured']) && is_bool($pkg['enabled']), 422);
            if ($pkg['enabled']) {
                $enabledPkgCount++;
            }
            self::check(is_array($pkg['features']) && array_is_list($pkg['features']) && count($pkg['features']) >= 1 && count($pkg['features']) <= 12, 422, 'Pakiet musi zawierać od 1 do 12 punktów.');
            foreach ($pkg['features'] as $fIdx => $feat) {
                $c['packages'][$idx]['features'][$fIdx] = self::text($feat, 160);
            }
        }
        self::check(count($seenPkg) === count(self::PACKAGE_IDS) && $enabledPkgCount >= 1, 422, 'Wymagany co najmniej jeden aktywny pakiet.');

        return $c;
    }

    private static function readDb(?string $dataDir = null): array
    {
        $file = self::storeFile($dataDir);
        if (!is_file($file)) {
            return [];
        }
        $raw = file_get_contents($file);
        if ($raw === false || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        self::check(is_array($decoded), 500, 'Uszkodzony magazyn wersji.');
        return $decoded;
    }

    public static function current(?string $dataDir = null, ?int $revision = null): array
    {
        $db = self::readDb($dataDir);
        $versions = $db['versions'] ?? [];
        if ($versions === []) {
            self::check($revision === null || $revision === 1, 404, 'Nie ma takiej wersji.');
            return self::base();
        }
        $target = $revision ?? count($versions);
        $row = $versions[$target - 1] ?? null;
        self::check(is_array($row), 404, 'Nie ma takiej wersji.');
        $calc = hash('sha256', self::json($row['profile']));
        self::check(hash_equals((string)($row['sha'] ?? ''), $calc), 409, 'Niespójna suma SHA-256 konfiguracji.');
        return self::migrate($row['profile']);
    }

    public static function history(?string $dataDir = null): array
    {
        $db = self::readDb($dataDir);
        $versions = $db['versions'] ?? [];
        if ($versions === []) {
            $base = self::base();
            return [[
                'revision' => 1,
                'at' => gmdate('c'),
                'by' => 'system',
                'note' => 'Profil początkowy',
                'sha' => hash('sha256', self::json($base)),
            ]];
        }
        $items = [];
        foreach (array_reverse($versions) as $row) {
            $items[] = [
                'revision' => $row['revision'],
                'at' => $row['at'],
                'by' => $row['by'],
                'note' => $row['note'],
                'sha' => $row['sha'],
            ];
        }
        return array_slice($items, 0, 100);
    }

    public static function commit(array $draft, int $expectedRevision, string $actorSub, string $note, ?string $dataDir = null): array
    {
        $dir = self::storeDir($dataDir);
        if (!is_dir($dir)) {
            self::check(mkdir($dir, 0700, true) || is_dir($dir), 500, 'Nie można utworzyć katalogu wersji.');
        }
        $file = self::storeFile($dataDir);
        $lockPath = $file . '.lock';
        $fp = fopen($lockPath, 'c+');
        self::check($fp !== false, 500, 'Nie można otworzyć blokady zapisu.');
        try {
            self::check(flock($fp, LOCK_EX), 500, 'Nie można uzyskać blokady zapisu.');
            $db = self::readDb($dataDir);
            $versions = $db['versions'] ?? [];
            if ($versions === []) {
                $base = self::base();
                $versions = [[
                    'revision' => 1,
                    'at' => gmdate('c'),
                    'by' => 'system',
                    'note' => 'Profil początkowy',
                    'sha' => hash('sha256', self::json($base)),
                    'profile' => $base,
                ]];
                $current = $base;
            } else {
                $last = $versions[count($versions) - 1];
                $current = $last['profile'];
                self::check(hash_equals($last['sha'], hash('sha256', self::json($current))), 409, 'Niespójna suma SHA-256 aktywnej wersji.');
            }
            $rev = (int)$current['revision'];
            self::check($rev === $expectedRevision, 409, 'Inna sesja zmieniła już profil strony.');

            $next = self::validate($draft, $rev);
            $next['revision'] = $rev + 1;
            $cleanNote = self::text($note !== '' ? $note : 'Aktualizacja profilu strony', 240);
            $versions[] = [
                'revision' => $next['revision'],
                'at' => gmdate('c'),
                'by' => $actorSub,
                'note' => $cleanNote,
                'sha' => hash('sha256', self::json($next)),
                'profile' => $next,
            ];
            $tmp = $file . '.tmp.' . bin2hex(random_bytes(6));
            $encoded = json_encode(['versions' => $versions], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            self::check(file_put_contents($tmp, $encoded) !== false, 500, 'Zapis wersji nie powiódł się.');
            chmod($tmp, 0600);
            self::check(rename($tmp, $file), 500, 'Podmiana pliku wersji nie powiodła się.');
            return $next;
        } finally {
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    }

    public static function rollback(int $targetRevision, int $expectedRevision, string $actorSub, ?string $dataDir = null): array
    {
        self::check($targetRevision >= 1 && $targetRevision <= $expectedRevision, 422, 'Nieprawidłowy numer wersji docelowej.');
        $snapshot = self::current($dataDir, $targetRevision);
        $snapshot['revision'] = $expectedRevision;
        return self::commit($snapshot, $expectedRevision, $actorSub, 'Przywrócenie wersji #' . $targetRevision, $dataDir);
    }

    private static function plain(string $text): string
    {
        return strtolower(strtr($text, [
            'ą' => 'a', 'ć' => 'c', 'ę' => 'e', 'ł' => 'l', 'ń' => 'n', 'ó' => 'o', 'ś' => 's', 'ż' => 'z', 'ź' => 'z',
            'Ą' => 'a', 'Ć' => 'c', 'Ę' => 'e', 'Ł' => 'l', 'Ń' => 'n', 'Ó' => 'o', 'Ś' => 's', 'Ż' => 'z', 'Ź' => 'z',
        ]));
    }

    private static function findSectionId(string $plainText): ?string
    {
        foreach (self::SECTION_STEMS as $id => $stems) {
            foreach ($stems as $stem) {
                if (preg_match('/\b' . preg_quote($stem, '/') . '/u', $plainText) === 1) {
                    return $id;
                }
            }
        }
        return null;
    }

    private static function findPackageId(string $plainText): ?string
    {
        foreach (self::PACKAGE_ALIASES as $id => $aliases) {
            foreach ($aliases as $alias) {
                if (preg_match('/\b' . preg_quote($alias, '/') . '\b/u', $plainText) === 1) {
                    return $id;
                }
            }
        }
        return null;
    }

    private static function findMenuIndex(string $plainText, array $menu): ?int
    {
        foreach ($menu as $i => $item) {
            $candidates = [
                self::plain((string)$item['id']),
                self::plain((string)$item['label_pl']),
                self::plain((string)$item['label_en']),
            ];
            foreach ($candidates as $term) {
                if ($term !== '' && preg_match('/\b' . preg_quote($term, '/') . '\b/u', $plainText) === 1) {
                    return $i;
                }
            }
        }
        return null;
    }

    public static function propose(string $input, array $current): array
    {
        $current = self::migrate($current);
        $c = $current;
        $unmatched = [];
        $splitPattern = '/[\n;]+|,\s*(?=(?:przenieś|przenies|ukryj|wyłącz|wylacz|pokaż|pokaz|włącz|wlacz|przywróć|przywroc|zmień|zmien|ustaw|dodaj|usuń|usun|skasuj|kolor|akcent|układ|uklad|motyw|cena|cenę|wyróżnij|wyroznij|polecany|tytuł|tytul|opis|podtytuł|podtytul|cta|badge|kontakt|stopk)\b)/iu';
        foreach (preg_split($splitPattern, $input) ?: [] as $rawLine) {
            $line = trim($rawLine);
            if ($line === '') {
                continue;
            }
            $t = self::plain($line);
            $matched = false;

            // 1. Menu rules (checked before sections/packages)
            if (preg_match('/\b(menu|nawigacj)\b/u', $t) === 1) {
                if (preg_match('/^dodaj\s+(?:link\s+)?(?:do|w)\s+menu\s+(.+?)\s+(#[a-z0-9-]+|\/[A-Za-z0-9._\/-]*|https?:\/\/\S+|javascript:\S+)$/iuD', $line, $m) === 1) {
                    $label = trim($m[1], " \"'„”");
                    $href = trim($m[2]);
                    $slug = preg_replace('/[^a-z0-9-]+/', '-', self::plain($label));
                    $slug = trim((string)$slug, '-') ?: ('link-' . (count($c['menu']) + 1));
                    $c['menu'][] = [
                        'id' => substr($slug, 0, 32),
                        'label_pl' => $label,
                        'label_en' => $label,
                        'href' => $href,
                        'enabled' => true,
                        'external' => str_starts_with($href, 'https://'),
                    ];
                    continue;
                }
                if (preg_match('/^(?:zmień|zmien|ustaw)\s+(?:nazw[ęa]\s+(?:pozycji\s+|w\s+)?)?(?:menu|pozycji)\s+(.+?)\s+na\s+(.+)$/iuD', $line, $m) === 1) {
                    $idx = self::findMenuIndex(self::plain($m[1]), $c['menu']);
                    if ($idx !== null) {
                        $c['menu'][$idx]['label_pl'] = trim($m[2], " \"'„”");
                        continue;
                    }
                }
                $idx = self::findMenuIndex($t, $c['menu']);
                if ($idx !== null) {
                    if (preg_match('/\b(usun|skasuj)\b/u', $t) === 1) {
                        $targetId = $c['menu'][$idx]['id'];
                        if (in_array($targetId, self::SECTION_IDS, true) || $targetId === 'docs') {
                            $c['menu'][$idx]['enabled'] = false;
                        } else {
                            array_splice($c['menu'], $idx, 1);
                        }
                        continue;
                    }
                    if (preg_match('/\b(ukryj|wylacz)\b/u', $t) === 1) {
                        $c['menu'][$idx]['enabled'] = false;
                        continue;
                    }
                    if (preg_match('/\b(pokaz|wlacz|przywroc)\b/u', $t) === 1) {
                        $c['menu'][$idx]['enabled'] = true;
                        continue;
                    }
                    if (preg_match('/\b(poczatek|pierwsz)\b/u', $t) === 1) {
                        $item = array_splice($c['menu'], $idx, 1)[0];
                        array_unshift($c['menu'], $item);
                        continue;
                    }
                    if (preg_match('/\b(koniec|ostatni)\b/u', $t) === 1) {
                        $item = array_splice($c['menu'], $idx, 1)[0];
                        $c['menu'][] = $item;
                        continue;
                    }
                }
            }

            // 2. Package / Offer rules (checked BEFORE generic section/brand rules)
            $pkgId = self::findPackageId($t);
            $looksLikePackageCmd = $pkgId !== null && (
                preg_match('/\b(pakiet|pakietu|cen[aey]|wyroznij|polecan|punkt|funkcj|cech)\b/u', $t) === 1
                || preg_match('/^cena\b/u', $t) === 1
            );
            if ($looksLikePackageCmd) {
                if (preg_match('/^(?:(?:zmień|zmien|ustaw)\s+)?cen[aęey]\s+(?:pakietu\s+)?(.+?)\s+na\s+(.+)$/iuD', $line, $m) === 1) {
                    $val = trim($m[2], " \"'„”");
                    foreach ($c['packages'] as $i => $pkg) {
                        if ($pkg['id'] === $pkgId) {
                            $c['packages'][$i]['price'] = $val;
                            $matched = true;
                        }
                    }
                    if ($matched) {
                        continue;
                    }
                }
                if (preg_match('/^(?:(?:zmień|zmien|ustaw)\s+)?nazw[ęa]\s+pakietu\s+.+?\s+na\s+(.+)$/iuD', $line, $m) === 1) {
                    $val = trim($m[1], " \"'„”");
                    foreach ($c['packages'] as $i => $pkg) {
                        if ($pkg['id'] === $pkgId) {
                            $c['packages'][$i]['name'] = $val;
                            $matched = true;
                        }
                    }
                    if ($matched) {
                        continue;
                    }
                }
                if (preg_match('/^(?:(?:zmień|zmien|ustaw)\s+)?(?:opis|podtytuł|podtytul)\s+pakietu\s+.+?\s+na\s+(.+)$/iuD', $line, $m) === 1) {
                    $val = trim($m[1], " \"'„”");
                    foreach ($c['packages'] as $i => $pkg) {
                        if ($pkg['id'] === $pkgId) {
                            $c['packages'][$i]['sub_pl'] = $val;
                            $matched = true;
                        }
                    }
                    if ($matched) {
                        continue;
                    }
                }
                if (preg_match('/^(?:(?:zmień|zmien|ustaw)\s+)?(?:przycisk|cta)\s+pakietu\s+.+?\s+na\s+(.+)$/iuD', $line, $m) === 1) {
                    $val = trim($m[1], " \"'„”");
                    foreach ($c['packages'] as $i => $pkg) {
                        if ($pkg['id'] === $pkgId) {
                            $c['packages'][$i]['cta_pl'] = $val;
                            $matched = true;
                        }
                    }
                    if ($matched) {
                        continue;
                    }
                }
                if (preg_match('/^dodaj\s+(?:punkt|funkcj[ęe]|cech[ęe])\s+(?:do|w)\s+pakietu\s+[^\s:=]+\s*[:=-]?\s*(.+)$/iuD', $line, $m) === 1) {
                    $val = trim($m[1], " \"'„”");
                    foreach ($c['packages'] as $i => $pkg) {
                        if ($pkg['id'] === $pkgId) {
                            $c['packages'][$i]['features'][] = $val;
                            $matched = true;
                        }
                    }
                    if ($matched) {
                        continue;
                    }
                }
                if (preg_match('/^(?:usuń|usun|skasuj)\s+(?:punkt|funkcj[ęe]|cech[ęe])\s+(?:z|w)\s+pakietu\s+[^\s:=]+\s*[:=-]?\s*(.+)$/iuD', $line, $m) === 1) {
                    $frag = self::plain(trim($m[1], " \"'„”"));
                    foreach ($c['packages'] as $i => $pkg) {
                        if ($pkg['id'] === $pkgId) {
                            $filtered = array_values(array_filter(
                                $pkg['features'],
                                static fn(string $f): bool => !str_contains(self::plain($f), $frag)
                            ));
                            self::check(count($filtered) < count($pkg['features']), 422, 'Nie znaleziono pasującego punktu pakietu do usunięcia.');
                            $c['packages'][$i]['features'] = $filtered;
                            $matched = true;
                        }
                    }
                    if ($matched) {
                        continue;
                    }
                }
                if (preg_match('/\b(wyroznij|polecan[ay])\b/u', $t) === 1) {
                    foreach ($c['packages'] as $i => $pkg) {
                        $c['packages'][$i]['featured'] = ($pkg['id'] === $pkgId);
                    }
                    continue;
                }
                if (preg_match('/^przenie[śs]\s+pakiet\b/u', $t) === 1) {
                    $pos = null;
                    foreach ($c['packages'] as $i => $pkg) {
                        if ($pkg['id'] === $pkgId) {
                            $pos = $i;
                            break;
                        }
                    }
                    if ($pos !== null) {
                        $moved = array_splice($c['packages'], $pos, 1)[0];
                        if (preg_match('/\b(poczatek|gore|gora|pierwsz)\b/u', $t) === 1) {
                            array_unshift($c['packages'], $moved);
                            continue;
                        }
                        if (preg_match('/\b(koniec|dol|ostatni)\b/u', $t) === 1) {
                            $c['packages'][] = $moved;
                            continue;
                        }
                    }
                }
                if (preg_match('/\b(pokaz|wlacz|przywroc|ukryj|wylacz)\b/u', $t) === 1) {
                    $enable = preg_match('/\b(pokaz|wlacz|przywroc)\b/u', $t) === 1;
                    foreach ($c['packages'] as $i => $pkg) {
                        if ($pkg['id'] === $pkgId) {
                            $c['packages'][$i]['enabled'] = $enable;
                        }
                    }
                    continue;
                }
            }

            // 3. Section heading / subtitle rules (checked BEFORE generic brand title/opis!)
            if (preg_match('/^(?:(?:zmień|zmien|ustaw)\s+)?(nagłówek|naglowek|tytuł|tytul|opis|podtytuł|podtytul)\s+(?:sekcji\s+)?(.+?)\s+na\s+(.+)$/iuD', $line, $m) === 1) {
                $targetSec = self::findSectionId(self::plain($m[2]));
                if ($targetSec !== null) {
                    $field = str_starts_with(self::plain($m[1]), 'opis') || str_starts_with(self::plain($m[1]), 'podtytul')
                        ? 'sub_pl'
                        : 'heading_pl';
                    $val = trim($m[3], " \"'„”");
                    foreach ($c['sections'] as $i => $sec) {
                        if ($sec['id'] === $targetSec) {
                            $c['sections'][$i][$field] = $val;
                            $matched = true;
                        }
                    }
                    if ($matched) {
                        continue;
                    }
                }
            }

            // 4. Layout & Theme presets
            if (preg_match('/\b(uklad|motyw)\b/u', $t) === 1) {
                if (str_contains($t, 'pricing-first') || str_contains($t, 'cennik')) {
                    $c['theme']['layout'] = 'pricing-first';
                    $c = self::moveSectionAfter($c, 'pakiety', 'hero');
                    $matched = true;
                } elseif (str_contains($t, 'kompakt')) {
                    $c['theme']['layout'] = 'compact';
                    $matched = true;
                } elseif (str_contains($t, 'split')) {
                    $c['theme']['layout'] = 'split-hero';
                    $matched = true;
                } elseif (str_contains($t, 'jasn') || str_contains($t, 'light')) {
                    $c['theme']['layout'] = 'light';
                    $matched = true;
                } elseif (str_contains($t, 'klasycz') || str_contains($t, 'ciemn') || str_contains($t, 'classic') || str_contains($t, 'dark')) {
                    $c['theme']['layout'] = 'classic';
                    $matched = true;
                }
                if ($matched && !preg_match('/#[a-f0-9]{6}/i', $t)) {
                    continue;
                }
            }

            // 5. Colors
            if (preg_match('/\b(kolor|akcent|tlo|tla)\b.*?(#[a-f0-9]{6})\b/iu', $line, $m) === 1) {
                $hex = strtoupper($m[2]);
                if (str_contains($t, 'tlo') || str_contains($t, 'tla')) {
                    $c['theme']['bg'] = $hex;
                } elseif (str_contains($t, 'drugi') || str_contains($t, 'akcent 2') || str_contains($t, 'accent2')) {
                    $c['theme']['accent2'] = $hex;
                } else {
                    $c['theme']['accent'] = $hex;
                }
                continue;
            }

            // 6. Brand fields (badge, cta, secondary cta, title, lead, email, footer)
            if (preg_match('/^(?:(?:ustaw|zmień|zmien)\s+)?(badge|etykiet[ęa]|drugi przycisk|cta2|przycisk 2|pierwszy przycisk|przycisk|cta|stopk[ęa]|footer|tytuł|tytul|nagłówek|naglowek|opis|podtytuł|podtytul|kontakt)(?:\s+na)?\s*[:=]?\s+(.+)$/iuD', $line, $m) === 1) {
                $kind = self::plain($m[1]);
                $val = trim($m[2], " \"'„”");
                if (str_starts_with($kind, 'badge') || str_starts_with($kind, 'etykiet')) {
                    $c['brand']['badge_pl'] = $val;
                } elseif ($kind === 'drugi przycisk' || $kind === 'cta2' || $kind === 'przycisk 2') {
                    $c['brand']['cta_secondary_pl'] = $val;
                } elseif ($kind === 'pierwszy przycisk' || $kind === 'przycisk' || $kind === 'cta') {
                    $c['brand']['cta_primary_pl'] = $val;
                } elseif (str_starts_with($kind, 'stopk') || $kind === 'footer') {
                    $c['brand']['footer_pl'] = $val;
                } elseif ($kind === 'tytul' || $kind === 'naglowek') {
                    $c['brand']['title_pl'] = $val;
                } elseif ($kind === 'opis' || $kind === 'podtytul') {
                    $c['brand']['lead_pl'] = $val;
                } elseif ($kind === 'kontakt') {
                    $c['brand']['contact_email'] = $val;
                }
                continue;
            }

            // 7. Section ordering & visibility
            if (preg_match('/\b(przed|po)\b/u', $t, $relM) === 1 && preg_match('/\b(przenies|ustaw)\b/u', $t) === 1) {
                $parts = preg_split('/\b(przed|po)\b/u', $t, 2);
                if (is_array($parts) && count($parts) === 2) {
                    $srcId = self::findSectionId($parts[0]);
                    $dstId = self::findSectionId($parts[1]);
                    if ($srcId !== null && $dstId !== null && $srcId !== $dstId) {
                        $c = $relM[1] === 'przed'
                            ? self::moveSectionBefore($c, $srcId, $dstId)
                            : self::moveSectionAfter($c, $srcId, $dstId);
                        continue;
                    }
                }
            }

            $secId = self::findSectionId($t);
            if ($secId !== null) {
                if (preg_match('/\b(ukryj|wylacz|usun)\b/u', $t) === 1) {
                    foreach ($c['sections'] as $i => $sec) {
                        if ($sec['id'] === $secId) {
                            $c['sections'][$i]['enabled'] = false;
                            $matched = true;
                        }
                    }
                } elseif (preg_match('/\b(pokaz|wlacz|przywroc)\b/u', $t) === 1) {
                    foreach ($c['sections'] as $i => $sec) {
                        if ($sec['id'] === $secId) {
                            $c['sections'][$i]['enabled'] = true;
                            $matched = true;
                        }
                    }
                }
                if (preg_match('/\b(poczatek|gore|gora|pierwsz)\b/u', $t) === 1) {
                    $c = $secId === 'hero' ? $c : self::moveSectionAfter($c, $secId, 'hero');
                    $matched = true;
                } elseif (preg_match('/\b(koniec|dol|ostatni)\b/u', $t) === 1) {
                    $c = self::moveSectionEnd($c, $secId);
                    $matched = true;
                }
                if ($matched) {
                    continue;
                }
            }

            $unmatched[] = $line;
        }

        self::validate($c, (int)$current['revision']);
        $changes = [];
        foreach (['brand' => 'Treść marki', 'theme' => 'Motyw i układ', 'menu' => 'Menu nawigacji', 'sections' => 'Sekcje i nagłówki', 'packages' => 'Pakiety i ceny'] as $k => $label) {
            if (self::json($current[$k]) !== self::json($c[$k])) {
                $changes[] = $label . ' → zaktualizowano';
            }
        }
        return [
            'draft' => $c,
            'changes' => $changes,
            'revision' => (int)$c['revision'],
            'source' => 'rules',
            'unmatched' => $unmatched,
        ];
    }

    private static function moveSectionAfter(array $cfg, string $srcId, string $afterId): array
    {
        $src = null;
        $rest = [];
        foreach ($cfg['sections'] as $sec) {
            if ($sec['id'] === $srcId) {
                $src = $sec;
            } else {
                $rest[] = $sec;
            }
        }
        if ($src === null) {
            return $cfg;
        }
        $out = [];
        foreach ($rest as $sec) {
            $out[] = $sec;
            if ($sec['id'] === $afterId) {
                $out[] = $src;
            }
        }
        $cfg['sections'] = $out;
        return $cfg;
    }

    private static function moveSectionBefore(array $cfg, string $srcId, string $beforeId): array
    {
        $src = null;
        $rest = [];
        foreach ($cfg['sections'] as $sec) {
            if ($sec['id'] === $srcId) {
                $src = $sec;
            } else {
                $rest[] = $sec;
            }
        }
        if ($src === null) {
            return $cfg;
        }
        $out = [];
        foreach ($rest as $sec) {
            if ($sec['id'] === $beforeId) {
                $out[] = $src;
            }
            $out[] = $sec;
        }
        $cfg['sections'] = $out;
        return $cfg;
    }

    private static function moveSectionEnd(array $cfg, string $srcId): array
    {
        $src = null;
        $rest = [];
        foreach ($cfg['sections'] as $sec) {
            if ($sec['id'] === $srcId) {
                $src = $sec;
            } else {
                $rest[] = $sec;
            }
        }
        if ($src !== null) {
            $rest[] = $src;
            $cfg['sections'] = $rest;
        }
        return $cfg;
    }

    public static function openapi(array $cfg): array
    {
        return [
            'openapi' => '3.1.0',
            'info' => [
                'title' => 'Onitok Dynamic Page DSL',
                'version' => (string)$cfg['revision'],
            ],
            'x-schema' => self::SCHEMA,
            'x-scope' => 'scope://onitok.com/onitok-com/site',
            'x-admin-origin' => 'https://admin.onitok.com',
            'paths' => [
                '/' => ['get' => ['summary' => 'Render live HTML from validated DSL revision', 'responses' => ['200' => ['description' => 'HTML']]]],
                '/?op=config' => ['get' => ['summary' => 'Read active validated page DSL JSON', 'responses' => ['200' => ['description' => 'JSON']]]],
                '/?op=openapi' => ['get' => ['summary' => 'OpenAPI 3.1.0 description of active page DSL', 'responses' => ['200' => ['description' => 'JSON']]]],
            ],
        ];
    }

    public static function formatCompactPln(int $netMinor, bool $quoteOnly = false): string
    {
        if ($quoteOnly) {
            return 'Indywidualnie';
        }
        if ($netMinor % 100 === 0) {
            return number_format((int)($netMinor / 100), 0, '.', ' ') . ' PLN';
        }
        return number_format($netMinor / 100, 2, ',', ' ') . ' PLN';
    }

    /**
     * Overlay live offer prices from central api.prototypowanie.pl onto DSL packages.
     * Falls back silently to the validated DSL snapshot when unreachable.
     */
    public static function overlayLiveOffers(array $cfg, ?string $apiBase = null): array
    {
        $base = rtrim($apiBase ?? (string)(getenv('PROTOTYPOWANIE_OFFERS_API_URL') ?: 'https://api.prototypowanie.pl'), '/');
        if ($base === '' || getenv('ONITOK_DISABLE_LIVE_OFFERS') === '1' || !extension_loaded('curl')) {
            return $cfg;
        }
        $target = $base . '/api.php?op=offers/channel&channel=pay-onitok-com';
        $parts = parse_url($target);
        $host = strtolower((string)($parts['host'] ?? ''));
        $isLoop = in_array($host, ['127.0.0.1', 'localhost', '::1'], true);
        if (!$isLoop && ($parts['scheme'] ?? '') !== 'https') {
            return $cfg;
        }
        $ch = curl_init($target);
        if ($ch === false) {
            return $cfg;
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 1,
            CURLOPT_TIMEOUT => 2,
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_PROTOCOLS => $isLoop ? (CURLPROTO_HTTP | CURLPROTO_HTTPS) : CURLPROTO_HTTPS,
            CURLOPT_SSL_VERIFYHOST => $isLoop ? 0 : 2,
            CURLOPT_SSL_VERIFYPEER => !$isLoop,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
        ]);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($code !== 200 || !is_string($resp)) {
            return $cfg;
        }
        $decoded = json_decode($resp, true);
        $plans = is_array($decoded['channel']['plans'] ?? null) ? $decoded['channel']['plans'] : [];
        if ($plans === []) {
            return $cfg;
        }
        $byId = [];
        foreach ($plans as $p) {
            if (is_array($p) && !empty($p['id']) && (!array_key_exists('active', $p) || !empty($p['active']))) {
                $byId[(string)$p['id']] = $p;
            }
        }
        if ($byId === [] || !is_array($cfg['packages'] ?? null)) {
            return $cfg;
        }
        foreach ($cfg['packages'] as $i => $pkg) {
            $pid = (string)($pkg['id'] ?? '');
            if ($pid !== '' && isset($byId[$pid])) {
                $live = $byId[$pid];
                $cfg['packages'][$i]['price'] = self::formatCompactPln((int)($live['net_minor'] ?? 0), !empty($live['quote_only']));
            }
        }
        $cfg['offers_source'] = 'api.prototypowanie.pl';
        return $cfg;
    }
}
