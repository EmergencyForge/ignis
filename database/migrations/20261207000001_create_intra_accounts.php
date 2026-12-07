<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Ein Konto, mehrere Charaktere. `intra_accounts` ist, wer sich anmeldet
 * (Discord-ID), eine Zeile in `intra_users` ist ein Charakter dieses Kontos
 * mit eigener Rolle, eigenem Mitarbeiter (aktenid) und eigenem Postfach.
 * Alle Spalten, die auf `intra_users` zeigen, meinen weiter den Charakter,
 * der gehandelt hat.
 *
 * Der Bestand bekommt je Benutzer ein eigenes Konto, zusammengelegt wird
 * nichts. Teilen sich Benutzer heute eine Discord-ID, trägt nur das Konto
 * des Benutzers mit der kleinsten ID sie, wie bisher findet die Discord-
 * Anmeldung nur diesen. Welche zusammengehören, entscheidet ein Admin.
 */
final class CreateIntraAccounts extends AbstractMigration
{
    public function up(): void
    {
        $this->table('intra_accounts', [
            'signed'    => true,
            'engine'    => 'InnoDB',
            'encoding'  => 'utf8mb4',
            'collation' => 'utf8mb4_general_ci',
        ])
            ->addColumn('discord_id', 'string', ['limit' => 32, 'null' => true])
            ->addColumn('username', 'string', ['limit' => 255])
            ->addColumn('last_user_id', 'integer', ['null' => true])
            ->addColumn('created_at', 'datetime', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('updated_at', 'datetime', ['null' => true])
            ->addIndex(['discord_id'], ['unique' => true, 'name' => 'uniq_accounts_discord'])
            ->create();

        $this->table('intra_users')
            ->addColumn('account_id', 'integer', ['null' => true, 'after' => 'id'])
            ->addIndex(['account_id'], ['name' => 'idx_users_account'])
            ->update();

        // Ein Konto je Benutzer; die Benutzer-ID als Konto-ID hält die Zuordnung ohne Schleife.
        $this->execute(
            "INSERT INTO intra_accounts (id, discord_id, username, last_user_id, created_at)
             SELECT u.id,
                    CASE WHEN u.discord_id IS NULL OR u.discord_id = '' THEN NULL
                         WHEN u.id = (SELECT MIN(o.id) FROM intra_users o WHERE o.discord_id = u.discord_id) THEN u.discord_id
                         ELSE NULL END,
                    u.username, u.id, u.created_at
             FROM intra_users u"
        );
        $this->execute('UPDATE intra_users SET account_id = id');
        $this->execute('ALTER TABLE intra_accounts AUTO_INCREMENT = 1');

        $this->table('intra_users')
            ->addForeignKey('account_id', 'intra_accounts', 'id', ['delete' => 'RESTRICT', 'constraint' => 'fk_users_account'])
            ->update();
        $this->table('intra_accounts')
            ->addForeignKey('last_user_id', 'intra_users', 'id', ['delete' => 'SET_NULL', 'constraint' => 'fk_accounts_last_user'])
            ->update();
    }

    public function down(): void
    {
        $this->table('intra_accounts')->dropForeignKey('last_user_id')->update();
        $this->table('intra_users')->dropForeignKey('account_id')->update();
        $this->table('intra_users')->removeIndexByName('idx_users_account')->removeColumn('account_id')->update();
        $this->table('intra_accounts')->drop()->save();
    }
}
