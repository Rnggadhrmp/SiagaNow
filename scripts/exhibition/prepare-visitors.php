<?php
// CLI only. Build a blank schema from the repository migrations for visitor copies.
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
if ($app->configurationIsCached()) {
    throw new RuntimeException('Konfigurasi tersimpan tidak didukung.');
}
$app->afterBootstrapping(Illuminate\Foundation\Bootstrap\LoadConfiguration::class, function ($app) {
    $app['config']->set([
        'database.default' => 'template',
        'database.connections' => ['template' => ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true]],
        'cache.default' => 'array', 'session.driver' => 'array', 'queue.default' => 'sync',
    ]);
});
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$db = Illuminate\Support\Facades\Schema::getConnection();
if ($db->getDriverName() !== 'sqlite' || $db->getDatabaseName() !== ':memory:') {
    throw new RuntimeException('Basis data pameran harus terisolasi.');
}
foreach (glob(database_path('migrations/*.php')) as $file) {
    (require $file)->up();
}
$dir = storage_path('app/private/visitor-v4');
Illuminate\Support\Facades\File::ensureDirectoryExists($dir, 0700);
$path = $dir.'/blank.sqlite';
if (file_exists($path)) {
    throw new RuntimeException('Template sudah tersedia.');
}
$db->getPdo()->exec('VACUUM INTO '.$db->getPdo()->quote($path));
echo "Skema pameran tersimpan.\n";
