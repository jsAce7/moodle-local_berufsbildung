# Changelog

## [2.2.0] — 2026-12-11

### Neu

- **`faelligkeit::$aktion`**: optionale Beschriftung der Schaltfläche für die Person, deren Aufgabe es ist (etwa „Visieren“), als letzter, benannter Parameter des Konstruktors. Ohne Angabe `null`; die Anzeige wählt dann eine allgemeine. Der Dashboard-Block (`block_berufsbildung` 0.2.0) nutzt sie.
- **Teile für den Dashboard-Block aus anderen Plugins**: `dashboard\teil` und `dashboard\aufgabe`, gesammelt über die Funktion `<plugin>_berufsbildung_dashboard(int $userid)` in der `lib.php` eines Plugins (`dashboard\teil::alle()`). Eine Aufgabe darf anders als eine Fälligkeit ohne Frist sein. Der Bildungsbericht liefert damit Fachvorgesetzten «Meine Abteilung».
- **Hook `hook\faelligkeiten_geaendert`**: `api::termine_nachfuehren()` löst ihn nach dem Nachführen aus, auch wenn die Kalendertermine abgeschaltet sind. Für Plugins, die Fälligkeiten zwischenspeichern. Ein Fehler in einem Callback lässt die Handlung nicht scheitern.

## [2.1.0] — 2026-12-11

### Neu

- **Aufgelöste Lehrverträge.** Wird ein Lehrvertrag vorzeitig aufgelöst, erfasst die Verwaltung unter *Lernende und Zuordnungen ▸ Aufgelöste Lehrverträge* (`aufloesungen.php`) den letzten Tag des Lehrverhältnisses, auf Wunsch mit Bemerkung. Ab dem Tag danach gilt die Lehre als beendet wie nach einem regulären Abschluss: `api::get_ausbildungsende()` liefert das Ende dieses Tages, `get_ausbildungsstand()` endet dort (das Semester des letzten Tags endet mit ihm, `gesamtsemester` zählt nur bis dorthin), `get_ausbildungsphase()` meldet danach `PHASE_BEENDET`, `get_semester_grenzen()` lässt spätere Semester weg. Damit fallen in den aufsetzenden Plugins Fälligkeiten und Erinnerungen weg, und die Aufbewahrungsfrist beginnt mit dem letzten Tag. Zuordnungen bleiben bestehen, wie beim regulären Abschluss. Eine irrtümliche Auflösung lässt sich aufheben.
- Neue API: `api::lehrvertrag_aufloesen()` (ohne Berechtigungsprüfung, der Aufrufer prüft), `api::ist_lehrvertrag_aufgeloest()`, `api::get_aufloesung()`, `api::aufloesung_fehler()` und `api::get_regulaeres_ausbildungsende()`. Events `lehrvertrag_aufgeloest` und `aufloesung_aufgehoben` im Benutzerkontext der lernenden Person.
- Neue Capability `local/berufsbildung:manageaufloesung` (Manager/in). Erfasst ein anderes Plugin die Auflösung (etwa der Bildungsbericht aus dem Probezeitbericht), erhält die Verwaltung die Mitteilung *Lehrvertrag aufgelöst*.
- „Meine Lernenden“ zeigt bei der Person „Lehrvertrag aufgelöst, letzter Tag …“, „Meine Lehre“ nach dem letzten Tag „Lehrverhältnis aufgelöst“ statt „Ausbildung abgeschlossen“. Neuer Hilfeabschnitt *Aufgelöste Lehrverträge*.

### Datenschutz

- Die Auflösung (Tabelle `local_berufsbildung_aufloesung`) steht im Datenexport der Person. Gelöscht wird sie erst, wenn die Aufbewahrungsfrist auch ab dem regulären Lehrende abgelaufen ist (`task\zuordnung_retention`), weil die aufsetzenden Plugins in eigenen Läufen löschen und sonst wieder mit dem regulären Ende rechneten; bei einer Kontolöschung sofort.

## [2.0.0] — 2026-12-08

Verlangt Moodle 5.3 LTS. Moodle 4.5 wird nicht mehr unterstützt.

### Geändert

- **Nur noch Moodle 5.3** (`$plugin->requires = 2026100500`, `$plugin->supported = [503, 503]`), damit PHP 8.3 oder 8.4. Die CI prüft Moodle 5.3 mit PHP 8.3 und PostgreSQL sowie mit PHP 8.4 und MariaDB; der Job für Moodle 4.5 ist entfernt.
- **Bootstrap 5 statt Bootstrap-4-Klassen.** Moodle 5.3 kennt die alten Namen nur noch über eine Kompatibilitätsschicht, die mit Moodle 6.0 wegfällt, und markiert sie auf Behat-Seiten und im Designer-Modus rot. Umgestellt sind Abstände (`ml-*`/`mr-*`/`pl-*` → `ms-*`/`me-*`/`ps-*`), Schrift (`font-weight-*` → `fw-*`, `font-italic` → `fst-italic`), `sr-only` → `visually-hidden`, `custom-select` → `form-select`, `border-left` → `border-start`, `text-*-right` → `text-*-end` und Badges (`badge-warning` → `bg-warning text-dark` usw., wie im Moodle-Core).
- **Eigene Hilfsklassen durch Bootstrap ersetzt.** `local-berufsbildung-nurtext`, `-abstand-links`, `-abstand-links-2`, `-abstand-rechts` und `-fett` gab es nur, weil sich die Bootstrap-Namen zwischen Moodle 4.5 und 5.x unterschieden. Jetzt stehen dort `visually-hidden`, `ms-1`, `ms-2`, `me-1` und `fw-bold`, die Regeln in `styles.css` sind entfernt.
- **Benutzermenü nur noch über `add_menu_item()`** (`hook_callbacks::extend_user_menu()`): Der Rückweg über `add_navitem()` für Moodle 4.5 bis 5.2 ist entfernt.
- `cli/testdaten.php` und der Import-Test verwenden nur noch `\core\user::create_user()`/`update_user()`; die seit 5.3 veralteten `user_create_user()`/`user_update_user()` sind entfernt.

## [1.13.0] — 2026-11-30

### Geändert

- **Eine geänderte Blocknummer wirkt sofort auf die Versetzungspläne.** Bisher hielt ein Einsatz nur den Block fest, den der Import zur gelieferten Nummer gefunden hatte. Wurden in Moodle Nummern getauscht, zeigten die Einsätze weiter auf den Block, der die Nummer früher trug. Neu merkt sich jeder Einsatz die Nummer aus der Plan-Zelle (neues Feld `blocknummer` in `local_berufsbildung_einsatz`). Bekommt ein Block eine Nummer, gehören alle Einsätze mit dieser Nummer sofort zu ihm, auch vergangene (`service\block_nummer_service`). Einsätze, deren Nummer gerade kein Block trägt, bleiben bei ihrem Block. Das Upgrade übernimmt für die bestehenden Einsätze die heutige Nummer ihres Blocks.

### Behoben

- **Dieselbe Lieferung wird nach einer geänderten Blocknummer neu verarbeitet.** Der Hash, an dem der Import eine unveränderte Lieferung erkennt, berücksichtigte die Blocknummern nicht, deshalb wurde die wöchentliche Lieferung nach einer Änderung übersprungen. Neu zählt auch, welcher Block welche Nummer trägt. Name, Kurs und Aktiv-Status zählen nicht. Weil sich der Hash damit ändert, wird die erste Lieferung nach dem Upgrade einmal vollständig verarbeitet.

## [1.12.0] — 2026-11-27

### Neu

- **`api::ist_aktiver_block()`** für aufsetzende Plugins. Ein inaktiver Block wirkt nur nach vorne: Aus ihm entsteht nichts Neues mehr, etwa kein neuer Arbeitsplatzbericht (`local_bildungsbericht` 0.29.0). Vergangene Einsätze zählen weiter im Kompetenzraster und in der Vorbelegung. Das war schon bisher so und ist jetzt mit einem Test abgesichert.

### Geändert

- **Das Kästchen „Aktiv“ im Blockformular erklärt sich selbst.** Der neue Hilfetext sagt, wofür es da ist: für eine Abteilung, die es nicht mehr gibt, aber nicht gelöscht werden kann. Er sagt auch, was es bewirkt und was nicht. Die Anleitung „Ausbildungsblöcke“ beschreibt das Deaktivieren neu ausführlich. Bisher sagte sie nur „Inaktive Blöcke zählen nicht mehr“, und das versprach mehr, als das Kästchen tut.

## [1.11.3] — 2026-11-23

### Behoben

- **Die Rollenbeschreibungen stimmen wieder.** *Leitung Berufsbildung* und *Fachvorgesetzte/r* behaupteten, die Rolle trage selbst keine Capabilities. Tatsächlich vergibt das Basis-Plugin die von den aufsetzenden Plugins gemeldeten Capabilities automatisch und stellt sie wieder her (`service\leitungsrolle_service`, `service\fachvorgesetztenrolle_service`). Die Leitungsrolle beschreibt nun auch, wie ein Recht bewusst entzogen wird („Verhindern“ oder „Verbieten“). *Berufsbildner/in* sagt neu, dass die Rolle nach dem Ende der Zuordnung bis zur Datenbereinigung bleibt. *Ausbildungsplanung* nennt die Kompetenzrahmen je Beruf, die Rechte aus aufsetzenden Plugins, dass eine von Hand vergebene Zuweisung bleibt, und dass die Rolle kein Recht ohne Zuständigkeitsprüfung tragen darf. Das Upgrade ersetzt die gespeicherte Beschreibung nur, solange sie noch dem alten Wortlaut entspricht; eine von Hand angepasste bleibt.

## [1.11.2] — 2026-11-17

### Geändert

- **Blockname bei den geänderten Einsätzen.** Verlauf, Freigabe und Upload des Versetzungsplans zeigen neben der Blocknummer den in Moodle gepflegten Namen, etwa „4 – Montage“ (`output\plan_aenderungen::blockbezeichnung()`). Ohne Namen, bei einem gelöschten Block oder wenn der Name nur die Nummer wiederholt, bleibt es bei der Nummer.

## [1.11.1] — 2026-11-17

### Behoben

- **Kein Alterungshinweis mehr bei unverändertem Plan.** Der Hinweis und die Meldung an die Site-Admins rechneten ab dem letzten *verarbeiteten* Import. Eine unveränderte Lieferung hinterliess keine Spur, also galt ein Plan, der sich wochenlang nicht ändert - bei wöchentlicher Lieferung der Normalfall -, nach der Frist als veraltet, obwohl das Skript lief. Nach dieser einen Fehlmeldung blieb ein späterer echter Ausfall stumm. Neu setzt eine unveränderte Lieferung `zuletzt_bestaetigt` beim letzten erfolgreichen Import (neues Feld in `local_berufsbildung_plan_import`), und die Frist läuft ab dem späteren der beiden Zeitpunkte (`persistent\plan_import::zuletzt_aktuell()`). Gemeldet wird einmal je Ausfall statt einmal je Import; die Sperre steht neu in der Einstellung `alterung_gemeldet` (Import und Zeitpunkt), das Upgrade übernimmt eine bereits erfolgte Meldung. Testlauf, fehlgeschlagene und zurückgehaltene Lieferungen bestätigen nichts.

### Geändert

- **Versetzungsplan-Verlauf und -Import zeigen „Zuletzt unverändert geliefert“**, damit sichtbar ist, dass das Skript weiterhin liefert, auch wenn kein neuer Lauf erscheint.

## [1.11.0] — 2026-11-17

### Neu

- **Unterpunkte in der Zeitleiste.** Eine Station (`nachweis\station`) kann Unterpunkte tragen (`nachweis\unterpunkt`: Bezeichnung, Status, Statustext, Ziel) - was zu ihr gehört, ohne selbst eine Station zu sein. `output\stationen_leiste` zeigt sie als Badges unter der Station, in der Farbe ihres Stands; der Stand steht für Screenreader im Badge, in einer Legende unter der Leiste und ausgeschrieben im Kasten der aktuellen Station. Für `local_bildungsbericht` 0.27.0: die Arbeitsplatzberichte stehen beim Bildungsbericht ihres Semesters statt in einer eigenen Zeitleiste.

## [1.10.1] — 2026-11-16

Ergänzungen und Korrekturen zu den Fachvorgesetzten (für `local_bildungsbericht` 0.26.1).

### Neu

- **Eigenständige Menüpunkte** (`navigation\menuepunkt::EIGENSTAENDIG`): ein aufsetzendes Plugin kann einen eigenen Eintrag in der Leiste melden, etwa „Meine Arbeitsplatzberichte“ für Fachvorgesetzte. `api::get_einsaetze_in_bloecken()` für deren Abteilungsübersicht.

### Sicherheit

- **Fachvorgesetzte nur aus der Suche.** Das Blockformular nahm jede übergebene User-ID an, auch Gastkonto, gesperrte, unbestätigte und nicht existierende Konten. Neu lässt sich nur eintragen, wen auch die Personensuche liefert (`fachvorgesetzte_service::waehlbare()`); das Formular meldet es, `setze_fuer_block()` übergeht solche IDs zusätzlich.
- **Keine Abfrage von Name und Mailadresse über die Adresse.** `block_bearbeiten.php` baute die Optionen des Feldes auch aus einem GET-Parameter ohne sesskey auf. Neu nur aus dem abgesendeten Formular und nur für wählbare Konten; die Beschriftung wird maskiert.
- **Personensuche begrenzt** auf 100 Zeichen und fünf Wörter.

### Geändert

- **Gesperrte Konten zählen nicht als Fachvorgesetzte.** `api::get_fachvorgesetzte()` und `ist_fachvorgesetzt_fuer_block()` liefern nur noch aktive Konten - ein Block, dessen Fachvorgesetzte alle gesperrt sind, gilt nicht mehr als besetzt. Eingetragen bleiben sie (die Sperre kann vorübergehend sein), das Blockformular zeigt sie weiter.

### Behoben

- Speichern eines Blocks ohne Fachvorgesetzte löste eine Debugging-Meldung aus (`optional_param_array()` mit dem Platzhalter des leeren Feldes).
- Der Nachweis-Collector meldet per `debugging()`, wenn ein Plugin etwas anderes als einen Provider liefert, statt die Quelle lautlos wegzulassen.

## [1.10.0] — 2026-11-15

Grundlage für die Arbeitsplatzberichte der Fachvorgesetzten (`local_bildungsbericht` 0.26.0).

### Neu

- **Fachvorgesetzte je Abteilung.** Bei einem betrieblichen Ausbildungsblock lassen sich die Fachvorgesetzten eintragen (Tabelle `local_berufsbildung_block_fv`); die Blockübersicht zeigt sie in einer eigenen Spalte. Fachvorgesetzte sind bewusst keine Zuordnung und damit nie für die ganze lernende Person zuständig.
- **Rolle «Fachvorgesetzte/r»** (`berufsbildung_fachvorgesetzt`, Systemkontext): wird jeder eingetragenen Person automatisch zugewiesen und wieder entzogen (`service\fachvorgesetztenrolle_service`, auch im Task `sync_role_assignments`). Aufsetzende Plugins melden ihre Capabilities über den Callback `<plugin>_berufsbildung_fachvorgesetzt_capabilities()`; fehlende stellt der Task wieder her.
- **Eigene Personensuche** für das Feld (Webservice `local_berufsbildung_fachvorgesetzte_suchen`, AMD `fachvorgesetzte_auswahl`): verlangt nur `local/berufsbildung:manageblocks`, liefert höchstens 20 aktive Konten mit Name und Mailadresse. Die Standardsuche von Moodle hätte `moodle/user:viewalldetails` verlangt, das die Ausbildungsplanung nicht haben soll.
- **API:** `get_fachvorgesetzte()`, `ist_fachvorgesetzt_fuer_block()`, `ist_fachvorgesetzt()`, `get_bloecke_als_fachvorgesetzt()`, `get_block_kompetenzen()` und `ist_betrieblicher_block()`.
- **Mehrere Quellen je Plugin.** Der Callback `<plugin>_berufsbildung_nachweis_provider()` darf neu auch eine Liste von Providern liefern.

### Datenschutz

- Fachvorgesetzte sind im Privacy-Provider deklariert und exportiert; ein Löschantrag oder eine Kontolöschung entfernt die Person aus allen Abteilungen.

## [1.9.0] — 2026-11-14

Behebt die Befunde aus dem Code-Audit vom 2026-11-14.

### Behoben

- **Kontolöschung räumt sofort auf.** Ein Observer auf `\core\event\user_deleted` entfernt Zuordnungen, Aufbewahrungsvermerke, Teilnahmeart und Termine einer gelöschten lernenden Person und beendet die Zuständigkeit einer gelöschten Berufsbildner/in (`service\konto_bereinigung_service`). Bisher geschah das nur über einen genehmigten Löschantrag in `tool_dataprivacy`, und gar nicht mehr, sobald der User-Kontext entfernt war. Bereits gelöschte Konten mit Restdaten bereinigt `task\zuordnung_retention` beim nächsten Lauf.
- **Rollenabgleich scheitert nicht mehr an gelöschten Konten.** `role_sync_service` überspringt Zuordnungen mit gelöschtem Konto, ein einzelnes fehlerhaftes Paar hält den Lauf nicht mehr auf.
- **Kohorten-Abgleich bricht nicht mehr ab**, wenn ein Mitglied eine erst künftig beginnende Zuordnung derselben Rolle hat; ein scheiterndes Mitglied oder ein scheiternder Link hält die übrigen nicht auf. Eine von Hand beendete Zuordnung aus einer Kohorte entsteht nicht mehr neu, solange die Person Mitglied bleibt; erst ein erneuter Eintritt ordnet sie wieder zu.
- **Gleiches Startdatum.** Dieselbe Zuordnung zum selben Beginn bleibt unverändert (erneut hochgeladener CSV-Import), eine andere Person zum selben Beginn wird mit eigener Meldung abgelehnt statt einen leeren Zeitraum und einen Datenbankfehler zu erzeugen. CSV-Import und Vorschau melden solche Konflikte als Zeilenfehler, die Sammelzuordnung legt die übrigen Personen trotzdem an.
- **Enddatum nicht in die nächste Zuordnung.** Ein späteres «Gültig bis» wird wie das Wiederöffnen auf Überschneidung geprüft.
- **«Gültig bis» gilt den ganzen Tag**, bei Zuordnungen und Aufbewahrungspflichten (`datum::tagesende()`), auch am Tag der Zeitumstellung. Bestehende Einträge bleiben unverändert.
- **Verdrängte Berufsbildner/in verliert die Planungsrolle sofort**, nicht erst beim nächsten Task-Lauf.
- **Berufsfilter auf «Meine Lernenden»** trifft auch ausgeschriebene Berufe wie «Automatiker/in EFZ».
- **Versetzungsplan: korrigierte Mailadresse wird beim nächsten Upload aufgelöst.** Der Fingerabdruck einer Lieferung umfasst die Moodle-Konten; dieselbe Datei gilt nach einer Kontoänderung nicht mehr als unverändert.
- **Ungültige Kalenderwochen** (`W00`, `W53` in einem Jahr mit 52 Wochen) sind ein Zeilenfehler statt still ins Nachbarjahr zu rollen.
- **Wartende Lieferung** wird bei einer Löschanfrage nur noch bei exakt gleicher Mailadresse verworfen, nicht bei einem Teilstring-Treffer.
- **Manueller Upload mit UTF-8-BOM** (Excel «CSV UTF-8») wird gelesen.
- **Status im Zuordnungsbericht** aus Beginn und Ende gegen jetzt: geplant, laufend, beendet.

### Datenschutz

- `usermodified` aller Tabellen ist im Privacy-Provider deklariert, wird gefunden, exportiert (Anzahl und letzter Zeitpunkt je Tabelle) und bei einer Löschanfrage auf 0 gesetzt.

### Performance

- Sichtbarkeit von «Meine Lehre» und «Meine Lernenden» in der Navigation gecacht (`navigation\sichtbarkeit`, Cache `navigation`, fünf Minuten, geleert bei jeder Änderung an Zuordnungen und Teilnahmeart, je Person bei einer Profiländerung).
- Profilfelder auf «Meine Lernenden» je Anfrage nur einmal gelesen (Request-Cache `profil`, eingeschaltet mit `api::profile_vorhalten()`, weil Core Profilfelder ohne Event speichert), Zuständigkeit im Nachweis-Collector je Paar nur einmal geprüft, Bezeichnungen der Kompetenzen im Raster je Anfrage einmal formatiert (Request-Cache `kompetenzen`), Planungshorizont als eine Abfrage.
- Versetzungsplan-Import löst jede Mailadresse einmal auf statt jede Zeile einzeln.
- Zuordnungsbericht holt die Teilnahmeart per JOIN; Blockliste und Versetzungsplan-Verlauf zählen mit `GROUP BY` und laden die Kurse in einer Abfrage.

## [1.8.3] — 2026-11-04

### Geändert

- **Kasten der aktuellen Station so breit wie sein Inhalt.** In der Zeitleiste der Stationen (Bildungsberichte) läuft der Kasten mit Frist und Schaltfläche nicht mehr über die halbe Leiste, sondern hängt unter dem Punkt seiner Station: links der Mitte wächst er von dort nach rechts, sonst nach links. `stationen_leiste::kasten_spalten()` liefert dazu die Seite (`start`/`end`). Auf schmalen Bildschirmen bleibt er voll breit.
- **Meine Lehre gleich aufgebaut wie das Detail auf „Meine Lernenden“.** Fälligkeiten und Tätigkeiten links, der Versetzungsplan rechts (ab xl nebeneinander), die Handlungskompetenzen am Ende statt vor dem Plan. Ohne Plan nimmt die linke Spalte die volle Breite.
- **Fälligkeiten bündig in ihrer Karte.** Auf „Meine Lehre“ steht die Liste wie auf „Meine Lernenden“ ohne eigenen Rahmen in der Karte, die Überschrift so gross wie die der übrigen Karten. `faelligkeiten_liste::render()` verliert dafür den Parameter `kompakt`.

## [1.8.2] — 2026-11-04

### Geändert

- **Handlungskompetenzen zugeklappt ohne Doppeltes.** Die Zeile „Noch nicht geplant: …“ entfällt in der Übersicht auf „Meine Lernenden“, die grauen (mit Plan bis zum Lehrende gelben) Badges zeigen dasselbe. Über der ersten Bereichszeile steht keine zweite Linie mehr unter der des Abschnitts.
- **Meine Lernenden: jedes Modul eine Karte.** Im aufgeklappten Detail stehen Bildungsberichte, Fälligkeiten, Tätigkeiten, Versetzungsplan und Handlungskompetenzen je in einer eigenen Karte auf grauem Grund (`bg-light`), wie die Abschnitte auf „Meine Lehre“; statt der Trennlinien aus 1.8.1. Die Fälligkeiten stehen darin bündig (`list-group-flush`) statt als Rahmen im Rahmen. Auf dem Telefon ist der graue Rand schmaler.

## [1.8.1] — 2026-11-04

### Geändert

- **Meine Lernenden: Handlungskompetenzen übersichtlicher.** Zugeklappt steht je Bereich der Buchstabe und jede HK als Badge mit ihrem Kürzel statt der Punktreihe: grün mit Häkchen alle LK, Info-Farbe vorgekommen, Rand in Info-Farbe eingeplant, grau noch nicht geplant, mit Plan bis zum Lehrende gelb. Wahlpflicht steht beschriftet hinter der Pflicht, eine Legende aus denselben Badges darunter. Die Zahl „x von y Pflicht begonnen“ steht neben dem Titel, Wahlpflicht und Planhorizont klein unter der Übersicht; „Alle Handlungskompetenzen anzeigen“ mit Chevron. Dieselben Badges im Kopf der Klappen auf dem Telefon (`kompetenzraster_marken` ersetzt `kompetenzraster_punkte`, neu `kompetenzraster_stand`). Auch in Tabelle und Klappen steht der Buchstabe des Bereichs.
- **Meine Lernenden: Abschnitte getrennt.** Bildungsberichte, Fälligkeiten, Tätigkeiten, Versetzungsplan und Handlungskompetenzen sind in der aufgeklappten Kachel durch eine Linie mit Abstand getrennt; nebeneinander trennt der Spaltenabstand.

## [1.8.0] — 2026-11-03

### Geändert

- **Kompetenzraster am Ende des Details auf „Meine Lernenden“.** Fälligkeiten, Tätigkeiten und Versetzungsplan stehen jetzt direkt unter der Zeitleiste der Bildungsberichte, das Raster als Übersicht zum Nachschlagen darunter. „Meine Lehre“ bleibt unverändert.
- **Aktueller Bericht an seinen Punkt angebunden.** In der Zeitleiste der Stationen führt eine Linie vom Punkt der aktuellen Station hinunter in ihren Kasten mit Frist und Schaltfläche, beide in der Farbe des Punkts (`stationen_leiste`), auf „Meine Lernenden“ und „Meine Lehre“. Der Kasten nimmt nicht mehr die ganze Breite, sondern die Hälfte der Spalten mittig unter seinem Punkt (`stationen_leiste::kasten_spalten()`) und rollt mit der Leiste; auf schmalen Bildschirmen bleibt er voll breit.
- **Frühere Einsätze im Versetzungsplan eingeklappt.** Im offenen Semester stehen die vergangenen Einsätze vor dem laufenden hinter „N frühere Einsätze anzeigen“, der Zeitstrahl läuft durch. Erst ab zwei früheren Einsätzen, und nicht, wenn das ganze Semester vorbei ist (`einsatz_timeline`, auf „Meine Lehre“ und „Meine Lernenden“).
- **Lücken erst, wenn der Versetzungsplan bis ins letzte Semester reicht.** Der Plan wird erst im letzten Lehrjahr vollständig; vorher heisst eine Handlungskompetenz ohne Einsatz nur „noch nicht geplant“. Die Abzeichen auf „Meine Lernenden“ heissen jetzt „Pflicht nicht im Plan“ und „Wahlpflicht nicht im Plan“, erscheinen erst dann (gelb) und zählen nur, was der Plan bis zum Lehrende gar nicht vorsieht – Eingeplantes kommt noch. Die Zusammenfassung zählt „mit Lücken im Versetzungsplan“. Neu `api::ist_plan_vollstaendig()`, `raster_bereich::nicht_im_plan()` und `$mitgeplant` bei `wahlpflicht_gruppe::offen()` / `wahlpflicht_vorgabe::offen()`.
- **Kompetenzraster: Balken statt Farbstufen.** Jede Zelle zeigt den Anteil der Leistungskriterien, die vorkamen (kräftig) und eingeplant sind (blass); der Statustext in der Zelle entfällt (bleibt für Screenreader), das Häkchen heisst „✓ alle LK“ und steht nur, wenn alle LK vorkamen. Wahlpflicht hat einen gestrichelten Rahmen statt des Farbstreifens, Pflicht kein Zeichen. Die Zusammenfassung ist ein Satz („9 von 14 Pflicht-Handlungskompetenzen kamen schon in Einsätzen vor, bei 1 davon alle Leistungskriterien“), darunter die Kürzel der HK ohne Einsatz – „noch nicht geplant“, mit Plan bis zum Lehrende rot. Je Bereich „x von y Pflicht begonnen“ statt „vollständig“, Wahlpflicht „begonnen/eingeplant“. Neuer Parameter `planvollstaendig` für `kompetenzraster::render()`.
- **Kompetenzraster auf dem Telefon.** Unter 768 px steht je Bereich eine Klappe mit einer Punktreihe (ein Feld je HK, gefüllt wie der Balken) und darin die HK als Liste. Der LK-Link öffnet den Dialog der Tabellenzelle, die LK stehen nicht doppelt im Dokument.
- **Meine Lernenden: Raster zuerst zugeklappt.** Je Person stehen zuerst nur die Punktreihen der Bereiche, „Alle Handlungskompetenzen anzeigen“ öffnet Legende und Raster (`zugeklappt`).

## [1.7.0] — 2026-11-03

### Hinzugefügt

- **Versetzungsplan auf „Meine Lernenden“.** Im Detail einer Person steht derselbe Zeitstrahl wie auf „Meine Lehre“ (`output\einsatz_timeline`), nach Semestern gegliedert, offen das laufende. Ohne Plan entfällt er.

### Geändert

- **Zwei Spalten im Detail auf „Meine Lernenden“.** Ab der Bootstrap-Stufe xl stehen Fälligkeiten und Tätigkeiten links, der Versetzungsplan rechts. Zeitleiste der Bildungsberichte und Kompetenzraster bleiben in voller Breite. Ohne Plan nimmt die linke Spalte die ganze Breite.
- **Keine dreifache Nennung des laufenden Berichts.** Aufgeklappt blendet die Kachel ihre Stationsspalte aus, die Station steht direkt darunter in der Zeitleiste.
- **„geplant“ steht in der Zeitleiste der Stationen nur noch für Screenreader** (`stationen_leiste::zeige_status()`). Andere Texte geplanter Stationen, etwa „freiwillig“, bleiben sichtbar.
- **Sortierung nach nächster Frist.** Innerhalb derselben Stufe Handlungsbedarf steht zuerst, bei wem die nächste Frist der Berufsbildner/in am frühesten abläuft (`lernenden_roster::nach_handlungsbedarf()`, neuer optionaler Schlüssel `naechstefrist`). Aufgaben der Lernenden selbst zählen nicht.
- **Einheitliche Begriffe.** Raster, Legende, Zusammenfassung und Wahlpflicht-Zeilen sprechen durchgehend von „vollständig vorgekommen“, „teilweise vorgekommen“, „später eingeplant“ und „nicht im Plan“ (vorher daneben „alle LK vorgekommen“, „nur eingeplant“, „Fehlt noch“). Die Badges heissen „Pflicht offen“ und „Wahlpflicht offen“ und erklären im Titel, was sie zählen. „Handlungsbedarf“ heisst in Filter und Zusammenfassung „fällige Aufgaben“, „offene Lücken“ heisst „offene Handlungskompetenzen“.

## [1.6.1] — 2026-11-03

### Geändert

- **Name neuer Ausbildungsblöcke aus der Bemerkung.** Legt der Versetzungsplan-Import einen unbekannten Block an, erhält er als Namen die erste nicht leere `bemerkung` zu seiner Nummer in der Lieferung, statt der Nummer. Ohne Bemerkung bleibt es bei der Nummer. Bestehende Blöcke behalten ihren Namen.
- Im Wochenformat gilt eine Bemerkung, die erst in einer späteren Woche eines Einsatzes steht, für den ganzen zusammengefassten Einsatz.

## [1.6.0] — 2026-11-03

### Hinzugefügt

- **Änderungsprotokoll des Versetzungsplans.** Jeder übernommene Import hält je Person fest, welche Einsätze er ersetzt (`entfaellt`) oder neu angelegt (`neu`) hat. Neue Tabelle `local_berufsbildung_einsatz_aenderung` mit Persistent `einsatz_aenderung`, gelesen über `import_service::aenderungen_fuer_import()`.
- **Seite *Ausbildungsplanung ▸ Versetzungsplan-Verlauf*** (`plan_verlauf.php`, für `importplan` und `approveplan`): die letzten 50 Läufe mit Status und Anzahl geänderter Einsätze, je Lauf Eckdaten, Protokoll und die Änderungen je Person.
- Die Antwort des Webservice und das Ergebnis von `import_service::verarbeiten()` enthalten `aenderungen`, beim Testlauf und bei `zur_freigabe` die, die eine Übernahme bewirken würde. `import_plan.php` zeigt sie unter dem Ergebnis, das Beispielskript schreibt sie ins Log.
- `output\plan_aenderungen` mit Template `local_berufsbildung/plan_aenderungen`, gemeinsam genutzt von Freigabe, Upload und Verlauf.
- Datenschutz: Das Änderungsprotokoll wird exportiert und höchstens ein Jahr alt. Früher verschwindet es mit den Zuordnungen der Person (Aufbewahrungsfrist abgelaufen oder Account gelöscht). Das Beispielskript kürzt seine Log-Datei (`-LogPath`) bei jedem Lauf auf das letzte Jahr.
- **Neuer täglicher Task `task\bereinige_planverlauf`** (`import_service::bereinige_verlauf()`): löscht geänderte Einsätze, die älter als ein Jahr sind, und leert den Protokolltext ebenso alter Importläufe, der nicht zugeordnete Mailadressen enthalten kann. Die Läufe selbst mit ihren Zahlen bleiben. Eine Lieferung, die auf Freigabe wartet, behält ihr Protokoll.

### Geändert

- Eine unbekannte Mailadresse wird im Importprotokoll nur noch einmal genannt, nicht je Einsatz.

## [1.5.0] — 2026-11-03

### Hinzugefügt

- **Meldung bei veraltetem Versetzungsplan.** Liegt der letzte erfolgreiche Import länger als `versetzungsplan_alterung_tage` zurück, bekommen die Site-Admins eine Benachrichtigung (neuer Nachrichtentyp `versetzungsplan_alterung`, standardmässig auch per E-Mail), einmal je veraltetem Import bis zum nächsten erfolgreichen. Bisher erschien nur ein Hinweis auf `import_plan.php`, die im Regelbetrieb über den Webservice niemand öffnet. Eingeschaltet über die neue Einstellung `versetzungsplan_alterung_meldung` (Standard: aus). Geprüft täglich vom neuen Task `task\pruefe_planalterung`, die Regel liegt in `versetzungsplan\alterung_service`, den auch der Hinweis auf `import_plan.php` nutzt.
- **Anstehende Löschungen auf *Aufbewahrungspflichten*.** Die Seite zeigt zuoberst, wessen Zuordnungen und Ausbildungsdaten in den nächsten 60 Tagen automatisch gelöscht werden, mit Lehrabschluss und Löschdatum, bereits fällige gekennzeichnet. Wer am Löschdatum eine Aufbewahrungspflicht hat, fehlt. Je Person führt *Aufbewahrungspflicht erfassen* auf das vorbelegte Formular. Neu: `zuordnung_retention_service::anstehende_loeschungen()`.
- `output\plan_freigabe` mit Template `local_berufsbildung/plan_freigabe`: die Darstellung einer wartenden Lieferung, bisher direkt in `plan_freigabe.php`.
- `service\kohorten_resolver::ist_mitglied()`. `api::ist_lerndokumentation_erforderlich()` fragt `cohort_members` nicht mehr selbst ab (Architekturregel 8).
- Tests für den Webservice `import_versetzungsplan`, die Tasks `zuordnung_retention` und `pruefe_planalterung` sowie Behat-Szenarien für die Versetzungsplan-Freigabe. Der Testdatengenerator kann Versetzungsplan-Lieferungen einspielen (`create_plan_lieferung()`, in Behat `rotation plan deliveries`).

### Geändert

- **Versetzungsplan-Freigabe:** Ist eine Lieferung inzwischen entschieden oder durch eine neuere überholt, etwa nach einem Doppelklick, führt Freigeben oder Verwerfen zu einer Meldung auf der Übersicht statt zu einer Fehlerseite.
- Hilfe-Link auch auf den Unterseiten der Zuordnungen, Ausbildungsblöcke, globalen Gruppen und Aufbewahrungspflichten, mit dem Abschnitt ihrer Übersichtsseite.

## [1.4.0] — 2026-11-03

### Geändert

- **Versetzungsplan: Freigabe statt Abweisung bei deutlichem Rückgang.** Enthält eine Lieferung deutlich weniger verarbeitete Personen als der letzte erfolgreiche Import, wird sie nicht mehr abgewiesen. Sie wird zurückgehalten (Status `zur_freigabe`, auch als Antwort des Webservice) und samt CSV gespeichert. Site-Admins und alle mit der neuen Capability `local/berufsbildung:approveplan` (Standard: Manager) bekommen eine Benachrichtigung (neuer Nachrichtentyp `versetzungsplan_freigabe`, standardmässig auch per E-Mail). Bis zur Entscheidung bleibt der Einsatzbestand unverändert.
- Dieselbe Lieferung erneut gesendet erzeugt keinen zweiten Eintrag und keine zweite Meldung. Eine neuere Lieferung ersetzt die wartende (`ueberholt`), ob sie verarbeitet oder selbst zurückgehalten wird. So überschreibt eine späte Freigabe nie einen neueren Plan.
- `rueckgang_bestaetigt=1` verarbeitet weiterhin direkt, ohne Freigabe.
- Welche Einsätze eine Lieferung ersetzt, bestimmt eine gemeinsame Methode (`bestehende_im_zeitraum()`) für Import und Freigabe-Vorschau. Die Vorschau zeigt so genau, was der Import löscht.
- `import_service::letzter_erfolgreicher_import()` ist öffentlich und entscheidet bei gleichem Zeitpunkt nach der ID.

### Hinzugefügt

- **Seite *Ausbildungsplanung ▸ Versetzungsplan-Freigabe*** (`plan_freigabe.php`): Sie zeigt je wartende Lieferung die Personen beim letzten Import und heute, die Einsätze, die übernommen würden, **je gelieferter Person nur die Einsätze, die wegfallen oder neu dazukommen** (unveränderte Personen nur als Zahl), die Personen, die gegenüber dem letzten Import fehlen, und das Protokoll. Dazu die Aktionen **Freigeben** und **Verwerfen** mit Bestätigung. Die Freigabe verarbeitet die gespeicherte Lieferung mit dem aktuellen Zuordnungsstand.
- `import_service::freigeben()`, `verwerfen()` und `pruefe_wartende()`.
- Felder `csvdaten`, `entschieden_von` und `entschieden_am` in `local_berufsbildung_plan_import`. Die CSV wird nach der Entscheidung oder beim Ersetzen gelöscht.
- Datenschutz: `entschieden_von` wird exportiert und bei einer Löschanfrage anonymisiert. Eine wartende Lieferung mit der Mailadresse der Person wird bei deren Löschanfrage verworfen.

## [1.3.2] — 2026-10-30

### Hinzugefügt

- **PDF: Gruppenüberschrift mit Marke** (`pdf\zeichnen::gruppenzeile()`, neue optionale Parameter `$marke` und `$markenspalten`): Eine Marke, etwa die Kennung eines Lernfelds, steht in den ersten Spalten der Tabelle; der Text beginnt bündig mit der nächsten Spalte und bricht in deren Breite um, sodass eine zweite Zeile unter dem Text hängt. Ohne Marke bleibt alles wie bisher. Genutzt von `local_uekkn` 1.6.4.

## [1.3.1] — 2026-10-30

### Geändert

- **PDF: lange Gruppenüberschriften brechen um** (`pdf\zeichnen::gruppenzeile()`): Ein Text, der nicht in eine Zeile passt, wird mehrzeilig gesetzt, statt über den rechten Tabellenrand zu laufen; das Farbband wächst mit. Kurze Überschriften bleiben unverändert einzeilig. Anlass sind die Lernfeldtitel in den üK-Kompetenznachweisen (`local_uekkn` 1.6.2).

## [1.3.0] — 2026-10-28

### Hinzugefügt

- **Reiter je Quelle mit Stationen auf „Meine Lernenden“** (etwa *Bildungsbericht*): eine Tabelle über alle zugeordneten Lernenden (`stationen.php?quelle=<key>`), eine Zeile je Person, eine Spalte je Station, zuletzt der nächste Schritt mit der Aktion der Quelle. Die Punkte entsprechen der Zeitleiste, die aktuelle Station ist grösser, eine Legende zeigt die vorkommenden Status. Sortiert nach Handlungsbedarf aus dieser Quelle, dann nach Semester und Namen; Personen ohne Stationen der Quelle fehlen. Auf schmalen Fenstern rollt die Tabelle, die Namen bleiben stehen. Gedacht für Berufsbildner/innen mit vielen Lernenden.
- `nachweis\collector::get_stationen_quellen()`: die Quellen mit Stationen, Schlüssel => Anzeigename.
- `output\stationen_tabelle` mit `spalten()`: führt die Kurzbezeichnungen aller Personen zusammen, sodass eine nur bei einer Person vorkommende Station (etwa eine Verlängerung der Probezeit) an ihrer Stelle in der Reihenfolge steht.
- `output\lernenden_roster::handlungsbedarf_aus_stationen()`: der Handlungsbedarf aus den aktuellen Stationen, auch von `meine_lernenden.php` verwendet.
- `output\seitennavigation::stationen_schluessel()`: Schlüssel des neuen Reiters.

## [1.2.1] — 2026-10-28

### Geändert

- **Zeitleiste der Stationen ohne Liste „Abgeschlossen“**: Erledigte Stationen zeigen ihren Stand (etwa das Gesprächsdatum) und den Link direkt in der Zeitleiste; die eigene Liste darunter wiederholte dasselbe. Der Sprachstring `stationen:abgeschlossen` entfällt.
- Hilfe zu „Meine Lernenden“: Die Spalte und die Zeitleiste kennen beim Bildungsbericht neu „Gespräch bestätigen“ (ab `local_bildungsbericht` 0.23.0).

## [1.2.0] — 2026-10-27

### Hinzugefügt

- **Bildungsberichte auf „Meine Lernenden“ sichtbar**: Jede Zeile hat eine Spalte mit dem Bericht, der gerade zählt, und seinem Stand (überfällig, in Arbeit, noch nicht angelegt, geplant, freigegeben), ohne Aufklappen. Aufgeklappt stehen zuoberst alle Berichte der Lehre als Zeitleiste, darunter der aktuelle mit Frist, Stand und Schaltfläche, die abgeschlossenen mit Link und der Verlauf über die ganze Lehre. Bisher erschien ein Bericht erst nach der Freigabe unter den Tätigkeiten.
- **Bildungsberichte auf „Meine Lehre“**: Unter der Kopfkarte stehen die eigenen Berichte als Zeitleiste, darunter der aktuelle mit der Erfassen-Aktion der Quelle (etwa der Rückmeldung), die zusätzlich oben in der Kopfkarte bleibt. Die Semesterleiste der Kopfkarte entfällt dann, die Zeitleiste zeigt die Semester bereits; ohne Quelle mit Stationen bleibt sie.
- **Handlungsbedarf auf „Meine Lernenden“**: Wer etwas Überfälliges hat, steht zuoberst, dann wer eine offene aktuelle Station hat (etwa einen Bildungsbericht in Arbeit), dann alle übrigen nach Semester und Namen (`output\lernenden_roster::nach_handlungsbedarf()`). Neuer Filter *Nur mit Handlungsbedarf* (`lernenden_roster::filtere()`, Parameter `$nurhandlungsbedarf`), die Zusammenfassung zählt die Personen mit Handlungsbedarf.
- **`nachweis\quelle_mit_stationen`** mit den Wertobjekten `nachweis\station` und `nachweis\stationen`: für Quellen, deren Schritte über die ganze Lehre feststehen. `collector::get_stationen()` liefert sie für die eigene Person und für Personen, für die die abrufende Person heute zuständig ist; die Quelle erkennt die Sicht an `$abrufendeid === $lernendeid`. `output\stationen_leiste::render()` stellt die Aktion mit `$aktionzweitrangig` umrandet dar. Darstellung über `output\stationen_leiste`; `output\lernenden_kachel::render()` nimmt die aktuellen Stationen im neuen, optionalen Parameter `$stationen` entgegen.

### Geändert

- **Kein Bildungsbericht mehr doppelt**: Fälligkeiten, Nachweise, Ausstehendes und die Schaltfläche einer Quelle mit Stationen stehen auf „Meine Lernenden“ nur noch bei deren Zeitleiste, nicht zusätzlich unter *Fälligkeiten*, *Tätigkeiten* und zuoberst im Detail. Das rote Abzeichen „überfällig“ zählt sie nicht mehr mit, die Spalte zeigt sie selbst.
- **Laufender Einsatz in der Kachel**: steht jetzt unter der Semesterleiste in derselben Spalte, damit die Zeile mit der neuen Spalte auf einem Laptop nicht umbricht. Ebenso auf „Meine Lehre“. Der Kalender bleibt unverändert.

## [1.1.1] — 2026-10-27

### Hinzugefügt

- **`nachweis\faelligkeit`: `$kalenderbezeichnung`** (optional, am Ende des Konstruktors): ein eigener Titel für den Kalender der zuständigen Personen, wenn die Bezeichnung der Übersichtsseiten dort missverständlich wäre, etwa „Probezeitbericht bis Ende Probezeit“ für einen Termin am Probezeitende. Ohne Angabe gilt `$bezeichnung`.

### Geändert

- **Beschreibung der Fälligkeitstermine**: Statt nur der Quelle steht dort, was noch offen ist, etwa „Noch offen: Probezeitbericht, Frist 15.10.2026 (Bildungsbericht)“. Die Frist erscheint nur, wenn der Termin auf einem abweichenden Kalenderdatum steht. Ein Termin besteht ohnehin nur, solange seine Fälligkeit offen ist; mit der Erledigung verschwindet er. Bestehende Termine übernimmt der nächste Abgleich.

### Behoben

- **Fälligkeitstermine ohne Titel in der Zeitleiste**: Die Zeitleiste des Dashboards zeigt als Titel nur den Namen einer Aktivität. Die persönlichen Fälligkeitstermine gehören zu keiner Aktivität, deshalb standen sie dort nur als leere Zeilen mit „Öffnen“. Sie erscheinen jetzt nur noch im Kalender, dort weiterhin mit Titel und „Öffnen“. Dafür bleiben sie Aufgaben (nur Aufgaben bekommen die Schaltfläche), aber ohne `timesort`: Die Zeitleiste sucht Aufgaben immer ab einem Zeitpunkt über `timesort` und findet sie so nicht; der Kalender sucht über `timestart`. Das Upgrade entfernt `timesort` bei den bestehenden Terminen.

## [1.1.0] — 2026-10-26

### Hinzugefügt

- **Fälligkeiten im Kalender**: Was Bildungsbericht, Lerndokumentation und weitere Quellen als Fälligkeit melden (`nachweis\quelle_mit_faelligkeiten`), steht jetzt auch als Termin im Moodle-Kalender und als Aufgabe in der Zeitleiste des Dashboards, am Ende des Fälligkeitstags (23:59). Anders als die Übersichtsseiten zeigt der Kalender jeder Person nur ihre eigenen Aufgaben: den zuständigen Personen, Haupt- und Stellvertretung, etwa den Bericht ihrer Lernenden mit deren Namen im Titel, den Lernenden etwa ihre Rückmeldung.
- **`nachweis\faelligkeit`: `$aufgabe` und `$kalenderdatum`** (optional, am Ende des Konstruktors). `$aufgabe` (`AUFGABE_LERNENDE`, `AUFGABE_ZUSTAENDIGE`) sagt, wessen Aufgabe eine Fälligkeit ist, und entscheidet, in wessen Kalender sie steht (`im_kalender_von()`); ohne Angabe sehen sie alle, die sie auf den Übersichtsseiten sehen. `$kalenderdatum` setzt ein vom Fälligkeitsdatum abweichendes Datum für den Kalender, etwa das Probezeitende (`kalenderzeitpunkt()`). Bestehende Quellen funktionieren unverändert.
- **`service\termin_service`** gleicht die Termine ab: legt fehlende an, verschiebt geänderte und entfernt erledigte, solche ohne Zuständigkeit und, wenn die Anbindung ausgeschaltet ist, alle. Ein Termin trägt den Schlüssel seiner Fälligkeit (Quelle und Bezeichnung), nicht ihre Adresse. „Öffnen“ führt über `termin.php`, das die Adresse beim Klick über die Quelle auflöst, so trifft ein Termin auch nach dem Anlegen eines Berichts die richtige Seite. Eine inzwischen erledigte Fälligkeit führt auf „Meine Lernenden“ bzw. „Meine Lehre“.
- **`task\sync_termine`** (stündlich) und **`api::termine_nachfuehren()`** für das sofortige Nachführen nach einer Handlung in einer Quelle. Ein Fehler dabei lässt die Handlung nie scheitern.
- **Einstellung *Fälligkeiten im Kalender*** (`kalender_termine`, Standard an).
- **Datenschutz**: Die Termine zu den Fälligkeiten einer lernenden Person stehen in ihrem Export und verschwinden mit ihren Zuordnungen (`zuordnung_retention_service::loesche_fuer_lernende()`), direkt aus der Tabelle, damit ihr Name nicht im Protokoll landet. Bei der Deinstallation werden alle Termine entfernt.

## [1.0.1] — 2026-10-22

### Hinzugefügt

- **`nachweis\faelligkeit::ist_ueberfaellig()` und `::ueberfaellig_ab()`**: eine gemeinsame Regel, ab wann eine Frist überschritten ist, für dieses Plugin und die aufsetzenden. Bildungsbericht und Lerndokumentation brauchen sie beide.

### Geändert

- **Überfällig erst ab dem Tag nach der Frist**, in „Meine Lernenden“ und „Meine Lehre“. Eine Frist auf Mitternacht (ein Datum ohne Uhrzeit, etwa die Frist für den nächsten Lerndoku-Eintrag) galt bisher schon am Fälligkeitstag selbst als überfällig, eine Frist mitten am Tag ab dieser Uhrzeit. Der Fälligkeitstag zählt jetzt ganz zur Frist, in der Zeitzone des Servers. Semesterenden (letzte Sekunde des Tages) verhalten sich wie bisher.

## [1.0.0] — 2026-10-18

### Geändert

- **Stabil**: `MATURITY_STABLE`, freigegeben für den Betrieb. Der Funktionsumfang entspricht 0.14.2; das GitHub-Release erscheint nicht mehr als Vorabversion.
- **Enthält 0.14.2**: Deren Release-Lauf scheiterte am Test des Benutzermenüs unter Moodle 5.3, ein GitHub-Release für 0.14.2 gibt es deshalb nicht. Der Test holt den Renderer jetzt über `$PAGE->get_renderer('core')`, weil `$OUTPUT` in PHPUnit nur der `bootstrap_renderer` ist und `user_action_menu\link::export_for_template()` ab 5.3 einen `renderer_base` verlangt.

## [0.14.2] — 2026-10-17

### Geändert

- **Moodle 5.3 LTS unterstützt**: `$plugin->supported = [405, 503]`.
- **CI**: Der Test gegen Moodle 5.2 läuft neu gegen Moodle 5.3 (PHP 8.4, MariaDB). Die Datenbank-Services stehen auf PostgreSQL 17 und MariaDB 11.4, den Mindestversionen von Moodle 5.3; der Healthcheck von MariaDB läuft über `healthcheck.sh`, weil das Image ab MariaDB 11 kein `mysqladmin` mehr enthält.

### Behoben

- **Benutzermenü unter Moodle 5.3**: Der Eintrag *Hilfe zur Berufsbildung* entsteht dort über `add_menu_item()` mit `core_user\output\user_action_menu\link`. `add_navitem()` ist ab 5.3 veraltet und meldete eine Deprecation. Moodle 4.5 bis 5.2 nutzen weiter `add_navitem()`.
- **Zuordnungen (Report)**: Die berechneten Spalten *Lehrjahr* und *Teilnahmeart* sind ausdrücklich nicht sortierbar. Ab Moodle 5.3 sind Spalten ohne Angabe sortierbar, sie hätten sich dort nach der internen ID der lernenden Person sortiert.
- **`cli/testdaten.php`** legt Personen unter Moodle 5.3 über `\core\user::create_user()` an, weil `user_create_user()` dort veraltet ist.

## [0.14.1] — 2026-10-14

### Hinzugefügt

- **`admin\bereiche`**: legt die Bereiche unter *Website-Administration ▸ Berufsbildung* an, für dieses Plugin und die aufsetzenden, und hält ihre Reihenfolge fest. Moodle lädt die `settings.php` der lokalen Plugins nach ihrem übersetzten Namen sortiert; bisher hing die Reihenfolge der Bereiche deshalb von der Sprache ab.

### Geändert

- **Website-Administration ▸ Berufsbildung neu gegliedert**: ein Bereich je Fachthema, darin zuerst die Konfiguration, dann die Arbeitsansichten. Jedes „Einstellungen“ ist so durch seinen Bereich eindeutig.
  - *Einstellungen und Datenschutz* heisst neu **Allgemein** und steht zuoberst.
  - *Zuordnungen und Gruppen* heisst neu **Lernende und Zuordnungen**; der Eintrag *Zuordnungen* heisst dort **Zuordnungen zu Berufsbildner/innen** (`admin:zuordnungen`, der Seitentitel bleibt).
  - Der Bereich *Lernbegleitung* entfällt (`admin:lernbegleitung` entfernt). Bildungsbericht und Lerndokumentation legen ab ihren Versionen 0.14.1 bzw. 0.3.1 über `admin\bereiche` je einen eigenen Bereich an, die Probezeiten wandern in den Bereich Bildungsbericht.
  - Die Kategorie-IDs `ausbildungsverwaltung_system`, `_organisation` und `_planung` bleiben, Links auf die Seiten ändern sich nicht.

## [0.14.0] — 2026-10-14

### Hinzugefügt

- **Hilfe: Zielgruppe üK-Kursleitungen** (`hilfe\abschnitt::KURSLEITUNG`) für die Anleitungen von `local_uekkn`, die im Moodle-Kurs arbeiten. Sie steht zwischen Berufsbildner/innen und Ausbildungsplanung.
- **Hilfe: Reihenfolge innerhalb einer Zielgruppe** (`hilfe\abschnitt::$reihenfolge`, optional, Standard 0), damit Lernende die Anleitungen in der Reihenfolge ihres Alltags lesen: Meine Lehre, Lerndokumentation, Bildungsbericht, üK.

### Geändert

- **Hilfe in der Du-Form**: alle Anleitungen und die Texte der Hilfeseite sprechen mit du an, auch die für Berufsbildner/innen, Planung, Leitung und Administration. Ebenso die Oberflächentexte von `local_berufsbildung` und `local_uekkn` (Meldungen, Hinweise, Hilfetexte der Formulare).

## [0.13.0] — 2026-10-14

### Hinzugefügt

- **Hilfe zur Berufsbildung** (`hilfe.php`, `hilfe\sammlung`, `hilfe\abschnitt`): eine Seite mit den Anleitungen aller Plugins der Berufsbildung, gegliedert nach Zielgruppe, und jede Person sieht nur die Anleitungen zu dem, was sie öffnen kann. Dieses Plugin bringt zwölf Anleitungen mit, unter anderem zu Lehrjahr und Semester, zum Versetzungsplan, zum Kompetenzraster, zu *Meine Lehre*, *Meine Lernenden*, Ausbildungsblöcken, Zuordnungen und Aufbewahrungspflichten. Die Texte gibt es nur auf Deutsch und sie stehen als Templates unter `templates/hilfe/`.
- **Einstiege**: *Hilfe zur Berufsbildung* im Benutzermenü (Hook `core_user\hook\extend_user_menu`), sobald die Seite für die Person etwas enthält, dazu eine Schaltfläche *Hilfe* neben der Überschrift der Seiten dieses Plugins, die zum passenden Abschnitt springt (`output\hilfe_link`).
- **Callback für aufsetzende Plugins**: `<plugin>_berufsbildung_hilfe()` liefert weitere Abschnitte, siehe README, Abschnitt *Hilfe für Benutzer/innen*.

### Geändert

- `hook_callbacks::sieht_meine_lehre()` und `hook_callbacks::sieht_meine_lernenden()` fassen die Bedingungen der beiden Einstiege zusammen, damit Navigation und Hilfe dieselbe Regel nutzen.

## [0.12.0] — 2026-10-14

### Hinzugefügt

- **Ausbildungsblöcke löschen** (`block_loeschen.php`, `service\block_loesch_service`): In der Blockübersicht entfernt „Löschen“ einen falsch, doppelt oder nur vorläufig angelegten Block nach Rückfrage endgültig, samt seiner Kompetenzzuordnungen und seiner geplanten Einsätze. Die Rückfrage nennt, wie viele geplante Einsätze welcher Zahl Lernender mitgehen. Hat in dem Block schon ein Einsatz begonnen (Beginn heute oder früher), ist die Schaltfläche ausgegraut und der Block lässt sich nur deaktivieren; Raster, Lerndokumentation und Einsatzübersicht behalten so ihren Bezug. Enthält der nächste Versetzungsplan den Block noch, legt der Import ihn samt Einsätzen neu an.

## [0.11.0] — 2026-10-14

### Geändert

- **Wahlpflicht mit Wegen und einzelnen Handlungskompetenzen** (Einstellung `beruf_wahlpflicht_anzahl`, neu `wahlpflicht_vorgabe`): Eine Gruppe kann statt eines Bereichs einzelne HK nennen (`d.06`), und `|` trennt Wege, von denen einer genügt. Damit lässt sich die Vorgabe des Polymechanikers hinterlegen: `PM_EFZ=d.06:1 | b,c,d:2; d:1` heisst d6, oder zwei aus b5–b9, c5, c6, d4–d9, davon eine aus d. Gruppen eines Wegs dürfen ineinanderliegen (`d` in `b,c,d`); die Kachel auf *Meine Lernenden* zählt dann nicht mehr einfach zusammen, sondern nennt, was auf dem kürzesten Weg noch fehlt. Das Raster zeigt bei mehreren Wegen je Weg eine Überschrift mit eigenem Häkchen. Bestehende Einträge rechnen unverändert.
- **API**: `api::get_wahlpflicht_gruppen_for_beruf()` wird durch `api::get_wahlpflicht_vorgabe_for_beruf()` ersetzt (liefert `?wahlpflicht_vorgabe`), `kompetenzraster::render()` nimmt statt `$wahlpflichtgruppen` den Parameter `$wahlpflicht`. Kein aufsetzendes Plugin nutzt die alte Methode. `raster_kompetenz` trägt neu das Kürzel der HK.
- **Einrichtungsprüfung**: Hinweis, wenn sich zwei Gruppen desselben Wegs überschneiden, ohne dass die eine in der anderen liegt.

## [0.10.0] — 2026-10-12

### Geändert

- **Reiter statt Aufklappmenü** (neu `output\seitennavigation`): *Meine Lehre* und *Meine Lernenden* sind in der Hauptleiste wieder direkte Links. Was aufsetzende Plugins darunter melden, etwa „Verlauf über die Lehre“, steht als Reiter oben auf der Seite, neben dem Reiter „Übersicht“. Nur *Berufsbildung* bleibt aufklappbar, weil es keine eigene Seite hat. Aufsetzende Plugins zeigen dieselben Reiter auf ihren Zielseiten mit `seitennavigation::render()` und halten mit `seitennavigation::markiere_hauptleiste()` den Eintrag in der Hauptleiste aktiv.
- **Ausbildungsblöcke als Reiter** auf *Meine Lernenden* statt als Schaltfläche in der Filterzeile, für alle mit `local/berufsbildung:manageblocks`. `bloecke.php` zeigt die Reiter ebenfalls, wenn die Person eigene Lernende hat; sonst bleibt es die Seite aus dem Admin-Baum. Der Sprachstring `meine_lernenden:bloecke` entfällt.

## [0.9.1] — 2026-10-08

### Geändert

- **Kohorten mit Lerndokumentation zuweisen statt eine ausschliessen** (Einstellung `kohorten_lerndokumentation`, `api::ist_lerndokumentation_erforderlich()`, neu `api::get_kohorten_lerndokumentation()`): Statt einer Kohorte „ohne Lerndokumentation“ werden jetzt die Kohorten gewählt, deren Mitglieder eine Lerndokumentation führen; die Mitgliedschaft in einer davon genügt. Wer in keiner ist, hat keinen Lerndokumentations-Tab, keine Erinnerungen und keine Fälligkeiten; Bildungsbericht und üK-Noten laufen unverändert. Ohne Auswahl (Standard) führen weiterhin alle eine Lerndokumentation, ausser externen üK-Teilnehmenden. Massgebend bleibt die Mitgliedschaft heute.
- **Upgrade**: Die alte Einstellung `kohorte_ohne_lerndokumentation` entfällt. Sie lässt sich nicht umrechnen, weil das Gegenteil einer Kohorte keine Kohorte ist. War sie gesetzt, die Kohorten mit Lerndokumentation nach dem Upgrade neu zuweisen; bis dahin führen alle eine.

## [0.9.0] — 2026-10-08

### Hinzugefügt

- **Aufklappbare Menüs in der Hauptnavigation** (`hook_callbacks::primary_extend()`, `navigation\menuepunkt`): Aufsetzende Plugins melden Menüpunkte über den Callback `<plugin>_berufsbildung_navigation()` in ihrer `lib.php`, nur solche, die die angemeldete Person öffnen darf. *Meine Lehre* und *Meine Lernenden* werden aufklappbar, sobald es Unterpunkte gibt; ihr erster Punkt führt auf die bisherige Seite. Neu ist das Menü *Berufsbildung* mit den Übersichten über alle Lernenden für die Leitung. Es erscheint nur, wenn mindestens ein Punkt gemeldet wird. Scheitert der Callback eines Plugins, fehlen nur dessen Punkte.

## [0.8.6] — 2026-10-07

### Geändert

- **Ausbildungsblöcke nach Beruf** (`bloecke.php`): Je Beruf eine eigene Tabelle, innerhalb nach Nummer natürlich sortiert (B2 vor B10); berufsübergreifende Blöcke stehen zuletzt. Neben dem Beruf zeigt ein Badge, wie viele Leistungskriterien noch in keinem Block vorkommen. Die Zahl der LK je Block kommt aus einer Abfrage statt einer je Block.
- **Leistungskriterien je Block** (neue Seite `lk_abdeckung.php`, `service\lk_abdeckung_service`, `output\lk_abdeckung`): Über „LK-Übersicht“ beim Beruf stehen alle Leistungskriterien des Rahmens, gegliedert wie im Bildungsplan, und daneben die Blöcke, die sie vermitteln – selbst oder über die ganze Handlungskompetenz. Ein Filter zeigt nur die LK, die noch in keinem Block vorkommen. Wie im Kompetenzraster zählen nur aktive betriebliche Blöcke; inaktive und nicht betriebliche stehen gekennzeichnet daneben.
- **Block kopieren** (`block_bearbeiten.php?kopie=…`, `service\block_kopie_service`): Neben „Bearbeiten“ legt „Kopieren“ einen neuen Block mit den Angaben des bestehenden an; die Nummer wird neu vergeben. Die Kompetenzzuordnung kommt mit, soweit sie im Rahmen des Berufs des neuen Blocks steht. Was nicht dazu passt, wird nicht übernommen, und die Meldung nennt die Zahl.
- **Einrichtungsprüfung** (`bloecke.php`, `service\einrichtung_pruefung`): Oberhalb der Blöcke steht je Beruf, was dem Kompetenzraster der Lernenden fehlt – kein oder ein nicht vorhandener Kompetenzrahmen, keine Blöcke, kein aktiver betrieblicher Block mit Kompetenzen. Als Hinweis dazu: Kompetenzen in inaktiven oder nicht betrieblichen Blöcken (sie zählen im Raster nicht) und Wahlpflicht-Handlungskompetenzen ohne verlangte Anzahl.
- **Planungshilfe im Kompetenzraster** (`api::get_bloecke_je_kompetenz()`, `kompetenzraster::render(vorschlaege: …)`): Fehlt ein Leistungskriterium im Plan einer Person, nennt der LK-Dialog die Blöcke, in denen es vorkäme („Kommt vor in: B4 Montage, B7 Labor“). Bei einer Handlungskompetenz ohne LK steht der Hinweis direkt in der Zelle. Nur ein Vorschlag; welcher Einsatz geplant wird, entscheidet die Ausbildungsplanung.

### Code

- **README nachgeführt**: Kompetenzraster mit vier Ständen und LK-Dialog, Blockverwaltung mit LK-Übersicht, Kopieren und Einrichtungsprüfung, Einstellung „Anzahl Wahlpflicht-Handlungskompetenzen je Beruf“, Version.
- **Konzept korrigiert** (`docs/konzept.md`, Abschnitt 3): „Zuordnungen werden nie gelöscht“ widersprach Architekturregel 2. Jetzt stehen die drei Fälle, in denen endgültig gelöscht wird: falsch erfasst, Aufbewahrungsfrist abgelaufen, Konto der lernenden Person gelöscht. Beim Konto einer Berufsbildner/in enden laufende Zuordnungen nur.
- **Ungenutzte Darstellung entfernt**: `output\luecken_liste` samt Template, Styles und vier Sprachstrings. Seit „Meine Lernenden“ ohne Lückenliste läuft, nutzte sie keine Seite mehr. `api::get_luecken_nach_bereich()` bleibt.
- **Behat-Test für „Meine Lernenden“** (`tests/behat/meine_lernenden.feature`, Generator-Entität `assignments`): Badges für offene Pflicht- und Wahlpflicht-HK, Zusammenfassung, Raster mit Planungshilfe und dass fremde Lernende nicht erscheinen.

## [0.8.5] — 2026-10-07

### Geändert

- **Häkchen erst bei vollständiger Handlungskompetenz** (`raster_kompetenz::anzeigestand()`, `kompetenzraster`): Das Raster unterscheidet vier Stände: vollständig (alle Leistungskriterien kamen vor, Häkchen, kräftige Fläche), teilweise (Sanduhr, mittlere Fläche), nur eingeplant (Kalender, helle Fläche) und nicht im Plan (weiss). Bisher bekam eine HK das Häkchen, sobald ein einziges LK vorkam. Zusammenfassung, Zeilenzahl („1 von 3 Pflicht vollständig“) und Wahlpflicht-Zeilen zählen nach den neuen Ständen; eine Wahlpflicht-Gruppe ist erst erfüllt, wenn genug HK vollständig sind. Das Badge „x noch offen“ zählt weiterhin HK, von denen kein LK im Plan steht.
- **Wo ein Leistungskriterium vorkam oder geplant ist** (`raster_kompetenz::$lkeinsaetze`, `plan_service::get_kompetenzen_je_einsatz()`): Der LK-Dialog nennt je Leistungskriterium Block und Kalenderwochen der Einsätze, z. B. „Werkstatt, KW 28–32“.

## [0.8.4] — 2026-10-06

### Geändert

- **Kompetenzraster zeigt den Stand als Fläche** (`classes/output/kompetenzraster.php`, `templates/kompetenzraster.mustache`, `styles.css`): Die Zellenfläche zeigt jetzt den Ausbildungsstand in Türkis – kräftig gefüllt „bereits vorgekommen“, hell gefüllt „später eingeplant“, weiss „nicht im Plan“. Pflicht oder Wahlpflicht steht als schmaler Streifen oben in der Zelle, in den Farben des Bildungsplans. Bisher belegte die Pflicht/Wahlpflicht-Farbe die ganze Fläche, und der Stand war nur an einem kleinen Symbol zu erkennen.
- **Zahlen im Raster beschriftet**: Die Zusammenfassung trennt „bereits vorgekommen“, „später eingeplant“ und „nicht im Plan“ („14 Pflicht-Handlungskompetenzen: 3 bereits vorgekommen, 5 später eingeplant, 6 nicht im Plan“). Je Zeile steht „1 von 3 Pflicht bereits vorgekommen“ statt „1 von 3“.
- **Hinweis statt „0 von 14“**: Kommt keine Handlungskompetenz im Plan vor, erklärt das Raster den Grund – meist fehlt die Kompetenzzuordnung der Ausbildungsblöcke. Wer Blöcke pflegen darf, bekommt einen Link dorthin. Ohne Versetzungsplan sagt der Hinweis das.
- **Leistungskriterien je Zelle im Raster** (`raster_analyse`, `raster_kompetenz::$leistungskriterien`, `plan_service::get_zugeordnete_kompetenzen()`): Eine Handlungskompetenz gilt weiterhin als vorgekommen, sobald eines ihrer Leistungskriterien in einem Einsatz vorkommt. Neu zeigt die Zelle, wie weit sie ist („2 von 4 LK vorgekommen, 1 eingeplant“). Ein Klick darauf öffnet einen Dialog mit allen Leistungskriterien samt Text, gruppiert nach „Fehlt noch“, „Später eingeplant“ und „Bereits vorgekommen“ (`amd/src/kompetenzraster.js`). Ohne JavaScript klappt die Liste in der Zelle auf. Ist eine Handlungskompetenz als Ganzes einem Block zugeordnet, zählen alle ihre LK.
- **Kompetenzauswahl: Zugeordnetes lässt sich abwählen** (`block_kompetenzen.php`, `templates/kompetenz_auswahl.mustache`): Bereits zugeordnete Kompetenzen stehen angekreuzt in der Auswahl; abwählen und „Auswahl speichern“ entfernt sie. Ein Suchfilter entfernt dabei nichts, was er ausgeblendet hat. Die Auswahl bleibt auch stehen, wenn alles zugeordnet ist.
- **Kompetenzauswahl zählt Leistungskriterien** (`kompetenz_auswahl::stand()`): Der Bereichskopf zeigt „12 von 40 LK“ statt „1 von 7 HK“. Eine Handlungskompetenz ist kaum je ganz in einem Block, die LK zeigen den Fortschritt. Unter einer als Ganzes zugeordneten HK zählen alle ihre LK.

- **Wahlpflicht-Soll je Gruppe von Bereichen** (Einstellung „Anzahl Wahlpflicht-Handlungskompetenzen je Beruf“, `api::get_wahlpflicht_gruppen_for_beruf()`, `wahlpflicht_gruppe`): Der Bildungsplan verlangt eine Anzahl Wahlpflicht-Handlungskompetenzen, oft aus bestimmten Bereichen – etwa eine aus a, b und c zusammen und eine aus d. Das lässt sich als `AU_EFZ=a,b,c:1; d:1` hinterlegen, `AU_EFZ=3` gilt für den ganzen Beruf. Das Raster zeigt je Gruppe eine Zeile („Wahlpflicht aus a, b, c: verlangt 1, bereits vorgekommen 1, später eingeplant 0“) und markiert erfüllte Gruppen. Ohne Eintrag bleibt alles wie bisher.
- **Offene Wahlpflicht auf der Kachel** (`lernenden_kachel`, `wahlpflicht_gruppe::stand()`/`offen()`): Neben „x noch offen“ (Pflicht) steht auf „Meine Lernenden“ ein Badge „1 Wahlpflicht offen“, solange eine verlangte Wahlpflicht-Handlungskompetenz noch nicht vorkam. Die Zusammenfassung „… mit offenen Lücken“ zählt solche Personen mit. Raster und Kachel zählen mit derselben Methode.
- **„Meine Lernenden“ ohne Lückenliste**: Je Person steht nur noch das Raster. Was fehlt, zeigen die weissen Zellen und je Zelle der Dialog; die Zahl der fehlenden Pflicht-Handlungskompetenzen trägt weiterhin das Badge der Kachel.
- **Kompetenzraster mit wenigen Datenbankabfragen** (`plan_service`, `raster_analyse`): Für eine Person mit acht Einsätzen und 90 zugeordneten Leistungskriterien brauchte das Raster 548 Lesezugriffe, auf „Meine Lernenden“ mit zehn Personen über 5000. Jetzt sind es 11 je Person, unabhängig von der Zahl der Leistungskriterien.

### Code

- **Konzept nachgeführt** (`docs/konzept.md`, neuer Abschnitt 5.9): Kompetenzraster, Stand je HK und LK, Pflicht und Wahlpflicht mit Wahlpflicht-Gruppen, die zugehörigen API-Methoden und Wertobjekte. Abschnitt 4 verweist für die vollständige API auf `classes/api.php`.
- **PHPUnit-Attribute** (`#[CoversClass]`, `#[DataProvider]`) neben den Docblock-Angaben: PHPUnit 12 liest die Docblocks nicht mehr. Die Docblocks bleiben für PHPUnit 9 unter Moodle 4.5.
- **Keine Warnungen des Code-Checkers mehr**: 49 Warnungen behoben (zu lange Zeilen, Kommentare in Kleinschreibung, fehlende Docblocks an Test-Hilfsmethoden, überflüssige `MOODLE_INTERNAL`-Prüfungen). Die CI läuft den Code-Checker jetzt mit `--max-warnings 0`, damit es so bleibt.

### Tests

- Behat-Szenarien für das Raster auf „Meine Lehre“ und für das Abwählen in der Kompetenzauswahl. Der Behat-Generator legt dafür auch Lernende mit Beruf und Jahrgang sowie Einsätze an.

## [0.8.3] — 2026-10-06

### Geändert

- **Kompetenzauswahl zeigt den Zuordnungsstand** (`classes/output/kompetenz_auswahl.php`, `templates/kompetenz_auswahl.mustache`, `styles.css`): „zugeordnet“ ist ein grünes Badge mit Haken, die Zeile ist leicht grün hinterlegt. Bisher ging das hellgraue Badge zwischen den Code-Badges unter. Ist eine Handlungskompetenz als Ganzes zugeordnet, tragen ihre Leistungskriterien „über c.02 abgedeckt“ statt einer Checkbox. Sind nur einzelne Leistungskriterien zugeordnet, zeigt die Handlungskompetenz „2 von 5 LK“, und der zugeklappte Aufklapper nennt die Zahl der zugeordneten. Der Bereichskopf zählt die ganz und teilweise zugeordneten Handlungskompetenzen („3 von 6 HK, 2 teilweise“). Was eine neue Zuordnung nicht mehr ändern würde, ist auch beim Speichern nicht mehr wählbar (`kompetenz_auswahl::stand()`).

- **Suche in der Kompetenzauswahl versteht Listen** (`kompetenz_auswahl::suchbegriffe()`, `amd/src/kompetenz_suche.js`): Mehrere Begriffe, durch Komma, Semikolon oder Zeilenumbruch getrennt, gelten als „oder“. So lässt sich die LK-Liste eines Arbeitsplatzes aus einer Tabelle einfügen (z. B. „AU b4 01, AU b4 02 1-2, MEM 02 01“) und dann von Hand ankreuzen. Eine aus Excel kopierte Spalte wird beim Einfügen zu einer Kommaliste. Codes ohne Treffer stehen unter „Nicht gefunden:“. Die Suche trifft jetzt auch im Browser den Bereich selbst, wie bisher schon der Serverfilter.

### Behoben

- **Veraltete Bootstrap-4-Klassen** (`block_kompetenzen.php`, `meine_lernenden.php`, `zuordnung_import_vorschau.php`, `templates/einsatz_karte.mustache`, `templates/luecken_liste.mustache`, `styles.css`): Moodle 5.x markiert `mr-1`, `ml-1`, `ml-2`, `font-weight-bold` und `custom-select` als veraltet. Abstände und Fettschrift kommen jetzt aus eigenen Regeln in `styles.css`, weil die Bootstrap-5-Namen (`me-1`, `fw-bold`) unter Moodle 4.5 fehlen. Die Klasse des Beruf-Filters setzt `html_writer::select()` selbst passend zur Version.

### Entfernt

- **Intensität einer Kompetenzabdeckung** („Schwerpunkt“ / „teilweise“): Sie wurde gespeichert, aber nirgends ausgewertet, weder in Lückenanalyse und Raster noch über die API. Auswahl, Tabellenspalte und Sprachstrings fallen weg, das Feld `local_berufsbildung_block_lk.intensitaet` wird beim Upgrade gelöscht.

## [0.8.2] — 2026-10-06

### Geändert

- **Kopfbereich auf „Meine Lernenden“ in einer Zeile** (`meine_lernenden.php`, `styles.css`): Suche, Beruf und „Filtern“ stehen links nebeneinander, „Ausbildungsblöcke verwalten“ steht zurückhaltend rechts in derselben Zeile. Die Zusammenfassung folgt direkt darunter. Bisher brach die Filterzeile um, obwohl daneben Platz frei war. „Filtern“ hat jetzt die Primärfarbe, hellgrau gefüllt wirkte die Schaltfläche deaktiviert. Ohne zugeordnete Lernende erscheint die Karte nur noch, wenn die Person Ausbildungsblöcke verwalten darf.
- **Kacheln auf „Meine Lernenden“ bündig** (`templates/lernenden_kachel.mustache`, `styles.css`): Die Semesterleiste hat eine eigene Spalte mit fester Breite, die Kennzahlen stehen rechtsbündig, „überfällig“ zuvorderst. Damit verschiebt sich keine Spalte, wenn das Badge auftaucht oder wegfällt. Bei externer Teilnahme steht „Extern · nur üK“ an der Stelle der Leiste. „Notiz“ liegt auf einer Mittellinie mit Badges und Chevron und hat die Primärfarbe statt grau. Schmal rutscht die Leiste in eine zweite Zeile, statt den Button zu überdecken.
- **„0 Tätigkeiten“ zurückgenommen** (grau statt schwarz), damit eine Null nicht gleich laut wirkt wie eine Zahl, die etwas aussagt.

### Behoben

- **„1 Tätigkeiten“** heisst jetzt „1 Tätigkeit“ (neuer String `meine_lernenden:taetigkeiten_eine`).
- **„überfällig“ schlecht lesbar**: In Bootstrap 4 (Moodle 4.5) setzt `bg-danger` nur den Hintergrund, die Schrift blieb dunkel auf Rot. Das Badge hat jetzt `text-white`.
- **„Meine Lehre“ schmal**: Der Hinweis „Nächster Eintrag fällig bis …“ steht linksbündig unter der Schaltfläche, statt rechtsbündig darunter zu hängen.

## [0.8.1] — 2026-10-06

### Hinzugefügt

- **Kohorte „ohne Lerndokumentation“** (Einstellung `kohorte_ohne_lerndokumentation`, `api::ist_lerndokumentation_erforderlich()`): Mitglieder der gewählten Kohorte führen keine Lerndokumentation, etwa höhere Lehrjahre, die nur mit dem Bildungsbericht einsteigen. Weil `local_lerndokumentation` Rechte, Tab, Erinnerungen, Fälligkeiten, Export und Abschluss über diese Methode prüft, gilt das dort ohne eigene Änderung. Bildungsbericht und üK-Noten fragen sie nicht ab und laufen unverändert. Massgebend ist die Mitgliedschaft heute, ohne Stichtag: Kohorten kennen keine Historie. Erfasste Einträge bleiben gespeichert, sind aber nicht sichtbar, solange die Person Mitglied ist. Ohne Auswahl (Standard) ändert sich nichts.

### Geändert

- Die Beschreibung des Profilfelds Lehrbeginn nennt jetzt alle Wirkungen: Beginn der Probezeit sowie ab wann Bildungsbericht und Lerndokumentation für die Person gelten (`local_bildungsbericht` 0.11.1, `local_lerndokumentation` 0.2.1). Sie warnt davor, das Feld als Starttag im System zu verwenden, weil das Datum eine Probezeit eröffnet.

## [0.8.0] — 2026-10-05

### Hinzugefügt

- **Rolle „Leitung Berufsbildung“** (`berufsbildung_leitung`, `db/install.php`, Upgrade-Schritt `2026100500`): Systemrolle für die Leitung Berufsbildung, die ohne eigene Zuordnung über alle Lernenden hinweg liest. Sie trägt selbst keine Capabilities, die vergeben die aufsetzenden Plugins; als Erstes erhält sie `local/uekkn:viewjahrgaenge` (üK-Noten je Jahrgang). Sie wird nie automatisch zugewiesen. Die Rolle Manager/in darf sie global vergeben (`role_matrix_service`). Bewusst getrennt von `berufsbildung_planung`, die jede Person mit laufender Zuordnung automatisch erhält.
- **Leitungsrolle übersteht „Rolle zurücksetzen“** (`service\leitungsrolle_service`, `observer`, `db/events.php`): Ohne Archetyp setzte Moodle die Rolle auf nichts zurück, mit allen Rechten und dem Kontextlevel. Die Leitung verlor ihre Seiten, und die Rolle war global nicht mehr zuweisbar. Jetzt werden Kontextlevel und Rechte wiederhergestellt, sobald der Rolle eine Capability entzogen wird, zusätzlich stündlich im Task `sync_role_assignments`. Die Rechte melden die aufsetzenden Plugins über den Callback `<plugin>_berufsbildung_leitung_capabilities()`. Ein auf „Verhindern“ oder „Verbieten“ gesetztes Recht bleibt entzogen.

### Geändert

- **`role_matrix_service::synchronisiere()` nimmt optional die nachzutragenden Rollen**: Ein Upgrade-Schritt für eine neue Rolle trägt nur diese in die Allow-Matrizen ein, damit eine von Hand entfernte Erlaubnis der übrigen Rollen nicht zurückkommt.

## [0.7.0] — 2026-10-04

Erste Beta (`MATURITY_BETA`): funktional vollständig und für einen begleiteten Pilotbetrieb mit echten Daten freigegeben, noch nicht für den allgemeinen Betrieb.

### Hinzugefügt

- **`api::get_aufbewahrungsende()`**: Zeitpunkt, ab dem die automatische Retention-Löschung greift (Ausbildungsende plus `retention_monate`). Bisher nur innerhalb von `aufbewahrungsfrist_abgelaufen()` berechnet, das jetzt darauf aufsetzt. `local_lerndokumentation` nennt damit im automatischen Abschlussexport, wann die Daten verschwinden.

### Sicherheit

- **Zuordnungen ändern verlangt `:managezuordnung`** (`zuordnung_anlegen.php`, `zuordnung_beenden.php`, `zuordnung_import.php`, `zuordnung_import_vorschau.php`): Die vier Seiten prüften über `admin_externalpage_setup()` nur `:viewzuordnung`. Die Übersicht blendete die Schaltflächen zwar ohne `:managezuordnung` aus, über die direkte URL konnte aber auch eine Person mit reinem Leserecht Zuordnungen anlegen, beenden oder importieren. Jetzt prüfen die Seiten wie bereits `zuordnung_loeschen.php` zusätzlich `:managezuordnung`. Mit den Standardrollen ändert sich nichts, weil beide Rechte nur die Rolle Manager/in hat.
- **`cli/testdaten.php` nur noch auf Entwicklungssystemen**: Das Skript legt Testkonten mit dem bekannten Passwort `Test1234!` an und wurde mit dem Plugin ausgeliefert. Es bricht jetzt ab, wenn die Debug-Meldungen nicht auf DEVELOPER stehen, und ist über `export-ignore` in der neuen `.gitattributes` nicht mehr Teil der Release-ZIP. Dasselbe gilt für `.github/`, sodass `git archive` ohne Ausschlussliste ein installierbares Paket erzeugt.

### Behoben

- **Teilnahmeart im Datenschutz-Provider** (`privacy\provider`): `local_berufsbildung_teilnahmeprofil` war weder in den Metadaten deklariert noch im Export enthalten. Die Tabelle erscheint jetzt in beidem und zählt bei der Suche nach Kontexten und Personen mit. Gelöscht wurde sie schon bisher zusammen mit den Zuordnungen.
- **Wer Ausbildungsblöcke zuletzt geändert hat, im Datenschutz-Provider**: `local_berufsbildung_block` und `local_berufsbildung_block_lk` galten als reine Ausbildungsstruktur ohne Personendaten, speichern in `usermodified` aber die bearbeitende Person. Moodles Tabellenprüfung (`core_privacy\privacy\provider_test::test_table_coverage`) schlug deshalb fehl. Beide Tabellen sind jetzt deklariert, erscheinen im Export der bearbeitenden Person („Von mir zuletzt geänderte Ausbildungsblöcke“) und werden bei einer Löschanfrage wie die Planimporte anonymisiert (`provider::anonymisiere_bearbeitungsspuren()`, vorher `anonymisiere_planimporte()`).

### Geändert

- **GitHub-Release mit ZIP bei jedem Versionssprung** (Job `release` in der CI): Ändert ein Push auf `main` `$plugin->release`, entsteht nach grüner CI der Tag `v<release>` und ein Release mit dem installierbaren ZIP `local_berufsbildung-v<release>.zip`; die Notizen sind der CHANGELOG-Abschnitt der Version. Tags müssen nicht gepusht werden. Nicht stabile Versionen erscheinen als Vorabversion. Von Hand gestartet, holt der Workflow ein fehlendes Release zur aktuellen Version nach.
- **„Meine Lehre“ steht vor Lehrbeginn und nach dem Abschluss in der Navigation** (`hook_callbacks::primary_extend()`): Bisher nur während der laufenden Lehre, obwohl die Seite auch „Lehre beginnt erst“ und den Rückblick nach dem Abschluss zeigt. Massgebend ist jetzt `api::get_ausbildungsphase()`: Der Eintrag fehlt nur ohne Beruf und Jahrgang im Profil (`PHASE_UNBEKANNT`) und für externe üK-Teilnehmende.
- **Konto einer Berufsbildner/in gelöscht: Zuständigkeit endet** (`zuordnung_service::beende_fuer_geloeschtes_konto()`, aufgerufen aus `privacy\provider`): Bisher blieben ihre Zuordnungen und Kohorten-Links unverändert bestehen, nur die einer gelöschten lernenden Person wurden entfernt. Jetzt enden laufende Zuordnungen, noch nicht begonnene werden gelöscht und Kohorten-Links deaktiviert, damit der Kohorten-Abgleich keine neuen Zuordnungen für das gelöschte Konto anlegt. Beendete Zuordnungen bleiben als Ausbildungshistorie der lernenden Person, bis deren Aufbewahrungsfrist abläuft.
- **Live-Suche der Kompetenzauswahl als AMD-Modul** (`amd/src/kompetenz_suche.js`, vorher `js/kompetenz_suche.js`): Moodle verlangt JavaScript als AMD- bzw. ES-Modul. Bisher war es bewusst eine einfache Datei, weil das Plugin keine Build-Kette hatte und `amd/build` unbemerkt veralten könnte. Gebaut wird jetzt mit Moodles Grunt (Anleitung in der README), und die CI prüft mit `moodle-plugin-ci grunt`, dass `amd/build` zu `amd/src` passt. Verhalten unverändert; `block_kompetenzen.php` lädt das Modul über `js_call_amd()`, die Versionsangabe gegen den Browser-Zwischenspeicher entfällt, weil Moodle AMD-Module selbst versioniert.
- **Repository nach den Moodle-Vorgaben**: Lizenztext in `COPYING.txt`, `$plugin->supported = [405, 502]` passend zur CI-Matrix, `.gitignore` für die von Moodle erzeugten `phpunit.xml`, `CLAUDE.md` und `.claude/` per `export-ignore` nicht mehr im Release-ZIP. Neu `pix/icon.svg` (Moodle-Icon, erscheint in der Plugin-Übersicht) und `pix/logo.svg` (README).
- **`docs/plan.md` heisst jetzt `docs/konzept.md`** und ist aufgeräumt: Die Datei beschreibt das umgesetzte Konzept, keinen Plan mehr, und gehört wie die ganzen Ordner `docs/` und `beispiele/` nicht mehr zur Release-ZIP. Wo die Oberfläche (Versetzungsplan-Import, Webservice-Beschreibung) und das README darauf verweisen, zeigen die Links deshalb auf das GitHub-Repository. Die veraltete Verzeichnisstruktur (§10) und die abgeschlossenen Umsetzungsphasen (§12) sind entfallen; die Abschnittsnummern bleiben. Alle offenen Punkte in §13 („Geklärte Fragen“) sind geklärt. Lehrverlängerung und Wiederholung laufen ohne Korrekturfeld über einen angepassten Jahrgang plus Lehrbeginn (§13.2). Dass der Lehrabschluss eine laufende Zuordnung nicht beendet, ist entschieden (§13.4). Das Feld `rolle` ist mit `hauptverantwortlich` und `stellvertretung` beschrieben, wie es der Code schon seit dem ersten Stand kennt. In `docs/schnittstelle_versetzungsplan.md` sind die offenen Punkte (§6) geklärt und entfallen. Neu steht dort, dass der Plan nur laufende Lehrverhältnisse enthält und die erste Lieferung nach einem Lehrabschluss deshalb an der Schwelle scheitern kann. Ausserdem fehlte `rueckgang_bestaetigt` in der Parametertabelle. Im README entfällt der Abschnitt „Was noch fehlt“: Lehrverlängerung und Lehrabschluss stehen als entschiedenes Verhalten bei den Einstellungen bzw. beim Datenschutz, die Grenzen von Behat und CI-Matrix im Abschnitt Entwicklung.

## [0.6.5] — 2026-10-01

### Hinzugefügt

- **Schnellaktionen auf der geschlossenen Kachel von „Meine Lernenden“** (`nachweis\quelle_mit_schnellaktion`, `nachweis\schnellaktion`, `collector::get_schnellaktionen()`): Eine Quelle kann eine Handlung anbieten, die die zuständige Berufsbildner/in jederzeit nebenbei ausführt, etwa eine Notiz zum Bildungsbericht in `local_bildungsbericht` 0.8.0. Die Schaltfläche steht rechts in der Kopfzeile der Kachel, ohne dass die Person aufgeklappt werden muss. Sie liegt ausserhalb von `<details>`, damit sie kein verschachteltes Bedienelement im Umschalter ist. Der Collector prüft wie bei `get_zustaendigen_aktionen()` die heutige Zuständigkeit und setzt den Quellen-Schlüssel selbst. Bringt die Aktion ein AMD-Modul mit, lädt „Meine Lernenden“ es einmal je Seite; ohne JavaScript führt der Link auf die URL der Aktion.

### Geändert

- **Roster-Kachel**: Die Karte (`card mb-3`) liegt jetzt auf einem umschliessenden `<div class="local-berufsbildung-kachel-rahmen">`, nicht mehr auf `<details>` selbst. Aussehen und Verhalten ohne Schnellaktionen bleiben gleich.

## [0.6.4] — 2026-09-30

### Hinzugefügt

- **Abweichender Lehrbeginn je Person** (`api::get_lehrbeginn()`, Einstellung *Profilfeld: Lehrbeginn*): Ein optionales Profilfeld hält den tatsächlichen Beginn des Lehrverhältnisses fest, für eine Lehre, die an einem anderen Tag, in einem anderen Monat oder mit Einstieg in ein späteres Semester beginnt. Gelesen wird ein Datumsfeld oder ein Textfeld mit „15.08.2026“ bzw. „2026-08-15“. Ohne Feld oder bei leerem Wert gilt wie bisher der 1. des Startmonats im Jahrgang (`api::get_ausbildungsbeginn()`). Semester, Ausbildungsstand und Aufbewahrung rechnen unverändert mit Jahrgang und Startmonat, das Datum bestimmt nur den Beginn der Probezeit in `local_bildungsbericht` 0.7.2.

## [0.6.3] — 2026-09-28

### Hinzugefügt

- **`api::get_berufe()`**: alle Beruf-Codes aus dem Beruf-Profilfeld (Auswahloptionen und hinterlegte Werte, wie `serviceeruf_katalog`), damit aufsetzende Plugins eine Auswahlliste anbieten können, statt den Beruf zeichengenau eintippen zu lassen. Genutzt von `local_bildungsbericht` 0.3.0 beim Zuweisen einer Vorlage.

## [0.6.2] — 2026-09-28

### Geändert

- **Teilnahmeart wird in der Zuordnungsübersicht gepflegt, nicht mehr auf „Meine Lernenden“**: Die Schaltfläche „Als extern (nur üK) markieren“ stand im Detail jeder Person direkt unter den Tätigkeiten und stellte mit einem Klick, ohne Rückfrage, Ausbildungsstand, Kompetenzraster und Lerndokumentation ab. Die Teilnahmeart ist Stammdatum der Person, keine Handlung der Betreuung. Die Zuordnungsübersicht zeigt sie jetzt als Spalte „Teilnahmeart“ und bietet je Zeile die passende Umstellung an; `teilnahmeart_setzen.php` fragt vor dem Speichern nach. Auf „Meine Lernenden“ bleibt das Badge „Extern · nur üK“.
- **Tätigkeitenliste ohne Link-Symbol** (`nachweis_liste`), auf „Meine Lehre“ und „Meine Lernenden“: Das Symbol für externe Links war falsch, weil der Link innerhalb von Moodle weiterführt, und wurde je nach Font-Awesome-Version nur als leeres Kästchen dargestellt.

## [0.6.1] — 2026-09-28

### Hinzugefügt

- **Erfassen-Aktion für die zuständige Berufsbildner/in** (`nachweis\quelle_mit_zustaendigen_aktion`, `collector::get_zustaendigen_aktionen()`): das Gegenstück zu `erfassbare_quelle`. Eine Quelle, in der die Berufsbildner/in *für* eine lernende Person erfasst, meldet, was als Nächstes ansteht, etwa den fälligen Bildungsbericht. „Meine Lernenden“ zeigt die Aktion zuoberst im Detail der Person als Schaltfläche, mit dem Hinweis der Quelle darunter. Der Collector prüft die heutige Zuständigkeit, bevor er die Quelle fragt, und setzt den Quellen-Schlüssel selbst. Für die eigene Person gibt es hier nichts, dafür bleibt `get_erfassen_aktionen()`.

## [0.6.0] — 2026-09-27

### Hinzugefügt

- **Gemeinsame PDF-Grundlage `local_berufsbildung\pdf`** für alle PDF-Dokumente der Berufsbildung: `gestaltung` (Schrift, Akzentfarbe, Logo), `dokument` (Laufkopf, Fusszeile mit Seitenzahl) und `zeichnen` (Seitenmasse, Tabellenzeile, Kopfzeile, Gruppenzeile, Infofeld, Wasserzeichen …). Bisher je eine Kopie in `local_uekkn` und `local_bildungsbericht`, die bereits auseinanderliefen. `zeichnen::zusammenhaengend()` setzt einen Block auf demselben Dokumentobjekt zurück (`rollbackTransaction(true)`) statt eine Kopie zurückzugeben.
- **Einstellungen „Gestaltung der PDF-Dokumente“** (Logo, Akzentfarbe) — ein einheitliches Erscheinungsbild für üK-Kompetenznachweise und Bildungsberichte. Upgrade und Installation übernehmen die bisherigen Werte von `local_uekkn`, ersatzweise von `local_bildungsbericht` (`gestaltung::uebernehme_bisherige_einstellungen()`, idempotent, überschreibt keine eigene Einstellung).

## [0.5.8] — 2026-09-27

### Hinzugefügt

- **`api::is_zustaendig_heute_oder_am()`**: zuständig ist, wer es heute oder am Stichtag ist. Die Prüfung für alles, was sich auf einen Zeitraum bezieht (Periode, Bericht, Eintrag) — nur am Stichtag geprüft, kann nach einem Wechsel der ausbildenden Person niemand mehr einen offenen Zeitraum abschliessen. Bisher in `local_bildungsbericht` selbst ausprogrammiert, in `local_lerndokumentation` gefehlt.

## [0.5.7] — 2026-09-27

### Hinzugefügt

- **`faelligkeit::$fuer_lernende`** (optionaler Konstruktorparameter, Standard `true`): Eine Quelle kann eine Fälligkeit als Aufgabe allein der Berufsbildner/in kennzeichnen. „Meine Lehre“ zeigt solche Einträge der lernenden Person nicht an; auf „Meine Lernenden“ bleiben sie sichtbar. Bestehende Quellen verhalten sich unverändert.

## [0.5.6] — 2026-09-25

### Hinzugefügt

- **Ausstehendes je Quelle in „Tätigkeiten"** (`nachweis\quelle_mit_ausstehenden`, Wertobjekt `nachweis\ausstehend`): eine Quelle kann melden, was für die Person noch aussteht — umgesetzt in `local_uekkn` für die üK des Berufs, die noch keinen angezeigten Nachweis haben (geplant, laufend, besucht, noch nicht eingeplant, Wahlpflicht noch nicht gewählt). Die Liste zeigt es blass und ohne Link unter „Noch ausstehend" in der Gruppe der Quelle, auf „Meine Lehre" und „Meine Lernenden". Eine Quelle ohne Nachweise, aber mit Ausstehendem bekommt ihre Gruppe trotzdem — zu Beginn der Lehre ist genau das die Auskunft. Was aussteht und wie der Stand lautet, entscheidet und formuliert die Quelle; das Basis-Plugin zeigt es unverändert.
- `collector::get_ausstehende()` mit derselben Zuständigkeitsprüfung wie `get_nachweise()` (Architekturregel 7): auch das Soll einer Person — welche üK sie noch vor sich hat, wann sie eingeplant ist — geht nur sie selbst und ihre zuständige Berufsbildner/in etwas an. Nach Lehrabschluss fragt „Meine Lehre" nicht mehr danach.

## [0.5.5] — 2026-09-25

### Hinzugefügt

- **`nachweis\quelle_mit_zusammenfassung`**: optionale Schnittstelle, über die eine Quelle eine kurze Zusammenfassung ihrer Nachweise für den Gruppenkopf liefert, etwa den Schnitt der üK-Noten (umgesetzt in `local_uekkn`). Die Rechnung bleibt in der Quelle — `nachweis` kennt weiterhin keine Notenlogik. Abgefragt über `collector::get_zusammenfassungen()`, das die bereits eingesammelten Nachweise entgegennimmt statt einer Personen-ID: die Zuständigkeit ist damit geprüft, und jede Quelle fasst genau das zusammen, was daneben angezeigt wird — bei der lernenden Person also nur, was sie selbst sehen darf.
- `nachweis_liste::eindeutige()`: fasst Nachweise zusammen, die sich nur in `competencyid` unterscheiden.

### Geändert

- **„Tätigkeiten" nach Art des Nachweises gruppiert statt nach Semester** (`nachweis_liste`), auch auf „Meine Lehre": Lerndokumentation, üK-Kompetenznachweise und später der Bildungsbericht haben je ihre eigene Zusammenfassung, die über die anderen nichts aussagt. Die Gruppen stehen in der Reihenfolge der registrierten Quellen; das Semester steht jetzt in jeder Zeile, der Gruppenkopf nennt Anzahl und Zusammenfassung („2 Nachweise · Schnitt 5.5"). „Meine Lernenden" zeigt das Semester ebenfalls.
- **Zeilen der Tätigkeitenliste neu aufgebaut**: Bezeichnung und Ergebnis oben, Datum und Semester darunter, statt einer Reihe aus Link, Symbol, Ergebnis- und Quellen-Badge mit dem Datum am rechten Rand. Das Ergebnis ist beschriftet („Ergebnis 5.5"), bewusst nicht „Note", weil eine Quelle auch „bestanden" liefern darf. Neue Strings `nachweis:ergebnis`, `nachweis:anzahl`, `nachweis:anzahl_eins`.

### Behoben

- **Lerndoku-Einträge standen mehrfach in „Tätigkeiten"**: die Lerndokumentation liefert einen Eintrag je zugeordneter Handlungskompetenz als eigenen Nachweis. Liste und Zähler „X Tätigkeiten" auf „Meine Lernenden" zeigen ihn jetzt einmal; der Provider bleibt unverändert, weil die Zuordnung je Kompetenz für sich richtig ist.

## [0.5.4] — 2026-09-25

### Geändert

- **Versetzungsplan-Zeitleiste neu gestaltet** (`einsatz_timeline_eintraege.mustache`): Kalenderwoche links, Strang in einer eigenen Spalte, Bezeichnung rechts. Abgeschlossene Einsätze und der zurückgelegte Weg stehen gefüllt in der Primärfarbe, kommende als leerer Ring an einer blassen Linie; der laufende Einsatz trägt eine getönte Fläche über die ganze Zeile. Jeder Eintrag zeichnet nur sein Stück bis zum nächsten Punkt, der Strang endet damit am letzten Einsatz. Vorher war er ein `border-left` in voller Textfarbe, auf dem die Punkte mit festen Versätzen sassen, und vergangene und kommende Einsätze waren kaum zu unterscheiden. Im Semesterkopf steht die Anzahl direkt hinter dem Namen statt am rechten Rand, zwischen den Semestern trennt eine Linie.
- **Semesterleiste als Segmentbalken** (`semester_stepper`): ein Segment je Semester, die Lehrjahre durch eine Lücke statt eines Trennstrichs gegliedert, darunter das Lehrjahr ausgeschrieben („2. Lehrjahr"), das laufende hervorgehoben. Dieselbe Farbsprache wie die Zeitleiste; das laufende Semester ist höher als die anderen. Die vorangestellte Legende „Lehrjahr" entfällt samt String `stepper:legende`. Erstmals mit Tests (`tests/output/semester_stepper_test.php`), inklusive erstem und letztem Semester.

## [0.5.3] — 2026-09-24

### Hinzugefügt

- **`api::get_kompetenz_kuerzel()`**: das Kürzel einer Kompetenz aus ihrer ID-Nummer („7777BE b.07" → „b.07"), dieselbe Regel wie im Kompetenzraster (`kompetenz_baum::kuerzel_aus_idnumber()`). Gebraucht von `local_lerndokumentation`, das die Nummern der Handlungskompetenzen im Eintragsformular gleich anzeigen soll wie das Raster — ohne die Regel nachzubauen und ohne auf die Service-Klassen dieses Plugins zuzugreifen.

## [0.5.2] — 2026-09-22

### Hinzugefügt

- **`api::get_aktive_lernende()`**. Es gab bisher keinen Weg, alle aktiven Lernenden aufzuzählen, ohne die Zuordnungstabelle direkt zu lesen — `get_lernende_for()` braucht eine `berufsbildnerid` als Eingabe. Gebraucht von `local_lerndokumentation`, dessen Erinnerungs-Task über alle aktiven Lernenden iterieren muss, auch über solche ohne eigene Periode. Gleiche Stichtagsbedingung wie `is_zustaendig()`. Optionaler Parameter `$ohneuekextern` schliesst üK-externe Personen direkt aus, für aufrufende Plugins, die sie gar nicht erst sehen sollen.

## [0.5.1] — 2026-09-21

### Hinzugefügt

- **Die Suche in der Kompetenzauswahl filtert beim Tippen** (`js/kompetenz_suche.js`). Ergänzung, keine Voraussetzung: ohne JavaScript bleibt das Formular der GET-Filter aus 0.5.0, den `kompetenz_auswahl::filtere()` auswertet — dieselben Regeln, dasselbe Ergebnis. Mit Skript entfällt der Seitenaufbau, und **angekreuzte Kompetenzen bleiben über mehrere Suchen hinweg stehen**; beim Serverfilter gehen sie mit jedem Neuladen verloren. Die Schaltfläche „Suchen" blendet sich aus, sobald das Skript läuft.

  Gesucht wird in `data-suchtext`, nicht im sichtbaren Text: dort ist die Beschreibung auf 120 Zeichen gekürzt. Das Attribut trägt denselben Text, den auch der Serverfilter durchsucht — beide können damit nicht auseinanderlaufen.

  Bewusst eine einfache Datei über `$PAGE->requires->js()` statt eines AMD-Moduls: das Plugin hat keine Build-Kette, ein AMD-Modul bräuchte neben `amd/src` auch ein `amd/build/*.min.js`, und zwei Kopien hält hier nichts synchron. Die Plugin-Version hängt als Parameter an der URL, weil `requires->js()` anders als AMD von sich aus kein Cache-Busting mitbringt.

### Geändert

- `blocklk:suche_keine_treffer` nennt den Suchbegriff nicht mehr. Die Live-Suche blendet dieselbe Meldung ohne Neuladen ein und würde sonst den Begriff des letzten Seitenaufbaus nennen.

## [0.5.0] — 2026-09-21

### Hinzugefügt

- **Suche in der Kompetenzauswahl** (`kompetenz_auswahl::filtere()`). Ein Rahmen hat über 250 Leistungskriterien; wer den Code eines bestimmten kennt, sollte ihn nicht über vier Bereiche und zwei Dutzend Handlungskompetenzen zusammensuchen müssen. Gesucht wird in Bezeichnung, ID-Nummer und Beschreibung, unabhängig von Gross-/Kleinschreibung.

  Der Filter gibt die Gliederung nicht auf: Bereich und Handlungskompetenz bleiben stehen, damit ein Treffer weiterhin seinen Platz im Bildungsplan zeigt. Trifft ein Bereich oder eine Handlungskompetenz selbst, gehört alles darunter dazu — wer „Instandhalten" sucht, meint den ganzen Bereich. Trifft nur ein Leistungskriterium, bleibt von seiner Handlungskompetenz genau dieses übrig, und die Aufklapper öffnen sich, weil ein Treffer hinter einer zugeklappten Zeile das Gegenteil dessen wäre, wofür man sucht.

  Serverseitig als GET-Filter, ohne JavaScript — dasselbe Muster wie die Suche in „Meine Lernenden". Der Filter überlebt das Speichern, damit man nach dem Zuordnen dort weiterarbeitet, wo man war.

## [0.4.16] — 2026-09-20

- **Externe üK-Teilnehmende.** Die Teilnahmeart gehört pro Person zum
  Berufsbildungsplugin, nicht zur gemeinsamen Kohorte. Externe Personen
  erscheinen weiterhin bei ihren Berufsbildner/innen und mit ihren
  üK-Nachweisen, führen aber keine Lerndokumentation und sehen keinen
  Einstieg „Meine Lehre“.
- Externe üK-Teilnehmende stehen im Roster nach allen regulären Lernenden.
- CI: Neue Klassen und API-Methoden erfüllen die Moodle-Code-Checker-Regeln.
- Der Umschalter der Teilnahmeart ist ein kompakter Button ohne zusätzlichen
  Rahmen; er bleibt eine sesskey-geschützte POST-Aktion.
- **Steuerung auf „Meine Lernenden“ gegliedert:** Blockverwaltung, dann
  Filter und die Zusammenfassung direkt darunter. Der Seitenkopf zeigt
  keinen Avatar der betreuenden Person; die Avatare der Lernenden bleiben
  Teil ihrer jeweiligen Zeile.

- **Fälligkeiten sind in den Arbeitskontext integriert.** Sie stehen nicht
  mehr als dritter Einstieg in der primären Navigation: Lernende sehen ihre
  eigenen Fristen in „Meine Lehre“, Berufsbildner/innen im Detail der
  jeweiligen Person. Überfällige Aufgaben sind bereits im geschlossenen
  Header sichtbar. Die bisherige, losgelöste Seite wurde entfernt.

Alle nennenswerten Änderungen an diesem Plugin werden hier festgehalten. Format angelehnt an [Keep a Changelog](https://keepachangelog.com/de/1.0.0/).

## [0.4.7] — 2026-09-17

### Hinzugefügt

- **Der laufende Ausbildungsblock steht in der Roster-Zeile.** Wo jemand gerade ist, war bisher nur nach dem Aufklappen und Scrollen zu sehen — beim Blick auf den Roster ist es die erste Frage. Der Block steht als eigene Spalte fester Breite, damit er über alle Zeilen hinweg bündig ist und sich vergleichen lässt; lange Bezeichnungen werden abgeschnitten und stehen vollständig im Titel. Läuft zum Stichtag kein Einsatz, bleibt die Spalte leer, behält aber ihre Breite. Blocknamen werden je Block einmal geladen, nicht je Person — im Roster stehen typischerweise mehrere Lernende im selben üK.
- **Unter der Erfassen-Schaltfläche in „Meine Lehre" steht ein Hinweis der jeweiligen Quelle.** Die Schaltfläche sagte, dass sich etwas erfassen lässt, aber nicht, bis wann — diese Angabe stand nur auf der Seite des liefernden Plugins, die eine lernende Person nicht zwingend aufruft. Eine Quelle kann dafür jetzt zusätzlich `nachweis\quelle_mit_hinweis` implementieren und einen kurzen Satz beisteuern (z. B. „Nächster Eintrag fällig bis 1. Oktober 2026"), der unter ihrer eigenen Schaltfläche steht — bei mehreren Quellen wäre sonst nicht erkennbar, welche gemeint ist. Eigene Schnittstelle statt einer weiteren Methode in `erfassbare_quelle`: eine Quelle kann eine Erfassung anbieten, ohne dazu eine Frist zu kennen, und eine Quelle, die nur die ältere Fassung dieses Plugins kennt, bleibt lauffähig. Formuliert wird der Hinweis von der Quelle; dieses Plugin gibt ihn unverändert aus, hebt ihn nicht hervor und deutet ihn nicht — eine überschrittene Frist muss die Quelle deshalb ausschreiben, statt sich auf eine Farbe zu verlassen.
- **Profilbilder in „Meine Lernenden".** Bisher stand dort ausschliesslich ein selbst gezeichneter Initialen-Kreis; `user_picture` kam in der ganzen Codebasis nicht vor. Wer ein Bild hinterlegt hat, erscheint jetzt damit. Wer keines hat, behält die Initialen: Moodles Ersatzbild ist für alle dieselbe graue Silhouette und unterscheidet damit niemanden. Das Bild kostet keine zusätzliche Abfrage — der Nutzerdatensatz wird für den Namen ohnehin vollständig geladen. Ohne Verlinkung, weil ein Link im `<summary>` bei jedem Klick zugleich auf- und zuklappen würde; der Weg ins Profil steht im Detailbereich. Für Screenreader ausgeblendet, weil der Name unmittelbar daneben steht.

## [0.4.6] — 2026-09-17

### Geändert

- **„Meine Lernenden" zeigte jede Person in einer 300-px-Kachelspalte.** Darin ist kein Kompetenzraster darstellbar: die Bereichsnamen brachen zeichenweise um („Instandhalt / en von / automatisie / rten Anlagen"), die Kürzel liefen ohne Abstand ineinander (`a.01a.02a.03`), und die aufgeklappte Kachel wurde über tausend Pixel hoch, während daneben die halbe Seite leer blieb. Jede Person ist jetzt eine Zeile über die volle Breite. Ausgeklappt steht damit dasselbe Kompetenzraster zur Verfügung wie auf „Meine Lehre" — mit Bezeichnungen statt nur Kürzeln.
- Die Lückenliste bleibt hier neben dem Raster, anders als auf „Meine Lehre". Die Fragen sind verschieden: eine berechtigte Person plant („was muss ich noch einplanen" — dafür ist die kurze Aufzählung richtig), die lernende Person schaut nach, wo sie steht. Die Bereiche der Liste stehen bei voller Breite nebeneinander statt in einer Spalte untereinander.
- **Die Filterleiste brach um.** Ein `.form-control` ist in Bootstrap 100 % breit, deshalb drängte das Suchfeld Beruf-Auswahl und Schaltfläche in eine zweite Zeile, obwohl daneben Platz war. Such- und Auswahlfeld haben jetzt eine begrenzte Breite.
- **Die Kennzahlen neben dem Namen sind beschriftet.** „14" neben einer Glühbirne sagt nicht, wovon 14 — es steht jetzt „14 noch offen" und „0 Tätigkeiten". Die Semesterleiste ist aus dem Namensblock in die Zeile gerückt, wo sie der Fortschrittsbalken der Person ist. Die Tätigkeitenliste im Detail hat eine Überschrift.

## [0.4.5] — 2026-09-17

### Geändert

- **Der Versetzungsplan war eine Liste aus zwanzig gleich aussehenden Zeilen.** Er ist jetzt nach Semestern gegliedert — dieselben Bezeichnungen wie in der Tätigkeitenliste, damit beide gleich gelesen werden. Die Kalenderwoche steht als eigene linke Spalte, an der das Auge die Liste hinunterlaufen kann, statt jede Zeile von vorn zu lesen; sie ist der bessere Anker als das Datum, weil der Plan selbst in Wochen geführt wird und sie immer gleich breit ist. Einsätze über die Semestergrenze bleiben im Semester ihres Beginns, Einsätze ausserhalb der Lehrzeit fallen nicht aus dem Plan.
- **Jedes Semester ist ein eigener Aufklapper, offen ist das laufende.** Über die ganze Lehrzeit hat ein Versetzungsplan rund sechzig Einsätze — vollständig ausgeklappt ein Referenzdokument, kein Überblick, während die Fragen an die Liste („wo bin ich", „was kommt als Nächstes") immer nur ein Semester betreffen. Zugeklappt heisst nicht versteckt: der Plan bleibt mit einem Klick je Semester vollständig erreichbar (Architekturregel 5). Fällt „jetzt" in keinen Einsatz, öffnet das Semester mit dem nächsten kommenden; liegt der ganze Plan in der Vergangenheit, das letzte. Natives `<details>` wie in den Roster-Kacheln, kein JavaScript.
- Vergangene Einsätze treten weniger stark zurück (Deckkraft 0.85 statt 0.7). Die Historie ist der halbe Zweck der Liste; zurückgenommen wird sie schon durch den Punkt in der Sekundärfarbe.
- **Die Flächen im Kompetenzraster sind kräftiger** (Deckung 0.55 / 0.30 / 0.10 statt 0.38 / 0.16 / 0.05). Bei den alten Werten lagen alle drei Stände so nah beieinander, dass das Raster einheitlich cremefarben wirkte und die Fläche ihren Zweck — den Ausbildungsstand zu tragen — nicht erfüllte. Die Legendenfelder haben dieselbe Deckung wie eine abgedeckte Zelle, damit die Legende aussieht wie das, was sie erklärt.
- Die Erklärzeile „Gegliedert wie im Bildungsplan. Gezeigt wird, was im Versetzungsplan vorkommt — kein Beurteilungsergebnis." entfällt; `raster:beschreibung` ist damit weg. Der Planungshorizont heisst jetzt „Vorliegender Versetzungsplan reicht bis …" statt „Vorliegender Plan reicht bis …".

### Entfernt

- **Die Teilangabe an mehrfach vorkommenden Ausbildungsblöcken** („Teil 1 von 2") aus 0.4.4. Sie sollte den wiederholten üK erklären, hängte sich aber an jeden wiederkehrenden Block — an drei Betriebsferien und zwei Verdathungsprojekten stand plötzlich eine Nummerierung, die nichts nummeriert: das sind keine Teile einer Sache, sondern getrennte Ereignisse. Auseinanderhalten lassen sich die beiden Fälle aus den Plandaten nicht. Die Gliederung nach Semestern und die Wochenspalte lösen das ursprüngliche Problem besser — zwei üK-Einträge Monate auseinander lesen sich in einer strukturierten Liste als das, was sie sind.

## [0.4.4] — 2026-09-17

### Geändert

- **„Meine Lehre" zeigte dieselbe Information zweimal.** Die Lückenliste zählte alle noch offenen Handlungskompetenzen namentlich auf, das Kompetenzraster direkt darunter zeigte dieselben noch einmal — nur mit den Kürzeln (`a.01`…`d.07`), die in der Liste fehlten, sodass sich die beiden nicht einmal aufeinander beziehen liessen. Auf „Meine Lehre" steht jetzt nur noch das Raster; die Bezugsgrösse („x von y Pflicht-Handlungskompetenzen sind im Plan abgedeckt") bringt es selbst mit. In „Meine Lernenden" bleibt die Liste: dort ist das Raster kompakt und zeigt nur Kürzel.
- **Der häufigste Zustand war der lauteste.** In 24 von 27 Rasterzellen standen ein Minuszeichen und der Text „nicht im Plan" — die Angabe mit dem geringsten Aussagewert, in fast jeder Zelle wiederholt. Sichtbares Symbol und Klartext tragen jetzt nur noch die beiden Stände, die etwas aussagen; „nicht im Plan" bleibt im Dokument (Screenreader, Titel beim Darüberfahren) und tritt visuell zurück. Die Legende erklärt nur noch, was im gezeigten Raster auch vorkommt, und steht über der Tabelle statt darunter.
- **Die Seite war eine Textwand.** Einordnung, Kompetenzen, Versetzungsplan und Tätigkeiten lagen ohne Abstand in einer einzigen Karte. Jedes Thema hat jetzt seine eigene Karte mit eigener Überschrift. Der Erfassen-Button ist die einzige Handlung der Seite und steht als Primärschaltfläche oben rechts statt als graue Schaltfläche im Lesefluss. Die Tätigkeitenliste bekommt eine Überschrift, damit „Keine Tätigkeiten vorhanden." nicht mehr kontextlos am Seitenende hängt.
- **Ein Ausbildungsblock, der mehrfach im Plan steht, weist seine Folge aus** („Teil 1 von 2"). Ein üK über zwei getrennte Wochen erschien bisher zweimal mit identischem Titel und las sich wie ein doppelt importierter Eintrag.
- **Die Semesterleiste war unbeschriftet.** Sechs Punkte mit Trennstrichen liessen offen, ob sie Semester oder Lehrjahre zählen. Ausserhalb der Roster-Kacheln steht jetzt „Lehrjahr" davor und die Nummer unter jeder Gruppe.
- Datumsangaben folgen nur noch zwei Formaten statt drei: ausgeschrieben im Fliesstext (ohne Wochentag — bei „Plan reicht bis …" ist das Datum die Auskunft), kompakt in den Listen.
- Leere Rasterfelder am Ende kürzerer Zeilen tragen keinen Rahmen mehr; mit Rahmen lasen sie sich wie fehlende Daten statt wie das Ende der Zeile.

## [0.4.3] — 2026-09-17

### Geändert

- **Leistungskriterien zeigen ihre Beschreibung.** Der Kurzname ist im Rahmen nur ein Code (`MEM 02 02`); was gemeint ist, steht im `description`-Feld und war bisher nur als Titel beim Darüberfahren erreichbar. Die Beschreibung steht jetzt gekürzt neben dem Code (120 Zeichen, an der Wortgrenze abgeschnitten), der volle Text bleibt im Titel.

## [0.4.2] — 2026-09-17

### Geändert

- **Die Kompetenzauswahl war unübersichtlich.** Jede Handlungskompetenz war aufgeklappt, und unter jeder hängen rund zehn Leistungskriterien — über alle Bereiche mehrere hundert Zeilen, in denen die HK-Namen untergingen. Die Handlungskompetenz ist jetzt selbst die Zeile mit der Checkbox; die Leistungskriterien liegen in einem eigenen, zugeklappten Aufklapper darunter („10 Leistungskriterien einzeln wählen"). Ein Bereich zeigt damit das, was der Bildungsplan auf einer Seite zeigt: seine Handlungskompetenzen mit Namen. Die Checkbox steht bewusst ausserhalb des `<details>` — in einem `<summary>` würde jeder Klick darauf zugleich auf- und zuklappen, und das liesse sich nur mit JavaScript trennen.
- Leistungskriterien stehen natürlich sortiert statt in Rahmenreihenfolge. Deren `sortorder` folgt der Reihenfolge beim Rahmenimport und warf „MEM 02 04" vor „AU a1 01".
- Kompetenzen tragen ihre Beschreibung aus dem Rahmen als Titel. Bei einem Leistungskriterium ist der Kurzname nur ein Code; der erklärende Text steht im `description`-Feld und war bisher nirgends erreichbar.

## [0.4.1] — 2026-09-17

### Behoben

- **Die Wahlpflicht-Kennzeichnung griff nie.** Der Abgleich zwischen der Einstellung `beruf_wahlpflicht_hk` und dem Kompetenzrahmen war ein exakter Stringvergleich über die volle ID-Nummer. Die Voreinstellung nannte `7777 a.04`, die ID-Nummern im Rahmen lauten aber `7777BE a.04` — damit galt jede Handlungskompetenz als Pflicht, im Kompetenzraster war alles gelb und in der Lückenanalyse zählten Wahlpflicht-HK fälschlich in die Bezugsgrösse. Verglichen wird jetzt über das Kürzel ohne Rahmen-Präfix und ohne Rücksicht auf Gross-/Kleinschreibung: `a.04`, `7777 a.04` und `7777BE a.04` treffen dieselbe Handlungskompetenz. Die Voreinstellung nennt nur noch die Codes des Bildungsplans.

## [0.4.0] — 2026-09-17

### Behoben

- **Der Import löschte die Einsatzhistorie früherer Lehrjahre.** `import_service` ersetzte je gelieferter Person deren gesamten Einsatzbestand. Solange der Versetzungsplan die volle Lehrzeit umfasste, war das richtig; deckt eine Lieferung nur ein Planungsjahr ab, nahm sie die Vorjahre mit. Die Lückenanalyse rechnet ab Unix-Epoche und meldete dadurch für alle ab dem zweiten Lehrjahr systematisch zu viele Lücken — sichtbar war das kaum, weil die Liste nur Namen ohne Historie zeigt. Ersetzt wird jetzt nur der Zeitraum, den die gelieferten Zeilen der jeweiligen Person aufspannen; Einsätze ausserhalb bleiben stehen und ergänzen sich über aufeinanderfolgende Lieferungen zur vollen Lehrzeit. Innerhalb des Zeitraums bleibt die Lieferung unverändert massgebend, auch für Einsätze, die nur teilweise hineinragen. `docs/schnittstelle_versetzungsplan.md` beschreibt die Regel für das liefernde Skript.

### Hinzugefügt

- **Kompetenzraster** (`classes/output/kompetenzraster.php`): die Handlungskompetenzen in derselben Anordnung wie im offiziellen Bildungsplan — Handlungskompetenzbereiche als Zeilen, Handlungskompetenzen als Spalten. Auf „Meine Lehre" vollständig, in den Roster-Karten von „Meine Lernenden" kompakt (Kürzel und Symbol, Bezeichnung im Titel). Die Farbe bedeutet dasselbe wie im gedruckten Plan, nämlich Pflicht oder Wahlpflicht; der Ausbildungsstand hängt an Symbol, Klartext und Flächendeckung, damit dieselbe Farbe hier nicht etwas anderes heisst als im Dokument daneben — und damit Farbe nie alleiniger Träger einer Information ist. Kein Beurteilungsstatus: gezeigt wird ausschliesslich, was im Versetzungsplan vorkommt.
- **`api::get_kompetenzraster()`** mit den Wertobjekten `raster_bereich` und `raster_kompetenz`: alle Handlungskompetenzen des Rahmens mit einem von drei Ständen — bis zum Stichtag abgedeckt, im vorliegenden Plan später eingeplant, oder gar nicht im Plan. Die bisherige Lückenliste kannte nur „bis zum Stichtag nicht vorgekommen" und konnte „noch nicht" nicht von „gar nicht" unterscheiden. Anders als `get_luecken_nach_bereich()` zeigt das Raster auch die Wahlpflicht-HK und die Bereiche, die ausschliesslich aus solchen bestehen — im Bildungsplan stehen sie ja ebenfalls.
- **`api::get_planungshorizont()`**: bis wohin der vorliegende Plan reicht. Ohne diese Angabe ist „nicht im Plan" nicht einzuordnen, weil eine Lieferung nur ihren eigenen Planungszeitraum abdeckt.
- **`api::abdeckung_aus_raster()`**: leitet die Lückensicht ohne erneuten Datenbankzugriff aus einem bereits berechneten Raster ab, für Seiten, die beide Darstellungen zeigen.

### Geändert

- **Kompetenzzuordnung folgt dem Bildungsplan statt einer flachen Liste** (`block_kompetenzen.php`, neu `classes/output/kompetenz_auswahl.php`). Bisher ein Suchfeld über alle Leistungskriterien des Rahmens — dieselbe LK-Bezeichnung („AU b1 01 1-2") hängt aber unter einem Dutzend Handlungskompetenzen und war nur am vorangestellten HK-Satz zu unterscheiden; sortiert war alphabetisch nach diesem Satz, nicht in Rahmenreihenfolge. Jetzt aufklappbar nach Handlungskompetenzbereich und Handlungskompetenz, in der Reihenfolge des Rahmens (`sortorder`), mit dem Kürzel aus der ID-Nummer als Anker zum gedruckten Plan (`7777BE b.07` → `b.07`). Ohne JavaScript über `<details>`. Die generierte LK-ID-Nummer entfällt in der Anzeige — sie sagt nichts, was nicht schon im Kurznamen steht.
- **Ein Block lässt sich direkt einer Handlungskompetenz zuordnen**, nicht nur einzelnen Leistungskriterien darunter. Für Lückenanalyse und Raster ist das gleichwertig, weil LK ohnehin auf ihre HK hochgerechnet werden; wer „dieser Block deckt b7 ab" meint, muss dafür nicht mehr vier Leistungskriterien einzeln suchen.
- `kompetenz_baum::baum()` ersetzt `blatt_beschriftungen()`, das ausschliesslich die flache Auswahlliste bediente. Neu ausserdem `kompetenz_baum::kuerzel()`. Die Formularklasse `block_lk_form` entfällt ersatzlos — die Auswahl ist jetzt ein eigenes Template.
- `luecken_analyse` rechnet nicht mehr selbst, sondern reduziert das Ergebnis von `raster_analyse` auf die Planungssicht „was fehlt noch". Damit können Liste und Raster nicht auseinanderlaufen. Das Verhalten von `get_luecken()` und `get_luecken_nach_bereich()` bleibt unverändert — eine später eingeplante Handlungskompetenz zählt dort weiterhin als Lücke, weil sie zum Stichtag genauso wenig ausgebildet ist wie eine offene.

## [0.3.0] — 2026-09-09

### Hinzugefügt

- **Zugang zur Blockverwaltung für Berufsbildner/innen**: neue systemweite Rolle `berufsbildung_planung` („Ausbildungsplanung"), die `local/berufsbildung:manageblocks` trägt. `role_sync_service` weist sie jeder Person mit mindestens einer **laufenden** Zuordnung zu und entzieht sie, sobald die letzte davon beendet, gelöscht oder über die Aufbewahrungsfrist bereinigt ist. Bewusst getrennt von der personenbezogenen Rolle `berufsbildner`: die hängt am Nutzerkontext einer einzelnen lernenden Person und würde global zugewiesen die Stichtagsprüfung in `api::is_zustaendig()` unterlaufen. Details in der README, Abschnitt „Rollen und Zugang".
- **Zugang zur Blockverwaltung über „Meine Lernenden"**: der Button *Ausbildungsblöcke verwalten* erscheint dort für alle mit `manageblocks` — die Capability allein machte die Seite nicht auffindbar. Bewusst kein eigener Eintrag in der primären Navigationsleiste: die trägt nur die beiden täglichen Einstiege *Meine Lehre* und *Meine Lernenden*, die Blockpflege ist Stammdatenarbeit. Ohne eigene Lernende bleibt der Weg über den Admin-Baum.

### Behoben

- **Die eigenen Capabilities des Plugins waren wirkungslos.** `settings.php` registrierte alle `admin_externalpage`-Einträge innerhalb von `if ($hassiteconfig)`. Für Nutzer ohne `moodle/site:config` existierten die Seiten im Admin-Baum damit gar nicht, und `admin_externalpage_setup()` brach mit „accessdenied" ab, obwohl die Capability vorlag. Nur die Systemeinstellungen bleiben jetzt `$hassiteconfig`; über den Zugriff auf die Verwaltungsseiten entscheidet `check_access()` je Seite.
- **Kompetenzen liessen sich einem Ausbildungsblock praktisch nicht zuordnen.** Der einzige Zugang von der Blockliste zur Kompetenzseite war ein Link auf die *Anzahl* der Leistungskriterien — bei einem neuen Block also die Ziffer „0". Die Blockliste hat jetzt eine Aktionsspalte mit beschrifteten Buttons.
- **`zuordnung_service::beenden()` glich die Rollen nicht ab.** Anlegen und Löschen taten es, Beenden nicht — der Zugang wäre bis zum nächsten Task-Lauf bestehen geblieben.
- **Die Rolle *Ausbildungsplanung* liess sich praktisch nicht von Hand vergeben.** `create_role()` trägt in `role_allow_assign` und `role_allow_view` keine Zeile ein, und genau daran filtert `get_assignable_roles()` für alle, die nicht Administrator/in sind. Eine Ausbildungsleitung mit Manager-Rolle bekam die Rolle also nie zur Auswahl, obwohl die README das so beschrieb. Der neue `role_matrix_service` trägt bei Installation und Upgrade nach, dass *Manager* die Rolle *Ausbildungsplanung* vergeben und beide Rollennamen sehen darf; er ist idempotent, weil die beiden Tabellen keinen Unique-Index haben. `berufsbildner` bleibt bewusst nur sichtbar und nicht zuweisbar — die Rolle allein öffnet nichts, weil die aufsetzenden Plugins zusätzlich `api::is_zustaendig()` prüfen.

### Geändert

- **Kompetenzzuordnung als Mehrfachauswahl mit Suchfeld** (`block_kompetenzen.php`): vorher ein Leistungskriterium pro Seitenreload, aus einem flachen Dropdown von bis zu 1000 Einträgen, die nur ihren `shortname` zeigten. Die Einträge lesen sich jetzt als „Handlungskompetenz: Leistungskriterium (Nummer)" (`kompetenz_baum::blatt_beschriftungen()`), bereits zugeordnete werden nicht mehr angeboten, und die drei Sackgassen (kein Beruf, kein Rahmen, Kompetenzverwaltung aus) verlinken die Seite, auf der das Fehlende nachgetragen wird. Ein Leistungskriterium in mehreren Blöcken war und bleibt möglich — der Unique-Index gilt je Block.
- Die primären Navigationseinträge stehen **vor** der Website-Administration (`add_node()` mit `$beforekey` statt `add()`); fehlt der Admin-Knoten, hängen sie wie bisher hinten an.
- „Meine Ausbildung" heisst wieder **„Meine Lehre"** — Rücknahme der Umbenennung aus 0.1.0.

## [0.2.0] — 2026-09-05

### Hinzugefügt

- **„Meine Ausbildung" zeigt den Versetzungsplan**: der laufende Einsatz als Kopfzeile („wo bin ich gerade") und der vollständige Zeitstrahl aller Einsätze mit vergangen/aktuell/kommend (`classes/output/einsatz_karte.php`, `classes/output/einsatz_timeline.php`). Die dafür nötigen API-Methoden gab es bereits, sie hatten bisher nur keinen Anzeige-Ort.
- **Ausbildungsphase** (`api::get_ausbildungsphase()` mit den Konstanten `PHASE_UNBEKANNT`, `PHASE_VOR_BEGINN`, `PHASE_LAUFEND`, `PHASE_BEENDET`) und **`api::get_ausbildungsbeginn()`** als Gegenstück zu `get_ausbildungsende()`. `get_ausbildungsstand()` liefert in drei fachlich verschiedenen Fällen `null`; aufsetzende Plugins mussten bisher raten, welcher davon vorlag.
- **`api::get_semester_grenzen()`**: Grenzen aller Semester einer Ausbildung, damit fremde Datensätze (etwa Nachweise) nach Semester einsortiert werden können, ohne je Datum das Profil neu aufzulösen.
- **`api::get_luecken_nach_bereich()`** und das Wertobjekt `bereich_abdeckung`: dieselbe Lückenanalyse wie `get_luecken()`, aber nach Handlungskompetenzbereich gruppiert und mit Bezugsgrösse („vier von sechs abgedeckt"). Bereiche, deren HK ausschliesslich Wahlpflicht sind, entfallen, statt als „0 von 0" zu erscheinen.
- **Nachweise nach Semester gruppiert** auf „Meine Ausbildung" (`nachweis_liste::render()` nimmt optional Semestergrenzen entgegen) — eine lernende Person denkt ihre Ausbildung in Semestern, nicht in liefernden Plugins. Ohne Semestergrenzen bleibt es bei der Gruppierung nach Quelle, wie sie „Meine Lernenden" weiterhin nutzt.
- `kw_converter::zu_wochennummer()` für die Anzeige einer Kalenderwoche, die bei unbekanntem Format bewusst nicht wirft.

### Behoben

- **„Meine Ausbildung" wurde am Tag des Lehrabschlusses schlagartig leer.** Da `get_ausbildungsstand()` nach Ausbildungsende `null` liefert, fiel die gesamte Seite auf die Meldung „Für Ihr Profil ist kein Beruf oder Jahrgang hinterlegt" zurück — inhaltlich falsch (der Beruf *ist* hinterlegt), und alle Nachweise verschwanden aus der Ansicht, obwohl sie während der Aufbewahrungsfrist weiterhin existieren. Die Seite unterscheidet die Fälle jetzt: fehlendes Profil, Lehre beginnt erst (mit Startdatum und, falls vorhanden, bereits dem Versetzungsplan), laufende Lehre und abgeschlossene Lehre (Rückblick mit Abschlussdatum, Zeitstrahl und Nachweisen). Der Stand des letzten Semesters wird dafür über den Stichtag-Parameter aufgelöst, wie ihn Architekturregel 3 vorsieht.

### Geändert

- `luecken_liste::render()` nimmt `bereich_abdeckung[]` statt `int[]` entgegen und kennt eine kompakte Variante für die Roster-Karten in „Meine Lernenden". Die Lückenanalyse wird auf „Meine Ausbildung" nur noch während der laufenden Lehre gezeigt: nach dem Abschluss wäre sie keine Planung mehr, sondern ein Urteil.

## [0.1.0] — 2026-08-29

Erste funktionale Version. Nicht produktiv freigegeben — siehe README.md, Abschnitt "Was noch fehlt".

### Hinzugefügt

- **Nutzerführung**: Die bisher doppeldeutige Seite „Meine Lehre“ heisst neu „Meine Ausbildung“; Lernendenkarten verweisen deutlicher auf Profil und Lerndokumentation.
- **Ausbildungsstand**: Beruf/Jahrgang aus Profilfeldern, Semester-/Lehrjahrberechnung mit konfigurierbarer Lehrdauer je Beruf (`api::get_ausbildungsstand()`). Das Jahrgang-Profilfeld darf auch ein kombiniertes Feld sein, das zusätzlich den Beruf enthält (z. B. "AU 2026", wie es manche Schulen für die automatische Kursgruppierung pflegen) — die Jahreszahl wird daraus extrahiert, der Beruf kommt weiterhin aus dem separat konfigurierten Profilfeld.
- **Zuordnung**: CRUD-Verwaltung, Rollenmodell (mehrere gleichzeitige Rollen je Person möglich, Auswahl im Formular als Dropdown mit den aktuell genutzten Werten "hauptverantwortlich"/"stellvertretung" — das Feld selbst bleibt bewusst Freitext ohne Schema-Einschränkung, siehe CLAUDE.md Architekturregel 4), Bulk- und Kohorten-Zuordnung, laufende Kohorten-Synchronisation (stündlicher Task), CSV-Import für den Jahreswechsel, automatischer Rollen-Sync in Moodles Rollensystem.
- **Report-Builder-Übersicht** der Zuordnungen mit Filtern und Export.
- **Nachweis-Provider-Mechanismus**: aufsetzende Plugins registrieren sich, "Meine Lernenden"/"Meine Lehre" sammeln Nachweise über Plugin-Grenzen hinweg ein, mit vorheriger Zuständigkeitsprüfung.
- **Versetzungsplan**: CSV-Parser (Block- und Wochenformat), Import-Pipeline mit Idempotenz, Vollständigkeitsschutz und Testlauf-Modus, Ausbildungsblöcke mit Kompetenzabdeckung, Webservice-Funktion `local_berufsbildung_import_versetzungsplan`, manueller Upload als Rückfallweg, Alterungshinweis.
- **Öffentliche API** für Einsätze, ausgebildete Kompetenzen und aktuellen Einsatz (`get_einsaetze()`, `get_ausgebildete_kompetenzen()`, `get_aktueller_einsatz()`).
- **Lücken-Analyse** (`api::get_luecken()`): Handlungskompetenzen ohne Abdeckung, basierend auf einer zentral gepflegten Beruf→Kompetenzrahmen-Zuordnung. Jetzt sichtbar auf "Meine Lehre" und "Meine Lernenden" (`classes/output/luecken_liste.php`) — vorher nur über die API abrufbar, ohne Anzeige-Ort.
- **Datenschutz-Provider** (`classes/privacy/provider.php`): vollständiger Export für Zuordnung, Kohorten-Link, Einsatz, Versetzungsplan-Import und neu Aufbewahrungspflichten; Löschanfragen anonymisieren den ausführenden Account eines Imports und lassen Einsatz als Ausbildungsnachweis bestehen (Architekturregel 5). Zuordnung folgt seit dem Retention-Feature einer feineren Regel, siehe unten.
- **Aufbewahrungsfrist nach Lehrabschluss** (`api::get_ausbildungsende()`, `api::ist_ausbildung_beendet()`, `api::hat_aufbewahrungspflicht()`, `api::darf_personendaten_geloescht_werden()`, `api::aufbewahrungsfrist_abgelaufen()`, neue Einstellung `retention_monate`, Standard 12): Zuordnungen werden automatisch endgültig gelöscht (`zuordnung_retention_service`, Task `task\zuordnung_retention`), sobald die Frist seit dem berechneten Lehrabschluss verstrichen ist — ausser eine dokumentierte Aufbewahrungspflicht liegt vor (neue Tabelle `local_berufsbildung_aufbewahrung`, Verwaltungsseite `aufbewahrung.php`, Capability `local/berufsbildung:manageaufbewahrung`). Eine Löschanfrage nach Lehrabschluss wird aus demselben Grund vorzeitig honoriert; eine Account-Löschung löscht immer sofort und unbedingt, auch während laufender Ausbildung. `kohorten_sync_service` erzeugt für eine Person mit abgeschlossener Ausbildung bewusst keine neue Zuordnung mehr, sonst würde eine bereits gelöschte Zuordnung beim nächsten Sync-Lauf wieder auferstehen.
- `api::get_block_name()` — Bezeichnung eines Ausbildungsblocks für aufsetzende Plugins, u.a. Grundlage der automatischen Abteilungs-Vorbelegung in `local_lerndokumentation`.
- Erste Behat-Testabdeckung (`tests/behat/`) und eine `.github/workflows/ci.yml` (moodle-plugin-ci, Moodle 4.5–5.2 × PHP 8.1–8.4).
- 110 automatisierte Tests (PHPUnit), Datenbankschema-Check grün.

### Behoben

- **`beruf`-Feld auf Zuordnung und Kohorten-Verknüpfung akzeptiert jetzt Freitext** (`PARAM_TEXT`, Spaltenbreite auf 255 Zeichen erweitert) statt streng `PARAM_ALPHANUMEXT`: Schulen, die im Beruf-Profilfeld die ausgeschriebene Bezeichnung statt eines Kurzcodes pflegen (z. B. "Automatiker/in EFZ" statt "AU_EFZ"), bekamen beim automatischen Übernehmen aus dem Profil (Kohorten-Sync, manuelles Zuordnungsformular, CSV-Import mit leerer Beruf-Spalte) eine `invalid_persistent_exception` ("Übermittelte Daten sind ungültig") wegen des enthaltenen Schrägstrichs/Leerzeichens. Der CSV-Import hätte den Wert zuvor sogar stillschweigend auf Buchstaben/Zahlen zusammengestutzt, statt abzubrechen.

### Bekannte Einschränkungen

- Behat deckt bislang nur den zentralen Zuordnungs-Workflow ab, nicht jede Seite. Die CI-Pipeline ist noch nie gegen einen echten Git-Remote gelaufen.
- Lehrverlängerung/Wiederholung und Stellvertretung sind dokumentierte, bewusst zurückgestellte offene Fragen (`docs/plan.md` §13).
- Lehrabschluss beendet eine einzelne laufende Zuordnung nicht automatisch (`gueltig_bis` bleibt `NULL`) — bewusste Entscheidung, siehe `docs/plan.md` §13.4. Sie wird trotzdem automatisch gelöscht, sobald die Aufbewahrungsfrist danach verstrichen ist.
