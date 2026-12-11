<?php

// Run only against a dedicated local PostgreSQL test cluster.
$root = dirname(__DIR__);
$port = filter_var(getenv('DCTR_TEST_PG_PORT'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
$password = getenv('DCTR_TEST_PG_PASSWORD');
if (! $port || $password === false || $password === '' || file_exists($root.'/bootstrap/cache/config.php') || getenv('APP_CONFIG_CACHE')) {
    throw new RuntimeException('Supply the isolated cluster port and password and run with uncached application configuration.');
}

$dsn = "pgsql:host=127.0.0.1;port=$port;dbname=";
$admin = new PDO($dsn.'postgres', 'dctr_test', $password);
if ((int) $admin->query("SELECT current_setting('server_version_num')::integer / 10000")->fetchColumn() !== 17) {
    throw new RuntimeException('The isolated test cluster must use PostgreSQL 17.');
}
if ((int) $admin->query("SELECT count(*) FROM pg_roles WHERE rolname IN ('anon','authenticated')")->fetchColumn() !== 2) {
    throw new RuntimeException('Provision the two synthetic client roles before testing.');
}

$database = 'dctr_suite_'.bin2hex(random_bytes(12));
$admin->exec("CREATE DATABASE $database");
try {
    $databaseConnection = new PDO($dsn.$database, 'dctr_test', $password);
    $databaseConnection->exec('ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT ALL ON TABLES TO anon, authenticated');
    $databaseConnection->exec('ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT ALL ON SEQUENCES TO anon, authenticated');
    $databaseConnection = null;
    $environment = array_merge(getenv(), [
        'APP_ENV' => 'testing', 'DB_CONNECTION' => 'pgsql', 'DB_HOST' => '127.0.0.1',
        'DB_PORT' => (string) $port, 'DB_USERNAME' => 'dctr_test', 'DB_PASSWORD' => $password,
        'DB_DATABASE' => $database, 'DB_SSLMODE' => 'disable',
        'DB_URL' => 'pgsql://dctr_test:'.rawurlencode($password)."@127.0.0.1:$port/$database",
    ]);
    $process = proc_open([PHP_BINARY, 'vendor/bin/phpunit'], [STDIN, STDOUT, STDERR], $pipes, $root, $environment);
    if (! is_resource($process)) {
        throw new RuntimeException('Could not start PHPUnit.');
    }
    $status = proc_close($process);
} finally {
    $databaseConnection = null;
    $admin->exec("DROP DATABASE $database");
}
exit($status);
