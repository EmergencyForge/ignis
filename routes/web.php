<?php

declare(strict_types=1);

/**
 * intraRP: HTML / Web-Routes
 *
 * Wird vom Front-Controller (public/index.php) geladen, nachdem der
 * Container und die Session stehen. Die $router-Variable ist an dieser
 * Stelle bereits instanziiert.
 *
 * ==============================================================================
 * Middleware-Baukasten
 * ==============================================================================
 *
 * Stateless Middlewares (per FQCN-String, vom Container aufgelöst):
 *   - App\Http\Middleware\FiveMCspMiddleware::class   // CSP-Header-Handling
 *
 * Parametrisierte Middlewares (als Instanz übergeben):
 *   - new AuthMiddleware()                            // Hard-Require Login
 *   - new AuthMiddleware('ENOTF_REQUIRE_USER_AUTH')   // nur wenn Flag=true
 *   - new AuthMiddleware('KB_PUBLIC_ACCESS', true)    // Auth AUSSER Flag=true
 *   - new PermissionMiddleware('admin')               // Einzel-Permission
 *   - new PermissionMiddleware(['personnel.edit', 'personnel.admin'])
 *
 * Shortstring-Syntax (ohne Constructor-Args via Container):
 *   'App\\Http\\Middleware\\PermissionMiddleware:personnel.edit'
 *
 * ==============================================================================
 *
 * @var \EmergencyForge\Http\Router $router
 */

use App\Http\Controllers\InboxController;
use App\Http\Controllers\OwnListsController;
use App\Http\Controllers\PersonnelController;
use App\Http\Controllers\PluginAssetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\StorageFileController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\AuthMiddleware;
use App\Http\Middleware\PolicyMiddleware;

// Smoke-Test-Route. Hilft beim Verifizieren, dass die Pipeline steht.
// Kein Auth erforderlich, damit sie auch ohne Login erreichbar ist.
$router->get('/_router/ping', function ($request) {
    return \EmergencyForge\Http\Response::json([
        'success' => true,
        'message' => 'pong',
        'time'    => date('c'),
    ]);
});

// ----------------------------------------------------------------------------
//  Root-Einstiegspunkte: Index, Dashboard, Login, Invite, Logout, OAuth.
//
//  Die Seiten liegen weiterhin als Skripte im Projekt-Root (index.php,
//  login.php, auth/callback.php, ...), sind dort aber nicht mehr per URL
//  erreichbar: Der Webserver liefert nur noch aus public/ aus. Jede Route
//  bindet ihr Skript per require ein. Gibt das Skript eine Response zurück
//  (Redirect, Fehlermeldung), wird sie durchgereicht; sonst hat es sein
//  HTML schon selbst ausgegeben.
//
//  `.php`-Suffixe (`/login.php`, `/invite.php?code=...` aus alten Mails)
//  streift der Front-Controller ab, bevor der Router matcht. Einzige
//  Ausnahme ist `/index.php`, das dort bewusst unangetastet bleibt.
//  Deshalb steht es hier ausdrücklich mit drin.
// ----------------------------------------------------------------------------

$rootScript = static function (string $file): \Closure {
    $path = dirname(__DIR__) . '/' . $file;
    return static function () use ($path): \EmergencyForge\Http\Response {
        $result = require $path;
        return $result instanceof \EmergencyForge\Http\Response ? $result : \EmergencyForge\Http\Response::empty();
    };
};

$rootIndex = $rootScript('index.php');
$router->get('/',          $rootIndex);
$router->get('/index',     $rootIndex);
$router->get('/index.php', $rootIndex);
$router->get('/dashboard', $rootScript('dashboard.php'));
$router->get('/desk/widgets', $rootScript('desk-widgets.php'));
$router->match(['GET', 'POST'], '/login', $rootScript('login.php'));
$router->get('/invite',        $rootScript('invite.php'));
$router->get('/logout',        $rootScript('logout.php'));
$router->get('/auth/discord',  $rootScript('auth/discord.php'));
$router->get('/auth/fabrica', [\App\Http\Controllers\FabricaAuthController::class, 'login']);
$router->get('/auth/fabrica/callback', [\App\Http\Controllers\FabricaAuthController::class, 'callback']);
$router->get('/auth/callback', $rootScript('auth/callback.php'));
$router->get('/auth/tablet', [\App\Http\Controllers\TabletLoginController::class, 'login']);
// Charakterwahl: ohne AuthMiddleware, weil ein Konto mit mehreren
// Charakteren nach der Anmeldung hier erst einen wählt (App\Auth\Characters).
$router->get('/characters', [\App\Http\Controllers\CharacterController::class, 'index']);
$router->post('/characters', [\App\Http\Controllers\CharacterController::class, 'select']);

// ----------------------------------------------------------------------------
//  Benutzer-Modul: UserController + RoleController rufen intern
//  requireAuth() + ensure() auf, Routes brauchen nur AuthMiddleware.
// ----------------------------------------------------------------------------

$userAuth = [new AuthMiddleware()];

$router->get('/users/list',     [UserController::class, 'index'], $userAuth);

// edit.php: GET → edit(), POST (mit ?new=1) → update(), per Dispatcher-Closure
$benutzerEditDispatch = function (\EmergencyForge\Http\Request $request) {
    $controller = app(UserController::class);
    if ($request->method === 'POST' && (string) ($request->post['new'] ?? '') === '1') {
        $controller->update();
    } else {
        $controller->edit();
    }
    return \EmergencyForge\Http\Response::empty();
};
$router->match(['GET', 'POST'], '/users/edit',     $benutzerEditDispatch, $userAuth);

// Löschen und (De-)Aktivieren nur per POST: CsrfMiddleware prüft keine GETs.
$router->post('/users/delete',     [UserController::class, 'destroy'], $userAuth);

$router->get('/users/audit-log',     [UserController::class, 'auditlog'], $userAuth);

$router->match(['GET', 'POST'], '/users/registration-codes',     [UserController::class, 'registrationCodes'], $userAuth);

$router->post('/users/toggle-active',     [UserController::class, 'setActive'], $userAuth);

// Konto mit Mitarbeiter verknüpfen oder lösen (Benutzerbearbeitung und Mitarbeiterprofil)
$router->post('/users/personnel-link',    [UserController::class, 'linkPersonnel'], $userAuth);

// Rollen-Verwaltung
$router->get('/users/roles',           [RoleController::class, 'index'], $userAuth);
$router->get('/users/roles/',          [RoleController::class, 'index'], $userAuth);
$router->get('/users/roles/index',     [RoleController::class, 'index'], $userAuth);

$router->post('/users/roles/create',     [RoleController::class, 'store'], $userAuth);

$router->post('/users/roles/update',     [RoleController::class, 'update'], $userAuth);

$router->post('/users/roles/delete',     [RoleController::class, 'destroy'], $userAuth);

// Anträge: Plugin `forms` (plugins/forms/routes.web.php).

// ----------------------------------------------------------------------------
//  Posteingang (App\Notifications\NotificationManager)
//
//  Nur Anmeldung nötig; welche Typen ein Nutzer sieht, entscheiden die
//  Handler der Typ-Registry. Das Popover füttert die Glocke in der Topbar
//  (assets/js/ui/shell.js), /inbox/{id}/open setzt gelesen und geht zum
//  Ziel des Eintrags. Die alte Seite /notifications leitet hierher.
// ----------------------------------------------------------------------------

$router->get('/inbox',                 [InboxController::class, 'index'],   [new AuthMiddleware()]);
$router->get('/inbox/popover',         [InboxController::class, 'popover'], [new AuthMiddleware()]);
$router->get('/inbox/{id:\d+}/open',   [InboxController::class, 'open'],    [new AuthMiddleware()]);
$router->post('/inbox/read',           [InboxController::class, 'read'],    [new AuthMiddleware()]);
// Dieselben Einträge als Mitteilungen der Desktop-Hülle (efOS), als JSON.
$router->get('/inbox/notifications',   [InboxController::class, 'notifications'], [new AuthMiddleware()]);

// Eigene Dokumente, Anträge und Protokolle: die ganzen Listen hinter
// „Alle anzeigen“ der Dashboard-Karten.
$router->get('/me/documents',    [OwnListsController::class, 'documents'],    [new AuthMiddleware()]);
$router->get('/me/applications', [OwnListsController::class, 'applications'], [new AuthMiddleware()]);
$router->get('/me/protocols',    [OwnListsController::class, 'protocols'],    [new AuthMiddleware()]);

$notifRedirect = static fn (): \EmergencyForge\Http\Response => \EmergencyForge\Http\Response::redirect(BASE_PATH . 'inbox', 301);
foreach (['/notifications', '/notifications/', '/notifications/index', '/notifications/index.php'] as $notifPath) {
    $router->get($notifPath, $notifRedirect);
}

// Fahrtenbuch: Plugin `logbook` (plugins/logbook/routes.web.php).

// Kalender: Plugin `calendar` (plugins/calendar/routes.web.php).

// ----------------------------------------------------------------------------
//  Eigenes Konto
//
//  Darstellungsmodus (dark|light|system) und Discord-DMs an/aus, gepostet
//  aus dem Benutzermenü der Navbar. Braucht nur ein Login, keine Permission.
// ----------------------------------------------------------------------------

$router->post('/profile/theme', [ProfileController::class, 'theme'], [new AuthMiddleware()]);
// Sprache aus APP_LOCALES, gepostet aus dem Kontrollzentrum der Desktop-Hülle.
$router->post('/profile/locale', [ProfileController::class, 'locale'], [new AuthMiddleware()]);
$router->post('/profile/discord-dm', [ProfileController::class, 'discordDm'], [new AuthMiddleware()]);
// Oberfläche dieses Geräts (klassisch oder Desktop-Hülle), ebenfalls aus dem Benutzermenü.
$router->post('/profile/ui', [ProfileController::class, 'ui'], [new AuthMiddleware()]);

// ----------------------------------------------------------------------------
//  Mitarbeiter-Modul
//
//  Das Mitarbeiter-Modul hat 7 URL-Entry-Points. profile.php hat einen
//  POST-Dispatcher mit `$_POST['new']`-Feld (1/4/5/6), der je nach Action
//  eine andere Permission braucht. Wir lösen das analog zu Notification
//  mit einem Router-Closure + inline Gate::authorize().
//
//  Inline-Edit / PFP-Upload / Quali-Modal laufen über `/api/personnel/*`
//  (nicht durch dieses Modul) und sind nicht Teil dieser Registrierung.
// ----------------------------------------------------------------------------

$mitarbeiterListAuth    = [new AuthMiddleware(), new PolicyMiddleware('personnel.viewList')];
$mitarbeiterViewAuth    = [new AuthMiddleware(), new PolicyMiddleware('personnel.view')];
$mitarbeiterCreateAuth  = [new AuthMiddleware(), new PolicyMiddleware('personnel.create')];
$mitarbeiterDeleteAuth  = [new AuthMiddleware(), new PolicyMiddleware('personnel.delete')];
$mitarbeiterDocsAuth    = [new AuthMiddleware(), new PolicyMiddleware('personnel.manageDocs')];
$mitarbeiterCommentAuth = [new AuthMiddleware(), new PolicyMiddleware('personnel.deleteComments')];

$router->get('/personnel/list',     [PersonnelController::class, 'index'], $mitarbeiterListAuth);

// Aktionsleiste der Liste: Export braucht nur das Listenrecht, Dienstgrad
// und Archiv dasselbe Recht wie die Akte (personnel.update).
$mitarbeiterUpdateAuth = [new AuthMiddleware(), new PolicyMiddleware('personnel.update')];
$router->post('/personnel/bulk/export',  [PersonnelController::class, 'bulkExport'],  $mitarbeiterListAuth);
$router->post('/personnel/bulk/rank',    [PersonnelController::class, 'bulkRank'],    $mitarbeiterUpdateAuth);
$router->post('/personnel/bulk/archive', [PersonnelController::class, 'bulkArchive'], $mitarbeiterUpdateAuth);

$router->get('/personnel/profile',     [PersonnelController::class, 'show'], $mitarbeiterViewAuth);

// Profile POST-Dispatcher anhand $_POST['new']
// 1=Update / 4=Fachdienste / 5=Notiz → mitarbeiter.update
// 6=Dokument erstellen → mitarbeiter.manageDocs
$mitarbeiterProfileDispatch = function (\EmergencyForge\Http\Request $request) {
    $controller = app(PersonnelController::class);
    $action     = (string) ($request->post['new'] ?? '');

    switch ($action) {
        case '1':
            \App\Auth\Gate::authorize('personnel.update');
            $controller->update();
            break;
        case '4':
            \App\Auth\Gate::authorize('personnel.update');
            $controller->updateFachdienste();
            break;
        case '5':
            \App\Auth\Gate::authorize('personnel.update');
            $controller->addNote();
            break;
        case '6':
            \App\Auth\Gate::authorize('personnel.manageDocs');
            $controller->createDocument();
            break;
        default:
            \App\Auth\Gate::authorize('personnel.view');
            $controller->show();
    }
    return \EmergencyForge\Http\Response::empty();
};

$router->post('/personnel/profile',     $mitarbeiterProfileDispatch, [new AuthMiddleware()]);

// Anlage-Formular: Seite oder Fragment im Drawer (drawer-form.js); store()
// ist ein normaler Formular-Post mit Redirect.
$router->get('/personnel/create',      [PersonnelController::class, 'create'], $mitarbeiterCreateAuth);
$router->post('/personnel/create',     [PersonnelController::class, 'store'], $mitarbeiterCreateAuth);

// Löschen nur per POST: CsrfMiddleware prüft keine GETs, ein eingebettetes
// `<img src=".../personnel/delete?id=…">` hätte sonst gelöscht.
$router->post('/personnel/delete',     [PersonnelController::class, 'destroy'], $mitarbeiterDeleteAuth);

// Dokument-View (GET, zeigt Dokumenten-Details), dokument-delete (POST mit CSRF)
$router->get('/personnel/document-view',     [PersonnelController::class, 'showDocument'], [new AuthMiddleware()]);
// Legacy-Alias: alte Notification-Rows + Personal-Log-Eintraege verlinken
// auf "assets/functions/docredir.php?docid=…", die Datei existiert nicht
// mehr. Public/index.php strippt das .php-Suffix per 301 ab, weshalb die
// Route hier OHNE .php registriert ist; sie leitet dann auf den modernen
// Dokument-Viewer um.
$router->match(['GET', 'HEAD'], '/assets/functions/docredir', function (\EmergencyForge\Http\Request $request): \EmergencyForge\Http\Response {
    $docid = (string) ($request->query['docid'] ?? '');
    $base  = defined('BASE_PATH') ? (string) BASE_PATH : '/';
    $url   = $base . 'personnel/document-view' . ($docid !== '' ? '?docid=' . rawurlencode($docid) : '');
    return \EmergencyForge\Http\Response::redirect($url, 308);
});

$router->post('/personnel/document-delete',     [PersonnelController::class, 'deleteDocument'], $mitarbeiterDocsAuth);

// Comment-Delete: POST mit CSRF-Token, aus demselben Grund wie oben.
$router->post('/personnel/comment-delete',     [PersonnelController::class, 'deleteComment'], $mitarbeiterCommentAuth);

// ----------------------------------------------------------------------------
//  Settings-Modul
//
//  Alle Settings-Controller rufen intern `requireAuth()` + `ensureAdmin()`
//  auf, deshalb hier nur AuthMiddleware als äußeres Gate. Redirects auf
//  `/index.php` bei fehlender Permission liefert der Controller.
//
//  3 Legacy-API-Endpoints (defects-handler, departments-sort, regenerate-
//  api-key) sind 308-Redirects auf ihre `/api/...`-Router-Routes. Die JS-
//  Callsites nutzen noch die Legacy-URLs, der 308 bewahrt Method + Body.
// ----------------------------------------------------------------------------

$settingsAuth = [new AuthMiddleware()];

// Übersicht: bündelt die placement=settings-Gruppen aus config/navigation.php
// als Kacheln; /settings ist ein Alias für /settings/index.
$router->get('/settings/index', [\App\Http\Controllers\Settings\SettingsController::class, 'index'], $settingsAuth);
$router->get('/settings',       [\App\Http\Controllers\Settings\SettingsController::class, 'index'], $settingsAuth);

// Antragstypen: Plugin `forms` (plugins/forms/routes.web.php).

// Dashboard-Settings
$router->get('/settings/dashboard/index',      [\App\Http\Controllers\Settings\DashboardController::class, 'index'], $settingsAuth);
$router->post('/settings/dashboard/categories/create',     [\App\Http\Controllers\Settings\DashboardController::class, 'categoryStore'],   $settingsAuth);
$router->post('/settings/dashboard/categories/update',     [\App\Http\Controllers\Settings\DashboardController::class, 'categoryUpdate'],  $settingsAuth);
$router->post('/settings/dashboard/categories/delete',     [\App\Http\Controllers\Settings\DashboardController::class, 'categoryDestroy'], $settingsAuth);
$router->post('/settings/dashboard/tiles/create',     [\App\Http\Controllers\Settings\DashboardController::class, 'tileStore'],   $settingsAuth);
$router->post('/settings/dashboard/tiles/update',     [\App\Http\Controllers\Settings\DashboardController::class, 'tileUpdate'],  $settingsAuth);
$router->post('/settings/dashboard/tiles/delete',     [\App\Http\Controllers\Settings\DashboardController::class, 'tileDestroy'], $settingsAuth);

// Documents-Settings
// Vorlagen des Dokumenten-Editors (emergencyforge/editor).
$router->get(
    '/settings/documents/editor-templates',
    [\App\Http\Controllers\Settings\EditorTemplateController::class, 'index'],
    $settingsAuth,
);
$router->get(
    '/settings/documents/editor-templates/create',
    [\App\Http\Controllers\Settings\EditorTemplateController::class, 'createView'],
    $settingsAuth,
);
$router->post(
    '/settings/documents/editor-templates/create',
    [\App\Http\Controllers\Settings\EditorTemplateController::class, 'store'],
    [new AuthMiddleware()],
);
$router->get(
    '/settings/documents/editor-templates/{id:\d+}',
    [\App\Http\Controllers\Settings\EditorTemplateController::class, 'editView'],
    $settingsAuth,
);
$router->post(
    '/settings/documents/editor-templates/{id:\d+}',
    [\App\Http\Controllers\Settings\EditorTemplateController::class, 'update'],
    [new AuthMiddleware()],
);
$router->post(
    '/settings/documents/editor-templates/{id:\d+}/deactivate',
    [\App\Http\Controllers\Settings\EditorTemplateController::class, 'deactivate'],
    [new AuthMiddleware()],
);
$router->post(
    '/settings/documents/editor-templates/images',
    [\App\Http\Controllers\Settings\EditorTemplateController::class, 'uploadImage'],
    [new AuthMiddleware()],
);

// Briefbögen: Ränder, Kopf- und Fußzeilen, die mehrere Vorlagen teilen.
$router->get(
    '/settings/documents/letterheads',
    [\App\Http\Controllers\Settings\LetterheadController::class, 'index'],
    $settingsAuth,
);
$router->get(
    '/settings/documents/letterheads/create',
    [\App\Http\Controllers\Settings\LetterheadController::class, 'createView'],
    $settingsAuth,
);
$router->post(
    '/settings/documents/letterheads/create',
    [\App\Http\Controllers\Settings\LetterheadController::class, 'store'],
    [new AuthMiddleware()],
);
$router->get(
    '/settings/documents/letterheads/{id:\d+}',
    [\App\Http\Controllers\Settings\LetterheadController::class, 'editView'],
    $settingsAuth,
);
$router->post(
    '/settings/documents/letterheads/{id:\d+}',
    [\App\Http\Controllers\Settings\LetterheadController::class, 'update'],
    [new AuthMiddleware()],
);
$router->post(
    '/settings/documents/letterheads/{id:\d+}/delete',
    [\App\Http\Controllers\Settings\LetterheadController::class, 'destroy'],
    [new AuthMiddleware()],
);

// Dokumente aus dem Editor. Anlegen haengt am Mitarbeiter, alles Weitere
// am Dokument selbst.
$router->post(
    '/personnel/{id:\d+}/documents',
    [\App\Http\Controllers\EditorDocumentController::class, 'create'],
    [new AuthMiddleware()],
);
$router->get(
    '/documents/{id:\d+}',
    [\App\Http\Controllers\EditorDocumentController::class, 'show'],
    [new AuthMiddleware()],
);
$router->get(
    '/documents/{id:\d+}/edit',
    [\App\Http\Controllers\EditorDocumentController::class, 'editView'],
    [new AuthMiddleware()],
);
$router->post(
    '/documents/{id:\d+}/save',
    [\App\Http\Controllers\EditorDocumentController::class, 'save'],
    [new AuthMiddleware()],
);
$router->post(
    '/documents/{id:\d+}/upgrade',
    [\App\Http\Controllers\EditorDocumentController::class, 'upgrade'],
    [new AuthMiddleware()],
);
$router->post(
    '/documents/{id:\d+}/issue',
    [\App\Http\Controllers\EditorDocumentController::class, 'issue'],
    [new AuthMiddleware()],
);
$router->get(
    '/documents/{id:\d+}/pdf',
    [\App\Http\Controllers\EditorDocumentController::class, 'pdf'],
    [new AuthMiddleware()],
);
$router->post(
    '/documents/{id:\d+}/revoke',
    [\App\Http\Controllers\EditorDocumentController::class, 'revoke'],
    [new AuthMiddleware()],
);
$router->post(
    '/documents/{id:\d+}/delete',
    [\App\Http\Controllers\EditorDocumentController::class, 'destroy'],
    [new AuthMiddleware()],
);
$router->post(
    '/personnel/{id:\d+}/documents/upload',
    [\App\Http\Controllers\EditorDocumentController::class, 'upload'],
    [new AuthMiddleware()],
);

// Echtheitsprüfung von Urkunden, öffentlich.
$router->get('/verify', [\App\Http\Controllers\VerifyController::class, 'show']);
$router->get('/verify/pdf', [\App\Http\Controllers\VerifyController::class, 'pdf']);

// Fahrzeuge-Settings (Fahrzeuge + Beladelisten + Defekte)
$router->get('/settings/vehicles/vehicles/index',     [\App\Http\Controllers\Settings\FahrzeugeController::class, 'index'],   $settingsAuth);
// Anlage-Formulare (Fahrzeug, Mangel): Seite oder Fragment im Drawer (drawer-form.js)
$router->get('/settings/vehicles/vehicles/create',      [\App\Http\Controllers\Settings\FahrzeugeController::class, 'create'],  $settingsAuth);
$router->post('/settings/vehicles/vehicles/create',     [\App\Http\Controllers\Settings\FahrzeugeController::class, 'store'],   $settingsAuth);
$router->get('/settings/vehicles/defects/create',       [\App\Http\Controllers\Settings\FahrzeugeController::class, 'defektCreate'], $settingsAuth);
$router->post('/settings/vehicles/defects/create',      [\App\Http\Controllers\Settings\FahrzeugeController::class, 'defektStore'],  $settingsAuth);
$router->post('/settings/vehicles/vehicles/update',     [\App\Http\Controllers\Settings\FahrzeugeController::class, 'update'],  $settingsAuth);
// Arbeitsbereich der Liste (assets/js/ui/workbench.js): Vorschau und
// Bearbeiten-Formular je Zeile, Sammelaktionen der Aktionsleiste mit
// CSRF-Token; Löschen nimmt ein `id` oder `ids[]`. Die Rechte prüft der
// Controller wie bei Liste und Einzelaktion (vehicle.view / vehicle.manage).
$router->get('/settings/vehicles/vehicles/{id:\d+}/preview', [\App\Http\Controllers\Settings\FahrzeugeController::class, 'preview'], $settingsAuth);
$router->get('/settings/vehicles/vehicles/{id:\d+}/edit',    [\App\Http\Controllers\Settings\FahrzeugeController::class, 'edit'],    $settingsAuth);
// Fahrzeugseite (Detailmuster): Ziel von „Öffnen" in der Vorschau, Enter auf der Zeile und der Suche.
$router->get('/settings/vehicles/vehicles/{id:\d+}',         [\App\Http\Controllers\Settings\FahrzeugeController::class, 'show'],    $settingsAuth);
$router->post('/settings/vehicles/vehicles/status',     [\App\Http\Controllers\Settings\FahrzeugeController::class, 'bulkStatus'], [new AuthMiddleware()]);
$router->post('/settings/vehicles/vehicles/emd-status', [\App\Http\Controllers\Settings\FahrzeugeController::class, 'bulkEmdStatus'], [new AuthMiddleware()]);
$router->post('/settings/vehicles/vehicles/readiness',  [\App\Http\Controllers\Settings\FahrzeugeController::class, 'bulkReadiness'], [new AuthMiddleware()]);
$router->post('/settings/vehicles/vehicles/{id:\d+}/readiness', [\App\Http\Controllers\Settings\FahrzeugeController::class, 'readiness'], [new AuthMiddleware()]);
$router->post('/settings/vehicles/vehicles/delete',     [\App\Http\Controllers\Settings\FahrzeugeController::class, 'destroy'],    [new AuthMiddleware()]);
$router->get('/settings/vehicles/vehload/index',     [\App\Http\Controllers\Settings\FahrzeugeController::class, 'beladelistenIndex'], $settingsAuth);
$router->get('/settings/vehicles/defects/index',     [\App\Http\Controllers\Settings\FahrzeugeController::class, 'defekteIndex'], $settingsAuth);
// Legacy-Alias: alte Notification-Rows verlinken auf die ".../index.php"-Variante.
// Public/index.php's Auto-Clean-Logik laesst Pfade die auf "index.php" enden
// als Ausnahme durch (sonst gaebe es Redirect-Loops bei der Frontcontroller-
// Datei selbst), deshalb braucht's hier einen expliziten Alias.
$router->get('/settings/vehicles/defects/index.php', [\App\Http\Controllers\Settings\FahrzeugeController::class, 'defekteIndex'], $settingsAuth);

// Federation-Settings
$router->get('/settings/federation/index',      [\App\Http\Controllers\Settings\FederationController::class, 'index'], $settingsAuth);
$router->post('/settings/federation/index',     [\App\Http\Controllers\Settings\FederationController::class, 'index'], $settingsAuth);

// Personal-Settings (Dienstgrade, 3x Qualifikationen, Titel)
$router->get('/settings/personnel/ranks/index',     [\App\Http\Controllers\Settings\PersonalController::class, 'dienstgradeIndex'], $settingsAuth);
$router->post('/settings/personnel/ranks/create',     [\App\Http\Controllers\Settings\PersonalController::class, 'dienstgradStore'],  $settingsAuth);
$router->post('/settings/personnel/ranks/update',     [\App\Http\Controllers\Settings\PersonalController::class, 'dienstgradUpdate'], $settingsAuth);
$router->post('/settings/personnel/ranks/delete',     [\App\Http\Controllers\Settings\PersonalController::class, 'dienstgradDelete'], $settingsAuth);

$router->get('/settings/personnel/fdskills/index',     [\App\Http\Controllers\Settings\PersonalController::class, 'fwQualiIndex'], $settingsAuth);
$router->post('/settings/personnel/fdskills/create',     [\App\Http\Controllers\Settings\PersonalController::class, 'fwQualiStore'],  $settingsAuth);
$router->post('/settings/personnel/fdskills/update',     [\App\Http\Controllers\Settings\PersonalController::class, 'fwQualiUpdate'], $settingsAuth);
$router->post('/settings/personnel/fdskills/delete',     [\App\Http\Controllers\Settings\PersonalController::class, 'fwQualiDelete'], $settingsAuth);

$router->get('/settings/personnel/ambskills/index',     [\App\Http\Controllers\Settings\PersonalController::class, 'rdQualiIndex'], $settingsAuth);
$router->post('/settings/personnel/ambskills/create',     [\App\Http\Controllers\Settings\PersonalController::class, 'rdQualiStore'],  $settingsAuth);
$router->post('/settings/personnel/ambskills/update',     [\App\Http\Controllers\Settings\PersonalController::class, 'rdQualiUpdate'], $settingsAuth);
$router->post('/settings/personnel/ambskills/delete',     [\App\Http\Controllers\Settings\PersonalController::class, 'rdQualiDelete'], $settingsAuth);

$router->get('/settings/personnel/specialties/index',     [\App\Http\Controllers\Settings\PersonalController::class, 'fdQualiIndex'], $settingsAuth);
$router->post('/settings/personnel/specialties/create',     [\App\Http\Controllers\Settings\PersonalController::class, 'fdQualiStore'],  $settingsAuth);
$router->post('/settings/personnel/specialties/update',     [\App\Http\Controllers\Settings\PersonalController::class, 'fdQualiUpdate'], $settingsAuth);
$router->post('/settings/personnel/specialties/delete',     [\App\Http\Controllers\Settings\PersonalController::class, 'fdQualiDelete'], $settingsAuth);

$router->get('/settings/personnel/titles/index',     [\App\Http\Controllers\Settings\PersonalController::class, 'titelIndex'], $settingsAuth);
$router->post('/settings/personnel/titles/create',     [\App\Http\Controllers\Settings\PersonalController::class, 'titelStore'],  $settingsAuth);
$router->post('/settings/personnel/titles/update',     [\App\Http\Controllers\Settings\PersonalController::class, 'titelUpdate'], $settingsAuth);
$router->post('/settings/personnel/titles/delete',     [\App\Http\Controllers\Settings\PersonalController::class, 'titelDelete'], $settingsAuth);

// System-Settings
$router->get('/settings/system/index',        [\App\Http\Controllers\Settings\SystemController::class, 'index'],       $settingsAuth);
$router->get('/settings/system/updater',      [\App\Http\Controllers\Settings\SystemController::class, 'updater'],     $settingsAuth);
$router->post('/settings/system/updater',     [\App\Http\Controllers\Settings\SystemController::class, 'updater'],     $settingsAuth);
$router->get('/settings/system/config',       [\App\Http\Controllers\Settings\SystemController::class, 'config'],      $settingsAuth);
$router->post('/settings/system/config',      [\App\Http\Controllers\Settings\SystemController::class, 'config'],      $settingsAuth);
$router->get('/settings/system/performance', [\App\Http\Controllers\Settings\SystemController::class, 'performance'], $settingsAuth);
$router->get('/settings/system/telemetry',      [\App\Http\Controllers\Settings\SystemController::class, 'telemetry'],   $settingsAuth);
$router->post('/settings/system/telemetry',     [\App\Http\Controllers\Settings\SystemController::class, 'telemetry'],   $settingsAuth);
$router->get('/settings/system/plugins',        [\App\Http\Controllers\Settings\PluginsController::class, 'index'],      $settingsAuth);
$router->post('/settings/system/plugins',       [\App\Http\Controllers\Settings\PluginsController::class, 'index'],      $settingsAuth);
$router->get('/settings/system/modules',        [\App\Http\Controllers\Settings\ModulesController::class, 'index'],      $settingsAuth);
$router->post('/settings/system/modules',       [\App\Http\Controllers\Settings\ModulesController::class, 'save'],       $settingsAuth);
$router->get('/settings/system/discord',        [\App\Http\Controllers\Settings\DiscordBotController::class, 'index'],   $settingsAuth);
$router->post('/settings/system/discord',       [\App\Http\Controllers\Settings\DiscordBotController::class, 'save'],    $settingsAuth);
$router->post('/settings/system/discord/test',  [\App\Http\Controllers\Settings\DiscordBotController::class, 'test'],    $settingsAuth);
$router->get('/settings/system/design',         [\App\Http\Controllers\Settings\DesignController::class, 'index'],       $settingsAuth);
$router->post('/settings/system/design/css',    [\App\Http\Controllers\Settings\DesignController::class, 'saveCss'],     $settingsAuth);
$router->post('/settings/system/design/styles', [\App\Http\Controllers\Settings\DesignController::class, 'saveStyles'],  $settingsAuth);
$router->post('/settings/system/design/js',     [\App\Http\Controllers\Settings\DesignController::class, 'saveJs'],      $settingsAuth);
// No login: the login page loads the custom CSS too. Files are named by their hash.
$router->get('/theme/{file}',                   [\App\Http\Controllers\Settings\DesignController::class, 'file']);
// POST: Wiederholen und Löschen fehlgeschlagener Jobs (logs-app.js)
$router->match(['GET', 'POST'], '/settings/system/logs', [\App\Http\Controllers\Settings\LogsController::class, 'index'], $settingsAuth);

// Cron-Verwaltung
$router->get('/settings/system/cron',          [\App\Http\Controllers\Settings\CronController::class, 'index'],   $settingsAuth);
$router->get('/settings/system/cron/history',  [\App\Http\Controllers\Settings\CronController::class, 'history'], $settingsAuth);
$router->post('/settings/system/cron/toggle',  [\App\Http\Controllers\Settings\CronController::class, 'toggle'],  $settingsAuth);
$router->post('/settings/system/cron/run',     [\App\Http\Controllers\Settings\CronController::class, 'runNow'],  $settingsAuth);
$router->post('/settings/system/cron/delete',  [\App\Http\Controllers\Settings\CronController::class, 'delete'],  $settingsAuth);
$router->post('/settings/system/cron/create',  [\App\Http\Controllers\Settings\CronController::class, 'store'],   $settingsAuth);

// ----------------------------------------------------------------------------
//  Legacy-API-URLs → 308 auf die Router-Routen
//
//  Die Pfade unter assets/functions/ waren früher kleine PHP-Skripte, die
//  denselben 308 gesetzt haben; die Dateien sind weg, weil assets/ nicht
//  mehr im Docroot liegt. 308 bewahrt Methode und Body, damit alte
//  JS-POSTs ohne Änderung durchkommen. Alle Pfade stehen ohne `.php`,
//  weil der Front-Controller das Suffix vor dem Routing abstreift.
// ----------------------------------------------------------------------------

$legacyApiRedirect = function (string $target): \Closure {
    return function (\EmergencyForge\Http\Request $request) use ($target): \EmergencyForge\Http\Response {
        $qs   = $request->server['QUERY_STRING'] ?? '';
        $base = defined('BASE_PATH') ? (string) BASE_PATH : '/';
        $url  = rtrim($base, '/') . $target . ($qs !== '' ? '?' . $qs : '');
        return \EmergencyForge\Http\Response::redirect($url, 308);
    };
};
$legacyApiPaths = [
    '/settings/vehicles/defects/handler'         => '/api/vehicles/defects-handler',
    '/settings/vehicles/vehload/beladung_handler' => '/api/vehicles/vehload-handler',
    '/settings/system/regenerate-api-key'        => '/api/system/regenerate-api-key',
    '/assets/functions/checkdienstnr2'           => '/api/personnel/check-service-number',
    '/assets/functions/checkdnr'                 => '/api/personnel/check-service-number-legacy',
    '/assets/functions/system/global-search-api' => '/api/system/global-search',
    '/assets/functions/system/performance-api'   => '/api/system/performance',
    '/assets/functions/system/theme-api'         => '/api/system/theme',
];
foreach ($legacyApiPaths as $legacyPath => $target) {
    $router->match(['GET', 'POST', 'DELETE'], $legacyPath, $legacyApiRedirect($target));
}

// ----------------------------------------------------------------------------
//  Statische Dateien außerhalb des Docroots
//
//  Plugin-Assets und Uploads liegen nicht unter public/. Diese Routen
//  liefern sie mit Endungs-Allowlist und realpath-Prüfung aus; die
//  Details stehen in den Controllern. Keine Auth, wie zuvor beim
//  direkten Zugriff durch den Webserver.
// ----------------------------------------------------------------------------

$router->get('/plugins/{id:[a-z0-9_-]+}/assets/{path:.+}', [PluginAssetController::class, 'serve']);
$router->get('/storage/{area:[a-z-]+}/{file:[^/]+}',       [StorageFileController::class, 'serve']);

/*
 * BEISPIEL: Benutzer-Modul mit Policy-basierter Autorisierung
 *
 * $router->group('/users', [new AuthMiddleware()], function ($r) {
 *     // Liste: klassen-level Ability, kein Ziel-Objekt
 *     $r->get('/',
 *         [\App\Http\Controllers\UserController::class, 'index'],
 *         [new PolicyMiddleware('user.viewList')]
 *     );
 *
 *     // Edit: mit Route-Parameter als Resource
 *     $r->post('/{id:\d+}',
 *         [\App\Http\Controllers\UserController::class, 'update'],
 *         [new PolicyMiddleware('user.update', resourceParam: 'id')]
 *     );
 * });
 *
 * BEISPIEL: Wissensdatenbank (public wenn KB_PUBLIC_ACCESS=true)
 *
 * $router->get('/lexicon/{slug}',
 *     [\App\Http\Controllers\KnowledgebaseController::class, 'show'],
 *     [new AuthMiddleware('KB_PUBLIC_ACCESS', invert: true)]
 * );
 *
 * Für einfache Permission-Checks ohne Policy-Kontext reicht weiterhin
 * der schlankere PermissionMiddleware, z.B. für Admin-only Endpoints ohne
 * Resource-Bezug. PolicyMiddleware ist der richtige Griff, sobald die
 * Entscheidung vom Ziel-Objekt abhängt (Priority-Vergleich, Ownership etc.).
 */
