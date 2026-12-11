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
 * Hebt eine irrtuemlich erfasste Aufloesung eines Lehrvertrags auf.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_berufsbildung\api;
use local_berufsbildung\output\hilfe_link;
use local_berufsbildung\service\aufloesung_service;

admin_externalpage_setup('local_berufsbildung_aufloesung');

$lernendeid = required_param('lernendeid', PARAM_INT);
$bestaetigt = optional_param('bestaetigt', 0, PARAM_BOOL);

$PAGE->set_url(new moodle_url('/local/berufsbildung/aufloesung_aufheben.php', ['lernendeid' => $lernendeid]));
$titel = get_string('aufloesung:aufheben', 'local_berufsbildung');
$PAGE->set_title($titel);
$PAGE->set_heading($titel);
hilfe_link::fuer_seite('berufsbildung-aufloesung');

$returnurl = new moodle_url('/local/berufsbildung/aufloesungen.php');
$bestehend = api::get_aufloesung($lernendeid);
if ($bestehend === null) {
    redirect($returnurl);
}

if ($bestaetigt && confirm_sesskey()) {
    (new aufloesung_service())->aufheben($lernendeid);
    redirect(
        $returnurl,
        get_string('aufloesung:aufgehoben', 'local_berufsbildung'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

$person = core_user::get_user($lernendeid);
$regulaer = api::get_regulaeres_ausbildungsende($lernendeid);
$datum = get_string('strftimedate', 'langconfig');

echo $OUTPUT->header();
echo $OUTPUT->confirm(
    get_string('aufloesung:aufheben_frage', 'local_berufsbildung', (object) [
        'name' => $person !== false ? fullname($person) : '-',
        'letzter_tag' => userdate($bestehend->letzter_tag, $datum),
        'regulaer' => $regulaer !== null ? userdate($regulaer, $datum) : '-',
    ]),
    new moodle_url($PAGE->url, ['bestaetigt' => 1, 'sesskey' => sesskey()]),
    $returnurl
);
echo $OUTPUT->footer();
