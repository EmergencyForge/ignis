<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Auth\FabricaClient;
use App\Auth\FabricaIdentity;
use App\Http\Controllers\FabricaAuthController;
use App\Models\User;
use App\Session\SessionManager;
use EmergencyForge\Http\Request;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use RuntimeException;
use DomainException;
use App\Models\RegistrationCode;
use Tests\IntegrationTestCase;

final class FabricaLoginTest extends IntegrationTestCase
{
    private const SUBJECT = 'bbbbbbbb-bbbb-4bbb-bbbb-bbbbbbbbbbbb';
    private const OTHER_SUBJECT = 'cccccccc-cccc-4ccc-8ccc-cccccccccccc';
    private const INSTANCE = 'aaaaaaaa-aaaa-4aaa-aaaa-aaaaaaaaaaaa';
    /** @var array<string,mixed> */
    private array $environmentBefore;
    /** @var array<string,mixed> */
    private array $sessionBefore;

    protected function setUp(): void
    {
        parent::setUp();
        $this->environmentBefore = $_ENV;
        $this->sessionBefore = $_SESSION ?? [];
        $_SESSION = [];
        $_ENV['AUTH_MODE'] = 'emergencyforge';
        $_ENV['FABRICA_URL'] = 'https://console.example.test';
        $_ENV['FABRICA_INSTANCE_ID'] = self::INSTANCE;
        $_ENV['FABRICA_INSTANCE_CREDENTIAL'] = self::INSTANCE . '.' . str_repeat('s', 43);
    }

    protected function tearDown(): void
    {
        $_ENV = $this->environmentBefore;
        $_SESSION = $this->sessionBefore;
        parent::tearDown();
    }

    private function account(): User
    {
        return User::query()->create(['username' => 'Local member', 'discord_id' => (string) random_int(10000000, 99999999), 'full_admin' => false, 'role' => (int) \App\Models\Role::query()->where('default', 1)->value('id')]);
    }

    /** @param array<string,mixed> $profile */
    private function performCallback(array $profile = []): \EmergencyForge\Http\Response
    {
        $data = ['username' => 'Sync member', 'subject' => self::SUBJECT, 'instanceId' => self::INSTANCE, 'lease' => str_repeat('x', 43), 'expiresAt' => gmdate('c', time() + 3600), 'maxAge' => 60];
        $data = array_replace($data, $profile);
        $client = new FabricaClient($_ENV['FABRICA_URL'], self::INSTANCE, $_ENV['FABRICA_INSTANCE_CREDENTIAL'], new Client(['handler' => HandlerStack::create(new MockHandler([new Response(200, [], json_encode($data, JSON_THROW_ON_ERROR))]))]));
        $client->begin($_SESSION);
        return (new FabricaAuthController($client))->callback(new Request('GET', '/auth/fabrica/callback', ['code' => str_repeat('c', 43), 'state' => $_SESSION['fabrica_pending']['state']]));
    }

    public function test_open_registration_creates_a_normal_user_and_reuses_the_mapping(): void
    {
        $before = User::query()->count();
        self::assertSame(302, $this->performCallback()->status);
        self::assertTrue(SessionManager::isLoggedIn());
        self::assertSame($before + 1, User::query()->count());
        $user = User::query()->findOrFail(SessionManager::userId());
        self::assertFalse((bool) $user->full_admin);
        self::assertNull($user->discord_id);
        self::assertSame('Sync member', $user->username);
        self::assertSame($user->id, FabricaIdentity::user($_ENV['FABRICA_URL'], self::SUBJECT)?->id);
        self::assertSame(302, $this->performCallback()->status);
        self::assertSame($user->id, SessionManager::userId());
        self::assertSame($before + 1, User::query()->count());
    }

    public function test_linked_identity_uses_existing_account_without_changing_roles(): void
    {
        $user = $this->account();
        FabricaIdentity::link($_ENV['FABRICA_URL'], self::SUBJECT, (int) $user->id);
        $response = $this->performCallback();
        self::assertSame(302, $response->status);
        self::assertSame((int) $user->id, SessionManager::userId());
        self::assertTrue(SessionManager::isLoggedIn());
        self::assertFalse((bool) $user->fresh()->full_admin);
        self::assertSame('Local member', $user->fresh()->username);
        self::assertSame('no-store', $response->headers['Cache-Control']);
        SessionManager::logoutUser();
        self::assertArrayNotHasKey('fabrica_login', $_SESSION);
    }

    public function test_a_different_account_cannot_claim_an_existing_identity(): void
    {
        $first = $this->account(); $second = $this->account();
        FabricaIdentity::link($_ENV['FABRICA_URL'], self::SUBJECT, (int) $first->id);
        $this->expectException(RuntimeException::class);
        FabricaIdentity::link($_ENV['FABRICA_URL'], self::SUBJECT, (int) $second->id);
    }

    public function test_switching_to_central_mode_rejects_an_old_local_session(): void
    {
        SessionManager::loginUser($this->account()->toArray());
        self::assertFalse(SessionManager::isLoggedIn());
        self::assertNull(SessionManager::userId());
    }

    public function test_deleted_or_deactivated_local_account_cannot_log_in(): void
    {
        $user = $this->account();
        FabricaIdentity::link($_ENV['FABRICA_URL'], self::SUBJECT, (int) $user->id);
        $user->is_active = false; $user->save();
        self::assertSame(302, $this->performCallback()->status);
        self::assertFalse(SessionManager::isLoggedIn());
    }

    public function test_invitation_creates_account_and_mapping_and_cannot_be_reused(): void
    {
        $code = RegistrationCode::query()->create(['code' => 'sync-invitation']);
        $user = FabricaIdentity::resolve($_ENV['FABRICA_URL'], self::SUBJECT, 'New member', 'code', $code->code);
        self::assertSame($user->id, $code->fresh()->used_by);
        self::assertNotNull($code->fresh()->used_at);
        self::assertSame($user->id, FabricaIdentity::user($_ENV['FABRICA_URL'], self::SUBJECT)?->id);
        self::assertNull($user->discord_id);
        self::assertFalse((bool) $user->full_admin);
        $before = User::query()->count();
        try {
            FabricaIdentity::resolve($_ENV['FABRICA_URL'], self::OTHER_SUBJECT, 'Another member', 'code', $code->code);
            self::fail('Used invitation accepted');
        } catch (DomainException) {
            self::assertSame($before, User::query()->count());
            self::assertNull(FabricaIdentity::user($_ENV['FABRICA_URL'], self::OTHER_SUBJECT));
        }
    }

    public function test_missing_expired_and_invalid_invitations_create_nothing(): void
    {
        RegistrationCode::query()->create(['code' => 'expired-sync', 'expires_at' => date('Y-m-d H:i:s', time() - 60)]);
        $before = User::query()->count();
        foreach ([null, '', 'unknown-sync', 'expired-sync'] as $code) {
            try {
                FabricaIdentity::resolve($_ENV['FABRICA_URL'], self::SUBJECT, 'New member', 'code', $code);
                self::fail('Invalid invitation accepted');
            } catch (DomainException) {
                self::assertSame($before, User::query()->count());
                self::assertNull(FabricaIdentity::user($_ENV['FABRICA_URL'], self::SUBJECT));
            }
        }
    }

    public function test_closed_and_unknown_modes_refuse_new_users_even_with_an_invitation(): void
    {
        $code = RegistrationCode::query()->create(['code' => 'closed-sync']);
        $before = User::query()->count();
        foreach (['closed', 'invalid'] as $mode) {
            try {
                FabricaIdentity::resolve($_ENV['FABRICA_URL'], self::SUBJECT, 'New member', $mode, $code->code);
                self::fail('Closed registration accepted');
            } catch (DomainException) {
                self::assertSame($before, User::query()->count());
                self::assertNull($code->fresh()->used_at);
            }
        }
    }

    public function test_existing_account_can_sign_in_in_every_mode(): void
    {
        $user = $this->account();
        FabricaIdentity::link($_ENV['FABRICA_URL'], self::SUBJECT, $user->id);
        foreach (['open', 'code', 'closed'] as $mode) {
            $resolved = FabricaIdentity::resolve($_ENV['FABRICA_URL'], self::SUBJECT, null, $mode, null);
            self::assertSame($user->id, $resolved->id);
            self::assertSame('Local member', $resolved->username);
        }
    }

    public function test_invitation_for_an_existing_account_adds_a_character(): void
    {
        $user = $this->account();
        FabricaIdentity::link($_ENV['FABRICA_URL'], self::SUBJECT, $user->id);
        $code = RegistrationCode::query()->create(['code' => 'existing-sync']);

        $character = FabricaIdentity::resolve($_ENV['FABRICA_URL'], self::SUBJECT, null, 'closed', $code->code);

        self::assertNotSame($user->id, $character->id);
        self::assertSame($user->account_id, $character->account_id);
        self::assertNotNull($code->fresh()->used_at);
        self::assertTrue(FabricaIdentity::owns($_ENV['FABRICA_URL'], self::SUBJECT, $character->id));
        self::assertSame(self::SUBJECT, FabricaIdentity::subject($_ENV['FABRICA_URL'], $character->id));
        // Without an invitation the mapped character signs in again.
        self::assertSame($user->id, FabricaIdentity::resolve($_ENV['FABRICA_URL'], self::SUBJECT, null, 'open', null)->id);
    }

    public function test_disabled_account_is_never_recreated_in_any_mode(): void
    {
        $user = $this->account();
        FabricaIdentity::link($_ENV['FABRICA_URL'], self::SUBJECT, $user->id);
        $user->is_active = false; $user->save();
        $before = User::query()->count();
        $code = RegistrationCode::query()->create(['code' => 'disabled-sync']);
        foreach (['open', 'code', 'closed'] as $mode) {
            try {
                FabricaIdentity::resolve($_ENV['FABRICA_URL'], self::SUBJECT, 'New member', $mode, $code->code);
                self::fail('Disabled account admitted');
            } catch (DomainException $e) {
                self::assertStringContainsString('deaktiviert', $e->getMessage());
                self::assertSame($before, User::query()->count());
                self::assertNull($code->fresh()->used_at);
            }
        }
    }

    public function test_a_matching_name_does_not_take_over_an_existing_discord_account(): void
    {
        $existing = $this->account();
        $user = FabricaIdentity::resolve($_ENV['FABRICA_URL'], self::SUBJECT, $existing->username, 'open', null);
        self::assertNotSame($existing->id, $user->id);
        self::assertNull($user->discord_id);
        self::assertSame($existing->discord_id, $existing->fresh()->discord_id);
    }

    public function test_failed_account_creation_rolls_back_the_invitation(): void
    {
        $code = RegistrationCode::query()->create(['code' => 'rollback-sync']);
        $before = User::query()->count();
        $dispatcher = User::getEventDispatcher();
        User::setEventDispatcher(new \Illuminate\Events\Dispatcher());
        User::created(static function (): void { throw new RuntimeException('Injected write failure'); });
        try {
            FabricaIdentity::resolve($_ENV['FABRICA_URL'], self::SUBJECT, 'New member', 'code', $code->code);
            self::fail('Injected failure ignored');
        } catch (RuntimeException $e) {
            self::assertSame('Injected write failure', $e->getMessage());
            self::assertSame($before, User::query()->count());
            self::assertNull($code->fresh()->used_at);
            self::assertNull(FabricaIdentity::user($_ENV['FABRICA_URL'], self::SUBJECT));
        } finally {
            if ($dispatcher !== null) User::setEventDispatcher($dispatcher);
            else User::unsetEventDispatcher();
        }
    }

    public function test_old_fabrica_response_allows_linked_accounts_but_cannot_register_new_ones(): void
    {
        $before = User::query()->count();
        $response = $this->performCallback(['username' => null]);
        self::assertSame(302, $response->status);
        self::assertFalse(SessionManager::isLoggedIn());
        self::assertSame($before, User::query()->count());
        $user = $this->account();
        FabricaIdentity::link($_ENV['FABRICA_URL'], self::SUBJECT, $user->id);
        self::assertSame(302, $this->performCallback(['username' => null])->status);
        self::assertSame($user->id, SessionManager::userId());
    }

    public function test_sync_user_without_discord_cannot_claim_documents_without_an_issuer(): void
    {
        self::assertSame(302, $this->performCallback()->status);
        SessionManager::setPermissions([]);
        foreach ([null, '', 'another-discord-user'] as $issuer) {
            $docId = random_int(1000000, 9999999);
            \Illuminate\Database\Capsule\Manager::table('intra_mitarbeiter_dokumente')->insert(['docid' => $docId, 'ausstellerid' => $issuer]);
            $response = (new \App\Http\Controllers\Api\PersonnelDocumentController())->getDocument(new Request('GET', '/api/documents/get-document', ['docid' => (string) $docId]));
            self::assertSame(403, $response->status);
        }
    }

    public function test_invitation_with_an_employee_links_the_new_account(): void
    {
        $person = \Tests\FixtureFactory::personnel();
        $code = RegistrationCode::query()->create(['code' => 'sync-employee', 'mitarbeiter_id' => $person->id]);

        $user = FabricaIdentity::resolve($_ENV['FABRICA_URL'], self::SUBJECT, 'Invited member', 'code', $code->code);

        self::assertSame((int) $person->id, \App\Personnel\AccountLink::personnelFor((int) $user->id)?->id);
        self::assertSame($user->id, $code->fresh()->used_by);
    }

    public function test_open_registration_redeems_an_invitation_and_links_the_employee(): void
    {
        $person = \Tests\FixtureFactory::personnel();
        $code = RegistrationCode::query()->create(['code' => 'open-employee', 'mitarbeiter_id' => $person->id]);

        $user = FabricaIdentity::resolve($_ENV['FABRICA_URL'], self::SUBJECT, 'Open member', 'open', $code->code);

        self::assertSame((int) $person->id, \App\Personnel\AccountLink::personnelFor((int) $user->id)?->id);
        self::assertSame($user->id, $code->fresh()->used_by);
    }

    public function test_open_registration_ignores_an_invalid_invitation(): void
    {
        $user = FabricaIdentity::resolve($_ENV['FABRICA_URL'], self::SUBJECT, 'Open member', 'open', 'gibt-es-nicht');

        self::assertSame('Open member', $user->username);
        self::assertNull(\App\Personnel\AccountLink::personnelFor((int) $user->id));
    }

    public function test_invitation_without_an_employee_creates_an_unlinked_account(): void
    {
        $code = RegistrationCode::query()->create(['code' => 'sync-plain']);

        $user = FabricaIdentity::resolve($_ENV['FABRICA_URL'], self::SUBJECT, 'Plain member', 'code', $code->code);

        self::assertNull(\App\Personnel\AccountLink::personnelFor((int) $user->id));
    }

    public function test_invitation_for_an_employee_with_an_account_creates_the_account_unlinked(): void
    {
        $person = \Tests\FixtureFactory::personnel();
        $owner = $this->account();
        \App\Personnel\AccountLink::link((int) $owner->id, (int) $person->id, (int) $owner->id);
        $code = RegistrationCode::query()->create(['code' => 'sync-taken', 'mitarbeiter_id' => $person->id]);

        $user = FabricaIdentity::resolve($_ENV['FABRICA_URL'], self::SUBJECT, 'Late member', 'code', $code->code);

        self::assertNull(\App\Personnel\AccountLink::personnelFor((int) $user->id));
        self::assertSame((int) $owner->id, \App\Personnel\AccountLink::userFor((int) $person->id)?->id);
        self::assertTrue(\Illuminate\Database\Capsule\Manager::table('intra_audit_log')->where('user', $user->id)->where('action', 'like', 'Einladung ohne Mitarbeiterverknüpfung eingelöst%')->exists());
    }

    public function test_sync_account_reads_its_employee_from_the_link_after_login(): void
    {
        self::assertSame(302, $this->performCallback()->status);
        $userId = (int) SessionManager::userId();
        self::assertNull(\App\Personnel\AccountLink::current());

        $person = \Tests\FixtureFactory::personnel(['fullname' => 'Sync Person']);
        \App\Personnel\AccountLink::link($userId, (int) $person->id, $userId);

        self::assertSame((int) $person->id, \App\Personnel\AccountLink::currentId());
        self::assertSame('Sync Person', (new \App\Helpers\UserHelper())->getCurrentUserFullnameForAction());
    }

    public function test_discord_invitation_links_the_employee_and_is_redeemed_once(): void
    {
        $role = (int) \App\Models\Role::query()->where('default', 1)->value('id');
        $person = \Tests\FixtureFactory::personnel();
        $code = RegistrationCode::query()->create(['code' => 'discord-employee', 'mitarbeiter_id' => $person->id]);

        $user = \App\Auth\DiscordRegistration::create('800000000000000001', 'discord member', $role, false, $code->code);

        self::assertSame((int) $person->id, \App\Personnel\AccountLink::personnelFor((int) $user->id)?->id);
        self::assertTrue((bool) $code->fresh()->is_used);
        self::assertSame($user->id, $code->fresh()->used_by);

        $before = User::query()->count();
        try {
            \App\Auth\DiscordRegistration::create('800000000000000002', 'second member', $role, false, $code->code);
            self::fail('Used invitation accepted');
        } catch (DomainException) {
            self::assertSame($before, User::query()->count());
        }

        // Ohne Mitarbeiter in der Einladung bleibt das Konto frei.
        $plain = RegistrationCode::query()->create(['code' => 'discord-plain']);
        $free = \App\Auth\DiscordRegistration::create('800000000000000003', 'plain member', $role, false, $plain->code);
        self::assertNull(\App\Personnel\AccountLink::personnelFor((int) $free->id));
    }

    public function test_discord_registration_falls_back_to_the_unique_discord_match(): void
    {
        $role = (int) \App\Models\Role::query()->where('default', 1)->value('id');
        $person = \Tests\FixtureFactory::personnel(['discordtag' => '800000000000000010']);

        $user = \App\Auth\DiscordRegistration::create('800000000000000010', 'open member', $role);

        self::assertSame((int) $person->id, \App\Personnel\AccountLink::personnelFor((int) $user->id)?->id);
    }

    public function test_callback_keeps_the_discord_id_current(): void
    {
        $id = '123456789012345678';
        self::assertSame(302, $this->performCallback(['discordId' => $id])->status);
        $user = User::query()->findOrFail(SessionManager::userId());
        self::assertSame($id, $user->discord_id);

        // Unlinked at Discord: the copy stays, and Fabrica refuses it at the tablet.
        self::assertSame(302, $this->performCallback(['discordId' => null])->status);
        self::assertSame($id, $user->fresh()->discord_id);
    }

    public function test_callback_never_takes_a_discord_id_from_an_active_account(): void
    {
        $holder = $this->account();
        $holder->discord_id = '123456789012345678';
        $holder->save();
        self::assertSame(302, $this->performCallback(['discordId' => '123456789012345678'])->status);
        $user = User::query()->findOrFail(SessionManager::userId());
        self::assertNotSame((int) $holder->id, (int) $user->id);
        self::assertNull($user->discord_id);
    }

    /** @param array<string,mixed> $answer */
    private function tabletLogin(User $user, int $status = 200, array $answer = []): \EmergencyForge\Http\Response
    {
        // Name in einer Variablen: ein zweites wörtliches define('BASE_PATH')
        // ließe PHPStan die Konstante im ganzen Projekt vergessen.
        $constant = 'BASE_PATH';
        if (!defined($constant)) {
            define($constant, '/');
        }
        $token = 'tablet-token-' . random_int(1000, 9999);
        \Illuminate\Database\Capsule\Manager::table('intra_tablet_login_tokens')->insert([
            'user_id' => $user->id, 'discord_id' => '123456789012345678', 'token_hash' => hash('sha256', $token),
            'expires_at' => date('Y-m-d H:i:s', time() + 60), 'created_at' => date('Y-m-d H:i:s'),
        ]);
        \Illuminate\Database\Capsule\Manager::table('intra_config')->where('config_key', 'TABLET_LOGIN_ENABLED')->update(['config_value' => 'true']);
        $data = array_replace(['username' => 'Sync member', 'subject' => self::SUBJECT, 'instanceId' => self::INSTANCE, 'lease' => str_repeat('x', 43), 'expiresAt' => gmdate('c', time() + 3600), 'maxAge' => 60], $answer);
        $client = new FabricaClient($_ENV['FABRICA_URL'], self::INSTANCE, $_ENV['FABRICA_INSTANCE_CREDENTIAL'], new Client(['handler' => HandlerStack::create(new MockHandler([new Response($status, [], json_encode($data, JSON_THROW_ON_ERROR))]))]));
        return (new \App\Http\Controllers\TabletLoginController($client))->login(new Request('GET', '/auth/tablet', ['token' => $token]));
    }

    public function test_tablet_login_gets_a_lease_that_survives_the_session_check(): void
    {
        $user = $this->account();
        FabricaIdentity::link($_ENV['FABRICA_URL'], self::SUBJECT, (int) $user->id);

        self::assertSame(302, $this->tabletLogin($user)->status);

        self::assertSame((int) $user->id, (int) $_SESSION['userid']);
        self::assertSame(str_repeat('x', 43), $_SESSION['fabrica_login']['lease']);
        \App\Auth\FabricaSession::enforce();
        self::assertSame((int) $user->id, (int) ($_SESSION['userid'] ?? 0));
    }

    public function test_tablet_login_stops_when_fabrica_refuses(): void
    {
        $user = $this->account();
        FabricaIdentity::link($_ENV['FABRICA_URL'], self::SUBJECT, (int) $user->id);

        self::assertSame(302, $this->tabletLogin($user, 401)->status);

        self::assertArrayNotHasKey('userid', $_SESSION);
        self::assertArrayNotHasKey('fabrica_login', $_SESSION);
    }

    public function test_tablet_login_needs_a_linked_identity(): void
    {
        self::assertSame(302, $this->tabletLogin($this->account())->status);

        self::assertArrayNotHasKey('userid', $_SESSION);
    }

    public function test_login_route_can_resolve_its_controller_and_start_the_handoff(): void
    {
        $controller = $GLOBALS['app_container']->get(FabricaAuthController::class);
        self::assertSame(302, $controller->login(new Request('GET', '/auth/fabrica'))->status);
    }
}
