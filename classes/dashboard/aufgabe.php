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
 * Eine Aufgabe fuer den Dashboard-Block.
 *
 * @package    local_berufsbildung
 * @copyright  2026 jsAce7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_berufsbildung\dashboard;

/**
 * Eine Aufgabe der betrachtenden Person bei einer lernenden Person, etwa
 * einen Arbeitsplatzbericht ausfuellen. Anders als eine faelligkeit darf sie
 * ohne Frist sein (ein Gespraech bestaetigen); dann steht statt der Frist
 * ein Hinweis da.
 *
 * Gleiche Aufgaben bei mehreren Lernenden fasst der Block zusammen: gleicher
 * $buendel-Schluessel und gleicher Fristtag.
 */
final class aufgabe {
    /** @var int Die lernende Person, um die es geht. */
    public readonly int $lernendeid;
    /** @var string Was zu tun ist, z.B. "Arbeitsplatzbericht Steuerungsbau". */
    public readonly string $bezeichnung;
    /** @var string Wohin die Schaltflaeche fuehrt. */
    public readonly string $url;
    /** @var string Beschriftung der Schaltflaeche, z.B. "Ausfüllen". */
    public readonly string $aktion;
    /** @var int|null Frist, null ohne. Ueberfaellig ab dem Tag danach (faelligkeit::ueberfaellig_ab()). */
    public readonly ?int $frist;
    /** @var string|null Zeile unter der Bezeichnung, wenn es keine Frist gibt, z.B. "abgeschlossen am 03.12.". */
    public readonly ?string $hinweis;
    /** @var string Schluessel fuer das Zusammenfassen gleicher Aufgaben. */
    public readonly string $buendel;
    /** @var string Bezeichnung eines Buendels, wenn sich die einzelnen Bezeichnungen unterscheiden. */
    public readonly string $buendelname;

    /**
     * Haelt die Aufgabe fest.
     *
     * @param int $lernendeid
     * @param string $bezeichnung
     * @param string $url
     * @param string $aktion
     * @param int|null $frist
     * @param string|null $hinweis
     * @param string $buendel Leer: nie zusammenfassen
     * @param string|null $buendelname Null: die Bezeichnung
     */
    public function __construct(
        int $lernendeid,
        string $bezeichnung,
        string $url,
        string $aktion,
        ?int $frist = null,
        ?string $hinweis = null,
        string $buendel = '',
        ?string $buendelname = null
    ) {
        $this->lernendeid = $lernendeid;
        $this->bezeichnung = $bezeichnung;
        $this->url = $url;
        $this->aktion = $aktion;
        $this->frist = $frist;
        $this->hinweis = $hinweis;
        $this->buendel = $buendel;
        $this->buendelname = $buendelname ?? $bezeichnung;
    }
}
