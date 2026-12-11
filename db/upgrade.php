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
 * Upgrade steps.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade function.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_local_berufsbildung_upgrade($oldversion) {
    global $DB;

    $dbman = $DB->get_manager();

    if ($oldversion < 2026082801) {
        // Define table local_berufsbildung_zuordnung to be created.
        $table = new xmldb_table('local_berufsbildung_zuordnung');

        // Adding fields to table local_berufsbildung_zuordnung.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('berufsbildnerid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('lernendeid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('beruf', XMLDB_TYPE_CHAR, '50', null, XMLDB_NOTNULL, null, null);
        $table->add_field('rolle', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'hauptverantwortlich');
        $table->add_field('gueltig_von', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('gueltig_bis', XMLDB_TYPE_INTEGER, '10', null, null, null, null);

        // Adding keys to table local_berufsbildung_zuordnung.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        $table->add_key(
            'bb_lernende_gueltigvon',
            XMLDB_KEY_UNIQUE,
            ['berufsbildnerid', 'lernendeid', 'gueltig_von']
        );

        // Adding indexes to table local_berufsbildung_zuordnung.
        $table->add_index('lernendeid_gueltigbis', XMLDB_INDEX_NOTUNIQUE, ['lernendeid', 'gueltig_bis']);
        $table->add_index('berufsbildnerid_gueltigbis', XMLDB_INDEX_NOTUNIQUE, ['berufsbildnerid', 'gueltig_bis']);

        // Conditionally launch create table for local_berufsbildung_zuordnung.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Berufsbildung savepoint reached.
        upgrade_plugin_savepoint(true, 2026082801, 'local', 'berufsbildung');
    }

    if ($oldversion < 2026082802) {
        // Rolle 'berufsbildner' nachziehen fuer Installationen, die vor
        // db/install.php entstanden sind - siehe xmldb_local_berufsbildung_install().
        if (!$DB->record_exists('role', ['shortname' => 'berufsbildner'])) {
            $roleid = create_role(
                get_string('role:berufsbildner', 'local_berufsbildung'),
                'berufsbildner',
                get_string('role:berufsbildner_desc', 'local_berufsbildung')
            );
            set_role_contextlevels($roleid, [CONTEXT_USER]);
        }

        // Berufsbildung savepoint reached.
        upgrade_plugin_savepoint(true, 2026082802, 'local', 'berufsbildung');
    }

    if ($oldversion < 2026082902) {
        // Define table local_berufsbildung_kohorten_link to be created.
        $table = new xmldb_table('local_berufsbildung_kohorten_link');

        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('cohortid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('berufsbildnerid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('rolle', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'hauptverantwortlich');
        $table->add_field('beruf', XMLDB_TYPE_CHAR, '50', null, XMLDB_NOTNULL, null, null);
        $table->add_field('aktiv', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        $table->add_key('cohort_bb_rolle', XMLDB_KEY_UNIQUE, ['cohortid', 'berufsbildnerid', 'rolle']);

        $table->add_index('aktiv', XMLDB_INDEX_NOTUNIQUE, ['aktiv']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Define field kohorten_link_id to be added to local_berufsbildung_zuordnung.
        $table = new xmldb_table('local_berufsbildung_zuordnung');
        $field = new xmldb_field(
            'kohorten_link_id',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            null,
            null,
            null,
            'gueltig_bis'
        );

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $key = new xmldb_key(
            'kohortenlinkid',
            XMLDB_KEY_FOREIGN,
            ['kohorten_link_id'],
            'local_berufsbildung_kohorten_link',
            ['id']
        );
        $dbman->add_key($table, $key);

        // Berufsbildung savepoint reached.
        upgrade_plugin_savepoint(true, 2026082902, 'local', 'berufsbildung');
    }

    if ($oldversion < 2026083000) {
        // Define table local_berufsbildung_block to be created.
        $table = new xmldb_table('local_berufsbildung_block');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('nummer', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null);
        $table->add_field('name', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('ist_betrieb', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('aktiv', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        $table->add_key('nummer', XMLDB_KEY_UNIQUE, ['nummer']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Define table local_berufsbildung_block_hk to be created.
        $table = new xmldb_table('local_berufsbildung_block_hk');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('blockid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('competencyid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('intensitaet', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'schwerpunkt');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        $table->add_key('blockid', XMLDB_KEY_FOREIGN, ['blockid'], 'local_berufsbildung_block', ['id']);
        $table->add_key('block_competency', XMLDB_KEY_UNIQUE, ['blockid', 'competencyid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Define table local_berufsbildung_plan_import to be created.
        $table = new xmldb_table('local_berufsbildung_plan_import');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('quelle', XMLDB_TYPE_CHAR, '50', null, XMLDB_NOTNULL, null, null);
        $table->add_field('daten_hash', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, null);
        $table->add_field('zeitpunkt', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('ausgefuehrt_von', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('zeilen_gelesen', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('personen_verarbeitet', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('zeilen_ausserhalb_geltungsbereich', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('einsaetze_erzeugt', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'ok');
        $table->add_field('protokoll', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        $table->add_key('ausgefuehrtvon', XMLDB_KEY_FOREIGN, ['ausgefuehrt_von'], 'user', ['id']);
        $table->add_index('status_zeitpunkt', XMLDB_INDEX_NOTUNIQUE, ['status', 'zeitpunkt']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Define table local_berufsbildung_einsatz to be created.
        $table = new xmldb_table('local_berufsbildung_einsatz');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('blockid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('von', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('bis', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('kw_von', XMLDB_TYPE_CHAR, '8', null, XMLDB_NOTNULL, null, null);
        $table->add_field('kw_bis', XMLDB_TYPE_CHAR, '8', null, XMLDB_NOTNULL, null, null);
        $table->add_field('importid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        $table->add_key('blockid', XMLDB_KEY_FOREIGN, ['blockid'], 'local_berufsbildung_block', ['id']);
        $table->add_key('importid', XMLDB_KEY_FOREIGN, ['importid'], 'local_berufsbildung_plan_import', ['id']);
        $table->add_index('userid_von', XMLDB_INDEX_NOTUNIQUE, ['userid', 'von']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Berufsbildung savepoint reached.
        upgrade_plugin_savepoint(true, 2026083000, 'local', 'berufsbildung');
    }

    if ($oldversion < 2026083002) {
        // Define table local_berufsbildung_aufbewahrung to be created.
        $table = new xmldb_table('local_berufsbildung_aufbewahrung');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('lernendeid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('grund', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
        $table->add_field('gueltig_von', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('gueltig_bis', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        $table->add_index('lernendeid_gueltigbis', XMLDB_INDEX_NOTUNIQUE, ['lernendeid', 'gueltig_bis']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Berufsbildung savepoint reached.
        upgrade_plugin_savepoint(true, 2026083002, 'local', 'berufsbildung');
    }

    if ($oldversion < 2026083003) {
        // Beruf-Feld verbreitern: reale Profilfelder enthalten oft die
        // ausgeschriebene Berufsbezeichnung (z.B. "Automatiker/in EFZ")
        // statt eines Kurzcodes - 50 Zeichen waren dafuer zu knapp.
        $table = new xmldb_table('local_berufsbildung_zuordnung');
        $field = new xmldb_field('beruf', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        if ($dbman->field_exists($table, $field)) {
            $dbman->change_field_precision($table, $field);
        }

        $table = new xmldb_table('local_berufsbildung_kohorten_link');
        $field = new xmldb_field('beruf', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        if ($dbman->field_exists($table, $field)) {
            $dbman->change_field_precision($table, $field);
        }

        // Berufsbildung savepoint reached.
        upgrade_plugin_savepoint(true, 2026083003, 'local', 'berufsbildung');
    }

    if ($oldversion < 2026083100) {
        $table = new xmldb_table('local_berufsbildung_zuordnung');
        $oldindex = new xmldb_index('bb_lernende_gueltigvon', XMLDB_INDEX_UNIQUE, ['berufsbildnerid', 'lernendeid', 'gueltig_von']);
        if ($dbman->index_exists($table, $oldindex)) {
            $dbman->drop_index($table, $oldindex);
        }
        $newindex = new xmldb_index(
            'bb_lernende_rolle_gueltigvon',
            XMLDB_INDEX_UNIQUE,
            ['berufsbildnerid', 'lernendeid', 'rolle', 'gueltig_von']
        );
        if (!$dbman->index_exists($table, $newindex)) {
            $dbman->add_index($table, $newindex);
        }

        upgrade_plugin_savepoint(true, 2026083100, 'local', 'berufsbildung');
    }

    // Repariert Installationen, die 2026083100 mit der historischen
    // KEY-API ausgefuehrt haben; UNIQUE-Keys sind in Moodle Indizes.
    if ($oldversion < 2026083102) {
        $table = new xmldb_table('local_berufsbildung_zuordnung');
        $oldindex = new xmldb_index('bb_lernende_gueltigvon', XMLDB_INDEX_UNIQUE, ['berufsbildnerid', 'lernendeid', 'gueltig_von']);
        if ($dbman->index_exists($table, $oldindex)) {
            $dbman->drop_index($table, $oldindex);
        }
        $newindex = new xmldb_index('bb_lernende_rolle_gueltigvon', XMLDB_INDEX_UNIQUE, [
            'berufsbildnerid', 'lernendeid', 'rolle', 'gueltig_von',
        ]);
        if (!$dbman->index_exists($table, $newindex)) {
            $dbman->add_index($table, $newindex);
        }

        upgrade_plugin_savepoint(true, 2026083102, 'local', 'berufsbildung');
    }

    if ($oldversion < 2026083115) {
        // Blocknummern sind berufsspezifisch (ausser bei berufsuebergreifenden
        // Bloecken wie Schule/ueK/Ferien/Militaer, dort bleibt beruf leer) -
        // steuert die Rahmen-Filterung bei der LK-Zuordnung.
        $table = new xmldb_table('local_berufsbildung_block');
        $field = new xmldb_field('beruf', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null, 'name');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026083115, 'local', 'berufsbildung');
    }

    if ($oldversion < 2026083116) {
        // Die Tabelle local_berufsbildung_block_hk speichert eigentlich die einzelnen
        // Leistungskriterien (LK) je Block - unterste Ebene des Rahmens
        // (Handlungskompetenzbereich -> Handlungskompetenz ->
        // Leistungskriterium), nicht die Handlungskompetenzen selbst. Siehe
        // luecken_analyse.php, wo genau diese Unterscheidung fuer die
        // Lueckenanalyse gebraucht wird. Der Tabellenname war irrefuehrend,
        // deshalb Umbenennung. Guard, weil ein frischer Install ueber
        // db/install.xml die Tabelle bereits korrekt benannt anlegt und
        // diese Tabelle dann gar nie existiert.
        $altetabelle = new xmldb_table('local_berufsbildung_block_hk');
        if ($dbman->table_exists($altetabelle)) {
            $dbman->rename_table($altetabelle, 'local_berufsbildung_block_lk');
        }

        upgrade_plugin_savepoint(true, 2026083116, 'local', 'berufsbildung');
    }

    if ($oldversion < 2026090902) {
        // Systemweite Planungsrolle nachziehen - siehe
        // xmldb_local_berufsbildung_install(). Sie oeffnet die
        // Blockverwaltung fuer Berufsbildner/innen; zugewiesen wird sie vom
        // role_sync_service an jede Person mit laufender Zuordnung.
        if (!$DB->record_exists('role', ['shortname' => 'berufsbildung_planung'])) {
            $roleid = create_role(
                get_string('role:planung', 'local_berufsbildung'),
                'berufsbildung_planung',
                get_string('role:planung_desc', 'local_berufsbildung')
            );
            set_role_contextlevels($roleid, [CONTEXT_SYSTEM]);
            assign_capability(
                'local/berufsbildung:manageblocks',
                CAP_ALLOW,
                $roleid,
                context_system::instance()->id,
                true
            );
        }

        // Berufsbildung savepoint reached.
        upgrade_plugin_savepoint(true, 2026090902, 'local', 'berufsbildung');
    }

    if ($oldversion < 2026091400) {
        // Beide Rollen in die Allow-Matrizen nachtragen - siehe
        // xmldb_local_berufsbildung_install(). create_role() legt dort
        // nichts an, deshalb konnte bisher nur eine Administratorin die
        // Planungsrolle von Hand vergeben, obwohl die README das der
        // Ausbildungsleitung zuschreibt.
        (new \local_berufsbildung\service\role_matrix_service())->synchronisiere();

        // Berufsbildung savepoint reached.
        upgrade_plugin_savepoint(true, 2026091400, 'local', 'berufsbildung');
    }

    if ($oldversion < 2026091710) {
        // Optionale Anzeigeverknuepfung: Der Block verweist auf einen
        // bestehenden Moodle-Kurs, ohne dessen Einschreibungen, Rollen oder
        // Inhalte zu verwalten.
        $table = new xmldb_table('local_berufsbildung_block');
        $field = new xmldb_field('courseid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'aktiv');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $index = new xmldb_index('courseid', XMLDB_INDEX_NOTUNIQUE, ['courseid']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        upgrade_plugin_savepoint(true, 2026091710, 'local', 'berufsbildung');
    }

    if ($oldversion < 2026092004) {
        $table = new xmldb_table('local_berufsbildung_teilnahmeprofil');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('art', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'lehre');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        $table->add_index('userid', XMLDB_INDEX_UNIQUE, ['userid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        upgrade_plugin_savepoint(true, 2026092004, 'local', 'berufsbildung');
    }

    if ($oldversion < 2026092702) {
        // Logo und Akzentfarbe gelten jetzt fuer alle PDF-Dokumente der
        // Berufsbildung und liegen hier statt in local_uekkn und
        // local_bildungsbericht.
        \local_berufsbildung\pdf\gestaltung::uebernehme_bisherige_einstellungen();
        upgrade_plugin_savepoint(true, 2026092702, 'local', 'berufsbildung');
    }

    if ($oldversion < 2026100500) {
        // Rolle fuer die Leitung Berufsbildung - siehe
        // xmldb_local_berufsbildung_lege_leitungsrolle_an(). Die Matrix nur
        // fuer sie nachtragen: eine von Hand entfernte Erlaubnis der beiden
        // anderen Rollen soll nicht zurueckkommen.
        require_once(__DIR__ . '/install.php');
        xmldb_local_berufsbildung_lege_leitungsrolle_an();
        (new \local_berufsbildung\service\role_matrix_service())->synchronisiere(['berufsbildung_leitung']);

        upgrade_plugin_savepoint(true, 2026100500, 'local', 'berufsbildung');
    }

    if ($oldversion < 2026100602) {
        // Die Intensitaet einer Kompetenzabdeckung ("Schwerpunkt" /
        // "teilweise") wurde gespeichert, aber nirgends ausgewertet - weder
        // in Lueckenanalyse und Raster noch ueber die API. Ohne Wirkung war
        // sie nur eine Entscheidung mehr bei jeder Zuordnung.
        $table = new xmldb_table('local_berufsbildung_block_lk');
        $field = new xmldb_field('intensitaet');
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026100602, 'local', 'berufsbildung');
    }

    if ($oldversion < 2026100801) {
        // Statt einer ausgeschlossenen Kohorte ("ohne Lerndokumentation")
        // werden jetzt die Kohorten zugewiesen, deren Mitglieder eine
        // Lerndokumentation fuehren. Die alte Auswahl laesst sich nicht
        // umkehren, weil das Gegenteil einer Kohorte keine Kohorte ist;
        // sie entfaellt, und ohne neue Auswahl fuehren alle eine.
        unset_config('kohorte_ohne_lerndokumentation', 'local_berufsbildung');

        upgrade_plugin_savepoint(true, 2026100801, 'local', 'berufsbildung');
    }

    if ($oldversion < 2026102700) {
        // Die Faelligkeitstermine verlassen die Zeitleiste des Dashboards:
        // Sie zeigt nur Aktivitaetsnamen und liess die Titel leer. Ohne
        // timesort findet sie sie nicht mehr, siehe termin_service::termin().
        $DB->set_field('event', 'timesort', null, ['component' => 'local_berufsbildung']);

        upgrade_plugin_savepoint(true, 2026102700, 'local', 'berufsbildung');
    }

    if ($oldversion < 2026110300) {
        // Eine Lieferung mit deutlichem Rueckgang wird nicht mehr
        // abgewiesen, sondern bis zur Freigabe durch die Administration
        // zurueckgehalten - samt der Lieferung selbst, damit sie sich ohne
        // erneutes Senden uebernehmen laesst.
        $table = new xmldb_table('local_berufsbildung_plan_import');

        $field = new xmldb_field('csvdaten', XMLDB_TYPE_TEXT, null, null, null, null, null, 'protokoll');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('entschieden_von', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'csvdaten');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('entschieden_am', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'entschieden_von');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $key = new xmldb_key('entschiedenvon', XMLDB_KEY_FOREIGN, ['entschieden_von'], 'user', ['id']);
        $dbman->add_key($table, $key);

        upgrade_plugin_savepoint(true, 2026110300, 'local', 'berufsbildung');
    }

    if ($oldversion < 2026110302) {
        // Je Importlauf festhalten, welche Einsaetze neu dazukamen oder
        // ersetzt wurden - bisher sah man das nur vor einer Freigabe.
        $table = new xmldb_table('local_berufsbildung_einsatz_aenderung');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('importid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('art', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('block', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null);
        $table->add_field('kw_von', XMLDB_TYPE_CHAR, '8', null, XMLDB_NOTNULL, null, null);
        $table->add_field('kw_bis', XMLDB_TYPE_CHAR, '8', null, XMLDB_NOTNULL, null, null);
        $table->add_field('von', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        $table->add_key('importid', XMLDB_KEY_FOREIGN, ['importid'], 'local_berufsbildung_plan_import', ['id']);
        $table->add_key('userid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026110302, 'local', 'berufsbildung');
    }

    if ($oldversion < 2026111500) {
        // Fachvorgesetzte je Abteilung - sie schreiben die
        // Arbeitsplatzberichte (local_bildungsbericht). Ihre Zustaendigkeit
        // kommt aus Block und Einsatz, nicht aus der Zuordnung.
        $table = new xmldb_table('local_berufsbildung_block_fv');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('blockid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        $table->add_key('blockid', XMLDB_KEY_FOREIGN, ['blockid'], 'local_berufsbildung_block', ['id']);
        $table->add_key('userid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $table->add_key('block_user', XMLDB_KEY_UNIQUE, ['blockid', 'userid']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        require_once(__DIR__ . '/install.php');
        xmldb_local_berufsbildung_lege_fachvorgesetztenrolle_an();
        (new \local_berufsbildung\service\role_matrix_service())->synchronisiere(['berufsbildung_fachvorgesetzt']);

        upgrade_plugin_savepoint(true, 2026111500, 'local', 'berufsbildung');
    }

    if ($oldversion < 2026111700) {
        // Eine unveraenderte Lieferung bestaetigt den letzten erfolgreichen
        // Import, statt spurlos zu verschwinden. Sonst haelt der
        // Alterungshinweis einen gleichbleibenden Plan fuer ein
        // ausgefallenes Skript.
        $table = new xmldb_table('local_berufsbildung_plan_import');
        $field = new xmldb_field('zuletzt_bestaetigt', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'entschieden_am');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Die Sperre gegen wiederholte Meldungen merkt sich neu den Stand
        // "Import:Zeitpunkt" statt nur den Import. Ein bereits gemeldeter
        // Import soll nach dem Upgrade nicht noch einmal gemeldet werden.
        $gemeldet = (int) get_config('local_berufsbildung', 'alterung_gemeldet_importid');
        if ($gemeldet > 0) {
            $zeitpunkt = $DB->get_field('local_berufsbildung_plan_import', 'zeitpunkt', ['id' => $gemeldet]);
            if ($zeitpunkt !== false) {
                set_config('alterung_gemeldet', $gemeldet . ':' . (int) $zeitpunkt, 'local_berufsbildung');
            }
        }
        unset_config('alterung_gemeldet_importid', 'local_berufsbildung');

        upgrade_plugin_savepoint(true, 2026111700, 'local', 'berufsbildung');
    }

    if ($oldversion < 2026112300) {
        // Die Rollenbeschreibungen stimmten nicht mehr: Leitungs- und
        // Fachvorgesetztenrolle sagten, sie trugen keine Capabilities, obwohl
        // das Basis-Plugin die gemeldeten Capabilities selbst vergibt; die
        // Berufsbildnerrolle verschwieg, dass sie nach dem Ende der Zuordnung
        // bleibt, die Planungsrolle die Rechte der aufsetzenden Plugins.
        // create_role() hat den Text bei der Installation in die Datenbank
        // kopiert; ersetzt wird er nur, solange er noch dem alten Wortlaut
        // entspricht - eine von Hand angepasste Beschreibung bleibt.
        $bisher = [
            'berufsbildner' => [
                'Zugewiesen im Nutzerkontext einer lernenden Person, sobald eine Zuordnung besteht. '
                    . 'Traegt selbst keine Capabilities - die vergeben die aufsetzenden Plugins.',
                'Assigned in a trainee\'s user context once an assignment exists. Carries no capabilities '
                    . 'of its own - those come from the plugins built on top.',
            ],
            'berufsbildung_planung' => [
                'Systemweite Rolle für die Pflege der Ausbildungsblöcke und ihrer Kompetenzabdeckung. Wird '
                    . 'automatisch jeder Person zugewiesen, die mindestens eine laufende Zuordnung als '
                    . 'Berufsbildner/in hat, und wieder entzogen, sobald die letzte davon beendet ist. Bewusst '
                    . 'getrennt von der Rolle "Berufsbildner/in": diese hängt am Nutzerkontext der einzelnen '
                    . 'lernenden Person, bleibt für die stichtagsgeprüfte Einsicht auch nach dem Ende bestehen '
                    . 'und darf keine systemweiten Rechte tragen.',
                'Site-wide role for maintaining the training blocks and their competency coverage. Assigned '
                    . 'automatically to every person who has at least one current assignment as a trainer, and '
                    . 'withdrawn again as soon as the last of them has ended. Deliberately separate from the '
                    . '"Trainer" role: that one hangs off an individual trainee\'s user context, stays in place '
                    . 'after the assignment ends so historical access can still be checked against a reference '
                    . 'date, and must not carry site-wide rights.',
            ],
            'berufsbildung_leitung' => [
                'Systemweite Rolle für die Leitung der Berufsbildung, etwa für Übersichten über alle Lernenden '
                    . 'eines Jahrgangs. Trägt selbst keine Capabilities - die vergeben die aufsetzenden Plugins. '
                    . 'Wird nie automatisch zugewiesen, sondern von Hand als globale Rolle.',
                'Site-wide role for the management of vocational training, for example for overviews of all '
                    . 'trainees of one year. Carries no capabilities of its own - those come from the plugins '
                    . 'built on top. Never assigned automatically, only by hand as a system role.',
            ],
            'berufsbildung_fachvorgesetzt' => [
                'Systemweite Rolle für die Fachvorgesetzten der Abteilungen. Wird automatisch jeder Person '
                    . 'zugewiesen, die bei mindestens einem Ausbildungsblock als fachvorgesetzt eingetragen ist, '
                    . 'und wieder entzogen, sobald sie es bei keinem mehr ist. Trägt selbst keine Capabilities - '
                    . 'die vergeben die aufsetzenden Plugins. Öffnet nur, was die Abteilung der Person betrifft, '
                    . 'nie die Berichte der Berufsbildner/innen.',
                'Site-wide role for the supervisors of the departments. Assigned automatically to every person '
                    . 'entered as department supervisor on at least one training block, and withdrawn again once '
                    . 'they are no longer entered on any. Carries no capabilities of its own - those come from the '
                    . 'plugins built on top. Only opens what concerns the person\'s department, never the '
                    . 'trainers\' reports.',
            ],
        ];
        $neu = [
            'berufsbildner' => get_string('role:berufsbildner_desc', 'local_berufsbildung'),
            'berufsbildung_planung' => get_string('role:planung_desc', 'local_berufsbildung'),
            'berufsbildung_leitung' => get_string('role:leitung_desc', 'local_berufsbildung'),
            'berufsbildung_fachvorgesetzt' => get_string('role:fachvorgesetzt_desc', 'local_berufsbildung'),
        ];
        foreach ($bisher as $shortname => $alttexte) {
            $rolle = $DB->get_record('role', ['shortname' => $shortname], 'id, description');
            if ($rolle && in_array(trim((string) $rolle->description), $alttexte, true)) {
                $DB->set_field('role', 'description', $neu[$shortname], ['id' => $rolle->id]);
            }
        }

        upgrade_plugin_savepoint(true, 2026112300, 'local', 'berufsbildung');
    }

    if ($oldversion < 2026113000) {
        // Der Einsatz merkt sich die Blocknummer aus der Versetzungsplan-Zelle.
        // Werden in Moodle Nummern getauscht oder korrigiert, wandert er zum
        // Block, der die Nummer jetzt traegt (service\block_nummer_service),
        // ohne auf die naechste Lieferung zu warten.
        $table = new xmldb_table('local_berufsbildung_einsatz');
        $field = new xmldb_field('blocknummer', XMLDB_TYPE_CHAR, '20', null, null, null, null, 'blockid');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $index = new xmldb_index('blocknummer', XMLDB_INDEX_NOTUNIQUE, ['blocknummer']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Die Zelle der bisherigen Einsaetze ist nicht gespeichert. Die beste
        // Annahme ist die heutige Nummer ihres Blocks; die naechste Lieferung
        // schreibt fuer ihren Zeitraum ohnehin die gelieferte.
        $DB->execute(
            'UPDATE {local_berufsbildung_einsatz}
                SET blocknummer = (SELECT b.nummer
                                     FROM {local_berufsbildung_block} b
                                    WHERE b.id = {local_berufsbildung_einsatz}.blockid)
              WHERE blocknummer IS NULL'
        );

        upgrade_plugin_savepoint(true, 2026113000, 'local', 'berufsbildung');
    }

    if ($oldversion < 2026121100) {
        // Vorzeitige Aufloesung des Lehrvertrags: die Lehre endet mit dem
        // letzten Tag des Lehrverhaeltnisses (api::get_ausbildungsende()).
        $table = new xmldb_table('local_berufsbildung_aufloesung');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('lernendeid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('letzter_tag', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('grund', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('quelle', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, null);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        $table->add_key('lernendeid', XMLDB_KEY_FOREIGN_UNIQUE, ['lernendeid'], 'user', ['id']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026121100, 'local', 'berufsbildung');
    }

    return true;
}
