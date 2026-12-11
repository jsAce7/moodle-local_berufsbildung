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
 * Aufloesung eines Lehrvertrags erfassen oder aendern.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_berufsbildung\api;
use local_berufsbildung\form\aufloesung_form;
use local_berufsbildung\output\hilfe_link;
use local_berufsbildung\service\aufloesung_service;

admin_externalpage_setup('local_berufsbildung_aufloesung');

// Gesetzt beim Aendern einer bestehenden Aufloesung.
$lernendeid = optional_param('lernendeid', 0, PARAM_INT);
$bestehend = $lernendeid > 0 ? api::get_aufloesung($lernendeid) : null;
if ($lernendeid > 0 && $bestehend === null) {
    $lernendeid = 0;
}

$PAGE->set_url(new moodle_url('/local/berufsbildung/aufloesung_bearbeiten.php', ['lernendeid' => $lernendeid]));
$titel = $bestehend !== null
    ? get_string('aufloesung:bearbeiten', 'local_berufsbildung')
    : get_string('aufloesung:neu', 'local_berufsbildung');
$PAGE->set_title($titel);
$PAGE->set_heading($titel);
hilfe_link::fuer_seite('berufsbildung-aufloesung');
$PAGE->navbar->add(
    get_string('aufloesung:uebersicht', 'local_berufsbildung'),
    new moodle_url('/local/berufsbildung/aufloesungen.php')
);
$PAGE->navbar->add($titel);

$returnurl = new moodle_url('/local/berufsbildung/aufloesungen.php');
$form = new aufloesung_form($PAGE->url, ['lernendeid' => $lernendeid]);

if ($form->is_cancelled()) {
    redirect($returnurl);
}

if (!$form->is_submitted() && $bestehend !== null) {
    $form->set_data((object) [
        'lernendeid' => $lernendeid,
        'letzter_tag' => $bestehend->letzter_tag,
        'grund' => $bestehend->grund,
    ]);
}

if ($data = $form->get_data()) {
    // Eine Aenderung durch die Verwaltung gilt als ihre eigene Erfassung.
    (new aufloesung_service())->erfassen((int) $data->lernendeid, (int) $data->letzter_tag, (string) $data->grund);
    redirect(
        $returnurl,
        get_string('aufloesung:gespeichert', 'local_berufsbildung'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

echo $OUTPUT->header();
echo $OUTPUT->notification(get_string('aufloesung:hinweis_folgen', 'local_berufsbildung'), 'info');
$form->display();
echo $OUTPUT->footer();
