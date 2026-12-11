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
 * Vorzeitige Aufloesung des Lehrvertrags.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\service;

use local_berufsbildung\api;
use local_berufsbildung\event\aufloesung_aufgehoben;
use local_berufsbildung\event\lehrvertrag_aufgeloest;
use local_berufsbildung\persistent\aufloesung;
use moodle_exception;

/**
 * Eine Aufloesung ist ein vorgezogenes Lehrende: Ab dem Tag nach dem
 * letzten Tag des Lehrverhaeltnisses gilt die Lehre als beendet, mit
 * allem, was daran haengt (api::get_ausbildungsende(), Ausbildungsstand,
 * Semestergrenzen, Aufbewahrungsfrist). Zuordnungen bleiben wie beim
 * regulaeren Lehrabschluss bestehen.
 *
 * Prueft keine Berechtigung: Das tun die Seiten, die sie aufrufen, mit
 * ihrer eigenen Capability (Verwaltung) bzw. Capability und Zustaendigkeit
 * (Probezeitbericht in local_bildungsbericht).
 */
class aufloesung_service {
    /** Nachrichtentyp an die Verwaltung, siehe db/messages.php. */
    const NACHRICHT = 'lehrvertrag_aufgeloest';

    /** Capability der Verwaltung, siehe db/access.php. */
    const CAPABILITY = 'local/berufsbildung:manageaufloesung';

    /**
     * Letzter Tag des Lehrverhaeltnisses, 00:00 Uhr, je Anfrage nur einmal
     * gelesen. Null ohne Aufloesung.
     *
     * @param int $lernendeid
     * @return int|null
     */
    public static function letzter_tag(int $lernendeid): ?int {
        $cache = \cache::make('local_berufsbildung', 'aufloesung');
        $wert = $cache->get($lernendeid);
        if ($wert === false) {
            $datensatz = aufloesung::get_record(['lernendeid' => $lernendeid]);
            $wert = $datensatz !== false ? (int) $datensatz->get('letzter_tag') : 0;
            $cache->set($lernendeid, $wert);
        }

        return $wert > 0 ? (int) $wert : null;
    }

    /**
     * Letzte Sekunde des Lehrverhaeltnisses, wie das Semesterende in
     * semester_calculator. Null ohne Aufloesung.
     *
     * @param int $lernendeid
     * @return int|null
     */
    public static function ende(int $lernendeid): ?int {
        $tag = self::letzter_tag($lernendeid);

        return $tag !== null ? self::tagesende($tag) : null;
    }

    /**
     * Leert den Cache, nachdem eine Aufloesung geschrieben wurde.
     */
    public static function vergiss(): void {
        \cache::make('local_berufsbildung', 'aufloesung')->purge();
    }

    /**
     * 00:00 Uhr Serverzeit des Tages, auf den ein date_selector zeigt. Wie
     * beim Profilfeld Lehrbeginn mit zwoelf Stunden Zuschlag, damit eine
     * abweichende Zeitzone der erfassenden Person den Tag nicht verschiebt.
     *
     * @param int $zeitpunkt
     * @return int
     */
    public static function tagesbeginn(int $zeitpunkt): int {
        $mittag = $zeitpunkt + 12 * HOURSECS;

        return mktime(0, 0, 0, (int) date('n', $mittag), (int) date('j', $mittag), (int) date('Y', $mittag));
    }

    /**
     * Letzte Sekunde des Tages, der um $tagesbeginn 00:00 Uhr beginnt.
     *
     * @param int $tagesbeginn
     * @return int
     */
    private static function tagesende(int $tagesbeginn): int {
        $monat = (int) date('n', $tagesbeginn);
        $tag = (int) date('j', $tagesbeginn);

        return mktime(0, 0, 0, $monat, $tag + 1, (int) date('Y', $tagesbeginn)) - 1;
    }

    /**
     * Prueft, ob der letzte Tag fuer diese Person moeglich ist. Liefert den
     * Fehler als Sprachstring-Schluessel, null wenn alles stimmt.
     *
     * @param int $lernendeid
     * @param int $letztertag 00:00 Uhr, siehe tagesbeginn()
     * @return string|null
     */
    public static function fehler(int $lernendeid, int $letztertag): ?string {
        $beginn = api::get_ausbildungsbeginn($lernendeid);
        $regulaer = api::get_regulaeres_ausbildungsende($lernendeid);
        if ($beginn === null || $regulaer === null) {
            return 'aufloesung:fehler_profil';
        }
        if ($letztertag < self::tagesbeginn($beginn)) {
            return 'aufloesung:fehler_vor_beginn';
        }
        if (self::tagesende($letztertag) >= $regulaer) {
            return 'aufloesung:fehler_nach_ende';
        }

        return null;
    }

    /**
     * Erfasst die Aufloesung oder aendert eine bestehende.
     *
     * @param int $lernendeid
     * @param int $letztertag Ein Zeitpunkt am letzten Tag des Lehrverhaeltnisses
     * @param string|null $grund Bemerkung, optional
     * @param string $quelle Komponente, aus der erfasst wird; leer = Verwaltung
     * @return aufloesung
     */
    public function erfassen(int $lernendeid, int $letztertag, ?string $grund, string $quelle = ''): aufloesung {
        global $USER;

        $letztertag = self::tagesbeginn($letztertag);
        $fehler = self::fehler($lernendeid, $letztertag);
        if ($fehler !== null) {
            throw new moodle_exception($fehler, 'local_berufsbildung');
        }
        $grund = $grund !== null && trim($grund) !== '' ? trim($grund) : null;

        $datensatz = aufloesung::get_record(['lernendeid' => $lernendeid]);
        if ($datensatz === false) {
            $datensatz = new aufloesung(0, (object) [
                'lernendeid' => $lernendeid,
                'letzter_tag' => $letztertag,
                'grund' => $grund,
                'quelle' => $quelle,
            ]);
            $datensatz->create();
        } else {
            $datensatz->set('letzter_tag', $letztertag);
            $datensatz->set('grund', $grund);
            $datensatz->set('quelle', $quelle);
            $datensatz->update();
        }
        self::vergiss();

        lehrvertrag_aufgeloest::create([
            'context' => \context_user::instance($lernendeid),
            'objectid' => (int) $datensatz->get('id'),
            'relateduserid' => $lernendeid,
            'other' => ['letzter_tag' => $letztertag, 'quelle' => $quelle],
        ])->trigger();

        api::termine_nachfuehren($lernendeid);
        if ($quelle !== '') {
            $this->benachrichtige($datensatz, (int) $USER->id);
        }

        return $datensatz;
    }

    /**
     * Hebt eine irrtuemlich erfasste Aufloesung auf. Die Lehre laeuft danach
     * wieder bis zum regulaeren Ende.
     *
     * @param int $lernendeid
     */
    public function aufheben(int $lernendeid): void {
        $datensatz = aufloesung::get_record(['lernendeid' => $lernendeid]);
        if ($datensatz === false) {
            return;
        }
        $id = (int) $datensatz->get('id');
        $datensatz->delete();
        self::vergiss();

        aufloesung_aufgehoben::create([
            'context' => \context_user::instance($lernendeid),
            'objectid' => $id,
            'relateduserid' => $lernendeid,
        ])->trigger();

        api::termine_nachfuehren($lernendeid);
    }

    /**
     * Die Aufloesung als einfacher Datensatz fuer Anzeigen, null ohne.
     *
     * @param int $lernendeid
     * @return \stdClass|null letzter_tag, ende, grund, quelle, usermodified, timemodified
     */
    public function get(int $lernendeid): ?\stdClass {
        $datensatz = aufloesung::get_record(['lernendeid' => $lernendeid]);
        if ($datensatz === false) {
            return null;
        }

        return (object) [
            'letzter_tag' => (int) $datensatz->get('letzter_tag'),
            'ende' => self::tagesende((int) $datensatz->get('letzter_tag')),
            'grund' => $datensatz->get('grund'),
            'quelle' => (string) $datensatz->get('quelle'),
            'usermodified' => (int) $datensatz->get('usermodified'),
            'timemodified' => (int) $datensatz->get('timemodified'),
        ];
    }

    /**
     * Loescht die Aufloesung einer Person ohne Event, bei der Account-
     * Loeschung.
     *
     * @param int $lernendeid
     */
    public function loesche_fuer(int $lernendeid): void {
        foreach (aufloesung::get_records(['lernendeid' => $lernendeid]) as $datensatz) {
            $datensatz->delete();
        }
        self::vergiss();
    }

    /**
     * Loescht Aufloesungen, deren Personen auch ohne sie keine Daten mehr
     * haetten: wenn die Aufbewahrungsfrist schon ab dem regulaeren Lehrende
     * abgelaufen ist.
     *
     * Bewusst nicht schon ab dem verkuerzten Lehrende wie die Zuordnungen:
     * Die aufsetzenden Plugins loeschen in eigenen Tasks und auf
     * Datenschutzanfrage in beliebiger Reihenfolge. Verschwaende die
     * Aufloesung zuerst, rechneten sie wieder mit dem regulaeren Ende und
     * behielten ihre Daten bis dahin.
     *
     * @param int|null $stichtag
     * @return int Anzahl geloeschter Aufloesungen
     */
    public function bereinigen(?int $stichtag = null): int {
        $stichtag ??= time();
        $retentionmonate = min(120, max(1, (int) (get_config('local_berufsbildung', 'retention_monate') ?: 12)));

        $anzahl = 0;
        foreach (aufloesung::get_records() as $datensatz) {
            $lernendeid = (int) $datensatz->get('lernendeid');
            $regulaer = api::get_regulaeres_ausbildungsende($lernendeid);
            // Ohne aufloesbares Profil laesst sich nichts sicher sagen.
            if ($regulaer === null || $stichtag < strtotime("+{$retentionmonate} months", $regulaer)) {
                continue;
            }
            if (api::hat_aufbewahrungspflicht($lernendeid, $stichtag)) {
                continue;
            }
            $datensatz->delete();
            $anzahl++;
        }
        if ($anzahl > 0) {
            self::vergiss();
        }

        return $anzahl;
    }

    /**
     * Meldet der Verwaltung eine Aufloesung, die jemand ausserhalb der
     * Verwaltungsseite erfasst hat (etwa aus dem Probezeitbericht).
     *
     * @param aufloesung $datensatz
     * @param int $erfasstvon
     */
    private function benachrichtige(aufloesung $datensatz, int $erfasstvon): void {
        $empfaenger = get_users_by_capability(\context_system::instance(), self::CAPABILITY);
        unset($empfaenger[$erfasstvon]);
        if (empty($empfaenger)) {
            return;
        }

        $lernende = \core_user::get_user((int) $datensatz->get('lernendeid'));
        $person = \core_user::get_user($erfasstvon);
        $url = new \moodle_url('/local/berufsbildung/aufloesungen.php');
        $a = (object) [
            'lernende' => $lernende !== false ? fullname($lernende) : '-',
            'person' => $person !== false ? fullname($person) : '-',
            'datum' => userdate((int) $datensatz->get('letzter_tag'), get_string('strftimedate', 'langconfig')),
            'url' => $url->out(false),
        ];

        foreach ($empfaenger as $verwaltung) {
            $nachricht = new \core\message\message();
            $nachricht->component = 'local_berufsbildung';
            $nachricht->name = self::NACHRICHT;
            $nachricht->userfrom = \core_user::get_noreply_user();
            $nachricht->userto = $verwaltung;
            $nachricht->subject = get_string('aufloesung:nachricht_betreff', 'local_berufsbildung', $a);
            $nachricht->fullmessage = get_string('aufloesung:nachricht_text', 'local_berufsbildung', $a);
            $nachricht->fullmessageformat = FORMAT_PLAIN;
            $nachricht->fullmessagehtml = '';
            $nachricht->smallmessage = get_string('aufloesung:nachricht_betreff', 'local_berufsbildung', $a);
            $nachricht->notification = 1;
            $nachricht->contexturl = $url->out(false);
            $nachricht->contexturlname = get_string('aufloesung:uebersicht', 'local_berufsbildung');
            message_send($nachricht);
        }
    }
}
