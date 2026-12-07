<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Auth\Characters;
use App\Models\Account;
use App\Models\User;
use App\Personnel\AccountLink;
use App\Session\SessionManager;
use EmergencyForge\Http\Request;
use Illuminate\Database\Capsule\Manager as Capsule;
use PHPUnit\Framework\Attributes\Test;
use Tests\FeatureTestCase;
use Tests\FixtureFactory;

/**
 * Ein Konto, mehrere Charaktere: Zuordnung über die Discord-ID, Auswahl
 * nach der Anmeldung und Wechsel unter /characters.
 */
final class CharacterSwitchTest extends FeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Characters::forget();
    }

    /** @return array{0: User, 1: User} */
    private function twoCharacters(): array
    {
        $first = FixtureFactory::user(['username' => 'Erster']);
        $second = FixtureFactory::user(['username' => 'Zweiter', 'discord_id' => $first->discord_id]);

        return [$first, $second];
    }

    private function signIn(User $user): void
    {
        SessionManager::loginAccount($user->fresh()->toArray());
    }

    #[Test]
    public function benutzer_mit_derselben_discord_id_teilen_ein_konto(): void
    {
        [$first, $second] = $this->twoCharacters();
        $stranger = FixtureFactory::user();

        $this->assertNotNull($first->account_id);
        $this->assertSame($first->account_id, $second->account_id);
        $this->assertNotSame($first->account_id, $stranger->account_id);
        $this->assertSame((string) $first->discord_id, Account::query()->find($first->account_id)->discord_id);
    }

    #[Test]
    public function ohne_anmeldung_fuehrt_die_auswahl_zur_anmeldung(): void
    {
        $this->assertRedirect($this->get('/characters'), '/login');
    }

    #[Test]
    public function die_auswahl_zeigt_alle_aktiven_charaktere_des_kontos(): void
    {
        [$first, $second] = $this->twoCharacters();
        FixtureFactory::user(['username' => 'Ruhend', 'discord_id' => $first->discord_id, 'is_active' => false]);
        FixtureFactory::user(['username' => 'Fremder']);
        $this->signIn($first);

        $response = $this->get('/characters');

        $this->assertOk($response);
        $this->assertBodyContains('Erster', $response);
        $this->assertBodyContains('Zweiter', $response);
        $this->assertBodyNotContains('Ruhend', $response);
        $this->assertBodyNotContains('Fremder', $response);
        $this->assertBodyContains('2 Charaktere', $response);
        $this->assertTrue(Characters::currentHasSeveral());
    }

    #[Test]
    public function der_wechsel_meldet_den_anderen_charakter_an_und_merkt_ihn(): void
    {
        [$first, $second] = $this->twoCharacters();
        $this->signIn($first);

        $response = $this->post('/characters', ['user_id' => $second->id]);

        $this->assertRedirect($response, '/index');
        $this->assertSame($second->id, SessionManager::userId());
        $this->assertSame($first->account_id, SessionManager::accountId());
        $this->assertSame($second->role, $_SESSION['role']);
        $this->assertSame($second->id, Account::query()->find($first->account_id)->last_user_id);
        $this->assertSame(1, Capsule::table('intra_audit_log')->where('user', $second->id)->where('action', 'Charakter gewechselt')->count());
    }

    #[Test]
    public function ein_charakter_eines_anderen_kontos_laesst_sich_nicht_waehlen(): void
    {
        [$first] = $this->twoCharacters();
        $stranger = FixtureFactory::user();
        $inactive = FixtureFactory::user(['discord_id' => $first->discord_id, 'is_active' => false]);
        $this->signIn($first);

        foreach ([$stranger, $inactive] as $target) {
            $this->assertRedirect($this->post('/characters', ['user_id' => $target->id]), '/characters');
            $this->assertSame($first->id, SessionManager::userId());
        }
        $this->assertBodyContains('Diesen Charakter gibt es in deinem Konto nicht.', $this->get('/characters'));
    }

    #[Test]
    public function nach_der_anmeldung_waehlt_ein_konto_mit_mehreren_charakteren_erst_einen(): void
    {
        [$first, $second] = $this->twoCharacters();
        Characters::await($first->account);

        $this->assertFalse(SessionManager::isLoggedIn());
        $this->assertOk($this->get('/characters'));

        $this->assertRedirect($this->post('/characters', ['user_id' => $second->id]), '/index');
        $this->assertSame($second->id, SessionManager::userId());
        $this->assertNull(Characters::pendingAccount());
        $this->assertSame(1, Capsule::table('intra_audit_log')->where('user', $second->id)->where('action', 'Charakter gewählt')->count());
    }

    #[Test]
    public function eine_abgelaufene_vormerkung_fuehrt_zur_anmeldung(): void
    {
        [$first] = $this->twoCharacters();
        Characters::await($first->account);
        $_SESSION[Characters::PENDING]['until'] = time() - 1;

        $this->assertRedirect($this->get('/characters'), '/login');
        $this->assertRedirect($this->post('/characters', ['user_id' => $first->id]), '/login');
        $this->assertFalse(SessionManager::isLoggedIn());
    }

    #[Test]
    public function die_sync_anmeldung_geht_an_den_gewaehlten_charakter(): void
    {
        [$first, $second] = $this->twoCharacters();
        $login = ['subject' => 'x', 'lease' => 'y', 'localUserId' => $first->id];
        Characters::await($first->account, $login);

        $this->post('/characters', ['user_id' => $second->id]);

        $this->assertSame($second->id, $_SESSION['fabrica_login']['localUserId']);
        $this->assertSame('y', $_SESSION['fabrica_login']['lease']);
    }

    #[Test]
    public function das_tablet_meldet_den_zuletzt_gewaehlten_an_und_fragt_dann(): void
    {
        Capsule::table('intra_config')->where('config_key', 'TABLET_LOGIN_ENABLED')->update(['config_value' => 'true']);
        [$first, $second] = $this->twoCharacters();
        Characters::remember((int) $first->account_id, (int) $second->id);

        $issued = $this->router->dispatch(new Request(
            'POST',
            '/api/tablet/login-token',
            server: ['REMOTE_ADDR' => '192.0.2.10', 'HTTP_X_API_KEY' => (string) constant('API_KEY')],
            rawBody: json_encode(['discord_id' => (string) $first->discord_id], JSON_THROW_ON_ERROR),
        ));
        $this->assertStatus(200, $issued);
        $token = (string) $this->assertJsonResponse($issued)['token'];
        $this->assertSame($second->id, (int) Capsule::table('intra_tablet_login_tokens')->where('token_hash', hash('sha256', $token))->value('user_id'));

        $this->assertRedirect($this->get('/auth/tablet', ['query' => ['token' => $token]]), '/characters');
        $this->assertSame($second->id, SessionManager::userId());
    }

    #[Test]
    public function darstellung_gilt_fuer_alle_charaktere_des_kontos(): void
    {
        [$first, $second] = $this->twoCharacters();
        $stranger = FixtureFactory::user();
        $this->signIn($first);

        $this->post('/profile/theme', ['theme' => 'light']);

        $this->assertSame('light', $first->fresh()->theme);
        $this->assertSame('light', $second->fresh()->theme);
        $this->assertNotSame('light', $stranger->fresh()->theme);
    }

    #[Test]
    public function discord_verknuepft_den_einzigen_freien_charakter_mit_dem_einzigen_freien_mitarbeiter(): void
    {
        [$first, $second] = $this->twoCharacters();
        $linked = FixtureFactory::personnel(['discordtag' => $first->discord_id]);
        AccountLink::link((int) $first->id, (int) $linked->id, (int) $first->id);
        $free = FixtureFactory::personnel(['discordtag' => $first->discord_id]);

        $this->assertSame((int) $second->id, AccountLink::autoLinkByDiscord((string) $first->discord_id));
        $this->assertSame((int) $free->id, (int) $second->fresh()->aktenid);
    }
}
