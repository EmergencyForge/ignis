<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Eloquent-Model für `intra_users`: System-Benutzer mit Discord-Login.
 *
 * @property int         $id
 * @property int|null    $account_id Konto, zu dem dieser Charakter gehört (App\Models\Account)
 * @property string      $username
 * @property string|null $fullname
 * @property \DateTime   $created_at
 * @property string|null $discord_id
 * @property int|null    $aktenid
 * @property int         $role
 * @property bool        $full_admin
 * @property bool        $is_active
 * @property \DateTime|null $deactivated_at
 * @property int|null    $deactivated_by
 * @property array<string, mixed>|null $theme_config
 * @property string      $theme  dark|light|system, siehe ProfileController::theme()
 * @property string|null $locale BCP-47-Tag, null für APP_LOCALE, siehe ProfileController::locale()
 * @property-read Account|null $account
 * @property-read Role|null $userRole
 * @property-read Personnel|null $mitarbeiter
 *
 * @method static Builder<static> active()
 * @method static Builder<static> inactive()
 */
class User extends Model
{
    protected $table = 'intra_users';

    /** @var array<string, string> */
    protected $casts = [
        'id'             => 'integer',
        'account_id'     => 'integer',
        'aktenid'        => 'integer',
        'role'           => 'integer',
        'full_admin'     => 'boolean',
        'is_active'      => 'boolean',
        'deactivated_by' => 'integer',
        'created_at'     => 'datetime',
        'deactivated_at' => 'datetime',
        'theme_config'   => 'array',
    ];

    /**
     * Diese Felder werden bei JSON-Serialisierung ausgeblendet (für API-Responses).
     */
    protected $hidden = [
        'theme_config',
    ];

    /**
     * Jeder Benutzer ist ein Charakter eines Kontos. Ohne Angabe kommt er in
     * das Konto seiner Discord-ID, sonst in ein neues: wer einen Benutzer mit
     * einer bekannten Discord-ID anlegt, gibt diesem Konto einen weiteren
     * Charakter.
     */
    protected static function booted(): void
    {
        static::creating(static function (User $user): void {
            if ($user->account_id === null) {
                $user->account_id = Account::forDiscord($user->discord_id, (string) $user->username)->id;
            }
        });
    }

    /** @return BelongsTo<Account, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id', 'id');
    }

    /**
     * Beziehung: User → Role.
     *
     * Foreign Key heißt `role` (nicht `role_id`), daher explizit angegeben.
     * Die Methode heißt absichtlich `userRole`, weil `role` mit der Spalte
     * kollidieren würde.
     *
     * @return BelongsTo<Role, $this>
     */
    public function userRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role', 'id');
    }

    /**
     * Beziehung: User → Mitarbeiter über aktenid → intra_mitarbeiter.id.
     * Optional: nicht jeder User hat ein verknüpftes Mitarbeiter-Profil.
     * Gesetzt wird die Verknüpfung über App\Personnel\AccountLink.
     *
     * @return BelongsTo<Personnel, $this>
     */
    public function mitarbeiter(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'aktenid', 'id');
    }

    /**
     * Convenience: Aktive User-Filter für Queries.
     *
     * @param Builder<self> $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', 1);
    }

    /**
     * Convenience: Inaktive (deaktivierte) User.
     *
     * @param Builder<self> $query
     */
    public function scopeInactive(Builder $query): void
    {
        $query->where('is_active', 0);
    }
}
