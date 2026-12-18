<?php
$f = 'resources/views/layouts/app.blade.php';
$c = file_get_contents($f);
if (strpos($c, 'responsive-theme.css') === false) {
    $old = "    <link href=\"{{ asset('css/mina-porco-theme.css') }}\" rel=\"stylesheet\">";
    $new = "    <link href=\"{{ asset('css/mina-porco-theme.css') }}\" rel=\"stylesheet\">\n    <link href=\"{{ asset('css/responsive-theme.css') }}\" rel=\"stylesheet\">";
    $c = str_replace($old, $new, $c);
    file_put_contents($f, $c);
    echo "ok\n";
} else {
    echo "exists\n";
}
