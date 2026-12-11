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
 * Nachrichtentypen.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$messageproviders = [
    // Eine Versetzungsplan-Lieferung wartet auf Freigabe, siehe
    // versetzungsplan\import_service. Standardmaessig auch per E-Mail: das
    // Skript liefert unbeaufsichtigt, ohne Meldung bliebe der Plan liegen.
    'versetzungsplan_freigabe' => [
        'capability' => 'local/berufsbildung:approveplan',
        'defaults' => [
            'popup' => MESSAGE_PERMITTED + MESSAGE_DEFAULT_ENABLED,
            'email' => MESSAGE_PERMITTED + MESSAGE_DEFAULT_ENABLED,
        ],
    ],
    // Der Versetzungsplan wurde laenger nicht mehr erfolgreich importiert,
    // siehe versetzungsplan\alterung_service. Nur an Site-Admins, und nur
    // wenn versetzungsplan_alterung_meldung eingeschaltet ist.
    'versetzungsplan_alterung' => [
        'capability' => 'moodle/site:config',
        'defaults' => [
            'popup' => MESSAGE_PERMITTED + MESSAGE_DEFAULT_ENABLED,
            'email' => MESSAGE_PERMITTED + MESSAGE_DEFAULT_ENABLED,
        ],
    ],
    // Eine zustaendige Person hat die Aufloesung eines Lehrvertrags
    // erfasst (etwa aus dem Probezeitbericht), siehe
    // service\aufloesung_service. An die Verwaltung, damit sie Profil,
    // Zuordnungen und globale Gruppen nachfuehren kann.
    'lehrvertrag_aufgeloest' => [
        'capability' => 'local/berufsbildung:manageaufloesung',
        'defaults' => [
            'popup' => MESSAGE_PERMITTED + MESSAGE_DEFAULT_ENABLED,
            'email' => MESSAGE_PERMITTED + MESSAGE_DEFAULT_ENABLED,
        ],
    ],
];
