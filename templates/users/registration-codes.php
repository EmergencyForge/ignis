<?php
/**
 * View: Registrierungs-Codes / Einladungen verwalten
 *
 * @var \Illuminate\Database\Eloquent\Collection<int, \App\Models\RegistrationCode> $codes
 * @var iterable<\App\Models\Personnel>                                              $freePersonnel Mitarbeiter ohne Konto
 * @var string                                                                       $registrationMode
 * @var string                                                                       $systemUrl
 * @var bool                                                                         $discordActive der Discord-Bot läuft
 */


$SITE_TITLE = 'Einladungen verwalten';

$layout = 'admin';
$bodyId = 'benutzer';
?>
    <div class="container-full relative" id="mainpageContainer">
        <!-- ------------ -->
        <!-- PAGE CONTENT -->
        <!-- ------------ -->
        <div class="twplus-page">
            <div class="flex flex-wrap -mx-3">
                <div class="flex-1 min-w-0 mb-5 px-3">
                    <nav class="ignis-breadcrumb">
                        <span class="ignis-breadcrumb__item"><a href="<?= BASE_PATH ?>index">Dashboard</a></span>
                        <span class="ignis-breadcrumb__item"><a href="<?= BASE_PATH ?>users/list">Benutzer</a></span>
                        <span class="ignis-breadcrumb__item" aria-current="page">Einladungen</span>
                    </nav>
                    <div class="twplus-page-header mb-4">
                        <div class="twplus-page-header__copy">
                            <p class="twplus-page-header__eyebrow">Zugriffsverwaltung</p>
                            <h1>Einladungen verwalten</h1>
                            <p class="twplus-page-header__description">Einladungscodes erstellen, teilen und ihren Status nachvollziehen.</p>
                        </div>
                        <?php if ($registrationMode === 'code'): ?>
                            <div class="twplus-page-header__actions">
                                <button type="button" class="ignis-btn ignis-btn--secondary" onclick="openCreateInviteModal()">
                                    <i class="fa-solid fa-plus"></i> Einladung erstellen
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="ignis-alert ignis-alert--info mb-4">
                        <i class="fa-solid fa-circle-info ignis-alert__icon"></i>
                        <div class="ignis-alert__body">
                            <strong>Aktueller Registrierungsmodus:</strong>
                            <?php
                            switch ($registrationMode) {
                                case 'open':
                                    echo '<span class="ignis-chip ignis-chip--dark">Offen - Registrierung für jeden möglich</span>';
                                    break;
                                case 'code':
                                    echo '<span class="ignis-chip ignis-chip--dark">Code - Registrierung nur mit Einladungslink</span>';
                                    break;
                                case 'closed':
                                    echo '<span class="ignis-chip ignis-chip--danger">Geschlossen - Keine Registrierung möglich</span>';
                                    break;
                            }
                            ?>
                        </div>
                    </div>

                    <div class="twplus-table-card">
                        <div class="twplus-table-card__toolbar"><h2 class="twplus-section-card__title">Alle Einladungen</h2></div>
                        <div class="twplus-table-card__scroll">
                        <table class="ignis-table" id="inviteTable">
                            <thead>
                                <tr>
                                    <th scope="col">Bezeichnung</th>
                                    <th scope="col">Mitarbeiter</th>
                                    <th scope="col">Erstellt von</th>
                                    <th scope="col">Erstellt am</th>
                                    <th scope="col">Gültig bis</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Verwendet von</th>
                                    <th scope="col">Aktionen</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($codes as $code):
                                    $isExpired = $code->expires_at !== null && $code->expires_at->isPast();
                                    $inviteUrl = $systemUrl . BASE_PATH . 'invite?code=' . $code->code;
                                    $rowClass  = ($code->is_used || $isExpired) ? ' class="opacity-50"' : '';
                                ?>
                                    <tr<?= $rowClass ?>>
                                        <td>
                                            <?php if (!empty($code->label)): ?>
                                                <?= htmlspecialchars($code->label) ?>
                                            <?php else: ?>
                                                <span class="text-tertiary-text">Ohne Bezeichnung</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($code->mitarbeiter !== null): ?>
                                                <a href="<?= BASE_PATH ?>personnel/profile?id=<?= (int) $code->mitarbeiter->id ?>" data-mitarbeiter-card="<?= (int) $code->mitarbeiter->id ?>"><?= htmlspecialchars($code->mitarbeiter->fullname) ?></a>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($code->creator?->username ?? 'System') ?></td>
                                        <td><?= htmlspecialchars($code->created_at?->format('d.m.Y H:i') ?? '') ?></td>
                                        <td>
                                            <?php if ($code->expires_at !== null): ?>
                                                <?php if ($isExpired): ?>
                                                    <span class="text-danger-text"><?= htmlspecialchars($code->expires_at->format('d.m.Y H:i')) ?></span>
                                                <?php else: ?>
                                                    <?= htmlspecialchars($code->expires_at->format('d.m.Y H:i')) ?>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-tertiary-text">Unbegrenzt</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($code->is_used): ?>
                                                <span class="ignis-chip ignis-chip--dot ignis-chip--dark">Verwendet</span>
                                            <?php elseif ($isExpired): ?>
                                                <span class="ignis-chip ignis-chip--dot ignis-chip--danger">Abgelaufen</span>
                                            <?php else: ?>
                                                <span class="ignis-chip ignis-chip--dot ignis-chip--ok">Verfügbar</span>
                                            <?php endif; ?>
                                            <?php if ($code->discord_sent_at !== null): ?>
                                                <br><small class="text-tertiary-text"><i class="fa-brands fa-discord" aria-hidden="true"></i> zugestellt <?= htmlspecialchars($code->discord_sent_at->format('d.m.Y H:i')) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($code->is_used): ?>
                                                <?= htmlspecialchars($code->usedByUser?->username ?? 'Unbekannt') ?>
                                                <br><small class="text-tertiary-text"><?= htmlspecialchars($code->used_at?->format('d.m.Y H:i') ?? '') ?></small>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="flex gap-1">
                                                <?php if (!$code->is_used && !$isExpired): ?>
                                                    <button type="button" class="ignis-btn ignis-btn--sm ignis-btn--secondary ignis-btn--icon" data-ignis-tooltip="Link kopieren" onclick="copyInviteLink('<?= htmlspecialchars($inviteUrl, ENT_QUOTES) ?>')">
                                                        <i class="fa-solid fa-copy"></i>
                                                    </button>
                                                    <?php if ($discordActive && \App\Discord\InvitationDelivery::reachable($code->mitarbeiter)): ?>
                                                        <?php $sendLabel = $code->discord_sent_at !== null ? 'Erneut per Discord senden' : 'Per Discord senden'; ?>
                                                        <form method="POST" class="inline">
                                                            <?= csrf_field() ?>
                                                            <input type="hidden" name="action" value="send">
                                                            <input type="hidden" name="code_id" value="<?= (int) $code->id ?>">
                                                            <button type="submit" class="ignis-btn ignis-btn--sm ignis-btn--secondary ignis-btn--icon" data-ignis-tooltip="<?= $sendLabel ?>" aria-label="<?= $sendLabel ?>">
                                                                <i class="fa-brands fa-discord" aria-hidden="true"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                                <?php if (!$code->is_used): ?>
                                                    <form method="POST" class="inline" onsubmit="event.preventDefault(); showConfirm('Diese Einladung wirklich löschen?', {danger: true, confirmText: 'Löschen', title: 'Einladung löschen'}).then(result => { if(result) this.submit(); });">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="code_id" value="<?= (int) $code->id ?>">
                                                        <button type="submit" class="ignis-btn ignis-btn--sm ignis-btn--secondary ignis-btn--icon" data-ignis-tooltip="Löschen">
                                                            <i class="fa-solid fa-trash"></i>
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Form-Body als inertes <template>; Dialog wird in JS programmatisch erstellt -->
    <template id="createInviteFormTemplate">
        <div class="ignis-field mb-3">
            <label for="label" class="ignis-field__label">Bezeichnung <span class="ignis-field__hint" style="display:inline;">(optional)</span></label>
            <input type="text" class="ignis-input" id="label" name="label" placeholder="z.B. Einladung für Max Mustermann">
            <span class="ignis-field__hint">Hilft dir zu erkennen, für wen die Einladung erstellt wurde.</span>
        </div>
        <div class="ignis-field mb-3">
            <label for="mitarbeiter_id" class="ignis-field__label">Mitarbeiter <span class="ignis-field__hint" style="display:inline;">(optional)</span></label>
            <select name="mitarbeiter_id" id="mitarbeiter_id" data-custom-dropdown="true">
                <option value="">Kein Mitarbeiter</option>
                <?php foreach ($freePersonnel as $person): ?>
                    <option value="<?= (int) $person->id ?>"><?= htmlspecialchars($person->fullname) ?> (<?= htmlspecialchars((string) $person->dienstnr) ?>)</option>
                <?php endforeach; ?>
            </select>
            <span class="ignis-field__hint">Wer die Einladung einlöst, ist danach mit diesem Mitarbeiter verknüpft.</span>
        </div>
        <div class="ignis-field mb-3">
            <label for="expires_at" class="ignis-field__label">Gültig bis <span class="ignis-field__hint" style="display:inline;">(optional)</span></label>
            <div data-ignis-datetimepicker
                 data-name="expires_at"
                 class="ignis-datetimepicker"></div>
            <span class="ignis-field__hint">Leer lassen für unbegrenzte Gültigkeit.</span>
        </div>
    </template>


    <script>
        function openCreateInviteModal() {
            Dialog.form({
                title:        'Neue Einladung erstellen',
                template:     'createInviteFormTemplate',
                formAction:   '',
                hiddenFields: { action: 'generate' },
                submitLabel:  'Einladungslink erstellen',
                submitIcon:   'fa-solid fa-link',
            });
        }

        function copyInviteLink(url) {
            navigator.clipboard.writeText(url).then(function() {
                showToast('Einladungslink in die Zwischenablage kopiert!', 'success');
            }).catch(function() {
                var textArea = document.createElement('textarea');
                textArea.value = url;
                document.body.appendChild(textArea);
                textArea.select();
                document.execCommand('copy');
                document.body.removeChild(textArea);
                showToast('Einladungslink in die Zwischenablage kopiert!', 'success');
            });
        }

    </script>
