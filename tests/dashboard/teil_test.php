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
 * Tests fuer die Teile des Dashboard-Blocks.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_berufsbildung\dashboard;

use advanced_testcase;

#[\PHPUnit\Framework\Attributes\CoversClass(\local_berufsbildung\dashboard\teil::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_berufsbildung\dashboard\aufgabe::class)]
/**
 * Teile und Aufgaben, die aufsetzende Plugins dem Dashboard-Block liefern.
 *
 * @covers \local_berufsbildung\dashboard\teil
 * @covers \local_berufsbildung\dashboard\aufgabe
 */
final class teil_test extends advanced_testcase {
    public function test_aufgabe_ohne_buendelname_nimmt_die_bezeichnung(): void {
        $aufgabe = new aufgabe(5, 'Arbeitsplatzbericht Montage', 'https://example.org', 'Ausfüllen');

        $this->assertNull($aufgabe->frist);
        $this->assertSame('', $aufgabe->buendel);
        $this->assertSame('Arbeitsplatzbericht Montage', $aufgabe->buendelname);
    }

    public function test_teil_nimmt_nur_aufgaben(): void {
        $this->expectException(\coding_exception::class);

        new teil('test', 'Test', ['keine Aufgabe']);
    }

    public function test_alle_ohne_teile_fuer_eine_person_ohne_rolle(): void {
        $this->resetAfterTest();
        $person = $this->getDataGenerator()->create_user();
        $this->setUser($person);

        $this->assertSame([], teil::alle((int) $person->id));
    }
}
