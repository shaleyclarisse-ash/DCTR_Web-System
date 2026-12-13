<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

if (PHP_SAPI !== 'cli' || getenv('APP_ENV') !== 'localdemo' || getenv('DB_HOST') !== '127.0.0.1'
    || getenv('DB_DATABASE') !== 'dctr_local_demo' || getenv('DB_USERNAME') !== 'dctr_test') {
    throw new RuntimeException('Requires the isolated local demonstration launcher.');
}
if (($argv[1] ?? '') === 'prepare') {
    $admin = new PDO('pgsql:host=127.0.0.1;port=35473;dbname=postgres', 'dctr_test', getenv('DB_PASSWORD'));
    foreach (['anon', 'authenticated'] as $role) {
        if (! $admin->query("SELECT 1 FROM pg_roles WHERE rolname = '$role'")->fetchColumn()) {
            $admin->exec("CREATE ROLE $role NOLOGIN");
        }
    }
    if (! $admin->query("SELECT 1 FROM pg_database WHERE datname = 'dctr_local_demo'")->fetchColumn()) {
        $admin->exec('CREATE DATABASE dctr_local_demo');
    }
    exit;
}

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$connection = DB::connection();
if ($connection->getConfig('host') !== '127.0.0.1' || $connection->getDatabaseName() !== 'dctr_local_demo') {
    throw new RuntimeException('Unexpected fixture destination.');
}
DB::transaction(function () use ($argv) {
    $seeder = app(DatabaseSeeder::class);
    if (! User::exists()) {
        $seeder->run();
        return;
    }

    $accounts = $seeder->accounts();
    if (($argv[1] ?? '') === 'reset-sample-passwords') {
        foreach ($accounts as $account) {
            $account->update(['password' => DatabaseSeeder::DEMO_PASSWORD]);
        }
    }
});
