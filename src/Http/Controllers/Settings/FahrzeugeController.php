<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Auth\Gate;
use App\Helpers\Flash;
use App\Http\Controllers\Controller;
use App\Http\Requests\FormRequest;
use App\Http\Requests\Vehicles\CreateDefectRequest;
use App\Http\Requests\Vehicles\LoadoutActionRequest;
use App\Http\Requests\Vehicles\SaveVehicleRequest;
use App\Http\Requests\Vehicles\VehicleSelectionRequest;
use App\Models\Poi;
use App\Models\Vehicle;
use App\Support\Activity;
use App\Support\ListQuery;
use App\Utils\AuditLogger;
use App\Vehicles\DefectReporter;
use EmergencyForge\Http\Exceptions\ValidationException;
use EmergencyForge\Http\Request;
use EmergencyForge\Http\Response;
use Illuminate\Database\Capsule\Manager as Capsule;
use PDOException;

/**
 * FahrzeugeController: Fahrzeugverwaltung, Beladelisten, Defekt-Meldungen.
 *
 * Die View-Templates enthalten weiterhin inline-Datenladung (Eloquent), da
 * sie sehr umfangreiches HTML mit eingebetteten SQL-Queries haben. Der
 * Controller kümmert sich um Auth + die schreibenden CRUD-Endpunkte.
 */
class FahrzeugeController extends Controller
{
    // ── Vehicles CRUD ──────────────────────────────────────

    /**
     * GET /settings/vehicles/vehicles/index: Fahrzeugliste, sortiert,
     * gesucht und geblättert auf dem Server (ListQuery). Die offenen
     * Defekte kommen als Unterabfrage mit, damit sich danach sortieren lässt;
     * fehlt die Defekt-Tabelle noch (ältere Installation vor der Migration),
     * läuft die Liste ohne diese Spalte weiter.
     */
    public function index(): void
    {
        $this->requireAuth();
        $this->ensureView('index.php');

        $list = ListQuery::fromQuery($_GET, [
            'priority'    => 'f.priority',
            'name'        => 'f.name',
            'kennzeichen' => 'f.kennzeichen',
            'rd'          => 'f.rd_type',
            'defects'     => 'open_defects',
            'active'      => 'f.active',
            'readiness'   => 'f.readiness',
        ], 'priority', 'asc', 25, ['active', 'readiness']);

        $build = function (bool $withDefects, bool $filterActive = true, bool $filterReadiness = true) use ($list): \Illuminate\Database\Query\Builder {
            $query = Capsule::table('intra_fahrzeuge as f')->select(
                $withDefects
                    ? [
                        'f.*',
                        Capsule::connection()->raw("(SELECT COUNT(*) FROM intra_fahrzeuge_defects d WHERE d.vehicle_id = f.id AND d.status != 'resolved') AS open_defects"),
                        Capsule::connection()->raw("(SELECT MIN(d.vehicle_operable) FROM intra_fahrzeuge_defects d WHERE d.vehicle_id = f.id AND d.status != 'resolved') AS min_operable"),
                    ]
                    : ['f.*', Capsule::connection()->raw('0 AS open_defects'), Capsule::connection()->raw('NULL AS min_operable')]
            );
            if ($list->q !== '') {
                $query->where(function ($q) use ($list) {
                    $q->where('f.name', 'LIKE', $list->like())
                        ->orWhere('f.kennzeichen', 'LIKE', $list->like())
                        ->orWhere('f.identifier', 'LIKE', $list->like())
                        ->orWhere('f.veh_type', 'LIKE', $list->like());
                });
            }
            if ($filterActive && in_array($list->filter('active'), ['0', '1'], true)) {
                $query->where('f.active', (int) $list->filter('active'));
            }
            if ($filterReadiness && isset(Vehicle::READINESS[$list->filter('readiness')])) {
                $query->where('f.readiness', $list->filter('readiness'));
            }

            return $query;
        };

        try {
            $vehicles = $list->paginate($build(true));
        } catch (PDOException) {
            $vehicles = $list->paginate($build(false));
        }

        $byActive = ListQuery::countBy($build(false, false), 'f.active');
        // Der Balken zählt ohne eigenen Filter, sonst stünde neben dem gewählten Segment nur Null.
        try {
            $byReadiness = ListQuery::countBy($build(false, true, false), 'f.readiness');
        } catch (PDOException) {
            $byReadiness = [];
        }

        $this->renderView('settings/vehicles/vehicles/index', [
            'vehicles'  => $vehicles->map(static fn ($row) => (array) $row),
            'list'      => $list,
            'counts'    => ['' => array_sum($byActive)] + $byActive,
            'readiness' => $byReadiness,
        ]);
    }

    /**
     * GET /settings/vehicles/vehicles/{id}: die Fahrzeugseite nach dem
     * Detailmuster: Register Mängel (offene zuerst), Beladung des Typs und
     * taktisches Zeichen, Seitenspalte mit Stammdaten und der Aktivität aus
     * dem Audit-Log (App\Support\Activity). Recht wie die Liste; ein
     * unbekanntes Fahrzeug führt mit Meldung zur Liste zurück.
     */
    public function show(Request $request, string $id): void
    {
        $this->requireAuth();
        $this->ensureView('index.php');

        $vehicle = Capsule::table('intra_fahrzeuge')->where('id', (int) $id)->first();
        if ($vehicle === null) {
            Flash::set('vehicle', 'not-found');
            $this->redirect('settings/vehicles/vehicles/index');
        }
        $vehicle = (array) $vehicle;

        // Mängel mit Melder, offene zuerst (Reihenfolge wie die Mängelliste);
        // ohne die Tabelle (Installation vor der Migration) bleibt das
        // Register leer.
        $defects = [];
        $openDefects = 0;
        try {
            $defects = Capsule::table('intra_fahrzeuge_defects as d')
                ->leftJoin('intra_users as u', 'd.reported_by', '=', 'u.id')
                ->leftJoin('intra_mitarbeiter as m', 'u.aktenid', '=', 'm.id')
                ->where('d.vehicle_id', (int) $id)
                ->orderByRaw("FIELD(d.status, 'open', 'in_progress', 'deferred', 'resolved')")
                ->orderByRaw("CASE WHEN d.status != 'resolved' THEN d.vehicle_operable END ASC")
                ->orderByDesc('d.created_at')
                ->orderByDesc('d.id')
                ->get(['d.*', Capsule::connection()->raw('COALESCE(m.fullname, u.username) AS reporter_name')])
                ->map(static fn ($row) => (array) $row)
                ->all();
            $openDefects = count(array_filter($defects, static fn (array $d): bool => (string) $d['status'] !== 'resolved'));
        } catch (PDOException) {
            // ohne Defekt-Tabelle bleibt das Register leer
        }

        $this->renderView('settings/vehicles/vehicles/show', [
            'vehicle'         => $vehicle,
            'defects'         => $defects,
            'openDefects'     => $openDefects,
            'loadout'         => $this->loadoutFor((string) ($vehicle['veh_type'] ?? '')),
            'stationierungen' => $this->stationierungen(),
            'activityEntries' => Activity::vehicle((int) $id),
            'tabs'            => [
                ['id' => 'maengel',  'label' => $openDefects > 0 ? 'Mängel (' . $openDefects . ')' : 'Mängel', 'partial' => '_defects-tab'],
                ['id' => 'beladung', 'label' => 'Beladung',           'partial' => '_loadout-tab'],
                ['id' => 'zeichen',  'label' => 'Taktisches Zeichen', 'partial' => '_symbol-tab'],
            ],
        ]);
    }

    /**
     * Beladeliste eines Fahrzeugtyps: die Kategorien mit ihren Positionen,
     * in der Reihenfolge der Beladelisten-Seite.
     *
     * @return list<array{category:array<string,mixed>, tiles:list<array<string,mixed>>}>
     */
    private function loadoutFor(string $vehType): array
    {
        if ($vehType === '') {
            return [];
        }
        try {
            $categories = Capsule::table('intra_fahrzeuge_beladung_categories')
                ->where('veh_type', $vehType)
                ->orderBy('priority')
                ->orderBy('title')
                ->get()
                ->map(static fn ($row) => (array) $row)
                ->all();
            if ($categories === []) {
                return [];
            }
            $tiles = Capsule::table('intra_fahrzeuge_beladung_tiles')
                ->whereIn('category', array_column($categories, 'id'))
                ->orderBy('sort_order')
                ->orderBy('title')
                ->get()
                ->map(static fn ($row) => (array) $row)
                ->groupBy('category');
        } catch (PDOException) {
            return [];
        }

        $loadout = [];
        foreach ($categories as $category) {
            $loadout[] = [
                'category' => $category,
                'tiles'    => array_values(($tiles[$category['id']] ?? collect())->all()),
            ];
        }

        return $loadout;
    }

    /**
     * GET /settings/vehicles/vehicles/{id}/preview: Vorschau für den
     * Arbeitsbereich der Liste (assets/js/ui/workbench.js), ohne Hülle,
     * hinter demselben Recht wie die Liste: Stammdaten, Status, taktisches
     * Zeichen, offene Mängel (Anzahl und die letzten drei), Beladung des
     * Typs, dazu die Aktionen Öffnen, Mangel melden, Bearbeiten.
     */
    public function preview(Request $request, string $id): ?Response
    {
        $this->requireAuth();
        $this->ensureView('index.php');

        $vehicle = Capsule::table('intra_fahrzeuge')->where('id', (int) $id)->first();
        if ($vehicle === null) {
            return Response::text('Fahrzeug nicht gefunden.', 404);
        }
        $vehicle = (array) $vehicle;

        // Mängel: fehlt die Tabelle noch (Installation vor der Migration),
        // zeigt die Vorschau keinen Abschnitt.
        $openDefects = 0;
        $defects = [];
        try {
            $openDefects = (int) Capsule::table('intra_fahrzeuge_defects')
                ->where('vehicle_id', (int) $id)
                ->where('status', '!=', 'resolved')
                ->count();
            $defects = Capsule::table('intra_fahrzeuge_defects')
                ->where('vehicle_id', (int) $id)
                ->where('status', '!=', 'resolved')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(3)
                ->get(['id', 'title', 'category', 'status', 'vehicle_operable', 'created_at'])
                ->map(static fn ($row) => (array) $row)
                ->all();
        } catch (PDOException) {
            // ohne Defekt-Tabelle bleibt der Abschnitt leer
        }

        // Beladung: die Kategorien des Fahrzeugtyps mit ihren Positionen.
        $loadout = null;
        try {
            $vehType = (string) ($vehicle['veh_type'] ?? '');
            if ($vehType !== '') {
                $row = Capsule::table('intra_fahrzeuge_beladung_categories as c')
                    ->leftJoin('intra_fahrzeuge_beladung_tiles as t', 'c.id', '=', 't.category')
                    ->where('c.veh_type', $vehType)
                    ->selectRaw('COUNT(DISTINCT c.id) AS categories, COUNT(t.id) AS positions, COALESCE(SUM(t.amount), 0) AS amount, MAX(t.created_at) AS changed_at')
                    ->first();
                $loadout = $row === null ? null : (array) $row;
            }
        } catch (PDOException) {
            $loadout = null;
        }

        $this->renderView('settings/vehicles/vehicles/_preview', [
            'vehicle'     => $vehicle,
            'openDefects' => $openDefects,
            'defects'     => $defects,
            'loadout'     => $loadout,
        ]);

        return null;
    }

    /**
     * GET /settings/vehicles/vehicles/create: das Anlage-Formular, als
     * Seite oder als Fragment im Drawer (assets/js/ui/drawer-form.js).
     */
    public function create(): void
    {
        $this->requireAuth();
        $this->ensureManage();

        $this->renderView('settings/vehicles/vehicles/create', ['stationierungen' => $this->stationierungen()]);
    }

    /**
     * GET /settings/vehicles/vehicles/{id}/edit: dasselbe Formular mit den
     * Werten des Fahrzeugs, postet auf update(); aus der Vorschau des
     * Arbeitsbereichs im Drawer, sonst als Seite.
     */
    public function edit(Request $request, string $id): void
    {
        $this->requireAuth();
        $this->ensureManage();

        $vehicle = Capsule::table('intra_fahrzeuge')->where('id', (int) $id)->first();
        if ($vehicle === null) {
            Flash::set('vehicle', 'not-found');
            $this->redirect('settings/vehicles/vehicles/index');
        }

        $this->renderView('settings/vehicles/vehicles/create', ['vehicle' => (array) $vehicle, 'stationierungen' => $this->stationierungen()]);
    }

    public function store(): void
    {
        $this->requireAuth();
        $this->ensureManage();

        try {
            $data = SaveVehicleRequest::validate($_POST);
        } catch (ValidationException $e) {
            Flash::error($e->firstError() ?? 'Ungültige Eingabe.');
            $this->redirect('settings/vehicles/vehicles/create');
        }
        unset($data['id']);

        if ($data['name'] === '' || $data['veh_type'] === '' || $data['identifier'] === '') {
            // Zurück aufs Formular, mit der Eingabe (old()) und der Meldung.
            FormRequest::rememberInput($_POST);
            Flash::set('error', 'missing-fields');
            $this->redirect('settings/vehicles/vehicles/create');
        }

        try {
            $newId = (int) Capsule::table('intra_fahrzeuge')->insertGetId($data);
            Flash::set('vehicle', 'created');
            // Mit Kennung wie die anderen Aktionen, damit die Fahrzeugseite
            // den Eintrag in ihrer Aktivität findet (App\Support\Activity).
            $this->audit('Fahrzeug erstellt [ID: ' . $newId . ']', 'Name: ' . $data['name'] . ' | Typ: ' . $data['veh_type'], $newId);
        } catch (PDOException $e) {
            error_log('PDO Insert Error: ' . $e->getMessage());
            Flash::set('error', 'exception');
        }

        $this->redirect('settings/vehicles/vehicles/index');
    }

    public function update(): void
    {
        $this->requireAuth();
        $this->ensureManage();

        try {
            $data = SaveVehicleRequest::validate($_POST);
        } catch (ValidationException $e) {
            Flash::error($e->firstError() ?? 'Ungültige Eingabe.');
            $this->redirect('settings/vehicles/vehicles/index');
        }
        $id = (int) $data['id'];
        unset($data['id']);

        if ($id <= 0 || $data['name'] === '' || $data['veh_type'] === '' || $data['identifier'] === '') {
            Flash::set('error', 'missing-fields');
            $this->redirect('settings/vehicles/vehicles/index');
        }

        try {
            Capsule::table('intra_fahrzeuge')->where('id', $id)->update($data);
            Flash::set('success', 'updated');
            $this->audit('Fahrzeug aktualisiert [ID: ' . $id . ']', null, (int) $id);
        } catch (PDOException $e) {
            error_log('PDO Error: ' . $e->getMessage());
            Flash::set('error', 'exception');
        }

        $this->redirect('settings/vehicles/vehicles/index');
    }

    /**
     * POST /settings/vehicles/vehicles/delete: löscht ein Fahrzeug (`id`)
     * oder die in der Liste angehakten (`ids[]`, Aktionsleiste des
     * Arbeitsbereichs). Je Fahrzeug ein Audit-Eintrag wie beim Einzelfall,
     * eine Meldung für alle.
     */
    public function destroy(): void
    {
        $this->requireAuth();
        $this->ensureManage();

        $ids = $this->selection()['ids'];
        if ($ids === []) {
            Flash::set('vehicle', 'invalid-id');
            $this->redirect('settings/vehicles/vehicles/index');
        }

        $existing = Capsule::table('intra_fahrzeuge')->whereIn('id', $ids)->pluck('id')->map(static fn ($v): int => (int) $v)->all();
        if ($existing === []) {
            Flash::set('vehicle', 'not-found');
            $this->redirect('settings/vehicles/vehicles/index');
        }

        try {
            foreach ($existing as $id) {
                Capsule::table('intra_fahrzeuge')->where('id', $id)->delete();
                $this->audit('Fahrzeug gelöscht [ID: ' . $id . ']', null, (int) $id);
            }
            if (count($existing) === 1) {
                Flash::set('vehicle', 'deleted');
            } else {
                Flash::success(count($existing) . ' Fahrzeuge gelöscht.');
            }
        } catch (PDOException $e) {
            error_log('PDO Delete Error: ' . $e->getMessage());
            Flash::set('error', 'exception');
        }

        $this->redirect('settings/vehicles/vehicles/index');
    }

    /**
     * POST /settings/vehicles/vehicles/status: setzt die angehakten
     * Fahrzeuge (`ids[]`) auf `status` aktiv oder inaktiv, dieselbe Spalte
     * wie das Häkchen im Formular (update()), mit Audit je Fahrzeug.
     */
    public function bulkStatus(): void
    {
        $this->requireAuth();
        $this->ensureManage();

        $selection = $this->selection();
        $statuses = ['active' => 1, 'inactive' => 0];
        $status = $selection['status'];
        if (!isset($statuses[$status])) {
            Flash::error('Unbekannter Status.');
            $this->redirect('settings/vehicles/vehicles/index');
        }

        $ids = $selection['ids'];
        $existing = Capsule::table('intra_fahrzeuge')->whereIn('id', $ids)->pluck('id')->map(static fn ($v): int => (int) $v)->all();
        if ($existing === []) {
            Flash::error('Kein Fahrzeug ausgewählt.');
            $this->redirect('settings/vehicles/vehicles/index');
        }

        $label = $status === 'active' ? 'aktiv' : 'inaktiv';
        try {
            foreach ($existing as $id) {
                Capsule::table('intra_fahrzeuge')->where('id', $id)->update(['active' => $statuses[$status]]);
                $this->audit('Fahrzeug aktualisiert [ID: ' . $id . ']', 'Status: ' . $label . ' (Sammelaktion)', (int) $id);
            }
            Flash::success(count($existing) === 1 ? "Fahrzeug auf „{$label}\" gesetzt." : count($existing) . " Fahrzeuge auf „{$label}\" gesetzt.");
        } catch (PDOException $e) {
            error_log('PDO Update Error: ' . $e->getMessage());
            Flash::set('error', 'exception');
        }

        $this->redirect('settings/vehicles/vehicles/index');
    }

    /**
     * POST /settings/vehicles/vehicles/emd-status: setzt den FMS-Status
     * (`emd_status`, Spalte current_status) der angehakten Fahrzeuge, mit
     * derselben Statusmenge wie die Einzelaktion in fireTab und Audit je
     * Fahrzeug. status_source hält fest, dass der Wert von Hand kam, damit
     * der nächste EMD-Sync ihn wie jeden anderen überschreiben darf.
     */
    public function bulkEmdStatus(): void
    {
        $this->requireAuth();
        $this->ensureManage();

        $selection = $this->selection();
        $status = $selection['emd_status'];
        if (!isset(Vehicle::STATUS_LABELS[$status])) {
            Flash::error('Unbekannter Status.');
            $this->redirect('settings/vehicles/vehicles/index');
        }

        $ids = $selection['ids'];
        $existing = Capsule::table('intra_fahrzeuge')->whereIn('id', $ids)->pluck('id')->map(static fn ($v): int => (int) $v)->all();
        if ($existing === []) {
            Flash::error('Kein Fahrzeug ausgewählt.');
            $this->redirect('settings/vehicles/vehicles/index');
        }

        $label = $status . ' (' . Vehicle::STATUS_LABELS[$status] . ')';
        try {
            foreach ($existing as $id) {
                Capsule::table('intra_fahrzeuge')->where('id', $id)->update([
                    'current_status'    => $status,
                    'status_updated_at' => date('Y-m-d H:i:s'),
                    'status_source'     => 'manual',
                ]);
                $this->audit('Fahrzeug aktualisiert [ID: ' . $id . ']', 'EMD-Status: ' . $label . ' (Sammelaktion)', (int) $id);
            }
            Flash::success(count($existing) === 1 ? "Fahrzeug auf Status {$label} gesetzt." : count($existing) . " Fahrzeuge auf Status {$label} gesetzt.");
        } catch (PDOException $e) {
            error_log('PDO Update Error: ' . $e->getMessage());
            Flash::set('error', 'exception');
        }

        $this->redirect('settings/vehicles/vehicles/index');
    }

    /**
     * POST /settings/vehicles/vehicles/readiness: setzt die Einsatzbereitschaft
     * der angehakten Fahrzeuge. Nur von Hand, kein Sync schreibt diese Spalte.
     */
    public function bulkReadiness(): Response
    {
        $this->requireAuth();
        $this->ensureManage();

        return $this->applyReadiness($this->selection());
    }

    /**
     * POST /settings/vehicles/vehicles/{id}/readiness: dieselbe Änderung für
     * eine Zeile, aus der Zelle der Liste (ui cell-edit.js). Die Zelle fragt
     * als Fragment und bekommt JSON statt Weiterleitung.
     */
    public function readiness(Request $request, string $id): Response
    {
        $this->requireAuth();
        $this->ensureManage();

        $_POST['id'] = $id;
        unset($_POST['ids']);

        return $this->applyReadiness($this->selection());
    }

    /**
     * @param array<string,mixed> $selection
     */
    private function applyReadiness(array $selection): Response
    {
        $fragment = self::wantsFragment();
        $fail = function (string $message) use ($fragment): Response {
            if ($fragment) {
                return Response::json(['error' => $message], 422);
            }
            Flash::error($message);
            $this->redirect('settings/vehicles/vehicles/index');
        };

        $readiness = $selection['readiness'];
        if (!isset(Vehicle::READINESS[$readiness])) {
            return $fail('Unbekannter Status.');
        }
        $existing = Capsule::table('intra_fahrzeuge')->whereIn('id', $selection['ids'])->pluck('id')->map(static fn ($v): int => (int) $v)->all();
        if ($existing === []) {
            return $fail('Kein Fahrzeug ausgewählt.');
        }

        $label = Vehicle::READINESS[$readiness][0];
        foreach ($existing as $id) {
            Capsule::table('intra_fahrzeuge')->where('id', $id)->update(['readiness' => $readiness]);
            $this->audit('Fahrzeug aktualisiert [ID: ' . $id . ']', 'Bereitschaft: ' . $label . (count($existing) > 1 ? ' (Sammelaktion)' : ''), (int) $id);
        }
        if ($fragment) {
            return Response::json(['ok' => true, 'label' => $label]);
        }
        Flash::success(count($existing) === 1 ? "Fahrzeug auf „{$label}\" gesetzt." : count($existing) . " Fahrzeuge auf „{$label}\" gesetzt.");
        $this->redirect('settings/vehicles/vehicles/index');
    }

    /**
     * Der Post der Aktionsleiste, siehe VehicleSelectionRequest.
     *
     * @return array<string,mixed>
     */
    private function selection(): array
    {
        try {
            return VehicleSelectionRequest::validate($_POST);
        } catch (ValidationException $e) {
            Flash::error($e->firstError() ?? 'Ungültige Eingabe.');
            $this->redirect('settings/vehicles/vehicles/index');
        }
    }

    // ── Beladelisten ───────────────────────────────────────

    public function beladelistenIndex(): void
    {
        $this->requireAuth();
        $this->ensureView('index.php');

        $this->renderView('settings/vehicles/vehload/index', []);
    }

    /**
     * AJAX-Handler für Beladelisten-Operationen.
     * Wird vom Inline-JS in beladelisten/index aufgerufen, gibt JSON zurück.
     */
    public function beladungHandler(): void
    {
        $this->requireAuth();
        if (!Gate::allows('vehicle.manage')) {
            Flash::set('error', 'no-permissions');
            $this->redirect('settings/vehicles/vehload/index');
        }

        header('Content-Type: application/json');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        try {
            $post = LoadoutActionRequest::validate($_POST);
        } catch (ValidationException $e) {
            echo json_encode(['success' => false, 'message' => $e->firstError() ?? 'Ungültige Eingabe']);
            return;
        }

        try {
            switch ($post['action']) {
                case 'add_category':
                    Capsule::table('intra_fahrzeuge_beladung_categories')->insert([
                        'title'    => $post['title'],
                        'type'     => $post['type'],
                        'priority' => $post['priority'],
                        'veh_type' => $post['veh_type'],
                    ]);
                    echo json_encode(['success' => true, 'message' => 'Kategorie erfolgreich erstellt']);
                    break;

                case 'edit_category':
                    Capsule::table('intra_fahrzeuge_beladung_categories')
                        ->where('id', $post['id'])
                        ->update([
                            'title'    => $post['title'],
                            'type'     => $post['type'],
                            'priority' => $post['priority'],
                            'veh_type' => $post['veh_type'],
                        ]);
                    echo json_encode(['success' => true, 'message' => 'Kategorie erfolgreich aktualisiert']);
                    break;

                case 'delete_category':
                    Capsule::table('intra_fahrzeuge_beladung_categories')
                        ->where('id', $post['id'])
                        ->delete();
                    echo json_encode(['success' => true, 'message' => 'Kategorie erfolgreich gelöscht']);
                    break;

                case 'add_tile':
                    Capsule::table('intra_fahrzeuge_beladung_tiles')->insert([
                        'category' => $post['category'],
                        'title'    => $post['title'],
                        'amount'   => $post['amount'],
                    ]);
                    echo json_encode(['success' => true, 'message' => 'Gegenstand erfolgreich erstellt']);
                    break;

                case 'edit_tile':
                    Capsule::table('intra_fahrzeuge_beladung_tiles')
                        ->where('id', $post['id'])
                        ->update([
                            'category' => $post['category'],
                            'title'    => $post['title'],
                            'amount'   => $post['amount'],
                        ]);
                    echo json_encode(['success' => true, 'message' => 'Gegenstand erfolgreich aktualisiert']);
                    break;

                case 'delete_tile':
                    Capsule::table('intra_fahrzeuge_beladung_tiles')
                        ->where('id', $post['id'])
                        ->delete();
                    echo json_encode(['success' => true, 'message' => 'Gegenstand erfolgreich gelöscht']);
                    break;

                case 'update_amount':
                    // Inline-Edit: nur amount eines Tiles aktualisieren
                    $tileId = $post['id'];
                    $amount = max(0, $post['amount']);
                    if ($tileId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Ungültige Tile-ID']);
                        break;
                    }
                    Capsule::table('intra_fahrzeuge_beladung_tiles')
                        ->where('id', $tileId)
                        ->update(['amount' => $amount]);
                    echo json_encode(['success' => true, 'amount' => $amount]);
                    break;

                case 'reorder_tiles':
                    // Drag-Drop-Sort: erwartet `category` + `order` (CSV der Tile-IDs).
                    // Wir setzen sort_order=0..N-1 entsprechend der übermittelten Reihenfolge,
                    // optional kann der Tile in eine andere Kategorie wandern (Cross-Category).
                    $categoryId = $post['category'];
                    $orderRaw   = $post['order'];
                    $tileIds    = array_values(array_filter(array_map('intval', explode(',', $orderRaw))));
                    if ($categoryId <= 0 || !$tileIds) {
                        echo json_encode(['success' => false, 'message' => 'Ungültige Reihenfolge']);
                        break;
                    }
                    Capsule::connection()->transaction(function () use ($categoryId, $tileIds) {
                        foreach ($tileIds as $idx => $tileId) {
                            Capsule::table('intra_fahrzeuge_beladung_tiles')
                                ->where('id', $tileId)
                                ->update([
                                    'category'   => $categoryId,
                                    'sort_order' => $idx,
                                ]);
                        }
                    });
                    echo json_encode(['success' => true, 'count' => count($tileIds)]);
                    break;

                default:
                    echo json_encode(['success' => false, 'message' => 'Unbekannte Aktion']);
            }
        } catch (\Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Fehler: ' . $e->getMessage()]);
        }
    }

    // ── Defekte ────────────────────────────────────────────

    public function defekteIndex(): void
    {
        $this->requireAuth();
        $this->ensureView('index.php');

        $this->renderView('settings/vehicles/defects/index', []);
    }

    /**
     * GET /settings/vehicles/defects/create[?vehicle=ID]: Mangel melden,
     * als Seite oder als Fragment im Drawer. `vehicle` wählt das Fahrzeug
     * vor, etwa aus der Fahrzeugliste heraus.
     */
    public function defektCreate(): void
    {
        $this->requireAuth();
        if (!Gate::allows('vehicle.createDefect')) {
            Flash::set('error', 'no-permissions');
            $this->redirect('settings/vehicles/defects/index');
        }

        $vehicles = Capsule::table('intra_fahrzeuge')
            ->orderBy('name')
            ->get(['id', 'name', 'identifier', 'kennzeichen', 'veh_type'])
            ->map(static fn ($row) => (array) $row)
            ->all();

        $this->renderView('settings/vehicles/defects/create', [
            'vehicles'        => $vehicles,
            'selectedVehicle' => (int) ($_GET['vehicle'] ?? 0),
        ]);
    }

    /**
     * POST /settings/vehicles/defects/create: legt den Mangel über den
     * DefectReporter an (derselbe Weg wie die JSON-API für eNOTF-Besatzungen).
     * Ungültige Eingabe führt zurück aufs Formular mit old() und Meldung.
     */
    public function defektStore(): void
    {
        $this->requireAuth();
        if (!Gate::allows('vehicle.createDefect')) {
            Flash::set('error', 'no-permissions');
            $this->redirect('settings/vehicles/defects/index');
        }

        try {
            $data = CreateDefectRequest::validate($_POST);
        } catch (ValidationException $e) {
            Flash::error($e->firstError() ?? 'Ungültige Eingabe.');
            $this->redirect('settings/vehicles/defects/create');
        }

        if (!Capsule::table('intra_fahrzeuge')->where('id', $data['vehicle_id'])->exists()) {
            FormRequest::rememberInput($_POST);
            Flash::error('Das Fahrzeug gibt es nicht.');
            $this->redirect('settings/vehicles/defects/create');
        }

        $defectId = (new DefectReporter())->report(
            $data,
            (int) $_SESSION['userid'],
            (string) ($_SESSION['cirs_username'] ?? 'Unbekannt'),
            false,
        );

        $this->audit(
            'Defekt gemeldet [ID: ' . $defectId . ']',
            'Fahrzeug-ID: ' . $data['vehicle_id'] . ' | ' . $data['title'],
            (int) $data['vehicle_id'],
            ['defect_id' => $defectId],
        );
        Flash::success($data['vehicle_operable'] ? 'Mangel gemeldet.' : 'Mangel gemeldet, Fahrzeug außer Dienst.');
        $this->redirect('settings/vehicles/defects/index?vehicle=' . $data['vehicle_id']);
    }

    // ── Helpers ────────────────────────────────────────────

    /**
     * Wachen zur Auswahl. Ohne POI-Tabelle (Installation vor der Migration)
     * bleibt die Liste leer und das Feld zeigt nur „keine Stationierung".
     *
     * @return list<array{id:int, label:string}>
     */
    private function stationierungen(): array
    {
        try {
            $rows = Capsule::table('intra_edivi_pois')
                ->whereIn('typ', Poi::STATIONIERUNGS_TYPEN)
                ->where('active', 1)
                ->orderBy('name')
                ->get(['id', 'name', 'ort']);
        } catch (PDOException) {
            return [];
        }

        $wachen = [];
        foreach ($rows as $row) {
            $ort      = trim((string) ($row->ort ?? ''));
            $name     = (string) $row->name;
            $wachen[] = [
                'id'    => (int) $row->id,
                'label' => $ort === '' ? $name : $name . ' (' . $ort . ')',
            ];
        }

        return $wachen;
    }

    private function ensureView(string $redirect): void
    {
        if (!Gate::allows('vehicle.view')) {
            Flash::set('error', 'no-permissions');
            $this->redirect($redirect);
        }
    }

    private function ensureManage(): void
    {
        if (!Gate::allows('vehicle.manage')) {
            Flash::set('error', 'no-permissions');
            $this->redirect('settings/vehicles/vehicles/index');
        }
    }

    /**
     * Schreibt ins Prüfprotokoll.
     *
     * `$vehicleId` landet als `context.id`. Darüber findet
     * {@see \App\Support\Activity} die Einträge zu einem Fahrzeug, ohne die
     * Kennung aus dem Meldungstext klauben zu müssen. Das `[ID: n]` in der
     * Aktion bleibt trotzdem stehen: die Audit-Ansicht zeigt den Text, und
     * Zeilen von vor der Kontextspalte werden weiterhin so gefunden.
     *
     * @param array<string,scalar|null> $context Weitere Kennungen
     */
    private function audit(string $action, ?string $details, ?int $vehicleId = null, array $context = []): void
    {
        if (!isset($_SESSION['userid'])) {
            return;
        }

        if ($vehicleId !== null) {
            $context = ['id' => $vehicleId] + $context;
        }

        (new AuditLogger())->log($_SESSION['userid'], $action, $details, 'Fahrzeuge', 1, $context);
    }
}
