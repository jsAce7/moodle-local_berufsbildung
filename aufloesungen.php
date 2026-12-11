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
 * Uebersicht der aufgeloesten Lehrvertraege.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_berufsbildung\api;
use local_berufsbildung\output\hilfe_link;
use local_berufsbildung\persistent\aufloesung;

admin_externalpage_setup('local_berufsbildung_aufloesung');

$PAGE->set_url(new moodle_url('/local/berufsbildung/aufloesungen.php'));
$titel = get_string('aufloesung:uebersicht', 'local_berufsbildung');
$PAGE->set_title($titel);
$PAGE->set_heading($titel);
hilfe_link::fuer_seite('berufsbildung-aufloesung');

echo $OUTPUT->header();

echo html_writer::tag('p', get_string('aufloesung:beschreibung', 'local_berufsbildung'));
echo html_writer::div($OUTPUT->single_button(
    new moodle_url('/local/berufsbildung/aufloesung_bearbeiten.php'),
    get_string('aufloesung:neu', 'local_berufsbildung')
), 'mb-3');

$eintraege = aufloesung::get_records([], 'letzter_tag', 'DESC');
if (empty($eintraege)) {
    echo $OUTPUT->notification(get_string('aufloesung:keine', 'local_berufsbildung'), 'info');
    echo $OUTPUT->footer();
    exit;
}

$datum = get_string('strftimedate', 'langconfig');
$table = new html_table();
$table->head = [
    get_string('aufloesung:lernende', 'local_berufsbildung'),
    get_string('aufloesung:letzter_tag', 'local_berufsbildung'),
    get_string('aufloesung:regulaeres_ende', 'local_berufsbildung'),
    get_string('aufloesung:grund', 'local_berufsbildung'),
    get_string('aufloesung:erfasst', 'local_berufsbildung'),
    '',
];

foreach ($eintraege as $eintrag) {
    $lernendeid = (int) $eintrag->get('lernendeid');
    $lernende = core_user::get_user($lernendeid);
    $regulaer = api::get_regulaeres_ausbildungsende($lernendeid);
    $person = (int) $eintrag->get('usermodified') > 0 ? core_user::get_user((int) $eintrag->get('usermodified')) : false;

    $erfasst = userdate((int) $eintrag->get('timemodified'), $datum);
    if ($person !== false) {
        $erfasst .= html_writer::empty_tag('br') . s(fullname($person));
    }
    if ((string) $eintrag->get('quelle') !== '') {
        $erfasst .= html_writer::empty_tag('br') . html_writer::span(
            get_string('aufloesung:quelle', 'local_berufsbildung', get_string('pluginname', (string) $eintrag->get('quelle'))),
            'badge bg-secondary text-white'
        );
    }

    $aktionen = [
        html_writer::link(
            new moodle_url('/local/berufsbildung/aufloesung_bearbeiten.php', ['lernendeid' => $lernendeid]),
            get_string('aufloesung:bearbeiten', 'local_berufsbildung')
        ),
        html_writer::link(
            new moodle_url('/local/berufsbildung/aufloesung_aufheben.php', ['lernendeid' => $lernendeid]),
            get_string('aufloesung:aufheben', 'local_berufsbildung')
        ),
    ];

    $table->data[] = [
        $lernende !== false
            ? html_writer::link(new moodle_url('/user/profile.php', ['id' => $lernendeid]), s(fullname($lernende)))
            : '-',
        userdate((int) $eintrag->get('letzter_tag'), $datum),
        $regulaer !== null ? userdate($regulaer, $datum) : '-',
        $eintrag->get('grund') !== null ? nl2br(s((string) $eintrag->get('grund'))) : '',
        $erfasst,
        implode(' · ', $aktionen),
    ];
}

echo html_writer::table($table);
echo $OUTPUT->footer();
