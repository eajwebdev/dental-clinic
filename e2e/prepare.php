<?php

/* Rebuilds the throwaway end-to-end database. Started by playwright.config.ts. */

$root = dirname(__DIR__);

if (getenv('DB_CONNECTION') !== 'sqlite' || getenv('DB_DATABASE') !== 'database/e2e.sqlite') {
    fwrite(STDERR, "Run this through Playwright: npm run e2e\n");
    exit(1);
}

touch("{$root}/database/e2e.sqlite");
passthru(escapeshellarg(PHP_BINARY).' '.escapeshellarg("{$root}/artisan").' cache:clear', $code);
passthru(escapeshellarg(PHP_BINARY).' '.escapeshellarg("{$root}/artisan").' migrate:fresh --seed --force', $code);
exit($code);
