# Tests (all local, HTTP to tzedek.me is stubbed, nothing leaves the machine)

Needs a local WordPress with the plugin active (WP-CLI + SQLite works).

    wp eval-file tests/sample-lesson-wp-test.php full     # 1.5.0: card in the classic loop (also: off, inactive)
    wp eval-file tests/sample-lesson-builders-test.php    # 1.5.1: page builders (body outside the loop), once per page, fallback template
    mkdir -p /tmp/yaa-sl-fixtures && wp eval-file tests/gen-fallback-fixtures.php
    PW=/path/to/playwright-core/index.mjs node tests/sample-lesson-fallback-test.mjs   # the JS fallback in headless Chrome, local files only
