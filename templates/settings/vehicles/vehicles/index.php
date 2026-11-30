<?php
/**
 * View: Fahrzeugverwaltung
 *
 * Sortierung, Suche und Seiten laufen über den Server (App\Support\ListQuery,
 * Settings\FahrzeugeController::index). Die Liste ist ein Arbeitsbereich
 * (assets/js/ui/workbench.js): die gewählte Zeile erscheint rechts als
 * Vorschau (GET …/{id}/preview), Enter öffnet die Fahrzeugseite,
 * angehakte Zeilen bekommen die Aktionsleiste mit „Status setzen" und
 * „Löschen" (nur mit vehicle.manage, CSRF-Token, Rückfrage im Dialog).
 * Bearbeiten öffnet das Formular im Drawer.
 *
 * @var \Illuminate\Support\Collection<int, array<string,mixed>> $vehicles  Zeilen der aktuellen Seite
 * @var \App\Support\ListQuery                                    $list
 * @var array<int|string,int>                                     $counts    Fahrzeuge je Aktiv-Wert für die Segmente, '' sind alle
 * @var array<string,int>                                         $readiness Fahrzeuge je Einsatzbereitschaft (Vehicle::READINESS), ohne deren Filter gezählt
 */

use App\Auth\Permissions;
use App\Models\Vehicle;
use App\Security\CsrfProtection;

$layout = 'admin';
$windowSingle = true;
$bodyId = 'fahrzeuge';
$SITE_TITLE = 'Fahrzeuge';
?>
    <div class="container-full relative" id="mainpageContainer">
        <!-- ------------ -->
        <!-- PAGE CONTENT -->
        <!-- ------------ -->
        <div class="twplus-page">
            <div class="flex flex-wrap -mx-3">
                <div class="flex-1 min-w-0 px-3">
                    <nav class="ignis-breadcrumb"><span class="ignis-breadcrumb__item"><a href="<?= BASE_PATH ?>index">Dashboard</a></span> <span class="ignis-breadcrumb__item"><a href="<?= BASE_PATH ?>settings/index">Einstellungen</a></span> <span class="ignis-breadcrumb__item" aria-current="page">Fahrzeuge</span></nav>
                    <div class="page-header twplus-page-header mb-4">
                        <div class="twplus-page-header__copy"><p class="twplus-page-header__eyebrow">Fuhrpark</p><h1>Fahrzeugverwaltung</h1><p class="twplus-page-header__description">Fahrzeuge, Kennungen und Stammdaten verwalten.</p></div>
                        <div class="header-actions twplus-page-header__actions">
                            <a href="<?= BASE_PATH ?>settings/vehicles/defects/index" class="ignis-btn ignis-btn--secondary">
                                <i class="fa-solid fa-triangle-exclamation"></i> Defekt-Meldungen
                            </a>
                            <?php if (Permissions::check(['admin', 'vehicles.manage'])) : ?>
                                <button type="button" class="ignis-btn ignis-btn--ghost" onclick="openTzTemplateManager()">
                                    <i class="fa-solid fa-shapes"></i> TZ-Vorlagen
                                </button>
                                <button type="button" class="ignis-btn ignis-btn--secondary" onclick="openVehicleImport()">
                                    <i class="fa-solid fa-satellite-dish"></i> EMD-Import
                                    <span class="ignis-chip ignis-chip--count ml-1" id="importBadge" hidden>0</span>
                                </button>
                                <a href="<?= BASE_PATH ?>settings/vehicles/vehicles/create" class="ignis-btn ignis-btn--primary" data-ignis-drawer>
                                    <i class="fa-solid fa-plus"></i> Fahrzeug erstellen
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php
                    $pgPath  = 'settings/vehicles/vehicles/index';
                    $pgLabel = 'Fahrzeugen';
                    $canManage = Permissions::check(['admin', 'vehicles.manage']);
                    $rdTypes = [
                        1 => 'RD - Mit NA',
                        2 => 'RD - Ohne NA',
                        3 => 'Feuerwehr',
                    ];
                    ?>
                    <form class="ignis-list-toolbar" method="get" action="<?= BASE_PATH . $pgPath ?>" role="search">
                        <?= $list->hiddenFields(['q']) ?>
                        <label class="ignis-list-toolbar__search">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <input class="ignis-input" type="search" name="q" value="<?= htmlspecialchars($list->q) ?>" placeholder="Bezeichnung, Kennzeichen oder Typ" aria-label="Fahrzeuge suchen">
                        </label>
                        <button type="submit" class="ignis-btn ignis-btn--secondary">Suchen</button>
                        <?php if ($list->q !== ''): ?>
                            <a class="ignis-btn ignis-btn--ghost" href="<?= htmlspecialchars($list->url($pgPath, ['q' => null, 'page' => null])) ?>">Zurücksetzen</a>
                        <?php endif; ?>
                        <span class="ignis-list-toolbar__spacer"></span>
                        <nav class="ignis-segmented" aria-label="Aktiv">
                            <?php foreach (['' => 'Alle', '1' => 'Aktiv', '0' => 'Inaktiv'] as $activeKey => $activeLabel): ?>
                                <a href="<?= htmlspecialchars($list->url($pgPath, ['active' => $activeKey === '' ? null : $activeKey, 'page' => null])) ?>"<?= $list->filter('active') === (string) $activeKey ? ' class="is-active" aria-current="true"' : '' ?>><?= $activeLabel ?> <span class="ignis-segmented__count"><?= $counts[$activeKey] ?? 0 ?></span></a>
                            <?php endforeach; ?>
                        </nav>
                    </form>

                    <?php // Bereitschaft setzt man nur von Hand (Zelle oder Aktionsleiste), ein Klick aufs Segment filtert. ?>
                    <nav class="ignis-segmented mb-3" aria-label="Einsatzbereitschaft">
                        <?php foreach (Vehicle::READINESS as $readyKey => [$readyLabel, $readyTone]): ?>
                            <?php $readyCurrent = $list->filter('readiness') === $readyKey; ?>
                            <a href="<?= htmlspecialchars($list->url($pgPath, ['readiness' => $readyCurrent ? null : $readyKey, 'page' => null])) ?>"<?= $readyCurrent ? ' class="is-active" aria-current="true"' : '' ?>><span class="ignis-chip ignis-chip--dot ignis-chip--<?= $readyTone ?>"><?= $readyLabel ?></span> <span class="ignis-segmented__count"><?= (int) ($readiness[$readyKey] ?? 0) ?></span></a>
                        <?php endforeach; ?>
                    </nav>

                    <?php // Arbeitsbereich: Liste links, Vorschau rechts, Aktionsleiste über
                          // der Liste, sobald Zeilen angehakt sind. Kästchen und Leiste nur
                          // mit vehicle.manage, weil beide Sammelaktionen dieses Recht brauchen. ?>
                    <div class="ignis-workbench" data-ignis-workbench data-ignis-preview-url="<?= htmlspecialchars(BASE_PATH . 'settings/vehicles/vehicles/{id}/preview') ?>">
                    <?php if ($canManage): ?>
                        <form method="POST" action="<?= BASE_PATH ?>settings/vehicles/vehicles/status" class="ignis-bulkbar" data-ignis-bulkbar hidden>
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(CsrfProtection::getToken(), ENT_QUOTES) ?>">
                            <span class="ignis-bulkbar__count"><b data-ignis-bulk-count>0</b> ausgewählt</span>
                            <span class="ignis-bulkbar__spacer"></span>
                            <span class="ignis-bulkbar__group">
                                <label for="bulk-status" class="sr-only">Status</label>
                                <select name="status" id="bulk-status" class="ignis-input ignis-input--sm" data-custom-dropdown="true">
                                    <option value="active">Aktiv</option>
                                    <option value="inactive">Inaktiv</option>
                                </select>
                                <button type="submit" class="ignis-btn ignis-btn--sm ignis-btn--secondary"><i class="fa-solid fa-toggle-on" aria-hidden="true"></i> Status setzen</button>
                            </span>
                            <span class="ignis-bulkbar__group">
                                <label for="bulk-emd-status" class="sr-only">EMD-Status</label>
                                <select name="emd_status" id="bulk-emd-status" class="ignis-input ignis-input--sm" data-custom-dropdown="true">
                                    <?php foreach (Vehicle::STATUS_LABELS as $code => $label): ?>
                                        <option value="<?= $code ?>"><?= $code ?> · <?= htmlspecialchars($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="ignis-btn ignis-btn--sm ignis-btn--secondary" formaction="<?= BASE_PATH ?>settings/vehicles/vehicles/emd-status"><i class="fa-solid fa-tower-broadcast" aria-hidden="true"></i> EMD-Status setzen</button>
                            </span>
                            <span class="ignis-bulkbar__group">
                                <label for="bulk-readiness" class="sr-only">Einsatzbereitschaft</label>
                                <select name="readiness" id="bulk-readiness" class="ignis-input ignis-input--sm" data-custom-dropdown="true">
                                    <?php foreach (Vehicle::READINESS as $readyKey => [$readyLabel]): ?>
                                        <option value="<?= $readyKey ?>"><?= $readyLabel ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="ignis-btn ignis-btn--sm ignis-btn--secondary" formaction="<?= BASE_PATH ?>settings/vehicles/vehicles/readiness"><i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i> Bereitschaft setzen</button>
                            </span>
                            <button type="submit" class="ignis-btn ignis-btn--sm ignis-btn--danger" formaction="<?= BASE_PATH ?>settings/vehicles/vehicles/delete" data-ignis-bulk-confirm="{n} ausgewählte Fahrzeuge wirklich löschen? Mängel und Protokollbezüge gehen mit."><i class="fa-solid fa-trash" aria-hidden="true"></i> Löschen</button>
                            <button type="button" class="ignis-btn ignis-btn--sm ignis-btn--ghost" data-ignis-bulk-clear>Abbrechen</button>
                        </form>
                    <?php endif; ?>
                    <div class="twplus-table-card">
                        <div class="twplus-table-card__scroll">
                        <table class="ignis-table" id="table-fahrzeuge">
                            <thead>
                                <tr>
                                    <?php if ($canManage): ?>
                                        <th scope="col" class="ignis-table__check"><input type="checkbox" data-ignis-select-all aria-label="Alle auswählen"></th>
                                    <?php endif; ?>
                                    <?= $list->th('priority', 'Priorität', $pgPath, 'ignis-table__num') ?>
                                    <?= $list->th('name', 'Bezeichnung (Typ)', $pgPath) ?>
                                    <?= $list->th('kennzeichen', 'Kennzeichen', $pgPath) ?>
                                    <?= $list->th('rd', 'Fahrzeugtyp', $pgPath) ?>
                                    <?= $list->th('readiness', 'Bereitschaft', $pgPath) ?>
                                    <?= $list->th('defects', 'Defekte', $pgPath, 'ignis-table__num') ?>
                                    <?= $list->th('active', 'Aktiv?', $pgPath) ?>
                                    <th scope="col" class="ignis-table__actions"><span class="sr-only">Aktionen</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($vehicles->isEmpty()): ?>
                                    <?php
                                    if ($list->q !== '' || $list->filter('active') !== '' || $list->filter('readiness') !== '') {
                                        $empty = [
                                            'variant' => 'sm',
                                            'icon'    => 'fa-magnifying-glass',
                                            'title'   => 'Keine Fahrzeuge gefunden',
                                            'text'    => 'Mit den gesetzten Filtern passt kein Fahrzeug.',
                                            'query'   => [
                                                'term'    => $list->q,
                                                'filters' => $list->filter('active') !== ''
                                                    ? [['label' => $list->filter('active') === '1' ? 'Aktiv' : 'Inaktiv', 'removeHref' => $list->url($pgPath, ['active' => null, 'page' => null])]]
                                                    : [],
                                            ],
                                            'actions' => [['label' => 'Filter zurücksetzen', 'href' => $list->url($pgPath, ['q' => null, 'active' => null, 'readiness' => null, 'page' => null]), 'style' => 'secondary']],
                                        ];
                                    } else {
                                        $empty = [
                                            'variant'      => 'first',
                                            'tone'         => 'info',
                                            'icon'         => 'fa-truck-medical',
                                            'ghostColumns' => 7,
                                            'title'        => 'Noch keine Fahrzeuge',
                                            'text'         => $canManage
                                                ? 'Fahrzeuge brauchst du für Protokolle, Mängel und das Fahrtenbuch.'
                                                : 'Fahrzeuge braucht ignis für Protokolle, Mängel und das Fahrtenbuch. Anlegen darf, wer die Fahrzeugverwaltung von der Administration bekommen hat.',
                                            'actions'      => $canManage
                                                ? [['label' => 'Fahrzeug erstellen', 'href' => BASE_PATH . 'settings/vehicles/vehicles/create', 'style' => 'secondary', 'icon' => 'fa-plus', 'attrs' => ['data-ignis-drawer' => '']]]
                                                : [],
                                        ];
                                    }
                                    ?>
                                    <tr><td colspan="<?= $canManage ? 9 : 8 ?>"><?php require dirname(__DIR__, 3) . '/partials/empty.php'; ?></td></tr>
                                <?php endif; ?>
                                <?php $readinessOptions = array_map(static fn (string $key, array $ready): array => ['value' => $key, 'label' => $ready[0]], array_keys(Vehicle::READINESS), Vehicle::READINESS); ?>
                                <?php foreach ($vehicles as $row):
                                    $rdLabel = $rdTypes[(int) $row['rd_type']] ?? 'Andere';
                                    $isActive    = (int) $row['active'] !== 0;
                                    $openDefects = (int) ($row['open_defects'] ?? 0);
                                    $minOperable = $row['min_operable'];
                                    $defectChip  = ($minOperable !== null && (int) $minOperable === 0) ? 'danger' : 'warn';
                                    $rowId       = (int) $row['id'];
                                    $rowReady    = isset(Vehicle::READINESS[$row['readiness'] ?? '']) ? $row['readiness'] : 'ready';
                                    [$rowReadyLabel, $rowReadyTone] = Vehicle::READINESS[$rowReady];
                                    $rowHref     = BASE_PATH . 'settings/vehicles/vehicles/' . $rowId;
                                    $defectsHref = BASE_PATH . 'settings/vehicles/defects/index?vehicle=' . $rowId;

                                    // Daten für „Kopieren" (vehicles-admin.js öffnet den Anlage-Dialog vorbefüllt).
                                    $dataStr = '';
                                    if ($canManage) {
                                        $dataAttrs = [
                                            'id' => $row['id'],
                                            'name' => $row['name'],
                                            'kennzeichen' => $row['kennzeichen'],
                                            'type' => $row['veh_type'],
                                            'priority' => $row['priority'],
                                            'identifier' => $row['identifier'],
                                            'rd_type' => $row['rd_type'],
                                            'active' => $row['active'],
                                            'allowed_jobs' => $row['allowed_jobs'] ?? '',
                                            'tz-grundzeichen' => $row['grundzeichen'] ?? '',
                                            'tz-organisation' => $row['organisation'] ?? '',
                                            'tz-fachaufgabe' => $row['fachaufgabe'] ?? '',
                                            'tz-einheit' => $row['einheit'] ?? '',
                                            'tz-symbol' => $row['symbol'] ?? '',
                                            'tz-typ' => $row['typ'] ?? '',
                                            'tz-text' => $row['text'] ?? '',
                                            'tz-name' => $row['tz_name'] ?? ''
                                        ];
                                        foreach ($dataAttrs as $key => $val) {
                                            $dataStr .= ' data-' . $key . '="' . htmlspecialchars((string) $val, ENT_QUOTES) . '"';
                                        }
                                    }
                                ?>
                                    <tr data-ignis-row="<?= $rowId ?>" data-href="<?= htmlspecialchars($rowHref, ENT_QUOTES) ?>" tabindex="0"<?= $isActive ? '' : ' class="is-muted"' ?>>
                                        <?php if ($canManage): ?>
                                            <td class="ignis-table__check"><input type="checkbox" data-ignis-select value="<?= $rowId ?>" aria-label="Fahrzeug auswählen"></td>
                                        <?php endif; ?>
                                        <td class="ignis-table__num"><?= (int) $row['priority'] ?></td>
                                        <td><span data-vehicle-card="<?= $rowId ?>"><?= htmlspecialchars($row['name']) ?> (<?= htmlspecialchars($row['veh_type']) ?>)</span></td>
                                        <td><?= ($row['kennzeichen'] ?? '') !== '' ? '<span class="ignis-mono">' . htmlspecialchars($row['kennzeichen']) . '</span>' : '<span class="text-tertiary-text">-</span>' ?></td>
                                        <td><span class="ignis-chip"><?= $rdLabel ?></span></td>
                                        <?php if ($canManage): ?>
                                            <td data-ignis-edit="readiness" data-ignis-edit-url="<?= BASE_PATH ?>settings/vehicles/vehicles/<?= $rowId ?>/readiness" data-ignis-edit-options="<?= htmlspecialchars((string) json_encode($readinessOptions), ENT_QUOTES) ?>" data-value="<?= $rowReady ?>" aria-label="Bereitschaft, Doppelklick zum Ändern"><span class="ignis-chip ignis-chip--dot ignis-chip--<?= $rowReadyTone ?>"><?= $rowReadyLabel ?></span></td>
                                        <?php else: ?>
                                            <td><span class="ignis-chip ignis-chip--dot ignis-chip--<?= $rowReadyTone ?>"><?= $rowReadyLabel ?></span></td>
                                        <?php endif; ?>
                                        <td class="ignis-table__num">
                                            <?php if ($openDefects > 0): ?>
                                                <a href="<?= htmlspecialchars($defectsHref, ENT_QUOTES) ?>" class="ignis-chip ignis-chip--<?= $defectChip ?>" data-ignis-tooltip="Offene Defekte anzeigen" aria-label="<?= $openDefects ?> offene Defekte anzeigen"><?= $openDefects ?></a>
                                            <?php else: ?>
                                                <span class="text-tertiary-text">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($isActive): ?>
                                                <span class="ignis-chip ignis-chip--dot ignis-chip--ok">Ja</span>
                                            <?php else: ?>
                                                <span class="ignis-chip ignis-chip--dot ignis-chip--danger">Nein</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="ignis-table__actions">
                                            <?php if ($canManage): ?>
                                                <div class="ignis-row-actions">
                                                    <a href="<?= BASE_PATH ?>settings/vehicles/vehicles/<?= $rowId ?>/edit" class="ignis-btn ignis-btn--sm ignis-btn--ghost ignis-btn--icon" data-ignis-drawer data-ignis-tooltip="Fahrzeug bearbeiten" aria-label="Fahrzeug bearbeiten"><i class="fa-solid fa-pen"></i></a>
                                                    <a href="#" class="ignis-btn ignis-btn--sm ignis-btn--ghost ignis-btn--icon copy-btn" data-ignis-tooltip="Fahrzeug kopieren" aria-label="Fahrzeug kopieren"<?= $dataStr ?>><i class="fa-solid fa-copy"></i></a>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        </div>
                        <?php require dirname(__DIR__, 3) . '/partials/pagination.php'; ?>
                    </div>
                    <aside class="ignis-preview" data-ignis-preview aria-live="polite">
                        <div class="ignis-preview__empty">
                            <i class="fa-solid fa-truck-medical" aria-hidden="true"></i>
                            <b>Kein Fahrzeug gewählt</b>
                            Zeile anklicken oder mit <kbd>↑</kbd> <kbd>↓</kbd> wählen, <kbd>Enter</kbd> öffnet die Fahrzeugseite.
                        </div>
                    </aside>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if (Permissions::check('admin')) : ?>
        <!-- Form-Body als <template> für „Kopieren" (vehicles-admin.js öffnet
             den Anlage-Dialog vorbefüllt); Prefix `fahrzeug-`, weil pro Open
             nur eine Dialog-Instanz im DOM ist. Die tactical-symbol-form-Partial
             wird mit useGlobalBind=true eingebunden, damit ihre inline-<script>-
             Bloecke nicht emittiert werden. Die Bindings macht
             bindTacticalSymbolForm im onOpen. -->
        <template id="fahrzeugFormTemplate">
            <div class="mb-3">
                <label for="fahrzeug-name" class="ignis-field__label">Bezeichnung <small class="form-hint">(z.B. Funkrufname)</small></label>
                <input type="text" class="ignis-input" name="name" id="fahrzeug-name" required>
            </div>
            <div class="mb-3">
                <label for="fahrzeug-kennzeichen" class="ignis-field__label">Kennzeichen</label>
                <input type="text" class="ignis-input" name="kennzeichen" id="fahrzeug-kennzeichen" required>
            </div>
            <div class="mb-3">
                <label for="fahrzeug-identifier" class="ignis-field__label">Identifier <small class="form-hint">(eindeutige interne Kennung)</small></label>
                <input type="text" class="ignis-input" name="identifier" id="fahrzeug-identifier" required>
            </div>
            <div class="mb-3">
                <label for="fahrzeug-veh_typ" class="ignis-field__label">Typ <small class="form-hint">(RTW,NEF,RTH etc.)</small></label>
                <input type="text" class="ignis-input" name="veh_type" id="fahrzeug-veh_typ" required>
            </div>
            <div class="mb-3">
                <label for="fahrzeug-priority" class="ignis-field__label">Priorität <small class="form-hint">(Je niedriger die Zahl, desto höher sortiert)</small></label>
                <input type="number" class="ignis-input" name="priority" id="fahrzeug-priority" value="0" required>
            </div>
            <div class="form-group mb-3">
                <label for="fahrzeug-rd_type">Typ (Rettungsdienstlich)</label>
                <select class="ignis-input" data-custom-dropdown="true" name="rd_type" id="fahrzeug-rd_type">
                    <option value="0">Andere</option>
                    <option value="1">Rettungsdienst mit NA</option>
                    <option value="2">Rettungsdienst ohne NA</option>
                    <option value="3">Feuerwehr</option>
                </select>
            </div>
            <label class="ignis-checkbox" for="fahrzeug-active"><input type="checkbox" name="active" id="fahrzeug-active"><span>Aktiv?</span></label>
            <div class="mb-3">
                <label for="fahrzeug-allowed_jobs" class="ignis-field__label">Erlaubte Jobs <small class="form-hint">(kommagetrennt, leer = alle)</small></label>
                <input type="text" class="ignis-input" name="allowed_jobs" id="fahrzeug-allowed_jobs" placeholder="z.B. BF,FF_Stadt">
            </div>
            <?php
            $prefix         = 'fahrzeug-';
            $showPreview    = true;
            $useGlobalBind  = true;
            include __DIR__ . '/../../../../assets/components/tactical-symbol-form.php';
            ?>
        </template>
    <?php endif; ?>


    <!-- TZ Template Manager Modal -->
    <?php if (Permissions::check(['admin', 'vehicles.manage'])) : ?>
    <div data-dialog-source class="modal" id="tzTemplateModal" tabindex="-1" aria-labelledby="tzTemplateModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="tzTemplateModalLabel">
                        <i class="fa-solid fa-shapes mr-2"></i>TZ-Vorlagen verwalten
                    </h5>
                    <button type="button" class="btn-close" data-dialog-dismiss aria-label="Schließen"></button>
                </div>
                <div class="modal-body" id="tzTemplateModalBody">
                    <div class="twplus-skeleton" aria-label="Vorlagen werden geladen">
                        <div class="twplus-skeleton__line twplus-skeleton__line--short"></div>
                        <div class="twplus-skeleton__line"></div>
                        <div class="twplus-skeleton__line"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- EMD Vehicle Import Modal -->
    <?php if (Permissions::check(['admin', 'vehicles.manage'])) : ?>
    <div data-dialog-source class="modal" id="vehicleImportModal" tabindex="-1" aria-labelledby="vehicleImportModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="vehicleImportModalLabel">
                        <i class="fa-solid fa-satellite-dish mr-2"></i>Fahrzeuge aus EMD importieren
                    </h5>
                    <button type="button" class="btn-close" data-dialog-dismiss aria-label="Schließen"></button>
                </div>
                <div class="modal-body" id="importModalBody">
                    <div class="twplus-skeleton" aria-label="Importstatus wird geladen">
                        <div class="twplus-skeleton__line twplus-skeleton__line--short"></div>
                        <div class="twplus-skeleton__line"></div>
                        <div class="twplus-skeleton__line"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>


    <script src="<?= BASE_PATH ?>assets/js/modules/tactical-symbol-form.js"></script>
    <script src="<?= BASE_PATH ?>assets/js/modules/vehicles-admin.js"></script>
    <script type="module" src="<?= BASE_PATH ?>assets/js/pages/vehicle-preview.js"></script>
    <?php if ($canManage): ?><script type="module" src="<?= BASE_PATH ?>assets/js/ui/cell-edit.js"></script><?php endif; ?>
    <script>
    initVehiclesAdminPage({
        basePath:  '<?= BASE_PATH ?>',
        tzTplApi:  '<?= BASE_PATH ?>api/vehicles/tactical-symbol-templates',
        importApi: '<?= BASE_PATH ?>api/vehicles/import-handler',
    });
    </script>
