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
 * Rendert eine Roster-Kachel fuer meine_lernenden.php.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\output;

use core_text;
use local_berufsbildung\ausbildungsstand;
use local_berufsbildung\nachweis\schnellaktion;
use local_berufsbildung\nachweis\station;

/**
 * Kompakte Zusammenfassung als <summary>, volle Details (Luecken-
 * Aufschluesselung, Taetigkeiten, Profil-Link) erst bei Bedarf
 * ausgeklappt - natives <details>-Element, kein JavaScript noetig.
 */
class lernenden_kachel {
    /**
     * Baut die Daten fuer das Template zusammen.
     *
     * @param string $name Vollstaendiger Name, bereits durch fullname() formatiert
     * @param ?ausbildungsstand $stand null, wenn Lehre nicht begonnen oder beendet
     * @param int $anzahlluecken Pflicht-HK, die der vollstaendige Plan nicht
     *        vorsieht, siehe raster_bereich::nicht_im_plan(); 0 unterdrueckt das Badge
     * @param int $anzahltaetigkeiten
     * @param string $detailhtml Bereits gerendertes HTML fuer den ausgeklappten Bereich
     *                            (Luecken-Detail, Taetigkeitenliste, Profil-Link)
     * @param string|null $bildhtml Bereits gerendertes Profilbild, siehe
     *        core_renderer::user_picture(). Null, wenn die Person keines
     *        hinterlegt hat - dann stehen die Initialen dort, und nicht
     *        die fuer alle gleiche graue Silhouette.
     * @param string|null $einsatzname Ausbildungsblock, in dem die Person
     *        gerade steht, siehe api::get_aktueller_einsatz(). Null, wenn
     *        zum Stichtag kein Einsatz laeuft oder kein Versetzungsplan
     *        vorliegt - die Spalte bleibt dann leer und haelt trotzdem
     *        ihre Breite, damit die Zeilen untereinander buendig bleiben.
     * @param int $anzahlueberfaellig Nur überfällige Aufgaben erscheinen
     *        bereits im geschlossenen Header; künftige Fristen stehen im
     *        Detail, damit die Übersicht nicht zur Aufgabenliste wird.
     * @param bool $istextern Externe üK-Teilnahme statt regulärer Lehre.
     * @param int $lernendeid Fuer die Schnellaktionen (data-lernendeid);
     *        ohne Schnellaktionen ohne Bedeutung.
     * @param schnellaktion[] $schnellaktionen Aus collector::get_schnellaktionen(),
     *        stehen in der Kopfzeile, ohne dass die Kachel aufklappt.
     * @param int $anzahlwahlpflichtoffen Verlangte Wahlpflicht-HK, die der
     *        vollstaendige Plan nicht vorsieht, siehe wahlpflicht_gruppe::offen()
     *        mit $mitgeplant; 0 unterdrueckt das Badge.
     *        Getrennt von $anzahlluecken: das zaehlt bestimmte fehlende HK, hier
     *        fehlt eine Anzahl, die man aus mehreren waehlen kann.
     * @param station[]|null $stationen Die aktuelle Station je Quelle, siehe
     *        stationen::aktuelle(), in einer eigenen Spalte. Null blendet die
     *        Spalte aus - wo keine Quelle Stationen kennt. Leer haelt die
     *        Spalte frei, damit die Zeilen untereinander buendig bleiben.
     * @param int|null $aufloesungletztertag Letzter Tag des Lehrverhaeltnisses
     *        bei einer Aufloesung des Lehrvertrags, siehe api::get_aufloesung().
     */
    public static function render(
        string $name,
        ?ausbildungsstand $stand,
        int $anzahlluecken,
        int $anzahltaetigkeiten,
        string $detailhtml,
        ?string $bildhtml = null,
        ?string $einsatzname = null,
        int $anzahlueberfaellig = 0,
        bool $istextern = false,
        int $lernendeid = 0,
        array $schnellaktionen = [],
        int $anzahlwahlpflichtoffen = 0,
        ?array $stationen = null,
        ?int $aufloesungletztertag = null
    ): string {
        global $OUTPUT;

        return $OUTPUT->render_from_template('local_berufsbildung/lernenden_kachel', [
            'name' => $name,
            'hasbild' => $bildhtml !== null,
            'bildhtml' => $bildhtml ?? '',
            'initialen' => self::initialen($name),
            'haseinsatz' => $einsatzname !== null,
            'einsatzname' => $einsatzname ?? '',
            'hatstand' => $stand !== null,
            'hasaufloesung' => $aufloesungletztertag !== null,
            'aufloesungtext' => $aufloesungletztertag !== null ? get_string(
                'aufloesung:kachel',
                'local_berufsbildung',
                userdate($aufloesungletztertag, get_string('strftimedatefullshort', 'langconfig'))
            ) : '',
            'ausbildungsstand' => $stand !== null ? get_string('form:ausbildungsstand', 'local_berufsbildung', (object) [
                'beruf' => $stand->beruf,
                'lehrjahr' => $stand->lehrjahr,
                'semester' => $stand->semester,
            ]) : '',
            'stepper' => $stand !== null ? semester_stepper::render($stand->semester, $stand->gesamtsemester, kompakt: true) : '',
            'hasstationenspalte' => $stationen !== null,
            'stationen' => array_map([stationen_leiste::class, 'station_daten'], array_values($stationen ?? [])),
            'haswahlpflichtoffen' => $anzahlwahlpflichtoffen > 0,
            'anzahlwahlpflichtoffen' => $anzahlwahlpflichtoffen,
            // Offen heisst bei Pflicht und Wahlpflicht nicht dasselbe -
            // noch nie vorgekommen bzw. noch nicht vollstaendig. Das Badge
            // bleibt kurz, der Titel sagt es genau.
            'wahlpflichtoffentitel' => get_string(
                'luecken:wahlpflicht_offen_titel',
                'local_berufsbildung',
                $anzahlwahlpflichtoffen
            ),
            'hasluecken' => $anzahlluecken > 0,
            'anzahlluecken' => $anzahlluecken,
            'lueckentitel' => get_string('luecken:pflicht_offen_titel', 'local_berufsbildung', $anzahlluecken),
            'hasueberfaellig' => $anzahlueberfaellig > 0,
            'anzahlueberfaellig' => $anzahlueberfaellig,
            'hasextern' => $istextern,
            'hastaetigkeiten' => $anzahltaetigkeiten > 0,
            // Moodle-Strings kennen keine Mehrzahl - "1 Tätigkeiten" steht
            // in jeder Zeile einer neuen Person.
            'taetigkeitentext' => $anzahltaetigkeiten === 1
                ? get_string('meine_lernenden:taetigkeiten_eine', 'local_berufsbildung')
                : get_string('meine_lernenden:taetigkeiten_anzahl', 'local_berufsbildung', $anzahltaetigkeiten),
            'detailhtml' => $detailhtml,
            'hasschnellaktionen' => !empty($schnellaktionen),
            'schnellaktionen' => array_map(static fn (schnellaktion $aktion): array => [
                'quellekey' => $aktion->quellekey,
                'label' => $aktion->label,
                // Ausserhalb der Kachel gelesen ("Notiz") fehlt der Bezug,
                // wem sie gilt - Screenreader hoeren die Schaltflaeche
                // nach der Kopfzeile, nicht in ihr.
                'arialabel' => get_string('meine_lernenden:schnellaktion_fuer', 'local_berufsbildung', (object) [
                    'aktion' => $aktion->label,
                    'name' => $name,
                ]),
                'url' => $aktion->url,
                'icon' => $aktion->icon,
                'lernendeid' => $lernendeid,
            ], array_values($schnellaktionen)),
        ]);
    }

    /**
     * Initialen aus erstem und letztem Wort des Namens.
     *
     * @param string $name Vollständiger Name
     * @return string
     */
    private static function initialen(string $name): string {
        $woerter = preg_split('/\s+/', trim($name), -1, PREG_SPLIT_NO_EMPTY);
        if (empty($woerter)) {
            return '';
        }
        $erstes = core_text::strtoupper(core_text::substr($woerter[0], 0, 1));
        if (count($woerter) === 1) {
            return $erstes;
        }
        $letztes = core_text::strtoupper(core_text::substr($woerter[count($woerter) - 1], 0, 1));
        return $erstes . $letztes;
    }
}
