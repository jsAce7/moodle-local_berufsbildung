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
 * Einsaetze dem Block zuordnen, der ihre Nummer traegt.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\service;

use local_berufsbildung\persistent\block;
use local_berufsbildung\persistent\einsatz;

/**
 * Der Versetzungsplan nennt Bloecke ueber ihre Nummer, ein Einsatz verweist
 * auf die Block-ID. Werden in Moodle Nummern getauscht oder korrigiert,
 * sollen die Versetzungsplaene das sofort zeigen, nicht erst nach der
 * naechsten Lieferung: jeder Einsatz gehoert zu dem Block, der die Nummer
 * aus seiner Plan-Zelle traegt.
 *
 * Das gilt fuer alle Einsaetze mit dieser Nummer, auch vergangene - der
 * Plan meinte mit der Nummer immer diesen Block. Ein Einsatz, dessen Nummer
 * gerade kein Block traegt (etwa mitten in einem Tausch), bleibt bei seinem
 * bisherigen Block. Einer ohne gespeicherte Nummer wird nie verschoben.
 *
 * Aufgerufen von block nach jedem Anlegen und Speichern.
 */
class block_nummer_service {
    /**
     * Haengt alle Einsaetze mit der Nummer des Blocks an diesen Block.
     *
     * @param block $block
     * @return int Anzahl verschobener Einsaetze
     */
    public function ordne_einsaetze_zu(block $block): int {
        global $DB;

        $blockid = (int) $block->get('id');
        $bedingung = 'blocknummer = :nummer AND blockid <> :blockid';
        $parameter = ['nummer' => (string) $block->get('nummer'), 'blockid' => $blockid];

        $anzahl = $DB->count_records_select(einsatz::TABLE, $bedingung, $parameter);
        if ($anzahl > 0) {
            $DB->set_field_select(einsatz::TABLE, 'blockid', $blockid, $bedingung, $parameter);
        }

        return $anzahl;
    }
}
