# Changes

## 405.3.0 (2026120900)

- Progress bar colour and text colour are configurable (Appearance settings); the percentage label is vertically centred.

## 405.2.2 (2026120800)

- Removed the fixed content width that overlapped the course index and block drawers on Moodle 5.x.

## 405.2.1 (2026120700)

- Course index and course editor aligned with Moodle 5.x: core's state classes and reactive component are used.
- Section collapse ids follow Moodle 5.x; section 0 is hidden from the course index with CSS.

## 405.2.0 (2026120600)

- Uses Moodle 5.3 linear navigation; the format's own activity header, footer and navigation were removed.

## 405.1.x (2026120200 - 2026120500)

- Removed unused features: hide from menu, ratings and comments, local_course_explorer_service integration.
- Fixed backup and restore of section and course images.
- Added a privacy provider and hardened the web services; fixed PHP 8.2 deprecations.
- local_course_explorer_service is no longer a required dependency.
