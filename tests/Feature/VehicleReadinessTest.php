<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Security\CsrfProtection;
use Illuminate\Database\Capsule\Manager as Capsule;
use PHPUnit\Framework\Attributes\Test;
use Tests\FeatureTestCase;
use Tests\FixtureFactory;

/**
 * Einsatzbereitschaft der Fahrzeuge (Vehicle::READINESS): nur von Hand
 * gesetzt, über die Aktionsleiste oder die Zelle der Liste. Der Balken über
 * der Liste zählt je Stufe und filtert per Klick.
 */
final class VehicleReadinessTest extends FeatureTestCase
{
    private const LIST = '/settings/vehicles/vehicles/index';

    /**
     * @param list<string> $permissions
     */
    private function login(array $permissions): void
    {
        $user = FixtureFactory::user();
        $this->actingAs($user->id, ['permissions' => $permissions, 'cirs_username' => $user->username]);
    }

    private function readiness(int $id): string
    {
        return (string) Capsule::table('intra_fahrzeuge')->where('id', $id)->value('readiness');
    }

    #[Test]
    public function neue_fahrzeuge_sind_einsatzbereit_und_die_sammelaktion_setzt_die_auswahl(): void
    {
        $this->login(['vehicles.manage']);
        $a = FixtureFactory::fahrzeug(['name' => 'Bereit A']);
        $b = FixtureFactory::fahrzeug(['name' => 'Bereit B']);
        $this->assertSame('ready', $this->readiness($a['id']));

        $response = $this->post('/settings/vehicles/vehicles/readiness', ['ids' => [(string) $a['id']], 'readiness' => 'workshop']);

        $this->assertRedirect($response, self::LIST);
        $this->assertSame('workshop', $this->readiness($a['id']));
        $this->assertSame('ready', $this->readiness($b['id']));
        $this->assertStringContainsString('Fahrzeug auf „Werkstatt" gesetzt.', (string) ($_SESSION['flash']['text'] ?? ''));

        $this->post('/settings/vehicles/vehicles/readiness', ['ids' => [(string) $b['id']], 'readiness' => 'kaputt']);
        $this->assertSame('ready', $this->readiness($b['id']));
    }

    #[Test]
    public function die_zelle_bekommt_json_statt_weiterleitung(): void
    {
        $this->login(['vehicles.manage']);
        $vehicle = FixtureFactory::fahrzeug(['name' => 'Zelle']);

        $ok = $this->post('/settings/vehicles/vehicles/' . $vehicle['id'] . '/readiness', ['readiness' => 'limited'], ['headers' => ['X-Requested-With' => 'fragment']]);
        $this->assertOk($ok);
        $this->assertSame('limited', $this->readiness($vehicle['id']));

        $bad = $this->post('/settings/vehicles/vehicles/' . $vehicle['id'] . '/readiness', ['readiness' => 'egal'], ['headers' => ['X-Requested-With' => 'fragment']]);
        $this->assertStatus(422, $bad);
        $this->assertSame('limited', $this->readiness($vehicle['id']));
    }

    #[Test]
    public function ohne_verwaltungsrecht_aendert_sich_nichts_und_die_zelle_bleibt_still(): void
    {
        $this->login(['vehicles.view']);
        $vehicle = FixtureFactory::fahrzeug(['name' => 'Nur Lesen']);

        $this->post('/settings/vehicles/vehicles/readiness', ['ids' => [(string) $vehicle['id']], 'readiness' => 'out_of_service']);
        $this->assertSame('ready', $this->readiness($vehicle['id']));

        $list = $this->get(self::LIST);
        $this->assertOk($list);
        $this->assertBodyContains('aria-label="Einsatzbereitschaft"', $list);
        $this->assertBodyNotContains('data-ignis-edit="readiness"', $list);
        $this->assertBodyNotContains('assets/js/ui/cell-edit.js', $list);
    }

    #[Test]
    public function der_balken_zaehlt_je_stufe_und_filtert(): void
    {
        $this->login(['vehicles.view', 'vehicles.manage']);
        $tag = 'Balken' . substr(uniqid(), -5);
        $a = FixtureFactory::fahrzeug(['name' => $tag . ' A']);
        $b = FixtureFactory::fahrzeug(['name' => $tag . ' B']);
        Capsule::table('intra_fahrzeuge')->where('id', $b['id'])->update(['readiness' => 'out_of_service']);

        $all = $this->get(self::LIST, ['query' => ['q' => $tag]]);
        $this->assertOk($all);
        $this->assertMatchesRegularExpression('~ignis-chip--ok">Einsatzbereit</span> <span class="ignis-segmented__count">1</span>~', $all->body);
        $this->assertMatchesRegularExpression('~ignis-chip--danger">Außer Dienst</span> <span class="ignis-segmented__count">1</span>~', $all->body);
        $this->assertBodyContains('data-ignis-edit="readiness" data-ignis-edit-url="/settings/vehicles/vehicles/' . $a['id'] . '/readiness"', $all);

        $filtered = $this->get(self::LIST, ['query' => ['q' => $tag, 'readiness' => 'out_of_service']]);
        $this->assertBodyContains('data-ignis-row="' . $b['id'] . '"', $filtered);
        $this->assertBodyNotContains('data-ignis-row="' . $a['id'] . '"', $filtered);
        // Der eigene Filter zählt nicht mit, sonst stünde bei „Einsatzbereit“ eine Null.
        $this->assertMatchesRegularExpression('~ignis-chip--ok">Einsatzbereit</span> <span class="ignis-segmented__count">1</span>~', $filtered->body);
    }
}
