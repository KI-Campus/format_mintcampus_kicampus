# MINTCampus Course Format

## Name
format_mintcampus

## Description
This course format plugin offers another way to experience a Moodle course. It has a compact design and a specific work 
flow, where each course section with learning contents turns to a standalone module with own tracked progress.

### Features of the format

- Introduction section with a teaser image/video and course description
- Course progress bar
- Forum section
- Course modules with own progress tracking. They allow to display up to 3 objectives / learning goals of a module.
- Start / Continue button bringing user to the next "ready to learn" activity

## Requirements
- Moodle 4.5 or later; maintained for 4.5 and 5.3 (see `$plugin->supported` in `version.php`).
- No other plugins are required.

| Moodle | PHP | Status |
| ------ | --- | ------ |
| 4.5 LTS | 8.3 | Tested |
| 5.0 - 5.2 | 8.3 | Not tested, expected to work |
| 5.3 | 8.3 | Tested |

On Moodle 5.3 the format opts in to core's course linear navigation (previous/next activity).

## Installation
Copy the plugin into `course/format/mintcampus` (`public/course/format/mintcampus` on Moodle 5.1+), then run the
Moodle upgrade (Site administration > Notifications) or `php admin/cli/upgrade.php`.

## Settings
Site administration > Plugins > Course formats > mintcampus > Appearance:

- Progress bar colour: filled part of the section and course progress bars and the percentage label.
- Progress bar text colour: colour of the percentage text.

The unfilled part of the bars stays grey.

## Changes
See [CHANGES.md](CHANGES.md).

## Screenshots
![MINTCampus-Format](pix/screenshots/MINTCampus-Format.png)
![MINTCampus-Format-MINTCampus](pix/screenshots/MINTCampus-Format-MINTCampus.png)
![MINTCampus-Format-Config](pix/screenshots/MINTCampus-Format-Config.png)