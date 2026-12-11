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
 * Hook: die Faelligkeiten einer lernenden Person haben sich geaendert.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\hook;

/**
 * Ausgeloest von api::termine_nachfuehren(), also sofort nach einer
 * Handlung in einer Quelle, die Faelligkeiten aendert (Bericht
 * freigegeben, Eintrag visiert ...). Fuer Plugins, die Faelligkeiten
 * zwischenspeichern, etwa den Dashboard-Block. Zeitliche Aenderungen ohne
 * Handlung (ein Semester beginnt) loesen ihn nicht aus.
 */
#[\core\attribute\tags('local_berufsbildung')]
#[\core\attribute\label('Die Fälligkeiten einer lernenden Person haben sich durch eine Handlung geändert.')]
final class faelligkeiten_geaendert {
    /** @var int Die lernende Person. */
    public readonly int $lernendeid;

    /**
     * Haelt fest, wessen Faelligkeiten sich geaendert haben.
     *
     * @param int $lernendeid Die lernende Person
     */
    public function __construct(int $lernendeid) {
        $this->lernendeid = $lernendeid;
    }
}
