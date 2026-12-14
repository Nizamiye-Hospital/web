# Nizamiye Hospital website (nizamiye.ng)

- `theme/nizamiye/` – the WordPress block theme (header, footer, templates, styles, doctors directory).
- `tools/conv.php` – converts old Enfold page content into normal WordPress blocks.
- `tools/installer.php` – one-time setup: installs the theme, converts pages (originals kept in each page's Revisions), creates Doctors, builds the menu, home and contact pages.
- `deploy/payload.php` – built file the staging site downloads. Rebuild with `python3 tools/build_payload.py <version>`.

Deploy runs only on the staging site, from wp-admin, by an administrator.
