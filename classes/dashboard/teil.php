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
 * Ein Teil des Dashboard-Blocks aus einem aufsetzenden Plugin.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\dashboard;

/**
 * Ein aufsetzendes Plugin steuert dem Dashboard-Block (block_berufsbildung)
 * einen eigenen Teil bei, mit der Funktion
 * <komponente>_berufsbildung_dashboard(int $userid): array in seiner
 * lib.php, die fuer die angemeldete Person ihre Teile liefert (meist keinen
 * oder einen). So zeigt etwa der Bildungsbericht Fachvorgesetzten ihre
 * Arbeitsplatzberichte, ohne dass der Block dessen Klassen kennt.
 *
 * Der Block teilt die Aufgaben ein wie bei Berufsbildner/innen (ueberfaellig,
 * diese Woche, ohne Frist, spaeter), fasst gleiche zusammen und zeigt die
 * Listen darunter. Das Plugin prueft selbst, wer was sehen darf.
 */
final class teil {
    /** @var string Eindeutig, z.B. "local_bildungsbericht_abteilung". */
    public readonly string $schluessel;
    /** @var string Titel, z.B. "Meine Abteilung". */
    public readonly string $titel;
    /** @var aufgabe[] Die Aufgaben der Person. */
    public readonly array $aufgaben;
    /**
     * @var array Listen unter den Aufgaben, je ['titel' => string,
     *            'eintraege' => Liste von ['lernendeid' => int, 'text' => string]],
     *            z.B. wer gerade in der Abteilung ist.
     */
    public readonly array $listen;
    /** @var \moodle_url|null Link auf die Seite des Plugins. */
    public readonly ?\moodle_url $link;
    /** @var string Text des Links. */
    public readonly string $linktext;

    /**
     * Haelt den Teil fest.
     *
     * @param string $schluessel
     * @param string $titel
     * @param aufgabe[] $aufgaben
     * @param array $listen Siehe $listen
     * @param \moodle_url|null $link
     * @param string $linktext
     */
    public function __construct(
        string $schluessel,
        string $titel,
        array $aufgaben,
        array $listen = [],
        ?\moodle_url $link = null,
        string $linktext = ''
    ) {
        foreach ($aufgaben as $aufgabe) {
            if (!$aufgabe instanceof aufgabe) {
                throw new \coding_exception('teil erwartet aufgabe-Objekte');
            }
        }
        $this->schluessel = $schluessel;
        $this->titel = $titel;
        $this->aufgaben = array_values($aufgaben);
        $this->listen = $listen;
        $this->link = $link;
        $this->linktext = $linktext;
    }

    /**
     * Die Teile aller Plugins fuer eine Person, in der Reihenfolge der
     * Komponenten. Ein Plugin, das scheitert, fehlt einfach - das Dashboard
     * ist die Startseite.
     *
     * @param int $userid
     * @return teil[]
     */
    public static function alle(int $userid): array {
        $teile = [];
        foreach (get_plugins_with_function('berufsbildung_dashboard') as $funktionenjetyp) {
            ksort($funktionenjetyp);
            foreach ($funktionenjetyp as $plugin => $funktion) {
                try {
                    foreach ($funktion($userid) as $teil) {
                        if ($teil instanceof self) {
                            $teile[] = $teil;
                        }
                    }
                } catch (\Throwable $e) {
                    debugging('local_berufsbildung: Dashboard-Teil von ' . $plugin . ' gescheitert: ' . $e->getMessage());
                }
            }
        }

        return $teile;
    }
}
