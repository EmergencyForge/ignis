<?php

declare(strict_types=1);

namespace App\Auth;

use App\Models\Account;
use App\Models\User;
use App\Session\SessionManager;
use App\Support\AccountIdentity;

/**
 * Die Charaktere des angemeldeten Kontos und der Wechsel zwischen ihnen.
 *
 * Ein Wechsel ist eine neue Sitzung für einen anderen Charakter desselben
 * Kontos: Rechte, Mitarbeiter und Postfach kommen vom Ziel, die Anmeldung
 * beim Konto (Discord oder Sync) bleibt. Dass das Ziel zum Konto gehört,
 * prüft nur der Server; die Auswahl im Browser ist bloß eine Liste.
 */
final class Characters
{
    /** Sitzungsschlüssel für ein angemeldetes Konto, das noch keinen Charakter gewählt hat. */
    public const PENDING = 'characters_pending_account';

    /** So lange gilt die Vormerkung nach der Anmeldung. */
    public const PENDING_TTL = 600;

    /** @var array<string, list<array{id:int, name:string, initials:string, photo:?string, subtitle:?string, role:?string, current:bool}>> */
    private static array $cache = [];

    /**
     * Auswahlliste fürs Konto, der aktuelle Charakter vorn.
     *
     * @return list<array{id:int, name:string, initials:string, photo:?string, subtitle:?string, role:?string, current:bool}>
     */
    public static function forAccount(int $accountId, ?int $currentUserId = null): array
    {
        $key = $accountId . ':' . (int) $currentUserId;
        if (isset(self::$cache[$key])) {
            return self::$cache[$key];
        }
        $account = Account::query()->find($accountId);
        if ($account === null) {
            return [];
        }

        $list = [];
        foreach ($account->characters() as $user) {
            $identity = AccountIdentity::resolve($user->mitarbeiter, (string) $user->username);
            $role = $user->full_admin ? 'Admin+' : $user->userRole?->name;
            $list[] = [
                'id'       => (int) $user->id,
                'name'     => $identity['name'],
                'initials' => $identity['initials'],
                'photo'    => $identity['photo'],
                'subtitle' => $identity['rank'] ?? $role,
                // Steht die Rolle schon als Unterzeile da, entfällt der Chip.
                'role'     => $identity['rank'] === null ? null : $role,
                'current'  => $currentUserId !== null && (int) $user->id === $currentUserId,
            ];
        }
        usort($list, static fn (array $a, array $b): int => (int) $b['current'] <=> (int) $a['current']);

        return self::$cache[$key] = $list;
    }

    /**
     * Charaktere des angemeldeten Kontos; leer ohne Anmeldung.
     *
     * @return list<array{id:int, name:string, initials:string, photo:?string, subtitle:?string, role:?string, current:bool}>
     */
    public static function ofCurrentAccount(): array
    {
        $accountId = SessionManager::accountId();

        return $accountId === null ? [] : self::forAccount($accountId, SessionManager::userId());
    }

    /**
     * Hat das angemeldete Konto mehrere Charaktere? Aus der Sitzung, damit
     * Kopfleiste und efOS keine Abfrage je Seite kosten. Gezählt wird bei
     * jeder Anmeldung und jedem Wechsel (SessionManager::loginAccount()).
     */
    public static function currentHasSeveral(): bool
    {
        return (int) ($_SESSION['characters'] ?? 0) > 1;
    }

    /** Aktive Charaktere des Kontos. */
    public static function count(?int $accountId): int
    {
        return $accountId === null ? 0 : User::query()->where('account_id', $accountId)->where('is_active', 1)->count();
    }

    public static function hasSeveral(?int $accountId): bool
    {
        return self::count($accountId) > 1;
    }

    /** Der Charakter, falls er aktiv ist und zu diesem Konto gehört. */
    public static function find(int $accountId, int $userId): ?User
    {
        return User::query()->where('account_id', $accountId)->where('is_active', 1)->whereKey($userId)->first();
    }

    /** Charakter, mit dem das Konto ohne Auswahl startet: der zuletzt gewählte, sonst der erste aktive. */
    public static function preferred(Account $account): ?User
    {
        $characters = User::query()->where('account_id', $account->id)->where('is_active', 1)->orderBy('id');
        $last = $account->last_user_id === null ? null : (clone $characters)->where('id', $account->last_user_id)->first();

        return $last ?? $characters->first();
    }

    /**
     * Konto mit mehreren Charakteren nach der Anmeldung: keiner ist aktiv,
     * bis die Auswahl einen wählt. Die Sync-Anmeldung wartet in der
     * Vormerkung und geht an den gewählten Charakter.
     *
     * @param array<string, mixed>|null $fabricaLogin
     */
    public static function await(Account $account, ?array $fabricaLogin = null): void
    {
        SessionManager::start();
        SessionManager::logoutUser();
        SessionManager::regenerate();
        $_SESSION[self::PENDING] = [
            'account' => (int) $account->id,
            'until'   => time() + self::PENDING_TTL,
            'fabrica' => $fabricaLogin,
        ];
    }

    /** Konto, das auf die Auswahl wartet, solange die Vormerkung gilt. */
    public static function pendingAccount(): ?int
    {
        $pending = $_SESSION[self::PENDING] ?? null;
        if (!is_array($pending) || !is_int($pending['account'] ?? null) || (int) ($pending['until'] ?? 0) < time()) {
            unset($_SESSION[self::PENDING]);
            return null;
        }

        return $pending['account'];
    }

    /** @return array<string, mixed>|null */
    public static function pendingFabricaLogin(): ?array
    {
        $pending = $_SESSION[self::PENDING] ?? null;
        $login = is_array($pending) ? ($pending['fabrica'] ?? null) : null;

        return is_array($login) ? $login : null;
    }

    /** Merkt den Charakter fürs nächste Mal, etwa für das Tablet. */
    public static function remember(int $accountId, int $userId): void
    {
        Account::query()->whereKey($accountId)->update(['last_user_id' => $userId, 'updated_at' => date('Y-m-d H:i:s')]);
    }

    public static function forget(): void
    {
        self::$cache = [];
    }
}
