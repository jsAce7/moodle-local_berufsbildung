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
 * Formular zum Erfassen oder Aendern der Aufloesung eines Lehrvertrags.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\form;

use local_berufsbildung\api;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * customdata: ['lernendeid' => int] - gesetzt beim Aendern, dann ist die
 * Person fest und nicht waehlbar.
 */
class aufloesung_form extends \moodleform {
    /**
     * Baut das Formular auf.
     */
    protected function definition(): void {
        $mform = $this->_form;
        $lernendeid = (int) ($this->_customdata['lernendeid'] ?? 0);

        if ($lernendeid > 0) {
            $mform->addElement('hidden', 'lernendeid', $lernendeid);
            $person = \core_user::get_user($lernendeid);
            $mform->addElement(
                'static',
                'person',
                get_string('aufloesung:lernende', 'local_berufsbildung'),
                $person !== false ? s(fullname($person)) : '-'
            );
        } else {
            $mform->addElement(
                'autocomplete',
                'lernendeid',
                get_string('aufloesung:lernende', 'local_berufsbildung'),
                [],
                ['ajax' => 'core_user/form_user_selector', 'multiple' => false]
            );
            $mform->addRule('lernendeid', null, 'required');
        }
        $mform->setType('lernendeid', PARAM_INT);

        $mform->addElement('date_selector', 'letzter_tag', get_string('aufloesung:letzter_tag', 'local_berufsbildung'));
        $mform->addHelpButton('letzter_tag', 'aufloesung:letzter_tag', 'local_berufsbildung');
        $mform->setDefault('letzter_tag', time());

        $mform->addElement('textarea', 'grund', get_string('aufloesung:grund', 'local_berufsbildung'), ['rows' => 3]);
        $mform->setType('grund', PARAM_RAW);

        $this->add_action_buttons(true, get_string('aufloesung:speichern', 'local_berufsbildung'));
    }

    /**
     * Der letzte Tag muss zwischen Lehrbeginn und regulaerem Lehrende liegen.
     *
     * @param mixed $data
     * @param mixed $files
     * @return array
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        $lernendeid = (int) ($data['lernendeid'] ?? 0);
        if ($lernendeid > 0) {
            $fehler = api::aufloesung_fehler($lernendeid, (int) $data['letzter_tag']);
            if ($fehler !== null) {
                $errors['letzter_tag'] = $fehler;
            }
        }

        return $errors;
    }
}
