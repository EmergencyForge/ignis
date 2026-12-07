<?php

declare(strict_types=1);

/**
 * assets/components/topbar.php: Leiste über allen eingeloggten Ansichten.
 *
 * Links der Sidebar-Schalter und die Wortmarke (SYSTEM_LOGO, sonst die
 * ignis-Wortmarke in Textfarbe), in der Mitte das Suchfeld (Ctrl+K springt
 * hinein; beim Tippen öffnet palette.js die Palette darunter, gespeist aus
 * GET /api/system/global-search und den Aktionen in data-ignis-actions), rechts das
 * Neu-Menü mit den Schnellaktionen der Navigation, die der Betrachter
 * sehen darf, die Glocke mit einem Punkt für Ungelesenes und der Zahl im
 * aria-label (das Popover lädt shell.js beim ersten Öffnen von GET
 * /inbox/popover, Punkt und Zahl hält notifications.js aktuell) und das Kontomenü mit
 * Darstellungswechsel und Abmelden. Die Menüs sind <details>, damit sie
 * ohne JS funktionieren; shell.js schließt sie bei Klick daneben.
 *
 * Läuft per `require` im Scope des Layouts (oder des Shims navbar.php);
 * lokale Variablen tragen das Präfix `top` (SidebarScopeTest).
 */

use App\Discord\DiscordNotifier;
use App\Helpers\Navigation;
use App\Helpers\Theme;
use App\Security\CsrfProtection;
use App\Support\AccountIdentity;
use App\Support\NavigationCounters;

$topBasePath = defined('BASE_PATH') ? (string) BASE_PATH : '/';
$topLoggedIn = isset($_SESSION['userid']);
// Name, Bild und Dienstgrad oben rechts teilt sich die Kopfleiste mit efOS.
$topIdentity = AccountIdentity::current();
$topUsername = $topIdentity['name'];
$topAvatar = $topIdentity['photo'] !== null
    ? '<img src="' . htmlspecialchars($topIdentity['photo'], ENT_QUOTES) . '" alt="">'
    : htmlspecialchars($topIdentity['initials']);

// Rolle: Name aus der Session; eine Session von vor setRoleDetails() hat
// keinen und bekommt ihn aus den Permissions abgeleitet. Die Farbe kommt
// als Bootstrap-Name und wird auf die Tokens abgebildet.
$topRoleName = $_SESSION['role_name'] ?? null;
if (!is_string($topRoleName) || $topRoleName === '') {
    $topPerms = $_SESSION['permissions'] ?? [];
    $topRoleName = is_array($topPerms) && in_array('full_admin', $topPerms, true) ? 'Admin+' : 'Benutzer';
}
$topRoleColors = [
    'primary'   => 'var(--accent)',
    'secondary' => 'var(--text-3)',
    'success'   => 'var(--ok)',
    'danger'    => 'var(--danger)',
    'warning'   => 'var(--warn)',
    'info'      => 'var(--info)',
    'light'     => 'var(--text-2)',
    'dark'      => 'var(--text-3)',
];
$topRoleColor = $topRoleColors[$_SESSION['role_color'] ?? 'secondary'] ?? 'var(--text-3)';

// Discord-DMs: nur, wenn der Bot läuft und das Konto eine Discord-ID hat.
try {
    $topDiscordDm = $topLoggedIn ? DiscordNotifier::preference((int) $_SESSION['userid']) : null;
} catch (\Throwable) {
    $topDiscordDm = null;
}

// Eigene Daten: dieselben Seiten wie die Dashboard-Karten, nur ohne Umweg übers Dashboard.
$topPlugins = $topLoggedIn && function_exists('app') ? app(\App\Plugins\PluginLoader::class) : null;
$topAkteId  = $topLoggedIn ? \App\Personnel\AccountLink::currentId() : null;
$topOwn = $topLoggedIn ? array_filter([
    $topAkteId !== null && \App\Auth\Gate::allows('personnel.view') ? ['personnel/profile?id=' . $topAkteId, 'Meine Akte', 'id-card'] : null,
    ['me/documents', 'Meine Dokumente', 'file-lines'],
    $topPlugins?->isActive('forms') ? ['me/applications', 'Meine Anträge', 'file-signature'] : null,
    $topPlugins !== null && ($topPlugins->isActive('enotf') || $topPlugins->isActive('firetab')) ? ['me/protocols', 'Meine Protokolle', 'clipboard-list'] : null,
]) : [];

// Weitere Charaktere des Kontos, nur wenn es mehr als einen gibt (App\Auth\Characters).
$topCharacters = $topLoggedIn && \App\Auth\Characters::currentHasSeveral()
    ? \App\Auth\Characters::ofCurrentAccount()
    : [];
$topTheme  = Theme::mode();
$topThemes = [
    'dark'   => ['Dunkel', 'moon'],
    'light'  => ['Hell', 'sun'],
    'system' => ['System', 'circle-half-stroke'],
];

$topModes = [
    'classic' => ['Klassisch', 'table-columns'],
    'auto'    => ['Automatisch', 'wand-magic-sparkles'],
    'desktop' => ['Desktop', 'display'],
    'tablet'  => ['Tablet', 'tablet-screen-button'],
];
$topMode = \App\Support\DeskShell::mode();

// Glocke: ungelesene Benachrichtigungen, derselbe Zähler wie in der
// Sidebar (NavigationCounters::for('inbox'), je Request gecacht).
$topUnread = $topLoggedIn ? (int) (NavigationCounters::for('inbox') ?? 0) : 0;

// Logo: SYSTEM_LOGO, wenn der Betreiber eines hinterlegt hat; sonst Zeichen
// und Schriftzug als Masken (Zeichen im Akzentverlauf, Schriftzug in der
// Textfarbe), so passt es sich beiden Themes an; die alten
// intraRP-Standardlogos zeigen ebenfalls darauf. Die URL kommt escaped aus systemLogoUrl().
$topLogo = systemLogoUrl();
$topLogoIsDefault = systemLogoIsDefault();

$topGroups  = $topLoggedIn ? Navigation::groups() : [];
$topActions = Navigation::quickActions($topGroups);

// Ein Primärknopf je Ansicht. Bringt die Seite einen mit, ist „Neu“
// sekundär. Im Shim (navbar.php) ist der Inhalt noch nicht bekannt.
$topNewStyle = isset($layoutContent) && !str_contains((string) $layoutContent, 'ignis-btn--primary') ? 'primary' : 'secondary';

// Einträge der Palette ohne Server (assets/js/ui/palette.js), als JSON am
// Suchfeld. Die Treffer aus dem Datenbestand kommen von
// GET /api/system/global-search dazu.
$topPalette = Navigation::palette($topGroups);
?>
<header class="ignis-topbar" data-base-path="<?= htmlspecialchars($topBasePath, ENT_QUOTES) ?>">
    <div class="ignis-topbar__identity">
    <button type="button" class="ignis-topbar__toggle" data-ignis-sidebar-toggle aria-expanded="true" aria-label="Navigation ein- oder ausklappen" data-ignis-tooltip="Navigation ein- oder ausklappen ([)" data-placement="bottom">
        <span class="ignis-burger" aria-hidden="true"><span></span><span></span><span></span></span>
    </button>
    <a href="<?= htmlspecialchars($topBasePath . 'index', ENT_QUOTES) ?>" class="ignis-topbar__mark" aria-label="<?= htmlspecialchars((string) SYSTEM_NAME, ENT_QUOTES) ?>">
        <?php if ($topLogoIsDefault): ?>
            <?php // Standardlogo: Zeichen und Schriftzug als Masken statt <img>, damit es den Akzent trägt. ?>
            <span class="ignis-lockup" role="img" aria-label="ignis"><span class="ignis-lockup__mark" style="--logo: url('<?= htmlspecialchars($topBasePath . 'assets/img/ignis-mark.svg', ENT_QUOTES) ?>')"></span><span class="ignis-lockup__word" style="--logo: url('<?= $topLogo ?>')"></span></span>
        <?php else: ?>
            <img src="<?= $topLogo ?>" alt="<?= htmlspecialchars((string) SYSTEM_NAME, ENT_QUOTES) ?>">
        <?php endif; ?>
    </a>
    </div>

    <?php if ($topLoggedIn): ?>
        <?php // Tastenchip „Strg K“, preferences.js schreibt auf dem Mac „⌘K“ daraus. ?>
        <div class="ignis-topbar__search ignis-search" role="search"
            data-endpoint="<?= htmlspecialchars($topBasePath . 'api/system/global-search', ENT_QUOTES) ?>"
            data-ignis-actions="<?= htmlspecialchars((string) json_encode($topPalette, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES) ?>">
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            <input type="search" class="ignis-topbar__search-input" data-ignis-global-search placeholder="Personal, Fahrzeuge, Einsätze" aria-label="Suche" autocomplete="off" aria-autocomplete="list" aria-expanded="false">
            <kbd class="ignis-kbd" aria-hidden="true">Strg K</kbd>
        </div>
    <?php endif; ?>

    <button type="button" class="ignis-btn ignis-btn--ghost ignis-topbar__search-open" data-ignis-search-open aria-label="Suche öffnen"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button>
    <div class="ignis-topbar__actions">

    <?php if ($topActions !== []): ?>
        <details class="ignis-menu ignis-menu--right" data-ignis-menu>
            <summary class="ignis-btn ignis-btn--<?= $topNewStyle ?> ignis-btn--sm ignis-topbar__new"><i class="fa-solid fa-plus" aria-hidden="true"></i> <span class="ignis-topbar__new-label">Neu</span> <i class="fa-solid fa-chevron-down ignis-menu__caret" aria-hidden="true"></i></summary>
            <div class="ignis-menu__panel" role="menu">
                <?php foreach ($topActions as $topAction): ?>
                    <?php if ($topAction['type'] === 'drawer' || $topAction['type'] === 'link'): ?>
                        <?php // drawer: das Formular öffnet neben der Seite (drawer-form.js), ohne JS als Seite. ?>
                        <a href="<?= htmlspecialchars($topAction['target'], ENT_QUOTES) ?>" class="ignis-menu__item" role="menuitem"<?= $topAction['type'] === 'drawer' ? ' data-ignis-drawer' : '' ?>><i class="<?= htmlspecialchars($topAction['icon']) ?>" aria-hidden="true"></i> <?= htmlspecialchars($topAction['label']) ?></a>
                    <?php else: ?>
                        <button type="button" class="ignis-menu__item" role="menuitem"
                            data-quick-action-type="<?= htmlspecialchars($topAction['type'], ENT_QUOTES) ?>"
                            data-quick-action-target="<?= htmlspecialchars($topAction['target'], ENT_QUOTES) ?>"
                            data-quick-action-parent="<?= htmlspecialchars($topAction['parent'], ENT_QUOTES) ?>"><i class="<?= htmlspecialchars($topAction['icon']) ?>" aria-hidden="true"></i> <?= htmlspecialchars($topAction['label']) ?></button>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </details>
    <?php endif; ?>

    <?php if ($topLoggedIn): ?>
        <details class="ignis-menu ignis-menu--right ignis-topbar__bell" data-ignis-menu data-ignis-inbox="<?= htmlspecialchars($topBasePath . 'inbox/popover', ENT_QUOTES) ?>">
            <?php // Ungelesenes zeigt ein Punkt, die Zahl steht im aria-label und am Eintrag der Seitenleiste. ?>
            <summary class="ignis-btn ignis-btn--secondary ignis-btn--icon" aria-label="Posteingang<?= $topUnread > 0 ? ', ' . $topUnread . ' ungelesen' : '' ?>" data-ignis-tooltip="Posteingang" data-placement="bottom">
                <i class="fa-solid fa-bell" aria-hidden="true"></i>
                <span class="ignis-btn__dot notification-poll-badge" data-count="<?= $topUnread ?>"<?= $topUnread > 0 ? '' : ' hidden' ?>></span>
            </summary>
            <div class="ignis-menu__panel ignis-inbox-popover" role="region" aria-label="Posteingang">
                <div class="ignis-inbox-popover__loading" aria-hidden="true"><span class="ignis-skeleton" style="width:50%"></span><span class="ignis-skeleton"></span><span class="ignis-skeleton" style="width:70%"></span></div>
                <noscript><a href="<?= htmlspecialchars($topBasePath . 'inbox', ENT_QUOTES) ?>" class="ignis-menu__item" role="menuitem"><i class="fa-solid fa-inbox" aria-hidden="true"></i> Posteingang öffnen</a></noscript>
            </div>
        </details>

        <details class="ignis-menu ignis-menu--right" data-ignis-menu>
            <summary class="ignis-topbar__user" aria-label="Kontomenü">
                <span class="ignis-topbar__avatar" aria-hidden="true"><?= $topAvatar ?></span>
                <span class="ignis-topbar__username"><?= htmlspecialchars($topUsername) ?></span>
                <i class="fa-solid fa-chevron-down ignis-menu__caret" aria-hidden="true"></i>
            </summary>
            <div class="ignis-menu__panel ignis-menu__panel--account" role="group" aria-label="Konto und Darstellung">
                <div class="ignis-menu__identity">
                    <span class="ignis-topbar__avatar" aria-hidden="true"><?= $topAvatar ?></span>
                    <span class="ignis-menu__identity-text">
                        <span class="ignis-menu__identity-name"><?= htmlspecialchars($topUsername) ?></span>
                        <?php if ($topIdentity['rank'] !== null): ?>
                        <span class="ignis-menu__identity-role"><?= htmlspecialchars($topIdentity['rank']) ?></span>
                        <?php else: ?>
                        <span class="ignis-menu__identity-role"><span class="ignis-menu__role-dot" style="background:<?= $topRoleColor ?>"></span><?= htmlspecialchars($topRoleName) ?></span>
                        <?php endif; ?>
                    </span>
                </div>
                <?php if ($topCharacters !== []): ?>
                    <div class="ignis-menu__sep"></div>
                    <div class="ignis-menu__heading">Charakter</div>
                    <?php foreach ($topCharacters as $topCharacter): ?>
                        <form method="POST" action="<?= htmlspecialchars($topBasePath . 'characters', ENT_QUOTES) ?>" class="ignis-menu__form">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(CsrfProtection::getToken(), ENT_QUOTES) ?>">
                            <input type="hidden" name="user_id" value="<?= (int) $topCharacter['id'] ?>">
                            <button type="submit" class="ignis-menu__item ignis-menu__character<?= $topCharacter['current'] ? ' is-current' : '' ?>" role="menuitemradio" aria-checked="<?= $topCharacter['current'] ? 'true' : 'false' ?>">
                                <span class="ignis-topbar__avatar" aria-hidden="true"><?php if ($topCharacter['photo'] !== null): ?><img src="<?= htmlspecialchars($topCharacter['photo'], ENT_QUOTES) ?>" alt=""><?php else: ?><?= htmlspecialchars($topCharacter['initials']) ?><?php endif; ?></span>
                                <span class="ignis-menu__character-text"><span><?= htmlspecialchars($topCharacter['name']) ?></span><?php if ($topCharacter['subtitle'] !== null): ?><small><?= htmlspecialchars($topCharacter['subtitle']) ?></small><?php endif; ?></span>
                                <?php if ($topCharacter['current']): ?><i class="fa-solid fa-check ignis-menu__check" aria-hidden="true"></i><?php endif; ?>
                            </button>
                        </form>
                    <?php endforeach; ?>
                    <a href="<?= htmlspecialchars($topBasePath . 'characters', ENT_QUOTES) ?>" class="ignis-menu__item" role="menuitem"><i class="fa-solid fa-users" aria-hidden="true"></i> Alle Charaktere</a>
                <?php endif; ?>
                <div class="ignis-menu__sep"></div>
                <div class="ignis-menu__heading">Meine Daten</div>
                <?php foreach ($topOwn as [$topOwnPath, $topOwnLabel, $topOwnIcon]): ?>
                    <a href="<?= htmlspecialchars($topBasePath . $topOwnPath, ENT_QUOTES) ?>" class="ignis-menu__item" role="menuitem"><i class="fa-solid fa-<?= $topOwnIcon ?>" aria-hidden="true"></i> <?= $topOwnLabel ?></a>
                <?php endforeach; ?>
                <div class="ignis-menu__sep"></div>
                <?php // Selten gebraucht, deshalb zugeklappt: oben bleiben Konto und eigene Daten. ?>
                <details class="ignis-menu__sub">
                <summary class="ignis-menu__item"><i class="fa-solid fa-palette" aria-hidden="true"></i> Darstellung <span class="ignis-menu__sub-value"><?= htmlspecialchars(($topThemes[$topTheme][0] ?? '') . ' · ' . ($topModes[$topMode][0] ?? '')) ?></span><i class="fa-solid fa-chevron-down ignis-menu__sub-caret" aria-hidden="true"></i></summary>
                <div class="ignis-menu__heading">Farbschema</div>
                <?php // ProfileController::theme() speichert und leitet hierher zurück; die alte Seite blendet den Wechsel noch selbst über, bevor die neue Antwort ihr eigenes <style> mitbringt. ?>
                <form method="POST" action="<?= htmlspecialchars($topBasePath . 'profile/theme', ENT_QUOTES) ?>" class="ignis-menu__form ignis-theme-options" onsubmit="document.head.insertAdjacentHTML('beforeend','<style>@media (prefers-reduced-motion: no-preference){@view-transition{navigation:auto}}</style>')">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(CsrfProtection::getToken(), ENT_QUOTES) ?>">
                    <?php foreach ($topThemes as $topThemeKey => [$topThemeLabel, $topThemeIcon]): ?>
                        <button type="submit" name="theme" value="<?= $topThemeKey ?>" class="ignis-menu__item<?= $topTheme === $topThemeKey ? ' is-current' : '' ?>" aria-pressed="<?= $topTheme === $topThemeKey ? 'true' : 'false' ?>">
                            <i class="fa-solid fa-<?= $topThemeIcon ?>" aria-hidden="true"></i> <?= htmlspecialchars($topThemeLabel) ?>
                            <?php if ($topTheme === $topThemeKey): ?><i class="fa-solid fa-check ignis-menu__check" aria-hidden="true"></i><?php endif; ?>
                        </button>
                    <?php endforeach; ?>
                </form>
                <div class="ignis-menu__heading">Ansichtsdichte</div>
                <div class="ignis-density" role="group" aria-label="Ansichtsdichte">
                    <button type="button" class="ignis-btn ignis-btn--secondary ignis-btn--sm" data-ignis-density="compact" aria-pressed="true">Kompakt</button>
                    <button type="button" class="ignis-btn ignis-btn--secondary ignis-btn--sm" data-ignis-density="comfortable" aria-pressed="false">Komfortabel</button>
                </div>
                <div class="ignis-menu__heading">Oberfläche</div>
                <?php // Oberfläche des Geräts: die klassische Hülle oder efOS (App\Support\DeskShell, Cookie statt Konto). ?>
                <form method="POST" action="<?= htmlspecialchars($topBasePath . 'profile/ui', ENT_QUOTES) ?>" class="ignis-menu__form ignis-theme-options">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(CsrfProtection::getToken(), ENT_QUOTES) ?>">
                    <?php foreach ($topModes as $topModeKey => [$topModeLabel, $topModeIcon]): ?>
                        <button type="submit" name="ui" value="<?= $topModeKey ?>" class="ignis-menu__item<?= $topMode === $topModeKey ? ' is-current' : '' ?>" aria-pressed="<?= $topMode === $topModeKey ? 'true' : 'false' ?>">
                            <i class="fa-solid fa-<?= $topModeIcon ?>" aria-hidden="true"></i> <?= htmlspecialchars($topModeLabel) ?>
                            <?php if ($topMode === $topModeKey): ?><i class="fa-solid fa-check ignis-menu__check" aria-hidden="true"></i><?php endif; ?>
                        </button>
                    <?php endforeach; ?>
                </form>
                </details>
                <?php if ($topDiscordDm !== null): ?>
                    <div class="ignis-menu__heading">Discord</div>
                    <form method="POST" action="<?= htmlspecialchars($topBasePath . 'profile/discord-dm', ENT_QUOTES) ?>" class="ignis-menu__form">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(CsrfProtection::getToken(), ENT_QUOTES) ?>">
                        <button type="submit" name="discord_dm" value="<?= $topDiscordDm ? '0' : '1' ?>" class="ignis-menu__item<?= $topDiscordDm ? ' is-current' : '' ?>" aria-pressed="<?= $topDiscordDm ? 'true' : 'false' ?>" id="topDiscordDm">
                            <i class="fa-brands fa-discord" aria-hidden="true"></i> Benachrichtigungen per DM
                            <?php if ($topDiscordDm): ?><i class="fa-solid fa-check ignis-menu__check" aria-hidden="true"></i><?php endif; ?>
                        </button>
                    </form>
                <?php endif; ?>
                <div class="ignis-menu__sep"></div>
                <a href="<?= htmlspecialchars($topBasePath . 'logout', ENT_QUOTES) ?>" class="ignis-menu__item" role="menuitem"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i> Abmelden</a>
            </div>
        </details>
    <?php else: ?>
        <a href="<?= htmlspecialchars($topBasePath . 'login', ENT_QUOTES) ?>" class="ignis-btn ignis-btn--sm"><i class="fa-solid fa-arrow-right-to-bracket" aria-hidden="true"></i> Anmelden</a>
    <?php endif; ?>
    </div>
</header>
