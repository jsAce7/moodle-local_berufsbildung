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
 * Ausgeloest, wenn die Aufloesung eines Lehrvertrags erfasst oder geaendert wird.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\event;

/**
 * Im Benutzerkontext der lernenden Person, relateduserid ist sie selbst.
 */
class lehrvertrag_aufgeloest extends \core\event\base {
    /**
     * Setzt die Grundeigenschaften des Events.
     */
    protected function init() {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'local_berufsbildung_aufloesung';
    }

    /**
     * Lokalisierter Eventname.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('event:lehrvertrag_aufgeloest', 'local_berufsbildung');
    }

    /**
     * Beschreibung fuer den Log-Bericht.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '{$this->userid}' recorded the termination of the apprenticeship contract " .
            "of the user with id '{$this->relateduserid}', last day '" . date('Y-m-d', (int) $this->other['letzter_tag']) . "'.";
    }

    /**
     * Link zur Uebersicht der Aufloesungen.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/local/berufsbildung/aufloesungen.php');
    }

    /**
     * Prueft die uebergebenen Daten.
     */
    protected function validate_data() {
        parent::validate_data();

        if (!isset($this->relateduserid)) {
            throw new \coding_exception('The relateduserid must be set.');
        }
        if (!isset($this->other['letzter_tag'])) {
            throw new \coding_exception('The letzter_tag must be set in other.');
        }
    }

    /**
     * Aufloesungen werden nie mit einem Kurs wiederhergestellt.
     *
     * @return bool
     */
    public static function get_objectid_mapping() {
        return false;
    }

    /**
     * Die Bemerkung steht nicht im Log, nur das Datum.
     *
     * @return bool
     */
    public static function get_other_mapping() {
        return false;
    }
}
