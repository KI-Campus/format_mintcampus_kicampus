# MINTCampus Kursformat

## Name
format_mintcampus

## Beschreibung
Dieses Kursformat-Plugin bietet eine weitere Möglichkeit, einen Moodle-Kurs zu erleben. Es hat ein kompaktes Design und
einen eigenen Arbeitsablauf, bei dem jeder Kursabschnitt mit Lerninhalten zu einem eigenständigen Modul 
mit eigenem verfolgten Fortschritt wird.

### Merkmale des Formats

- Einführungsabschnitt mit einem Teaser-Bild/Video und einer Kursbeschreibung
- Kursfortschrittsbalken
- Forum-Abschnitt
- Kursmodule mit eigener Fortschrittskontrolle. Sie ermöglichen die Anzeige von bis zu 3 Lernzielen / -ergebnissen eines Moduls.
- Start-/Weiter-Schaltfläche, die den Benutzer zur nächsten "lernbereiten" Aktivität bringt

## Voraussetzungen
- Moodle 4.5 oder neuer; gepflegt für 4.5 und 5.3 (siehe `$plugin->supported` in `version.php`).
- Es sind keine weiteren Plugins erforderlich.

| Moodle | PHP | Status |
| ------ | --- | ------ |
| 4.5 LTS | 8.3 | Getestet |
| 5.0 - 5.2 | 8.3 | Nicht getestet, sollte funktionieren |
| 5.3 | 8.3 | Getestet |

In Moodle 5.3 nutzt das Format die Kern-Navigation (vorherige/nächste Aktivität).

## Installation
Plugin nach `course/format/mintcampus` kopieren (ab Moodle 5.1: `public/course/format/mintcampus`) und danach das
Moodle-Upgrade ausführen (Website-Administration > Mitteilungen) oder `php admin/cli/upgrade.php`.

## Einstellungen
Website-Administration > Plugins > Kursformate > mintcampus > Erscheinungsbild:

- Farbe des Fortschrittsbalkens: gefüllter Teil der Abschnitts- und Kursfortschrittsbalken sowie das Prozent-Label.
- Textfarbe des Fortschrittsbalkens: Farbe des Prozenttextes.

Der ungefüllte Teil der Balken bleibt grau.

## Änderungen
Siehe [CHANGES.md](CHANGES.md).

## Screenshots
![MINTCampus-Format](pix/screenshots/MINTCampus-Format.png)
![MINTCampus-Format-MINTCampus](pix/screenshots/MINTCampus-Format-MINTCampus.png)
![MINTCampus-Format-Config](pix/screenshots/MINTCampus-Format-Config.png)