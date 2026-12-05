<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Einsatzbereitschaft eines Fahrzeugs (Vehicle::READINESS), gesetzt nur von
 * Hand in der Fahrzeugliste. Getrennt vom FMS-Status current_status, den der
 * EMD-Sync überschreibt: die Werkstatt soll kein Funkstatus wegräumen.
 */
final class AddReadinessToIntraFahrzeuge extends AbstractMigration
{
    public function change(): void
    {
        $table = $this->table('intra_fahrzeuge');

        if (!$table->hasColumn('readiness')) {
            $table->addColumn('readiness', 'string', [
                'limit'   => 20,
                'null'    => false,
                'default' => 'ready',
                'after'   => 'active',
            ])->update();
        }
    }
}
