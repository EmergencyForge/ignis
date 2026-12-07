<?php
/**
 * Charakterwahl eines Kontos (CharacterController::index()).
 *
 * @var list<array{id:int,name:string,initials:string,photo:?string,subtitle:?string,role:?string,current:bool}> $characters
 * @var bool        $loggedIn  schon ein Charakter aktiv (Wechsel), sonst direkt nach der Anmeldung
 * @var bool        $stage     efOS: Ruhebildschirm mit Uhr statt Karte
 * @var bool        $touch     Tablet: große Kacheln
 * @var bool        $inGame    im Spiel gibt es kein Abmelden
 * @var string|null $error
 *
 * Markup-Vertrag: characters() im UI-Paket. Jeder Eintrag ist ein eigenes
 * Formular, der Server prüft, dass der Charakter zum Konto gehört.
 */

use App\Security\CsrfProtection;

$e = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
$charsToken = CsrfProtection::getToken();
$charsClass = 'ignis-characters' . ($stage ? ' ignis-characters--stage' : '') . ($touch ? ' ignis-characters--touch' : '');
$charsCount = count($characters);
?>
<!DOCTYPE html>
<html lang="<?= \App\Localization\Locale::htmlLang() ?>" class="h-full">

<head>
    <?php
    $SITE_TITLE = 'Charakter wählen';
    include dirname(__DIR__, 2) . '/assets/components/_base/admin/head.php'; ?>
    <script type="module" src="<?= BASE_PATH ?>assets/js/ui/preferences.js"></script>
    <?= \App\Support\SiteCode::head() ?>
</head>

<body id="characters" data-ui-skin="core">
    <main class="<?= $charsClass ?>">
        <time class="ignis-characters__clock" data-characters-clock><?= $e(date('H:i')) ?></time>
        <p class="ignis-characters__date" data-characters-date></p>
        <h1 class="ignis-characters__title"><?= $touch ? 'Wer nimmt das Tablet?' : 'Mit wem arbeitest du?' ?></h1>
        <p class="ignis-characters__lead">
            <?php if ($charsCount > 1): ?>
                Zu deinem Konto gehören <?= $charsCount ?> Charaktere. Rechte, Personalakte und Postfach hängen am Charakter, den du wählst.
            <?php else: ?>
                Zu deinem Konto gehört bisher ein Charakter. Einen weiteren legt eine Einladung der Personalverwaltung an.
            <?php endif; ?>
        </p>

        <?php if ($error !== null): ?>
            <div class="ignis-alert ignis-alert--danger" role="alert"><i class="fa-solid fa-circle-exclamation ignis-alert__icon" aria-hidden="true"></i><div class="ignis-alert__body"><?= $e($error) ?></div></div>
        <?php endif; ?>

        <ul class="ignis-characters__list">
            <?php foreach ($characters as $character): ?>
                <li>
                    <form method="POST" action="<?= $e(BASE_PATH . 'characters') ?>">
                        <input type="hidden" name="csrf_token" value="<?= $e($charsToken) ?>">
                        <input type="hidden" name="user_id" value="<?= (int) $character['id'] ?>">
                        <button type="submit" class="ignis-characters__item<?= $character['current'] ? ' is-current' : '' ?>"<?= $character['current'] ? ' aria-current="true"' : '' ?>>
                            <span class="ignis-characters__avatar" aria-hidden="true"><?php if ($character['photo'] !== null): ?><img src="<?= $e($character['photo']) ?>" alt=""><?php else: ?><?= $e($character['initials']) ?><?php endif; ?></span>
                            <span class="ignis-characters__text">
                                <span class="ignis-characters__name"><?= $e($character['name']) ?></span>
                                <?php if ($character['subtitle'] !== null): ?><span class="ignis-characters__meta"><?= $e($character['subtitle']) ?></span><?php endif; ?>
                                <?php if ($character['current']): ?>
                                    <span class="ignis-characters__chip">Aktiv</span>
                                <?php elseif ($character['role'] !== null): ?>
                                    <span class="ignis-characters__chip"><?= $e($character['role']) ?></span>
                                <?php endif; ?>
                            </span>
                        </button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>

        <footer class="ignis-characters__foot">
            <?php if ($loggedIn): ?>
                <a href="<?= $e(BASE_PATH . 'index') ?>" class="ignis-characters__action"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Zurück</a>
            <?php endif; ?>
            <?php if (!$inGame): ?>
                <a href="<?= $e(BASE_PATH . ($loggedIn ? 'logout' : 'login')) ?>" class="ignis-characters__action"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i> <?= $loggedIn ? 'Abmelden' : 'Anderes Konto' ?></a>
            <?php endif; ?>
        </footer>
    </main>
    <?php if ($stage): ?>
    <script>
    (() => {
        const clock = document.querySelector('[data-characters-clock]');
        const date = document.querySelector('[data-characters-date]');
        const lang = document.documentElement.lang || 'de';
        const tick = () => {
            const now = new Date();
            clock.textContent = now.toLocaleTimeString(lang, { hour: '2-digit', minute: '2-digit' });
            date.textContent = now.toLocaleDateString(lang, { weekday: 'long', day: 'numeric', month: 'long' });
        };
        tick();
        setInterval(tick, 10000);
    })();
    </script>
    <?php endif; ?>
    <?= \App\Support\SiteCode::bodyEnd() ?>
</body>
</html>
