<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
$rows = DB::table('trabajadors')->select('ci')->limit(20)->get();
foreach ($rows as $r) {
    if ($r->ci) {
        echo $r->ci . "\n";
    }
}
