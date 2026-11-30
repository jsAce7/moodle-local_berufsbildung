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
 * Tests fuer block_nummer_service.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\service;

use advanced_testcase;
use local_berufsbildung\persistent\block;
use local_berufsbildung\persistent\einsatz;

#[\PHPUnit\Framework\Attributes\CoversClass(\local_berufsbildung\service\block_nummer_service::class)]
/**
 * Tests fuer block_nummer_service.
 *
 * @covers \local_berufsbildung\service\block_nummer_service
 */
final class block_nummer_service_test extends advanced_testcase {
    /**
     * Legt einen Block an.
     *
     * @param string $nummer
     * @param string $name
     * @return block
     */
    private function block(string $nummer, string $name): block {
        $block = new block(0, (object) ['nummer' => $nummer, 'name' => $name, 'ist_betrieb' => true, 'aktiv' => true]);
        $block->create();

        return $block;
    }

    /**
     * Legt einen Einsatz an, wie ihn der Import schreibt.
     *
     * @param block $block
     * @param string|null $blocknummer Nummer aus der Plan-Zelle
     * @param int $von
     * @return einsatz
     */
    private function einsatz(block $block, ?string $blocknummer, int $von): einsatz {
        $lernende = $this->getDataGenerator()->create_user();

        return $this->getDataGenerator()->get_plugin_generator('local_berufsbildung')->create_einsatz([
            'userid' => (int) $lernende->id,
            'blockid' => (int) $block->get('id'),
            'blocknummer' => $blocknummer,
            'von' => $von,
            'bis' => $von + WEEKSECS - 1,
        ]);
    }

    /**
     * Block-ID eines Einsatzes, frisch aus der Datenbank.
     *
     * @param einsatz $einsatz
     * @return int
     */
    private function blockid(einsatz $einsatz): int {
        return (int) (new einsatz((int) $einsatz->get('id')))->get('blockid');
    }

    /**
     * Normalfall: zwei Bloecke tauschen ihre Nummern ueber eine
     * Zwischennummer. Danach gehoeren die Einsaetze zum Block mit ihrer
     * Nummer - vergangene wie geplante.
     */
    public function test_tausch_verschiebt_vergangene_und_geplante_einsaetze(): void {
        $this->resetAfterTest();

        $montage = $this->block('4', 'Montage');
        $lager = $this->block('5', 'Lager');
        $vergangen = $this->einsatz($montage, '4', strtotime('-1 year'));
        $geplant = $this->einsatz($montage, '4', strtotime('+1 year'));
        $imlager = $this->einsatz($lager, '5', strtotime('+1 year'));

        $montage->set('nummer', 'tausch');
        $montage->update();
        // Mitten im Tausch traegt kein Block die 4: die Einsaetze bleiben, wo sie sind.
        $this->assertSame((int) $montage->get('id'), $this->blockid($vergangen));

        $lager->set('nummer', '4');
        $lager->update();
        $montage->set('nummer', '5');
        $montage->update();

        $this->assertSame((int) $lager->get('id'), $this->blockid($vergangen));
        $this->assertSame((int) $lager->get('id'), $this->blockid($geplant));
        $this->assertSame((int) $montage->get('id'), $this->blockid($imlager));
        // Die Plan-Zelle selbst bleibt, wie geliefert.
        $this->assertSame('4', (new einsatz((int) $vergangen->get('id')))->get('blocknummer'));
    }

    /**
     * Ein neu angelegter Block uebernimmt die Einsaetze, deren Nummer bisher
     * kein Block trug.
     */
    public function test_neuer_block_uebernimmt_einsaetze_mit_seiner_nummer(): void {
        $this->resetAfterTest();

        $montage = $this->block('4a', 'Montage');
        $einsatz = $this->einsatz($montage, '4', time());

        $neu = $this->block('4', 'Endmontage');

        $this->assertSame((int) $neu->get('id'), $this->blockid($einsatz));
    }

    /**
     * Randfall: ein Einsatz ohne gespeicherte Nummer wird nie verschoben,
     * und ein Speichern ohne neue Nummer verschiebt nichts.
     */
    public function test_ohne_nummer_oder_ohne_neue_nummer_verschiebt_nichts(): void {
        $this->resetAfterTest();

        $montage = $this->block('4', 'Montage');
        $lager = $this->block('5', 'Lager');
        $ohnenummer = $this->einsatz($montage, null, time());
        $mitnummer = $this->einsatz($montage, '4', time());

        $lager->set('name', 'Lager und Logistik');
        $lager->update();
        $this->assertSame(0, (new block_nummer_service())->ordne_einsaetze_zu($montage));

        $montage->set('nummer', '6');
        $montage->update();
        $lager->set('nummer', '4');
        $lager->update();

        $this->assertSame((int) $montage->get('id'), $this->blockid($ohnenummer));
        $this->assertSame((int) $lager->get('id'), $this->blockid($mitnummer));
    }
}
