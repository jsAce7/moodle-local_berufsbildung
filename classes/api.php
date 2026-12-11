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
 * Oeffentliche API. Aufsetzende Plugins greifen ausschliesslich hierueber zu.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung;

use local_berufsbildung\persistent\aufbewahrung;
use local_berufsbildung\persistent\block;
use local_berufsbildung\persistent\einsatz;
use local_berufsbildung\persistent\teilnahmeprofil;
use local_berufsbildung\persistent\zuordnung;
use local_berufsbildung\service\aufloesung_service;
use local_berufsbildung\service\beruf_katalog;
use local_berufsbildung\service\fachvorgesetzte_service;
use local_berufsbildung\service\kohorten_resolver;
use local_berufsbildung\service\lk_abdeckung_service;
use local_berufsbildung\service\kompetenz_baum;
use local_berufsbildung\service\lehrdauer_resolver;
use local_berufsbildung\service\rahmen_resolver;
use local_berufsbildung\service\zuordnung_service;
use local_berufsbildung\service\wahlpflicht_resolver;
use local_berufsbildung\service\semester_calculator;
use local_berufsbildung\versetzungsplan\luecken_analyse;
use local_berufsbildung\versetzungsplan\plan_service;
use local_berufsbildung\versetzungsplan\raster_analyse;

/**
 * Beantwortet "wer ist wofuer zustaendig" und "in welchem Semester steht
 * diese Person" - die einzige Wahrheit ist die Zuordnungstabelle.
 */
class api {
    /** Reguläre Lehre mit allen Nachweisen. */
    public const TEILNAHMEART_LEHRE = 'lehre';
    /** Externe Person, die nur an üK-Angeboten teilnimmt. */
    public const TEILNAHMEART_UEK_EXTERN = 'uek_extern';
    /** Ausbildungsphase: Beruf oder Jahrgang im Profil nicht aufloesbar. */
    public const PHASE_UNBEKANNT = 'unbekannt';

    /**
     * Liefert die Teilnahmeart einer Person.
     *
     * Ein fehlender Datensatz bedeutet die reguläre Lehre.
     *
     * @param int $userid
     * @return string
     */
    public static function get_teilnahmeart(int $userid): string {
        $profil = teilnahmeprofil::get_record(['userid' => $userid]);
        return $profil === false ? self::TEILNAHMEART_LEHRE : (string) $profil->get('art');
    }

    /**
     * Prüft, ob die Person extern ausschliesslich an üK-Angeboten teilnimmt.
     *
     * @param int $userid
     * @return bool
     */
    public static function ist_uek_extern(int $userid): bool {
        return self::get_teilnahmeart($userid) === self::TEILNAHMEART_UEK_EXTERN;
    }

    /**
     * Prüft, ob eine Lerndokumentation für die Person erforderlich ist:
     * nicht für externe üK-Teilnehmende, und sind in der Einstellung
     * kohorten_lerndokumentation Kohorten zugewiesen, nur für deren
     * Mitglieder. Ohne zugewiesene Kohorte führen alle eine. Die
     * Kohorten gelten, wie sie heute sind - sie kennen keine Historie,
     * deshalb ohne Stichtag.
     *
     * @param int $userid
     * @return bool
     */
    public static function ist_lerndokumentation_erforderlich(int $userid): bool {
        if (self::ist_uek_extern($userid)) {
            return false;
        }

        $kohorten = self::get_kohorten_lerndokumentation();
        if ($kohorten === []) {
            return true;
        }

        return (new kohorten_resolver())->ist_mitglied($userid, $kohorten);
    }

    /**
     * Kohorten, deren Mitglieder eine Lerndokumentation führen
     * (Einstellung kohorten_lerndokumentation); leer heisst: alle.
     *
     * @return int[]
     */
    public static function get_kohorten_lerndokumentation(): array {
        $wert = (string) get_config('local_berufsbildung', 'kohorten_lerndokumentation');

        return array_values(array_filter(array_map('intval', explode(',', $wert)), fn(int $id) => $id > 0));
    }

    /**
     * Setzt die personenbezogene Teilnahmeart.
     *
     * @param int $userid
     * @param string $art
     */
    public static function set_teilnahmeart(int $userid, string $art): void {
        if (!in_array($art, [self::TEILNAHMEART_LEHRE, self::TEILNAHMEART_UEK_EXTERN], true)) {
            throw new \coding_exception('Ungültige Teilnahmeart.');
        }
        $profil = teilnahmeprofil::get_record(['userid' => $userid]);
        if ($profil === false) {
            (new teilnahmeprofil(0, (object) ['userid' => $userid, 'art' => $art]))->create();
        } else {
            $profil->set('art', $art);
            $profil->update();
        }
        // Fuer externe üK-Teilnehmende erscheint "Meine Lehre" nicht.
        navigation\sichtbarkeit::vergiss();
    }

    /** Ausbildungsphase: Lehre beginnt zum Stichtag erst noch. */
    public const PHASE_VOR_BEGINN = 'vor_beginn';

    /** Ausbildungsphase: Lehre laeuft zum Stichtag. */
    public const PHASE_LAUFEND = 'laufend';

    /** Ausbildungsphase: Lehre war zum Stichtag bereits abgeschlossen. */
    public const PHASE_BEENDET = 'beendet';

    /**
     * Ist diese Person zum Stichtag fuer die/den Lernende/n zustaendig?
     *
     * Eine Zuordnung gilt am Stichtag, wenn gueltig_von <= Stichtag und
     * (gueltig_bis IS NULL oder gueltig_bis >= Stichtag).
     *
     * @param int $berufsbildnerid
     * @param int $lernendeid
     * @param int|null $stichtag Timestamp, null bedeutet "jetzt"
     * @return bool
     */
    public static function is_zustaendig(int $berufsbildnerid, int $lernendeid, ?int $stichtag = null): bool {
        $stichtag ??= time();

        $select = 'berufsbildnerid = :berufsbildnerid
                    AND lernendeid = :lernendeid
                    AND gueltig_von <= :stichtag1
                    AND (gueltig_bis IS NULL OR gueltig_bis >= :stichtag2)';

        return zuordnung::count_records_select($select, [
            'berufsbildnerid' => $berufsbildnerid,
            'lernendeid' => $lernendeid,
            'stichtag1' => $stichtag,
            'stichtag2' => $stichtag,
        ]) > 0;
    }

    /**
     * Ist diese Person heute oder zum Stichtag zustaendig?
     *
     * Die Pruefung fuer alles, was sich auf einen zurueckliegenden oder
     * kuenftigen Zeitraum bezieht (eine Periode, ein Bericht, ein Eintrag):
     * zustaendig ist, wer es damals war, und ebenso, wer es heute ist. Nur
     * am Stichtag geprueft, koennte nach einem Wechsel niemand mehr einen
     * noch offenen Zeitraum abschliessen - die vorherige Person ist nicht
     * mehr da, die neue war es am Stichtag noch nicht. Nur heute geprueft,
     * verloere die vorherige Person den Zugriff auf das, was sie selbst
     * verantwortet hat.
     *
     * @param int $berufsbildnerid
     * @param int $lernendeid
     * @param int|null $stichtag Timestamp, null prueft nur "jetzt"
     * @return bool
     */
    public static function is_zustaendig_heute_oder_am(int $berufsbildnerid, int $lernendeid, ?int $stichtag): bool {
        return self::is_zustaendig($berufsbildnerid, $lernendeid, null)
            || ($stichtag !== null && self::is_zustaendig($berufsbildnerid, $lernendeid, $stichtag));
    }

    /**
     * Alle Lernenden dieser/dieses Berufsbildner/in zum Stichtag.
     *
     * @param int $berufsbildnerid
     * @param int|null $stichtag Timestamp, null bedeutet "jetzt"
     * @return int[] Liste von userids
     */
    public static function get_lernende_for(int $berufsbildnerid, ?int $stichtag = null): array {
        $stichtag ??= time();

        $select = 'berufsbildnerid = :berufsbildnerid
                    AND gueltig_von <= :stichtag1
                    AND (gueltig_bis IS NULL OR gueltig_bis >= :stichtag2)';

        $zuordnungen = zuordnung::get_records_select($select, [
            'berufsbildnerid' => $berufsbildnerid,
            'stichtag1' => $stichtag,
            'stichtag2' => $stichtag,
        ]);

        return array_values(array_unique(array_map(
            static fn (zuordnung $zuordnung): int => $zuordnung->get('lernendeid'),
            $zuordnungen
        )));
    }

    /**
     * Alle lernenden Personen mit einer zum Stichtag gueltigen Zuordnung,
     * unabhaengig von der zustaendigen Person.
     *
     * Fuer Prozesse, die ueber alle aktiven Lernenden iterieren muessen
     * (z.B. Erinnerungen), ohne selbst auf die Zuordnungstabelle zuzugreifen.
     * Ob eine üK-externe Person eine eigene Fachfunktion braucht (z.B.
     * Lerndokumentation), entscheidet diese Methode nicht selbst - der
     * Parameter deckt nur den Fall ab, dass ein aufrufendes Plugin sie
     * gar nicht erst sehen soll.
     *
     * @param int|null $stichtag Timestamp, null bedeutet "jetzt"
     * @param bool $ohneuekextern Wenn true, üK-externe Personen ausschliessen
     * @return int[] Distinkte Liste von userids
     */
    public static function get_aktive_lernende(?int $stichtag = null, bool $ohneuekextern = false): array {
        $stichtag ??= time();

        $select = 'gueltig_von <= :stichtag1
                    AND (gueltig_bis IS NULL OR gueltig_bis >= :stichtag2)';

        $zuordnungen = zuordnung::get_records_select($select, [
            'stichtag1' => $stichtag,
            'stichtag2' => $stichtag,
        ]);

        $lernendeids = array_values(array_unique(array_map(
            static fn (zuordnung $zuordnung): int => $zuordnung->get('lernendeid'),
            $zuordnungen
        )));

        if (!$ohneuekextern) {
            return $lernendeids;
        }

        return array_values(array_filter(
            $lernendeids,
            static fn (int $lernendeid): bool => !self::ist_uek_extern($lernendeid)
        ));
    }

    /**
     * Alle Berufsbildner/innen dieser lernenden Person zum Stichtag - die
     * Umkehrung von get_lernende_for().
     *
     * @param int $lernendeid
     * @param int|null $stichtag Timestamp, null bedeutet "jetzt"
     * @return int[] Liste von userids
     */
    public static function get_berufsbildner_for(int $lernendeid, ?int $stichtag = null): array {
        $stichtag ??= time();

        $select = 'lernendeid = :lernendeid
                    AND gueltig_von <= :stichtag1
                    AND (gueltig_bis IS NULL OR gueltig_bis >= :stichtag2)';

        $zuordnungen = zuordnung::get_records_select($select, [
            'lernendeid' => $lernendeid,
            'stichtag1' => $stichtag,
            'stichtag2' => $stichtag,
        ]);

        return array_values(array_unique(array_map(
            static fn (zuordnung $zuordnung): int => $zuordnung->get('berufsbildnerid'),
            $zuordnungen
        )));
    }

    /**
     * Beruf, Lehrjahr und Semester einer lernenden Person zum Stichtag.
     *
     * Null, wenn Beruf oder Jahrgang im Profil fehlen, oder wenn die Lehre
     * zum Stichtag noch nicht begonnen hat bzw. bereits beendet ist - auch
     * vorzeitig, durch eine Aufloesung des Lehrvertrags. Das Semester, in
     * das der letzte Tag des Lehrverhaeltnisses faellt, endet dann mit ihm
     * und ist das letzte (semesterbis, gesamtsemester).
     *
     * @param int $lernendeid
     * @param int|null $stichtag Timestamp, null bedeutet "jetzt"
     * @return ausbildungsstand|null
     */
    public static function get_ausbildungsstand(int $lernendeid, ?int $stichtag = null): ?ausbildungsstand {
        $parameter = self::resolve_ausbildungsparameter($lernendeid);
        if ($parameter === null) {
            return null;
        }

        $calculator = new semester_calculator($parameter['startmonat'], $parameter['lehrdauer']);
        $stichtag ??= time();
        $semester = $calculator->berechne_semester($parameter['jahrgang'], $stichtag);

        if ($semester === null) {
            return null;
        }

        [$semestervon, $semesterbis] = $calculator->semester_grenzen($parameter['jahrgang'], $semester);
        $gesamtsemester = $parameter['lehrdauer'];

        $aufloesungsende = aufloesung_service::ende($lernendeid);
        if ($aufloesungsende !== null) {
            if ($stichtag > $aufloesungsende) {
                return null;
            }
            $semesterbis = min($semesterbis, $aufloesungsende);
            $gesamtsemester = $calculator->berechne_semester($parameter['jahrgang'], $aufloesungsende) ?? $gesamtsemester;
        }

        return new ausbildungsstand(
            beruf: $parameter['beruf'],
            jahrgang: $parameter['jahrgang'],
            semester: $semester,
            lehrjahr: (int) ceil($semester / 2),
            semestervon: $semestervon,
            semesterbis: $semesterbis,
            gesamtsemester: $gesamtsemester,
        );
    }

    /** @var bool Ob profil() den Request-Cache nutzt - siehe profile_vorhalten(). */
    private static bool $profilcache = false;

    /**
     * Haelt die Profilfelder fuer den Rest der Anfrage vor, statt sie bei
     * jedem Aufruf neu zu lesen.
     *
     * Nur fuer Seiten, die viele Personen lesen und kein Profil schreiben
     * ("Meine Lernenden" las sie sonst mehrmals je Person: Stand, Raster,
     * Planungshorizont, Semestergrenzen). Bewusst nicht immer an: Core
     * speichert Profilfelder (profile_save_data(),
     * profile_save_custom_fields()) ohne Event, ein spaeterer Aufruf in
     * derselben Anfrage saehe sonst den alten Stand.
     */
    public static function profile_vorhalten(): void {
        self::$profilcache = true;
    }

    /**
     * Profilfelder einer Person - mit profile_vorhalten() je Anfrage nur
     * einmal gelesen.
     *
     * @param int $userid
     * @return \stdClass
     */
    private static function profil(int $userid): \stdClass {
        global $CFG;
        require_once($CFG->dirroot . '/user/profile/lib.php');

        if (!self::$profilcache) {
            return profile_user_record($userid, false);
        }

        $cache = \cache::make('local_berufsbildung', 'profil');
        $profil = $cache->get($userid);
        if (!$profil instanceof \stdClass) {
            $profil = profile_user_record($userid, false);
            $cache->set($userid, $profil);
        }

        return $profil;
    }

    /**
     * Leert den Request-Cache der Profilfelder, nachdem ein Profil
     * geaendert wurde.
     */
    public static function vergiss_profile(): void {
        \cache::make('local_berufsbildung', 'profil')->purge();
    }

    /**
     * Beruf, Jahrgang und die zur Semesterberechnung noetigen
     * Konfigurationswerte einer lernenden Person - die gemeinsame
     * Auflösung, die sowohl get_ausbildungsstand() als auch
     * get_ausbildungsende() brauchen. Null, wenn Beruf oder Jahrgang im
     * Profil fehlen.
     *
     * @param int $lernendeid
     * @return array{beruf: string, jahrgang: int, startmonat: int, lehrdauer: int}|null
     */
    private static function resolve_ausbildungsparameter(int $lernendeid): ?array {
        $feldbeziehung = get_config('local_berufsbildung', 'profilefield_beruf');
        $feldjahrgang = get_config('local_berufsbildung', 'profilefield_jahrgang');
        $feldbeziehung = $feldbeziehung !== false ? $feldbeziehung : 'beruf';
        $feldjahrgang = $feldjahrgang !== false ? $feldjahrgang : 'jahrgang';

        $profil = self::profil($lernendeid);
        $beruf = $profil->{$feldbeziehung} ?? null;
        $jahrgangroh = $profil->{$feldjahrgang} ?? null;

        if (empty($beruf) || empty($jahrgangroh)) {
            return null;
        }

        $jahrgang = self::extrahiere_jahrgang((string) $jahrgangroh);
        if ($jahrgang === null) {
            return null;
        }

        $startmonat = get_config('local_berufsbildung', 'startmonat');
        $lehrdauerstandard = get_config('local_berufsbildung', 'lehrdauer_semester');
        $startmonat = min(12, max(1, $startmonat !== false ? (int) $startmonat : 8));
        $lehrdauerstandard = min(8, max(1, $lehrdauerstandard !== false ? (int) $lehrdauerstandard : 8));

        $berufdauerkonfiguration = get_config('local_berufsbildung', 'beruf_dauer');
        $berufdauerkonfiguration = $berufdauerkonfiguration !== false ? (string) $berufdauerkonfiguration : '';
        $lehrdauer = (new lehrdauer_resolver())->loese_auf((string) $beruf, $berufdauerkonfiguration, $lehrdauerstandard);

        return [
            'beruf' => (string) $beruf,
            'jahrgang' => $jahrgang,
            'startmonat' => $startmonat,
            'lehrdauer' => $lehrdauer,
        ];
    }

    /**
     * Extrahiert die vierstellige Jahreszahl aus dem Jahrgang-Profilfeld.
     * Unterstuetzt sowohl ein reines Jahr ("2026") als auch ein
     * kombiniertes Feld, das zusaetzlich den Beruf enthaelt ("AU 2026",
     * fuer die automatische Kursgruppierung nach Beruf und Jahr genutzt) -
     * der Beruf kommt in diesem Fall ohnehin aus dem eigenen, separat
     * konfigurierten Profilfeld (profilefield_beruf) und wird hier
     * ignoriert.
     *
     * @param string $wert
     * @return int|null null, wenn keine vierstellige Jahreszahl gefunden wird
     */
    private static function extrahiere_jahrgang(string $wert): ?int {
        if (preg_match('/\d{4}/', $wert, $treffer) !== 1) {
            return null;
        }

        return (int) $treffer[0];
    }

    /**
     * Timestamp des Endes der Ausbildung (letztes Semester, letzter Tag) -
     * unabhaengig davon, ob dieser Zeitpunkt in der Vergangenheit oder
     * Zukunft liegt. Ist der Lehrvertrag aufgeloest, die letzte Sekunde des
     * letzten Tages des Lehrverhaeltnisses. Null, wenn Beruf oder Jahrgang
     * nicht aufloesbar sind.
     *
     * Davon haengen Lehrabschluss und Aufbewahrungsfrist in allen
     * aufsetzenden Plugins ab.
     *
     * @param int $lernendeid
     * @return int|null
     */
    public static function get_ausbildungsende(int $lernendeid): ?int {
        $regulaer = self::get_regulaeres_ausbildungsende($lernendeid);
        if ($regulaer === null) {
            return null;
        }
        $aufloesungsende = aufloesung_service::ende($lernendeid);

        return $aufloesungsende !== null ? min($regulaer, $aufloesungsende) : $regulaer;
    }

    /**
     * Ende der Ausbildung laut Beruf, Jahrgang und Lehrdauer, ohne
     * Aufloesung des Lehrvertrags - fuer Anzeigen ("urspruenglich bis") und
     * die Pruefung, ob ein letzter Tag vor diesem Ende liegt.
     *
     * @param int $lernendeid
     * @return int|null Null, wenn Beruf oder Jahrgang nicht aufloesbar sind
     */
    public static function get_regulaeres_ausbildungsende(int $lernendeid): ?int {
        $parameter = self::resolve_ausbildungsparameter($lernendeid);
        if ($parameter === null) {
            return null;
        }

        $calculator = new semester_calculator($parameter['startmonat'], $parameter['lehrdauer']);
        [, $ende] = $calculator->semester_grenzen($parameter['jahrgang'], $parameter['lehrdauer']);

        return $ende;
    }

    /**
     * Timestamp des ersten Tages der Ausbildung - das Gegenstueck zu
     * get_ausbildungsende(), ebenfalls unabhaengig davon, ob dieser
     * Zeitpunkt in Vergangenheit oder Zukunft liegt. Null, wenn Beruf oder
     * Jahrgang nicht aufloesbar sind.
     *
     * @param int $lernendeid
     * @return int|null
     */
    public static function get_ausbildungsbeginn(int $lernendeid): ?int {
        $parameter = self::resolve_ausbildungsparameter($lernendeid);
        if ($parameter === null) {
            return null;
        }

        $calculator = new semester_calculator($parameter['startmonat'], $parameter['lehrdauer']);
        [$beginn, ] = $calculator->semester_grenzen($parameter['jahrgang'], 1);

        return $beginn;
    }

    /**
     * Tatsaechlicher Beginn des Lehrverhaeltnisses der Person, 00:00 Uhr:
     * das Datum aus dem Profilfeld profilefield_lehrbeginn, sonst
     * get_ausbildungsbeginn(). Fuer einen Lehrbeginn an einem anderen Tag
     * oder in einem anderen Monat als dem Startmonat, und fuer den Einstieg
     * in ein spaeteres Semester (verkuerzte Lehre, Lehrbetriebswechsel).
     *
     * Bewusst getrennt von get_ausbildungsbeginn(): Semester, Ausbildungs-
     * stand und Aufbewahrung rechnen weiter mit Jahrgang und Startmonat,
     * das abweichende Datum gilt nur dort, wo ein Aufrufer ausdruecklich
     * den Beginn des Lehrverhaeltnisses braucht (Probezeit).
     *
     * @param int $lernendeid
     * @return int|null Null, wenn weder das Profilfeld noch Beruf und Jahrgang aufloesbar sind
     */
    public static function get_lehrbeginn(int $lernendeid): ?int {
        $feld = (string) get_config('local_berufsbildung', 'profilefield_lehrbeginn');
        if ($feld !== '') {
            $wert = self::profil($lernendeid)->{$feld} ?? null;
            $datum = self::lies_datum($wert);
            if ($datum !== null) {
                return $datum;
            }
        }

        return self::get_ausbildungsbeginn($lernendeid);
    }

    /**
     * Liest ein Datum aus einem Profilfeld: Timestamp eines Datumsfelds
     * oder Text im Format "15.08.2026" bzw. "2026-08-15" (CSV-Import in ein
     * Textfeld). Liefert 00:00 Uhr dieses Tages wie semester_calculator.
     *
     * @param mixed $wert
     * @return int|null Null bei leerem oder nicht lesbarem Wert
     */
    private static function lies_datum($wert): ?int {
        $wert = trim((string) $wert);
        if ($wert === '' || $wert === '0') {
            return null;
        }

        if (ctype_digit($wert)) {
            // Ein Datumsfeld speichert 00:00 Uhr in der Zeitzone der
            // erfassenden Person. Mit zwoelf Stunden Zuschlag faellt der
            // Tag auch bei abweichender Serverzeitzone nicht auf den Vortag.
            $mittag = (int) $wert + 12 * HOURSECS;
            return mktime(0, 0, 0, (int) date('n', $mittag), (int) date('j', $mittag), (int) date('Y', $mittag));
        }

        if (preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4})$/', $wert, $teile) === 1) {
            [, $tag, $monat, $jahr] = $teile;
        } else if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $wert, $teile) === 1) {
            [, $jahr, $monat, $tag] = $teile;
        } else {
            return null;
        }

        if (!checkdate((int) $monat, (int) $tag, (int) $jahr)) {
            return null;
        }

        return mktime(0, 0, 0, (int) $monat, (int) $tag, (int) $jahr);
    }

    /**
     * In welcher Phase steht die Ausbildung zum Stichtag?
     *
     * get_ausbildungsstand() liefert in drei fachlich sehr verschiedenen
     * Faellen null - Profil unvollstaendig, Lehre noch nicht begonnen,
     * Lehre bereits abgeschlossen. Wer daraus eine Meldung baut, muss die
     * Faelle unterscheiden koennen, ohne die Profilaufloesung
     * nachzubauen. Genau dafuer ist diese Methode da.
     *
     * @param int $lernendeid
     * @param int|null $stichtag Timestamp, null bedeutet "jetzt"
     * @return string Eine der PHASE_*-Konstanten
     */
    public static function get_ausbildungsphase(int $lernendeid, ?int $stichtag = null): string {
        $parameter = self::resolve_ausbildungsparameter($lernendeid);
        if ($parameter === null) {
            return self::PHASE_UNBEKANNT;
        }

        $calculator = new semester_calculator($parameter['startmonat'], $parameter['lehrdauer']);
        $stichtag ??= time();

        // Nach einer Aufloesung des Lehrvertrags ist die Lehre beendet wie
        // nach dem regulaeren Abschluss.
        $aufloesungsende = aufloesung_service::ende($lernendeid);
        if ($aufloesungsende !== null && $stichtag > $aufloesungsende) {
            return self::PHASE_BEENDET;
        }

        if ($calculator->berechne_semester($parameter['jahrgang'], $stichtag) !== null) {
            return self::PHASE_LAUFEND;
        }

        // Ausserhalb der Lehrzeit: die Seite des Lehrbeginns entscheidet.
        [$beginn, ] = $calculator->semester_grenzen($parameter['jahrgang'], 1);

        return $stichtag < $beginn ? self::PHASE_VOR_BEGINN : self::PHASE_BEENDET;
    }

    /**
     * Grenzen aller Semester dieser Ausbildung, vom ersten bis zum
     * letzten. Fuer Ansichten, die fremde Daten nach Semester einsortieren
     * (etwa Nachweise) - ohne je Datum erneut das Profil aufloesen zu
     * muessen.
     *
     * Ist der Lehrvertrag aufgeloest, enden die Semester mit dem letzten Tag
     * des Lehrverhaeltnisses: Spaetere fallen weg, das Semester dieses Tages
     * endet mit ihm.
     *
     * @param int $lernendeid
     * @return array<int, array{0: int, 1: int}> Semesternummer => [von, bis],
     *         leer wenn Beruf oder Jahrgang nicht aufloesbar sind
     */
    public static function get_semester_grenzen(int $lernendeid): array {
        $parameter = self::resolve_ausbildungsparameter($lernendeid);
        if ($parameter === null) {
            return [];
        }

        $calculator = new semester_calculator($parameter['startmonat'], $parameter['lehrdauer']);
        $aufloesungsende = aufloesung_service::ende($lernendeid);

        $grenzen = [];
        for ($semester = 1; $semester <= $parameter['lehrdauer']; $semester++) {
            [$von, $bis] = $calculator->semester_grenzen($parameter['jahrgang'], $semester);
            if ($aufloesungsende !== null) {
                if ($von > $aufloesungsende) {
                    break;
                }
                $bis = min($bis, $aufloesungsende);
            }
            $grenzen[$semester] = [$von, $bis];
        }

        return $grenzen;
    }

    /**
     * Ist fuer diese Person zum Stichtag eine Aufbewahrungspflicht
     * dokumentiert? Verhindert sowohl die automatische Retention-Loeschung
     * als auch eine vorzeitige Loeschung auf Anfrage.
     *
     * @param int $lernendeid
     * @param int|null $stichtag Timestamp, null bedeutet "jetzt"
     * @return bool
     */
    public static function hat_aufbewahrungspflicht(int $lernendeid, ?int $stichtag = null): bool {
        $stichtag ??= time();

        return aufbewahrung::record_exists_select(
            'lernendeid = :lernendeid AND gueltig_von <= :stichtag1 AND (gueltig_bis IS NULL OR gueltig_bis >= :stichtag2)',
            ['lernendeid' => $lernendeid, 'stichtag1' => $stichtag, 'stichtag2' => $stichtag]
        );
    }

    /**
     * Ist die Ausbildung zum Stichtag bereits abgeschlossen? Die Grenze
     * ist exklusiv - der letzte Tag der Ausbildung selbst gilt noch nicht
     * als "beendet". Nicht aufloesbar (fehlende Profildaten) bedeutet
     * bewusst "nein", nie stillschweigend "ja" - eine automatische
     * Loeschung soll nie auf einem unklaren Stand basieren.
     *
     * @param int $lernendeid
     * @param int|null $stichtag Timestamp, null bedeutet "jetzt"
     * @return bool
     */
    public static function ist_ausbildung_beendet(int $lernendeid, ?int $stichtag = null): bool {
        $stichtag ??= time();
        $ende = self::get_ausbildungsende($lernendeid);

        return $ende !== null && $stichtag > $ende;
    }

    /**
     * Duerfen die personenbezogenen Ausbildungsdaten dieser Person auf
     * Anfrage geloescht werden? Ausbildung muss beendet sein und keine
     * Aufbewahrungspflicht dokumentiert - bewusst ohne Fristelement, das
     * unterscheidet diese Methode von aufbewahrungsfrist_abgelaufen(): eine
     * fruehzeitige Loeschanfrage nach Abschluss wird sofort honoriert,
     * nicht erst nach Ablauf der Frist.
     *
     * @param int $lernendeid
     * @param int|null $stichtag Timestamp, null bedeutet "jetzt"
     * @return bool
     */
    public static function darf_personendaten_geloescht_werden(int $lernendeid, ?int $stichtag = null): bool {
        return self::ist_ausbildung_beendet($lernendeid, $stichtag)
            && !self::hat_aufbewahrungspflicht($lernendeid, $stichtag);
    }

    /**
     * Ist die konfigurierte Aufbewahrungsfrist (Standard 12 Monate) seit
     * Ausbildungsabschluss abgelaufen, und liegt keine Aufbewahrungspflicht
     * vor? Nur diese Methode - nicht darf_personendaten_geloescht_werden()
     * - steuert die automatische Retention-Loeschung der Scheduled Tasks.
     *
     * @param int $lernendeid
     * @param int|null $stichtag Timestamp, null bedeutet "jetzt"
     * @return bool
     */
    public static function aufbewahrungsfrist_abgelaufen(int $lernendeid, ?int $stichtag = null): bool {
        $stichtag ??= time();
        $ablauf = self::get_aufbewahrungsende($lernendeid);
        if ($ablauf === null) {
            return false;
        }

        return $stichtag >= $ablauf && !self::hat_aufbewahrungspflicht($lernendeid, $stichtag);
    }

    /**
     * Zeitpunkt, ab dem die automatische Retention-Loeschung greift:
     * Ausbildungsende plus die konfigurierte Aufbewahrungsfrist. Eine
     * dokumentierte Aufbewahrungspflicht schiebt die Loeschung auf, aendert
     * diesen Zeitpunkt aber nicht - dafuer hat_aufbewahrungspflicht() bzw.
     * aufbewahrungsfrist_abgelaufen() fragen. Null, wenn Beruf oder Jahrgang
     * nicht aufloesbar sind.
     *
     * @param int $lernendeid
     * @return int|null
     */
    public static function get_aufbewahrungsende(int $lernendeid): ?int {
        $ende = self::get_ausbildungsende($lernendeid);
        if ($ende === null) {
            return null;
        }

        $retentionmonate = min(120, max(1, (int) (get_config('local_berufsbildung', 'retention_monate') ?: 12)));

        return strtotime("+{$retentionmonate} months", $ende);
    }

    /**
     * Zuordnung anlegen. Eine bestehende laufende Zuordnung dieser
     * lernenden Person **mit derselben Rolle** - unabhaengig vom bisherigen
     * Berufsbildner/in - wird automatisch zum Vortag von $gueltigvon
     * beendet, nie stillschweigend ueberschrieben. Eine Zuordnung mit einer
     * anderen Rolle bleibt unangetastet: pro (Lernende/r, Rolle) ist immer
     * nur eine laufend, aber verschiedene Rollen duerfen gleichzeitig
     * laufen - z.B. eine/n hauptverantwortliche/n Berufsbildner/in und
     * gleichzeitig eine Stellvertretung.
     *
     * $beruf ist absichtlich kein Pflichtfeld: die/der Lernende traegt den
     * Beruf schon im eigenen Profil (siehe get_ausbildungsstand()). Wird
     * hier nichts uebergeben, wird der aktuelle Profilwert zum Zeitpunkt der
     * Zuordnung uebernommen und in dieser Zeile eingefroren - spaeter im
     * Profil geaenderte Werte aendern die Historie nicht rueckwirkend.
     * Explizit uebergeben werden kann er trotzdem, z.B. beim CSV-Import
     * oder wenn das Profil (noch) nicht gepflegt ist.
     *
     * @param int $berufsbildnerid
     * @param int $lernendeid
     * @param string $beruf Leer = aus dem Profil der/des Lernenden uebernehmen
     * @param int $gueltigvon Timestamp
     * @param string $rolle
     * @param int|null $kohortenlinkid Herkunft, falls durch den Kohorten-Sync erzeugt
     * @return zuordnung
     */
    public static function set_zuordnung(
        int $berufsbildnerid,
        int $lernendeid,
        string $beruf,
        int $gueltigvon,
        string $rolle = 'hauptverantwortlich',
        ?int $kohortenlinkid = null
    ): zuordnung {
        if ($beruf === '') {
            // Bei vorgezogenen Zuordnungen den Beruf am Starttag statt
            // ausschliesslich zum heutigen Zeitpunkt aufloesen.
            $beruf = self::get_ausbildungsstand($lernendeid, $gueltigvon)?->beruf ?? '';
        }

        return (new zuordnung_service())->anlegen(
            $berufsbildnerid,
            $lernendeid,
            $beruf,
            $gueltigvon,
            $rolle,
            $kohortenlinkid
        );
    }

    /**
     * Zuordnung beenden (setzt gueltig_bis, loescht nicht - siehe
     * CLAUDE.md, Architekturregel 2). $gueltigbis = null macht eine
     * beendete Zuordnung wieder laufend - zum Korrigieren eines falsch
     * gesetzten Enddatums, ohne die Zuordnung neu anlegen zu muessen.
     *
     * @param int $zuordnungid
     * @param int|null $gueltigbis Timestamp, null = wieder laufend
     */
    public static function beende_zuordnung(int $zuordnungid, ?int $gueltigbis): void {
        (new zuordnung_service())->beenden($zuordnungid, $gueltigbis);
    }

    /**
     * Loescht eine nachweislich falsch erfasste Zuordnung endgueltig.
     *
     * @param int $zuordnungid
     */
    public static function loesche_zuordnung(int $zuordnungid): void {
        (new zuordnung_service())->loeschen($zuordnungid);
    }

    /**
     * Loescht eine Kohorten-Verknuepfung ohne erzeugte Zuordnungen.
     *
     * @param int $kohortenlinkid ID der Kohorten-Verknuepfung.
     * @return void
     */
    public static function loesche_kohorten_link(int $kohortenlinkid): void {
        (new \local_berufsbildung\service\kohorten_link_service())->loeschen($kohortenlinkid);
    }

    /**
     * Einsaetze einer lernenden Person aus dem Versetzungsplan, optional
     * auf einen Zeitraum eingeschraenkt. Nur teilweise ueberschneidende
     * Einsaetze zaehlen mit (siehe versetzungsplan\plan_service).
     *
     * @param int $lernendeid
     * @param int|null $von Timestamp, null = kein unterer Rand
     * @param int|null $bis Timestamp, null = kein oberer Rand
     * @return einsatz[]
     */
    public static function get_einsaetze(int $lernendeid, ?int $von = null, ?int $bis = null): array {
        return (new plan_service())->get_einsaetze($lernendeid, $von, $bis);
    }

    /**
     * Vereinigung der Kompetenzen aller betrieblichen Einsaetze im
     * Zeitraum - ein Vorschlag, keine Festlegung (Architekturregel 6).
     *
     * @param int $lernendeid
     * @param int $von Timestamp
     * @param int $bis Timestamp
     * @return int[] Deduplizierte competencyids
     */
    public static function get_ausgebildete_kompetenzen(int $lernendeid, int $von, int $bis): array {
        return (new plan_service())->get_ausgebildete_kompetenzen($lernendeid, $von, $bis);
    }

    /**
     * Idnumbers der Wahlpflicht-HK eines Berufs. Wahlpflicht-HK erscheinen
     * nicht als Lücke, wenn sie im individuellen Ausbildungsweg nicht
     * gewählt wurden.
     *
     * @param string $beruf Beruf-Code
     * @return string[]
     */
    public static function get_wahlpflicht_hk_for_beruf(string $beruf): array {
        $konfiguration = get_config('local_berufsbildung', 'beruf_wahlpflicht_hk');

        return (new wahlpflicht_resolver())->loese_auf($beruf, $konfiguration !== false ? (string) $konfiguration : '');
    }

    /**
     * Wie viele Wahlpflicht-HK der Bildungsplan eines Berufs verlangt: je
     * Weg die Gruppen von Bereichen oder einzelnen HK - etwa eine aus a, b
     * und c zusammen und eine aus d; oder d6 allein, sonst zwei aus b, c
     * und d. Die Bezugsgroesse, an der das Kompetenzraster die gewaehlten
     * misst.
     *
     * @param string $beruf Beruf-Code
     * @return wahlpflicht_vorgabe|null Null, wenn fuer den Beruf nichts hinterlegt ist
     */
    public static function get_wahlpflicht_vorgabe_for_beruf(string $beruf): ?wahlpflicht_vorgabe {
        $konfiguration = get_config('local_berufsbildung', 'beruf_wahlpflicht_anzahl');

        return (new wahlpflicht_resolver())->vorgabe($beruf, $konfiguration !== false ? (string) $konfiguration : '');
    }

    /**
     * Der Einsatz, in dem sich die lernende Person gerade befindet.
     *
     * @param int $lernendeid
     * @return einsatz|null
     */
    public static function get_aktueller_einsatz(int $lernendeid): ?einsatz {
        return (new plan_service())->get_aktueller_einsatz($lernendeid);
    }

    /**
     * Alle Beruf-Codes, die im Beruf-Profilfeld zur Auswahl stehen oder
     * dort hinterlegt sind - fuer Auswahllisten aufsetzender Plugins, damit
     * ein Beruf nicht zeichengenau von Hand eingetippt werden muss (siehe
     * service\beruf_katalog).
     *
     * @return string[] Eindeutig, natuerlich sortiert
     */
    public static function get_berufe(): array {
        $profilfeld = get_config('local_berufsbildung', 'profilefield_beruf');

        return (new beruf_katalog())->alle_codes($profilfeld !== false ? (string) $profilfeld : 'beruf');
    }

    /**
     * Kompetenzrahmen (core_competency\competency_framework::idnumber) fuer
     * einen Beruf, oder null wenn dafuer keiner konfiguriert ist. Liefert
     * bewusst nur den Zeiger, nicht den Rahmen selbst - core_competency
     * bleibt die geteilte Grundlage, keine Zwischenschicht (siehe
     * CLAUDE.md "Was nicht in dieses Plugin gehört").
     *
     * @param string $beruf
     * @return string|null
     */
    public static function get_kompetenzrahmen_for_beruf(string $beruf): ?string {
        $konfiguration = get_config('local_berufsbildung', 'beruf_rahmen_mapping');
        $konfiguration = $konfiguration !== false ? (string) $konfiguration : '';

        return (new rahmen_resolver())->loese_auf($beruf, $konfiguration);
    }

    /**
     * Je Leistungskriterium die aktiven betrieblichen Bloecke eines Berufs,
     * die es vermitteln - selbst oder ueber die ganze Handlungskompetenz.
     * Fuer die Planungshilfe: Zu einem LK, das im Plan einer Person fehlt,
     * nennt das Kompetenzraster die Bloecke, in denen es vorkaeme. Nur ein
     * Vorschlag (Architekturregel 6); welcher Einsatz geplant wird,
     * entscheidet die Ausbildungsplanung.
     *
     * Unabhaengig von Person und Stichtag: Die Kompetenzzuordnung der
     * Bloecke hat keine Gueltigkeitsdauer.
     *
     * @param string $beruf Beruf-Code
     * @return array competencyid => block[], nach Nummer
     *               sortiert. Leer ohne Rahmen; eine HK ohne LK steht unter ihrer eigenen ID.
     */
    public static function get_bloecke_je_kompetenz(string $beruf): array {
        return (new lk_abdeckung_service())->zaehlende_bloecke($beruf);
    }

    /**
     * Kuerzel einer Kompetenz aus ihrer ID-Nummer, wie es das
     * Kompetenzraster anzeigt: aus "7777BE b.07" wird "b.07". Damit
     * aufsetzende Plugins dieselbe Nummer zeigen, ohne die Regel
     * nachzubauen.
     *
     * Unformatiert - die aufrufende Seite schickt den Wert durch
     * format_string().
     *
     * @param string $idnumber core_competency\competency::idnumber
     * @return string Leer ohne ID-Nummer
     */
    public static function get_kompetenz_kuerzel(string $idnumber): string {
        return kompetenz_baum::kuerzel_aus_idnumber($idnumber);
    }

    /**
     * Handlungskompetenzen, die bis zum Stichtag in keinem betrieblichen
     * Einsatz vorkamen - ein Vorschlag fuer die Ausbildungsplanung, keine
     * Festlegung (Architekturregel 6).
     *
     * @param int $lernendeid
     * @param int|null $stichtag Timestamp, null = jetzt
     * @return int[] competencyids ohne Abdeckung
     */
    public static function get_luecken(int $lernendeid, ?int $stichtag = null): array {
        return (new luecken_analyse())->get_luecken($lernendeid, $stichtag);
    }

    /**
     * Dieselbe Auswertung wie get_luecken(), nach
     * Handlungskompetenzbereich gruppiert und um die Bezugsgroesse
     * ergaenzt - bleibt genauso ein Vorschlag, keine Festlegung
     * (Architekturregel 6).
     *
     * @param int $lernendeid
     * @param int|null $stichtag Timestamp, null = jetzt
     * @return bereich_abdeckung[] In der Reihenfolge des Kompetenzrahmens
     */
    public static function get_luecken_nach_bereich(int $lernendeid, ?int $stichtag = null): array {
        return (new luecken_analyse())->get_abdeckung($lernendeid, $stichtag);
    }

    /**
     * Alle Handlungskompetenzen des Rahmens mit ihrem Stand zum Stichtag,
     * nach Handlungskompetenzbereich gruppiert - das vollstaendige Bild,
     * aus dem get_luecken_nach_bereich() nur die Fehlstellen zeigt.
     *
     * Jede Handlungskompetenz traegt einen von drei Staenden: bis zum
     * Stichtag abgedeckt, im vorliegenden Plan spaeter eingeplant, oder
     * gar nicht im Plan. Bleibt genauso ein Vorschlag wie die Lueckenliste,
     * keine Festlegung (Architekturregel 6).
     *
     * @param int $lernendeid
     * @param int|null $stichtag Timestamp, null = jetzt
     * @return raster_bereich[] In der Reihenfolge des Kompetenzrahmens
     */
    public static function get_kompetenzraster(int $lernendeid, ?int $stichtag = null): array {
        return (new raster_analyse())->get_raster($lernendeid, $stichtag);
    }

    /**
     * Leitet die Lueckensicht aus einem bereits berechneten Raster ab,
     * ohne erneuten Datenbankzugriff - fuer Seiten, die beide
     * Darstellungen nebeneinander zeigen.
     *
     * @param raster_bereich[] $raster Ergebnis von get_kompetenzraster()
     * @return bereich_abdeckung[] Wie get_luecken_nach_bereich()
     */
    public static function abdeckung_aus_raster(array $raster): array {
        return (new luecken_analyse())->aus_raster($raster);
    }

    /**
     * Ende des zuletzt eingeplanten Einsatzes - bis wohin der vorliegende
     * Versetzungsplan reicht.
     *
     * Noetig, um eine nicht abgedeckte Handlungskompetenz einordnen zu
     * koennen: Eine Lieferung deckt nur ihren eigenen Planungszeitraum ab,
     * spaetere Jahre koennen schlicht noch nicht geliefert sein.
     *
     * @param int $lernendeid
     * @return int|null Timestamp, null wenn kein Einsatz vorliegt
     */
    public static function get_planungshorizont(int $lernendeid): ?int {
        return (new raster_analyse())->get_planungshorizont($lernendeid);
    }

    /**
     * Ob der Versetzungsplan bis ins letzte Semester reicht.
     *
     * Der Plan wird jahrweise geliefert und ist erst im letzten Lehrjahr
     * vollstaendig. Vorher heisst eine Handlungskompetenz ohne Einsatz nur
     * "noch nicht geplant"; erst danach ist sie eine Luecke, die jemand
     * angehen muss.
     *
     * @param int $lernendeid
     * @return bool false ohne Plan oder ohne aufloesbare Semester
     */
    public static function ist_plan_vollstaendig(int $lernendeid): bool {
        $horizont = self::get_planungshorizont($lernendeid);
        $grenzen = self::get_semester_grenzen($lernendeid);
        if ($horizont === null || $grenzen === []) {
            return false;
        }

        [$beginnletztes] = end($grenzen);

        return $horizont >= $beginnletztes;
    }

    /**
     * Bezeichnung eines Ausbildungsblocks, z.B. fuer die automatische
     * Abteilungs-Anzeige in aufsetzenden Plugins - siehe
     * versetzungsplan\einsatz und docs/konzept.md §5.7.
     *
     * @param int $blockid
     * @return string|null null, wenn der Block nicht existiert
     */
    public static function get_block_name(int $blockid): ?string {
        $block = block::get_record(['id' => $blockid]);

        return $block !== false ? (string) $block->get('name') : null;
    }

    /**
     * Ist der Block eine betriebliche Abteilung (und nicht Schule, üK oder
     * Ferien)?
     *
     * @param int $blockid
     * @return bool false auch, wenn der Block nicht existiert
     */
    public static function ist_betrieblicher_block(int $blockid): bool {
        $block = block::get_record(['id' => $blockid]);

        return $block !== false && (bool) $block->get('ist_betrieb');
    }

    /**
     * Ist der Block aktiv? Ein inaktiver Block ist eine Abteilung, die es
     * nicht mehr gibt, die sich aber nicht loeschen laesst, weil dort schon
     * ein Einsatz begonnen hat (service\block_loesch_service). Er wirkt nur
     * nach vorne: Es entsteht nichts Neues mehr aus ihm (etwa ein
     * Arbeitsplatzbericht), und in der Planungssicht deckt er nichts mehr
     * ab. Vergangene Einsaetze zaehlen weiter, im Kompetenzraster wie in der
     * Vorbelegung - bewusst ohne Stichtag, denn wann ein Block deaktiviert
     * wurde, ist nicht festgehalten.
     *
     * @param int $blockid
     * @return bool false auch, wenn der Block nicht existiert
     */
    public static function ist_aktiver_block(int $blockid): bool {
        $block = block::get_record(['id' => $blockid]);

        return $block !== false && (bool) $block->get('aktiv');
    }

    /**
     * Die Kompetenzen eines Ausbildungsblocks samt uebergeordneten
     * Handlungskompetenzen - ein Vorschlag, keine Festlegung
     * (Architekturregel 6).
     *
     * @param int $blockid
     * @return int[] Deduplizierte competencyids
     */
    public static function get_block_kompetenzen(int $blockid): array {
        return (new plan_service())->get_block_kompetenzen($blockid);
    }

    /**
     * Die Fachvorgesetzten einer Abteilung (Ausbildungsblock), die deren
     * Arbeitsplatzberichte schreiben. Einzige Quelle fuer aufsetzende
     * Plugins: kommen die Fachvorgesetzten spaeter aus dem Versetzungsplan,
     * aendert sich nur diese Methode.
     *
     * Fachvorgesetzte sind nie zustaendig im Sinn von is_zustaendig(): sie
     * sehen nur, was ihre Abteilung betrifft.
     *
     * @param int $blockid
     * @return int[] User-IDs mit nicht geloeschtem Konto
     */
    public static function get_fachvorgesetzte(int $blockid): array {
        return (new fachvorgesetzte_service())->get_fuer_block($blockid);
    }

    /**
     * Ist die Person in diesem Block fachvorgesetzt? Bewusst ohne Einsatz
     * und Stichtag: ein Arbeitsplatzbericht haelt seinen Block fest, und
     * ein neu importierter Versetzungsplan darf einen begonnenen Bericht
     * nicht unerreichbar machen.
     *
     * @param int $userid
     * @param int $blockid
     * @return bool
     */
    public static function ist_fachvorgesetzt_fuer_block(int $userid, int $blockid): bool {
        return (new fachvorgesetzte_service())->ist_fachvorgesetzt_fuer_block($userid, $blockid);
    }

    /**
     * Ist die Person in irgendeinem Block fachvorgesetzt - etwa fuer einen
     * Menuepunkt?
     *
     * @param int $userid
     * @return bool
     */
    public static function ist_fachvorgesetzt(int $userid): bool {
        return (new fachvorgesetzte_service())->ist_fachvorgesetzt($userid);
    }

    /**
     * Die Einsaetze in den Bloecken, die einen Zeitraum schneiden - fuer die
     * Abteilungsuebersicht der Fachvorgesetzten. Wer sie sehen darf, prueft
     * das aufrufende Plugin (ist_fachvorgesetzt_fuer_block()).
     *
     * @param int[] $blockids
     * @param int $von
     * @param int $bis
     * @return einsatz[] nach Beginn
     */
    public static function get_einsaetze_in_bloecken(array $blockids, int $von, int $bis): array {
        return (new plan_service())->get_einsaetze_in_bloecken($blockids, $von, $bis);
    }

    /**
     * Die Bloecke, in denen die Person fachvorgesetzt ist.
     *
     * @param int $userid
     * @return int[] blockids
     */
    public static function get_bloecke_als_fachvorgesetzt(int $userid): array {
        return (new fachvorgesetzte_service())->get_bloecke_fuer($userid);
    }

    /**
     * Der einem Ausbildungsblock optional zugeordnete Moodle-Kurs.
     *
     * Die Verknuepfung dient nur als Link in "Meine Lehre". Ob die lernende
     * Person den Kurs tatsaechlich betreten darf, prueft Moodle beim Aufruf;
     * dieses Plugin schreibt weder Einschreibungen noch Rollen.
     *
     * @param int $blockid
     * @return \stdClass|null Kurs mit id, fullname und shortname oder null
     */
    public static function get_block_kurs(int $blockid): ?\stdClass {
        return (new \local_berufsbildung\service\block_kurs_service())->get_kurs($blockid);
    }

    /**
     * Fuehrt die Kalendertermine einer lernenden Person sofort nach, in
     * ihrem Kalender und in denen der zustaendigen Personen. Fuer
     * aufsetzende Plugins nach einer Handlung, die ihre Faelligkeiten
     * aendert (Bericht freigegeben, Periode eingereicht ...), und erst nach
     * dem Commit ihrer Transaktion. Ohne Aufruf holt task\sync_termine die
     * Aenderung beim naechsten stuendlichen Lauf nach.
     *
     * Ein Fehler beim Nachfuehren laesst die Handlung nie scheitern: Der
     * Kalender ist nur eine Kopie der Faelligkeiten, der naechste Lauf
     * gleicht ihn ohnehin ab.
     *
     * Loest danach den Hook hook\faelligkeiten_geaendert aus, auch wenn die
     * Termine abgeschaltet sind - fuer Plugins, die Faelligkeiten
     * zwischenspeichern.
     *
     * @param int $lernendeid
     */
    public static function termine_nachfuehren(int $lernendeid): void {
        try {
            (new \local_berufsbildung\service\termin_service())->nachfuehren($lernendeid);
        } catch (\Throwable $e) {
            debugging('local_berufsbildung: Termine von ' . $lernendeid . ' nicht nachgefuehrt: ' . $e->getMessage());
        }
        try {
            $hook = new \local_berufsbildung\hook\faelligkeiten_geaendert($lernendeid);
            \core\di::get(\core\hook\manager::class)->dispatch($hook);
        } catch (\Throwable $e) {
            debugging('local_berufsbildung: Hook faelligkeiten_geaendert fuer ' . $lernendeid . ' gescheitert: '
                . $e->getMessage());
        }
    }

    /**
     * Ist der Lehrvertrag dieser Person vorzeitig aufgeloest? Unabhaengig
     * davon, ob der letzte Tag schon vorbei ist - ob die Lehre beendet ist,
     * sagt ist_ausbildung_beendet().
     *
     * @param int $lernendeid
     * @return bool
     */
    public static function ist_lehrvertrag_aufgeloest(int $lernendeid): bool {
        return aufloesung_service::letzter_tag($lernendeid) !== null;
    }

    /**
     * Die Aufloesung des Lehrvertrags fuer Anzeigen, null ohne.
     *
     * @param int $lernendeid
     * @return \stdClass|null letzter_tag (00:00 Uhr), ende (letzte Sekunde), grund,
     *         quelle (Komponente oder leer), usermodified, timemodified
     */
    public static function get_aufloesung(int $lernendeid): ?\stdClass {
        return (new aufloesung_service())->get($lernendeid);
    }

    /**
     * Erfasst die vorzeitige Aufloesung des Lehrvertrags oder aendert sie.
     * Ab dem Tag nach $letztertag gilt die Lehre als beendet, mit allen
     * Folgen fuer Faelligkeiten, Lehrabschluss und Aufbewahrung.
     *
     * Prueft keine Berechtigung: Der Aufrufer prueft seine eigene
     * Capability und die Zustaendigkeit (Architekturregel 7 gilt sinngemaess).
     * Die Verwaltung erhaelt eine Mitteilung, wenn $quelle gesetzt ist.
     *
     * @param int $lernendeid
     * @param int $letztertag Ein Zeitpunkt am letzten Tag des Lehrverhaeltnisses
     * @param string|null $grund Bemerkung, optional
     * @param string $quelle Aufrufende Komponente, z.B. 'local_bildungsbericht'
     * @throws \moodle_exception Wenn der Tag nicht zwischen Lehrbeginn und regulaerem Ende liegt
     */
    public static function lehrvertrag_aufloesen(int $lernendeid, int $letztertag, ?string $grund, string $quelle): void {
        (new aufloesung_service())->erfassen($lernendeid, $letztertag, $grund, $quelle);
    }

    /**
     * Warum sich der Lehrvertrag mit diesem letzten Tag nicht aufloesen
     * laesst, als Text - null, wenn es geht. Fuer die Pruefung im Formular
     * eines aufrufenden Plugins.
     *
     * @param int $lernendeid
     * @param int $letztertag
     * @return string|null
     */
    public static function aufloesung_fehler(int $lernendeid, int $letztertag): ?string {
        $fehler = aufloesung_service::fehler($lernendeid, aufloesung_service::tagesbeginn($letztertag));

        return $fehler !== null ? get_string($fehler, 'local_berufsbildung') : null;
    }
}
