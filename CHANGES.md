# Changelog — profilefield_tipmultiselect

All notable changes to this plugin are documented here.

## 0.1.1 — 2026-08-18 (`2026081800`)

Patch release.

### Fixed

- **Creating a field of this type no longer emits a PHP warning** — the
  field definition form did not submit a default value and Moodle core
  reads it unconditionally (`Undefined property: stdClass::$defaultdata`);
  the form now always submits it empty. Under Behat the warning aborted
  the creation dialog.

## 0.1.0 — 2026-08-12 (`2026081200`)

Initial release: multiselect user profile field fed by the shared options
catalogue. Requires Moodle 4.5+ and local_tipmultiselect.

### Added

- **Multiselect profile field type** — users pick one or more options with
  an autocomplete search; option names render in each user's language.
- **Category binding** — each field is bound to one option category of
  local_tipmultiselect; the binding is locked once the field has stored
  data, so existing selections can never be invalidated.
- **Selection integrity** — submitted ids are validated against the bound
  category (forged or foreign ids are discarded); options hidden in the
  catalogue keep displaying and survive profile re-saves.
- **Privacy API support** — user selections stored in the core profile data
  table are exportable and deletable per user.

### Notes

- Requires the local_tipmultiselect plugin (hard dependency).
