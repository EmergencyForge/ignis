<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AmbSkill;
use App\Models\FdSkill;
use App\Models\Personnel;
use App\Models\Rank;
use PHPUnit\Framework\Attributes\Test;
use Tests\FeatureTestCase;
use Tests\FixtureFactory;

/**
 * Aktionsleiste der Mitarbeiterliste (PersonnelController::bulk*):
 * Dienstgrad setzen und Archivieren schreiben denselben Log wie die Akte,
 * der Export liefert nur die angehakten Zeilen.
 */
final class PersonnelBulkTest extends FeatureTestCase
{
    private Rank $rankA;
    private Rank $rankB;
    private Rank $archive;
    private int $rd;
    private int $fw;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rankA   = $this->rank('BM_' . uniqid(), false, 10);
        $this->rankB   = $this->rank('OBM_' . uniqid(), false, 20);
        $this->archive = $this->rank('Ausgeschieden_' . uniqid(), true, -1000);

        $rd = new AmbSkill();
        $rd->name = $rd->name_m = $rd->name_w = 'Keine_' . uniqid();
        $rd->priority = 0;
        $rd->none = true;
        $rd->save();
        $this->rd = (int) $rd->id;

        $fw = new FdSkill();
        $fw->name = $fw->name_m = $fw->name_w = 'Keine_' . uniqid();
        $fw->shortname = 'KE';
        $fw->priority = 0;
        $fw->none = true;
        $fw->save();
        $this->fw = (int) $fw->id;
    }

    private function rank(string $name, bool $archive, int $priority): Rank
    {
        $rank = new Rank();
        $rank->name = $rank->name_m = $rank->name_w = $name;
        $rank->priority = $priority;
        $rank->archive = $archive;
        $rank->save();

        return $rank;
    }

    private function person(string $name): Personnel
    {
        $p = new Personnel();
        $p->fullname   = $name;
        $p->dienstnr   = 'B-' . substr(uniqid(), -6);
        $p->gebdatum   = new \DateTime('1990-01-01');
        $p->geschlecht = 1;
        $p->einstdatum = new \DateTime('2024-01-01');
        $p->dienstgrad = $this->rankA->id;
        $p->qualird    = $this->rd;
        $p->qualifw2   = $this->fw;
        $p->save();

        return $p;
    }

    /**
     * @param list<string> $permissions
     */
    private function login(array $permissions): void
    {
        $user = FixtureFactory::user();
        $this->actingAs($user->id, ['permissions' => $permissions, 'cirs_username' => $user->username, 'discordtag' => (string) $user->discord_id]);
    }

    #[Test]
    public function dienstgrad_setzen_schreibt_log_und_springt_zur_liste(): void
    {
        $this->login(['personnel.view', 'personnel.edit']);
        $a = $this->person('Anna Sammel');
        $b = $this->person('Bert Sammel');

        $response = $this->post('/personnel/bulk/rank', ['ids' => [(string) $a->id, (string) $b->id, '999999999'], 'dienstgrad' => (string) $this->rankB->id]);

        $this->assertRedirect($response, '/personnel/list');
        $this->assertSame($this->rankB->id, Personnel::find($a->id)->dienstgrad);
        $this->assertSame($this->rankB->id, Personnel::find($b->id)->dienstgrad);
        $log = \Illuminate\Database\Capsule\Manager::table('intra_mitarbeiter_log')->where('profilid', $a->id)->orderByDesc('logid')->value('content');
        $this->assertStringContainsString($this->rankB->name, (string) $log);
    }

    #[Test]
    public function archiv_dienstgrad_ist_kein_ziel_fuer_dienstgrad_setzen(): void
    {
        $this->login(['personnel.view', 'personnel.edit']);
        $a = $this->person('Carla Sammel');

        $this->post('/personnel/bulk/rank', ['ids' => [(string) $a->id], 'dienstgrad' => (string) $this->archive->id]);

        $this->assertSame($this->rankA->id, Personnel::find($a->id)->dienstgrad);
    }

    #[Test]
    public function archivieren_setzt_den_archiv_dienstgrad(): void
    {
        $this->login(['personnel.view', 'personnel.edit']);
        $a = $this->person('Dora Sammel');

        $this->post('/personnel/bulk/archive', ['ids' => [(string) $a->id]]);

        $this->assertSame((int) \App\Models\Rank::query()->where('archive', 1)->orderBy('priority')->value('id'), Personnel::find($a->id)->dienstgrad);
    }

    #[Test]
    public function ohne_bearbeitungsrecht_nur_export(): void
    {
        $this->login(['personnel.view']);
        $a = $this->person('Emil Sammel');
        $b = $this->person('Frida Sammel');

        $page = $this->get('/personnel/list');
        $this->assertOk($page);
        $this->assertBodyContains('data-ignis-select value="' . $a->id . '"', $page);
        $this->assertBodyContains('formaction="/personnel/bulk/export"', $page);
        $this->assertBodyNotContains('formaction="/personnel/bulk/rank"', $page);
        $this->assertBodyNotContains('formaction="/personnel/bulk/archive"', $page);

        $denied = $this->post('/personnel/bulk/rank', ['ids' => [(string) $a->id], 'dienstgrad' => (string) $this->rankB->id]);
        $this->assertContains($denied->status, [302, 403]);
        $this->assertSame($this->rankA->id, Personnel::find($a->id)->dienstgrad);

        $csv = $this->post('/personnel/bulk/export', ['ids' => [(string) $a->id]]);
        $this->assertOk($csv);
        $this->assertStringContainsString('Emil Sammel', $csv->body);
        $this->assertStringNotContainsString('Frida Sammel', $csv->body);
    }
}
