<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Helpers\Flash;
use App\Helpers\UserHelper;
use App\Http\Requests\FormRequest;
use App\Http\Requests\IdRequest;
use App\Http\Requests\Mitarbeiter\CreateDocumentRequest;
use App\Http\Requests\Mitarbeiter\CreateMitarbeiterRequest;
use App\Http\Requests\Mitarbeiter\UpdateMitarbeiterRequest;
use App\Http\Requests\Personnel\AddNoteRequest;
use App\Http\Requests\Personnel\DeleteDocumentRequest;
use App\Http\Requests\Personnel\PersonnelSelectionRequest;
use App\Http\Requests\Personnel\UpdateFachdiensteRequest;
use App\Models\AmbSkill;
use App\Models\FdSkill;
use App\Models\Personnel;
use App\Models\PersonnelDocument;
use App\Models\PersonnelTitle;
use App\Models\Rank;
use App\Models\User;
use App\Notifications\NotificationManager;
use App\Personnel\AccountLink;
use App\Personnel\PersonalLogManager;
use App\Personnel\PersonnelQualifications;
use App\Plugins\PluginLoader;
use App\Support\ListQuery;
use App\Utils\AuditLogger;
use EmergencyForge\Http\Exceptions\ValidationException;
use EmergencyForge\Http\Response;
use Illuminate\Database\Capsule\Manager as Capsule;

/**
 * PersonnelController: Personalverwaltung (Mitarbeiter-Modul).
 */
class PersonnelController extends Controller
{
    /**
     * GET /personnel/list: Übersicht aktiver oder archivierter Mitarbeiter.
     *
     * Filter-Logik:
     *   - Es gibt einen "Archiv-Rank" (intra_mitarbeiter_dienstgrade.archive=1)
     *   - Mitarbeiter mit diesem Rank gelten als entlassen
     *   - ?archived → zeige nur Archivierte
     *   - ohne ?archived → zeige alle aktiven (nicht im Archiv-Rank)
     */
    public function index(): ?Response
    {
        $showArchive = isset($_GET['archived']) || isset($_GET['archiv']);

        $archiveDienstgradIds = Rank::query()
            ->where('archive', 1)
            ->pluck('id')
            ->all();

        // Sortieren, Suchen, Filtern und Blättern auf dem Server (ListQuery).
        // Dienstgrad und Qualifikationen sortieren nach ihrer Priorität, dafür
        // hängen die drei Tabellen per JOIN dran; die Filter nehmen die IDs.
        $list = ListQuery::fromQuery($_GET, [
            'dienstnr'   => 'intra_mitarbeiter.dienstnr',
            'name'       => 'intra_mitarbeiter.fullname',
            'dienstgrad' => 'dg.priority',
            'rd'         => 'rd.priority',
            'fw'         => 'fw.priority',
            'einstdatum' => 'intra_mitarbeiter.einstdatum',
        ], 'einstdatum', 'asc', 25, ['dg', 'rd', 'fw', 'archived', 'archiv']);

        $query = $showArchive
            ? Personnel::archived($archiveDienstgradIds)
            : Personnel::active($archiveDienstgradIds);
        $query->with(['dienstgradModel', 'rdQualiModel', 'fwQualiModel'])
            ->leftJoin('intra_mitarbeiter_dienstgrade as dg', 'intra_mitarbeiter.dienstgrad', '=', 'dg.id')
            ->leftJoin('intra_mitarbeiter_rdquali as rd', 'intra_mitarbeiter.qualird', '=', 'rd.id')
            ->leftJoin('intra_mitarbeiter_fwquali as fw', 'intra_mitarbeiter.qualifw2', '=', 'fw.id')
            ->select('intra_mitarbeiter.*');
        if ($list->q !== '') {
            $query->where(function ($q) use ($list) {
                $q->where('intra_mitarbeiter.fullname', 'LIKE', $list->like())
                    ->orWhere('intra_mitarbeiter.dienstnr', 'LIKE', $list->like());
            });
        }
        foreach (['dg' => 'intra_mitarbeiter.dienstgrad', 'rd' => 'intra_mitarbeiter.qualird', 'fw' => 'intra_mitarbeiter.qualifw2'] as $key => $column) {
            if ($list->filter($key) !== '') {
                $query->where($column, (int) $list->filter($key));
            }
        }

        if (($_GET['export'] ?? '') === 'csv') {
            /** @var \Illuminate\Support\Collection<int, Personnel> $rows */
            $rows = $list->order($query)->get();

            return $this->exportCsv($rows);
        }

        $mitarbeiter = $list->paginate($query);

        $dienstgrade = Rank::active()->get();
        $rdQualis    = AmbSkill::query()->orderBy('priority')->get();
        $fwQualis    = FdSkill::query()->orderBy('priority')->get();

        $this->renderView('personnel/list', [
            'mitarbeiter' => $mitarbeiter,
            'dienstgrade' => $dienstgrade,
            'rdQualis'    => $rdQualis,
            'fwQualis'    => $fwQualis,
            'showArchive' => $showArchive,
            'list'        => $list,
        ]);

        return null;
    }

    /**
     * GET /personnel/list?export=csv: die gefilterte Liste als CSV, dieselben
     * Spalten wie die Tabelle. Vorher baute der Browser die Datei aus den
     * sichtbaren DataTables-Zeilen; seit die Liste seitenweise kommt, muss
     * der Export den ganzen Filterstand nehmen.
     *
     * @param \Illuminate\Support\Collection<int, Personnel> $rows
     */
    private function exportCsv(\Illuminate\Support\Collection $rows): Response
    {
        $cell = static fn (string $value): string => '"' . str_replace('"', '""', $value) . '"';
        $lines = ['Dienstnummer;Name;Dienstgrad;RD-Qualifikation;FW-Qualifikation;Einstellungsdatum'];
        foreach ($rows as $m) {
            $rd = $m->rdQualiModel;
            $fw = $m->fwQualiModel;
            $lines[] = implode(';', array_map($cell, [
                (string) $m->dienstnr,
                (string) $m->fullname,
                $m->dienstgradLabel(),
                ($rd === null || $rd->none) ? '-' : $m->rdQualiLabel(),
                ($fw === null || $fw->none) ? '-' : (string) $fw->shortname,
                $m->einstdatum->format('d.m.Y'),
            ]));
        }

        return new Response(
            status: 200,
            body: "\xEF\xBB\xBF" . implode("\n", $lines) . "\n",
            headers: [
                'Content-Type'        => 'text/csv; charset=utf-8',
                'Content-Disposition' => 'attachment; filename="mitarbeiter_export_' . date('Y-m-d') . '.csv"',
            ],
        );
    }

    /**
     * POST /personnel/bulk/export: die angehakten Zeilen als CSV, gleiche
     * Spalten wie der Export der ganzen Liste.
     */
    public function bulkExport(): Response
    {
        $ids = $this->selection()['ids'];
        /** @var \Illuminate\Support\Collection<int, Personnel> $rows */
        $rows = Personnel::query()
            ->with(['dienstgradModel', 'rdQualiModel', 'fwQualiModel'])
            ->whereIn('id', $ids)
            ->orderBy('einstdatum')
            ->get();

        return $this->exportCsv($rows);
    }

    /**
     * POST /personnel/bulk/rank: setzt den Dienstgrad der angehakten
     * Mitarbeiter, mit demselben Log-Eintrag wie die Akte (update()).
     */
    public function bulkRank(): void
    {
        $selection = $this->selection();
        $rank = Rank::query()->where('archive', 0)->find($selection['dienstgrad']);
        if ($rank === null) {
            Flash::error('Unbekannter Dienstgrad.');
            $this->backToList();
        }

        $count = $this->applyRank($selection['ids'], $rank);
        Flash::success($count === 1 ? "Dienstgrad auf „{$rank->name}\" gesetzt." : "{$count} Mitarbeitende auf „{$rank->name}\" gesetzt.");
        $this->backToList();
    }

    /**
     * POST /personnel/bulk/archive: archivieren heißt in ignis, den
     * Archiv-Dienstgrad zu setzen (siehe index()). Gibt es mehrere, gilt
     * der mit der kleinsten Priorität.
     */
    public function bulkArchive(): void
    {
        $ids = $this->selection()['ids'];
        $rank = Rank::query()->where('archive', 1)->orderBy('priority')->first();
        if ($rank === null) {
            Flash::error('Es gibt keinen Archiv-Dienstgrad. Lege unter Einstellungen > Dienstgrade einen an.');
            $this->backToList();
        }

        $count = $this->applyRank($ids, $rank);
        Flash::success($count === 1 ? 'Mitarbeiter archiviert.' : "{$count} Mitarbeitende archiviert.");
        $this->backToList();
    }

    /**
     * @param list<int> $ids
     * @return int Anzahl der gefundenen Mitarbeiter
     */
    private function applyRank(array $ids, Rank $rank): int
    {
        /** @var list<Personnel> $people */
        $people = Personnel::query()->whereIn('id', $ids)->get()->all();
        if ($people === []) {
            Flash::error('Niemand ausgewählt.');
            $this->backToList();
        }

        $edituser   = (new UserHelper())->getCurrentUserFullnameForAction();
        $logManager = new PersonalLogManager();
        $rankNames  = Rank::query()->pluck('name', 'id');
        foreach ($people as $person) {
            if ((int) $person->dienstgrad === (int) $rank->id) {
                continue;
            }
            $logManager->logRankChange((int) $person->id, (string) ($rankNames[$person->dienstgrad] ?? '?'), (string) $rank->name, $edituser);
            $person->dienstgrad = (int) $rank->id;
            $person->save();
            app(\App\Events\EventDispatcher::class)->fire(new \App\Events\PersonnelSaved((int) $person->id));
        }

        return count($people);
    }

    /**
     * @return array{ids: list<int>, dienstgrad: int}
     */
    private function selection(): array
    {
        try {
            return PersonnelSelectionRequest::validate($_POST);
        } catch (ValidationException $e) {
            Flash::error($e->firstError() ?? 'Ungültige Eingabe.');
            $this->backToList();
        }
    }

    /**
     * GET /personnel/profile?id=X: Mitarbeiter-Detail mit Inline-Editor,
     * Kommentaren, Logs, Dokumenten und Fachdienste-Modal.
     *
     * Die View bindet eine Reihe alter Partials ein (assets/components/profiles/*),
     * die als lokale Variablen im Scope $row, $dginfo, $rdginfo, $fwginfo,
     * $geburtstag, $einstellungsdatum, $bfqualtext, $dienstgradText, $rdqualtext,
     * $accountStatus, $panelakte und $pendingInvite erwarten. Wir bauen
     * diesen Scope-Vertrag explizit auf, damit die Partials weiter funktionieren
     * ohne sie selbst migrieren zu müssen.
     */
    /**
     * Liefert das Hover-Card-Fragment (HTML) für einen Mitarbeiter.
     * Wird vom JS-Modul user-hover-card.js per fetch geholt und in eine
     * ignis-popover-Instanz geschoben. Auth: gleiche Sicht-Permission
     * wie die Mitarbeiter-Liste.
     */
    public function card(\EmergencyForge\Http\Request $request, string $id): \EmergencyForge\Http\Response
    {
        $this->requireAuth();
        \App\Auth\Gate::authorize('personnel.viewList');

        $idInt = (int) $id;
        if ($idInt <= 0) {
            return \EmergencyForge\Http\Response::html('Ungültige ID.', 400);
        }

        /** @var Personnel|null $mitarbeiter */
        $mitarbeiter = Personnel::query()
            ->with(['dienstgradModel', 'rdQualiModel', 'fwQualiModel'])
            ->find($idInt);

        if ($mitarbeiter === null) {
            return \EmergencyForge\Http\Response::html('Mitarbeiter nicht gefunden.', 404);
        }

        return $this->renderMitarbeiterCard($mitarbeiter);
    }

    /**
     * GET /api/personnel/by-service-number/{nr}/card: Hover-Card-Fragment
     * gelookupt per Dienstnummer statt per Datenbank-ID.
     *
     * Verwendung: Templates rendern Dienstnr-Strings (z.B. Tabellen,
     * Einsatz-Listen) oft ohne ID. Die Card wird dann ueber das Attribut
     * `data-dienstnr-card="042"` getriggert (siehe user-hover-card.js).
     * Selber Output wie `card()`, einfach ein zweiter Lookup-Pfad.
     */
    public function cardByDienstnr(\EmergencyForge\Http\Request $request, string $nr): \EmergencyForge\Http\Response
    {
        $this->requireAuth();
        \App\Auth\Gate::authorize('personnel.viewList');

        $dienstnr = trim($nr);
        if ($dienstnr === '') {
            return \EmergencyForge\Http\Response::html('Ungültige Dienstnummer.', 400);
        }

        /** @var Personnel|null $mitarbeiter */
        $mitarbeiter = Personnel::query()
            ->with(['dienstgradModel', 'rdQualiModel', 'fwQualiModel'])
            ->where('dienstnr', $dienstnr)
            ->first();

        if ($mitarbeiter === null) {
            return \EmergencyForge\Http\Response::html('Dienstnummer nicht gefunden.', 404);
        }

        return $this->renderMitarbeiterCard($mitarbeiter);
    }

    private function renderMitarbeiterCard(Personnel $mitarbeiter): \EmergencyForge\Http\Response
    {
        $profileUrl = (defined('BASE_PATH') ? BASE_PATH : '/') . 'personnel/profile?id=' . (int) $mitarbeiter->id;

        ob_start();
        include __DIR__ . '/../../../assets/components/profiles/_hover-card.php';
        return \EmergencyForge\Http\Response::html((string) ob_get_clean());
    }

    public function show(): void
    {

        $id = (int) ($_GET['id'] ?? 0);
        if ($id <= 0) {
            Flash::set('error', 'invalid-id');
            $this->redirect('index');
        }

        /** @var Personnel|null $mitarbeiter */
        $mitarbeiter = Personnel::query()
            ->with(['dienstgradModel', 'rdQualiModel', 'fwQualiModel', 'titel'])
            ->find($id);

        if ($mitarbeiter === null) {
            Flash::set('error', 'not-found');
            $this->redirect('personnel/list');
        }

        // Account-Status für die Status-Card oben in der View ermitteln
        // (verknüpftes Konto, offene Einladung für diesen Mitarbeiter, oder kein Konto)
        $accountStatus = 'none';
        $panelakte     = null;
        $pendingInvite = null;
        $linkCandidates = [];

        $linked = AccountLink::userFor((int) $mitarbeiter->id);
        if ($linked !== null) {
            $panelakte     = [
                'id'       => (int) $linked->id,
                'username' => (string) $linked->username,
                'fullname' => $mitarbeiter->fullname,
            ];
            $accountStatus = $linked->is_active ? 'active' : 'inactive';
        } else {
            $pending = Capsule::table('intra_registration_codes')
                ->where('is_used', 0)
                ->where('mitarbeiter_id', $mitarbeiter->id)
                ->where(function ($q) {
                    $q->whereNull('expires_at')
                      ->orWhere('expires_at', '>', Capsule::connection()->raw('NOW()'));
                })
                ->orderBy('created_at', 'desc')
                ->limit(1)
                ->first();

            if ($pending) {
                $pendingInvite = (array) $pending;
                $accountStatus = 'pending';
            }

            // Freie Konten für "Konto verknüpfen"; das eigene fehlt, es lässt sich nicht umhängen.
            if (\App\Auth\Gate::allows('user.update')) {
                $linkCandidates = User::query()
                    ->whereNull('aktenid')
                    ->where('is_active', 1)
                    ->where('id', '!=', (int) ($_SESSION['userid'] ?? 0))
                    ->orderBy('username')
                    ->get(['id', 'username', 'fullname']);
            }
        }

        // Scope-Variablen für die Partials. Die greifen via $row['fullname']
        // etc. zu, statt aufs Eloquent-Model.
        $row = $mitarbeiter->getAttributes();

        $dginfo  = $mitarbeiter->dienstgradModel?->getAttributes() ?? [];
        $rdginfo = $mitarbeiter->rdQualiModel?->getAttributes() ?? ['none' => 1];
        $fwginfo = $mitarbeiter->fwQualiModel?->getAttributes() ?? ['none' => 1, 'shortname' => '-'];

        $bfqualtext = $fwginfo['shortname'] ?? '-';
        $dienstgradText = $mitarbeiter->dienstgradLabel();
        $rdqualtext     = $mitarbeiter->rdQualiLabel();

        $geburtstag        = $mitarbeiter->gebdatum?->format('d.m.Y') ?? '';
        $einstellungsdatum = $mitarbeiter->einstdatum?->format('d.m.Y') ?? '';

        // Legacy-Scope-Variablen für die Partials in assets/components/profiles/:
        //   $openedID:    die ID des angezeigten Profils (auch für hidden inputs in modals)
        //   $editdg:      Rank-ID des aktuell EINGELOGGTEN Users (sein eigenes Profil)
        //   $edituseric:  fullname des aktuell eingeloggten Users (für Audit-Anzeigen)
        // Wenn der eingeloggte User selbst kein Mitarbeiter-Profil hat, bleiben
        // editdg = null und edituseric = 'Unbekannt Unbekannt'. Die Partials
        // zeigen dann eine Warnung, dass Profildaten fehlen.
        $openedID    = $id;
        $editdg      = null;
        $edituseric  = 'Unbekannt Unbekannt';

        $ownProfile = AccountLink::current();
        if ($ownProfile !== null) {
            $editdg     = $ownProfile->dienstgrad;
            $edituseric = $ownProfile->fullname;
        }

        $this->renderView('personnel/profile', [
            'mitarbeiter'       => $mitarbeiter,
            'row'               => $row,
            'dginfo'            => $dginfo,
            'rdginfo'           => $rdginfo,
            'fwginfo'           => $fwginfo,
            'bfqualtext'        => $bfqualtext,
            'dienstgradText'    => $dienstgradText,
            'rdqualtext'        => $rdqualtext,
            'geburtstag'        => $geburtstag,
            'einstellungsdatum' => $einstellungsdatum,
            'accountStatus'     => $accountStatus,
            'panelakte'         => $panelakte,
            'pendingInvite'     => $pendingInvite,
            'linkCandidates'    => $linkCandidates,
            'titelOptions'      => PersonnelTitle::options(),
            'openedID'          => $openedID,
            'editdg'            => $editdg,
            'edituseric'        => $edituseric,
            'pluginCards'       => app(PluginLoader::class)->profileCards(),
        ]);
    }

    /**
     * POST /personnel/profile (new=1): Legacy Update-Form.
     *
     * Wird in der aktuellen UI praktisch nicht mehr aufgerufen (Inline-Edit
     * läuft über api/personnel/update-profile.php), aber der Endpoint bleibt
     * für Bookmarks/externe Tools erhalten. Validierung via FormRequest,
     * Diff-Audits an den PersonalLogManager.
     */
    public function update(): void
    {

        // Die Kennung für den Rücksprung muss vorher feststehen: ein
        // zweites validate() nach dem Fehler würde die Eingabe für old()
        // wieder aus der Sitzung räumen.
        try {
            $profileId = IdRequest::validate($_POST)['id'];
        } catch (ValidationException) {
            $profileId = 0;
        }

        try {
            $data = UpdateMitarbeiterRequest::validate($_POST);
        } catch (ValidationException $e) {
            Flash::error($e->firstError() ?? 'Ungültige Eingabe.');
            $this->redirect('personnel/profile?id=' . $profileId);
        }

        /** @var Personnel|null $mitarbeiter */
        $mitarbeiter = Personnel::find($data['id']);
        if ($mitarbeiter === null) {
            Flash::error('Mitarbeiter nicht gefunden.');
            $this->redirect('personnel/list');
        }

        $userHelper = new UserHelper();
        $edituser   = $userHelper->getCurrentUserFullnameForAction();
        $logManager = new PersonalLogManager();

        // Rang-Wechsel logging
        if ($mitarbeiter->dienstgrad !== $data['dienstgrad']) {
            $oldName = Rank::find($mitarbeiter->dienstgrad)->name ?? '?';
            $newName = Rank::find($data['dienstgrad'])->name ?? '?';
            $logManager->logRankChange($mitarbeiter->id, $oldName, $newName, $edituser);
            $mitarbeiter->dienstgrad = $data['dienstgrad'];
        }

        // Schreibt direkt in die Tabelle. Das Model bleibt dabei unberührt,
        // save() unten überschreibt die Stufen deshalb nicht.
        $qualifications = new PersonnelQualifications($logManager);
        $qualifications->set((int) $mitarbeiter->id, PersonnelQualifications::AREA_RD, $data['qualird'], $edituser);
        $qualifications->set((int) $mitarbeiter->id, PersonnelQualifications::AREA_FW, $data['qualifw2'], $edituser);

        // Generische Datenänderung erkennen: wenn irgendetwas anderes anders
        // ist, wird ein "Profil bearbeitet"-Eintrag geschrieben.
        $dataChanged = (
            $mitarbeiter->fullname   !== $data['fullname']   ||
            (string) $mitarbeiter->gebdatum?->format('Y-m-d') !== $data['gebdatum'] ||
            (string) $mitarbeiter->discordtag !== $data['discordtag'] ||
            (string) $mitarbeiter->telefonnr  !== $data['telefonnr']  ||
            $mitarbeiter->dienstnr   !== $data['dienstnr']   ||
            $mitarbeiter->geschlecht !== $data['geschlecht'] ||
            (string) $mitarbeiter->zusatz     !== $data['zusatzqual'] ||
            (string) ($mitarbeiter->pfp ?? '') !== $data['pfp']       ||
            (defined('CHAR_ID') && CHAR_ID && $mitarbeiter->charakterid !== $data['charakterid'])
        );

        if ($dataChanged) {
            $mitarbeiter->fullname   = $data['fullname'];
            $mitarbeiter->gebdatum   = $data['gebdatum'];
            $mitarbeiter->discordtag = $data['discordtag'] !== '' ? $data['discordtag'] : null;
            $mitarbeiter->telefonnr  = $data['telefonnr'];
            $mitarbeiter->dienstnr   = $data['dienstnr'];
            $mitarbeiter->geschlecht = $data['geschlecht'];
            $mitarbeiter->zusatz     = $data['zusatzqual'];
            $mitarbeiter->pfp        = $data['pfp'] !== '' ? $data['pfp'] : '/assets/img/empty_user.png';
            if (defined('CHAR_ID') && CHAR_ID) {
                $mitarbeiter->charakterid = $data['charakterid'];
            }
            $mitarbeiter->save();
            $logManager->logProfileModification($mitarbeiter->id, $edituser);
        } else {
            $mitarbeiter->save();
        }
        app(\App\Events\EventDispatcher::class)->fire(new \App\Events\PersonnelSaved((int) $mitarbeiter->id));

        $this->redirect('personnel/profile?id=' . $mitarbeiter->id);
    }

    /**
     * POST /personnel/profile (new=4): Fachdienste-JSON-Update.
     */
    public function updateFachdienste(): void
    {
        try {
            $data = UpdateFachdiensteRequest::validate($_POST);
        } catch (ValidationException $e) {
            Flash::error($e->firstError() ?? 'Ungültige Eingabe.');
            $this->redirect('personnel/list');
        }

        $id = (int) ($_GET['id'] ?? $data['id']);
        if ($id <= 0) {
            $this->redirect('personnel/list');
        }

        if (Personnel::find($id) === null) {
            $this->redirect('personnel/list');
        }

        $editor = (new UserHelper())->getCurrentUserFullnameForAction();
        if ((new PersonnelQualifications())->setDepartments($id, $data['fachdienste'], $editor)) {
            app(\App\Events\EventDispatcher::class)->fire(new \App\Events\PersonnelSaved($id));
        }

        $this->redirect('personnel/profile?id=' . $id);
    }

    /**
     * POST /personnel/profile (new=5): Notiz/Comment hinzufügen.
     */
    public function addNote(): void
    {
        try {
            $data = AddNoteRequest::validate($_POST);
        } catch (ValidationException $e) {
            Flash::error($e->firstError() ?? 'Ungültige Eingabe.');
            $this->redirect('personnel/list');
        }

        $id = (int) ($_GET['id'] ?? $data['id']);
        if ($id <= 0) {
            $this->redirect('personnel/list');
        }

        $content = $data['content'];
        // noteType ist eine PersonalLogManager::TYPE_*-Konstante:
        //   0 = TYPE_NOTE (allgemeine Notiz), 1 = TYPE_POSITIVE, 2 = TYPE_NEGATIVE
        // Wir akzeptieren alle drei Werte explizit. `> 0` würde die allgemeine
        // Notiz (=0) fälschlich rausfiltern.
        $type = $data['noteType'];
        $allowedTypes = [
            PersonalLogManager::TYPE_NOTE,
            PersonalLogManager::TYPE_POSITIVE,
            PersonalLogManager::TYPE_NEGATIVE,
        ];

        if ($content !== '' && in_array($type, $allowedTypes, true)) {
            $userHelper = new UserHelper();
            (new PersonalLogManager())->addNote(
                $id,
                $type,
                $content,
                $userHelper->getCurrentUserFullnameForAction()
            );
        }

        $this->redirect('personnel/profile?id=' . $id);
    }

    /**
     * POST /personnel/profile (new=6): Dokument für Mitarbeiter erstellen.
     *
     * Schreibt einen Eintrag in `intra_mitarbeiter_dokumente` und sendet eine
     * Notification an den Empfänger, sofern mit ihm ein Konto verknüpft
     * ist. Die PDF-Generierung passiert auf der Folge-Seite
     * (`assets/functions/docredir.php?docid=...`).
     */
    public function createDocument(): void
    {
        try {
            $data = CreateDocumentRequest::validate($_POST);
        } catch (ValidationException $e) {
            Flash::error($e->firstError() ?? 'Ungültige Eingabe.');
            $this->redirect('personnel/list');
        }

        $profileId = $data['profileid'];
        $docType   = $data['docType'];

        /** @var Personnel|null $mitarbeiter */
        $mitarbeiter = Personnel::find($profileId);
        if ($mitarbeiter === null) {
            Flash::error('Mitarbeiter nicht gefunden.');
            $this->redirect('personnel/list');
        }

        // Eindeutige docid generieren (7-stellig, wie Legacy)
        do {
            $docId  = (string) random_int(1000000, 9999999);
            $exists = Capsule::table('intra_mitarbeiter_dokumente')->where('docid', $docId)->exists();
        } while ($exists);

        Capsule::table('intra_mitarbeiter_dokumente')->insert([
            'docid'             => $docId,
            'type'              => $docType,
            'anrede'            => $data['anrede'],
            'erhalter'          => $data['erhalter'],
            'inhalt'            => $data['inhalt'],
            'suspendtime'       => $data['suspendtime'],
            'erhalter_gebdat'   => $data['erhalter_gebdat'],
            'erhalter_rang'     => $data['erhalter_rang'],
            'erhalter_rang_rd'  => $data['erhalter_rang_rd'],
            'erhalter_quali'    => $data['erhalter_quali'],
            'ausstellungsdatum' => $data['ausstellungsdatum'],
            'ausstellerid'      => $data['ausstellerid'],
            'aussteller_user_id' => (int) $_SESSION['userid'],
            'profileid'         => $profileId,
            'aussteller_name'   => $data['aussteller_name'],
            'aussteller_rang'   => $data['aussteller_rang'],
            'discordid'         => $mitarbeiter->discordtag,
        ]);

        $userHelper = new UserHelper();
        (new PersonalLogManager())->logDocumentCreation(
            $profileId,
            (int) $docId,
            $userHelper->getCurrentUserFullnameForAction()
        );

        // Notification an den Empfänger (sofern ein Konto verknüpft ist)
        $recipientUserId = AccountLink::userFor((int) $mitarbeiter->id)?->id;
        if ($recipientUserId) {
            $notificationManager = new NotificationManager();
            $docTypeNames = [
                1  => 'Beförderungsurkunde',
                2  => 'Ernennungsurkunde',
                3  => 'Entlassungsurkunde',
                4  => 'Zertifikat',
                5  => 'Fachlehrgangszertifikat',
                6  => 'Ausbildungszertifikat',
                7  => 'Abmahnung',
                8  => 'Kündigung',
                9  => 'Dienstenthebung',
                10 => 'Dienstentfernung',
            ];
            $docTypeName = $docTypeNames[(int) $docType] ?? 'Dokument';

            $notificationManager->create(
                $recipientUserId,
                'dokument',
                'Neues Dokument erstellt',
                "Ein neues Dokument ({$docTypeName} #{$docId}) wurde für Sie erstellt.",
                BASE_PATH . "personnel/document-view?docid={$docId}"
            );
        }

        // Redirect zum Dokument-Viewer (PDF-Renderer + Toolbar).
        header('Location: ' . BASE_PATH . 'personnel/document-view?docid=' . $docId, true, 302);
        exit;
    }

    /**
     * GET /personnel/create: das Anlage-Formular, als Seite oder als
     * Fragment im Drawer (assets/js/ui/drawer-form.js).
     */
    public function create(): void
    {
        if (\App\Auth\Gate::denies('personnel.create')) {
            Flash::set('error', 'no-permissions');
            $this->redirect('personnel/list');
        }

        $this->renderView('personnel/create', [
            'dienstgrade' => Rank::query()->where('archive', 0)->orderBy('priority')->get(),
            'titel'       => PersonnelTitle::query()->orderBy('priority')->orderBy('name')->get(),
        ]);
    }

    /**
     * POST /personnel/create: legt den Mitarbeiter an. Ein normaler
     * Formular-Post: bei ungültiger Eingabe zurück aufs Formular mit der
     * Eingabe (old()) und der Meldung, bei Erfolg weiter zum Profil.
     * Vor I7 war das ein JSON-Endpunkt für das Modal der Liste.
     */
    public function store(): void
    {
        if (\App\Auth\Gate::denies('personnel.create')) {
            Flash::set('error', 'no-permissions');
            $this->redirect('personnel/list');
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('personnel/list');
        }

        try {
            $data = CreateMitarbeiterRequest::validate($_POST);
        } catch (ValidationException $e) {
            \App\Support\FormErrors::remember('personnel.create', $e->errors());
            Flash::error($e->firstError() ?? 'Ungültige Eingabe.');
            $this->redirect('personnel/create');
        }

        // Conditional Charakter-ID-Pflicht: nur wenn CHAR_ID-Konstante aktiv ist
        if (defined('CHAR_ID') && CHAR_ID && $data['charakterid'] === '') {
            FormRequest::rememberInput($_POST);
            \App\Support\FormErrors::remember('personnel.create', ['charakterid' => 'Bitte die Charakter-ID angeben.']);
            Flash::error('Bitte alle erforderlichen Felder ausfüllen.');
            $this->redirect('personnel/create');
        }

        // Dienstnummer-Eindeutigkeit prüfen
        if (Personnel::query()->where('dienstnr', $data['dienstnr'])->exists()) {
            FormRequest::rememberInput($_POST);
            \App\Support\FormErrors::remember('personnel.create', ['dienstnr' => 'Diese Dienstnummer ist bereits vergeben.']);
            Flash::error('Diese Dienstnummer ist bereits vergeben.');
            $this->redirect('personnel/create');
        }

        // Default-Quali-IDs ("Keine"-Einträge)
        $defaultRdQualiId = AmbSkill::query()->where('none', 1)->value('id') ?? 0;
        $defaultFwQualiId = FdSkill::query()->where('none', 1)->value('id') ?? 0;

        $mitarbeiter = new Personnel();
        $mitarbeiter->fullname    = $data['fullname'];
        $mitarbeiter->titel_id    = PersonnelTitle::existingId($data['titel_id']);
        $mitarbeiter->gebdatum    = $data['gebdatum'];
        $mitarbeiter->dienstgrad  = $data['dienstgrad'];
        $mitarbeiter->geschlecht  = $data['geschlecht'];
        $mitarbeiter->discordtag  = $data['discordtag'];
        $mitarbeiter->telefonnr   = $data['telefonnr'];
        $mitarbeiter->dienstnr    = $data['dienstnr'];
        $mitarbeiter->einstdatum  = $data['einstdatum'];
        $mitarbeiter->qualifw2    = $defaultFwQualiId;
        $mitarbeiter->qualird     = $defaultRdQualiId;
        if (defined('CHAR_ID') && CHAR_ID) {
            $mitarbeiter->charakterid = $data['charakterid'];
        }

        try {
            $mitarbeiter->save();
        } catch (\Throwable $e) {
            FormRequest::rememberInput($_POST);
            Flash::error('Fehler: ' . $e->getMessage());
            $this->redirect('personnel/create');
        }

        // Personal-Log + Audit-Log
        $userHelper = new UserHelper();
        $edituser   = $userHelper->getCurrentUserFullnameForAction();

        (new PersonalLogManager())->logProfileCreation((int) $mitarbeiter->id, $edituser);
        app(\App\Events\EventDispatcher::class)->fire(new \App\Events\PersonnelSaved((int) $mitarbeiter->id));
        (new AuditLogger())->log(
            (int) $_SESSION['userid'],
            'Mitarbeiter erstellt',
            'Name: ' . $data['fullname'] . ', Dienstnummer: ' . $data['dienstnr'],
            'Mitarbeiter',
            1
        );

        Flash::success('Mitarbeiter erfolgreich erstellt!');
        $this->redirect('personnel/profile?id=' . (int) $mitarbeiter->id . '&new_created=1');
    }

    /**
     * POST /personnel/delete (id): Mitarbeiter komplett löschen.
     */
    public function destroy(): void
    {

        try {
            $id = IdRequest::validate($_POST)['id'];
        } catch (ValidationException) {
            Flash::set('error', 'invalid-id');
            $this->redirect('personnel/list');
        }

        $deleted = Personnel::query()->where('id', $id)->delete();

        if ($deleted > 0) {
            app(\App\Events\EventDispatcher::class)->fire(new \App\Events\PersonnelDeleted($id));
            Flash::set('personal', 'deleted');
            (new AuditLogger())->log(
                (int) $_SESSION['userid'],
                'Mitarbeiter gelöscht [ID: ' . $id . ']',
                null,
                'Mitarbeiter',
                1
            );
        }

        $this->redirect('personnel/list');
    }

    /**
     * POST /personnel/comment-delete (id): Personal-Log-Eintrag löschen.
     */
    public function deleteComment(): void
    {

        try {
            $logId = IdRequest::validate($_POST)['id'];
        } catch (ValidationException) {
            Flash::set('error', 'invalid-id');
            $this->redirectBackOrIndex();
        }

        (new PersonalLogManager())->deleteEntry($logId);
        (new AuditLogger())->log(
            (int) $_SESSION['userid'],
            'Profil-Kommentar gelöscht [ID: ' . $logId . ']',
            null,
            'Mitarbeiter',
            1
        );

        $this->redirectBackOrIndex();
    }

    /**
     * GET /personnel/document-view?docid=X: PDF-Viewer mit Toolbar.
     *
     * Joint das Dokument mit Aussteller und Empfänger. Vorlage und
     * Kategorie kommen nicht mehr dazu: die Tabellen des alten
     * Canvas-Systems sind weg, die Bezeichnung steht in
     * PersonnelDocument::TYPE_LABELS.
     */
    public function showDocument(): void
    {

        $docid = (string) ($_GET['docid'] ?? '');
        if ($docid === '') {
            Flash::set('error', 'Dokument-ID fehlt');
            $this->redirect('index');
        }

        $doc = Capsule::table('intra_mitarbeiter_dokumente as pd')
            ->leftJoin('intra_users as u', 'pd.aussteller_user_id', '=', 'u.id')
            ->leftJoin('intra_mitarbeiter as m', 'u.aktenid', '=', 'm.id')
            ->leftJoin('intra_mitarbeiter as emp', 'pd.profileid', '=', 'emp.id')
            ->where('pd.docid', $docid)
            ->select(
                'pd.*',
                Capsule::connection()->raw('IFNULL(pd.is_archived, 0) as is_archived'),
                Capsule::connection()->raw("COALESCE(pd.aussteller_name, m.fullname, u.fullname, 'Unbekannt') as ersteller_name"),
                'emp.fullname as empfaenger_fullname',
                'emp.id as empfaenger_id'
            )
            ->first();

        if ($doc === null) {
            Flash::set('error', 'Dokument nicht gefunden');
            $this->redirect('index');
        }

        // Berechtigung: Eigenes Dokument oder personnel.documents.* Permission
        $isOwnDoc = \App\Models\PersonnelDocument::issuedByCurrentUser($doc->aussteller_user_id, $doc->ausstellerid);
        if (!$isOwnDoc && !\App\Auth\Gate::allows('personnel.viewDoc')) {
            Flash::set('error', 'no-permissions');
            $this->redirect('index');
        }

        $canManage = \App\Auth\Gate::allows('personnel.manageDocs');
        $typLabel  = \App\Models\PersonnelDocument::typeLabel((int) $doc->type);

        $pdfRelativePath = BASE_PATH . 'storage/documents/' . $doc->docid . '.pdf';
        $pdfAbsolutePath = dirname(__DIR__, 3) . '/storage/documents/' . basename((string) $doc->docid) . '.pdf';
        $pdfExists       = is_file($pdfAbsolutePath);
        $isArchived      = !empty($doc->is_archived);
        $austdatum       = $doc->ausstellungsdatum ? date('d.m.Y', strtotime($doc->ausstellungsdatum)) : '-';

        $backUrl = $doc->empfaenger_id
            ? BASE_PATH . 'personnel/profile?id=' . (int) $doc->empfaenger_id . '#documents'
            : BASE_PATH;

        $this->renderView('personnel/document-view', [
            'doc'        => $doc,
            'typLabel'   => $typLabel,
            'pdfUrl'     => $pdfRelativePath,
            'pdfExists'  => $pdfExists,
            'isArchived' => $isArchived,
            'austdatum'  => $austdatum,
            'backUrl'    => $backUrl,
            'canManage'  => $canManage,
        ]);
    }

    /**
     * POST /personnel/document-delete: Dokument endgültig löschen.
     *
     * Erfordert CSRF-Token + personnel.documents.manage. Löscht die PDF-Datei
     * im Storage UND den DB-Eintrag.
     */
    public function deleteDocument(): void
    {

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Flash::set('error', 'Ungueltige Anfrage');
            $this->redirectBackOrIndex();
        }

        $token = (string) ($_POST['csrf_token'] ?? '');
        if (!\App\Security\CsrfProtection::validateToken($token)) {
            Flash::set('error', 'Ungültiger Sicherheitstoken. Bitte versuche es erneut.');
            $this->redirectBackOrIndex();
        }

        try {
            ['docid' => $docid, 'pid' => $pid] = DeleteDocumentRequest::validate($_POST);
        } catch (ValidationException $e) {
            Flash::error($e->firstError() ?? 'Ungültige Eingabe.');
            $this->redirectBackOrIndex();
        }

        if ($docid === '') {
            Flash::set('error', 'Dokument-ID fehlt');
            $this->redirectBackOrIndex();
        }

        // PDF-Datei löschen (basename als Schutz vor Path-Traversal)
        $pdfPath = dirname(__DIR__, 3) . '/storage/documents/' . basename($docid) . '.pdf';
        if (is_file($pdfPath)) {
            @unlink($pdfPath);
        }

        // DB-Eintrag löschen
        PersonnelDocument::query()->where('docid', $docid)->delete();

        (new AuditLogger())->log(
            (int) $_SESSION['userid'],
            'Dokument gelöscht [ID: ' . $docid . ']',
            $pid !== '' ? $pid : null,
            'Mitarbeiter',
            1
        );

        Flash::set('success', 'Dokument wurde gelöscht');
        $this->redirectBackOrIndex();
    }

    // -----------------------------------------------------------------------
    //  Mitarbeiter-spezifische Helpers
    // -----------------------------------------------------------------------

    /**
     * Zurück zur Mitarbeiterliste mit Filtern und Seite, von der die
     * Aktionsleiste kam. Nur die Query des Referers, nie seine Adresse.
     */
    private function backToList(): never
    {
        $query = parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_QUERY);
        $this->redirect('personnel/list' . (is_string($query) && $query !== '' ? '?' . $query : ''));
    }

    /**
     * Redirect zum HTTP-Referer (wo der Klick herkam) oder Fallback zur
     * Index-Page. Wird von deleteComment() benutzt, weil der Comment auf
     * verschiedenen Pages stehen kann.
     */
    private function redirectBackOrIndex(): never
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        if ($referer !== '') {
            header('Location: ' . $referer);
            exit;
        }
        $this->redirect('index');
    }
}
