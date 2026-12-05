<?php
/**
 * View: Mitarbeiter-Übersicht
 *
 * Sortierung, Suche, Filter und Seiten laufen über den Server
 * (App\Support\ListQuery); der CSV-Export nimmt denselben Filterstand
 * (`?export=csv`).
 *
 * @var \Illuminate\Support\Collection<int, \App\Models\Personnel>            $mitarbeiter  Zeilen der aktuellen Seite
 * @var \Illuminate\Database\Eloquent\Collection<int, \App\Models\Rank>      $dienstgrade  (aktive, sortiert)
 * @var \Illuminate\Database\Eloquent\Collection<int, \App\Models\AmbSkill>  $rdQualis
 * @var \Illuminate\Database\Eloquent\Collection<int, \App\Models\FdSkill>   $fwQualis
 * @var bool                                                                 $showArchive
 * @var \App\Support\ListQuery                                               $list
 */

use App\Auth\Gate;

$layout = 'admin';
$bodyId = 'mitarbeiter';
$SITE_TITLE = 'Mitarbeiter';

$pgPath  = 'personnel/list';
$pgLabel = 'Mitarbeitern';
// Dienstgrad und Archiv brauchen dasselbe Recht wie die Akte, der Export nur die Liste.
$canBulkEdit = Gate::allows('personnel.update');
?>
    <div class="container-full relative" id="mainpageContainer">
        <!-- ------------ -->
        <!-- PAGE CONTENT -->
        <!-- ------------ -->
        <div class="twplus-page">
            <div class="flex flex-wrap -mx-3">
                <div class="flex-1 min-w-0 mb-5 px-3">
                    <nav class="ignis-breadcrumb"><span class="ignis-breadcrumb__item"><a href="<?= BASE_PATH ?>index">Dashboard</a></span> <span class="ignis-breadcrumb__item" aria-current="page">Mitarbeiter</span></nav>
                    <div class="page-header twplus-page-header twplus-page-header--list mb-4">
                        <div class="twplus-page-header__copy">
                            <p class="twplus-page-header__eyebrow">Personal</p>
                            <h1><?= $showArchive ? 'Archivierte Mitarbeiter' : 'Mitarbeiterübersicht' ?> <span class="ignis-chip ignis-chip--count"><?= $list->total() ?></span></h1>
                            <p class="twplus-page-header__description">Mitarbeiter, Dienstgrade und Qualifikationen zentral verwalten.</p>
                        </div>
                        <div class="header-actions twplus-page-header__actions">
                            <?php if ($showArchive): ?>
                                <a href="<?= BASE_PATH ?>personnel/list" class="ignis-btn ignis-btn--secondary">Aktive Mitarbeiter</a>
                            <?php else: ?>
                                <a href="<?= BASE_PATH ?>personnel/list?archived=1" class="ignis-btn ignis-btn--secondary">Archiv</a>
                            <?php endif; ?>
                            <?php if (Gate::allows('personnel.create') && !$showArchive): ?>
                                <a href="<?= BASE_PATH ?>personnel/create" class="ignis-btn ignis-btn--primary" data-ignis-drawer>
                                    <i class="fa-solid fa-plus mr-1"></i>Neuer Mitarbeiter
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <form class="ignis-list-toolbar" method="get" action="<?= BASE_PATH . $pgPath ?>" id="mitarbeiterFilter" role="search">
                        <?= $list->hiddenFields(['q', 'dg', 'rd', 'fw']) ?>
                        <label class="ignis-list-toolbar__search">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <input class="ignis-input" type="search" name="q" value="<?= htmlspecialchars($list->q) ?>" placeholder="Name oder Dienstnummer" aria-label="Mitarbeiter suchen">
                        </label>
                        <label class="ignis-filter">
                            <span class="ignis-filter__label">Dienstgrad</span>
                            <select class="ignis-input" data-custom-dropdown="true" name="dg" id="filterDienstgrad">
                                <option value="">Alle</option>
                                <?php foreach ($dienstgrade as $dg): ?>
                                    <option value="<?= (int) $dg->id ?>"<?= $list->filter('dg') === (string) $dg->id ? ' selected' : '' ?> data-image="<?= htmlspecialchars((string) $dg->badgeUrl()) ?>"><?= htmlspecialchars($dg->name) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label class="ignis-filter">
                            <span class="ignis-filter__label">RD-Qualifikation</span>
                            <select class="ignis-input" data-custom-dropdown="true" name="rd" id="filterRDQuali">
                                <option value="">Alle</option>
                                <?php foreach ($rdQualis as $rd): ?>
                                    <?php if (!$rd->none): ?>
                                        <option value="<?= (int) $rd->id ?>"<?= $list->filter('rd') === (string) $rd->id ? ' selected' : '' ?>><?= htmlspecialchars($rd->name) ?></option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label class="ignis-filter">
                            <span class="ignis-filter__label">FW-Qualifikation</span>
                            <select class="ignis-input" data-custom-dropdown="true" name="fw" id="filterFWQuali">
                                <option value="">Alle</option>
                                <?php foreach ($fwQualis as $fw): ?>
                                    <?php if (!$fw->none): ?>
                                        <option value="<?= (int) $fw->id ?>"<?= $list->filter('fw') === (string) $fw->id ? ' selected' : '' ?>><?= htmlspecialchars($fw->name) ?></option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <button type="submit" class="ignis-btn ignis-btn--secondary" data-ignis-filter-submit>Filtern</button>
                        <?php if ($list->q !== '' || $list->filter('dg') !== '' || $list->filter('rd') !== '' || $list->filter('fw') !== ''): ?>
                            <a class="ignis-btn ignis-btn--ghost" href="<?= htmlspecialchars($list->url($pgPath, ['q' => null, 'dg' => null, 'rd' => null, 'fw' => null, 'page' => null])) ?>">
                                <i class="fa-solid fa-rotate-left"></i> Zurücksetzen
                            </a>
                        <?php endif; ?>
                        <span class="ignis-list-toolbar__spacer"></span>
                        <a class="ignis-btn ignis-btn--ghost" href="<?= htmlspecialchars($list->url($pgPath, ['export' => 'csv', 'page' => null])) ?>" data-ignis-tooltip="Gefilterte Liste als CSV exportieren">
                            <i class="fa-solid fa-file-csv"></i> CSV-Export
                        </a>
                    </form>

                    <div class="ignis-workbench" data-ignis-workbench>
                    <form method="POST" action="<?= BASE_PATH ?>personnel/bulk/export" class="ignis-bulkbar" data-ignis-bulkbar hidden>
                        <?= csrf_field() ?>
                        <span class="ignis-bulkbar__count"><b data-ignis-bulk-count>0</b> ausgewählt</span>
                        <span class="ignis-bulkbar__spacer"></span>
                        <?php if ($canBulkEdit): ?>
                            <span class="ignis-bulkbar__group">
                                <label for="bulk-dienstgrad" class="sr-only">Dienstgrad</label>
                                <select name="dienstgrad" id="bulk-dienstgrad" class="ignis-input ignis-input--sm" data-custom-dropdown="true">
                                    <?php foreach ($dienstgrade as $dg): ?>
                                        <option value="<?= (int) $dg->id ?>" data-image="<?= htmlspecialchars((string) $dg->badgeUrl()) ?>"><?= htmlspecialchars($dg->name) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="ignis-btn ignis-btn--sm ignis-btn--secondary" formaction="<?= BASE_PATH ?>personnel/bulk/rank"><i class="fa-solid fa-ranking-star" aria-hidden="true"></i> Dienstgrad setzen</button>
                            </span>
                        <?php endif; ?>
                        <button type="submit" class="ignis-btn ignis-btn--sm ignis-btn--secondary" formaction="<?= BASE_PATH ?>personnel/bulk/export"><i class="fa-solid fa-file-csv" aria-hidden="true"></i> CSV exportieren</button>
                        <?php if ($canBulkEdit && !$showArchive): ?>
                            <button type="submit" class="ignis-btn ignis-btn--sm ignis-btn--danger" formaction="<?= BASE_PATH ?>personnel/bulk/archive" data-ignis-bulk-confirm="{n} Mitarbeitende archivieren? Sie bekommen den Archiv-Dienstgrad und stehen danach im Archiv."><i class="fa-solid fa-box-archive" aria-hidden="true"></i> Archivieren</button>
                        <?php endif; ?>
                        <button type="button" class="ignis-btn ignis-btn--sm ignis-btn--ghost" data-ignis-bulk-clear>Abbrechen</button>
                    </form>
                    <div class="twplus-table-card">
                        <div class="twplus-table-card__scroll">
                        <table data-ignis-mobile-table class="ignis-table" id="mitarbeiterTable">
                            <thead>
                                <tr>
                                    <th scope="col" class="ignis-table__check"><input type="checkbox" data-ignis-select-all aria-label="Alle auswählen"></th>
                                    <?= $list->th('dienstnr', 'Dienstnummer', $pgPath) ?>
                                    <?= $list->th('name', 'Name', $pgPath) ?>
                                    <?= $list->th('dienstgrad', 'Dienstgrad', $pgPath) ?>
                                    <?= $list->th('rd', 'RD-Quali', $pgPath) ?>
                                    <?= $list->th('fw', 'FW-Quali', $pgPath) ?>
                                    <?= $list->th('einstdatum', 'Einstellungsdatum', $pgPath) ?>
                                    <th scope="col" class="ignis-table__actions"><span class="sr-only">Aktionen</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($mitarbeiter->isEmpty()): ?>
                                    <?php
                                    if ($list->q !== '' || $list->filter('dg') !== '' || $list->filter('rd') !== '' || $list->filter('fw') !== '') {
                                        $filterLabels = [
                                            'dg' => ['Dienstgrad', $dienstgrade],
                                            'rd' => ['RD-Qualifikation', $rdQualis],
                                            'fw' => ['FW-Qualifikation', $fwQualis],
                                        ];
                                        $activeFilters = [];
                                        foreach ($filterLabels as $key => [$label, $options]) {
                                            if ($list->filter($key) !== '') {
                                                $activeFilters[] = [
                                                    'label'      => $label . ': ' . ($options->find((int) $list->filter($key))->name ?? $list->filter($key)),
                                                    'removeHref' => $list->url($pgPath, [$key => null, 'page' => null]),
                                                ];
                                            }
                                        }
                                        $empty = [
                                            'variant' => 'sm',
                                            'icon'    => 'fa-magnifying-glass',
                                            'title'   => 'Keine Mitarbeitenden in dieser Ansicht',
                                            'text'    => 'Mit den gesetzten Filtern passt niemand.',
                                            'query'   => ['term' => $list->q, 'filters' => $activeFilters],
                                            'actions' => [['label' => 'Filter zurücksetzen', 'href' => BASE_PATH . 'personnel/list' . ($showArchive ? '?archived=1' : ''), 'style' => 'secondary']],
                                        ];
                                    } elseif ($showArchive) {
                                        $empty = [
                                            'variant' => 'sm',
                                            'icon'    => 'fa-box-archive',
                                            'title'   => 'Keine archivierten Mitarbeitenden',
                                            'text'    => 'Archivierte Profile erscheinen hier, sobald jemand ausscheidet.',
                                        ];
                                    } else {
                                        $canCreate = Gate::allows('personnel.create');
                                        $empty = [
                                            'variant'      => 'first',
                                            'tone'         => 'info',
                                            'icon'         => 'fa-id-badge',
                                            'ghostColumns' => 6,
                                            'title'        => 'Noch keine Mitarbeitenden',
                                            'text'         => $canCreate
                                                ? 'Lege Mitarbeitende an oder lass sie sich per Discord anmelden. Qualifikationen und Dienstzeiten hängen danach am Profil.'
                                                : 'Mitarbeitende erscheinen hier, sobald sie sich per Discord anmelden oder angelegt werden. Das Recht zum Anlegen vergibt die Administration.',
                                            'actions'      => $canCreate
                                                ? [['label' => 'Mitarbeitende anlegen', 'href' => BASE_PATH . 'personnel/create', 'style' => 'secondary', 'icon' => 'fa-plus', 'attrs' => ['data-ignis-drawer' => '']]]
                                                : [],
                                        ];
                                    }
                                    ?>
                                    <tr><td colspan="8"><?php require dirname(__DIR__) . '/partials/empty.php'; ?></td></tr>
                                <?php endif; ?>
                                <?php foreach ($mitarbeiter as $m):
                                    $einstellungsdatum = $m->einstdatum->format('d.m.Y');
                                    $rd        = $m->rdQualiModel;
                                    $fw        = $m->fwQualiModel;
                                    $fwShort   = $fw !== null ? $fw->shortname : '-';
                                    $fwName    = $fw !== null ? $fw->name : '';
                                    $isRdNone  = $rd === null || $rd->none;
                                    $isFwNone  = $fw === null || $fw->none;
                                    $rankBadgeUrl = $m->dienstgradModel?->badgeUrl();
                                    $profileUrl = BASE_PATH . 'personnel/profile?id=' . (int) $m->id;
                                ?>
                                    <tr data-ignis-row="<?= (int) $m->id ?>" data-href="<?= $profileUrl ?>" tabindex="0">
                                        <td data-label="Auswahl" data-mobile-select class="ignis-table__check"><input type="checkbox" data-ignis-select value="<?= (int) $m->id ?>" aria-label="<?= htmlspecialchars($m->fullname) ?> auswählen"></td>
                                        <td data-label="Dienstnummer" data-mobile-context><span class="ignis-mono"><?= htmlspecialchars($m->dienstnr) ?></span></td>
                                        <td data-label="Name" data-mobile-primary>
                                            <a class="ignis-entry" href="<?= $profileUrl ?>" data-mitarbeiter-card="<?= (int) $m->id ?>">
                                                <span class="ignis-avatar ignis-avatar--sm" aria-hidden="true"><?= htmlspecialchars(ignis_initials($m->fullname)) ?></span>
                                                <span class="ignis-entry__title"><?= htmlspecialchars($m->fullname) ?></span>
                                                <?php if ($m->dienstgradLabel() !== '-'): ?>
                                                    <span class="ignis-entry__meta"><?= htmlspecialchars($m->dienstgradLabel()) ?></span>
                                                <?php endif; ?>
                                            </a>
                                        </td>
                                        <td data-label="Dienstgrad" data-mobile-context>
                                            <?php include __DIR__ . '/../../assets/components/profiles/_rank-badge.php'; ?><?= htmlspecialchars($m->dienstgradLabel()) ?>
                                        </td>
                                        <td data-label="RD-Qualifikation">
                                            <?php if (!$isRdNone): ?>
                                                <span class="ignis-chip ignis-chip--category"><?= htmlspecialchars($m->rdQualiLabel()) ?></span>
                                            <?php else: ?>
                                                <span class="text-tertiary-text">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td data-label="FW-Qualifikation">
                                            <?php if (!$isFwNone): ?>
                                                <span class="ignis-chip ignis-chip--category"><?= htmlspecialchars($fwShort) ?></span> <small><?= htmlspecialchars($fwName) ?></small>
                                            <?php else: ?>
                                                <span class="text-tertiary-text">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td data-label="Einstellung"><?= htmlspecialchars($einstellungsdatum) ?></td>
                                        <td data-label="Aktionen" class="ignis-table__actions">
                                            <div class="ignis-row-actions">
                                                <a href="<?= $profileUrl ?>" class="ignis-btn ignis-btn--sm ignis-btn--ghost ignis-btn--icon" data-ignis-tooltip="Profil ansehen" aria-label="Profil ansehen">
                                                    <i class="fa-solid fa-eye"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        </div>
                        <?php require dirname(__DIR__) . '/partials/pagination.php'; ?>
                    </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
