<?php

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

if (method_exists(Dotenv::class, 'bootEnv')) {
    (new Dotenv())->bootEnv(dirname(__DIR__).'/.env');
}

if ($_SERVER['APP_DEBUG']) {
    umask(0000);
}

// A fresh SQLite test database for every run, built by the real migrations so they are tested too
$testDatabase = dirname(__DIR__).'/var/data_test.db';
if (is_file($testDatabase)) {
    unlink($testDatabase);
}
passthru(sprintf('%s %s doctrine:migrations:migrate --env=test --no-interaction --quiet', escapeshellarg(PHP_BINARY), escapeshellarg(dirname(__DIR__).'/bin/console')), $exitCode);
if (0 !== $exitCode) {
    fwrite(STDERR, "Migrating the test database failed.\n");
    exit($exitCode);
}
