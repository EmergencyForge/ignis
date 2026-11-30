<?php
require_once __DIR__ . '/assets/config/config.php';

use App\Models\RegistrationCode;
use EmergencyForge\Http\Response;

// Session wird bereits durch config.php gestartet (SessionManager)

if (isset($_SESSION['userid']) && isset($_SESSION['permissions'])) {
    // Check if there's an eNOTF redirect pending
    if (isset($_GET['redirect']) && $_GET['redirect'] === 'enotf' && class_exists(\Plugin\Enotf\Helpers\EnotfUrl::class)) {
        return Response::redirect(\Plugin\Enotf\Helpers\EnotfUrl::page('login'));
    }
    return Response::redirect(BASE_PATH . 'index');
}

// Preserve redirect parameter in session for OAuth flow
if (isset($_GET['redirect']) && $_GET['redirect'] === 'enotf' && class_exists(\Plugin\Enotf\Helpers\EnotfUrl::class)) {
    if (!\App\Session\SessionManager::has('redirect_url')) {
        \App\Session\SessionManager::setRedirectUrl(\Plugin\Enotf\Helpers\EnotfUrl::page('login'));
    }
}

$centralLogin = \App\Auth\FabricaClient::enabled();
$registrationMode = defined('REGISTRATION_MODE') ? REGISTRATION_MODE : 'open';
$error = \App\Session\SessionManager::pullRegistrationError();
$errorTitle = ($_GET['tablet'] ?? '') === 'failed' ? 'Tablet-Anmeldung fehlgeschlagen' : 'Anmeldung fehlgeschlagen';
// Fehler aus dem Code-Formular klappen es wieder auf, damit der Code neu eingegeben werden kann.
$codeOpen = false;
// Discord and Sync forbid framing: in the ef_bridge tablet their button only led to a black frame.
$inGame = \App\Http\FiveMSupport::isCitizenFx();

// Handle code submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['registration_code'])) {
    if ($registrationMode === 'closed') {
        \App\Session\SessionManager::clearRegistrationCode();
        \App\Session\SessionManager::setRegistrationError('Die Registrierung ist gerade geschlossen. Wer schon ein Konto hat, meldet sich wie gewohnt an.');
        return Response::redirect(BASE_PATH . 'login');
    }
    $code = trim($_POST['registration_code']);

    if (!empty($code)) {
        // Verify the code exists, is not used, and not expired
        $codeRecord = RegistrationCode::query()
            ->where('code', $code)
            ->where('is_used', 0)
            ->first(['expires_at']);

        if ($codeRecord) {
            // Ablaufdatum prüfen
            if ($codeRecord->expires_at !== null && $codeRecord->expires_at->isPast()) {
                $errorTitle = 'Einladung abgelaufen';
                $error = 'Dieser Code gilt nicht mehr. Bitte um eine neue Einladung.';
                $codeOpen = true;
            } else {
                \App\Session\SessionManager::setRegistrationCode($code);
                // Redirect to Discord auth
                return Response::redirect(BASE_PATH . ($centralLogin ? 'auth/fabrica' : 'auth/discord'));
            }
        } else {
            $errorTitle = 'Code nicht gefunden';
            $error = 'Den Code gibt es nicht oder er wurde schon benutzt. Prüfe die Schreibweise.';
            $codeOpen = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= \App\Localization\Locale::htmlLang() ?>" class="h-full">

<head>
    <?php
    $SITE_TITLE = 'Login';
    include __DIR__ . '/assets/components/_base/admin/head.php'; ?>
    <?php // Akzentrollen aus SYSTEM_COLOR wie auf allen anderen Seiten (dort über shell.js). ?>
    <script type="module" src="<?= BASE_PATH ?>assets/js/ui/preferences.js"></script>
    <script type="module" src="<?= BASE_PATH ?>assets/js/ui/login-stage.js"></script>
    <?= \App\Support\SiteCode::head() ?>
</head>

<body id="alogin" class="relative" data-ui-skin="core">
    <div class="twplus-login">
        <section class="twplus-login__panel">
            <div class="twplus-login__content">
                <?php require __DIR__ . '/templates/partials/login-brand.php'; ?>
                <?php // Die Wortmarke ist der Kopf der Schale, alles bis zu den Aktionen liegt in der Mulde, der Fuß steht auf dem Rand. ?>
                <div class="twplus-login__well">
                    <h1 id="loginHeader" class="twplus-login__title">Willkommen zurück</h1>
                    <?php if ($inGame): ?>
                        <p class="twplus-login__lead">Im Spiel meldet dich das Tablet selbst an. Klappt das nicht, schließe das Tablet und öffne es erneut.</p>
                    <?php else: ?>
                        <p class="twplus-login__lead">Melde dich an, um in <?= htmlspecialchars((string) SERVER_CITY) ?> weiterzuarbeiten.</p>
                    <?php endif; ?>

                    <?php if ($error): ?>
                        <div class="ignis-alert ignis-alert--danger mb-4" role="alert">
                            <i class="fa-solid fa-exclamation-triangle ignis-alert__icon" aria-hidden="true"></i>
                            <div class="ignis-alert__body"><strong><?= htmlspecialchars($errorTitle) ?></strong><br><?= htmlspecialchars($error) ?></div>
                        </div>
                    <?php endif; ?>

                    <?php // Im Spiel gibt es keine Registrierung: auch das Code-Formular endet bei Discord oder Sync. ?>
                    <?php if (!$inGame): ?>
                    <div class="twplus-login__actions">
                        <a href="<?= BASE_PATH ?><?= $centralLogin ? 'auth/fabrica' : 'auth/discord' ?>" class="ignis-btn ignis-btn--primary ignis-btn--lg block w-full"><?php if ($centralLogin): ?><span aria-hidden="true" style="display:inline-flex;align-self:center;flex-shrink:0;"><?= str_replace('<svg ', '<svg width="28" height="16" ', (string) file_get_contents(__DIR__ . '/assets/img/ef-mark.svg')) ?></span><?php else: ?><i class="fa-brands fa-discord" aria-hidden="true"></i><?php endif; ?> Mit <?= $centralLogin ? 'Sync' : 'Discord' ?> anmelden</a>
                        <?php if ($registrationMode === 'closed' && !$error): ?>
                            <p class="mt-3 text-center text-xs text-secondary-text"><i class="fa-solid fa-lock" aria-hidden="true"></i> Neue Konten sind gerade nicht möglich.</p>
                        <?php elseif ($registrationMode === 'code'): ?>
                            <details class="mt-3"<?= $codeOpen ? ' open' : '' ?>>
                                <summary class="ignis-btn ignis-btn--ghost block w-full"><i class="fa-solid fa-ticket" aria-hidden="true"></i> Neu hier? Einladungscode eingeben</summary>
                                <form method="POST" class="mt-3">
                                    <?= csrf_field() ?>
                                    <div class="relative mb-3">
                                        <label class="ignis-field__label" for="registration_code">Einladungscode</label>
                                        <input type="text" class="ignis-input" id="registration_code" name="registration_code" placeholder="Code aus der Einladung" autocomplete="one-time-code" required<?= $codeOpen ? ' autofocus' : '' ?>>
                                    </div>
                                    <button type="submit" class="ignis-btn ignis-btn--secondary block w-full">Mit Code registrieren</button>
                                </form>
                            </details>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <?php
                // Dieselbe Quelle wie die Versionszeile der Sidebar.
                $loginVersionFile = __DIR__ . '/storage/version.json';
                $loginVersionInfo = is_file($loginVersionFile) ? json_decode((string) file_get_contents($loginVersionFile), true) : null;
                $loginVersion = is_array($loginVersionInfo) && !empty($loginVersionInfo['version']) ? (string) $loginVersionInfo['version'] : null;
                ?>
                <p class="twplus-login__foot">
                    <span>&#305;gn&#305;s<?= $loginVersion !== null ? ' ' . htmlspecialchars($loginVersion) : '' ?> ·</span>
                    <span>EmergencyForge</span>
                </p>
                <?php
                $impressumUrl = defined('LEGAL_IMPRESSUM_URL') ? LEGAL_IMPRESSUM_URL : '';
                $datenschutzUrl = defined('LEGAL_DATENSCHUTZ_URL') ? LEGAL_DATENSCHUTZ_URL : '';
                ?>
                <?php if ($impressumUrl !== '' || $datenschutzUrl !== ''): ?>
                    <p class="mt-2 text-center text-xs">
                        <?php if ($impressumUrl !== ''): ?>
                            <a href="<?= htmlspecialchars($impressumUrl) ?>" target="_blank" class="text-secondary-text">Impressum</a>
                        <?php endif; ?>
                        <?php if ($impressumUrl !== '' && $datenschutzUrl !== ''): ?>
                            <span class="mx-2">|</span>
                        <?php endif; ?>
                        <?php if ($datenschutzUrl !== ''): ?>
                            <a href="<?= htmlspecialchars($datenschutzUrl) ?>" target="_blank" class="text-secondary-text">Datenschutz</a>
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
            </div>
        </section>
        <?php require __DIR__ . '/templates/partials/login-stage.php'; ?>
    </div>

    <?php // Im Tablet von ef_bridge: ohne Sitzung holt die Bridge einen neuen Tablet-Login. ?>
    <script>if (window.parent !== window) window.parent.postMessage({ type: 'ef_tablet_signed_out', failed: new URLSearchParams(location.search).get('tablet') === 'failed' }, '*');</script>
    <?= \App\Support\SiteCode::bodyEnd() ?>
</body>

</html>
