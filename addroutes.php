<?php
$f = 'routes/web.php';
$c = file_get_contents($f);
if (strpos($c, 'ui-demo') === false) {
    $c .= "\n\n// UI Demo (solo desarrollo, solo administrador-principal)\nRoute::middleware(['auth', 'verified'])->group(function () {\n    Route::get('/ui-demo', [App\\Http\\Controllers\\UiDemoController::class, '__invoke'])->name('ui.demo');\n});\n";
    file_put_contents($f, $c);
    echo "ok\n";
} else {
    echo "exists\n";
}
