<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Eloquent-Model für `intra_accounts`: wer sich anmeldet. Die Charaktere des
 * Kontos sind Zeilen in `intra_users` mit eigener Rolle, eigenem Mitarbeiter
 * und eigenem Postfach; wer gerade arbeitet, steht in der Sitzung.
 *
 * @property int         $id
 * @property string|null $discord_id
 * @property string      $username
 * @property int|null    $last_user_id  zuletzt gewählter Charakter
 * @property \DateTime   $created_at
 * @property \DateTime|null $updated_at
 */
class Account extends Model
{
    protected $table = 'intra_accounts';

    /** @var array<string, string> */
    protected $casts = [
        'id'           => 'integer',
        'last_user_id' => 'integer',
        'created_at'   => 'datetime',
        'updated_at'   => 'datetime',
    ];

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'account_id', 'id');
    }

    /**
     * Konto zur Discord-ID, angelegt beim ersten Charakter. Ohne Discord-ID
     * (Sync-Konten) bekommt jeder Charakter ein eigenes Konto.
     */
    public static function forDiscord(?string $discordId, string $username): self
    {
        $discordId = $discordId === null || trim($discordId) === '' ? null : trim($discordId);
        if ($discordId !== null) {
            $existing = self::query()->where('discord_id', $discordId)->first();
            if ($existing !== null) {
                return $existing;
            }
        }

        return self::query()->create([
            'discord_id' => $discordId,
            'username'   => mb_substr($username !== '' ? $username : 'Konto', 0, 255),
        ]);
    }

    /**
     * Aktive Charaktere, der zuletzt gewählte zuerst, dann in der Reihenfolge des Anlegens.
     *
     * @return Collection<int, User>
     */
    public function characters(): Collection
    {
        return User::query()
            ->where('account_id', $this->id)
            ->where('is_active', 1)
            ->with(['userRole', 'mitarbeiter.dienstgradModel'])
            ->orderBy('id')
            ->get()
            ->sortBy(fn (User $user): int => $user->id === $this->last_user_id ? 0 : 1)
            ->values();
    }
}
