<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Scheduled Task: Zuordnungen nach Ablauf der Aufbewahrungsfrist loeschen.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\task;

use core\task\scheduled_task;
use local_berufsbildung\service\aufloesung_service;
use local_berufsbildung\service\konto_bereinigung_service;
use local_berufsbildung\service\zuordnung_retention_service;

/**
 * Geplante Aufgabe: abgelaufene Zuordnungen loeschen.
 */
class zuordnung_retention extends scheduled_task {
    /**
     * Anzeigename der geplanten Aufgabe.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('task:zuordnung_retention', 'local_berufsbildung');
    }

    /**
     * Fuehrt die geplante Aufgabe aus.
     *
     */
    public function execute(): void {
        // Sicherheitsnetz fuer Konten, die am Observer auf user_deleted
        // vorbei geloescht wurden (etwa vor dessen Einfuehrung).
        $verwaist = (new konto_bereinigung_service())->bereinige_verwaiste();
        if ($verwaist > 0) {
            mtrace(sprintf('local_berufsbildung: Daten von %d geloeschten Konto/Konten bereinigt.', $verwaist));
        }

        $ergebnis = (new zuordnung_retention_service())->bereinige_abgelaufene();

        $aufloesungen = (new aufloesung_service())->bereinigen();
        if ($aufloesungen > 0) {
            mtrace(sprintf('local_berufsbildung: %d Aufloesung(en) von Lehrvertraegen geloescht.', $aufloesungen));
        }

        mtrace(sprintf(
            'local_berufsbildung: %d Person(en) geprueft, %d geloescht, %d wegen Aufbewahrungspflicht uebersprungen.',
            $ergebnis['geprueft'],
            $ergebnis['geloescht'],
            $ergebnis['uebersprungen_aufbewahrung']
        ));
    }
}
