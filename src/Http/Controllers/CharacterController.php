<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Auth\Characters;
use App\Http\FiveMSupport;
use App\Session\SessionManager;
use App\Support\DeskShell;
use App\Utils\AuditLogger;
use EmergencyForge\Http\Request;
use EmergencyForge\Http\Response;

/**
 * Charakterwahl nach der Anmeldung und der Wechsel zwischen den
 * Charakteren eines Kontos (App\Auth\Characters).
 *
 * Zwei Zustände führen hierher: ein angemeldeter Charakter, der wechseln
 * will, oder ein Konto mit mehreren Charakteren direkt nach der Anmeldung,
 * das noch keinen gewählt hat (Characters::PENDING, zehn Minuten gültig).
 */
final class CharacterController extends Controller
{
    private const ERROR = 'characters_error';

    /** GET /characters */
    public function index(Request $request): Response
    {
        $accountId = $this->accountId();
        if ($accountId === null) {
            return Response::redirect(self::base() . 'login');
        }
        $characters = Characters::forAccount($accountId, SessionManager::userId());
        if ($characters === []) {
            return Response::redirect(self::base() . 'login');
        }

        $mode = DeskShell::mode();
        $inGame = FiveMSupport::isCitizenFx();
        $error = SessionManager::get(self::ERROR);
        SessionManager::forget(self::ERROR);

        ob_start();
        try {
            $this->renderView('auth/characters', [
                'characters' => $characters,
                'loggedIn'   => SessionManager::isLoggedIn(),
                'stage'      => $mode !== 'classic',
                'touch'      => $mode === 'tablet' || $inGame,
                'inGame'     => $inGame,
                'error'      => is_string($error) ? $error : null,
            ]);
        } finally {
            $body = (string) ob_get_clean();
        }

        return new Response(200, $body, [
            'Content-Type'  => 'text/html; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }

    /** POST /characters, Feld user_id */
    public function select(Request $request): Response
    {
        $accountId = $this->accountId();
        if ($accountId === null) {
            return Response::redirect(self::base() . 'login');
        }

        $target = Characters::find($accountId, (int) ($request->post['user_id'] ?? 0));
        if ($target === null) {
            SessionManager::set(self::ERROR, 'Diesen Charakter gibt es in deinem Konto nicht.');
            return Response::redirect(self::base() . 'characters');
        }

        $previous = SessionManager::userId();
        if ($previous === (int) $target->id) {
            return Response::redirect(self::base() . 'index');
        }

        // Die Anmeldung beim Konto bleibt, nur der Charakter dahinter wechselt.
        $fabrica = $_SESSION['fabrica_login'] ?? Characters::pendingFabricaLogin();
        SessionManager::loginAccount($target->toArray());
        if (is_array($fabrica)) {
            $_SESSION['fabrica_login'] = ['localUserId' => (int) $target->id] + $fabrica;
        }

        (new AuditLogger())->log(
            (int) $target->id,
            $previous === null ? 'Charakter gewählt' : 'Charakter gewechselt',
            null,
            'System',
            0,
            ['user_id' => (int) $target->id, 'from_user_id' => $previous, 'account_id' => $accountId],
        );

        return Response::redirect(SessionManager::pullRedirectUrl() ?? self::base() . 'index');
    }

    /** Konto der Sitzung: angemeldet, sonst eine noch gültige Vormerkung. */
    private function accountId(): ?int
    {
        SessionManager::start();
        if (SessionManager::isLoggedIn()) {
            return SessionManager::accountId();
        }

        return Characters::pendingAccount();
    }

    private static function base(): string
    {
        return defined('BASE_PATH') ? (string) BASE_PATH : '/';
    }
}
