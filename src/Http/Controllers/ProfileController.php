<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Helpers\Flash;
use App\Helpers\Theme;
use App\Localization\Locale;
use App\Models\User;
use App\Security\CsrfProtection;
use App\Session\SessionManager;
use App\Support\DeskShell;
use EmergencyForge\Ui\Desk;
use EmergencyForge\Http\Request;
use EmergencyForge\Http\Response;

/**
 * Einstellungen des eigenen Kontos. Vorerst nur der Darstellungsmodus;
 * das Benutzermenü in der Navbar postet hierher.
 */
final class ProfileController extends Controller
{
    /**
     * POST /profile/theme: Darstellungsmodus speichern. Wirkt sofort über
     * die Session, dauerhaft über die Spalte intra_users.theme. Zurück geht
     * es dorthin, wo der Wechsel ausgelöst wurde.
     */
    public function theme(Request $request): Response
    {
        $back = $this->backTarget($request);

        if (!CsrfProtection::validateToken((string) ($request->post['csrf_token'] ?? ''))) {
            Flash::error('Die Anfrage war ungültig. Bitte versuche es noch einmal.');
            return Response::redirect($back);
        }

        $theme = (string) ($request->post['theme'] ?? '');
        if (!in_array($theme, Theme::MODES, true)) {
            Flash::error('Unbekannter Darstellungsmodus.');
            return Response::redirect($back);
        }

        self::ownCharacters()?->update(['theme' => $theme]);
        SessionManager::set('theme', $theme);
        Theme::flagTransition();

        return Response::redirect($back);
    }

    /**
     * POST /profile/locale: Sprache speichern, nur eine aus APP_LOCALES.
     * Wie beim Darstellungsmodus wirkt die Session sofort, die Spalte
     * intra_users.locale beim nächsten Login.
     */
    public function locale(Request $request): Response
    {
        $back = $this->backTarget($request);

        if (!CsrfProtection::validateToken((string) ($request->post['csrf_token'] ?? ''))) {
            Flash::error(t('ignis.request.invalid'));
            return Response::redirect($back);
        }

        $locale = (string) ($request->post['locale'] ?? '');
        if (!Locale::isAvailable($locale)) {
            Flash::error(t('ignis.profile.locale_unknown'));
            return Response::redirect($back);
        }

        self::ownCharacters()?->update(['locale' => $locale]);
        SessionManager::set('locale', $locale);

        return Response::redirect($back);
    }

    /**
     * POST /profile/ui: Oberfläche dieses Geräts (Klassisch, Automatisch,
     * Desktop, Tablet). Hängt am Gerät, nicht am Konto, deshalb nur das
     * Cookie (App\Support\DeskShell).
     */
    public function ui(Request $request): Response
    {
        $back = $this->backTarget($request);
        $mode = (string) ($request->post['ui'] ?? '');
        if (!in_array($mode, Desk::MODES, true)) {
            Flash::error('Unbekannte Oberfläche.');
            return Response::redirect($back);
        }
        DeskShell::remember($mode);

        return Response::redirect($back);
    }

    /**
     * POST /profile/discord-dm: Benachrichtigungen per Discord-DM an oder
     * aus (intra_users.discord_dm). Einladungen betrifft das nicht, die
     * gehen nur an Personen ohne Konto.
     */
    public function discordDm(Request $request): Response
    {
        $back = $this->backTarget($request);

        if (!CsrfProtection::validateToken((string) ($request->post['csrf_token'] ?? ''))) {
            Flash::error('Die Anfrage war ungültig. Bitte versuche es noch einmal.');
            return Response::redirect($back);
        }

        $enabled = ($request->post['discord_dm'] ?? '') === '1';
        $userId  = SessionManager::userId();
        if ($userId !== null) {
            User::query()->whereKey($userId)->update(['discord_dm' => $enabled ? 1 : 0]);
        }
        Flash::success($enabled
            ? 'Benachrichtigungen kommen jetzt auch per Discord-DM.'
            : 'Keine Benachrichtigungen mehr per Discord-DM.');

        return Response::redirect($back);
    }

    /**
     * Ziel nach dem Umschalten: der Referer, aber nur, wenn er zu dieser
     * Installation gehört. Ein fremder Host darf nicht bestimmen, wo der
     * Nutzer landet.
     */
    private function backTarget(Request $request): string
    {
        $base    = defined('BASE_PATH') ? (string) BASE_PATH : '/';
        $home    = $base . 'index';
        $referer = (string) ($request->server['HTTP_REFERER'] ?? '');
        if ($referer === '') {
            return $home;
        }

        $refererHost = (string) parse_url($referer, PHP_URL_HOST);
        $ownHost     = (string) ($request->server['HTTP_HOST'] ?? '');
        if ($refererHost === '' || $ownHost === '' || strcasecmp($refererHost, $ownHost) !== 0) {
            return $home;
        }

        $path = (string) parse_url($referer, PHP_URL_PATH);
        if ($path === '' || !str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return $home;
        }

        $query = (string) parse_url($referer, PHP_URL_QUERY);

        return $path . ($query !== '' ? '?' . $query : '');
    }

    /**
     * Darstellung und Sprache gelten fürs Konto: alle Charaktere bekommen sie,
     * damit ein Wechsel nichts umstellt.
     *
     * @return \Illuminate\Database\Eloquent\Builder<User>|null
     */
    private static function ownCharacters(): ?\Illuminate\Database\Eloquent\Builder
    {
        $userId = SessionManager::userId();
        if ($userId === null) {
            return null;
        }
        $accountId = SessionManager::accountId();

        return $accountId !== null
            ? User::query()->where('account_id', $accountId)
            : User::query()->whereKey($userId);
    }
}
