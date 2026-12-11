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
 * Tests fuer die Aufloesung des Lehrvertrags.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\service;

use advanced_testcase;
use local_berufsbildung\api;
use local_berufsbildung\persistent\aufbewahrung;
use local_berufsbildung\persistent\aufloesung;

#[\PHPUnit\Framework\Attributes\CoversClass(\local_berufsbildung\service\aufloesung_service::class)]
/**
 * Tests fuer aufloesung_service und die Wirkung auf die API.
 *
 * Jahrgang 2024, Startmonat August, 8 Semester: Semester 3 laeuft vom
 * 1. August 2025 bis 31. Januar 2026. Letzter Tag ist der 20. Oktober 2025.
 *
 * @covers \local_berufsbildung\service\aufloesung_service
 * @covers \local_berufsbildung\api
 */
final class aufloesung_service_test extends advanced_testcase {
    /**
     * Eine lernende Person des Jahrgangs 2024.
     *
     * @return int
     */
    private function lernende(): int {
        $person = $this->getDataGenerator()->get_plugin_generator('local_berufsbildung')->create_lernende([
            'beruf' => 'AU_EFZ',
            'jahrgang' => '2024',
        ]);

        return (int) $person->id;
    }

    /**
     * 00:00 Uhr am letzten Tag.
     *
     * @return int
     */
    private function letzter_tag(): int {
        return mktime(0, 0, 0, 10, 20, 2025);
    }

    /**
     * Letzte Sekunde des letzten Tages.
     *
     * @return int
     */
    private function ende(): int {
        return mktime(0, 0, 0, 10, 21, 2025) - 1;
    }

    public function test_ohne_aufloesung_bleibt_alles_regulaer(): void {
        $this->resetAfterTest();
        $id = $this->lernende();

        $this->assertFalse(api::ist_lehrvertrag_aufgeloest($id));
        $this->assertNull(api::get_aufloesung($id));
        $this->assertSame(api::get_regulaeres_ausbildungsende($id), api::get_ausbildungsende($id));
        $this->assertCount(8, api::get_semester_grenzen($id));
    }

    public function test_aufloesung_zieht_das_lehrende_vor(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $id = $this->lernende();

        api::lehrvertrag_aufloesen($id, $this->letzter_tag() + 9 * HOURSECS, 'Wechsel des Lehrbetriebs', '');

        $this->assertTrue(api::ist_lehrvertrag_aufgeloest($id));
        $this->assertSame($this->ende(), api::get_ausbildungsende($id));
        $this->assertGreaterThan($this->ende(), api::get_regulaeres_ausbildungsende($id));
        $this->assertSame(strtotime('+12 months', $this->ende()), api::get_aufbewahrungsende($id));

        $aufloesung = api::get_aufloesung($id);
        $this->assertSame($this->letzter_tag(), $aufloesung->letzter_tag);
        $this->assertSame($this->ende(), $aufloesung->ende);
        $this->assertSame('Wechsel des Lehrbetriebs', $aufloesung->grund);
    }

    /**
     * Randfall wie beim regulaeren Ende: der letzte Tag gehoert noch zur
     * Lehre, die Sekunde danach nicht mehr.
     */
    public function test_letzter_tag_gilt_noch_der_tag_danach_nicht(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $id = $this->lernende();
        api::lehrvertrag_aufloesen($id, $this->letzter_tag(), null, '');

        $stand = api::get_ausbildungsstand($id, $this->ende());
        $this->assertNotNull($stand);
        $this->assertSame(3, $stand->semester);
        $this->assertSame($this->ende(), $stand->semesterbis);
        $this->assertSame(3, $stand->gesamtsemester);
        $this->assertSame(api::PHASE_LAUFEND, api::get_ausbildungsphase($id, $this->ende()));
        $this->assertFalse(api::ist_ausbildung_beendet($id, $this->ende()));

        $danach = $this->ende() + 1;
        $this->assertNull(api::get_ausbildungsstand($id, $danach));
        $this->assertSame(api::PHASE_BEENDET, api::get_ausbildungsphase($id, $danach));
        $this->assertTrue(api::ist_ausbildung_beendet($id, $danach));
    }

    public function test_frueheres_semester_bleibt_unveraendert(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $id = $this->lernende();
        $vorher = api::get_ausbildungsstand($id, mktime(0, 0, 0, 3, 1, 2025));
        api::lehrvertrag_aufloesen($id, $this->letzter_tag(), null, '');

        $nachher = api::get_ausbildungsstand($id, mktime(0, 0, 0, 3, 1, 2025));
        $this->assertSame(2, $nachher->semester);
        $this->assertSame($vorher->semestervon, $nachher->semestervon);
        $this->assertSame($vorher->semesterbis, $nachher->semesterbis);
    }

    public function test_semestergrenzen_enden_mit_dem_letzten_tag(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $id = $this->lernende();
        $regulaer = api::get_semester_grenzen($id);
        api::lehrvertrag_aufloesen($id, $this->letzter_tag(), null, '');

        $grenzen = api::get_semester_grenzen($id);
        $this->assertSame([1, 2, 3], array_keys($grenzen));
        $this->assertSame($regulaer[2], $grenzen[2]);
        $this->assertSame([$regulaer[3][0], $this->ende()], $grenzen[3]);
    }

    /**
     * Ein letzter Tag am letzten Tag eines Semesters laesst das naechste
     * ganz wegfallen, ohne ein leeres Semester.
     */
    public function test_letzter_tag_am_semesterende(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $id = $this->lernende();
        api::lehrvertrag_aufloesen($id, mktime(0, 0, 0, 7, 31, 2025), null, '');

        $grenzen = api::get_semester_grenzen($id);
        $this->assertSame([1, 2], array_keys($grenzen));
        $this->assertSame(mktime(0, 0, 0, 8, 1, 2025) - 1, $grenzen[2][1]);
        $this->assertNull(api::get_ausbildungsstand($id, mktime(0, 0, 0, 8, 1, 2025)));
    }

    public function test_fehler_vor_beginn_nach_ende_und_ohne_profil(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $id = $this->lernende();

        $this->assertNull(aufloesung_service::fehler($id, $this->letzter_tag()));
        $this->assertSame('aufloesung:fehler_vor_beginn', aufloesung_service::fehler($id, mktime(0, 0, 0, 7, 31, 2024)));
        // Regulaeres Ende: 31. Juli 2028.
        $this->assertSame('aufloesung:fehler_nach_ende', aufloesung_service::fehler($id, mktime(0, 0, 0, 7, 31, 2028)));
        $this->assertNull(aufloesung_service::fehler($id, mktime(0, 0, 0, 7, 30, 2028)));

        $ohneprofil = (int) $this->getDataGenerator()->create_user()->id;
        $this->assertSame('aufloesung:fehler_profil', aufloesung_service::fehler($ohneprofil, $this->letzter_tag()));

        $this->expectException(\moodle_exception::class);
        api::lehrvertrag_aufloesen($id, mktime(0, 0, 0, 7, 31, 2024), null, '');
    }

    public function test_erneut_erfassen_aendert_statt_doppelt_anzulegen(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $id = $this->lernende();
        $sink = $this->redirectEvents();

        api::lehrvertrag_aufloesen($id, $this->letzter_tag(), 'erst', '');
        api::lehrvertrag_aufloesen($id, mktime(0, 0, 0, 11, 30, 2025), '  ', '');

        $this->assertSame(1, aufloesung::count_records(['lernendeid' => $id]));
        $this->assertSame(mktime(0, 0, 0, 11, 30, 2025), api::get_aufloesung($id)->letzter_tag);
        $this->assertNull(api::get_aufloesung($id)->grund);
        $events = array_filter(
            $sink->get_events(),
            static fn ($e): bool => $e instanceof \local_berufsbildung\event\lehrvertrag_aufgeloest
        );
        $this->assertCount(2, $events);
        $this->assertSame($id, (int) reset($events)->relateduserid);
    }

    public function test_aufheben_stellt_das_regulaere_ende_wieder_her(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $id = $this->lernende();
        api::lehrvertrag_aufloesen($id, $this->letzter_tag(), null, '');
        $sink = $this->redirectEvents();

        (new aufloesung_service())->aufheben($id);

        $this->assertFalse(api::ist_lehrvertrag_aufgeloest($id));
        $this->assertSame(api::get_regulaeres_ausbildungsende($id), api::get_ausbildungsende($id));
        $this->assertCount(8, api::get_semester_grenzen($id));
        $this->assertInstanceOf(\local_berufsbildung\event\aufloesung_aufgehoben::class, $sink->get_events()[0]);
    }

    public function test_mitteilung_an_die_verwaltung_nur_mit_quelle(): void {
        $this->resetAfterTest();
        $id = $this->lernende();
        $verwaltung = $this->getDataGenerator()->create_user();
        $managerrolle = (int) $GLOBALS['DB']->get_field('role', 'id', ['shortname' => 'manager']);
        role_assign($managerrolle, (int) $verwaltung->id, \context_system::instance());
        $berufsbildner = $this->getDataGenerator()->create_user();
        $this->setUser($berufsbildner);
        $sink = $this->redirectMessages();

        api::lehrvertrag_aufloesen($id, $this->letzter_tag(), null, '');
        $this->assertCount(0, $sink->get_messages());

        api::lehrvertrag_aufloesen($id, $this->letzter_tag(), null, 'local_bildungsbericht');
        $nachrichten = $sink->get_messages();
        $this->assertCount(1, $nachrichten);
        $this->assertSame((int) $verwaltung->id, (int) $nachrichten[0]->useridto);
        $this->assertSame('lehrvertrag_aufgeloest', $nachrichten[0]->eventtype);
        $this->assertSame('local_bildungsbericht', api::get_aufloesung($id)->quelle);
    }

    /**
     * Die Aufloesung bleibt, bis die Frist auch ab dem regulaeren Ende
     * abgelaufen waere - die aufsetzenden Plugins loeschen in eigenen Laeufen.
     */
    public function test_bereinigen_erst_nach_der_regulaeren_frist(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $id = $this->lernende();
        api::lehrvertrag_aufloesen($id, $this->letzter_tag(), null, '');
        $service = new aufloesung_service();
        $regulaer = (int) api::get_regulaeres_ausbildungsende($id);

        $this->assertSame(0, $service->bereinigen(strtotime('+13 months', $this->ende())));
        $this->assertTrue(api::ist_lehrvertrag_aufgeloest($id));

        (new aufbewahrung(0, (object) [
            'lernendeid' => $id,
            'grund' => 'Verfahren',
            'gueltig_von' => $regulaer,
            'gueltig_bis' => null,
        ]))->create();
        $this->assertSame(0, $service->bereinigen(strtotime('+13 months', $regulaer)));

        aufbewahrung::get_record(['lernendeid' => $id])->delete();
        $this->assertSame(1, $service->bereinigen(strtotime('+13 months', $regulaer)));
        $this->assertFalse(api::ist_lehrvertrag_aufgeloest($id));
    }

    public function test_kontoloeschung_entfernt_die_aufloesung(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $id = $this->lernende();
        api::lehrvertrag_aufloesen($id, $this->letzter_tag(), 'Grund', '');

        delete_user(\core_user::get_user($id));

        $this->assertSame(0, aufloesung::count_records(['lernendeid' => $id]));
    }
}
