<?php

use Illuminate\Contracts\Console\Kernel;

// Tulis akses database ke file untuk mysqldump, lalu tampilkan nama database.
// Tidak memakai proc_open atau exec karena keduanya bisa dimatikan di shared hosting.

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$db = config('database.connections.mysql');
$quote = fn ($v) => '"'.addcslashes((string) $v, '\\"').'"';
$text = "[client]\nhost={$quote($db['host'])}\nport={$quote($db['port'])}\nuser={$quote($db['username'])}\npassword={$quote($db['password'])}\n";

if (! isset($argv[1]) || file_put_contents($argv[1], $text) !== strlen($text)) {
    fwrite(STDERR, "Akses database gagal ditulis.\n");
    exit(1);
}
echo $db['database'];
