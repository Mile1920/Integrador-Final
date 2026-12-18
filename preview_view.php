<?php
// Script auxiliar TEMPORAL: renderiza una vista Blade con datos simples.
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Auth;

$view = $argv[1];
$out  = $argv[2] ?? '_view.html';

$user = App\Models\User::whereHas('roles', fn ($q) => $q->where('name', 'administrador-principal'))->first();
Auth::login($user);

$data = [];
if (isset($argv[3])) {
    parse_str($argv[3], $data);
}

$html = view($view, $data)->render();
file_put_contents(__DIR__ . '/public/' . $out, $html);
echo "OK view {$view} -> public/{$out} (" . strlen($html) . " bytes)\n";
