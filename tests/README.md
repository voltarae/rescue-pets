# Tests

Scripts used to test Rescue Pets on a local WordPress (SQLite works fine). Everything here is sample data.

1. Put this plugin in `wp-content/plugins/rescue-pets` and copy `rpets-test-fixture.php` into `wp-content/mu-plugins/`. It answers Wagtopia requests with `wagtopia.json`, so no real rescue is contacted.
2. Serve the site at `http://127.0.0.1:8899` (for example `php -S 127.0.0.1:8899 -t /path/to/wordpress`).
3. `php mkimg.php fixtures` makes test photos with a red border and edge labels, so any cropping shows.
4. `WP_DIR=/path/to/wordpress php setup.php` adds three dogs the way the Sandy & the Crew theme stored them and activates the plugin.
5. `WP_DIR=/path/to/wordpress php step.php <step>` with `migrate`, `wt` (Wagtopia sync), `gone` (a pet leaves Wagtopia), `fail` (Wagtopia is down), `extra` (the "More about" details) or `undo`.

Don't copy `rpets-test-fixture.php` to a real site.
