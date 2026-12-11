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
 * Privacy Subsystem implementation.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\privacy;

use context;
use context_user;
use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_berufsbildung\api;
use local_berufsbildung\service\aufloesung_service;
use local_berufsbildung\service\fachvorgesetzte_service;
use local_berufsbildung\service\konto_bereinigung_service;
use local_berufsbildung\service\termin_service;
use local_berufsbildung\service\zuordnung_retention_service;
use local_berufsbildung\service\zuordnung_service;

/**
 * Alle personenbezogenen Daten dieses Plugins haengen an context_user, nie
 * an einem Kurskontext (Architekturregel 1). block/block_lk sind reine
 * Ausbildungsstruktur ohne Bezug zu Lernenden, wie
 * core_competency\competency_framework selbst. Personenbezogen ist dort nur
 * usermodified: wer einen Block oder eine Kompetenzzuordnung zuletzt
 * geaendert hat.
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Beschreibt die personenbezogenen Daten dieses Plugins.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_berufsbildung_zuordnung', [
            'berufsbildnerid' => 'privacy:metadata:zuordnung:berufsbildnerid',
            'lernendeid' => 'privacy:metadata:zuordnung:lernendeid',
            'beruf' => 'privacy:metadata:zuordnung:beruf',
            'rolle' => 'privacy:metadata:zuordnung:rolle',
            'gueltig_von' => 'privacy:metadata:zuordnung:gueltig_von',
            'gueltig_bis' => 'privacy:metadata:zuordnung:gueltig_bis',
            'usermodified' => 'privacy:metadata:zuordnung:usermodified',
        ], 'privacy:metadata:zuordnung');

        $collection->add_database_table('local_berufsbildung_kohorten_link', [
            'berufsbildnerid' => 'privacy:metadata:kohortenlink:berufsbildnerid',
            'rolle' => 'privacy:metadata:kohortenlink:rolle',
            'beruf' => 'privacy:metadata:kohortenlink:beruf',
            'usermodified' => 'privacy:metadata:kohortenlink:usermodified',
        ], 'privacy:metadata:kohortenlink');

        $collection->add_database_table('local_berufsbildung_einsatz', [
            'userid' => 'privacy:metadata:einsatz:userid',
            'blocknummer' => 'privacy:metadata:einsatz:blocknummer',
            'von' => 'privacy:metadata:einsatz:von',
            'bis' => 'privacy:metadata:einsatz:bis',
            'usermodified' => 'privacy:metadata:einsatz:usermodified',
        ], 'privacy:metadata:einsatz');

        $collection->add_database_table('local_berufsbildung_einsatz_aenderung', [
            'userid' => 'privacy:metadata:einsatzaenderung:userid',
            'art' => 'privacy:metadata:einsatzaenderung:art',
            'block' => 'privacy:metadata:einsatzaenderung:block',
            'kw_von' => 'privacy:metadata:einsatzaenderung:kw_von',
            'kw_bis' => 'privacy:metadata:einsatzaenderung:kw_bis',
            'usermodified' => 'privacy:metadata:einsatzaenderung:usermodified',
        ], 'privacy:metadata:einsatzaenderung');

        $collection->add_database_table('local_berufsbildung_plan_import', [
            'ausgefuehrt_von' => 'privacy:metadata:planimport:ausgefuehrt_von',
            'quelle' => 'privacy:metadata:planimport:quelle',
            'zeitpunkt' => 'privacy:metadata:planimport:zeitpunkt',
            'csvdaten' => 'privacy:metadata:planimport:csvdaten',
            'entschieden_von' => 'privacy:metadata:planimport:entschieden_von',
            'usermodified' => 'privacy:metadata:planimport:usermodified',
        ], 'privacy:metadata:planimport');

        // Meldung an die Administration, wenn eine Lieferung auf Freigabe wartet.
        $collection->add_subsystem_link('core_message', [], 'privacy:metadata:core_message');

        $collection->add_database_table('local_berufsbildung_aufbewahrung', [
            'lernendeid' => 'privacy:metadata:aufbewahrung:lernendeid',
            'grund' => 'privacy:metadata:aufbewahrung:grund',
            'gueltig_von' => 'privacy:metadata:aufbewahrung:gueltig_von',
            'gueltig_bis' => 'privacy:metadata:aufbewahrung:gueltig_bis',
            'usermodified' => 'privacy:metadata:aufbewahrung:usermodified',
        ], 'privacy:metadata:aufbewahrung');

        $collection->add_database_table('local_berufsbildung_aufloesung', [
            'lernendeid' => 'privacy:metadata:aufloesung:lernendeid',
            'letzter_tag' => 'privacy:metadata:aufloesung:letzter_tag',
            'grund' => 'privacy:metadata:aufloesung:grund',
            'usermodified' => 'privacy:metadata:aufloesung:usermodified',
        ], 'privacy:metadata:aufloesung');

        $collection->add_database_table('local_berufsbildung_teilnahmeprofil', [
            'userid' => 'privacy:metadata:teilnahmeprofil:userid',
            'art' => 'privacy:metadata:teilnahmeprofil:art',
            'usermodified' => 'privacy:metadata:teilnahmeprofil:usermodified',
        ], 'privacy:metadata:teilnahmeprofil');

        $collection->add_database_table('local_berufsbildung_block', [
            'usermodified' => 'privacy:metadata:block:usermodified',
        ], 'privacy:metadata:block');

        $collection->add_database_table('local_berufsbildung_block_lk', [
            'usermodified' => 'privacy:metadata:block_lk:usermodified',
        ], 'privacy:metadata:block_lk');

        $collection->add_database_table('local_berufsbildung_block_fv', [
            'blockid' => 'privacy:metadata:block_fv:blockid',
            'userid' => 'privacy:metadata:block_fv:userid',
            'usermodified' => 'privacy:metadata:block_fv:usermodified',
        ], 'privacy:metadata:block_fv');

        // Faelligkeitstermine (service\termin_service) liegen in der
        // Kalendertabelle, mit dem Namen der lernenden Person im Titel.
        $collection->add_subsystem_link('core_calendar', [], 'privacy:metadata:core_calendar');

        return $collection;
    }

    /**
     * Kontexte, in denen Daten dieser Person liegen.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();

        [$bearbeitet, $bearbeitetparams] = self::sql_bearbeitet($userid);
        $sql = "SELECT ctx.id
                  FROM {context} ctx
                 WHERE ctx.contextlevel = :userlevel
                   AND ctx.instanceid = :userid
                   AND (
                        EXISTS (SELECT 1 FROM {local_berufsbildung_zuordnung} z
                                 WHERE z.berufsbildnerid = :uid1 OR z.lernendeid = :uid2)
                     OR EXISTS (SELECT 1 FROM {local_berufsbildung_kohorten_link} k WHERE k.berufsbildnerid = :uid3)
                     OR EXISTS (SELECT 1 FROM {local_berufsbildung_einsatz} e WHERE e.userid = :uid4)
                     OR EXISTS (SELECT 1 FROM {local_berufsbildung_plan_import} p
                                 WHERE p.ausgefuehrt_von = :uid5 OR p.entschieden_von = :uid11)
                     OR EXISTS (SELECT 1 FROM {local_berufsbildung_aufbewahrung} a WHERE a.lernendeid = :uid6)
                     OR EXISTS (SELECT 1 FROM {local_berufsbildung_aufloesung} al WHERE al.lernendeid = :uid14)
                     OR EXISTS (SELECT 1 FROM {local_berufsbildung_teilnahmeprofil} t WHERE t.userid = :uid7)
                     OR EXISTS (SELECT 1 FROM {local_berufsbildung_block} b WHERE b.usermodified = :uid8)
                     OR EXISTS (SELECT 1 FROM {local_berufsbildung_block_lk} bl WHERE bl.usermodified = :uid9)
                     OR EXISTS (SELECT 1 FROM {event} ev WHERE ev.component = :komponente AND ev.instance = :uid10)
                     OR EXISTS (SELECT 1 FROM {local_berufsbildung_einsatz_aenderung} ea WHERE ea.userid = :uid12)
                     OR EXISTS (SELECT 1 FROM {local_berufsbildung_block_fv} fv WHERE fv.userid = :uid13)
                     OR {$bearbeitet}
                   )";

        $contextlist->add_from_sql($sql, [
            'userlevel' => CONTEXT_USER,
            'userid' => $userid,
            'uid1' => $userid, 'uid2' => $userid, 'uid3' => $userid, 'uid4' => $userid, 'uid5' => $userid,
            'uid6' => $userid, 'uid7' => $userid, 'uid8' => $userid, 'uid9' => $userid, 'uid10' => $userid,
            'uid11' => $userid, 'uid12' => $userid, 'uid13' => $userid, 'uid14' => $userid,
            'komponente' => termin_service::KOMPONENTE,
        ] + $bearbeitetparams);

        return $contextlist;
    }

    /**
     * Personen mit Daten in diesem Kontext.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist): void {
        global $DB;

        $context = $userlist->get_context();
        if (!$context instanceof context_user) {
            return;
        }

        $userid = (int) $context->instanceid;

        $hasdata = $DB->record_exists_select(
            'local_berufsbildung_zuordnung',
            'berufsbildnerid = :uid1 OR lernendeid = :uid2',
            ['uid1' => $userid, 'uid2' => $userid]
        )
            || $DB->record_exists('local_berufsbildung_kohorten_link', ['berufsbildnerid' => $userid])
            || $DB->record_exists('local_berufsbildung_einsatz', ['userid' => $userid])
            || $DB->record_exists_select(
                'local_berufsbildung_plan_import',
                'ausgefuehrt_von = :uid1 OR entschieden_von = :uid2',
                ['uid1' => $userid, 'uid2' => $userid]
            )
            || $DB->record_exists('local_berufsbildung_aufbewahrung', ['lernendeid' => $userid])
            || $DB->record_exists('local_berufsbildung_aufloesung', ['lernendeid' => $userid])
            || $DB->record_exists('local_berufsbildung_teilnahmeprofil', ['userid' => $userid])
            || $DB->record_exists('event', ['component' => termin_service::KOMPONENTE, 'instance' => $userid])
            || $DB->record_exists('local_berufsbildung_einsatz_aenderung', ['userid' => $userid])
            || $DB->record_exists('local_berufsbildung_block_fv', ['userid' => $userid])
            || self::hat_bearbeitet($userid);

        if ($hasdata) {
            $userlist->add_user($userid);
        }
    }

    /**
     * Exportiert die Daten der angefragten Person.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;

        $userid = (int) $contextlist->get_user()->id;

        $context = null;
        foreach ($contextlist->get_contexts() as $candidate) {
            if ($candidate instanceof context_user && (int) $candidate->instanceid === $userid) {
                $context = $candidate;
                break;
            }
        }
        if ($context === null) {
            return;
        }

        $alslernende = array_values(
            $DB->get_records('local_berufsbildung_zuordnung', ['lernendeid' => $userid], 'gueltig_von ASC')
        );
        if (!empty($alslernende)) {
            writer::with_context($context)->export_data(
                [get_string('privacy:pfad_zuordnungen_lernende', 'local_berufsbildung')],
                (object) ['zuordnungen' => array_map(static fn ($z): array => [
                    'berufsbildner' => transform::user((int) $z->berufsbildnerid),
                    'beruf' => $z->beruf,
                    'rolle' => $z->rolle,
                    'gueltig_von' => transform::datetime((int) $z->gueltig_von),
                    'gueltig_bis' => $z->gueltig_bis !== null ? transform::datetime((int) $z->gueltig_bis) : null,
                ], $alslernende)]
            );
        }

        $alsberufsbildner = array_values(
            $DB->get_records('local_berufsbildung_zuordnung', ['berufsbildnerid' => $userid], 'gueltig_von ASC')
        );
        if (!empty($alsberufsbildner)) {
            writer::with_context($context)->export_data(
                [get_string('privacy:pfad_zuordnungen_berufsbildner', 'local_berufsbildung')],
                (object) ['zuordnungen' => array_map(static fn ($z): array => [
                    'lernende' => transform::user((int) $z->lernendeid),
                    'beruf' => $z->beruf,
                    'rolle' => $z->rolle,
                    'gueltig_von' => transform::datetime((int) $z->gueltig_von),
                    'gueltig_bis' => $z->gueltig_bis !== null ? transform::datetime((int) $z->gueltig_bis) : null,
                ], $alsberufsbildner)]
            );
        }

        $links = array_values($DB->get_records('local_berufsbildung_kohorten_link', ['berufsbildnerid' => $userid], 'id ASC'));
        if (!empty($links)) {
            writer::with_context($context)->export_data(
                [get_string('privacy:pfad_kohortenlinks', 'local_berufsbildung')],
                (object) ['kohorten_links' => array_map(static fn ($k): array => [
                    'cohortid' => (int) $k->cohortid,
                    'rolle' => $k->rolle,
                    'beruf' => $k->beruf,
                    'aktiv' => (bool) $k->aktiv,
                ], $links)]
            );
        }

        $einsaetze = array_values($DB->get_records('local_berufsbildung_einsatz', ['userid' => $userid], 'von ASC'));
        if (!empty($einsaetze)) {
            writer::with_context($context)->export_data(
                [get_string('privacy:pfad_einsaetze', 'local_berufsbildung')],
                (object) ['einsaetze' => array_map(static fn ($e): array => [
                    'blockid' => (int) $e->blockid,
                    'blocknummer' => $e->blocknummer,
                    'kw_von' => $e->kw_von,
                    'kw_bis' => $e->kw_bis,
                    'von' => transform::datetime((int) $e->von),
                    'bis' => transform::datetime((int) $e->bis),
                ], $einsaetze)]
            );
        }

        $aenderungen = array_values(
            $DB->get_records('local_berufsbildung_einsatz_aenderung', ['userid' => $userid], 'timecreated ASC, id ASC')
        );
        if (!empty($aenderungen)) {
            writer::with_context($context)->export_data(
                [get_string('privacy:pfad_einsatzaenderungen', 'local_berufsbildung')],
                (object) ['aenderungen' => array_map(static fn ($a): array => [
                    'art' => $a->art,
                    'block' => $a->block,
                    'kw_von' => $a->kw_von,
                    'kw_bis' => $a->kw_bis,
                    'geaendert_am' => transform::datetime((int) $a->timecreated),
                ], $aenderungen)]
            );
        }

        $importe = array_values(
            $DB->get_records('local_berufsbildung_plan_import', ['ausgefuehrt_von' => $userid], 'zeitpunkt ASC')
        );
        if (!empty($importe)) {
            writer::with_context($context)->export_data(
                [get_string('privacy:pfad_planimporte', 'local_berufsbildung')],
                (object) ['importe' => array_map(static fn ($p): array => [
                    'quelle' => $p->quelle,
                    'zeitpunkt' => transform::datetime((int) $p->zeitpunkt),
                    'status' => $p->status,
                    'zeilen_gelesen' => (int) $p->zeilen_gelesen,
                    'personen_verarbeitet' => (int) $p->personen_verarbeitet,
                ], $importe)]
            );
        }

        $entscheidungen = array_values(
            $DB->get_records('local_berufsbildung_plan_import', ['entschieden_von' => $userid], 'entschieden_am ASC')
        );
        if (!empty($entscheidungen)) {
            writer::with_context($context)->export_data(
                [get_string('privacy:pfad_planfreigaben', 'local_berufsbildung')],
                (object) ['entscheidungen' => array_map(static fn ($p): array => [
                    'lieferung_vom' => transform::datetime((int) $p->zeitpunkt),
                    'status' => $p->status,
                    'entschieden_am' => transform::datetime((int) $p->entschieden_am),
                ], $entscheidungen)]
            );
        }

        $aufbewahrungen = array_values(
            $DB->get_records('local_berufsbildung_aufbewahrung', ['lernendeid' => $userid], 'gueltig_von ASC')
        );
        if (!empty($aufbewahrungen)) {
            writer::with_context($context)->export_data(
                [get_string('privacy:pfad_aufbewahrung', 'local_berufsbildung')],
                (object) ['aufbewahrungen' => array_map(static fn ($a): array => [
                    'grund' => $a->grund,
                    'gueltig_von' => transform::datetime((int) $a->gueltig_von),
                    'gueltig_bis' => $a->gueltig_bis !== null ? transform::datetime((int) $a->gueltig_bis) : null,
                ], $aufbewahrungen)]
            );
        }

        $aufloesung = $DB->get_record('local_berufsbildung_aufloesung', ['lernendeid' => $userid]);
        if ($aufloesung) {
            writer::with_context($context)->export_data(
                [get_string('privacy:pfad_aufloesung', 'local_berufsbildung')],
                (object) [
                    'letzter_tag' => transform::date((int) $aufloesung->letzter_tag),
                    'grund' => $aufloesung->grund,
                    'erfasst_am' => transform::datetime((int) $aufloesung->timemodified),
                ]
            );
        }

        $profil = $DB->get_record('local_berufsbildung_teilnahmeprofil', ['userid' => $userid]);
        if ($profil) {
            writer::with_context($context)->export_data(
                [get_string('privacy:pfad_teilnahmeart', 'local_berufsbildung')],
                (object) [
                    'teilnahmeart' => $profil->art,
                    'geaendert_am' => transform::datetime((int) $profil->timemodified),
                ]
            );
        }

        // Termine zu den Faelligkeiten dieser Person, auch die in fremden
        // Kalendern. Die eigenen exportiert zusaetzlich core_calendar.
        $termine = array_values($DB->get_records(
            'event',
            ['component' => termin_service::KOMPONENTE, 'instance' => $userid],
            'timestart ASC, id ASC'
        ));
        if (!empty($termine)) {
            writer::with_context($context)->export_data(
                [get_string('privacy:pfad_termine', 'local_berufsbildung')],
                (object) ['termine' => array_map(static fn ($t): array => [
                    'kalender_von' => transform::user((int) $t->userid),
                    'titel' => $t->name,
                    'datum' => transform::datetime((int) $t->timestart),
                ], $termine)]
            );
        }

        $bloecke = array_values(
            $DB->get_records('local_berufsbildung_block', ['usermodified' => $userid], 'beruf ASC, nummer ASC')
        );
        $kompetenzen = array_values($DB->get_records('local_berufsbildung_block_lk', ['usermodified' => $userid], 'blockid ASC'));
        if (!empty($bloecke) || !empty($kompetenzen)) {
            writer::with_context($context)->export_data(
                [get_string('privacy:pfad_bloecke', 'local_berufsbildung')],
                (object) [
                    'bloecke' => array_map(static fn ($b): array => [
                        'beruf' => $b->beruf,
                        'nummer' => $b->nummer,
                        'name' => $b->name,
                        'geaendert_am' => transform::datetime((int) $b->timemodified),
                    ], $bloecke),
                    'kompetenzzuordnungen' => array_map(static fn ($k): array => [
                        'blockid' => (int) $k->blockid,
                        'competencyid' => (int) $k->competencyid,
                        'geaendert_am' => transform::datetime((int) $k->timemodified),
                    ], $kompetenzen),
                ]
            );
        }

        // In welchen Abteilungen die Person fachvorgesetzt ist.
        $alsfachvorgesetzt = $DB->get_records_sql(
            'SELECT fv.id, b.nummer, b.name, fv.timecreated
               FROM {local_berufsbildung_block_fv} fv
               JOIN {local_berufsbildung_block} b ON b.id = fv.blockid
              WHERE fv.userid = :userid
           ORDER BY b.nummer',
            ['userid' => $userid]
        );
        if (!empty($alsfachvorgesetzt)) {
            writer::with_context($context)->export_data(
                [get_string('privacy:pfad_fachvorgesetzt', 'local_berufsbildung')],
                (object) ['abteilungen' => array_map(static fn ($fv): array => [
                    'nummer' => $fv->nummer,
                    'name' => $fv->name,
                    'seit' => transform::datetime((int) $fv->timecreated),
                ], array_values($alsfachvorgesetzt))]
            );
        }

        // Was die Person in den uebrigen Tabellen zuletzt geaendert hat. Nur
        // Anzahl und Zeitpunkt: die Datensaetze selbst gehoeren zu anderen
        // Personen und werden dort exportiert.
        $bearbeitungen = [];
        foreach (konto_bereinigung_service::TABELLEN_MIT_BEARBEITUNG as $tabelle) {
            if (in_array($tabelle, ['local_berufsbildung_block', 'local_berufsbildung_block_lk'], true)) {
                continue;
            }
            $stand = $DB->get_record_sql(
                "SELECT COUNT(1) AS anzahl, MAX(timemodified) AS zuletzt FROM {{$tabelle}} WHERE usermodified = :userid",
                ['userid' => $userid]
            );
            if ((int) $stand->anzahl > 0) {
                $bearbeitungen[] = [
                    'tabelle' => $tabelle,
                    'anzahl' => (int) $stand->anzahl,
                    'zuletzt_geaendert' => transform::datetime((int) $stand->zuletzt),
                ];
            }
        }
        if (!empty($bearbeitungen)) {
            writer::with_context($context)->export_data(
                [get_string('privacy:pfad_bearbeitungen', 'local_berufsbildung')],
                (object) ['bearbeitungen' => $bearbeitungen]
            );
        }
    }

    /**
     * SQL-Bedingung: die Person steht in einer der Tabellen als usermodified.
     *
     * @param int $userid
     * @return array{0: string, 1: array} [SQL, Parameter]
     */
    private static function sql_bearbeitet(int $userid): array {
        $teile = [];
        $params = [];
        foreach (konto_bereinigung_service::TABELLEN_MIT_BEARBEITUNG as $i => $tabelle) {
            $teile[] = "EXISTS (SELECT 1 FROM {{$tabelle}} WHERE usermodified = :bearbeitet{$i})";
            $params["bearbeitet{$i}"] = $userid;
        }

        return ['(' . implode(' OR ', $teile) . ')', $params];
    }

    /**
     * Steht die Person in einer der Tabellen als usermodified?
     *
     * @param int $userid
     * @return bool
     */
    private static function hat_bearbeitet(int $userid): bool {
        global $DB;

        foreach (konto_bereinigung_service::TABELLEN_MIT_BEARBEITUNG as $tabelle) {
            if ($DB->record_exists($tabelle, ['usermodified' => $userid])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Loescht alle Daten in diesem Kontext.
     *
     * @param context $context
     */
    public static function delete_data_for_all_users_in_context(context $context): void {
        if (!$context instanceof context_user) {
            return;
        }
        $userid = (int) $context->instanceid;
        static::anonymisiere_bearbeitungsspuren($userid);
        (new fachvorgesetzte_service())->entferne_person($userid);
        static::zuordnung_loeschen_falls_account_geloescht($userid);
        static::zuordnung_loeschen_falls_ausbildung_beendet($userid);
    }

    /**
     * Loescht die Daten einer einzelnen Person.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof context_user && (int) $context->instanceid === $userid) {
                static::anonymisiere_bearbeitungsspuren($userid);
                (new fachvorgesetzte_service())->entferne_person($userid);
                static::zuordnung_loeschen_falls_account_geloescht($userid);
                static::zuordnung_loeschen_falls_ausbildung_beendet($userid);
                break;
            }
        }
    }

    /**
     * Loescht die Daten mehrerer Personen.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        if (!$userlist->get_context() instanceof context_user) {
            return;
        }
        foreach ($userlist->get_userids() as $userid) {
            $userid = (int) $userid;
            static::anonymisiere_bearbeitungsspuren($userid);
            (new fachvorgesetzte_service())->entferne_person($userid);
            static::zuordnung_loeschen_falls_account_geloescht($userid);
            static::zuordnung_loeschen_falls_ausbildung_beendet($userid);
        }
    }

    /**
     * Kohorten-Link und Einsatz werden absichtlich NICHT geloescht oder
     * anonymisiert: Architekturregel 5 (Versetzungsplan-Spiegel bleibt
     * unangetastet) verlangt den Erhalt dieser Historie als
     * Ausbildungsnachweis.
     *
     * Das Aenderungsprotokoll der Einsaetze ist dagegen kein Nachweis: es
     * wird hoechstens ein Jahr alt (task\bereinige_planverlauf) und
     * verschwindet frueher mit der Zuordnung
     * (zuordnung_retention_service::loesche_fuer_lernende()).
     *
     * Zuordnung folgt seit dem Retention-Feature einer anderen Regel als
     * frueher (Architekturregel 2): waehrend laufender Ausbildung oder mit
     * dokumentierter Aufbewahrungspflicht bleibt sie unangetastet - beides
     * pruefen die beiden folgenden Methoden.
     *
     * Nur der ausfuehrende Account eines Versetzungsplan-Imports laesst
     * sich ohne Verlust des Protokollwerts anonymisieren - wer den Import
     * ausgeloest hat, ist fuer die Aussagekraft des Protokolls unerheblich.
     * Ebenso, wer eine zurueckgehaltene Lieferung freigegeben oder verworfen
     * hat. Dasselbe gilt fuer die letzte Aenderung (usermodified) an allen
     * Datensaetzen des Plugins, von Ausbildungsbloecken bis zu Zuordnungen:
     * die Daten bleiben, nur die Spur der bearbeitenden Person verschwindet
     * (konto_bereinigung_service::TABELLEN_MIT_BEARBEITUNG).
     *
     * Eine noch wartende Lieferung, die die Mailadresse der Person enthaelt,
     * wird verworfen: sie liesse sich nicht teilweise bereinigen.
     *
     * @param int $userid
     */
    protected static function anonymisiere_bearbeitungsspuren(int $userid): void {
        global $DB;
        $email = $DB->get_field('user', 'email', ['id' => $userid]);
        (new konto_bereinigung_service())->anonymisiere_bearbeitungsspuren(
            $userid,
            is_string($email) ? $email : null
        );
    }

    /**
     * Ist der Moodle-Account bereits geloescht, verschwinden alle
     * Zuordnungen dieser Person als lernende Person sofort und unbedingt -
     * unabhaengig von Ausbildungsstand oder Aufbewahrungspflicht. Ohne
     * Ausnahme, analog zum bereits bestehenden Verhalten in
     * local_lerndokumentation.
     *
     * Als Berufsbildner/in endet ihre Zustaendigkeit dagegen nur: die
     * Zuordnungen gehoeren zur Ausbildungshistorie anderer Personen
     * (zuordnung_service::beende_fuer_geloeschtes_konto()).
     *
     * @param int $userid
     */
    protected static function zuordnung_loeschen_falls_account_geloescht(int $userid): void {
        global $DB;
        if (!$DB->record_exists('user', ['id' => $userid, 'deleted' => 1])) {
            return;
        }
        (new zuordnung_retention_service())->loesche_fuer_lernende($userid);
        (new aufloesung_service())->loesche_fuer($userid);
        (new zuordnung_service())->beende_fuer_geloeschtes_konto($userid);
    }

    /**
     * Fruehzeitige Loeschung auf Anfrage: ist die Ausbildung bereits
     * abgeschlossen und keine Aufbewahrungspflicht dokumentiert, wird die
     * Anfrage sofort honoriert - ohne auf den Ablauf der
     * Aufbewahrungsfrist zu warten (das uebernimmt stattdessen der
     * automatische Task task\zuordnung_retention).
     *
     * @param int $userid
     */
    protected static function zuordnung_loeschen_falls_ausbildung_beendet(int $userid): void {
        if (!api::darf_personendaten_geloescht_werden($userid)) {
            return;
        }
        (new zuordnung_retention_service())->loesche_fuer_lernende($userid);
    }
}
