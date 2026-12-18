<?php
// Script auxiliar TEMPORAL para volcar HTML de una vista autenticada y revisar el layout.
// Uso: php preview_render.php <rol> <claseControlador> <metodo> <ruta> <salida> [query]
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

$role    = $argv[1] ?? 'administrador-principal';
$class   = $argv[2] ?? App\Http\Controllers\TrabajadorController::class;
$method  = $argv[3] ?? 'index';
$path    = $argv[4] ?? '/trabajadores';
$out     = $argv[5] ?? '_preview.html';
$query   = [];
if (isset($argv[6])) {
    parse_str($argv[6], $query);
}

$user = App\Models\User::whereHas('roles', fn ($q) => $q->where('name', $role))->first();
if (!$user) {
    echo "No hay usuario con rol {$role}\n";
    exit(1);
}
Auth::login($user);

// El visor directo no pasa por el middleware web; compartimos una bolsa de errores vacía.
view()->share('errors', new Illuminate\Support\ViewErrorBag);

$req = Request::create('http://127.0.0.1:8000' . $path, 'GET', $query);
$app->instance('request', $req);
$req->setUserResolver(fn () => $user);
app()->bind('request', fn () => $req);

$controller = $app->make($class);
$response = $controller->{$method}($req);

if (is_object($response) && method_exists($response, 'render')) {
    $html = $response->render();
} elseif (is_object($response) && method_exists($response, 'getContent')) {
    $html = $response->getContent();
} else {
    $html = (string) $response;
}

file_put_contents(__DIR__ . '/public/' . $out, $html);
echo "OK {$class}@{$method} -> public/{$out} (" . strlen($html) . " bytes)\n";
