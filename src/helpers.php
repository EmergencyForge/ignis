<?php

/**
 * intraRP: Globale Helper-Funktionen
 *
 * Wird via composer "files"-autoload bei jedem Request automatisch geladen.
 */

declare(strict_types=1);

use Psr\Container\ContainerInterface;

if (!function_exists('app')) {
    /**
     * Service-Container-Accessor.
     *
     *     app()                   → Container-Instanz
     *     app(SomeClass::class)   → aufgelöste Instanz
     *
     * Wirft \RuntimeException, falls der Container vor Bootstrap aufgerufen
     * wird (passiert nur, wenn assets/config/config.php nicht durchlief).
     *
     * @template T of object
     * @param class-string<T>|null $abstract
     * @return ($abstract is null ? ContainerInterface : T)
     */
    function app(?string $abstract = null)
    {
        $container = $GLOBALS['app_container'] ?? null;
        if (!$container instanceof ContainerInterface) {
            throw new \RuntimeException(
                'Service container not initialized. '
                . 'Stelle sicher, dass assets/config/config.php geladen wurde.'
            );
        }
        if ($abstract === null) {
            return $container;
        }
        return $container->get($abstract);
    }
}

if (!function_exists('asset')) {
    /**
     * Baut eine Asset-URL mit automatischem Cache-Buster-Query.
     *
     * Hängt `?v=<mtime>` an, damit Browser nach einem Deploy die neue
     * Datei ziehen, ohne dass der User manuell einen Hard-Reload machen
     * muss. Existiert die Datei nicht, entfällt der Query-String.
     *
     *     asset('public/assets/dist/vendor.css')
     *     → /assets/dist/vendor.css?v=1713456789
     *
     * Das Docroot ist public/. Ein führendes `public/` im Pfad fällt
     * deshalb aus der URL heraus; die Datei wird für den Cache-Buster
     * zuerst unter public/ gesucht (dort landen auch die vom Build
     * gespiegelten assets/img, assets/js usw.) und sonst im Projekt-Root
     * (Plugin-Assets, die eine Route ausliefert).
     *
     * BASE_PATH wird vorangestellt, damit Subdirectory-Installs
     * (`/intrarp/abc/…`) automatisch korrekt verlinkt werden.
     */
    function asset(string $path): string
    {
        $relPath = ltrim($path, '/');
        if (str_starts_with($relPath, 'public/')) {
            $relPath = substr($relPath, strlen('public/'));
        }
        $base = defined('BASE_PATH') ? (string) BASE_PATH : '/';
        $root = dirname(__DIR__);

        $version = 0;
        foreach ([$root . '/public/' . $relPath, $root . '/' . $relPath] as $absolute) {
            if (is_file($absolute)) {
                $version = (int) filemtime($absolute);
                break;
            }
        }

        $url = rtrim($base, '/') . '/' . $relPath;
        return $version > 0 ? $url . '?v=' . $version : $url;
    }
}

if (!function_exists('confirm_attr')) {
    /**
     * Baut den Wert eines `onsubmit`/`onclick`-Attributs `return confirm(...)`
     * mit dynamischem Text.
     *
     * Zwei Kontexte, zwei Escapings: json_encode() mit HEX-Flags für den
     * JS-String (Apostroph, Anführungszeichen, spitze Klammern, Kaufmanns-Und),
     * htmlspecialchars() für das Attribut. Nur `htmlspecialchars($name)` in
     * `confirm('...')` reicht nicht: der Browser dekodiert das Attribut, bevor
     * der JS-Parser es sieht, ein Apostroph im Namen bricht den String auf.
     *
     *     <form onsubmit="<?= confirm_attr("Rolle \"$name\" wirklich löschen?") ?>">
     */
    function confirm_attr(string $message): string
    {
        $jsString = json_encode(
            $message,
            JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE
        );
        if ($jsString === false) {
            $jsString = '""';
        }

        return htmlspecialchars('return confirm(' . $jsString . ');', ENT_QUOTES);
    }
}

if (!function_exists('csrf_token')) {
    /**
     * Der CSRF-Token der Sitzung.
     */
    function csrf_token(): string
    {
        return \App\Security\CsrfProtection::getToken();
    }
}

if (!function_exists('t')) {
    /**
     * Text aus lang/<sprache>.json in der aktiven Sprache. Escapt nicht.
     *
     * @param array<string, string|int|float> $params
     */
    function t(string $key, array $params = []): string
    {
        return \App\Localization\Locale::translator()->t($key, $params);
    }
}

if (!function_exists('csrf_field')) {
    /**
     * Das versteckte Feld fuer ein Formular:
     *
     *     <form method="POST" action="...">
     *         <?= csrf_field() ?>
     *
     * Jedes schreibende Formular braucht es, seit CsrfMiddleware global
     * am Router haengt. Ohne kommt die 403-Seite.
     */
    function csrf_field(): string
    {
        return '<input type="hidden" name="csrf_token" value="'
            . htmlspecialchars(csrf_token(), ENT_QUOTES)
            . '">';
    }
}

if (!function_exists('csrf_head')) {
    /**
     * Der Kopfteil des CSRF-Schutzes: der Token als Meta-Tag und der
     * Aufsatz für schreibende fetch()- und XMLHttpRequest-Anfragen.
     *
     * Der Aufsatz steht bewusst inline und nicht in einem Modul: er muss
     * stehen, bevor irgendein Modul das erste Mal fetch() ruft, und die
     * Einstiegspunkte (Admin, Mitarbeiter, eNOTF) haben nicht denselben
     * Import-Baum. Wer den Header selbst setzt, behaelt ihn.
     *
     * Fremde Ziele bekommen den Token nicht, sonst reicht ein fetch()
     * auf eine andere Domain, um ihn dorthin zu tragen.
     */
    function csrf_head(): string
    {
        $token = htmlspecialchars(csrf_token(), ENT_QUOTES);

        return <<<HTML
            <meta name="csrf-token" content="{$token}">
            <script>
            (function () {
                var meta = document.querySelector('meta[name="csrf-token"]');
                if (!meta) { return; }

                var write = /^(POST|PUT|PATCH|DELETE)$/i;
                var original = window.fetch;

                function isSameOrigin(url) {
                    try {
                        return new URL(url, location.href).origin === location.origin;
                    } catch (e) {
                        return false;
                    }
                }

                if (typeof original === 'function') {
                    window.fetch = function (input, init) {
                        var opts = init || {};
                        var method = opts.method || (input && input.method) || 'GET';
                        var url = input && typeof input.url === 'string' ? input.url : String(input);

                        if (write.test(method) && isSameOrigin(url)) {
                            var headers = new Headers(opts.headers || (input && input.headers) || {});
                            if (!headers.has('X-CSRF-Token')) {
                                headers.set('X-CSRF-Token', meta.content);
                            }
                            opts = Object.assign({}, opts, { headers: headers });
                        }

                        return original.call(this, input, opts);
                    };
                }

                if (typeof window.XMLHttpRequest === 'function') {
                    var proto = window.XMLHttpRequest.prototype;
                    var open = proto.open;
                    var send = proto.send;
                    var setHeader = proto.setRequestHeader;
                    var requests = new WeakMap();

                    proto.open = function (method, url) {
                        requests.set(this, { needsToken: write.test(method) && isSameOrigin(url), hasToken: false });
                        return open.apply(this, arguments);
                    };
                    proto.setRequestHeader = function (name, value) {
                        var state = requests.get(this);
                        if (state && String(name).toLowerCase() === 'x-csrf-token') {
                            state.hasToken = true;
                        }
                        return setHeader.apply(this, arguments);
                    };
                    proto.send = function () {
                        var state = requests.get(this);
                        if (state && state.needsToken && !state.hasToken) {
                            setHeader.call(this, 'X-CSRF-Token', meta.content);
                            state.hasToken = true;
                        }
                        return send.apply(this, arguments);
                    };
                }
            })();
            </script>
            HTML;
    }
}

if (!function_exists('ignis_like_prefix')) {
    /**
     * Escaped Nutzereingabe für ein LIKE-Muster: `%`, `_` und `\` werden
     * zu Literalen, damit ein Suchwort wie "%" nicht jede Zeile trifft.
     * Die Wildcards baut der Aufrufer selbst drumherum:
     *
     *     ->where('name', 'LIKE', '%' . ignis_like_prefix($q) . '%')
     *
     * MySQL/MariaDB nehmen `\` als Escape-Zeichen, ohne ESCAPE-Klausel.
     */
    function ignis_like_prefix(string $value): string
    {
        return addcslashes($value, '%_\\');
    }
}

if (!function_exists('ignis_initials')) {
    /**
     * Initialen für den Avatar einer Personenzelle: erster und letzter
     * Namensteil, bei nur einem Wort dessen erste zwei Zeichen. Fotos
     * zeigt die Liste bewusst nicht.
     */
    function ignis_initials(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($parts === []) {
            return '';
        }
        $initials = count($parts) === 1
            ? mb_substr($parts[0], 0, 2)
            : mb_substr($parts[0], 0, 1) . mb_substr($parts[count($parts) - 1], 0, 1);

        return mb_strtoupper($initials);
    }
}

if (!function_exists('ignis_copy_button')) {
    /**
     * Kleiner Kopier-Knopf neben einer Kennung (copy.js aus dem UI-Paket).
     * `$what` nennt die Kennung für Screenreader und Tooltip, z.B. "Dienstnummer".
     * Bei leerem Wert bleibt der Knopf versteckt, die Inline-Bearbeitung der
     * Akte blendet ihn nach dem Speichern ein.
     */
    function ignis_copy_button(string $value, string $what): string
    {
        $label = htmlspecialchars($what . ' kopieren');

        return '<button type="button" class="ignis-btn ignis-btn--ghost ignis-btn--sm ignis-btn--icon" data-ignis-copy="' . htmlspecialchars($value) . '"'
            . ' data-ignis-tooltip="' . $label . '" aria-label="' . $label . '"' . ($value === '' ? ' hidden' : '') . '><i class="fa-solid fa-copy" aria-hidden="true"></i></button>';
    }
}

if (!function_exists('old')) {
    /**
     * Die Eingabe aus dem letzten gescheiterten Formular-Post, damit das
     * Formular nach dem Redirect wieder gefüllt ist:
     *
     *     <input name="title" value="<?= htmlspecialchars((string) old('title')) ?>">
     *
     * Liest den Bag, den FormRequest::validate() bzw. rememberInput() in
     * die Session gelegt hat, einmalig pro Request (One-Shot). Ohne Bag
     * oder ohne das Feld kommt $default.
     */
    function old(string $field, mixed $default = ''): mixed
    {
        return \App\Http\Requests\FormRequest::pullOldInput($field, $default);
    }
}

if (!function_exists('search_base_path')) {
    /**
     * BASE_PATH mit genau einem Schrägstrich am Ende, für die Ziele der
     * Suchquellen (App\Search). Über defined(), damit PHPStan nicht den
     * Fallback aus config.php als festen Wert nimmt.
     */
    function search_base_path(): string
    {
        return rtrim(defined('BASE_PATH') ? (string) constant('BASE_PATH') : '/', '/') . '/';
    }
}

if (!function_exists('systemLogoIsDefault')) {
    /**
     * Ob SYSTEM_LOGO (oder $logo) auf ein mitgeliefertes Logo zeigt: leer,
     * die Wortmarke, Lockup oder Bildmarke, oder eines der alten
     * intraRP-Standardlogos. Topbar und Anmeldung zeigen dann Zeichen und
     * Schriftzug als Masken statt eines <img>.
     */
    function systemLogoIsDefault(?string $logo = null): bool
    {
        $logo = trim($logo ?? (defined('SYSTEM_LOGO') ? (string) SYSTEM_LOGO : ''));
        if ($logo === '') {
            return true;
        }
        return in_array(basename($logo), ['ignis-wordmark.svg', 'ignis-lockup.svg', 'ignis-mark.svg', 'defaultLogo.webp', 'defaultLogo.png'], true);
    }
}

if (!function_exists('systemLogoUrl')) {
    /**
     * URL zu SYSTEM_LOGO (oder $logo) für ein src-Attribut, bereits escaped.
     *
     * Mitgelieferte Logos werden zur Wortmarke: sie trägt ihr Orange fest,
     * Lockup und Bildmarke füllen mit currentColor und wären als <img>
     * schwarz. Relative Pfade laufen über asset(): BASE_PATH davor, sonst
     * zeigen sie unter einem Unterpfad wie /intra/ ins Leere, und ?v= mit
     * dem Dateidatum, damit eine gleichnamig ersetzte Datei nicht aus dem
     * Browser-Cache kommt. http(s):// und // bleiben.
     */
    function systemLogoUrl(?string $logo = null): string
    {
        $logo = trim($logo ?? (defined('SYSTEM_LOGO') ? (string) SYSTEM_LOGO : ''));
        $base = rtrim(defined('BASE_PATH') ? (string) BASE_PATH : '/', '/');
        if (systemLogoIsDefault($logo)) {
            $logo = $base . '/assets/img/ignis-wordmark.svg';
        } elseif (!preg_match('~^(https?:)?//~i', $logo)) {
            $logo = asset($logo);
        }

        return htmlspecialchars($logo, ENT_QUOTES);
    }
}

if (!function_exists('rank_badge_url')) {
    /**
     * URL zum Dienstgradabzeichen (intra_mitarbeiter_dienstgrade.badge),
     * nicht escaped. http(s):// und // bleiben, alles andere läuft über
     * asset(): BASE_PATH davor, auch für Pfade ohne führenden Schrägstrich,
     * die sonst relativ zur aufgerufenen Seite aufgelöst würden.
     */
    function rank_badge_url(?string $badge): ?string
    {
        $badge = trim((string) $badge);
        if ($badge === '') {
            return null;
        }

        return preg_match('~^(https?:)?//~i', $badge) ? $badge : asset($badge);
    }
}

if (!function_exists('env_value')) {
    /**
     * Liest eine Umgebungsvariable aus $_ENV, $_SERVER, getenv().
     *
     * Alle drei, weil SetEnv und FPM-Pool-Einträge bei variables_order ohne E
     * nicht in $_ENV landen. null heißt nirgends gesetzt; ein leerer String
     * ist ein gültiger Wert (leeres DB_PASS).
     */
    function env_value(string $key): ?string
    {
        if (isset($_ENV[$key])) {
            return (string) $_ENV[$key];
        }
        if (isset($_SERVER[$key]) && is_string($_SERVER[$key])) {
            return $_SERVER[$key];
        }
        $value = getenv($key);

        return $value === false ? null : $value;
    }
}

if (!function_exists('mysql_dsn')) {
    /**
     * PDO-DSN aus DB_HOST, DB_PORT und DB_NAME. Für die Verbindungen neben
     * Eloquent (Legacy-$pdo, Container-Fallback, tools/db-migrate.php), die
     * DB_PORT sonst übergehen würden. Capsule und Phinx lesen den Port
     * selbst. Fehlt er oder ist er keine Zahl, gilt 3306.
     */
    function mysql_dsn(string $charset = 'utf8mb4'): string
    {
        $port = (int) env_value('DB_PORT');

        return 'mysql:host=' . (env_value('DB_HOST') ?? 'localhost')
            . ';port=' . ($port > 0 ? $port : 3306)
            . ';dbname=' . (env_value('DB_NAME') ?? '')
            . ';charset=' . $charset;
    }
}
