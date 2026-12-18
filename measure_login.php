<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Auth;
use App\Models\User;

$start = microtime(true);
$t0 = $start;

$t1 = microtime(true);
$user = User::where('email', 'admin@minaporco.com')->first();
$t2 = microtime(true);
$ok = Auth::attempt(['email' => 'admin@minaporco.com', 'password' => '12345678'], false);
$t3 = microtime(true);

echo "db_query: " . round($t2-$t1, 4) . "s\n";
echo "auth_hash: " . round($t3-$t2, 4) . "s\n";
echo "total: " . round($t3-$start, 4) . "s\n";
echo "ok: " . ($ok ? '1' : '0') . "\n";
Auth::logout();
